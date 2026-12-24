<?php

namespace App\Mail;

use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class DocumentRequestedMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  Collection<int, EmployeeDocument>  $documents
     */
    public function __construct(
        public readonly Employee $employee,
        public readonly Collection $documents,
        public readonly CompanyProfile $company,
    ) {}

    public function envelope(): Envelope
    {
        $count = $this->documents->count();
        $subject = $count === 1
            ? "Action Required: Please Upload {$this->documents->first()->title} — {$this->company->name}"
            : "Action Required: {$count} Documents Requested — {$this->company->name}";

        return new Envelope(
            subject: $subject,
            replyTo: $this->company->email ? [new Address($this->company->email, $this->company->name)] : [],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.document-requested',
            text: 'emails.text.document-requested',
        );
    }
}
