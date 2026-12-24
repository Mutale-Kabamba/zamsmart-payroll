<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContactInquiryMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array{name: string, email: string, phone?: ?string, company?: ?string, topic: string, message: string}  $inquiry
     */
    public function __construct(
        public readonly array $inquiry,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->inquiry['email'], $this->inquiry['name'])],
            subject: "[ZamSmart Contact] {$this->inquiry['topic']} — {$this->inquiry['name']}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.contact-inquiry',
            text: 'emails.text.contact-inquiry',
        );
    }
}
