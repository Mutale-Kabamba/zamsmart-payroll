<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('benefit_schemes')) {
            Schema::create('benefit_schemes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_profile_id')->constrained()->cascadeOnDelete();
                $table->string('type', 30); // health_insurance | pension
                $table->string('name', 120);
                $table->string('provider_name', 120)->nullable();
                $table->string('policy_number', 80)->nullable();
                $table->string('calculation_type', 30)->default('percentage_basic'); // fixed | percentage_basic | percentage_gross
                $table->decimal('employee_rate', 12, 2)->default(0);
                $table->decimal('employer_rate', 12, 2)->default(0);
                $table->decimal('monthly_ceiling', 12, 2)->nullable();
                $table->boolean('tax_deductible')->default(false); // only true when employer confirms ZRA-approved scheme
                $table->boolean('zra_approved_confirmed')->default(false);
                $table->boolean('requires_consent')->default(true);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->index(['company_profile_id', 'type', 'is_active']);
            });
        }

        if (! Schema::hasTable('employee_benefit_enrollments')) {
            Schema::create('employee_benefit_enrollments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_profile_id')->constrained()->cascadeOnDelete();
                $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
                $table->foreignId('benefit_scheme_id')->constrained()->cascadeOnDelete();
                $table->string('member_number', 80)->nullable();
                $table->decimal('employee_override_rate', 12, 2)->nullable();
                $table->decimal('employer_override_rate', 12, 2)->nullable();
                $table->boolean('consent_signed')->default(false);
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->unique(['employee_id', 'benefit_scheme_id'], 'emp_benefit_unique');
            });
        }

        if (! Schema::hasTable('payroll_item_benefits')) {
            Schema::create('payroll_item_benefits', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_profile_id')->constrained()->cascadeOnDelete();
                $table->foreignId('payroll_item_id')->constrained()->cascadeOnDelete();
                $table->foreignId('benefit_scheme_id')->nullable()->constrained()->nullOnDelete();
                $table->string('type', 30); // health_insurance | pension
                $table->string('scheme_name', 120);
                $table->string('provider_name', 120)->nullable();
                $table->string('member_number', 80)->nullable();
                $table->decimal('employee_amount', 12, 2)->default(0);
                $table->decimal('employer_amount', 12, 2)->default(0);
                $table->boolean('tax_deductible')->default(false);
                $table->boolean('consent_signed')->default(true);
                $table->timestamps();
                $table->index(['payroll_item_id', 'type']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_item_benefits');
        Schema::dropIfExists('employee_benefit_enrollments');
        Schema::dropIfExists('benefit_schemes');
    }
};
