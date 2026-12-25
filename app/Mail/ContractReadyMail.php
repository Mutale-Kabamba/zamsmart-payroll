<?php

namespace App\Mail;

use App\Models\ContractDocument;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Tells an employee their written contract is in the portal waiting for them to read and sign. */
class ContractReadyMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly ContractDocument $doc,
        public readonly string $companyName,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Your employment contract with {$this->companyName} is ready to sign");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.contract-ready', text: 'emails.text.contract-ready', with: [
            'firstName' => strtok((string) $this->doc->get('employee.full_name'), ' '),
            'portalUrl' => route('portal.index').'#contracts',
        ]);
    }
}
