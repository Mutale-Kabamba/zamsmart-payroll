<?php

namespace App\Services\Payroll;

use App\Models\ActivityLog;
use App\Models\CbaWageScale;
use App\Models\Employee;
use App\Models\PayAdjustmentBatch;
use App\Models\PayrollRun;
use App\Models\ScheduledPayAdjustment;
use App\Models\StatutoryRuleVersion;
use App\Models\User;
use App\Support\StatutoryWageSchedule;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Orchestrates global Salaries / Allowances / Deductions wizard batches:
 * - Dry-run preview with before/after basic pay delta and minimum wage compliance checks
 * - Maker-checker approval (HR initiates -> Admin approves & applies)
 * - Scopes: one_off (draft run), seasonal (YYYY-MM window), contract (permanent)
 * - Safe Basic Pay rule: Basic Pay edits are strictly restricted to contract (permanent) scope
 * - Revert / rollback support using stored previous_snapshot
 */
class PayAdjustmentService
{
    public function __construct(
        private readonly PayrollRunService $runService,
    ) {}

    /**
     * Compute a dry-run preview without modifying any records.
     *
     * @param  array<int, int>  $employeeIds
     * @param  array<string, mixed>  $rules
     * @return array{rows: array<int, array<string, mixed>>, total_basic_delta: float, below_floor_count: int, missing_consent_count: int}
     */
    public function preview(array $employeeIds, string $scope, array $rules): array
    {
        $employees = Employee::query()
            ->whereIn('id', $employeeIds)
            ->with('activeContract')
            ->orderBy('staff_no')
            ->get();

        $statRule = StatutoryRuleVersion::activeForDate(now()->toDateString());
        $cbaScales = CbaWageScale::effectiveOn(now())->get();

        $basicRule = $rules['basic_pay'] ?? null;
        $hasBasicRule = ! empty($basicRule['enabled']) && (float) ($basicRule['value'] ?? 0) != 0.0;
        $lines = $rules['lines'] ?? [];

        $rows = [];
        $totalBasicDelta = 0.0;
        $belowFloorCount = 0;
        $missingConsentCount = 0;

        foreach ($employees as $employee) {
            $contract = $employee->activeContract;
            if (! $contract) {
                continue;
            }

            $oldBasic = (float) $contract->basic_salary;
            $newBasic = ($scope === 'contract' && $hasBasicRule)
                ? $this->computeNewBasic($oldBasic, $basicRule)
                : $oldBasic;
            $delta = round($newBasic - $oldBasic, 2);
            $totalBasicDelta += $delta;

            $floor = StatutoryWageSchedule::resolveFloor($employee, $statRule, $cbaScales);
            $belowFloor = $floor['source'] !== 'exempt'
                && $floor['monthly'] !== null
                && $floor['monthly'] > 0
                && $newBasic < (float) $floor['monthly'];
            if ($belowFloor) {
                $belowFloorCount++;
            }

            $missingConsent = collect($lines)->contains(
                fn ($l) => ($l['category'] ?? '') === 'deduction' && empty($l['consent_signed'])
            );
            if ($missingConsent) {
                $missingConsentCount++;
            }

            $rows[] = [
                'employee_id' => $employee->id,
                'staff_no' => $employee->staff_no,
                'full_name' => $employee->full_name,
                'currency' => $contract->currency ?? 'ZMW',
                'department' => $employee->department ?: '—',
                'old_basic' => $oldBasic,
                'new_basic' => $newBasic,
                'basic_delta' => $delta,
                'below_floor' => $belowFloor,
                'floor_monthly' => $floor['monthly'],
                'floor_label' => $floor['label'],
                'missing_consent' => $missingConsent,
                'lines_count' => count($lines),
            ];
        }

        return [
            'rows' => $rows,
            'total_basic_delta' => round($totalBasicDelta, 2),
            'below_floor_count' => $belowFloorCount,
            'missing_consent_count' => $missingConsentCount,
        ];
    }

