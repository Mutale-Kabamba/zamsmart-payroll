<?php

namespace App\Services\Lenco;

use App\Models\ActivityLog;
use App\Models\LencoPayment;
use App\Models\SubscriptionInvoice;
use App\Models\User;
use App\Services\PlanGateService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Paying plan invoices through Lenco. Amounts and references are set on the server; a payment
 * only counts once Lenco confirms it (signed webhook or a server-side status check), inside a
 * locked transaction that checks amount and currency and can never credit twice.
 */
class LencoPaymentService
{
    public function __construct(
        private readonly LencoClient $client,
        private readonly PlanGateService $plans,
    ) {}

    /** Sends a mobile money prompt to the payer's phone for the invoice's full amount. */
    public function startMobileMoney(SubscriptionInvoice $invoice, string $phone, string $operator, User $by): LencoPayment
    {
        $payment = $this->newPayment($invoice, 'mobile-money', $by, ['phone' => $phone, 'operator' => $operator]);

        try {
            $data = $this->client->collectMobileMoney($payment->reference, (string) $payment->amount, $phone, $operator);
        } catch (RuntimeException $e) {
            $payment->forceFill(['status' => 'failed', 'reason' => mb_substr($e->getMessage(), 0, 255)])->save();
            Log::warning('Lenco mobile money could not start', ['payment' => $payment->reference, 'error' => $e->getMessage()]);

            throw $e;
        }

        // The first reply is normally "pay-offline" (waiting for the PIN); a fast success is still checked the same way.
        $this->apply($data, 'initiate');

        return $payment->fresh();
    }

    /** Reserves a reference and amount for Lenco's checkout popup (card or mobile money). */
    public function startCheckout(SubscriptionInvoice $invoice, User $by): LencoPayment
    {
        return $this->newPayment($invoice, 'checkout', $by);
    }

    /** Asks Lenco for the latest status of a payment and applies it. */
    public function refresh(LencoPayment $payment): LencoPayment
    {
        $payment->forceFill(['last_checked_at' => now()])->save();
        $data = $this->client->status($payment->reference);

        if ($data) {
            $this->apply($data, 'status-check');
        }

        return $payment->fresh();
    }

    /**
     * Applies a collection as reported by Lenco (webhook, status check or first reply).
     * Returns what happened: ignored | unchanged | successful | failed | amount_mismatch | pending.
     */
    public function apply(array $data, string $source): string
    {
        $reference = (string) ($data['reference'] ?? '');
        if ($reference === '') {
            return 'ignored';
        }

        return DB::transaction(function () use ($data, $reference, $source) {
            $payment = LencoPayment::where('reference', $reference)->lockForUpdate()->first();
            if (! $payment) {
                Log::warning('Lenco collection for an unknown reference', ['reference' => $reference, 'source' => $source]);

                return 'ignored';
            }

            // Already settled one way or the other: retries change nothing.
            if (! $payment->isOpen()) {
                return 'unchanged';
            }

            $status = (string) ($data['status'] ?? '');
            $collectionId = isset($data['id']) ? (string) $data['id'] : null;

            if ($status === 'successful') {
                return $this->markSuccessful($payment, $data, $collectionId, $source);
            }

            if ($status === 'failed') {
                $payment->forceFill([
                    'status' => 'failed',
                    'reason' => mb_substr((string) ($data['reasonForFailure'] ?? 'Payment failed'), 0, 255),
                    'lenco_collection_id' => $collectionId,
                    'lenco_reference' => $data['lencoReference'] ?? null,
                ])->save();

                return 'failed';
            }

            if (in_array($status, LencoPayment::OPEN_STATUSES, true)) {
                $payment->forceFill(['status' => $status, 'lenco_reference' => $data['lencoReference'] ?? $payment->lenco_reference])->save();
            }

            return 'pending';
        });
    }

