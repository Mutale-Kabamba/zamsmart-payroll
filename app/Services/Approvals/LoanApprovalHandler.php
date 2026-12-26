<?php

namespace App\Services\Approvals;

use App\Models\Employee;
use App\Models\EmployeeLoan;
use App\Models\User;
use App\Services\LoanService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class LoanApprovalHandler implements ApprovalHandler
{
    public function approve(Model $subject, User $by, ?string $note): void
    {
        app(LoanService::class)->approve($subject, $by, $note);
    }

    public function reject(Model $subject, User $by, ?string $note): void
    {
        app(LoanService::class)->reject($subject, $by, (string) $note);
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
        return (float) $subject->principal;
    }

    public function summary(Model $subject): string
    {
        return $subject->typeLabel().' · '.$subject->employee?->full_name.' · K '.number_format((float) $subject->principal, 2);
    }

    public function url(Model $subject): string
    {
        return route('loans.index');
    }

    public function openQuery(): ?Builder
    {
        return EmployeeLoan::query()->where('status', 'pending');
    }

    public function requesterNeverApproves(): bool
    {
        return false;
    }
}