    /**
     * Create a batch as pending_approval. HR initiates; Admin approves (or Admin can approve right away).
     *
     * @param  array<string, mixed>  $data
     */
    public function createBatch(array $data, User $by): PayAdjustmentBatch
    {
        $scope = $data['scope'];
        $rules = $data['rules'];

        if ($scope !== 'contract' && ! empty($rules['basic_pay']['enabled'])) {
            throw new RuntimeException('Basic Pay adjustments can only be applied permanently to the contract.');
        }

        $preview = $this->preview($data['target_employee_ids'], $scope, $rules);
        if (empty($preview['rows'])) {
            throw new RuntimeException('None of the selected employees have an active contract.');
        }

        $batch = PayAdjustmentBatch::create([
            'title' => $data['title'],
            'reason' => $data['reason'] ?? null,
            'scope' => $scope,
            'target_type' => $data['target_type'],
            'target_employee_ids' => array_column($preview['rows'], 'employee_id'),
            'rules' => $rules,
            'payroll_run_id' => $scope === 'one_off' ? ($data['payroll_run_id'] ?? null) : null,
            'start_period' => $scope === 'seasonal' ? ($data['start_period'] ?? null) : null,
            'end_period' => $scope === 'seasonal' ? ($data['end_period'] ?? null) : null,
            'status' => PayAdjustmentBatch::STATUS_PENDING,
            'affected_count' => count($preview['rows']),
            'total_basic_delta' => $preview['total_basic_delta'],
            'created_by' => $by->id,
        ]);

        ActivityLog::record('payroll', "Created pay adjustment batch “{$batch->title}” ({$batch->affected_count} staff, pending approval)", route('payroll.adjustments.index'));

        return $batch;
    }

    /** Admin-only approval & atomic application. */
    public function approveAndApply(PayAdjustmentBatch $batch, User $approver, ?string $note = null): PayAdjustmentBatch
    {
        if (! $batch->isPending()) {
            throw new RuntimeException('Only pending adjustment batches can be approved.');
        }

        return DB::transaction(function () use ($batch, $approver, $note) {
            $employees = Employee::query()
                ->whereIn('id', $batch->target_employee_ids ?? [])
                ->with('activeContract')
                ->get();

            $snapshot = [];
            $rules = $batch->rules ?? [];
            $basicRule = $rules['basic_pay'] ?? null;
            $hasBasicRule = $batch->scope === 'contract' && ! empty($basicRule['enabled']) && (float) ($basicRule['value'] ?? 0) != 0.0;
            $lines = $rules['lines'] ?? [];

            if ($batch->scope === 'contract') {
                foreach ($employees as $employee) {
                    $contract = $employee->activeContract;
                    if (! $contract) {
                        continue;
                    }

                    $snapshot[$employee->id] = [
                        'contract_id' => $contract->id,
                        'basic_salary' => (float) $contract->basic_salary,
                        'housing_allowance' => (float) $contract->housing_allowance,
                        'transport_allowance' => (float) $contract->transport_allowance,
                        'recurring_earnings' => $contract->recurring_earnings ?? [],
                        'recurring_deductions' => $contract->recurring_deductions ?? [],
                    ];

                    $newBasic = $hasBasicRule
                        ? $this->computeNewBasic((float) $contract->basic_salary, $basicRule)
                        : (float) $contract->basic_salary;

                    $earnings = $contract->recurring_earnings ?? [];
                    $deductions = $contract->recurring_deductions ?? [];

                    foreach ($lines as $line) {
                        if (($line['category'] ?? 'earning') === 'deduction') {
                            $deductions = $this->upsertOrRemoveLine($deductions, $line, $newBasic);
                        } else {
                            $earnings = $this->upsertOrRemoveLine($earnings, $line, $newBasic);
                        }
                    }

                    $contract->update([
                        'basic_salary' => $newBasic,
                        'recurring_earnings' => array_values($earnings),
                        'recurring_deductions' => array_values($deductions),
                    ]);
                }
            } elseif ($batch->scope === 'seasonal') {
                foreach ($employees as $employee) {
                    foreach ($lines as $line) {
                        if (($line['action'] ?? 'add') === 'remove') {
                            continue;
                        }
                        ScheduledPayAdjustment::create([
                            'pay_adjustment_batch_id' => $batch->id,
                            'employee_id' => $employee->id,
                            'category' => ($line['category'] ?? 'earning') === 'deduction' ? 'deduction' : 'earning',
                            'code' => ! empty($line['code']) ? strtoupper((string) $line['code']) : null,
                            'name' => trim((string) ($line['name'] ?? 'Adjustment')),
                            'calculation_type' => $line['calculation_type'] ?? 'fixed',
                            'rate' => (float) ($line['rate'] ?? 0),
                            'quantity' => (float) ($line['quantity'] ?? 1),
                            'is_taxable' => ($line['category'] ?? 'earning') === 'earning' ? (bool) ($line['is_taxable'] ?? true) : false,
                            'is_pro_rata' => ($line['category'] ?? 'earning') === 'earning' ? (bool) ($line['is_pro_rata'] ?? false) : false,
                            'consent_signed' => (bool) ($line['consent_signed'] ?? true),
                            'start_period' => $batch->start_period,
                            'end_period' => $batch->end_period,
                            'is_active' => true,
                        ]);
                    }
                }
            } elseif ($batch->scope === 'one_off') {
                $run = PayrollRun::find($batch->payroll_run_id);
                if (! $run || $run->isLocked()) {
                    throw new RuntimeException('The target draft payroll run is locked or no longer exists.');
                }

                $items = $run->items()->whereIn('employee_id', $batch->target_employee_ids ?? [])->with('lines')->get();
                foreach ($items as $item) {
                    $existingLines = $item->lines->map(fn ($l) => $l->only([
                        'pay_component_id', 'category', 'code', 'name', 'calculation_type', 'rate', 'quantity',
                        'is_taxable', 'is_pro_rata', 'consent_signed', 'source', 'save_to_contract', 'notes',
                    ]))->values()->all();

                    $snapshot[$item->employee_id] = [
                        'payroll_item_id' => $item->id,
                        'lines' => $existingLines,
                    ];

                    $updatedLines = $existingLines;
                    foreach ($lines as $line) {
                        $updatedLines = $this->upsertOrRemoveLine($updatedLines, array_merge($line, ['source' => 'one_off']), (float) $item->basic_salary);
                    }

                    $this->runService->updateItem($item, [
                        'working_days_in_month' => $item->working_days_in_month,
                        'unpaid_leave_days' => (float) $item->unpaid_leave_days,
                        'overtime_normal_hours' => (float) $item->overtime_normal_hours,
                        'overtime_holiday_hours' => (float) $item->overtime_holiday_hours,
                        'night_shift_hours' => (float) $item->night_shift_hours,
                        'lines' => array_values($updatedLines),
                    ]);
                }
            }

            $batch->update([
                'status' => PayAdjustmentBatch::STATUS_APPLIED,
                'previous_snapshot' => $snapshot,
                'approved_by' => $approver->id,
                'approved_at' => now(),
                'decision_note' => $note,
            ]);

            ActivityLog::record('payroll', "Approved & applied pay adjustment batch “{$batch->title}” ({$batch->scope}, {$batch->affected_count} staff)", route('payroll.adjustments.index'));

            return $batch->fresh();
        });
    }

