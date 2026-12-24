<?php

namespace App\Services\Payroll;

use App\Mail\PayslipMail;
use App\Models\CompanyProfile;
use App\Models\PayrollItem;
use App\Models\PayslipDelivery;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Throwable;

class PayslipDeliveryService
{
    public function __construct(
        private readonly PayslipPdfService $pdfService,
    ) {}

    public function sendEmail(PayrollItem $item): PayslipDelivery
    {
        $item->loadMissing(['employee', 'payrollRun']);
        $recipient = $item->employee->email;

        $delivery = PayslipDelivery::create([
            'payroll_item_id' => $item->id,
            'channel' => 'email',
            'recipient' => $recipient ?: 'missing-email',
            'status' => 'queued',
        ]);

        if (empty($recipient)) {
            $delivery->update([
                'status' => 'failed',
                'error_message' => 'Employee has no email address configured.',
            ]);

            return $delivery;
        }

        try {
            $pdfPath = $this->pdfService->generate($item);
            $company = CompanyProfile::current();

            // Use Resend mailer when RESEND_API_KEY is configured; otherwise fall back to default mailer (log locally)
            $mailer = config('services.resend.key') || env('RESEND_API_KEY') ? 'resend' : config('mail.default');

            Mail::mailer($mailer)->to($recipient)->send(new PayslipMail($item, $company, $pdfPath));

            $delivery->update([
                'status' => 'sent',
                'sent_at' => now(),
                'error_message' => null,
            ]);
        } catch (Throwable $e) {
            $delivery->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);
        }

        return $delivery;
    }

    /**
     * Builds a zero-setup WhatsApp share URL (wa.me) with a signed temporary download link.
     */
    public function buildWhatsAppShareUrl(PayrollItem $item): ?string
    {
        $item->loadMissing(['employee', 'payrollRun']);
        $phone = preg_replace('/\D+/', '', (string) $item->employee->whatsapp_phone);

        if (empty($phone)) {
            return null;
        }

        $company = CompanyProfile::current();
        $signedUrl = URL::temporarySignedRoute(
            'payslips.signed-download',
            now()->addDays(14),
            ['payrollItem' => $item->id]
        );

        $message = "Hello {$item->employee->first_name},\n\n"
            ."Your payslip from *{$company->name}* for *{$item->payrollRun->period}* is ready.\n"
            .'Net Pay: *ZMW '.number_format($item->net_pay, 2)."*\n\n"
            ."Download PDF (valid 14 days):\n{$signedUrl}";

        return "https://wa.me/{$phone}?text=".rawurlencode($message);
    }

    public function logWhatsAppShare(PayrollItem $item): PayslipDelivery
    {
        $item->loadMissing('employee');

        return PayslipDelivery::create([
            'payroll_item_id' => $item->id,
            'channel' => 'whatsapp_link',
            'recipient' => (string) ($item->employee->whatsapp_phone ?: 'unknown'),
            'status' => 'sent',
            'sent_at' => now(),
        ]);
    }
}
