<?php

namespace App\Services\Payroll;

use App\Services\LoanService;
use App\Support\Tenant;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\EmployeeLoan;
use App\Models\LeaveRequest;
use App\Models\PayComponent;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\PayrollRunRevision;
use App\Models\ActivityLog;
use App\Models\StatutoryRuleVersion;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PayrollRunService
{
    public function __construct(
        private readonly PayrollCalculatorService $calculator,
        private readonly AnomalyDetectionService $anomalyDetector,
        private readonly LoanService $loans,
    ) {}

    /**
     * @param  string  $runType  regular | supplementary | bonus | final_settlement
     * @param  array<int, int>|null  $employeeIds  off-cycle runs: who to include (null = all active)
     */
    public function createDraftRun(string $period, ?string $payDate = null, ?string $notes = null, string $runType = 'regular', ?string $label = null, ?array $employeeIds = null, ?float $exchangeRate = null): PayrollRun
    {
        if (! array_key_exists($runType, PayrollRun::RUN_TYPES)) {
            throw new RuntimeException('Unknown payroll run type.');
        }

        return DB::transaction(function () use ($period, $payDate, $notes, $runType, $label, $employeeIds, $exchangeRate) {
            PayComponent::ensureDefaultsSeeded();
            $offCycle = $runType !== 'regular';
            $sequence = $this->nextSequence($period, $offCycle);

            $periodStart = Carbon::createFromFormat('Y-m', $period)->startOfMonth();
            $periodEnd = $periodStart->copy()->endOfMonth();
            $company = Tenant::company();

            $resolvedPayDate = $payDate
                ? Carbon::parse($payDate)
                : $periodStart->copy()->day(min($company->pay_day, $periodStart->daysInMonth));

            $rules = StatutoryRuleVersion::activeForDate($resolvedPayDate->toDateString());
            if (! $rules) {
                throw new RuntimeException('No active statutory rule version found. Configure Zambia statutory rules first.');
            }

            $run = PayrollRun::create([
                'period' => $period,
                'run_type' => $runType,
                'sequence' => $sequence,
                'label' => $offCycle ? ($label ?: null) : null,
                'pay_date' => $resolvedPayDate->toDateString(),
                'statutory_rule_version_id' => $rules->id,
                'status' => 'draft',
                'created_by' => auth()->id(),
                'notes' => $notes,
                'exchange_rate' => $exchangeRate > 0 ? round($exchangeRate, 4) : null,
            ]);

            $employees = Employee::query()
                ->where('status', 'active')
                ->when($offCycle && $employeeIds !== null, fn ($q) => $q->whereIn('id', $employeeIds))
                ->with('activeContract', 'workSchedule')
                ->orderBy('staff_no')
                ->get();

            if ($offCycle && $employees->isEmpty()) {
                throw new RuntimeException('Choose at least one active employee for this run.');
            }
            if (! $run->exchange_rate && $employees->contains(fn ($e) => $e->activeContract?->isForeign())) {
                throw new RuntimeException('Some contracts are in US dollars: enter the exchange rate (kwacha per 1 USD) for this run.');
            }

            foreach ($employees as $employee) {
                if (! $employee->activeContract) {
                    continue;
                }

                // USD contracts are calculated in kwacha at the run's exchange rate.
                $contract = $employee->activeContract->forRun($run);
                $currency = $employee->activeContract->currency ?? 'ZMW';

                // Off-cycle: start empty (no basic, allowances or loans); HR adds the bonus / arrears lines.
                if ($offCycle) {
                    $calculated = $this->calculator->calculate($contract, $rules, $company, [
                        ...$this->offCycleInputs($run, $employee->id),
                        'lines' => [],
                    ]);
                    unset($calculated['computed_lines']);
                    PayrollItem::create(array_merge($calculated, ['payroll_run_id' => $run->id, 'employee_id' => $employee->id, 'currency' => $currency]));

                    continue;
                }

                $this->createRegularItem($run, $employee, $rules, $company);
            }

            $this->refreshTotals($run);
            $this->anomalyDetector->scan($run);

            return $run->fresh(['items.employee', 'items.lines', 'anomalyFlags']);
        });
    }

    /**
     * A regular payslip for one employee, from their contract, this month's loan instalments,
     * benefit enrolments and approved unpaid leave.
     */
    private function createRegularItem(PayrollRun $run, Employee $employee, StatutoryRuleVersion $rules, $company): PayrollItem
    {
        [$periodStart, $periodEnd] = $this->periodBounds($run);
        $contract = $employee->activeContract->forRun($run);

        // Piece-rate workers draw their basic earnings from approved, unbilled piece_work_logs for the month.
        if ($contract->isPieceRate() || ($employee->pay_basis ?? 'monthly') === 'piece_rate') {
            $pieceTotal = app(\App\Services\PieceWorkService::class)->approvedTotalFor($employee->id, $run->period);
            $contract = $contract->replicate();
            $contract->basic_salary = $pieceTotal;
        }

        // Approved unpaid leave days in this month only (leave spanning two months is split).
        $unpaidLeaveDays = $this->unpaidLeaveDaysFor($employee->id, $periodStart, $periodEnd);

        $calculated = $this->calculator->calculate($contract, $rules, $company, [
            'wage_sector' => $employee->wage_sector ?: $employee->job_category,
            'napsa_exempt' => (bool) $employee->napsa_exempt,
            'working_days_in_month' => $this->workingDaysFor($employee, $periodStart, $periodEnd),
            'unpaid_leave_days' => $unpaidLeaveDays,
            'lines' => $this->standingLines($employee, $contract, $run->period),
        ]);

        $computedLines = $calculated['computed_lines'] ?? [];
        unset($calculated['computed_lines']);

        $item = PayrollItem::create(array_merge($calculated, [
            'payroll_run_id' => $run->id,
            'employee_id' => $employee->id,
            'currency' => $employee->activeContract->currency ?? 'ZMW',
            'leave_unpaid_days' => $unpaidLeaveDays,
        ]));

        if (! empty($computedLines)) {
            $item->lines()->createMany($computedLines);
        }

        app(\App\Services\BenefitSchemeService::class)->syncItemSnapshot($item, $employee, $run->period);

        return $item;
    }

    /** Contract lines plus seasonal adjustments, this month's loan / advance instalments, and benefit deductions. */
    private function standingLines(Employee $employee, EmployeeContract $contract, string $period): array
    {
        $seasonal = \App\Models\ScheduledPayAdjustment::query()
            ->where('employee_id', $employee->id)
            ->activeForPeriod($period)
            ->get()
            ->map(fn ($s) => $s->toPayrollLine())
            ->all();

        return [
            ...$this->calculator->buildDefaultLines($contract),
            ...$seasonal,
            ...$this->loans->payrollLines($employee, $period),
            ...app(\App\Services\BenefitSchemeService::class)->payrollLines($employee, $contract, $period),
        ];
    }

    /** Day rate base for unpaid days: the month's working days on their schedule (paid holidays included). */
    private function workingDaysFor(Employee $employee, \Carbon\CarbonInterface $periodStart, \Carbon\CarbonInterface $periodEnd): float
    {
        $schedule = $employee->schedule();

        return $schedule ? max(1.0, $schedule->workingDaysBetween($periodStart, $periodEnd, (int) $employee->schedule_offset, countHolidays: true)) : 22.0;
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function periodBounds(PayrollRun $run): array
    {
        $start = Carbon::createFromFormat('Y-m', $run->period)->startOfMonth();

        return [$start, $start->copy()->endOfMonth()];
    }

    /**
     * Bring one employee's payslip in a draft regular run up to date with their current details:
     * contract pay and allowances, approved unpaid leave, loan instalments and benefit deductions.
     * What HR typed on the payslip (overtime, one-off lines, extra unpaid days, working days) is kept.
     * Adds the payslip for a new active employee and removes it for one who was archived.
     *
     * @return string|null 'added', 'updated', 'removed', or null when nothing changed
     */
    public function syncEmployee(PayrollRun $run, Employee $employee): ?string
    {
        if ($run->isLocked() || $run->isOffCycle()) {
            return null;
        }

        $employee->load('activeContract', 'workSchedule');
        $item = $run->items()->where('employee_id', $employee->id)->with('lines')->first();
        $rules = $run->statutoryRuleVersion;
        $company = $run->company;

        if ($employee->status !== 'active' || ! $employee->activeContract) {
            if (! $item) {
                return null;
            }
            $item->delete();
            $this->refreshTotals($run);
            $this->anomalyDetector->scan($run);

            return 'removed';
        }

        if (! $item) {
            if ($employee->activeContract->isForeign() && ! $run->exchange_rate) {
                return null; // a USD contract needs the run's exchange rate first
            }
            $this->createRegularItem($run, $employee, $rules, $company);
            $this->refreshTotals($run);
            $this->anomalyDetector->scan($run);

            return 'added';
        }

        [$periodStart, $periodEnd] = $this->periodBounds($run);
        $contract = $employee->activeContract->forRun($run);

        // Keep what was entered on the payslip; rebuild what comes from the employee's records.
        $kept = $item->lines
            ->reject(fn ($l) => $l->source === 'contract'
                || $l->save_to_contract // already on the contract, so it comes back with the contract lines
                || EmployeeLoan::idFromLineCode($l->code) !== null
                || str_starts_with((string) $l->code, 'BENEFIT_'))
            ->map(fn ($l) => $l->only([
                'pay_component_id', 'category', 'code', 'name', 'calculation_type', 'rate', 'quantity',
                'is_taxable', 'is_pro_rata', 'consent_signed', 'source', 'save_to_contract', 'notes',
            ]))->values()->all();

        // Unpaid days = approved unpaid leave now + any extra days HR added by hand (or from attendance).
        $leaveNow = $this->unpaidLeaveDaysFor($employee->id, $periodStart, $periodEnd);
        $leaveBefore = $item->leave_unpaid_days !== null ? (float) $item->leave_unpaid_days : (float) $item->unpaid_leave_days;
        $extraDays = max(0.0, (float) $item->unpaid_leave_days - $leaveBefore);

        $inputs = [
            'working_days_in_month' => (float) $item->working_days_in_month,
            'unpaid_leave_days' => min(31, $leaveNow + $extraDays),
            'overtime_normal_hours' => (float) $item->overtime_normal_hours,
            'overtime_holiday_hours' => (float) $item->overtime_holiday_hours,
            'lines' => [...$this->standingLines($employee, $contract, $run->period), ...$kept],
        ];

        $preview = $this->calculator->calculate($contract, $rules, $company, [...$inputs, ...$this->offCycleInputs($run, $employee->id)]);
        if (! $this->differs($item, $preview)) {
            if ($item->leave_unpaid_days === null || (float) $item->leave_unpaid_days !== $leaveNow) {
                $item->forceFill(['leave_unpaid_days' => $leaveNow])->saveQuietly();
            }

            return null;
        }

        $this->updateItem($item, $inputs, markEdited: false);
        $item->forceFill(['leave_unpaid_days' => $leaveNow])->save();
        app(\App\Services\BenefitSchemeService::class)->syncItemSnapshot($item->fresh(), $employee, $run->period);

        return 'updated';
    }

    /** Whether a fresh calculation gives a different payslip from the saved one. */
    private function differs(PayrollItem $item, array $calculated): bool
    {
        foreach (['basic_salary', 'unpaid_leave_days', 'gross_pay', 'taxable_pay', 'paye', 'napsa_employee', 'nhima_employee', 'total_deductions', 'net_pay', 'gratuity_accrual'] as $field) {
            if (array_key_exists($field, $calculated) && round((float) $calculated[$field], 2) !== round((float) $item->{$field}, 2)) {
                return true;
            }
        }

        $signature = fn ($lines) => collect($lines)
            ->map(fn ($l) => ($l['code'] ?? '').'|'.($l['category'] ?? '').'|'.number_format((float) ($l['amount'] ?? 0), 2, '.', '').'|'.($l['name'] ?? ''))
            ->sort()->values()->all();

        return $signature($calculated['computed_lines'] ?? []) !== $signature($item->lines->map(fn ($l) => $l->toArray()));
    }

    /**
     * Dry-run calculation for live slide-over drawer preview without persisting changes.
     *
     * @param  array<string, mixed>  $inputs
     * @return array<string, mixed>
     */
    public function previewItem(PayrollItem $item, array $inputs): array
    {
        $run = $item->payrollRun()->with('statutoryRuleVersion')->firstOrFail();
        $employee = $item->employee()->with('activeContract')->firstOrFail();
        $contract = $employee->activeContract->forRun($run);
        $rules = $run->statutoryRuleVersion;
        $company = $run->company;

        $calculated = $this->calculator->calculate($contract, $rules, $company, [...$inputs, ...$this->offCycleInputs($run, $employee->id)]);

        $hourlyRate = round((float) $contract->basic_salary / max(1.0, (float) $rules->standard_monthly_hours), 2);
        $voluntaryRatio = $calculated['gross_pay'] > 0
            ? round(($calculated['voluntary_deductions_total'] / $calculated['gross_pay']) * 100, 1)
            : 0.0;

        $warnings = [];
        if ($calculated['net_pay'] <= 0) {
            $warnings[] = ['severity' => 'blocker', 'message' => 'Net pay is zero or negative. Review deductions or unpaid leave.'];
        }
        if ($voluntaryRatio > 35.0) {
            $warnings[] = ['severity' => 'warning', 'message' => "Voluntary deductions are {$voluntaryRatio}% of gross pay (above 35% threshold)."];
        }
        foreach (($calculated['computed_lines'] ?? []) as $line) {
            if ($line['category'] === 'deduction' && ! $line['consent_signed'] && $line['amount'] > 0) {
                $warnings[] = ['severity' => 'warning', 'message' => "Missing ECA s.68 written consent for {$line['name']}."];
                break;
            }
        }
        $totalOt = (float) $calculated['overtime_normal_hours'] + (float) $calculated['overtime_holiday_hours'];
        if ($totalOt > 40) {
            $warnings[] = ['severity' => 'warning', 'message' => "High overtime logged ({$totalOt}h). Verify against timesheets."];
        }

        return array_merge($calculated, [
            'hourly_rate' => $hourlyRate,
            'overtime_normal_multiplier' => (float) $rules->overtime_normal_multiplier,
            'overtime_holiday_multiplier' => (float) $rules->overtime_holiday_multiplier,
            'voluntary_ratio' => $voluntaryRatio,
            'warnings' => $warnings,
        ]);
    }

    /**
     * Update variable inputs and dynamic earning/deduction lines on a single draft payroll item.
     *
     * @param  array<string, mixed>  $inputs
     */
    /**
     * Set a draft run's USD exchange rate and recalculate USD payslips: contract lines are rebuilt
     * at the new rate; one-off lines (entered in kwacha) and loan instalments stay as they are.
     */
    public function setExchangeRate(PayrollRun $run, float $rate): int
    {
        if ($run->isLocked()) {
            throw new RuntimeException('The exchange rate of an approved run cannot change. Reopen it first.');
        }

        return DB::transaction(function () use ($run, $rate) {
            $run->update(['exchange_rate' => round($rate, 4)]);
            $count = 0;
            foreach ($run->items()->with('employee.activeContract', 'lines')->get() as $item) {
                $contract = $item->employee->activeContract;
                if (! $contract?->isForeign()) {
                    continue;
                }
                $kept = $item->lines->where('source', '!=', 'contract')->map(fn ($l) => $l->only([
                    'pay_component_id', 'category', 'code', 'name', 'calculation_type', 'rate', 'quantity',
                    'is_taxable', 'is_pro_rata', 'consent_signed', 'source', 'save_to_contract', 'notes',
                ]))->values()->all();
                $this->updateItem($item, [
                    'working_days_in_month' => $item->working_days_in_month,
                    'unpaid_leave_days' => (float) $item->unpaid_leave_days,
                    'overtime_normal_hours' => (float) $item->overtime_normal_hours,
                    'overtime_holiday_hours' => (float) $item->overtime_holiday_hours,
                    'lines' => $run->isOffCycle() ? $kept : [...$this->calculator->buildDefaultLines($contract->forRun($run->fresh())), ...$kept],
                ]);
                $count++;
            }

            return $count;
        });
    }

    /** Approved unpaid leave working days inside the period (leave spanning two months is split). */
    public function unpaidLeaveDaysFor(int $employeeId, \Carbon\CarbonInterface $periodStart, \Carbon\CarbonInterface $periodEnd): float
    {
        $employee = Employee::find($employeeId);
        $schedule = $employee?->schedule();
        $offset = (int) $employee?->schedule_offset;

        return (float) LeaveRequest::query()
            ->where('employee_id', $employeeId)
            ->where('status', 'approved')
            ->where('is_paid', false)
            ->whereDate('start_date', '<=', $periodEnd)
            ->whereDate('end_date', '>=', $periodStart)
            ->get()
            ->sum(fn (LeaveRequest $leave) => $leave->half_day
                ? (float) $leave->days
                : \App\Support\LeaveCalendar::workingDays($leave->start_date->max($periodStart), $leave->end_date->min($periodEnd), false, $schedule, $offset));
    }

    public function updateItem(PayrollItem $item, array $inputs, bool $markEdited = true): PayrollItem
    {
        $run = $item->payrollRun;
        if ($run->isLocked()) {
            throw new RuntimeException('Cannot edit a finalized payroll run.');
        }

        return DB::transaction(function () use ($item, $run, $inputs, $markEdited) {
            // An automatic refresh is not an edit: it must not make someone a preparer of the run.
            if ($markEdited && auth()->id()) {
                $run->forceFill(['last_edited_by' => auth()->id(), 'last_edited_at' => now()])->save();
            }

            $employee = $item->employee()->with('activeContract')->firstOrFail();
            $contract = $employee->activeContract;          // saved to (contract currency)
            $calcContract = $contract->forRun($run);        // calculated with (kwacha)
            $rules = $run->statutoryRuleVersion;
            $company = $run->company;

            // Support legacy 4-field PATCH requests gracefully while keeping item lines in sync
            if (! array_key_exists('lines', $inputs)) {
                $existingLines = $item->lines()->exists()
                    ? $item->lines()->get()->map(fn ($l) => $l->only([
                        'pay_component_id', 'category', 'code', 'name', 'calculation_type',
                        'rate', 'quantity', 'is_taxable', 'is_pro_rata', 'consent_signed',
                        'source', 'save_to_contract', 'notes',
                    ]))->all()
                    : ($run->isOffCycle() ? [] : $this->calculator->buildDefaultLines($calcContract));

                $bonusAmount = (float) ($inputs['bonus'] ?? 0);
                $existingLines = array_values(array_filter(
                    $existingLines,
                    fn ($l) => ! ($l['category'] === 'earning' && ($l['code'] ?? null) === 'BONUS')
                ));
                if ($bonusAmount > 0) {
                    $bonusComp = PayComponent::where('code', 'BONUS')->first();
                    $existingLines[] = [
                        'pay_component_id' => $bonusComp?->id,
                        'category' => 'earning',
                        'code' => 'BONUS',
                        'name' => $bonusComp?->name ?? 'Performance Bonus',
                        'calculation_type' => 'fixed',
                        'rate' => $bonusAmount,
                        'quantity' => 1,
                        'is_taxable' => true,
                        'is_pro_rata' => false,
                        'consent_signed' => true,
                        'source' => 'one_off',
                        'save_to_contract' => false,
                        'notes' => null,
                    ];
                }

                $inputs['lines'] = $existingLines;
            }

            $calculated = $this->calculator->calculate($calcContract, $rules, $company, [
                'wage_sector' => $employee->wage_sector ?: $employee->job_category,
                'night_shift_hours' => $inputs['night_shift_hours'] ?? (float) $item->night_shift_hours,
                ...$inputs,
                ...$this->offCycleInputs($run, $employee->id),
            ]);
            $computedLines = $calculated['computed_lines'] ?? [];
            unset($calculated['computed_lines']);

            $item->update([...$calculated, 'currency' => $contract->currency ?? 'ZMW']);

            $item->lines()->delete();
            if (! empty($computedLines)) {
                $item->lines()->createMany($computedLines);
            }

            // This payslip already shows what was saved, so the contract change must not rebuild it
            // (other draft runs still pick the new contract lines up).
            if (collect($computedLines)->contains(fn ($l) => ! empty($l['save_to_contract']))) {
                app(DraftRunSync::class)->skip($run->id, $employee->id);
                app(DraftRunSync::class)->touch($employee->id);
            }

            // Optionally sync flagged lines back to the employee's active recurring contract (in its own currency)
            $this->syncLinesToContract($contract, $contract->isForeign()
                ? EmployeeContract::convertLines($computedLines, 1 / (float) $run->exchange_rate)
                : $computedLines);

            $this->refreshTotals($run);
            $this->anomalyDetector->scan($run);

            return $item->fresh(['lines']);
        });
    }

    /**
     * Persist any lines marked `save_to_contract` onto the employee's active contract.
     *
     * @param  array<int, array<string, mixed>>  $computedLines
     */
    private function syncLinesToContract(EmployeeContract $contract, array $computedLines): void
    {
        $linesToSync = array_values(array_filter($computedLines, fn ($l) => ! empty($l['save_to_contract'])));
        if (empty($linesToSync)) {
            return;
        }

        $housing = (float) $contract->housing_allowance;
        $transport = (float) $contract->transport_allowance;

        // Seed existing recurring earnings (preserving legacy other/non-taxable if not yet migrated)
        $recurringEarnings = $contract->recurring_earnings ?? [];
        if (empty($recurringEarnings)) {
            if ((float) $contract->other_taxable_allowances > 0) {
                $recurringEarnings[] = [
                    'code' => 'OTHER_TAXABLE',
                    'name' => 'Other Taxable Allowances',
                    'calculation_type' => 'fixed',
                    'rate' => (float) $contract->other_taxable_allowances,
                    'quantity' => 1,
                    'is_taxable' => true,
                    'is_pro_rata' => true,
                ];
            }
            if ((float) $contract->non_taxable_allowances > 0) {
                $recurringEarnings[] = [
                    'code' => 'NON_TAXABLE',
                    'name' => 'Non-Taxable Allowances',
                    'calculation_type' => 'fixed',
                    'rate' => (float) $contract->non_taxable_allowances,
                    'quantity' => 1,
                    'is_taxable' => false,
                    'is_pro_rata' => false,
                ];
            }
        }

        $recurringDeductions = $contract->recurring_deductions ?? [];

        foreach ($linesToSync as $line) {
            if ($line['category'] === 'earning') {
                if ($line['code'] === 'HOUSING' && $line['calculation_type'] === 'fixed') {
                    $housing = (float) $line['rate'];

                    continue;
                }
                if ($line['code'] === 'TRANSPORT' && $line['calculation_type'] === 'fixed') {
                    $transport = (float) $line['rate'];

                    continue;
                }

                $entry = [
                    'pay_component_id' => $line['pay_component_id'],
                    'code' => $line['code'],
                    'name' => $line['name'],
                    'calculation_type' => $line['calculation_type'],
                    'rate' => (float) $line['rate'],
                    'quantity' => (float) $line['quantity'],
                    'amount' => (float) $line['amount'],
                    'is_taxable' => (bool) $line['is_taxable'],
                    'is_pro_rata' => (bool) $line['is_pro_rata'],
                ];

                $recurringEarnings = $this->upsertRecurringEntry($recurringEarnings, $entry);
            } else {
                $entry = [
                    'pay_component_id' => $line['pay_component_id'],
                    'code' => $line['code'],
                    'name' => $line['name'],
                    'calculation_type' => $line['calculation_type'],
                    'rate' => (float) $line['rate'],
                    'quantity' => (float) $line['quantity'],
                    'amount' => (float) $line['amount'],
                    'consent_signed' => (bool) $line['consent_signed'],
                ];

                $recurringDeductions = $this->upsertRecurringEntry($recurringDeductions, $entry);
            }
        }

        $otherTaxableSum = round(collect($recurringEarnings)->where('is_taxable', true)->sum(fn ($e) => (float) ($e['amount'] ?? $e['rate'] ?? 0)), 2);
        $nonTaxableSum = round(collect($recurringEarnings)->where('is_taxable', false)->sum(fn ($e) => (float) ($e['amount'] ?? $e['rate'] ?? 0)), 2);

        $contract->update([
            'housing_allowance' => $housing,
            'transport_allowance' => $transport,
            'other_taxable_allowances' => $otherTaxableSum,
            'non_taxable_allowances' => $nonTaxableSum,
            'recurring_earnings' => array_values($recurringEarnings),
            'recurring_deductions' => array_values($recurringDeductions),
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $existing
     * @param  array<string, mixed>  $entry
     * @return array<int, array<string, mixed>>
     */
    private function upsertRecurringEntry(array $existing, array $entry): array
    {
        $matchKey = ! empty($entry['code']) ? 'code:'.$entry['code'] : 'name:'.strtolower($entry['name']);
        $replaced = false;

        foreach ($existing as $idx => $item) {
            $itemKey = ! empty($item['code']) ? 'code:'.$item['code'] : 'name:'.strtolower((string) ($item['name'] ?? ''));
            if ($itemKey === $matchKey) {
                $existing[$idx] = $entry;
                $replaced = true;
                break;
            }
        }

        if (! $replaced) {
            $existing[] = $entry;
        }

        return $existing;
    }

    public function refreshTotals(PayrollRun $run): void
    {
        $items = $run->items()->get();

        $totalGross = round((float) $items->sum('gross_pay'), 2);
        $totalPaye = round((float) $items->sum('paye'), 2);
        $totalNapsaEmp = round((float) $items->sum('napsa_employee'), 2);
        $totalNapsaEr = round((float) $items->sum('napsa_employer'), 2);
        $totalNhimaEmp = round((float) $items->sum('nhima_employee'), 2);
        $totalNhimaEr = round((float) $items->sum('nhima_employer'), 2);
        $totalSdl = round((float) $items->sum('sdl_employer'), 2);
        $totalWcfcb = round((float) $items->sum('wcfcb_employer'), 2);
        $totalDeductions = round((float) $items->sum('total_deductions'), 2);
        $totalNet = round((float) $items->sum('net_pay'), 2);
        $extraBenefitEr = $items->isNotEmpty()
            ? round((float) \App\Models\PayrollItemBenefit::whereIn('payroll_item_id', $items->pluck('id'))->sum('employer_amount'), 2)
            : 0.0;
        $totalEmployerCost = round($totalGross + $totalNapsaEr + $totalNhimaEr + $totalSdl + $totalWcfcb + $extraBenefitEr, 2);

        $run->update([
            'total_gross' => $totalGross,
            'total_paye' => $totalPaye,
            'total_napsa_employee' => $totalNapsaEmp,
            'total_napsa_employer' => $totalNapsaEr,
            'total_nhima_employee' => $totalNhimaEmp,
            'total_nhima_employer' => $totalNhimaEr,
            'total_sdl' => $totalSdl,
            'total_wcfcb' => $totalWcfcb,
            'total_deductions' => $totalDeductions,
            'total_net' => $totalNet,
            'total_employer_cost' => $totalEmployerCost,
        ]);
    }

    /**
     * Maker-checker: when the employer has dual approval on and another admin exists, the person who
     * prepared or last changed the run cannot approve it. A single-admin employer can still approve alone.
     */
    public function selfApprovalBlockReason(PayrollRun $run, User $approver): ?string
    {
        $company = $run->company;
        if (! $company?->require_dual_approval) {
            return null;
        }

        $preparedBy = array_filter([$run->created_by, $run->last_edited_by]);
        if (! in_array($approver->id, $preparedBy, true)) {
            return null;
        }

        $otherApprovers = User::query()
            ->staffOf($company->id, User::ROLE_ADMIN)
            ->whereKeyNot($approver->id)
            ->exists();

        return $otherApprovers
            ? 'Dual approval is on: you prepared or last changed this payroll, so another admin must approve it.'
            : null;
    }

    /** $viaChain: the employer's approval chain already checked who may approve. */
    public function approveRun(PayrollRun $run, User $approver, bool $viaChain = false): PayrollRun
    {
        if ($run->isLocked()) {
            throw new RuntimeException('Payroll run is already approved.');
        }

        $unresolvedBlockers = $run->anomalyFlags()
            ->where('severity', 'blocker')
            ->whereNull('resolved_at')
            ->count();

        if ($unresolvedBlockers > 0) {
            throw new RuntimeException("Cannot approve payroll: {$unresolvedBlockers} unresolved blocker alert(s) must be resolved first.");
        }

        if (! $viaChain && ($reason = $this->selfApprovalBlockReason($run, $approver))) {
            throw new RuntimeException($reason);
        }

        return DB::transaction(function () use ($run, $approver) {
            // Off-cycle runs: drop payslips nobody added anything to, so no K0 payslips go out.
            if ($run->isOffCycle()) {
                $empty = $run->items()->where('gross_pay', 0)->where('total_deductions', 0)->get();
                foreach ($empty as $item) {
                    $item->lines()->delete();
                    $item->delete();
                }
                if ($run->items()->doesntExist()) {
                    throw new RuntimeException('Add an amount to at least one payslip before approving this run.');
                }
                $this->refreshTotals($run);
            }

            $run->load(['items.employee.activeContract', 'items.lines', 'statutoryRuleVersion']);
            $company = $run->company;
            // Statutory annual leave (min 2 days/month under the Employment Code Act) accrues once a month,
            // on the regular run only: contract override -> org setting -> statutory minimum.
            $minAccrual = (float) $run->statutoryRuleVersion->annual_leave_days_per_month;
            $orgAccrual = $run->isOffCycle() ? 0.0 : max($minAccrual, (float) ($company->leave_accrual_rate ?? $minAccrual));

            foreach ($run->items as $item) {
                $employee = $item->employee;
                $itemAccrual = $run->isOffCycle() ? 0.0 : max($minAccrual, $employee->effectiveLeaveAccrualRate($company, $minAccrual));

                if ($itemAccrual > 0) {
                    app(\App\Services\LeaveService::class)->accrue($employee, $itemAccrual, $run, $approver);
                }

                // Freeze immutable payslip snapshot
                $item->update([
                    'verification_code' => $item->verification_code ?: PayrollItem::newVerificationCode(),
                    'snapshot' => [
                        'company' => $company->only(['name', 'tpin', 'napsa_employer_no', 'nhima_employer_no', 'address', 'email', 'phone']),
                        'employee' => $employee->only(['staff_no', 'full_name', 'nrc_number', 'tpin', 'napsa_ssn', 'nhima_number', 'job_title', 'department', 'bank_name', 'bank_account_no', 'annual_leave_balance']),
                        'rule_version' => $run->statutoryRuleVersion->name,
                        'period' => $run->period,
                        'pay_date' => $run->pay_date->toDateString(),
                        'lines' => $item->lines->map(fn ($l) => $l->only([
                            'category', 'code', 'name', 'calculation_type', 'rate', 'quantity', 'amount', 'is_taxable', 'is_pro_rata', 'consent_signed',
                        ]))->all(),
                    ],
                ]);
            }

            $this->loans->recordPayrollRepayments($run, $approver);
            app(\App\Services\PieceWorkService::class)->markPaidForRun($run);

            $run->update([
                'status' => 'approved',
                'approved_by' => $approver->id,
                'approved_at' => now(),
                'leave_accrued_days' => $orgAccrual,
            ]);

            return $run->fresh();
        });
    }

    /**
     * Regular runs are sequence 0 (one per month). An off-cycle run follows the month's approved regular
     * run, and only one run per month may be open at a time, so "already taxed this month" cannot change
     * under a draft.
     */
    private function nextSequence(string $period, bool $offCycle): int
    {
        $runs = PayrollRun::where('period', $period)->get(['id', 'run_type', 'sequence', 'status']);
        $regular = $runs->firstWhere('sequence', 0);

        if (! $offCycle) {
            if ($regular) {
                throw new RuntimeException("A regular payroll run for {$period} already exists. Use an off-cycle run for extra payments.");
            }

            return 0;
        }

        if (! $regular || ! $regular->isLocked()) {
            throw new RuntimeException("Approve the regular {$period} payroll before adding an off-cycle run, so tax for the month is worked out correctly.");
        }
        if ($runs->contains(fn (PayrollRun $r) => ! $r->isLocked())) {
            throw new RuntimeException("Another {$period} run is still a draft. Approve or delete it first.");
        }

        return (int) $runs->max('sequence') + 1;
    }

    /**
     * Extra calculator inputs for an off-cycle run: no basic, and the month-to-date amounts from this
     * employee's earlier locked runs so PAYE and NAPSA are cumulative for the month.
     *
     * @return array<string, mixed>
     */
    private function offCycleInputs(PayrollRun $run, int $employeeId): array
    {
        if (! $run->isOffCycle()) {
            return [];
        }

        $earlier = PayrollItem::query()
            ->where('employee_id', $employeeId)
            ->whereHas('payrollRun', fn ($q) => $q->where('period', $run->period)
                ->where('sequence', '<', $run->sequence)
                ->whereIn('status', ['approved', 'paid']))
            ->get(['taxable_pay', 'paye', 'napsa_employee', 'napsa_employer', 'napsa_insurable', 'basic_salary', 'gross_pay']);

        $rules = $run->statutoryRuleVersion;
        // Rows saved before napsa_insurable existed: rebuild it from what NAPSA was charged on.
        $insurable = $earlier->sum(fn (PayrollItem $i) => (float) $i->napsa_insurable > 0
            ? (float) $i->napsa_insurable
            : min((float) $rules->napsa_insurable_ceiling, (float) ($rules->napsa_base === 'basic' ? $i->basic_salary : $i->gross_pay)));

        return [
            'exclude_basic' => true,
            'prior' => [
                'taxable_pay' => (float) $earlier->sum('taxable_pay'),
                'paye' => (float) $earlier->sum('paye'),
                'napsa_employee' => (float) $earlier->sum('napsa_employee'),
                'napsa_employer' => (float) $earlier->sum('napsa_employer'),
                'napsa_insurable' => $insurable,
            ],
        ];
    }

    /**
     * Unlock an approved (not yet paid) run for correction. The run as it stood is kept as a revision;
     * leave accrual and loan repayments are reversed and verification codes stop working until it is
     * approved again.
     */
    public function reopenRun(PayrollRun $run, User $by, string $reason): PayrollRun
    {
        if ($run->status !== 'approved') {
            throw new RuntimeException($run->status === 'paid'
                ? 'A paid payroll cannot be reopened. Use a supplementary run to correct it.'
                : 'Only an approved payroll can be reopened.');
        }

        $later = PayrollRun::where('period', $run->period)->where('sequence', '>', $run->sequence)->exists();
        if ($later) {
            throw new RuntimeException('A later run exists for this month. Reopen or delete the latest run first.');
        }

        return DB::transaction(function () use ($run, $by, $reason) {
            $run->load(['items.employee', 'items.lines']);
            $revision = (int) $run->revision + 1;

            PayrollRunRevision::create([
                'company_profile_id' => $run->company_profile_id,
                'payroll_run_id' => $run->id,
                'revision' => $revision,
                'reason' => $reason,
                'totals' => $run->only([
                    'total_gross', 'total_paye', 'total_napsa_employee', 'total_napsa_employer', 'total_nhima_employee',
                    'total_nhima_employer', 'total_sdl', 'total_wcfcb', 'total_deductions', 'total_net', 'total_employer_cost',
                    'approved_by', 'approved_at',
                ]),
                'items' => $run->items->map(fn (PayrollItem $i) => [
                    'employee_id' => $i->employee_id,
                    'name' => $i->employee?->full_name,
                    'gross_pay' => $i->gross_pay,
                    'paye' => $i->paye,
                    'net_pay' => $i->net_pay,
                    'verification_code' => $i->verification_code,
                    'lines' => $i->lines->map->only(['category', 'code', 'name', 'amount'])->all(),
                ])->all(),
                'reopened_by' => $by->id,
            ]);

            $minAccrual = (float) $run->statutoryRuleVersion->annual_leave_days_per_month;
            $fallbackAccrued = (float) ($run->leave_accrued_days ?? ($run->isOffCycle() ? 0 : $minAccrual));
            foreach ($run->items as $item) {
                $itemAccrued = $run->isOffCycle()
                    ? 0.0
                    : ($item->employee?->effectiveLeaveAccrualRate($run->company, $minAccrual) ?? $fallbackAccrued);
                if ($itemAccrued > 0 && $item->employee) {
                    app(\App\Services\LeaveService::class)->accrue($item->employee, $itemAccrued, $run, $by, reverse: true);
                }
                $item->update(['verification_code' => null, 'snapshot' => null, 'pdf_path' => null]);
            }

            $this->loans->reversePayrollRepayments($run, $by);

            $run->update([
                'status' => 'draft',
                'approved_by' => null,
                'approved_at' => null,
                'leave_accrued_days' => null,
                'revision' => $revision,
                'last_edited_by' => $by->id,
                'last_edited_at' => now(),
            ]);

            ActivityLog::record('payroll', "Reopened payroll {$run->displayName()}: {$reason}", route('payroll.show', $run));

            return $run->fresh();
        });
    }

    /**
     * Back pay for a salary increase dated earlier: for each locked regular payslip since the effective
     * month, the difference between the current basic (same pro-rata) and the basic actually paid.
     *
     * @return array{amount: float, months: array<int, array{period: string, paid: float, due: float, difference: float}>}
     */
    public function backPayFor(PayrollItem $item, string $effectivePeriod): array
    {
        $run = $item->payrollRun;
        $contract = $item->employee->activeContract?->forRun($run);
        if (! $contract) {
            throw new RuntimeException('This employee has no active contract.');
        }
        if ($effectivePeriod >= $run->period) {
            throw new RuntimeException('The increase must date from before '.$run->period.'.');
        }

        $months = PayrollItem::query()
            ->where('employee_id', $item->employee_id)
            ->whereHas('payrollRun', fn ($q) => $q->where('sequence', 0)
                ->where('period', '>=', $effectivePeriod)
                ->where('period', '<', $run->period)
                ->whereIn('status', ['approved', 'paid']))
            ->with('payrollRun:id,period')
            ->get()
            ->sortBy(fn (PayrollItem $i) => $i->payrollRun->period)
            ->map(function (PayrollItem $i) use ($contract) {
                $due = round((float) $contract->basic_salary * (float) $i->pro_rata_factor, 2);

                return [
                    'period' => $i->payrollRun->period,
                    'paid' => (float) $i->basic_salary,
                    'due' => $due,
                    'difference' => round(max(0.0, $due - (float) $i->basic_salary), 2),
                ];
            })
            ->values()
            ->all();

        return ['amount' => round(array_sum(array_column($months, 'difference')), 2), 'months' => $months];
    }
}
