<?php

namespace App\Services\WhatsApp;

use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * Non-blocking WhatsApp notification dispatcher for approvals, decisions,
 * onboarding invites, compliance reminders, and platform-owner alerts.
 * Respects per-organisation notification toggles and never breaks core flows.
 */
class WhatsAppNotificationService
{
    public const TOGGLES = [
        'approvals' => [
            'label' => 'Approval alerts',
            'description' => 'Ping HR/managers when a leave request, loan, bank change, or payroll run needs their approval.',
        ],
        'decisions' => [
            'label' => 'Employee decision alerts',
            'description' => 'Notify employees instantly when their leave, loan, or bank change is approved or declined.',
        ],
        'onboarding_invites' => [
            'label' => 'Self-onboarding invites',
            'description' => 'Allow sending private new-hire onboarding links directly on WhatsApp.',
        ],
        'compliance_reminders' => [
            'label' => 'Statutory compliance reminders',
            'description' => 'Remind org admins 7 days and 2 days before ZRA PAYE, NAPSA & NHIMA due dates.',
        ],
        'security_alerts' => [
            'label' => 'Security & unlock-code alerts',
            'description' => 'Notify users when their phone is verified or their document unlock code changes.',
        ],
    ];

    public function __construct(private readonly WaApiClient $waApi) {}

    public function notifyApprovalNeeded(User $approver, CompanyProfile $company, string $title, string $detail, ?string $url = null): bool
    {
        if (! $this->canSend($company, 'approvals')) {
            return false;
        }
        $phone = $approver->phone ?: $approver->employee?->whatsapp_phone;
        if (blank($phone)) {
            return false;
        }

        $msg = "*Approval Needed — {$company->name}*\n\n"
            ."*{$title}*\n{$detail}".($url ? "\n\nReview: {$url}" : '');

        return $this->safeSend($phone, $msg);
    }

    public function notifyDecision(Employee $employee, string $title, string $status, ?string $note = null): bool
    {
        $company = $employee->company ?? \App\Support\Tenant::company();
        if (! $company || ! $this->canSend($company, 'decisions') || blank($employee->whatsapp_phone)) {
            return false;
        }

        $msg = "*{$company->name}*\n"
            ."Hello {$employee->first_name},\n\n"
            ."*{$title}*: ".ucfirst($status).'.'
            .($note ? "\nNote: {$note}" : '');

        return $this->safeSend($employee->whatsapp_phone, $msg);
    }

    public function notifyOnboardingInvite(CompanyProfile $company, string $phone, string $name, string $url): array
    {
        if (! $this->waApi->isConfigured()) {
            return ['ok' => false, 'error' => 'WaAPI is not configured yet.'];
        }
        if (! $company->whatsappAlertEnabled('onboarding_invites')) {
            return ['ok' => false, 'error' => 'Onboarding WhatsApp invites are turned off in Settings → WhatsApp Alerts.'];
        }

        $greeting = $name !== '' ? "Hello {$name}," : 'Hello,';
        $msg = "*Welcome to {$company->name}*\n\n"
            ."{$greeting}\n\n"
            ."Please complete your employee onboarding details (NRC, TPIN, SSN & Bank/MoMo) using this private link:\n{$url}\n\n"
            .'This link stays valid for 14 days.';

        return $this->waApi->sendMessage($phone, $msg);
    }

    public function notifyComplianceReminder(CompanyProfile $company, string $period, float $totalDue, string $dueDate, int $daysLeft): bool
    {
        if (! $this->canSend($company, 'compliance_reminders')) {
            return false;
        }

        $admins = User::query()
            ->where('company_profile_id', $company->id)
            ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_HR])
            ->get();

        $phones = collect();
        foreach ($admins as $admin) {
            $phone = $admin->phone ?: $admin->employee?->whatsapp_phone;
            if (filled($phone)) {
                $phones->push((string) $phone);
            }
        }
        if ($phones->isEmpty() && filled($company->phone)) {
            $phones->push((string) $company->phone);
        }

        $sentAny = false;
        foreach ($phones->unique() as $phone) {
            $msg = "*Statutory Reminder — {$company->name}*\n\n"
                ."ZRA PAYE, NAPSA & NHIMA returns for *{$period}* are due in *{$daysLeft} day(s)* ({$dueDate}).\n"
                .'Estimated total due: *ZMW '.number_format($totalDue, 2)."*\n\n"
                .'Open Statutory Returns in ZamSmart Payroll to export and file.';

            if ($this->safeSend($phone, $msg)) {
                $sentAny = true;
            }
        }

        return $sentAny;
    }

    public function notifySecurityEvent(User $user, ?CompanyProfile $company, string $message): bool
    {
        if ($company && ! $this->canSend($company, 'security_alerts')) {
            return false;
        }
        if (! $this->waApi->isConfigured()) {
            return false;
        }

        $phone = $user->phone ?: $user->employee?->whatsapp_phone;
        if (blank($phone)) {
            return false;
        }

        return $this->safeSend($phone, '*ZamSmart Security Alert*'."\n\n{$message}");
    }

    public function notifySuperAdmin(string $message): bool
    {
        $adminPhone = config('services.waapi.admin_phone');
        if (! $this->waApi->isConfigured() || blank($adminPhone)) {
            return false;
        }

        return $this->safeSend((string) $adminPhone, '*ZamSmart Platform Alert*'."\n\n{$message}");
    }

    private function canSend(CompanyProfile $company, string $key): bool
    {
        return $this->waApi->isConfigured() && $company->whatsappAlertEnabled($key);
    }

    private function safeSend(string $phone, string $message): bool
    {
        try {
            return (bool) ($this->waApi->sendMessage($phone, $message)['ok'] ?? false);
        } catch (\Throwable $e) {
            Log::warning('WhatsAppNotificationService failed: '.$e->getMessage());

            return false;
        }
    }
}
