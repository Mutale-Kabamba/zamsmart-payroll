<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Approval chains: each employer decides who approves payroll runs, leave, loans, bank detail
 * changes and contractor payments, in up to three steps (line manager, HR, Admin or named people),
 * optionally only above an amount. Employees can report to a line manager.
 * Every request snapshots its steps when submitted; approval_actions is the audit trail.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->foreignId('reports_to_employee_id')->nullable()->after('department')->constrained('employees')->nullOnDelete();
        });

        Schema::create('approval_policies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_profile_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30); // payroll_run | leave | loan | bank_change | contractor_payment
            $table->string('preset', 30)->nullable();
            $table->boolean('block_self_approval')->default(true);
            $table->timestamps();
            $table->unique(['company_profile_id', 'type']);
        });

        Schema::create('approval_policy_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_policy_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position');
            $table->string('label', 60);
            $table->string('approver_type', 20); // line_manager | hr | admin | staff | users
            $table->json('approver_user_ids')->nullable();
            $table->decimal('min_amount', 14, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('approval_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_profile_id')->constrained()->cascadeOnDelete();
            $table->morphs('subject');
            $table->string('type', 30);
            $table->decimal('amount', 14, 2)->nullable();
            $table->foreignId('about_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('block_self_approval')->default(true);
            $table->json('steps');
            $table->unsignedTinyInteger('current_step')->default(1);
            $table->string('status', 12)->default('pending'); // pending | approved | rejected | withdrawn
            $table->timestamps();
            $table->index(['company_profile_id', 'status']);
        });

        Schema::create('approval_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_request_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('step');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('decision', 12); // approved | rejected | skipped | withdrawn
            $table->string('note', 500)->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_actions');
        Schema::dropIfExists('approval_requests');
        Schema::dropIfExists('approval_policy_steps');
        Schema::dropIfExists('approval_policies');
        Schema::table('employees', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reports_to_employee_id');
        });
    }
};
