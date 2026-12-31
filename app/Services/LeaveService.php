<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Employee;
use App\Models\LeaveLedgerEntry;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\PayrollRun;
use App\Models\User;
use App\Support\LeaveCalendar;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Leave balances and requests.
 *
 * Annual leave is earned through payroll (Employment Code Act: at least 2 days a month) and kept on
 * employees.annual_leave_balance. Other types have a yearly allowance: what is left is the allowance
 * less approved days starting in that calendar year. Every movement is written to the leave ledger.
 */
class LeaveService
{
    /** @return array<string, array{type: LeaveType, balance: ?float, pending: float, available: ?float}> keyed by code */
    public function balances(Employee $employee, ?int $year = null): array
    {
        $year ??= (int) now()->format('Y');
        $pending = LeaveRequest::where('employee_id', $employee->id)->where('status', 'pending')
            ->selectRaw('leave_type, SUM(days) as total')->groupBy('leave_type')->pluck('total', 'leave_type');

        $rows = [];
        foreach (LeaveType::forCompany() as $type) {
            $balance = $this->balance($employee, $type, $year);
            $waiting = (float) ($pending[$type->code] ?? 0);
            $rows[$type->code] = [
                'type' => $type,
                'balance' => $balance,
                'pending' => $waiting,
                'available' => $balance === null ? null : round($balance - $waiting, 2),
            ];
        }

        return $rows;
    }

    public function balance(Employee $employee, LeaveType $type, ?int $year = null): ?float
    {
        if ($type->accrues) {
            return round((float) $employee->annual_leave_balance, 2);
        }
        if ($type->days_per_year === null) {
            return null;
        }

        return round($type->days_per_year - $this->takenInYear($employee, $type->code, $year ?? (int) now()->format('Y')), 2);
    }

    /**
     * @param  array{leave_type: string, start_date: string, end_date: string, half_day?: bool, reason?: ?string}  $data
     */
    public function request(Employee $employee, array $data, User $by): LeaveRequest
    {
        $type = $this->type($data['leave_type']);
        $start = Carbon::parse($data['start_date'])->startOfDay();
        $end = Carbon::parse($data['end_date'])->startOfDay();
        $days = LeaveCalendar::workingDays($start, $end, (bool) ($data['half_day'] ?? false), $employee->schedule(), (int) $employee->schedule_offset);

        if ($days <= 0) {
            throw new RuntimeException('Those dates fall on days off or public holidays only, so no leave days are needed.');
        }

        $overlap = LeaveRequest::where('employee_id', $employee->id)
            ->whereIn('status', ['pending', 'approved'])
            ->whereDate('start_date', '<=', $end)
            ->whereDate('end_date', '>=', $start)
            ->exists();
        if ($overlap) {
            throw new RuntimeException('These dates overlap leave that is already booked or waiting for approval.');
        }

        $this->ensureEnough($employee, $type, $days, $start->year, includePending: true);

        $request = LeaveRequest::create([
            'employee_id' => $employee->id,
            'leave_type' => $type->code,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'days' => $days,
            'half_day' => $days === 0.5,
            'is_paid' => $type->is_paid,
            'reason' => $data['reason'] ?? null,
            'status' => 'pending',
        ]);

        // The employer's approval chain decides who approves. Staff recording leave with "approve now"
        // approve the steps they may approve; anything further waits for the next approver.
        app(ApprovalService::class)->start($request, $by, autoApprove: $by->isEmployerStaff() && ($data['approve'] ?? false));

        return $request->fresh();
    }

