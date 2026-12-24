<?php

namespace App\Mail;

use App\Models\CompanyProfile;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Sent to ZamSmart Super Admins when an employer applies (or re-applies). */
class EmployerAwaitingVerificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly CompanyProfile $employer,
        public readonly bool $resubmitted = false,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: ($this->resubmitted ? 'Employer re-applied: ' : 'New employer to verify: ').$this->employer->name);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.employer-awaiting-verification',
            text: 'emails.text.employer-awaiting-verification',
        );
    }
}
