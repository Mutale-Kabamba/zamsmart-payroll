<?php

namespace App\Services;

use App\Support\Tenant;
use App\Mail\TestMail;
use Illuminate\Support\Facades\Mail;
use Throwable;

class MailTestService
{
    /**
     * Summary of the active mail configuration, safe to show in the UI (no secrets).
     *
     * @return array{mailer: string, host: ?string, port: mixed, username: ?string, from_address: ?string, from_name: ?string, is_gmail: bool, is_configured: bool, verification_required: bool, verification_expire: int}
     */
    public function status(): array
    {
        $mailer = (string) config('mail.default');
        $smtp = config('mail.mailers.smtp', []);
        $host = $smtp['host'] ?? null;

        $isConfigured = match ($mailer) {
            'smtp' => filled($host) && filled($smtp['username'] ?? null) && filled($smtp['password'] ?? null),
            'log', 'array' => false,
            default => true,
        };

        return [
            'mailer' => $mailer,
            'host' => $mailer === 'smtp' ? $host : null,
            'port' => $mailer === 'smtp' ? ($smtp['port'] ?? null) : null,
            'username' => $mailer === 'smtp' ? ($smtp['username'] ?? null) : null,
            'from_address' => config('mail.from.address'),
            'from_name' => config('mail.from.name'),
            'is_gmail' => $mailer === 'smtp' && str_contains((string) $host, 'gmail.com'),
            'is_configured' => $isConfigured,
            'verification_required' => (bool) config('auth.verification.required'),
            'verification_expire' => (int) config('auth.verification.expire', 60),
        ];
    }

    /**
     * Sends a plain test email. Returns null on success, or a readable error message.
     */
    public function send(string $to): ?string
    {
        try {
            Mail::to($to)->send(new TestMail(Tenant::company()));

            return null;
        } catch (Throwable $e) {
            return $this->explain($e->getMessage());
        }
    }

    private function explain(string $error): string
    {
        if (str_contains($error, '535') || str_contains($error, 'Username and Password not accepted') || str_contains($error, 'BadCredentials')) {
            return 'Gmail rejected the login. Make sure MAIL_USERNAME is the full Gmail address and MAIL_PASSWORD is a 16-character App Password (not your normal Gmail password). ('.$error.')';
        }

        if (str_contains($error, 'Connection could not be established') || str_contains($error, 'timed out')) {
            return 'Could not connect to the mail server. Check MAIL_HOST / MAIL_PORT and that outgoing port 587 is not blocked by your network or host. ('.$error.')';
        }

        return $error;
    }
}