    public function approve(LeaveRequest $request, User $by, ?string $note = null): void
    {
        if ($request->status !== 'pending') {
            throw new RuntimeException('This leave request has already been processed.');
        }
        $type = $this->type($request->leave_type);
        $employee = $request->employee;

        DB::transaction(function () use ($request, $by, $note, $type, $employee) {
            $this->ensureEnough($employee, $type, $request->days, $request->start_date->year, includePending: false);

            $request->update(['status' => 'approved', 'reviewed_by' => $by->id, 'reviewed_at' => now(), 'review_note' => $note]);

            $balanceAfter = null;
            if ($type->accrues) {
                $employee->forceFill(['annual_leave_balance' => round($employee->annual_leave_balance - $request->days, 2)])->save();
                $balanceAfter = $employee->annual_leave_balance;
            } elseif ($type->days_per_year !== null) {
                $balanceAfter = $this->balance($employee, $type, $request->start_date->year);
            }

            $this->ledger($employee, $type->code, 'taken', -$request->days, $balanceAfter, $by,
                $request->start_date->format('d M').' – '.$request->end_date->format('d M Y'), request: $request);
        });

        app(\App\Services\WhatsApp\WhatsAppNotificationService::class)->notifyDecision(
            $employee,
            "Leave request ({$request->days} day(s), ".$request->start_date->format('d M').'–'.$request->end_date->format('d M').')',
            'approved',
            $note
        );
    }

    public function reject(LeaveRequest $request, User $by, ?string $note = null): void
    {
        if ($request->status !== 'pending') {
            throw new RuntimeException('This leave request has already been processed.');
        }
        $request->update(['status' => 'rejected', 'reviewed_by' => $by->id, 'reviewed_at' => now(), 'review_note' => $note]);

        app(\App\Services\WhatsApp\WhatsAppNotificationService::class)->notifyDecision(
            $request->employee,
            "Leave request ({$request->days} day(s), ".$request->start_date->format('d M').'–'.$request->end_date->format('d M').')',
            'declined',
            $note
        );
    }

    /** Cancel leave that has not started yet; approved days go back to the balance. */
    public function cancel(LeaveRequest $request, User $by): void
    {
        if (! in_array($request->status, ['pending', 'approved'], true)) {
            throw new RuntimeException('Only pending or approved leave can be cancelled.');
        }
        if ($request->status === 'approved' && $request->start_date->lte(now()->startOfDay())) {
            throw new RuntimeException('This leave has already started. Record an adjustment instead.');
        }

        DB::transaction(function () use ($request, $by) {
            if ($request->status === 'approved') {
                $type = $this->type($request->leave_type);
                $employee = $request->employee;
                $balanceAfter = null;
                if ($type->accrues) {
                    $employee->forceFill(['annual_leave_balance' => round($employee->annual_leave_balance + $request->days, 2)])->save();
                    $balanceAfter = $employee->annual_leave_balance;
                }
                $request->update(['status' => 'cancelled', 'cancelled_at' => now()]);
                if (! $type->accrues && $type->days_per_year !== null) {
                    $balanceAfter = $this->balance($employee, $type, $request->start_date->year);
                }
                $this->ledger($employee, $type->code, 'reversal', $request->days, $balanceAfter, $by, 'Leave cancelled', request: $request);
            } else {
                $request->update(['status' => 'cancelled', 'cancelled_at' => now()]);
            }
        });
    }

    /** Staff set a new annual balance by hand (employee form). */
    public function adjustAnnual(Employee $employee, float $newBalance, User $by, ?string $note = null): void
    {
        $difference = round($newBalance - (float) $employee->annual_leave_balance, 2);
        if ($difference == 0.0) {
            return;
        }

        $employee->forceFill(['annual_leave_balance' => round($newBalance, 2)])->save();
        $this->ledger($employee, 'annual', 'adjustment', $difference, $employee->annual_leave_balance, $by, $note ?? 'Balance corrected by HR');
        ActivityLog::record('people', "Adjusted {$employee->full_name}'s annual leave by {$difference} days", route('employees.edit', $employee));
    }

    /** Called by payroll approval / reopen. */
    public function accrue(Employee $employee, float $days, PayrollRun $run, ?User $by, bool $reverse = false): void
    {
        if ($days == 0.0) {
            return;
        }
        $signed = $reverse ? -$days : $days;
        $employee->forceFill(['annual_leave_balance' => round((float) $employee->annual_leave_balance + $signed, 2)])->save();
        $this->ledger($employee, 'annual', $reverse ? 'reversal' : 'accrual', $signed, $employee->annual_leave_balance, $by,
            ($reverse ? 'Payroll reopened: ' : 'Payroll ').$run->period, run: $run);
    }

