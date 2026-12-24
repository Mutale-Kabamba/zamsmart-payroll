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
    ) {}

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
                'mailer' => (string) config('mail.default'),
                'fromAddress' => (string) config('mail.from.address'),
                'fromName' => (string) config('mail.from.name'),
                'sentAt' => now(),
            ],
        );
    }
}
