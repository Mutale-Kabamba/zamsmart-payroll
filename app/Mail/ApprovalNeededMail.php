<?php

namespace App\Mail;

use App\Models\ApprovalRequest;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Tells an approver that something is waiting for them in the approval chain. */
class ApprovalNeededMail extends Mailable
{
    use Queueable, SerializesModels;

    public readonly string $stepLabel;

    public function __construct(
        public readonly ApprovalRequest $approval,
        public readonly User $approver,
        public readonly string $summary,
        public readonly string $actionUrl,
    ) {
        $step = $approval->currentStep();
        $this->stepLabel = ($step['label'] ?? 'Approval').' · step '.$approval->current_step.' of '.$approval->stepCount();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Waiting for your approval: '.str($this->summary)->limit(70));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.approval-needed', text: 'emails.text.approval-needed');
    }
}
