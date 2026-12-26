<?php

namespace App\Services\Approvals;

use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Services\LeaveService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class LeaveApprovalHandler implements ApprovalHandler
{
    public function approve(Model $subject, User $by, ?string $note): void
    {
        app(LeaveService::class)->approve($subject, $by, $note);
    }

    public function reject(Model $subject, User $by, ?string $note): void
    {
        app(LeaveService::class)->reject($subject, $by, $note);
    }

    public function isOpen(Model $subject): bool
    {
        return $subject->status === 'pending';
    }

    public function preparers(Model $subject): array
    {
        return [];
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
        $type = str($subject->leave_type)->replace('_', ' ')->title();
        $days = rtrim(rtrim(number_format((float) $subject->days, 1), '0'), '.');

        return "{$type} leave · {$subject->employee?->full_name} · {$days} ".str('day')->plural((float) $subject->days)
            .' ('.$subject->start_date->format('j M').' – '.$subject->end_date->format('j M Y').')';
    }

    public function url(Model $subject): string
    {
        return route('leave.index', ['status' => 'pending']);
    }

    public function openQuery(): ?Builder
    {
        return LeaveRequest::query()->where('status', 'pending');
    }

    public function requesterNeverApproves(): bool
    {
        return false;
    }
}
