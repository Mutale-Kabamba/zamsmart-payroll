<?php

namespace App\Services\WhatsApp;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Clean HTTP client for WaAPI (https://waapi.app/api/v1).
 * Handles Zambian (097/077/057/096/076/056/095/075/055) and international E.164 normalization.
 */
class WaApiClient
{
    public function isEnabled(): bool
    {
        return (bool) config('services.waapi.enabled', false);
    }

    public function isConfigured(): bool
    {
        return $this->isEnabled()
            && filled(config('services.waapi.instance_id'))
            && filled(config('services.waapi.token'));
    }

    /** Convert any Zambian or E.164 phone number into a WaAPI chatId (e.g. 260971234567@c.us). */
    public static function toChatId(string $phone): ?string
    {
        $raw = trim($phone);
        if ($raw === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $raw);
        if (! $digits) {
            return null;
        }

        // Already starts with +260...
        if (str_starts_with($raw, '+') && strlen($digits) >= 9 && strlen($digits) <= 15) {
            return $digits.'@c.us';
        }

        // Local Zambian mobile format: 097XXXXXXX / 077 / 057 / 096 / 076 / 056 / 095 / 075 / 055
        if (strlen($digits) === 10 && str_starts_with($digits, '0')) {
            return '260'.substr($digits, 1).'@c.us';
        }

        // 9-digit local Zambian mobile without leading 0
        if (strlen($digits) === 9 && preg_match('/^[579]/', $digits)) {
            return '260'.$digits.'@c.us';
        }

        if (strlen($digits) >= 9 && strlen($digits) <= 15) {
            return $digits.'@c.us';
        }

        return null;
    }

    /** @return array{ok: bool, status?: string, error?: string, raw?: mixed} */
    public function status(): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'error' => 'WaAPI is not enabled or missing instance ID / token.'];
        }

        try {
            $res = $this->http()->get($this->endpoint('client/status'));
            if (! $res->successful()) {
                $detail = data_get($res->json(), 'message') ?? data_get($res->json(), 'error') ?? data_get($res->json(), 'data.message');
                $suffix = $detail ? ": {$detail}" : '';

                return ['ok' => false, 'error' => 'WaAPI status check failed (HTTP '.$res->status().')'.$suffix, 'raw' => $res->json()];
            }

            $json = $res->json();

            return [
                'ok' => true,
                'status' => (string) data_get($json, 'clientStatus.instanceStatus', data_get($json, 'status', 'connected')),
                'raw' => $json,
            ];
        } catch (\Throwable $e) {
            Log::warning('WaAPI status error: '.$e->getMessage());

            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /** @return array{ok: bool, chat_id?: string, error?: string, raw?: mixed} */
    public function sendMessage(string $phone, string $message): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'error' => 'WaAPI is not configured.'];
        }

        $chatId = self::toChatId($phone);
        if (! $chatId) {
            return ['ok' => false, 'error' => 'Invalid WhatsApp phone number.'];
        }

        try {
            $res = $this->http()->post($this->endpoint('client/action/send-message'), [
                'chatId' => $chatId,
                'message' => $message,
            ]);

            if (! $res->successful()) {
                $detail = data_get($res->json(), 'message') ?? data_get($res->json(), 'error') ?? data_get($res->json(), 'data.message');
                $suffix = $detail ? ": {$detail}" : '';
                Log::warning('WaAPI sendMessage failed', ['status' => $res->status(), 'body' => $res->body()]);

                return ['ok' => false, 'chat_id' => $chatId, 'error' => 'WaAPI rejected message (HTTP '.$res->status().')'.$suffix];
            }

            return ['ok' => true, 'chat_id' => $chatId, 'raw' => $res->json()];
        } catch (\Throwable $e) {
            Log::warning('WaAPI sendMessage exception: '.$e->getMessage());

            return ['ok' => false, 'chat_id' => $chatId, 'error' => $e->getMessage()];
        }
    }

    /** @return array{ok: bool, chat_id?: string, error?: string, raw?: mixed} */
    public function sendDocument(string $phone, string $mediaUrl, string $filename, string $caption = ''): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'error' => 'WaAPI is not configured.'];
        }

        $chatId = self::toChatId($phone);
        if (! $chatId) {
            return ['ok' => false, 'error' => 'Invalid WhatsApp phone number.'];
        }

        try {
            $res = $this->http()->post($this->endpoint('client/action/send-media'), [
                'chatId' => $chatId,
                'mediaUrl' => $mediaUrl,
                'mediaName' => $filename,
                'mediaCaption' => $caption,
            ]);

            if (! $res->successful()) {
                $detail = data_get($res->json(), 'message') ?? data_get($res->json(), 'error') ?? data_get($res->json(), 'data.message');
                $suffix = $detail ? ": {$detail}" : '';
                Log::warning('WaAPI sendDocument failed', ['status' => $res->status(), 'body' => $res->body()]);

                return ['ok' => false, 'chat_id' => $chatId, 'error' => 'WaAPI rejected media (HTTP '.$res->status().')'.$suffix];
            }

            return ['ok' => true, 'chat_id' => $chatId, 'raw' => $res->json()];
        } catch (\Throwable $e) {
            Log::warning('WaAPI sendDocument exception: '.$e->getMessage());

            return ['ok' => false, 'chat_id' => $chatId, 'error' => $e->getMessage()];
        }
    }

    private function endpoint(string $path): string
    {
        $base = rtrim((string) config('services.waapi.base_url', 'https://waapi.app/api/v1'), '/');
        $instanceId = trim((string) config('services.waapi.instance_id'));

        return "{$base}/instances/{$instanceId}/".ltrim($path, '/');
    }

    private function http()
    {
        return Http::withToken((string) config('services.waapi.token'))
            ->acceptJson()
            ->timeout((int) config('services.waapi.timeout', 15));
    }
}
