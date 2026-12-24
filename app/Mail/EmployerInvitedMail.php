<?php

namespace App\Mail;

use App\Models\CompanyProfile;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Sent to an employer admin registered by the Super Admin, with a set-password link. */
class EmployerInvitedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly CompanyProfile $employer,
        public readonly User $user,
        public readonly string $setPasswordUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "{$this->employer->name} is set up on ZamSmart Payroll — create your password");
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.employer-invited',
            text: 'emails.text.employer-invited',
        );
    }
}
