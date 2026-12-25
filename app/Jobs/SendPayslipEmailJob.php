<?php

namespace App\Jobs;

use App\Models\PayrollItem;
use App\Services\Payroll\PayslipDeliveryService;
use App\Support\Tenant;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Emails one payslip in the background. Each attempt is logged as a PayslipDelivery
 * (sent or failed with the reason), so a bad address never stops the rest of the batch.
 */
class SendPayslipEmailJob implements ShouldQueue
{
    use Batchable, Queueable;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(public int $payrollItemId) {}

    public function handle(PayslipDeliveryService $deliveries): void
    {
        if ($this->batch()?->cancelled()) {
            return;
        }

        $item = PayrollItem::withoutGlobalScopes()->with('payrollRun.company')->find($this->payrollItemId);
        if (! $item || ! $item->payrollRun?->company) {
            return;
        }

        // Queue workers have no signed-in user, so set the employer explicitly for tenant-scoped models.
        Tenant::set($item->payrollRun->company);

        try {
            $deliveries->sendEmail($item);
        } finally {
            Tenant::forget();
        }
    }
}
