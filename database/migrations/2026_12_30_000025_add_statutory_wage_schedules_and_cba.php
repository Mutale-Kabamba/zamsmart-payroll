<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('statutory_rule_versions', function (Blueprint $table) {
            if (! Schema::hasColumn('statutory_rule_versions', 'minimum_wage_schedules')) {
                $table->json('minimum_wage_schedules')->nullable()->after('minimum_wages');
            }
            if (! Schema::hasColumn('statutory_rule_versions', 'shop_standard_monthly_hours')) {
                $table->decimal('shop_standard_monthly_hours', 6, 2)->default(195.00)->after('standard_monthly_hours');
            }
            if (! Schema::hasColumn('statutory_rule_versions', 'night_shift_multiplier')) {
                $table->decimal('night_shift_multiplier', 4, 2)->default(0.15)->after('overtime_holiday_multiplier');
            }
        });

        Schema::table('company_profiles', function (Blueprint $table) {
            if (! Schema::hasColumn('company_profiles', 'enforce_minimum_wage_as')) {
                $table->string('enforce_minimum_wage_as', 20)->default('blocker')->after('require_dual_approval');
            }
            if (! Schema::hasColumn('company_profiles', 'cba_name')) {
                $table->string('cba_name', 150)->nullable()->after('enforce_minimum_wage_as');
            }
        });

        Schema::table('employees', function (Blueprint $table) {
            if (! Schema::hasColumn('employees', 'wage_sector')) {
                $table->string('wage_sector', 30)->nullable()->after('job_category');
            }
            if (! Schema::hasColumn('employees', 'wage_grade')) {
                $table->string('wage_grade', 40)->nullable()->after('wage_sector');
            }
            if (! Schema::hasColumn('employees', 'is_wage_exempt')) {
                $table->boolean('is_wage_exempt')->default(false)->after('wage_grade');
            }
            if (! Schema::hasColumn('employees', 'pay_basis')) {
                $table->string('pay_basis', 20)->default('monthly')->after('is_wage_exempt');
            }
            if (! Schema::hasColumn('employees', 'is_security_guard')) {
                $table->boolean('is_security_guard')->default(false)->after('pay_basis');
            }
            if (! Schema::hasColumn('employees', 'uses_own_tools')) {
                $table->boolean('uses_own_tools')->default(false)->after('is_security_guard');
            }
            if (! Schema::hasColumn('employees', 'uses_own_machine')) {
                $table->boolean('uses_own_machine')->default(false)->after('uses_own_tools');
            }
        });

        Schema::table('payroll_items', function (Blueprint $table) {
            if (! Schema::hasColumn('payroll_items', 'night_shift_hours')) {
                $table->decimal('night_shift_hours', 6, 2)->default(0)->after('overtime_holiday_hours');
            }
            if (! Schema::hasColumn('payroll_items', 'night_shift_pay')) {
                $table->decimal('night_shift_pay', 14, 2)->default(0)->after('overtime_pay');
            }
        });

        if (! Schema::hasTable('cba_wage_scales')) {
            Schema::create('cba_wage_scales', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_profile_id')->constrained('company_profiles')->cascadeOnDelete();
                $table->string('cba_name', 150);
                $table->string('sector_name', 100)->nullable();
                $table->string('grade_code', 50);
                $table->string('grade_label', 150);
                $table->decimal('monthly_minimum', 12, 2);
                $table->decimal('hourly_minimum', 10, 2)->nullable();
                $table->date('effective_from')->nullable();
                $table->date('effective_to')->nullable();
                $table->boolean('is_active')->default(true);
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['company_profile_id', 'grade_code']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cba_wage_scales');

        Schema::table('payroll_items', function (Blueprint $table) {
            foreach (['night_shift_pay', 'night_shift_hours'] as $col) {
                if (Schema::hasColumn('payroll_items', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('employees', function (Blueprint $table) {
            foreach (['uses_own_machine', 'uses_own_tools', 'is_security_guard', 'pay_basis', 'is_wage_exempt', 'wage_grade', 'wage_sector'] as $col) {
                if (Schema::hasColumn('employees', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('company_profiles', function (Blueprint $table) {
            foreach (['cba_name', 'enforce_minimum_wage_as'] as $col) {
                if (Schema::hasColumn('company_profiles', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('statutory_rule_versions', function (Blueprint $table) {
            foreach (['night_shift_multiplier', 'shop_standard_monthly_hours', 'minimum_wage_schedules'] as $col) {
                if (Schema::hasColumn('statutory_rule_versions', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
