<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Contractor;
use App\Models\ContractorPayment;
use App\Models\StatutoryRuleVersion;
use App\Models\User;
use App\Support\Tenant;
use Carbon\Carbon;
use RuntimeException;

/**
 * Payments to contractors and consultants: withholding tax is deducted from the gross invoice and
 * paid to ZRA; no PAYE, NAPSA or NHIMA. Same maker-checker rule as payroll.
 */
class ContractorService
{
    /** @param array{contractor_id: int, payment_date: string, gross: float|string, invoice_no?: ?string, description?: ?string} $data */
    public function record(array $data, User $by): ContractorPayment
    {
        $contractor = Contractor::findOrFail($data['contractor_id']);
        $date = Carbon::parse($data['payment_date']);
        $rules = StatutoryRuleVersion::activeForDate($date->toDateString());
        $gross = round((float) $data['gross'], 2);
        $rate = $contractor->effectiveWhtRate($rules);
        $wht = round($gross * $rate, 2);

        $payment = ContractorPayment::create([
            'contractor_id' => $contractor->id,
            'period' => $date->format('Y-m'),
            'payment_date' => $date->toDateString(),
            'invoice_no' => $data['invoice_no'] ?? null,
            'description' => $data['description'] ?? null,
            'gross' => $gross,
            'wht_rate' => $rate,
            'wht_amount' => $wht,
            'net' => round($gross - $wht, 2),
            'status' => 'pending',
            'created_by' => $by->id,
        ]);

        ActivityLog::record('payroll', "Recorded contractor payment K".number_format($gross, 2)." to {$contractor->name}", route('contractors.index'));

        // The employer's approval chain decides who approves; steps the recorder may approve are approved now.
        app(ApprovalService::class)->start($payment, $by, autoApprove: true);

        return $payment->fresh();
    }

    /** $viaChain: the approval chain already checked who may approve. */
    public function approve(ContractorPayment $payment, User $by, bool $viaChain = false): void
    {
        if ($payment->status !== 'pending') {
            throw new RuntimeException('This payment has already been dealt with.');
        }
        if (! $viaChain && ($reason = $this->selfApprovalBlockReason($payment, $by))) {
            throw new RuntimeException($reason);
        }

        $payment->update(['status' => 'approved', 'approved_by' => $by->id, 'approved_at' => now()]);
        ActivityLog::record('payroll', "Approved contractor payment K".number_format($payment->gross, 2)." to {$payment->contractor->name}", route('contractors.index'));
    }

    public function reject(ContractorPayment $payment, User $by): void
    {
        if ($payment->status !== 'pending') {
            throw new RuntimeException('This payment has already been dealt with.');
        }
        $payment->update(['status' => 'rejected', 'approved_by' => $by->id, 'approved_at' => now()]);
    }

    public function markPaid(ContractorPayment $payment): void
    {
        if ($payment->status !== 'approved') {
            throw new RuntimeException('Approve the payment before marking it paid.');
        }
        $payment->update(['status' => 'paid']);
    }

    /** Same rule as payroll: with dual approval on and another active admin, the recorder cannot approve. */
    public function selfApprovalBlockReason(ContractorPayment $payment, User $by): ?string
    {
        $company = Tenant::company();
        if (! $company?->require_dual_approval || $payment->created_by !== $by->id) {
            return null;
        }

        $otherAdmin = User::staffOf($company->id, User::ROLE_ADMIN)->whereKeyNot($by->id)->exists();

        return $otherAdmin ? 'Another admin must approve a payment you recorded.' : null;
    }
}
