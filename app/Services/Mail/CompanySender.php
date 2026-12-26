<?php

namespace App\Services\Mail;

use App\Mail\MailServerFailingMail;
use App\Models\CompanyMailSetting;
use App\Models\CompanyProfile;
use App\Support\Tenant;
use Illuminate\Mail\Mailer;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Works out who an employer's emails come from.
 *
 * - No settings, or ZamSmart's server: From "{Company} via ZamSmart" <platform address>,
 *   replies to the employer (keeps SPF/DMARC passing, so nothing lands in spam).
 * - Their own SMTP server (custom_email_sender): their From address through their server,
 *   but only once a test send has worked, the plan allows it and it isn't failing.
 */
class CompanySender
{
    private function __construct(
        public readonly ?CompanyProfile $company,
        public readonly ?CompanyMailSetting $setting,
        public readonly array $from,
        public readonly ?array $replyTo,
        public readonly bool $ownServer,
    ) {}

    public static function for(?CompanyProfile $company, bool $allowOwnServer = true): self
    {
        if (! $company) {
            return new self(null, null, self::platformFrom(), null, false);
        }

        $setting = CompanyMailSetting::withoutGlobalScopes()->where('company_profile_id', $company->id)->first();
        $name = trim((string) ($setting?->from_name ?: $company->name));
        $replyAddress = $setting?->reply_to_address ?: $company->email;
        $replyTo = filled($replyAddress) ? ['address' => $replyAddress, 'name' => $setting?->reply_to_name ?: $name] : null;

        if ($allowOwnServer && $setting && self::ownServerUsable($company, $setting)) {
            return new self($company, $setting, ['address' => $setting->from_address, 'name' => $name], $replyTo, true);
        }

        $platform = self::platformFrom();

        // Not set up for this employer: the usual ZamSmart sender, replies to the employer as before.
        if (! $setting) {
            return new self($company, null, $platform, $replyTo, false);
        }

        return new self($company, $setting, [
            'address' => $platform['address'],
            'name' => $name !== '' ? $name.' via '.self::platformName() : $platform['name'],
        ], $replyTo, false);
    }

    public static function forCompanyId(?int $companyId, bool $allowOwnServer = true): self
    {
        $company = $companyId ? CompanyProfile::find($companyId) : null;

        return self::for($company, $allowOwnServer);
    }

    public static function ownServerUsable(CompanyProfile $company, CompanyMailSetting $setting): bool
    {
        return $setting->mode === CompanyMailSetting::MODE_SMTP
            && $setting->hasServer()
            && $setting->verified_at !== null
            && ! $setting->isFailing()
            && $company->hasFeature('custom_email_sender');
    }

    /** An on-demand mailer for the employer's own server. */
    public function mailer(): Mailer
    {
        return Mail::build($this->setting->mailerConfig());
    }

    public function recordSuccess(): void
    {
        if ($this->setting && ($this->setting->consecutive_failures > 0 || $this->setting->last_error)) {
            $this->persist(['consecutive_failures' => 0, 'last_error' => null, 'failed_at' => null]);
        }
    }

    /** Notes a failure on the employer's server; tells their admins once when sending is paused. */
    public function recordFailure(Throwable $e): void
    {
        if (! $this->setting) {
            return;
        }

        $failures = $this->setting->consecutive_failures + 1;
        $this->persist([
            'consecutive_failures' => $failures,
            'last_error' => mb_substr($e->getMessage(), 0, 500),
            'failed_at' => now(),
        ]);

        Log::warning('Employer mail server failed; sent through ZamSmart instead', [
            'company_id' => $this->company?->id, 'failures' => $failures, 'error' => $e->getMessage(),
        ]);

        if ($failures === CompanyMailSetting::MAX_FAILURES && $this->company) {
            $company = $this->company;
            foreach ($company->admins()->get() as $admin) {
                rescue(fn () => Mail::to($admin->email)->send(new MailServerFailingMail($company, $this->setting->last_error)), report: false);
            }
        }
    }

    /** Saves delivery health as this employer, whoever (or whatever worker) is sending. */
    private function persist(array $values): void
    {
        Tenant::run($this->company, fn () => $this->setting->forceFill($values)->saveQuietly());
    }

    public static function platformFrom(): array
    {
        return ['address' => (string) config('mail.from.address'), 'name' => (string) config('mail.from.name')];
    }

    private static function platformName(): string
    {
        return 'ZamSmart';
    }
}
