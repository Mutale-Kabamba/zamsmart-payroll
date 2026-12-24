<?php

use Database\Seeders\StatutoryRulesSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Live servers never run the demo seeder, so install the official Zambian rule
 * sets during `php artisan migrate` when none exist yet. Existing rules are left alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('statutory_rule_versions')->exists()) {
            return;
        }

        (new StatutoryRulesSeeder)->run();
    }

    public function down(): void
    {
        // Left in place: payroll runs may already have been calculated with these rules.
    }
};
