<?php

namespace App\Support;

use Closure;
use Illuminate\Validation\Rule;

/**
 * Single source of truth for Zambian statutory ID & phone number normalization,
 * validation, duplicate-check rules, mobile-money prefix detection, and email typo hints.
 */
class ZambiaInput
{
    public const MOBILE_NETWORKS = [
        'Airtel' => ['97', '77', '57'],
        'MTN' => ['96', '76', '56'],
        'Zamtel' => ['95', '75', '55'],
    ];

    public const EMAIL_TYPO_DOMAINS = [
        'gmial.com' => 'gmail.com',
        'gmai.com' => 'gmail.com',
        'gmal.com' => 'gmail.com',
        'gmail.con' => 'gmail.com',
        'gmail.co' => 'gmail.com',
        'yaho.com' => 'yahoo.com',
        'yahoo.con' => 'yahoo.com',
        'hotmial.com' => 'hotmail.com',
        'outlok.com' => 'outlook.com',
    ];

    /**
     * Normalize an NRC number into XXXXXX/XX/X when possible (e.g. "123456101" -> "123456/10/1").
     */
    public static function normalizeNrc(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $raw = strtoupper(trim($value));
        if ($raw === '') {
            return null;
        }

        // Remove spaces and dashes; preserve digits & slashes
        $compact = preg_replace('/[\s-]+/', '', $raw) ?? $raw;
        $digits = preg_replace('/\D+/', '', $compact) ?? '';

        if (strlen($digits) === 9) {
            return substr($digits, 0, 6).'/'.substr($digits, 6, 2).'/'.substr($digits, 8, 1);
        }

        if (preg_match('/^(\d{6})\/(\d{2})\/([1-3])$/', $compact, $m)) {
            return "{$m[1]}/{$m[2]}/{$m[3]}";
        }

        return $compact;
    }

    public static function isValidNrc(?string $value): bool
    {
        if ($value === null || trim($value) === '') {
            return true;
        }

        $normalized = self::normalizeNrc($value);

        return $normalized !== null && preg_match('/^\d{6}\/\d{2}\/[1-3]$/', $normalized) === 1;
    }

    /**
     * Strip spaces, hyphens, and trailing Excel ".0" from numeric statutory IDs (TPIN / SSN).
     */
    public static function normalizeDigits(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $raw = trim($value);
        if ($raw === '') {
            return null;
        }
        // Handle Excel float formatting like "1001234567.0"
        $raw = preg_replace('/\.0+$/', '', $raw) ?? $raw;
        $digits = preg_replace('/[\s-]+/', '', $raw) ?? $raw;

        return $digits === '' ? null : $digits;
    }

    public static function isValidTpin(?string $value): bool
    {
        if ($value === null || trim($value) === '') {
            return true;
        }

        $normalized = self::normalizeDigits($value);

        return $normalized !== null && preg_match('/^\d{10}$/', $normalized) === 1;
    }

    public static function isValidSsn(?string $value): bool
    {
        if ($value === null || trim($value) === '') {
            return true;
        }

        $normalized = self::normalizeDigits($value);

        // Flexible range for both legacy & newer NAPSA SSNs
        return $normalized !== null && preg_match('/^[A-Za-z0-9]{6,15}$/', $normalized) === 1;
    }

    public static function normalizeNhima(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $raw = strtoupper(trim($value));
        $raw = preg_replace('/\.0+$/', '', $raw) ?? $raw;
        $clean = preg_replace('/\s+/', '', $raw) ?? $raw;

        return $clean === '' ? null : $clean;
    }

    public static function isValidNhima(?string $value): bool
    {
        if ($value === null || trim($value) === '') {
            return true;
        }

        $normalized = self::normalizeNhima($value);

        return $normalized !== null && preg_match('/^[A-Z0-9-]{5,20}$/', $normalized) === 1;
    }

    /**
     * Normalize Zambian phone numbers (097…, 97…, 26097…, +260 97…) to +260XXXXXXXXX,
     * and preserve valid international E.164 numbers (+27…, +44…).
     */
    public static function normalizePhone(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $raw = trim($value);
        if ($raw === '') {
            return null;
        }

        $hasPlus = str_starts_with($raw, '+');
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if ($digits === '') {
            return null;
        }

        // Convert 00XX… international prefix to +XX…
        if (! $hasPlus && str_starts_with($digits, '00') && strlen($digits) > 9) {
            return '+'.substr($digits, 2);
        }

        // Zambian local format: 0971234567 (10 digits)
        if (strlen($digits) === 10 && str_starts_with($digits, '0')) {
            return '+260'.substr($digits, 1);
        }

        // Zambian local without leading 0: 971234567 (9 digits)
        if (strlen($digits) === 9 && self::detectZambiaNetwork('260'.$digits) !== null) {
            return '+260'.$digits;
        }

        // Zambian with country code: 260971234567 (12 digits)
        if (strlen($digits) === 12 && str_starts_with($digits, '260')) {
            return '+'.$digits;
        }

        // International E.164 number
        if ($hasPlus) {
            return '+'.$digits;
        }

        return $raw;
    }