    /**
     * Evaluate statutory ECA pay treatment for sick (s.38), maternity (s.41-45), and Mother's Day (s.47).
     *
     * @return array<string, mixed>|null
     */
    public function ecaAssessment(Employee $employee, string $leaveTypeCode, float $daysRequested, string $subtype = 'standard'): ?array
    {
        $eca = app(\App\Services\Payroll\EcaLeaveComplianceService::class);
        $code = strtolower($leaveTypeCode);

        if ($code === 'sick') {
            $takenLast12m = (float) LeaveRequest::where('employee_id', $employee->id)
                ->where('leave_type', 'sick')
                ->where('status', 'approved')
                ->where('start_date', '>=', now()->subYear()->toDateString())
                ->sum('days');
            $contract = $employee->activeContract;
            $isLongTerm = ! $contract || $contract->contract_type === 'permanent'
                || ($contract->start_date && $contract->end_date && $contract->start_date->diffInMonths($contract->end_date) > 12);

            return $eca->sickLeaveBreakdown($takenLast12m, $daysRequested, $isLongTerm);
        }

        if ($code === 'maternity') {
            return $eca->maternityEligibility($employee, $subtype);
        }

        if (in_array($code, ['mothers_day', 'mother_day'], true)) {
            return ['days_per_month' => $eca->mothersDayDaysPerMonth(), 'is_paid' => true];
        }

        return null;
    }

    /**
     * Find colleagues in the same department with overlapping approved or pending leave
     * so HR/supervisors can avoid understaffing before approving.
     *
     * @return \Illuminate\Support\Collection<int, LeaveRequest>
     */
    public function overlappingDepartmentLeave(LeaveRequest $request)
    {
        $employee = $request->employee;
        if (! $employee || blank($employee->department)) {
            return collect();
        }

        return LeaveRequest::with('employee')
            ->where('id', '!=', $request->id)
            ->whereIn('status', ['approved', 'pending'])
            ->whereDate('start_date', '<=', $request->end_date)
            ->whereDate('end_date', '>=', $request->start_date)
            ->whereHas('employee', fn ($q) => $q->where('department', $employee->department)->where('status', 'active'))
            ->orderBy('start_date')
            ->get();
    }

    private function takenInYear(Employee $employee, string $code, int $year): float
    {
        return (float) LeaveRequest::where('employee_id', $employee->id)
            ->where('leave_type', $code)
            ->where('status', 'approved')
            ->whereYear('start_date', $year)
            ->sum('days');
    }

    private function ensureEnough(Employee $employee, LeaveType $type, float $days, int $year, bool $includePending): void
    {
        if ($type->allow_negative || ! $type->hasLimit()) {
            return;
        }

        $balance = $this->balance($employee, $type, $year);
        if ($includePending) {
            $balance -= (float) LeaveRequest::where('employee_id', $employee->id)->where('leave_type', $type->code)->where('status', 'pending')->sum('days');
        }

        if ($days > round($balance, 2) + 0.001) {
            throw new RuntimeException(sprintf('Not enough %s: %s %s needed, %s available.',
                strtolower($type->name), rtrim(rtrim(number_format($days, 1), '0'), '.'), $days == 1.0 ? 'day' : 'days', rtrim(rtrim(number_format(max(0, $balance), 1), '0'), '.')));
        }
    }

    private function type(string $code): LeaveType
    {
        LeaveType::ensureDefaultsSeeded();
        $type = LeaveType::where('code', $code)->first();
        if (! $type || ! $type->is_active) {
            throw new RuntimeException('That leave type is not available.');
        }

        return $type;
    }

    private function ledger(Employee $employee, string $code, string $entryType, float $days, ?float $balanceAfter, ?User $by, ?string $note, ?LeaveRequest $request = null, ?PayrollRun $run = null): void
    {
        LeaveLedgerEntry::create([
            'company_profile_id' => $employee->company_profile_id,
            'employee_id' => $employee->id,
            'leave_type' => $code,
            'entry_type' => $entryType,
            'days' => round($days, 2),
            'balance_after' => $balanceAfter,
            'leave_request_id' => $request?->id,
            'payroll_run_id' => $run?->id,
            'note' => $note,
            'recorded_by' => $by?->id,
        ]);
    }
}
