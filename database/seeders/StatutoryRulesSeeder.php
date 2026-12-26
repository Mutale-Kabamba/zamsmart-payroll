<?php

namespace Database\Seeders;

use App\Models\StatutoryRuleVersion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Official Zambian statutory rule sets (PAYE, NAPSA, NHIMA, minimum wages).
 * Safe on a live server: only creates sets that don't exist yet (matched by name),
 * so rates the Super Admin has edited are never overwritten.
 *
 *   php artisan db:seed --class=StatutoryRulesSeeder --force
 */
class StatutoryRulesSeeder extends Seeder
{
    public const RULES_2026 = 'Zambia Statutory Rules 2025/2026';

    public const RULES_2027 = 'Zambia Statutory Rules 2027 (Proposed)';

    /** @return int number of rule sets created */
    public function run(): int
    {
        $created = 0;

        foreach ($this->ruleSets() as $name => $attributes) {
            $rule = StatutoryRuleVersion::firstOrCreate(['name' => $name], $attributes);
            $created += (int) $rule->wasRecentlyCreated;
        }

        return $created;
    }

    /** @return array<string, array<string, mixed>> */
    public function ruleSets(): array
    {
        $common = [
            'napsa_employee_rate' => 0.0500,
            'napsa_employer_rate' => 0.0500,
            'napsa_insurable_ceiling' => 37236.00,
            'napsa_max_employee_contribution' => 1861.80,
            'napsa_base' => 'gross',
            'nhima_employee_rate' => 0.0100,
            'nhima_employer_rate' => 0.0100,
            'nhima_base' => 'basic',
            'sdl_rate' => 0.0050,
            'overtime_normal_multiplier' => 1.50,
            'overtime_holiday_multiplier' => 2.00,
            'standard_monthly_hours' => 208.00,
            'annual_leave_days_per_month' => 2.00,
            'minimum_wages' => [
                'domestic' => 1100.00,
                'general' => 1487.00,
                'shop' => 1487.00,
                'skilled' => 2119.23,
                'management' => 0.00,
            ],
            'is_active' => true,
        ];

        if (Schema::hasColumn('statutory_rule_versions', 'night_shift_multiplier')) {
            $common['night_shift_multiplier'] = 0.15;
        }
        if (Schema::hasColumn('statutory_rule_versions', 'shop_standard_monthly_hours')) {
            $common['shop_standard_monthly_hours'] = 195.00;
        }
        if (Schema::hasColumn('statutory_rule_versions', 'minimum_wage_schedules')) {
            $common['minimum_wage_schedules'] = \App\Support\StatutoryWageSchedule::defaults();
        }

        return [
            self::RULES_2026 => $common + [
                'effective_from' => '2025-01-01',
                'effective_to' => '2026-12-31',
                'paye_bands' => [
                    ['min' => 0, 'max' => 5100, 'rate' => 0.00],
                    ['min' => 5100, 'max' => 7100, 'rate' => 0.20],
                    ['min' => 7100, 'max' => 9200, 'rate' => 0.30],
                    ['min' => 9200, 'max' => null, 'rate' => 0.37],
                ],
            ],
            // Proposed 2027 budget: income above K37,000/month taxed at 39.5% (was 37%).
            self::RULES_2027 => $common + [
                'effective_from' => '2027-01-01',
                'effective_to' => null,
                'paye_bands' => [
                    ['min' => 0, 'max' => 5100, 'rate' => 0.00],
                    ['min' => 5100, 'max' => 7100, 'rate' => 0.20],
                    ['min' => 7100, 'max' => 9200, 'rate' => 0.30],
                    ['min' => 9200, 'max' => 37000, 'rate' => 0.37],
                    ['min' => 37000, 'max' => null, 'rate' => 0.395],
                ],
            ],
        ];
    }
}
