<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Asks a user to confirm they own their email address (signed, expiring link). */
class VerifyEmailMail extends Mailable
{
    use Queueable, SerializesModels;

    /** How long the link is valid, e.g. "60 minutes" or "2 hours". */
    public readonly string $expiry;

    public function __construct(
        public readonly User $user,
        public readonly string $verifyUrl,
    ) {
        $this->expiry = self::expiryLabel((int) config('auth.verification.expire', 60));
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Confirm your email address — ZamSmart Payroll');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.verify-email',
            text: 'emails.text.verify-email',
        );
    }

    public static function expiryLabel(int $m): string
    {
        return match (true) {
            $m >= 1440 && $m % 1440 === 0 => ($m / 1440).' '.str('day')->plural($m / 1440),
            $m >= 60 && $m % 60 === 0 => ($m / 60).' '.str('hour')->plural($m / 60),
            default => $m.' '.str('minute')->plural($m),
        };
    }
}
