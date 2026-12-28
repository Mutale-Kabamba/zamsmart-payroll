<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('company_profiles')) {
            Schema::table('company_profiles', function (Blueprint $table) {
                if (! Schema::hasColumn('company_profiles', 'leave_accrual_rate')) {
                    $table->decimal('leave_accrual_rate', 5, 2)->nullable();
                }
                if (! Schema::hasColumn('company_profiles', 'leave_daily_divisor')) {
                    $table->unsignedTinyInteger('leave_daily_divisor')->nullable();
                }
            });
        }

        if (Schema::hasTable('employee_contracts')) {
            Schema::table('employee_contracts', function (Blueprint $table) {
                if (! Schema::hasColumn('employee_contracts', 'leave_accrual_rate')) {
                    $table->decimal('leave_accrual_rate', 5, 2)->nullable();
                }
                if (! Schema::hasColumn('employee_contracts', 'leave_daily_divisor')) {
                    $table->unsignedTinyInteger('leave_daily_divisor')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('company_profiles')) {
            Schema::table('company_profiles', function (Blueprint $table) {
                if (Schema::hasColumn('company_profiles', 'leave_accrual_rate')) {
                    $table->dropColumn('leave_accrual_rate');
                }
                if (Schema::hasColumn('company_profiles', 'leave_daily_divisor')) {
                    $table->dropColumn('leave_daily_divisor');
                }
            });
        }

        if (Schema::hasTable('employee_contracts')) {
            Schema::table('employee_contracts', function (Blueprint $table) {
                if (Schema::hasColumn('employee_contracts', 'leave_accrual_rate')) {
                    $table->dropColumn('leave_accrual_rate');
                }
                if (Schema::hasColumn('employee_contracts', 'leave_daily_divisor')) {
                    $table->dropColumn('leave_daily_divisor');
                }
            });
        }
    }
};
