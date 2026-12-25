<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Salary advances and staff loans with automatic monthly recovery through payroll.
 * Each payroll deduction, early payoff or reversal is a row in loan_repayments, so the balance is auditable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30); // salary_advance | staff_loan
            $table->decimal('principal', 12, 2);
            $table->decimal('instalment', 12, 2);
            $table->decimal('balance', 12, 2);
            $table->string('start_period', 7); // YYYY-MM of the first deduction
            $table->string('status', 20)->default('pending'); // pending | active | settled | rejected | cancelled
            $table->string('reason', 500)->nullable();
            $table->boolean('consent_signed')->default(false);
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('decision_note', 500)->nullable();
            $table->timestamp('settled_at')->nullable();
            $table->timestamps();

            $table->index(['company_profile_id', 'status']);
            $table->index(['employee_id', 'status']);
        });

        Schema::create('loan_repayments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_loan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payroll_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20)->default('payroll'); // payroll | early_payoff | reversal
            $table->decimal('amount', 12, 2); // negative for reversals
            $table->decimal('balance_after', 12, 2);
            $table->string('note', 255)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loan_repayments');
        Schema::dropIfExists('employee_loans');
    }
};
