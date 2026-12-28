<?php

namespace App\Services\WhatsApp;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

/**
 * Generates, sends, and verifies 6-digit WhatsApp OTP codes via WaAPI.
 * Codes are stored hashed in cache for 10 minutes with a 5-attempt lockout.
 */
class WhatsAppOtpService
{
    public const TTL_MINUTES = 10;

    public const MAX_ATTEMPTS = 5;

    public function __construct(private readonly WaApiClient $waApi) {}

    /** @return array{ok: bool, error?: string, expires_in?: int} */
    public function sendOtp(User $user, string $phone): array
    {
        $chatId = WaApiClient::toChatId($phone);
        if (! $chatId) {
            return ['ok' => false, 'error' => 'Enter a valid WhatsApp phone number.'];
        }

        $code = (string) random_int(100000, 999999);
        $key = $this->cacheKey($user->id);

        Cache::put($key, [
            'hash' => Hash::make($code),
            'phone' => $phone,
            'chat_id' => $chatId,
            'attempts' => 0,
        ], now()->addMinutes(self::TTL_MINUTES));

        $app = config('app.name', 'ZamSmart Payroll');
        $message = "Your {$app} verification code is: *{$code}*\n\nThis code expires in ".self::TTL_MINUTES." minutes. Do not share it with anyone.";

        $sent = $this->waApi->sendMessage($phone, $message);
        if (! $sent['ok']) {
            Cache::forget($key);

            return ['ok' => false, 'error' => $sent['error'] ?? 'Could not send WhatsApp OTP.'];
        }

        return ['ok' => true, 'expires_in' => self::TTL_MINUTES * 60];
    }

    /** @return array{ok: bool, error?: string} */
    public function verifyOtp(User $user, string $code): array
    {
        $key = $this->cacheKey($user->id);
        $record = Cache::get($key);

        if (! $record) {
            return ['ok' => false, 'error' => 'Verification code expired. Please request a new one.'];
        }

        if ((int) ($record['attempts'] ?? 0) >= self::MAX_ATTEMPTS) {
            Cache::forget($key);

            return ['ok' => false, 'error' => 'Too many incorrect attempts. Please request a new code.'];
        }

        if (! Hash::check(trim($code), $record['hash'])) {
            $record['attempts'] = ((int) ($record['attempts'] ?? 0)) + 1;
            Cache::put($key, $record, now()->addMinutes(self::TTL_MINUTES));

            return ['ok' => false, 'error' => 'Incorrect verification code. Please try again.'];
        }

        Cache::forget($key);

        $user->forceFill([
            'phone' => $record['phone'],
            'phone_verified_at' => now(),
        ])->save();

        // Sync phone to linked employee record if present
        if ($user->employee) {
            $user->employee->update(['whatsapp_phone' => $record['phone']]);
        }

        return ['ok' => true];
    }

    private function cacheKey(int $userId): string
    {
        return "wa_otp:user:{$userId}";
    }
}
