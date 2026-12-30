<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Employee;
use App\Models\PayrollRun;
use App\Models\PieceWorkLog;
use App\Models\User;
use App\Support\Tenant;
use Carbon\Carbon;
use RuntimeException;

/**
 * Piece-rate output logs: supports both direct HR/site manager approval
 * and maker-checker ApprovalService when dual approval or an approval chain is configured.
 */
class PieceWorkService
{
    /** @param array{employee_id: int, work_date: string, unit_label?: ?string, quantity: float|string, rate_per_unit?: float|string|null, hours_worked?: float|string|null, notes?: ?string} $data */
    public function record(array $data, User $by, bool $autoApproveIfSimple = false): PieceWorkLog
    {
        $employee = Employee::with('activeContract')->findOrFail($data['employee_id']);
        $contract = $employee->activeContract;

        $date = Carbon::parse($data['work_date']);
        $unitLabel = trim((string) (($data['unit_label'] ?? null) ?: $contract?->piece_unit_label ?: 'unit'));
        $quantity = round(max(0, (float) $data['quantity']), 2);
        $rate = isset($data['rate_per_unit']) && $data['rate_per_unit'] !== ''
            ? round(max(0, (float) $data['rate_per_unit']), 2)
            : round(max(0, (float) ($contract?->piece_default_rate ?? 0)), 2);
        $hours = round(max(0, (float) ($data['hours_worked'] ?? 0)), 2);
        $total = round($quantity * $rate, 2);

        $log = PieceWorkLog::create([
            'employee_id' => $employee->id,
            'work_date' => $date->toDateString(),
            'period' => $date->format('Y-m'),
            'unit_label' => $unitLabel,
            'quantity' => $quantity,
            'rate_per_unit' => $rate,
            'hours_worked' => $hours,
            'total_amount' => $total,
            'notes' => $data['notes'] ?? null,
            'status' => 'pending',
            'created_by' => $by->id,
        ]);

        ActivityLog::record('payroll', "Logged {$quantity} {$unitLabel}(s) (K".number_format($total, 2).") for {$employee->full_name}", route('piece-work.index'));

        $company = Tenant::company();
        if ($autoApproveIfSimple && ! $company?->require_dual_approval) {
            $this->approve($log, $by);
        } elseif ($company?->require_dual_approval) {
            try {
                app(ApprovalService::class)->start($log, $by, autoApprove: true);
            } catch (RuntimeException) {
                // Leave pending; selfApprovalBlockReason() enforces maker-checker directly on approve().
            }
        }

        return $log->fresh();
    }

    /** Direct HR/site manager approval OR via maker-checker ApprovalService chain. */
    public function approve(PieceWorkLog $log, User $by, bool $viaChain = false): void
    {
        if ($log->status !== 'pending') {
            throw new RuntimeException('This piece-work log has already been dealt with.');
        }
        if (! $viaChain && ($reason = $this->selfApprovalBlockReason($log, $by))) {
            throw new RuntimeException($reason);
        }

        $log->update([
            'status' => 'approved',
            'approved_by' => $by->id,
            'approved_at' => now(),
        ]);

        ActivityLog::record('payroll', "Approved piece-work log K".number_format($log->total_amount, 2)." for {$log->employee->full_name}", route('piece-work.index'));
    }

    public function reject(PieceWorkLog $log, User $by): void
    {
        if ($log->status !== 'pending') {
            throw new RuntimeException('This piece-work log has already been dealt with.');
        }

        $log->update([
            'status' => 'rejected',
            'approved_by' => $by->id,
            'approved_at' => now(),
        ]);
    }

    /** Sum of approved unbilled piece-work earnings for an employee in a period. */
    public function approvedTotalFor(int $employeeId, string $period): float
    {
        return round((float) PieceWorkLog::query()
            ->where('employee_id', $employeeId)
            ->where('period', $period)
            ->where('status', 'approved')
            ->whereNull('payroll_run_id')
            ->sum('total_amount'), 2);
    }

    /** Total hours worked across approved unbilled piece-work logs in a period (for minimum wage checks). */
    public function approvedHoursFor(int $employeeId, string $period): float
    {
        return round((float) PieceWorkLog::query()
            ->where('employee_id', $employeeId)
            ->where('period', $period)
            ->where('status', 'approved')
            ->whereNull('payroll_run_id')
            ->sum('hours_worked'), 2);
    }

    /** Lock approved piece-work logs to a payroll run once the run is approved/paid. */
    public function markPaidForRun(PayrollRun $run): int
    {
        $employeeIds = $run->items()->pluck('employee_id');

        return PieceWorkLog::query()
            ->whereIn('employee_id', $employeeIds)
            ->where('period', $run->period)
            ->where('status', 'approved')
            ->whereNull('payroll_run_id')
            ->update([
                'status' => 'paid',
                'payroll_run_id' => $run->id,
            ]);
    }

    /** Same maker-checker guard as ContractorService when dual approval is on. */
    public function selfApprovalBlockReason(PieceWorkLog $log, User $by): ?string
    {
        $company = Tenant::company();
        if (! $company?->require_dual_approval || $log->created_by !== $by->id) {
            return null;
        }

        $otherReviewer = User::staffOf($company->id, User::ROLE_ADMIN)->whereKeyNot($by->id)->exists();

        return $otherReviewer ? 'Another admin must approve a piece-work log you recorded (dual approval is on).' : null;
    }
}
