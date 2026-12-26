<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pay_adjustment_batches')) {
            Schema::create('pay_adjustment_batches', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_profile_id')->constrained('company_profiles')->cascadeOnDelete();
                $table->string('title', 150);
                $table->text('reason')->nullable();
                $table->string('scope', 20); // one_off | seasonal | contract
                $table->string('target_type', 20); // one | selected | all
                $table->json('target_employee_ids');
                $table->json('rules'); // basic_pay + earnings + deductions adjustment rules
                $table->foreignId('payroll_run_id')->nullable()->constrained('payroll_runs')->nullOnDelete();
                $table->string('start_period', 7)->nullable(); // YYYY-MM
                $table->string('end_period', 7)->nullable();   // YYYY-MM
                $table->string('status', 25)->default('pending_approval'); // pending_approval | applied | rejected | reverted
                $table->integer('affected_count')->default(0);
                $table->decimal('total_basic_delta', 14, 2)->default(0);
                $table->json('previous_snapshot')->nullable(); // per-employee before values for revert/audit
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->foreignId('reverted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reverted_at')->nullable();
                $table->text('decision_note')->nullable();
                $table->timestamps();

                $table->index(['company_profile_id', 'status']);
                $table->index(['company_profile_id', 'scope', 'start_period', 'end_period'], 'pab_seasonal_idx');
            });
        }

        if (! Schema::hasTable('scheduled_pay_adjustments')) {
            Schema::create('scheduled_pay_adjustments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_profile_id')->constrained('company_profiles')->cascadeOnDelete();
                $table->foreignId('pay_adjustment_batch_id')->constrained('pay_adjustment_batches')->cascadeOnDelete();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->string('category', 20); // earning | deduction
                $table->string('code', 50)->nullable();
                $table->string('name', 120);
                $table->string('calculation_type', 30)->default('fixed'); // fixed | percentage_basic | percentage_gross | rate_x_qty
                $table->decimal('rate', 14, 2)->default(0);
                $table->decimal('quantity', 10, 2)->default(1);
                $table->boolean('is_taxable')->default(true);
                $table->boolean('is_pro_rata')->default(false);
                $table->boolean('consent_signed')->default(true);
                $table->string('start_period', 7);
                $table->string('end_period', 7);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['company_profile_id', 'employee_id', 'is_active'], 'spa_lookup_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('scheduled_pay_adjustments');
        Schema::dropIfExists('pay_adjustment_batches');
    }
};
