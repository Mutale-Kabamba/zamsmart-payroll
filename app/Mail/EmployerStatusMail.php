<?php

namespace App\Mail;

use App\Models\CompanyProfile;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells an employer's admin about their account status:
 * received | approved | rejected | suspended | reactivated
 */
class EmployerStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public const SUBJECTS = [
        'received' => 'We received your ZamSmart Payroll application',
        'approved' => 'Your employer account is approved',
        'rejected' => 'Your ZamSmart Payroll application needs attention',
        'suspended' => 'Your employer account has been suspended',
        'reactivated' => 'Your employer account is active again',
    ];

    public function __construct(
        public readonly CompanyProfile $employer,
        public readonly string $event,
        public readonly string $recipientName,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: (self::SUBJECTS[$this->event] ?? 'ZamSmart Payroll account update').' — '.$this->employer->name);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.employer-status',
            text: 'emails.text.employer-status',
            with: ['firstName' => strtok($this->recipientName, ' ') ?: $this->recipientName],
        );
    }
}
