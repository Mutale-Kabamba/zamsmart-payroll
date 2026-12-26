<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_profiles', function (Blueprint $table) {
            if (! Schema::hasColumn('company_profiles', 'employee_fields_config')) {
                $table->json('employee_fields_config')->nullable();
            }
            if (! Schema::hasColumn('company_profiles', 'custom_employee_fields')) {
                $table->json('custom_employee_fields')->nullable();
            }
            if (! Schema::hasColumn('company_profiles', 'onboarding_completed_at')) {
                $table->timestamp('onboarding_completed_at')->nullable();
            }
        });

        Schema::table('employees', function (Blueprint $table) {
            if (! Schema::hasColumn('employees', 'custom_fields')) {
                $table->json('custom_fields')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            if (Schema::hasColumn('employees', 'custom_fields')) {
                $table->dropColumn('custom_fields');
            }
        });

        Schema::table('company_profiles', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['employee_fields_config', 'custom_employee_fields', 'onboarding_completed_at'],
                fn (string $c) => Schema::hasColumn('company_profiles', $c),
            ));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
