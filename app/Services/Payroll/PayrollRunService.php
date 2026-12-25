<?php

namespace App\Services\Payroll;

use App\Services\LoanService;
use App\Support\Tenant;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\LeaveRequest;
use App\Models\PayComponent;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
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

    public function createDraftRun(string $period, ?string $payDate = null, ?string $notes = null): PayrollRun
    {
        return DB::transaction(function () use ($period, $payDate, $notes) {
            PayComponent::ensureDefaultsSeeded();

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
                'pay_date' => $resolvedPayDate->toDateString(),
                'statutory_rule_version_id' => $rules->id,
                'status' => 'draft',
                'created_by' => auth()->id(),
                'notes' => $notes,
            ]);

            $employees = Employee::query()
                ->where('status', 'active')
                ->with('activeContract')
                ->orderBy('staff_no')
                ->get();

            foreach ($employees as $employee) {
                if (! $employee->activeContract) {
                    continue;
                }

                // Auto-pull approved unpaid leave days falling in this payroll month
                $unpaidLeaveDays = (float) LeaveRequest::query()
                    ->where('employee_id', $employee->id)
                    ->where('status', 'approved')
                    ->where('is_paid', false)
                    ->whereDate('start_date', '<=', $periodEnd)
                    ->whereDate('end_date', '>=', $periodStart)
                    ->sum('days');

                // Contract lines plus this month's loan / salary advance instalments.
                $defaultLines = [
                    ...$this->calculator->buildDefaultLines($employee->activeContract),
                    ...$this->loans->payrollLines($employee, $period),
                ];

                $calculated = $this->calculator->calculate(
                    $employee->activeContract,
                    $rules,
                    $company,
                    [
                        'unpaid_leave_days' => $unpaidLeaveDays,
                        'lines' => $defaultLines,
                    ]
                );

                $computedLines = $calculated['computed_lines'] ?? [];
                unset($calculated['computed_lines']);

                $payrollItem = PayrollItem::create(array_merge($calculated, [
                    'payroll_run_id' => $run->id,
                    'employee_id' => $employee->id,
                ]));

                if (! empty($computedLines)) {
                    $payrollItem->lines()->createMany($computedLines);
                }
            }

            $this->refreshTotals($run);
            $this->anomalyDetector->scan($run);

            return $run->fresh(['items.employee', 'items.lines', 'anomalyFlags']);
        });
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
        $contract = $employee->activeContract;
        $rules = $run->statutoryRuleVersion;
        $company = $run->company;

        $calculated = $this->calculator->calculate($contract, $rules, $company, $inputs);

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
    public function updateItem(PayrollItem $item, array $inputs): PayrollItem
    {
        $run = $item->payrollRun;
        if ($run->isLocked()) {
            throw new RuntimeException('Cannot edit a finalized payroll run.');
        }

        return DB::transaction(function () use ($item, $run, $inputs) {
            if (auth()->id()) {
                $run->forceFill(['last_edited_by' => auth()->id(), 'last_edited_at' => now()])->save();
            }

            $employee = $item->employee()->with('activeContract')->firstOrFail();
            $contract = $employee->activeContract;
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
                    : $this->calculator->buildDefaultLines($contract);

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

            $calculated = $this->calculator->calculate($contract, $rules, $company, $inputs);
            $computedLines = $calculated['computed_lines'] ?? [];
            unset($calculated['computed_lines']);

            $item->update($calculated);

            $item->lines()->delete();
            if (! empty($computedLines)) {
                $item->lines()->createMany($computedLines);
            }

            // Optionally sync flagged lines back to the employee's active recurring contract
            $this->syncLinesToContract($contract, $computedLines);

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
        $totalEmployerCost = round($totalGross + $totalNapsaEr + $totalNhimaEr + $totalSdl + $totalWcfcb, 2);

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
            ->where('company_profile_id', $company->id)
            ->where('role', User::ROLE_ADMIN)
            ->whereNull('deactivated_at')
            ->whereKeyNot($approver->id)
            ->exists();

        return $otherApprovers
            ? 'Dual approval is on: you prepared or last changed this payroll, so another admin must approve it.'
            : null;
    }

    public function approveRun(PayrollRun $run, User $approver): PayrollRun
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

        if ($reason = $this->selfApprovalBlockReason($run, $approver)) {
            throw new RuntimeException($reason);
        }

        return DB::transaction(function () use ($run, $approver) {
            $run->load(['items.employee.activeContract', 'items.lines', 'statutoryRuleVersion']);
            $company = $run->company;
            $leaveAccrual = (float) $run->statutoryRuleVersion->annual_leave_days_per_month;

            foreach ($run->items as $item) {
                $employee = $item->employee;

                // Accrue statutory annual leave (min 2 days/month under Employment Code Act)
                $employee->increment('annual_leave_balance', $leaveAccrual);
                $employee->refresh();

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

            $run->update([
                'status' => 'approved',
                'approved_by' => $approver->id,
                'approved_at' => now(),
            ]);

            return $run->fresh();
        });
    }
}