    public function reject(PayAdjustmentBatch $batch, User $approver, ?string $note = null): PayAdjustmentBatch
    {
        if (! $batch->isPending()) {
            throw new RuntimeException('Only pending adjustment batches can be rejected.');
        }

        $batch->update([
            'status' => PayAdjustmentBatch::STATUS_REJECTED,
            'approved_by' => $approver->id,
            'approved_at' => now(),
            'decision_note' => $note,
        ]);

        ActivityLog::record('payroll', "Rejected pay adjustment batch “{$batch->title}”", route('payroll.adjustments.index'));

        return $batch->fresh();
    }

    /** Revert an applied batch (deactivates seasonal rows, restores draft lines, or restores contract snapshot). */
    public function revert(PayAdjustmentBatch $batch, User $by): PayAdjustmentBatch
    {
        if (! $batch->isApplied()) {
            throw new RuntimeException('Only applied batches can be reverted.');
        }

        return DB::transaction(function () use ($batch, $by) {
            $snapshot = $batch->previous_snapshot ?? [];

            if ($batch->scope === 'seasonal') {
                $batch->scheduledAdjustments()->update(['is_active' => false]);
            } elseif ($batch->scope === 'one_off') {
                $run = PayrollRun::find($batch->payroll_run_id);
                if (! $run || $run->isLocked()) {
                    throw new RuntimeException('Cannot revert: the target payroll run is locked or deleted.');
                }

                foreach ($snapshot as $entry) {
                    $item = $run->items()->find($entry['payroll_item_id'] ?? null);
                    if (! $item) {
                        continue;
                    }
                    $this->runService->updateItem($item, [
                        'working_days_in_month' => $item->working_days_in_month,
                        'unpaid_leave_days' => (float) $item->unpaid_leave_days,
                        'overtime_normal_hours' => (float) $item->overtime_normal_hours,
                        'overtime_holiday_hours' => (float) $item->overtime_holiday_hours,
                        'night_shift_hours' => (float) $item->night_shift_hours,
                        'lines' => $entry['lines'] ?? [],
                    ]);
                }
            } elseif ($batch->scope === 'contract') {
                foreach ($snapshot as $employeeId => $entry) {
                    $employee = Employee::with('activeContract')->find($employeeId);
                    $contract = $employee?->activeContract;
                    if (! $contract || ($entry['contract_id'] ?? null) !== $contract->id) {
                        continue;
                    }
                    $contract->update([
                        'basic_salary' => (float) $entry['basic_salary'],
                        'housing_allowance' => (float) $entry['housing_allowance'],
                        'transport_allowance' => (float) $entry['transport_allowance'],
                        'recurring_earnings' => $entry['recurring_earnings'] ?? [],
                        'recurring_deductions' => $entry['recurring_deductions'] ?? [],
                    ]);
                }
            }

            $batch->update([
                'status' => PayAdjustmentBatch::STATUS_REVERTED,
                'reverted_by' => $by->id,
                'reverted_at' => now(),
            ]);

            ActivityLog::record('payroll', "Reverted pay adjustment batch “{$batch->title}”", route('payroll.adjustments.index'));

            return $batch->fresh();
        });
    }

