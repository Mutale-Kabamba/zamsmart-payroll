<?php

namespace App\Mail;

use App\Models\CompanyProfile;
use App\Models\PayrollItem;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PayslipMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly PayrollItem $item,
        public readonly CompanyProfile $company,
        public readonly string $pdfRelativePath,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Payslip for {$this->item->payrollRun->period} — {$this->company->name}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.payslip',
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [
            Attachment::fromStorageDisk('local', $this->pdfRelativePath)
                ->as("Payslip-{$this->item->employee->staff_no}-{$this->item->payrollRun->period}.pdf")
                ->withMime('application/pdf'),
        ];
    }
}
