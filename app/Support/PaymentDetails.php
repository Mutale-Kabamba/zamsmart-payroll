<?php

namespace App\Support;

/**
 * Zambian payment details: mobile-money numbers and providers, bank account sanity checks.
 * For mobile money, employees.bank_name holds the provider label and bank_account_no the number.
 */
class PaymentDetails
{
    public const PROVIDERS = [
        'airtel' => ['label' => 'Airtel Money', 'prefixes' => ['097', '077', '057']],
        'mtn' => ['label' => 'MTN MoMo', 'prefixes' => ['096', '076', '056']],
        'zamtel' => ['label' => 'Zamtel Kwacha', 'prefixes' => ['095', '075', '055']],
    ];

    /** "+260 97 123 4567", "260971234567" or "0971234567" → "0971234567"; null when it is not a Zambian mobile. */
    public static function normalizeMobile(?string $number): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $number);
        if (str_starts_with($digits, '260') && strlen($digits) === 12) {
            $digits = '0'.substr($digits, 3);
        } elseif (strlen($digits) === 9 && in_array($digits[0], ['7', '9'], true)) {
            $digits = '0'.$digits;
        }

        return preg_match('/^0[79][567]\d{7}$/', $digits) ? $digits : null;
    }

    /** International form for payout files: 260971234567. */
    public static function msisdn(string $local): string
    {
        return '260'.substr($local, 1);
    }

    public static function providerForNumber(?string $number): ?string
    {
        $local = self::normalizeMobile($number);
        if (! $local) {
            return null;
        }
        foreach (self::PROVIDERS as $key => $p) {
            if (in_array(substr($local, 0, 3), $p['prefixes'], true)) {
                return $key;
            }
        }

        return null;
    }

    /** Reads what people type ("airtel", "MTN Mobile Money", "Zamtel Kwacha") as a provider key. */
    public static function providerFromName(?string $name): ?string
    {
        $name = strtolower((string) $name);
        foreach (self::PROVIDERS as $key => $p) {
            if (str_contains($name, $key)) {
                return $key;
            }
        }

        return null;
    }

    public static function providerLabel(?string $key): ?string
    {
        return self::PROVIDERS[$key]['label'] ?? null;
    }

    /**
     * Cleans the details for saving: mobile numbers become 0XXXXXXXXX and the provider label is
     * filled from the number when it was left blank.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function normalize(array $data): array
    {
        if (($data['payment_method'] ?? null) === 'mobile_money') {
            if ($local = self::normalizeMobile($data['bank_account_no'] ?? null)) {
                $data['bank_account_no'] = $local;
            }
            $provider = self::providerFromName($data['bank_name'] ?? null) ?? self::providerForNumber($data['bank_account_no'] ?? null);
            if ($provider) {
                $data['bank_name'] = self::providerLabel($provider);
            }
            $data['bank_branch'] = null;
            $data['bank_sort_code'] = null;
        } elseif (($data['payment_method'] ?? null) === 'bank') {
            if (isset($data['bank_account_no'])) {
                $data['bank_account_no'] = preg_replace('/[\s\-]/', '', (string) $data['bank_account_no']);
            }
            if (isset($data['bank_sort_code'])) {
                $data['bank_sort_code'] = preg_replace('/\D/', '', (string) $data['bank_sort_code']) ?: null;
            }
        }

        return $data;
    }

    /**
     * Problems that would make a payment fail, in plain words. Empty when fine.
     *
     * @return list<string>
     */
    public static function problems(?string $method, ?string $bankName, ?string $account, ?string $sortCode = null, bool $requireSortCode = false): array
    {
        if ($method === 'cash' || $method === null) {
            return [];
        }
        $problems = [];

        if ($method === 'mobile_money') {
            $local = self::normalizeMobile($account);
            if (! $local) {
                return ['The mobile number should be a Zambian mobile, e.g. 097 123 4567.'];
            }
            $byNumber = self::providerForNumber($local);
            $byName = self::providerFromName($bankName);
            if (! $byName && trim((string) $bankName) !== '') {
                $problems[] = "\"{$bankName}\" is not a mobile money provider we know (Airtel, MTN or Zamtel).";
            } elseif ($byName && $byNumber && $byName !== $byNumber) {
                $problems[] = 'The number '.$local.' is '.self::providerLabel($byNumber).', not '.self::providerLabel($byName).'.';
            }

            return $problems;
        }

        $digits = preg_replace('/[\s\-]/', '', (string) $account);
        if ($digits === '') {
            $problems[] = 'The bank account number is missing.';
        } elseif (! ctype_digit($digits)) {
            $problems[] = 'The bank account number should only have digits.';
        } elseif (strlen($digits) < 8 || strlen($digits) > 16) {
            $problems[] = 'The bank account number should be 8 to 16 digits (it has '.strlen($digits).').';
        }
        if (trim((string) $bankName) === '') {
            $problems[] = 'The bank name is missing.';
        }
        if ($requireSortCode && ! preg_match('/^\d{6}$/', preg_replace('/\D/', '', (string) $sortCode))) {
            $problems[] = 'The branch sort code should be 6 digits.';
        }

        return $problems;
    }
}
