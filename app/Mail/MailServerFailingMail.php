<?php

namespace App\Mail;

use App\Models\CompanyProfile;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Tells an employer's admins their own mail server keeps refusing mail, so ZamSmart's server is used for now. */
class MailServerFailingMail extends Mailable
{
    use Queueable;

    public function __construct(
        public readonly CompanyProfile $company,
        public readonly ?string $error,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Your email server isn't accepting {$this->company->name}'s messages");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.mail-server-failing', text: 'emails.text.mail-server-failing');
    }
}
