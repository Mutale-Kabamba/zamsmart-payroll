<?php

namespace App\Support;

/**
 * DB-backed single source of truth for ZamSmart pricing plans and the Feature Matrix.
 * Super Admin edits in /platform/plans persist via Cms (MySQL) and instantly sync to:
 * - Public /pricing cards & Feature Matrix
 * - PlanGateService billing calculator
 * - CompanySubscription::planConfig()
 * - Growth & Revenue Hub MRR/ARR
 */
class PlanCatalog
{
    public const PLANS_KEY = 'plans.overrides_json';

    public const MATRIX_KEY = 'plans.matrix_overrides_json';

    /** @return array<string, array<string, mixed>> */
    public static function plans(): array
    {
        $defaults = config('plans.plans', []);
        $raw = Cms::get(self::PLANS_KEY);
        if (! $raw) {
            return $defaults;
        }

        $overrides = json_decode((string) $raw, true);
        if (! is_array($overrides)) {
            return $defaults;
        }

        foreach ($defaults as $slug => $plan) {
            if (isset($overrides[$slug]) && is_array($overrides[$slug])) {
                $defaults[$slug] = array_merge($plan, $overrides[$slug]);
            }
        }

        return $defaults;
    }

    /** @return array<string, mixed> */
    public static function plan(string $slug): array
    {
        $all = self::plans();

        return $all[$slug] ?? $all['starter'] ?? [];
    }

    /** @return array<string, array<int, array<string, mixed>>> */
    public static function matrix(): array
    {
        $defaults = config('plans.matrix', []);
        $raw = Cms::get(self::MATRIX_KEY);
        if (! $raw) {
            return $defaults;
        }

        $overrides = json_decode((string) $raw, true);

        return is_array($overrides) && $overrides ? $overrides : $defaults;
    }

    /** @param array<string, array<string, mixed>> $overrides */
    public static function savePlans(array $overrides): void
    {
        Cms::save([self::PLANS_KEY => json_encode($overrides, JSON_UNESCAPED_UNICODE)]);
    }

    /** @param array<string, array<int, array<string, mixed>>> $matrix */
    public static function saveMatrix(array $matrix): void
    {
        Cms::save([self::MATRIX_KEY => json_encode($matrix, JSON_UNESCAPED_UNICODE)]);
    }

    public static function reset(): void
    {
        Cms::forget([self::PLANS_KEY, self::MATRIX_KEY]);
    }
}
