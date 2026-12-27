<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/** Pre-launch checklist: run on the production server (php artisan security:check). Never prints secret values. */
class SecurityCheck extends Command
{
    protected $signature = 'security:check';

    protected $description = 'Check production security settings (debug, HTTPS, cookies, storage, proxies, 2FA, Lenco)';

    public function handle(): int
    {
        $lenco = (bool) config('services.lenco.enabled');
        $checks = [
            ['APP_ENV is production', app()->isProduction()],
            ['APP_DEBUG is off', ! config('app.debug')],
            ['APP_URL uses https://', str_starts_with((string) config('app.url'), 'https://')],
            ['Session cookies are secure-only', (bool) config('session.secure')],
            ['Session cookies are HTTP-only', (bool) config('session.http_only')],
            ['Session driver is database or redis', in_array(config('session.driver'), ['database', 'redis'], true)],
            ['Uploads go to private object storage (FILESYSTEM_DISK=s3)', config('filesystems.default') === 's3'],
            ['Trusted proxies set (TRUSTED_PROXIES)', filled(config('security.trusted_proxies'))],
            ['Two-factor sign-in enforced for staff', (bool) config('security.two_factor.enforce')],
            ['Mail is not the log driver', config('mail.default') !== 'log'],
            ['Lenco: secret and public keys set (when enabled)', ! $lenco || (filled(config('services.lenco.secret_key')) && filled(config('services.lenco.public_key')))],
            ['Lenco: live API URL (when enabled)', ! $lenco || str_starts_with((string) config('services.lenco.base_url'), 'https://api.lenco.co/')],
        ];

        $failed = 0;
        foreach ($checks as [$label, $ok]) {
            $this->line(($ok ? '<info>  PASS</info> ' : '<error>  FAIL</error> ').$label);
            $failed += $ok ? 0 : 1;
        }

        $this->newLine();
        $failed ? $this->warn("{$failed} check(s) need attention.") : $this->info('All checks passed.');
        $this->line('Also run: composer audit');

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