    public static function isValidPhone(?string $value): bool
    {
        if ($value === null || trim($value) === '') {
            return true;
        }

        $normalized = self::normalizePhone($value);
        if ($normalized === null) {
            return false;
        }

        // Zambian mobile number: +260 followed by valid network prefix (97/77/57, 96/76/56, 95/75/55) + 7 digits
        if (str_starts_with($normalized, '+260')) {
            return preg_match('/^\+260(97|77|57|96|76|56|95|75|55)\d{7}$/', $normalized) === 1;
        }

        // Allow international E.164 numbers (+ followed by 8 to 15 digits, starting with non-zero country code)
        return preg_match('/^\+[1-9]\d{7,14}$/', $normalized) === 1;
    }

    /**
     * Detect Zambian mobile network operator (Airtel, MTN, Zamtel) from any phone format.
     */
    public static function detectZambiaNetwork(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $value) ?? '';
        $prefix = match (true) {
            str_starts_with($digits, '260') && strlen($digits) >= 5 => substr($digits, 3, 2),
            str_starts_with($digits, '0') && strlen($digits) >= 3 => substr($digits, 1, 2),
            strlen($digits) >= 2 => substr($digits, 0, 2),
            default => '',
        };

        foreach (self::MOBILE_NETWORKS as $network => $prefixes) {
            if (in_array($prefix, $prefixes, true)) {
                return $network;
            }
        }

        return null;
    }

    /** Suggest a corrected email domain when a common typo is detected (e.g. gmial.com -> gmail.com). */
    public static function suggestEmailFix(?string $email): ?string
    {
        if ($email === null || ! str_contains($email, '@')) {
            return null;
        }
        [$local, $domain] = explode('@', strtolower(trim($email)), 2);
        $suggested = self::EMAIL_TYPO_DOMAINS[$domain] ?? null;

        return $suggested ? "{$local}@{$suggested}" : null;
    }

    /** Closure rule for NRC format (blocks invalid). */
    public static function nrcRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! self::isValidNrc(is_string($value) ? $value : (string) $value)) {
                $fail('Enter a valid Zambian NRC number (format: XXXXXX/XX/X, ending in 1, 2, or 3).');
            }
        };
    }

    /** Closure rule for TPIN format (blocks invalid). */
    public static function tpinRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! self::isValidTpin(is_string($value) ? $value : (string) $value)) {
                $fail('Enter a valid 10-digit ZRA TPIN (numbers only).');
            }
        };
    }

    /** Closure rule for NAPSA SSN format (flexible legacy range). */
    public static function ssnRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! self::isValidSsn(is_string($value) ? $value : (string) $value)) {
                $fail('Enter a valid NAPSA SSN (6–15 letters or digits).');
            }
        };
    }

    /** Closure rule for NHIMA number format (flexible legacy range). */
    public static function nhimaRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! self::isValidNhima(is_string($value) ? $value : (string) $value)) {
                $fail('Enter a valid NHIMA number (5–20 letters, numbers, or hyphens).');
            }
        };
    }

    /** Closure rule for Zambian (+260 with 097/077/057, 096/076/056, 095/075/055) or international E.164 phone. */
    public static function phoneRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! self::isValidPhone(is_string($value) ? $value : (string) $value)) {
                $fail('Enter a valid Zambian mobile number (Airtel 097/077/057, MTN 096/076/056, Zamtel 095/075/055) or international E.164 number (+…).');
            }
        };
    }

    /** Active-employee uniqueness rule scoped to the given company. */
    public static function uniqueActiveEmployeeRule(string $column, int $companyId, ?int $ignoreEmployeeId = null): \Illuminate\Validation\Rules\Unique
    {
        $rule = Rule::unique('employees', $column)
            ->where(fn ($query) => $query
                ->where('company_profile_id', $companyId)
                ->where('status', 'active'));

        if ($ignoreEmployeeId) {
            $rule->ignore($ignoreEmployeeId);
        }

        return $rule;
    }
}
