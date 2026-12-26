<?php

namespace App\Mail;

use App\Models\CompanyProfile;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TestMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly ?CompanyProfile $company = null,
        /** Set when testing an employer's own mail server: [address, name] and a label for the mailer row. */
        public readonly ?array $sentFrom = null,
        public readonly ?string $mailerLabel = null,
    ) {
        if ($sentFrom) {
            $this->from($sentFrom['address'], $sentFrom['name']);
        }
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'ZamSmart Payroll — test email');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.test',
            text: 'emails.text.test',
            with: [
                'mailer' => $this->mailerLabel ?? (string) config('mail.default'),
                'fromAddress' => $this->sentFrom['address'] ?? (string) config('mail.from.address'),
                'fromName' => $this->sentFrom['name'] ?? (string) config('mail.from.name'),
                'sentAt' => now(),
            ],
        );
    }
}
