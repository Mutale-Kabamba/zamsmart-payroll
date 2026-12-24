<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Adds the proposed 2027 PAYE bands as a new statutory rule version effective 1 Jan 2027.
 *
 * Change vs 2026: income above K37,000/month moves from 37% to 39.5%.
 * Every other setting (NAPSA, NHIMA, overtime, minimum wages, ...) is copied from the
 * current rule version, and the current version is closed on 31 Dec 2026, so runs with
 * a 2026 pay date keep the old bands.
 */
return new class extends Migration
{
    private const NAME = 'Zambia Statutory Rules 2027 (Proposed)';

    private const EFFECTIVE_FROM = '2027-01-01';

    public const PAYE_BANDS_2027 = [
        ['min' => 0, 'max' => 5100, 'rate' => 0.00],
        ['min' => 5100, 'max' => 7100, 'rate' => 0.20],
        ['min' => 7100, 'max' => 9200, 'rate' => 0.30],
        ['min' => 9200, 'max' => 37000, 'rate' => 0.37],
        ['min' => 37000, 'max' => null, 'rate' => 0.395],
    ];

    public function up(): void
    {
        // Fresh installs have no rules yet; the seeder creates both versions.
        if (DB::table('statutory_rule_versions')->whereDate('effective_from', self::EFFECTIVE_FROM)->exists()) {
            return;
        }

        $current = DB::table('statutory_rule_versions')
            ->whereDate('effective_from', '<', self::EFFECTIVE_FROM)
            ->orderByDesc('effective_from')
            ->first();

        if (! $current) {
            return;
        }

        DB::transaction(function () use ($current) {
            $new = (array) $current;
            unset($new['id']);

            DB::table('statutory_rule_versions')->insert(array_merge($new, [
                'name' => self::NAME,
                'effective_from' => self::EFFECTIVE_FROM,
                'effective_to' => null,
                'paye_bands' => json_encode(self::PAYE_BANDS_2027),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]));

            if ($current->effective_to === null) {
                DB::table('statutory_rule_versions')->where('id', $current->id)->update([
                    'effective_to' => '2026-12-31',
                    'updated_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        $new = DB::table('statutory_rule_versions')->where('name', self::NAME)->first();
        if (! $new) {
            return;
        }

        // Never remove a rule version that payroll runs were calculated with.
        if (DB::table('payroll_runs')->where('statutory_rule_version_id', $new->id)->exists()) {
            throw new RuntimeException('Cannot roll back: payroll runs already use the 2027 rule version.');
        }

        DB::transaction(function () use ($new) {
            DB::table('statutory_rule_versions')->where('id', $new->id)->delete();
            DB::table('statutory_rule_versions')->whereDate('effective_to', '2026-12-31')->update(['effective_to' => null]);
        });
    }
};
