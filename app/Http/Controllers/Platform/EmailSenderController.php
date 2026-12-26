<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;

use App\Mail\TestMail;
use App\Models\ActivityLog;
use App\Models\CompanyMailSetting;
use App\Models\CompanyProfile;
use App\Services\Mail\CompanySender;
use App\Support\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

/**
 * Super Admin → Employer Email Senders (Super Admin only for now): per employer, their name and
 * reply-to on ZamSmart's server, or their own SMTP server and From address.
 * Only mail settings are shown here: no employee or payroll data.
 */
class EmailSenderController extends Controller
{
    public const PRESETS = [
        'microsoft' => ['label' => 'Microsoft 365 / Outlook', 'host' => 'smtp.office365.com', 'port' => 587, 'encryption' => 'tls'],
        'google' => ['label' => 'Google Workspace / Gmail', 'host' => 'smtp.gmail.com', 'port' => 587, 'encryption' => 'tls'],
        'zoho' => ['label' => 'Zoho Mail', 'host' => 'smtp.zoho.com', 'port' => 587, 'encryption' => 'tls'],
    ];

    public function index(Request $request): View
    {
        $companies = CompanyProfile::query()->orderBy('name')->get(['id', 'name', 'email', 'status']);
        $settings = CompanyMailSetting::withoutGlobalScopes()->get()->keyBy('company_profile_id');
        $company = $request->filled('company') ? $companies->firstWhere('id', (int) $request->query('company')) : null;

        return view('platform.email-senders', [
            'companies' => $companies,
            'settings' => $settings,
            'company' => $company,
            'setting' => $company ? ($settings[$company->id] ?? new CompanyMailSetting(['mode' => CompanyMailSetting::MODE_PLATFORM])) : null,
            'sender' => $company ? CompanySender::for($company) : null,
            'hasPlanFeature' => $company ? $company->hasFeature('custom_email_sender') : false,
            'presets' => self::PRESETS,
        ]);
    }

    public function update(Request $request, CompanyProfile $company): RedirectResponse
    {
        $setting = $this->setting($company);
        $smtp = $request->input('mode') === CompanyMailSetting::MODE_SMTP;

        $data = $request->validate([
            'from_name' => ['nullable', 'string', 'max:80'],
            'reply_to_address' => ['nullable', 'email', 'max:190'],
            'reply_to_name' => ['nullable', 'string', 'max:80'],
            'mode' => ['required', Rule::in([CompanyMailSetting::MODE_PLATFORM, CompanyMailSetting::MODE_SMTP])],
            'from_address' => [Rule::requiredIf($smtp), 'nullable', 'email', 'max:190'],
            'smtp_host' => [Rule::requiredIf($smtp), 'nullable', 'string', 'max:190', 'regex:/^[A-Za-z0-9.\-]+$/'],
            'smtp_port' => [Rule::requiredIf($smtp), 'nullable', 'integer', Rule::in(CompanyMailSetting::PORTS)],
            'smtp_encryption' => [Rule::requiredIf($smtp), 'nullable', Rule::in(array_keys(CompanyMailSetting::ENCRYPTIONS))],
            'smtp_username' => ['nullable', 'string', 'max:190'],
            'smtp_password' => ['nullable', 'string', 'max:500'],
        ], [
            'smtp_port.in' => 'Use one of the standard mail ports: '.implode(', ', CompanyMailSetting::PORTS).'.',
            'smtp_host.regex' => 'Enter just the server name, e.g. smtp.office365.com.',
        ]);

        if (filled($data['smtp_host'] ?? null) && ($problem = self::hostProblem($data['smtp_host']))) {
            throw ValidationException::withMessages(['smtp_host' => $problem]);
        }

        // A blank password keeps the saved one.
        if (blank($data['smtp_password'] ?? null)) {
            unset($data['smtp_password']);
        }

        $setting->fill($data);
        Tenant::run($company, fn () => $setting->save());

        ActivityLog::record('email', $data['mode'] === CompanyMailSetting::MODE_SMTP
            ? "Set {$company->name}'s emails to go through their own mail server ({$setting->smtp_host}, from {$setting->from_address})"
            : "Updated {$company->name}'s email sender name and reply-to address");

        $message = $smtp && ! $setting->verified_at
            ? 'Saved. Send a test email to switch their mail server on. Until then their emails go through ZamSmart.'
            : 'Email sender saved.';

        return redirect()->route('platform.email-senders.index', ['company' => $company->id])->with('success', $message);
    }

