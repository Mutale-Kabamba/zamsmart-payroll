<?php

namespace App\Services\Payroll;

use App\Mail\PayslipMail;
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
            $company = $item->payrollRun->company;

            // Sent through the default mailer (MAIL_MAILER), e.g. Gmail SMTP.
            Mail::to($recipient)->send(new PayslipMail($item, $company, $pdfPath));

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

        $company = $item->payrollRun->company;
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

    /**
     * Sends the payslip directly via WaAPI (PDF document + signed fallback link)
     * and logs the result in payslip_deliveries.
     *
     * @return array{ok: bool, error?: string}
     */
    public function sendViaWaApi(PayrollItem $item): array
    {
        $item->loadMissing(['employee', 'payrollRun.company']);
        $phone = (string) ($item->employee->whatsapp_phone ?? '');
        if ($phone === '') {
            return ['ok' => false, 'error' => 'Employee has no WhatsApp phone number.'];
        }

        $company = $item->payrollRun->company;
        $periodLabel = \Carbon\Carbon::createFromFormat('Y-m', substr((string) $item->payrollRun->period, 0, 7))?->format('F Y') ?? $item->payrollRun->period;
        $payDateLabel = $item->payrollRun->pay_date ? $item->payrollRun->pay_date->format('d M Y') : $periodLabel;
        $signedUrl = URL::temporarySignedRoute(
            'payslips.signed-download',
            now()->addDays(14),
            ['payrollItem' => $item->id]
        );
        $filename = 'Payslip_'.$item->payrollRun->period.'_'.preg_replace('/[^A-Za-z0-9_-]/', '_', $item->employee->staff_no ?: $item->employee->id).'.pdf';

        // Clean executive caption (Option A) — no URL needed when PDF is attached directly.
        $lockLine = $item->employee->hasDocumentLock()
            ? "\n\n🔒 *Protected PDF:* Enter your personal document unlock code to open."
            : '';

        $caption = "*{$company->name}*\n"
            ."*Payslip — {$periodLabel}*\n\n"
            ."Hello {$item->employee->first_name},\n\n"
            ."Your payslip for *{$periodLabel}* is attached as a PDF.\n\n"
            .'• Gross Pay: ZMW '.number_format((float) $item->gross_pay, 2)."\n"
            .'• Deductions: ZMW '.number_format((float) $item->total_deductions, 2)."\n"
            .'• *Net Pay: ZMW '.number_format((float) $item->net_pay, 2)."*\n\n"
            ."Pay Date: {$payDateLabel}\n\n"
            .'Please keep this document confidential. Reply to HR if you have any questions.'
            .$lockLine;

        $waApi = app(\App\Services\WhatsApp\WaApiClient::class);
        $result = $waApi->sendDocument($phone, $signedUrl, $filename, $caption);

        if (! $result['ok']) {
            // Fallback: send plain WhatsApp message containing the signed link
            $fallback = $caption."\n\nDownload PDF (valid 14 days):\n{$signedUrl}";
            $result = $waApi->sendMessage($phone, $fallback);
        }

        PayslipDelivery::create([
            'payroll_item_id' => $item->id,
            'channel' => 'whatsapp_api',
            'recipient' => $phone,
            'status' => $result['ok'] ? 'sent' : 'failed',
            'error_message' => $result['ok'] ? null : ($result['error'] ?? 'WaAPI send failed'),
            'sent_at' => $result['ok'] ? now() : null,
        ]);

        return $result['ok'] ? ['ok' => true] : ['ok' => false, 'error' => $result['error'] ?? 'WaAPI send failed'];
    }
}
