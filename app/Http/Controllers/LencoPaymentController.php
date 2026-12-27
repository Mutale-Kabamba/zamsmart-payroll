<?php

namespace App\Http\Controllers;

use App\Models\LencoPayment;
use App\Models\SubscriptionInvoice;
use App\Services\Lenco\LencoClient;
use App\Services\Lenco\LencoPaymentService;
use App\Support\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

/** Employer admins pay a plan invoice online: mobile money prompt or Lenco's card / mobile money popup. */
class LencoPaymentController extends Controller
{
    public function __construct(
        private readonly LencoPaymentService $payments,
        private readonly LencoClient $client,
    ) {}

    public function mobileMoney(Request $request, SubscriptionInvoice $invoice): RedirectResponse
    {
        $this->ownInvoice($invoice);

        // Accept +26097…, 26097…, 097…, 077…, 057…, 096…, 076…, 056…, 095…, 075…, 055… and normalize to local 0XXXXXXXXX.
        $normalized = \App\Support\ZambiaInput::normalizePhone((string) $request->input('phone', ''));
        if ($normalized && str_starts_with($normalized, '+260')) {
            $request->merge(['phone' => '0'.substr($normalized, 4)]);
        }

        $data = $request->validate([
            'phone' => ['required', 'string', 'regex:/^0[579][5-7]\d{7}$/'],
            'operator' => ['required', Rule::in(array_keys(LencoPayment::OPERATORS))],
        ], ['phone.regex' => 'Enter a valid Zambian mobile number (Airtel 097/077/057, MTN 096/076/056, Zamtel 095/075/055).']);

        try {
            $payment = $this->payments->startMobileMoney($invoice, $data['phone'], $data['operator'], $request->user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['lenco' => $e->getMessage()]);
        }

        return back()->with('lenco_payment', $payment->id)->with('success', match ($payment->status) {
            'successful' => "Payment received. Invoice {$invoice->invoice_no} is paid and your plan is active.",
            'failed' => 'The payment did not go through: '.($payment->reason ?: 'please try again.'),
            default => "Check your phone ({$data['phone']}) and enter your PIN to approve K".number_format((float) $payment->amount, 2).'.',
        });
    }

    /** Reserves a reference for the Lenco popup; the browser gets only the public key, reference and amount. */
    public function checkout(Request $request, SubscriptionInvoice $invoice): JsonResponse
    {
        $this->ownInvoice($invoice);

        try {
            $payment = $this->payments->startCheckout($invoice, $request->user());
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'payment_id' => $payment->id,
            'key' => (string) config('services.lenco.public_key'),
            'reference' => $payment->reference,
            'amount' => (float) $payment->amount,
            'currency' => $payment->currency,
            'email' => $request->user()->email,
            'label' => "ZamSmart invoice {$invoice->invoice_no}",
        ]);
    }

    /** Polled by the billing page (and called after the popup's onSuccess): asks Lenco, never trusts the browser. */
    public function status(Request $request, LencoPayment $payment): JsonResponse
    {
        abort_unless($payment->company_profile_id === Tenant::id(), 404);

        if ($payment->isOpen() && (! $payment->last_checked_at || $payment->last_checked_at->lt(now()->subSeconds(5)))) {
            try {
                $payment = $this->payments->refresh($payment);
            } catch (RuntimeException) {
                // Keep the last known status; the webhook or reconciliation job will catch up.
            }
        }

        return response()->json([
            'status' => $payment->status,
            'reason' => $payment->status === 'failed' ? $payment->reason : null,
            'invoice_paid' => $payment->invoice?->status === 'paid',
        ]);
    }

    private function ownInvoice(SubscriptionInvoice $invoice): void
    {
        abort_unless($this->client->enabled(), 404);
        abort_unless($invoice->company_profile_id === Tenant::id(), 404);
    }
}
