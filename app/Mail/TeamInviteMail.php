<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Invites a colleague to an employer's ZamSmart workspace as Admin or HR / Accountant. */
class TeamInviteMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly User $member,
        public readonly User $inviter,
        public readonly string $setPasswordUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "{$this->inviter->name} invited you to {$this->member->company->name} on ZamSmart Payroll");
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.team-invite',
            text: 'emails.text.team-invite',
        );
    }
}
