<?php

namespace App\Mail;

use App\Models\Inquiry;
use App\Models\InquiryReply;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** A reply to a contact-form enquiry, written in the Super Admin console. */
class InquiryReplyMail extends Mailable
{
    use Queueable;

    public function __construct(
        public readonly Inquiry $inquiry,
        public readonly InquiryReply $reply,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address((string) cms('site.inquiry_email'), 'ZamSmart Payroll')],
            subject: $this->reply->subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.inquiry-reply',
            text: 'emails.text.inquiry-reply',
        );
    }
}
