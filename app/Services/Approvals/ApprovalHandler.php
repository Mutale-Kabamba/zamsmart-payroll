<?php

namespace App\Services\Approvals;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Connects one kind of approvable item to the approval chain: the chain decides WHO approves
 * and WHEN; the handler applies the final decision through the item's existing service.
 */
interface ApprovalHandler
{
    /** The final step approved it: apply the approval (balances, locks, instalments…). */
    public function approve(Model $subject, User $by, ?string $note): void;

    public function reject(Model $subject, User $by, ?string $note): void;

    /** Still waiting for a decision in the item's own terms (e.g. status = pending). */
    public function isOpen(Model $subject): bool;

    /** People who prepared or asked for it (they may not approve it when self-approval is blocked). */
    public function preparers(Model $subject): array;

    /** The employee it is about: their line manager can approve, and they can never approve it. */
    public function about(Model $subject): ?Employee;

    public function amount(Model $subject): ?float;

    /** One line for the approvals inbox and emails, e.g. "Annual leave · Mwansa Banda · 3 days". */
    public function summary(Model $subject): string;

    /** Where staff see the item in full. */
    public function url(Model $subject): string;

    /** Items waiting for a decision that may not have a chain yet (made before chains existed), or null. */
    public function openQuery(): ?Builder;

    /** The requester can never approve this item, even if they are the only approver. */
    public function requesterNeverApproves(): bool;
}
