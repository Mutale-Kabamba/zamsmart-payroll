<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Set-password link for a Super Admin created with `zamsmart:create-super-admin --invite`. */
class SuperAdminInvitedMail extends Mailable
{
    use Queueable;

    public function __construct(
        public readonly User $user,
        public readonly string $setPasswordUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your ZamSmart Super Admin account — create your password');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.super-admin-invited',
            text: 'emails.text.super-admin-invited',
        );
    }
}
