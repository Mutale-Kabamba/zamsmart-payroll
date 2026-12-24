<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('tpin')->nullable();
            $table->string('napsa_employer_no')->nullable();
            $table->string('nhima_employer_no')->nullable();
            $table->decimal('wcfcb_rate', 6, 4)->default(0);
            $table->boolean('sdl_applicable')->default(false);
            $table->unsignedTinyInteger('pay_day')->default(28);
            $table->string('address')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('bank_name')->nullable();
            $table->string('bank_account_no')->nullable();
            $table->timestamps();
        });

        Schema::create('statutory_rule_versions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->json('paye_bands');
            $table->decimal('napsa_employee_rate', 6, 4)->default(0.0500);
            $table->decimal('napsa_employer_rate', 6, 4)->default(0.0500);
            $table->decimal('napsa_insurable_ceiling', 12, 2)->default(37236.00);
            $table->decimal('napsa_max_employee_contribution', 12, 2)->default(1861.80);
            $table->string('napsa_base')->default('gross'); // gross | basic
            $table->decimal('nhima_employee_rate', 6, 4)->default(0.0100);
            $table->decimal('nhima_employer_rate', 6, 4)->default(0.0100);
            $table->string('nhima_base')->default('basic'); // basic | gross
            $table->decimal('sdl_rate', 6, 4)->default(0.0050);
            $table->decimal('overtime_normal_multiplier', 5, 2)->default(1.50);
            $table->decimal('overtime_holiday_multiplier', 5, 2)->default(2.00);
            $table->decimal('standard_monthly_hours', 6, 2)->default(195.00);
            $table->decimal('annual_leave_days_per_month', 5, 2)->default(2.00);
            $table->json('minimum_wages')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('staff_no')->unique();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('nrc_number')->nullable();
            $table->string('tpin')->nullable();
            $table->string('napsa_ssn')->nullable();
            $table->string('nhima_number')->nullable();
            $table->string('email')->nullable();
            $table->string('whatsapp_phone')->nullable();
            $table->string('job_title');
            $table->string('department')->nullable();
            $table->string('job_category')->default('general'); // domestic | general | shop | skilled | management
            $table->string('bank_name')->nullable();
            $table->string('bank_branch')->nullable();
            $table->string('bank_account_no')->nullable();
            $table->string('payment_method')->default('bank'); // bank | mobile_money | cash
            $table->date('hire_date');
            $table->date('termination_date')->nullable();
            $table->decimal('annual_leave_balance', 6, 2)->default(0);
            $table->string('status')->default('active'); // active | inactive | terminated
            $table->timestamps();
        });

        Schema::create('employee_contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('contract_type')->default('permanent'); // permanent | fixed_term | casual
            $table->decimal('basic_salary', 12, 2);
            $table->decimal('housing_allowance', 12, 2)->default(0);
            $table->decimal('transport_allowance', 12, 2)->default(0);
            $table->decimal('other_taxable_allowances', 12, 2)->default(0);
            $table->decimal('non_taxable_allowances', 12, 2)->default(0);
            $table->decimal('gratuity_rate', 6, 4)->default(0); // e.g. 0.2500 for 25%
            $table->json('recurring_deductions')->nullable();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('payroll_runs', function (Blueprint $table) {
            $table->id();
            $table->string('period')->unique(); // YYYY-MM
            $table->date('pay_date');
            $table->foreignId('statutory_rule_version_id')->constrained();
            $table->string('status')->default('draft'); // draft | reviewed | approved | paid
            $table->decimal('total_gross', 14, 2)->default(0);
            $table->decimal('total_paye', 14, 2)->default(0);
            $table->decimal('total_napsa_employee', 14, 2)->default(0);
            $table->decimal('total_napsa_employer', 14, 2)->default(0);
            $table->decimal('total_nhima_employee', 14, 2)->default(0);
            $table->decimal('total_nhima_employer', 14, 2)->default(0);
            $table->decimal('total_sdl', 14, 2)->default(0);
            $table->decimal('total_wcfcb', 14, 2)->default(0);
            $table->decimal('total_deductions', 14, 2)->default(0);
            $table->decimal('total_net', 14, 2)->default(0);
            $table->decimal('total_employer_cost', 14, 2)->default(0);
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('payroll_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_run_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->decimal('basic_salary', 12, 2)->default(0);
            $table->decimal('pro_rata_factor', 6, 4)->default(1.0000);
            $table->unsignedTinyInteger('working_days_in_month')->default(22);
            $table->decimal('unpaid_leave_days', 5, 2)->default(0);
            $table->decimal('overtime_normal_hours', 6, 2)->default(0);
            $table->decimal('overtime_holiday_hours', 6, 2)->default(0);
            $table->decimal('overtime_pay', 12, 2)->default(0);
            $table->decimal('housing_allowance', 12, 2)->default(0);
            $table->decimal('transport_allowance', 12, 2)->default(0);
            $table->decimal('other_taxable_allowances', 12, 2)->default(0);
            $table->decimal('non_taxable_allowances', 12, 2)->default(0);
            $table->decimal('bonus', 12, 2)->default(0);
            $table->decimal('gross_pay', 12, 2)->default(0);
            $table->decimal('taxable_pay', 12, 2)->default(0);
            $table->decimal('paye', 12, 2)->default(0);
            $table->decimal('napsa_employee', 12, 2)->default(0);
            $table->decimal('napsa_employer', 12, 2)->default(0);
            $table->decimal('nhima_employee', 12, 2)->default(0);
            $table->decimal('nhima_employer', 12, 2)->default(0);
            $table->decimal('sdl_employer', 12, 2)->default(0);
            $table->decimal('wcfcb_employer', 12, 2)->default(0);
            $table->decimal('gratuity_accrual', 12, 2)->default(0);
            $table->json('voluntary_deductions')->nullable();
            $table->decimal('voluntary_deductions_total', 12, 2)->default(0);
            $table->decimal('total_deductions', 12, 2)->default(0);
            $table->decimal('net_pay', 12, 2)->default(0);
            $table->json('snapshot')->nullable();
            $table->string('pdf_path')->nullable();
            $table->timestamps();

            $table->unique(['payroll_run_id', 'employee_id']);
        });

        Schema::create('anomaly_flags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_run_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payroll_item_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained()->nullOnDelete();
            $table->string('severity')->default('warning'); // info | warning | blocker
            $table->string('code');
            $table->string('title');
            $table->text('message');
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('resolution_note')->nullable();
            $table->timestamps();
        });

        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('leave_type'); // annual | sick | maternity | paternity | compassionate | unpaid
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('days', 5, 2);
            $table->boolean('is_paid')->default(true);
            $table->text('reason')->nullable();
            $table->string('status')->default('pending'); // pending | approved | rejected
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();
        });

        Schema::create('payslip_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_item_id')->constrained()->cascadeOnDelete();
            $table->string('channel'); // email | whatsapp_link
            $table->string('recipient');
            $table->string('status')->default('queued'); // queued | sent | failed
            $table->timestamp('sent_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payslip_deliveries');
        Schema::dropIfExists('leave_requests');
        Schema::dropIfExists('anomaly_flags');
        Schema::dropIfExists('payroll_items');
        Schema::dropIfExists('payroll_runs');
        Schema::dropIfExists('employee_contracts');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('statutory_rule_versions');
        Schema::dropIfExists('company_profiles');
    }
};