    /** @param array<string, mixed> $basicRule */
    public function computeNewBasic(float $current, array $basicRule): float
    {
        $mode = $basicRule['mode'] ?? 'increase_percent';
        $value = (float) ($basicRule['value'] ?? 0);
        $roundTo = (float) ($basicRule['round_to'] ?? 0);

        $next = match ($mode) {
            'increase_percent' => $current * (1 + ($value / 100)),
            'decrease_percent' => $current * (1 - ($value / 100)),
            'increase_fixed' => $current + $value,
            'decrease_fixed' => $current - $value,
            'set_exact' => $value,
            default => $current,
        };

        $next = max(0.0, $next);
        if ($roundTo > 0) {
            $next = round($next / $roundTo) * $roundTo;
        }

        return round($next, 2);
    }

    /**
     * @param  array<int, array<string, mixed>>  $existing
     * @param  array<string, mixed>  $incoming
     * @return array<int, array<string, mixed>>
     */
    private function upsertOrRemoveLine(array $existing, array $incoming, float $basicSalary): array
    {
        $action = $incoming['action'] ?? 'add';
        $matchKey = strtolower(trim((string) ($incoming['code'] ?? $incoming['name'] ?? '')));

        $filtered = array_values(array_filter($existing, function ($row) use ($matchKey) {
            $rowKey = strtolower(trim((string) ($row['code'] ?? $row['name'] ?? '')));

            return $rowKey !== $matchKey;
        }));

        if ($action === 'remove') {
            return $filtered;
        }

        $calcType = $incoming['calculation_type'] ?? 'fixed';
        $rate = (float) ($incoming['rate'] ?? 0);
        $qty = max(0.0, (float) ($incoming['quantity'] ?? 1));
        $amount = match ($calcType) {
            'percentage_basic', 'percentage_gross' => round($basicSalary * ($rate / 100), 2),
            'rate_x_qty' => round($rate * $qty, 2),
            default => round($rate, 2),
        };

        $filtered[] = [
            'pay_component_id' => ! empty($incoming['pay_component_id']) ? (int) $incoming['pay_component_id'] : null,
            'category' => ($incoming['category'] ?? 'earning') === 'deduction' ? 'deduction' : 'earning',
            'code' => ! empty($incoming['code']) ? strtoupper((string) $incoming['code']) : null,
            'name' => trim((string) ($incoming['name'] ?? 'Adjustment')),
            'calculation_type' => $calcType,
            'rate' => $rate,
            'quantity' => $qty,
            'amount' => $amount,
            'is_taxable' => ($incoming['category'] ?? 'earning') === 'earning' ? (bool) ($incoming['is_taxable'] ?? true) : false,
            'is_pro_rata' => ($incoming['category'] ?? 'earning') === 'earning' ? (bool) ($incoming['is_pro_rata'] ?? false) : false,
            'consent_signed' => (bool) ($incoming['consent_signed'] ?? true),
            'source' => $incoming['source'] ?? 'contract',
            'save_to_contract' => false,
            'notes' => $incoming['notes'] ?? null,
        ];

        return $filtered;
    }
}
