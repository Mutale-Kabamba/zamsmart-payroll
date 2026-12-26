<?php

namespace App\Services\Approvals;

use App\Models\BankDetailChange;
use App\Models\Employee;
use App\Models\User;
use App\Services\BankDetailChangeService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class BankChangeApprovalHandler implements ApprovalHandler
{
    public function approve(Model $subject, User $by, ?string $note): void
    {
        app(BankDetailChangeService::class)->approve($subject, $by, $note, viaChain: true);
    }

    public function reject(Model $subject, User $by, ?string $note): void
    {
        app(BankDetailChangeService::class)->reject($subject, $by, (string) $note);
    }

    public function isOpen(Model $subject): bool
    {
        return $subject->status === 'pending';
    }

    public function preparers(Model $subject): array
    {
        return array_filter([$subject->requested_by]);
    }

    public function about(Model $subject): ?Employee
    {
        return $subject->employee;
    }

    public function amount(Model $subject): ?float
    {
        return null;
    }

    public function summary(Model $subject): string
    {
        return 'Payment details change · '.$subject->employee?->full_name;
    }

    public function url(Model $subject): string
    {
        return route('bank-changes.index');
    }

    public function openQuery(): ?Builder
    {
        return BankDetailChange::query()->where('status', 'pending');
    }

    public function requesterNeverApproves(): bool
    {
        return true;
    }
}
