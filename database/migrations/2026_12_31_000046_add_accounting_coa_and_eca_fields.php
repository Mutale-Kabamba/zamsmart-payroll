<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('accounting_accounts')) {
            Schema::create('accounting_accounts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_profile_id')->constrained('company_profiles')->cascadeOnDelete();
                $table->string('mapping_key', 60);
                $table->string('account_code', 30);
                $table->string('account_name', 120);
                $table->string('category', 30)->default('expense'); // asset | liability | income | expense
                $table->timestamps();

                $table->unique(['company_profile_id', 'mapping_key']);
            });
        }

        Schema::table('employees', function (Blueprint $table) {
            if (! Schema::hasColumn('employees', 'date_of_birth')) {
                $table->date('date_of_birth')->nullable();
            }
            if (! Schema::hasColumn('employees', 'branch')) {
                $table->string('branch', 100)->nullable();
            }
            if (! Schema::hasColumn('employees', 'cost_centre')) {
                $table->string('cost_centre', 100)->nullable();
            }
            if (! Schema::hasColumn('employees', 'project')) {
                $table->string('project', 100)->nullable();
            }
            if (! Schema::hasColumn('employees', 'probation_end_date')) {
                $table->date('probation_end_date')->nullable();
            }
            if (! Schema::hasColumn('employees', 'probation_extended')) {
                $table->boolean('probation_extended')->default(false);
            }
            if (! Schema::hasColumn('employees', 'notice_period_days')) {
                $table->unsignedSmallInteger('notice_period_days')->default(30);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_accounts');

        Schema::table('employees', function (Blueprint $table) {
            foreach (['date_of_birth', 'branch', 'cost_centre', 'project', 'probation_end_date', 'probation_extended', 'notice_period_days'] as $col) {
                if (Schema::hasColumn('employees', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
