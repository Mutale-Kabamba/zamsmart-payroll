<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Tells an existing ZamSmart user they can now work in another employer's workspace. */
class CompanyAccessGrantedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly User $member,
        public readonly User $inviter,
        public readonly string $companyName,
        public readonly string $roleLabel,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "You now have access to {$this->companyName} on ZamSmart Payroll");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.company-access', text: 'emails.text.company-access', with: ['url' => route('login')]);
    }
}
