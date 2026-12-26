<?php

namespace App\Mail;

use App\Models\ApprovalRequest;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Tells the person who asked (or the employee it is about) the final approval decision. */
class ApprovalDecidedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly ApprovalRequest $approval,
        public readonly User $recipient,
        public readonly string $summary,
        public readonly bool $approved,
        public readonly ?string $note,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: ($this->approved ? 'Approved: ' : 'Not approved: ').str($this->summary)->limit(70));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.approval-decided', text: 'emails.text.approval-decided');
    }
}
