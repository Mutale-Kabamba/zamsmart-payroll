<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

/**
 * How an employer's emails are sent: their name and reply-to on ZamSmart's server (every plan),
 * or their own SMTP server and From address (custom_email_sender). The password is encrypted at rest.
 */
class CompanyMailSetting extends Model
{
    use BelongsToCompany;

    public const MODE_PLATFORM = 'platform';

    public const MODE_SMTP = 'smtp';

    /** Own-server sending is paused (falls back to ZamSmart's server) after this many failures in a row. */
    public const MAX_FAILURES = 3;

    public const ENCRYPTIONS = ['tls' => 'STARTTLS (port 587)', 'ssl' => 'SSL/TLS (port 465)', 'none' => 'None'];

    public const PORTS = [25, 465, 587, 2525];

    /** Changing any of these means the server has to be tested again before it is used. */
    private const CONNECTION_FIELDS = ['smtp_host', 'smtp_port', 'smtp_encryption', 'smtp_username', 'smtp_password', 'from_address'];

    protected $guarded = [];

    protected $hidden = ['smtp_password'];

    protected function casts(): array
    {
        return [
            'smtp_password' => 'encrypted',
            'smtp_port' => 'integer',
            'verified_at' => 'datetime',
            'failed_at' => 'datetime',
            'consecutive_failures' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $setting) {
            if ($setting->exists && $setting->isDirty(self::CONNECTION_FIELDS)) {
                $setting->verified_at = null;
                $setting->consecutive_failures = 0;
                $setting->last_error = null;
                $setting->failed_at = null;
            }
        });
    }

    public function company()
    {
        return $this->belongsTo(CompanyProfile::class, 'company_profile_id');
    }

    public function hasServer(): bool
    {
        return filled($this->smtp_host) && filled($this->smtp_port) && filled($this->from_address);
    }

    public function isFailing(): bool
    {
        return $this->consecutive_failures >= self::MAX_FAILURES;
    }

    /** Laravel mailer config for this server (used with Mail::build). */
    public function mailerConfig(): array
    {
        return [
            'transport' => 'smtp',
            'name' => 'company_'.$this->company_profile_id,
            'host' => $this->smtp_host,
            'port' => $this->smtp_port,
            'scheme' => $this->smtp_encryption === 'ssl' ? 'smtps' : 'smtp',
            // STARTTLS must succeed (never silently send in clear); "none" turns TLS off entirely.
            'require_tls' => $this->smtp_encryption === 'tls',
            'auto_tls' => $this->smtp_encryption !== 'none',
            'username' => $this->smtp_username,
            'password' => $this->smtp_password,
            'timeout' => 15,
        ];
    }
}
