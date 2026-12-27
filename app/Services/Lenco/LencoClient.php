<?php

namespace App\Services\Lenco;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Thin client for Lenco's v2 collections API. The secret key never leaves the server. */
class LencoClient
{
    public function enabled(): bool
    {
        return (bool) config('services.lenco.enabled') && filled(config('services.lenco.secret_key'));
    }

    /** Sends a mobile money prompt to the customer's phone. Returns Lenco's "data" object. */
    public function collectMobileMoney(string $reference, string $amount, string $phone, string $operator): array
    {
        $response = $this->http()->post('/collections/mobile-money', [
            'reference' => $reference,
            'amount' => (float) $amount,
            'phone' => $phone,
            'operator' => $operator,
            'country' => 'zm',
            'bearer' => 'merchant',
        ]);

        if (! $response->successful() || ! $response->json('status')) {
            throw new RuntimeException((string) ($response->json('message') ?: 'Lenco could not start the payment.'));
        }

        return (array) $response->json('data');
    }

    /** Looks up a collection by our reference. Null when Lenco has no record of it yet. */
    public function status(string $reference): ?array
    {
        $response = $this->http()->get('/collections/status/'.rawurlencode($reference));

        if ($response->status() === 404) {
            return null;
        }
        if (! $response->successful()) {
            throw new RuntimeException('Lenco status check failed ('.$response->status().').');
        }

        return (array) $response->json('data');
    }

    /** The key Lenco signs webhooks with: SHA-256 hex of the API secret. */
    public static function webhookKey(): string
    {
        return hash('sha256', (string) config('services.lenco.secret_key'));
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl((string) config('services.lenco.base_url'))
            ->withToken((string) config('services.lenco.secret_key'))
            ->acceptJson()
            ->asJson()
            ->timeout(20)
            ->connectTimeout(10);
    }
}