    /** Payments still waiting more than 10 minutes (up to 2 days): ask Lenco directly in case a webhook was missed. */
    public function reconcile(): array
    {
        $counts = ['checked' => 0, 'successful' => 0, 'failed' => 0, 'errors' => 0];

        LencoPayment::whereIn('status', LencoPayment::OPEN_STATUSES)
            ->where('created_at', '<=', now()->subMinutes(10))
            ->where('created_at', '>=', now()->subDays(2))
            ->orderBy('id')
            ->each(function (LencoPayment $payment) use (&$counts) {
                $counts['checked']++;
                try {
                    $status = $this->refresh($payment)->status;
                    if (isset($counts[$status])) {
                        $counts[$status]++;
                    }
                } catch (\Throwable $e) {
                    $counts['errors']++;
                    Log::warning('Lenco reconciliation check failed', ['payment' => $payment->reference, 'error' => $e->getMessage()]);
                }
            });

        // Older than 2 days and never confirmed: give up so the employer can try again.
        LencoPayment::whereIn('status', LencoPayment::OPEN_STATUSES)->where('created_at', '<', now()->subDays(2))
            ->update(['status' => 'failed', 'reason' => 'Not confirmed by Lenco within 2 days']);

        return $counts;
    }

    private function newPayment(SubscriptionInvoice $invoice, string $channel, User $by, array $extra = []): LencoPayment
    {
        if (! in_array($invoice->status, ['unpaid', 'rejected'], true)) {
            throw new RuntimeException('This invoice is already paid or being checked.');
        }

        if (LencoPayment::where('subscription_invoice_id', $invoice->id)->whereIn('status', LencoPayment::OPEN_STATUSES)->where('created_at', '>=', now()->subMinutes(10))->exists()) {
            throw new RuntimeException('A payment for this invoice is already waiting. Approve it on your phone, or try again in a few minutes.');
        }

        // Amount and currency come from the invoice on the server, never from the browser.
        return LencoPayment::create(array_merge([
            'reference' => 'ZSP-'.Str::upper(Str::random(6)).'-'.str_replace('-', '', (string) Str::uuid()),
            'company_profile_id' => $invoice->company_profile_id,
            'subscription_invoice_id' => $invoice->id,
            'amount' => number_format((float) $invoice->total_amount, 2, '.', ''),
            'currency' => (string) config('services.lenco.currency', 'ZMW'),
            'channel' => $channel,
            'status' => 'pending',
            'initiated_by' => $by->id,
        ], $extra));
    }

    private function markSuccessful(LencoPayment $payment, array $data, ?string $collectionId, string $source): string
    {
        $received = round((float) ($data['amount'] ?? 0), 2);
        $currency = strtoupper((string) ($data['currency'] ?? ''));

        if ($currency !== $payment->currency || $received + 0.001 < (float) $payment->amount) {
            $payment->forceFill([
                'status' => 'amount_mismatch',
                'amount_received' => $received,
                'lenco_collection_id' => $collectionId,
                'reason' => "Received {$currency} {$received}, expected {$payment->currency} {$payment->amount}",
            ])->save();
            Log::critical('Lenco amount/currency mismatch', ['reference' => $payment->reference, 'received' => $received, 'currency' => $currency, 'expected' => (string) $payment->amount]);

            return 'amount_mismatch';
        }

        $payment->forceFill([
            'status' => 'successful',
            'amount_received' => $received,
            'lenco_collection_id' => $collectionId,
            'lenco_reference' => $data['lencoReference'] ?? null,
            'paid_at' => now(),
        ])->save();

        $invoice = SubscriptionInvoice::whereKey($payment->subscription_invoice_id)->lockForUpdate()->first();
        if ($invoice && $invoice->status !== 'paid') {
            $this->plans->markInvoicePaid($invoice, [
                'payment_method' => 'lenco_'.($payment->operator ?: str_replace('-', '_', (string) ($data['type'] ?? 'checkout'))),
                'payment_reference' => $payment->reference,
            ]);
            ActivityLog::query()->create([
                'company_profile_id' => $invoice->company_profile_id,
                'area' => 'billing',
                'description' => "Invoice {$invoice->invoice_no} paid online through Lenco (K".number_format((float) $payment->amount, 2).')',
            ]);
        } elseif ($invoice) {
            Log::warning('Lenco payment received for an invoice that was already paid: refund needed', ['reference' => $payment->reference, 'invoice' => $invoice->invoice_no]);
            $payment->forceFill(['reason' => 'Invoice was already paid: refund this payment'])->save();
        }

        Log::info('Lenco payment confirmed', ['reference' => $payment->reference, 'source' => $source]);

        return 'successful';
    }
}
