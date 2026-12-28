<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\BankDetailChange;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Four-eyes control on where salaries are paid. A change to an employee's bank or mobile-money
 * details is held as pending until an admin who did not ask for it approves it; payroll keeps
 * using the current (approved) details meanwhile. A company with a single admin cannot have a
 * second approver, so that admin's own edits apply at once (and are logged).
 */
class BankDetailChangeService
{
    /** Recent changes are flagged on payroll runs paid within this many days. */
    public const RECENT_DAYS = 30;

    /**
     * @param  array<string, mixed>  $input  any of BankDetailChange::FIELDS
     * @return BankDetailChange|null null when nothing changes
     */
    public function propose(Employee $employee, array $input, User $by, string $source, ?string $reason = null): ?BankDetailChange
    {
        $previous = $this->current($employee);
        $proposed = $previous;
        foreach (array_keys(BankDetailChange::FIELDS) as $field) {
            if (array_key_exists($field, $input)) {
                $value = is_string($input[$field]) ? trim($input[$field]) : $input[$field];
                $proposed[$field] = $value === '' ? null : $value;
            }
        }

        if ($proposed === $previous) {
            return null;
        }

        return DB::transaction(function () use ($employee, $previous, $proposed, $by, $source, $reason) {
            // A newer request replaces any older one still waiting.
            BankDetailChange::where('employee_id', $employee->id)->where('status', 'pending')
                ->update(['status' => 'superseded', 'decided_at' => now()]);

            $change = BankDetailChange::create([
                'employee_id' => $employee->id,
                'previous' => $previous,
                'proposed' => $proposed,
                'source' => $source,
                'reason' => $reason,
                'status' => 'pending',
                'requested_by' => $by->id,
            ]);

            ActivityLog::record('banking', "Requested a payment details change for {$employee->full_name}", route('bank-changes.index'));

            // The employer's approval chain decides who approves. A staff change by the only
            // person who could approve it (e.g. a one-admin employer) applies straight away.
            app(ApprovalService::class)->start($change, $by, autoApprove: $source === 'staff');

            return $change->fresh();
        });
    }

    /** $viaChain: the approval chain already checked who may approve (incl. the one-admin exception). */
    public function approve(BankDetailChange $change, User $by, ?string $note = null, bool $viaChain = false): void
    {
        $this->ensurePending($change);
        if (! $viaChain && $change->requested_by === $by->id) {
            throw new RuntimeException('Another admin must approve a change you asked for.');
        }

        // Details changed since the request was made: the request no longer describes the change.
        if ($this->current($change->employee) !== $change->previous) {
            throw new RuntimeException('These payment details were changed after this request was made. Decline it and ask for a new one.');
        }

        DB::transaction(fn () => $this->apply($change, $by, $note));
    }

    public function reject(BankDetailChange $change, User $by, string $note): void
    {
        $this->ensurePending($change);
        $change->update(['status' => 'rejected', 'decided_by' => $by->id, 'decided_at' => now(), 'decision_note' => $note]);
        ActivityLog::record('banking', "Declined a payment details change for {$change->employee->full_name}", route('bank-changes.index'));

        app(\App\Services\WhatsApp\WhatsAppNotificationService::class)->notifyDecision(
            $change->employee,
            'Payment details change request',
            'declined',
            $note
        );
    }

    /** @return array<string, ?string> */
    public function current(Employee $employee): array
    {
        $values = [];
        foreach (array_keys(BankDetailChange::FIELDS) as $field) {
            $value = $employee->{$field};
            $values[$field] = $value === '' ? null : $value;
        }

        return $values;
    }

    private function apply(BankDetailChange $change, User $by, ?string $note): void
    {
        $change->employee->forceFill($change->proposed)->save();
        $change->update(['status' => 'approved', 'decided_by' => $by->id, 'decided_at' => now(), 'decision_note' => $note]);
        ActivityLog::record('banking', "Payment details changed for {$change->employee->full_name}", route('bank-changes.index'));

        app(\App\Services\WhatsApp\WhatsAppNotificationService::class)->notifyDecision(
            $change->employee,
            'Payment details change request',
            'approved',
            $note
        );
    }

    private function ensurePending(BankDetailChange $change): void
    {
        if ($change->status !== 'pending') {
            throw new RuntimeException('This request has already been dealt with.');
        }
    }
}