    public function test(Request $request, CompanyProfile $company): RedirectResponse
    {
        $setting = $this->setting($company);

        if (! $setting->exists || $setting->mode !== CompanyMailSetting::MODE_SMTP || ! $setting->hasServer()) {
            return back()->with('error', 'Save the mail server details first.');
        }

        if ($problem = self::hostProblem($setting->smtp_host)) {
            return back()->with('error', $problem);
        }

        $name = trim((string) ($setting->from_name ?: $company->name));

        try {
            Mail::build($setting->mailerConfig())
                ->to($request->user()->email)
                ->send(new TestMail($company, ['address' => $setting->from_address, 'name' => $name], 'SMTP · '.$setting->smtp_host));
        } catch (Throwable $e) {
            Tenant::run($company, fn () => $setting->forceFill(['verified_at' => null, 'last_error' => mb_substr($e->getMessage(), 0, 500), 'failed_at' => now()])->saveQuietly());
            Log::info('Employer mail server test failed', ['company_id' => $company->id, 'error' => $e->getMessage()]);

            return back()->with('error', self::explain($e->getMessage()));
        }

        Tenant::run($company, fn () => $setting->forceFill(['verified_at' => now(), 'last_error' => null, 'failed_at' => null, 'consecutive_failures' => 0])->saveQuietly());
        ActivityLog::record('email', "Tested and switched on {$company->name}'s own mail server ({$setting->smtp_host})");

        $note = $company->hasFeature('custom_email_sender') ? '' : ' Their plan does not include their own mail server, so emails still go through ZamSmart until it does.';

        return back()->with('success', "Test email sent to {$request->user()->email}. {$company->name}'s emails now go out from {$setting->from_address}.{$note}");
    }

    /** Removes the employer's sender settings: their emails go out exactly as before. */
    public function reset(CompanyProfile $company): RedirectResponse
    {
        CompanyMailSetting::withoutGlobalScopes()->where('company_profile_id', $company->id)->delete();
        ActivityLog::record('email', "Reset {$company->name}'s email sender to the ZamSmart default");

        return redirect()->route('platform.email-senders.index', ['company' => $company->id])->with('success', "{$company->name}'s emails now use the standard ZamSmart sender.");
    }

    private function setting(CompanyProfile $company): CompanyMailSetting
    {
        return CompanyMailSetting::withoutGlobalScopes()->firstOrNew(['company_profile_id' => $company->id], ['mode' => CompanyMailSetting::MODE_PLATFORM]);
    }

    /**
     * Refuses servers on private, loopback or link-local addresses, so the form can't be used
     * to reach ZamSmart's own network. Returns a message, or null when the host is fine.
     */
    public static function hostProblem(string $host): ?string
    {
        $host = strtolower(trim($host));

        if ($host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            return 'That mail server is not reachable from the internet. Use your provider\'s public server name.';
        }

        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
        if (! filter_var($host, FILTER_VALIDATE_IP) && function_exists('dns_get_record')) {
            foreach (@dns_get_record($host, DNS_AAAA) ?: [] as $record) {
                $ips[] = $record['ipv6'] ?? null;
            }
        }
        $ips = array_filter($ips);

        if (! $ips) {
            return 'We couldn\'t find that mail server. Check the spelling, e.g. smtp.office365.com.';
        }

        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return 'That mail server is on a private network address. Use your provider\'s public server name.';
            }
        }

        return null;
    }

    private static function explain(string $error): string
    {
        return match (true) {
            str_contains($error, '535') || str_contains($error, 'Authentication') || str_contains($error, 'credentials') || str_contains($error, 'Username and Password not accepted')
                => 'Your mail server rejected the username or password. For Gmail and Microsoft 365 you may need an app password, and "SMTP AUTH" must be allowed on the mailbox.',
            str_contains($error, 'Connection could not be established') || str_contains($error, 'timed out') || str_contains($error, 'Connection refused')
                => 'We couldn\'t connect to your mail server. Check the server name and port (587 for STARTTLS, 465 for SSL).',
            str_contains($error, 'TLS') || str_contains($error, 'SSL') || str_contains($error, 'certificate')
                => 'The secure connection failed. Try STARTTLS on port 587, or SSL on port 465.',
            str_contains($error, '550') || str_contains($error, '553') || str_contains($error, 'not allowed') || str_contains($error, 'Sender address rejected')
                => 'Your mail server won\'t send as that From address. Use an address of the mailbox you signed in with, or one it is allowed to send as.',
            default => 'The test email could not be sent: '.\Illuminate\Support\Str::limit($error, 200),
        };
    }
}
