<?php

namespace App\Console\Commands;

use App\Models\CompanyProfile;
use App\Models\PayrollRun;
use App\Services\WhatsApp\WhatsAppNotificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * Sends automated WhatsApp statutory return reminders to company admins
 * 7 days and 2 days before the 10th-of-month ZRA/NAPSA/NHIMA deadline.
 */
class SendComplianceWhatsAppReminders extends Command
{
    protected $signature = 'compliance:send-whatsapp-reminders {--force : Send even if not 7 or 2 days before deadline}';

    protected $description = 'Send WhatsApp statutory compliance reminders to organisation admins before the 10th';

    public function handle(WhatsAppNotificationService $notifier): int
    {
        $today = Carbon::today();
        $deadline = $today->day <= 10
            ? $today->copy()->day(10)
            : $today->copy()->addMonth()->day(10);
        $daysLeft = (int) $today->diffInDays($deadline, false);

        if (! $this->option('force') && ! in_array($daysLeft, [7, 2], true)) {
            $this->info("No reminders due today ({$daysLeft} day(s) until {$deadline->toDateString()}).");

            return self::SUCCESS;
        }

        $companies = CompanyProfile::query()->where('status', CompanyProfile::STATUS_APPROVED)->get();
        $sent = 0;

        if (! app(\App\Services\WhatsApp\WaApiClient::class)->isConfigured()) {
            $this->warn('WaAPI is not configured (check WAAPI_ENABLED, WAAPI_INSTANCE_ID, WAAPI_API_TOKEN).');

            return self::SUCCESS;
        }

        foreach ($companies as $company) {
            if (! $company->whatsappAlertEnabled('compliance_reminders')) {
                $this->line("Skip {$company->name}: compliance_reminders toggle is off.");
                continue;
            }

            $run = PayrollRun::withoutGlobalScopes()
                ->where('company_profile_id', $company->id)
                ->where('sequence', 0)
                ->orderByDesc('period')
                ->orderByDesc('id')
                ->first();

            if (! $run) {
                $this->line("Skip {$company->name}: no regular payroll run found.");
                continue;
            }

            $totalDue = (float) $run->total_paye
                + (float) $run->total_napsa_employee + (float) $run->total_napsa_employer
                + (float) $run->total_nhima_employee + (float) $run->total_nhima_employer
                + (float) $run->total_sdl + (float) $run->total_wcfcb;

            if ($notifier->notifyComplianceReminder($company, (string) $run->period, $totalDue, $deadline->format('d M Y'), $daysLeft)) {
                $this->info("Sent {$company->name} ({$run->period}) — ZMW ".number_format($totalDue, 2));
                $sent++;
            } else {
                $this->line("Skip {$company->name}: no admin/HR/company phone number or WaAPI rejected send.");
            }
        }

        $this->info("Sent compliance WhatsApp reminders to {$sent} organisation(s).");

        return self::SUCCESS;
    }
}
