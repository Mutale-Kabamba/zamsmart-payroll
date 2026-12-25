<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Daily nudge to an employer's admins and HR about statutory returns due soon or overdue. */
class FilingReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    /** @param array<int, array{label: string, period_label: string, amount: float, due: string, overdue: bool}> $items */
    public function __construct(public readonly string $companyName, public readonly array $items) {}

    public function envelope(): Envelope
    {
        $overdue = count(array_filter($this->items, fn ($i) => $i['overdue']));

        return new Envelope(subject: $overdue
            ? "{$overdue} statutory ".($overdue === 1 ? 'return is' : 'returns are')." overdue for {$this->companyName}"
            : "Statutory returns due soon for {$this->companyName}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.filing-reminder', text: 'emails.text.filing-reminder', with: ['url' => route('compliance.index')]);
    }
}
