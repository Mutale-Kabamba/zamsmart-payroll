<?php

namespace App\Mail;

use App\Services\Mail\CompanySender;
use App\Support\Tenant;
use Illuminate\Contracts\Queue\Factory as Queue;
use Illuminate\Mail\Mailable;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * An email an employer sends to its people (payslips, approvals, invites...).
 * At delivery time, including on the queue worker, it takes the employer's sender
 * (see CompanySender); if their own server fails it goes out through ZamSmart instead.
 */
abstract class CompanyMailable extends Mailable
{
    /** The employer this email is from; falls back to the active tenant when sent or queued. */
    public ?int $senderCompanyId = null;

    private bool $senderApplied = false;

    public function fromCompany(?int $companyId): static
    {
        $this->senderCompanyId = $companyId;

        return $this;
    }

    public function queue(Queue $queue)
    {
        $this->senderCompanyId ??= Tenant::id();

        return parent::queue($queue);
    }

    public function send($mailer)
    {
        if ($this->senderApplied) {
            return parent::send($mailer);
        }

        $this->senderCompanyId ??= Tenant::id();
        $fallback = clone $this; // untouched copy, in case the employer's server refuses
        $sender = CompanySender::forCompanyId($this->senderCompanyId);
        $this->applySender($sender);

        if (! $sender->ownServer) {
            return parent::send($mailer);
        }

        try {
            $sent = parent::send($sender->mailer());
            $sender->recordSuccess();

            return $sent;
        } catch (TransportExceptionInterface $e) {
            $sender->recordFailure($e);

            return $fallback->applySender(CompanySender::forCompanyId($this->senderCompanyId, allowOwnServer: false))->send($mailer);
        }
    }

    private function applySender(CompanySender $sender): static
    {
        $this->senderApplied = true;

        if (filled($sender->from['address'])) {
            $this->from($sender->from['address'], $sender->from['name']);
        }

        if ($sender->replyTo && empty($this->replyTo)) {
            $this->replyTo($sender->replyTo['address'], $sender->replyTo['name']);
        }

        return $this;
    }
}
