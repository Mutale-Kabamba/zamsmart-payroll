<?php

namespace App\Console\Commands;

use App\Mail\FilingReminderMail;
use App\Models\CompanyProfile;
use App\Models\User;
use App\Services\ComplianceService;
use App\Support\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendFilingReminders extends Command
{
    protected $signature = 'zamsmart:filing-reminders';

    protected $description = 'Email each employer\'s admins and HR about statutory returns due within a week or overdue';

    public function handle(ComplianceService $compliance): int
    {
        $sent = 0;
        CompanyProfile::where('status', CompanyProfile::STATUS_APPROVED)->each(function (CompanyProfile $company) use ($compliance, &$sent) {
            Tenant::run($company, function () use ($company, $compliance, &$sent) {
                $items = $compliance->needingAttention()->map(fn ($row) => [
                    'label' => $row['label'],
                    'period_label' => $row['period_label'],
                    'amount' => $row['amount'],
                    'due' => $row['due']->format('d M Y'),
                    'overdue' => $row['status'] === 'overdue',
                ])->values()->all();

                if ($items === []) {
                    return;
                }

                $recipients = User::where('company_profile_id', $company->id)
                    ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_HR])
                    ->whereNull('deactivated_at')
                    ->whereNotNull('email_verified_at')
                    ->pluck('email');

                foreach ($recipients as $email) {
                    Mail::to($email)->queue(new FilingReminderMail($company->name, $items));
                    $sent++;
                }
            });
        });

        $this->info("Queued {$sent} reminder ".($sent === 1 ? 'email' : 'emails').'.');

        return self::SUCCESS;
    }
}
