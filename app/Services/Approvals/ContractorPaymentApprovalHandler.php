<?php

namespace App\Services\Approvals;

use App\Models\ContractorPayment;
use App\Models\Employee;
use App\Models\User;
use App\Services\ContractorService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ContractorPaymentApprovalHandler implements ApprovalHandler
{
    public function approve(Model $subject, User $by, ?string $note): void
    {
        app(ContractorService::class)->approve($subject, $by, viaChain: true);
    }

    public function reject(Model $subject, User $by, ?string $note): void
    {
        app(ContractorService::class)->reject($subject, $by);
    }

    public function isOpen(Model $subject): bool
    {
        return $subject->status === 'pending';
    }

    public function preparers(Model $subject): array
    {
        return array_filter([$subject->created_by]);
    }

    public function about(Model $subject): ?Employee
    {
        return null;
    }

    public function amount(Model $subject): ?float
    {
        return (float) $subject->gross;
    }

    public function summary(Model $subject): string
    {
        return 'Contractor payment · '.$subject->contractor?->name.' · K '.number_format((float) $subject->gross, 2);
    }

    public function url(Model $subject): string
    {
        return route('contractors.index', ['period' => $subject->period]);
    }

    public function openQuery(): ?Builder
    {
        return ContractorPayment::query()->where('status', 'pending');
    }

    public function requesterNeverApproves(): bool
    {
        return false;
    }
}
