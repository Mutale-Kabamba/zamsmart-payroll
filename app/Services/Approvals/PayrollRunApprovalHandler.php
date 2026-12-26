<?php

namespace App\Services\Approvals;

use App\Models\ActivityLog;
use App\Models\Employee;
use App\Models\User;
use App\Services\Payroll\PayrollRunService;
use App\Services\Payroll\PayslipPdfService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use RuntimeException;

class PayrollRunApprovalHandler implements ApprovalHandler
{
    public function approve(Model $subject, User $by, ?string $note): void
    {
        app(PayrollRunService::class)->approveRun($subject, $by, viaChain: true);
        ActivityLog::record('payroll', "Approved and locked payroll {$subject->displayName()}", route('payroll.show', $subject));

        // Payslips are generated as soon as a run is locked.
        foreach ($subject->items()->get() as $item) {
            app(PayslipPdfService::class)->generate($item, true);
        }
    }

    /** Rejecting sends the run back to the preparers as an editable draft. */
    public function reject(Model $subject, User $by, ?string $note): void
    {
        if ($subject->isLocked()) {
            throw new RuntimeException('This payroll run is already approved.');
        }
    }

    public function isOpen(Model $subject): bool
    {
        return $subject->status === 'draft';
    }

    public function preparers(Model $subject): array
    {
        return array_values(array_unique(array_filter([$subject->created_by, $subject->last_edited_by])));
    }

    public function about(Model $subject): ?Employee
    {
        return null;
    }

    public function amount(Model $subject): ?float
    {
        return round((float) $subject->items()->sum('gross_pay'), 2);
    }

    public function summary(Model $subject): string
    {
        return 'Payroll · '.$subject->displayName().' · K '.number_format((float) $subject->items()->sum('gross_pay'), 2).' gross';
    }

    public function url(Model $subject): string
    {
        return route('payroll.show', $subject);
    }

    /** Draft runs only enter a chain when someone submits them. */
    public function openQuery(): ?Builder
    {
        return null;
    }

    public function requesterNeverApproves(): bool
    {
        return false;
    }
}
