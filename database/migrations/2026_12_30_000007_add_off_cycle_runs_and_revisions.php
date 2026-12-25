<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payroll_runs', function (Blueprint $table) {
            // regular = the month's main payroll (sequence 0); off-cycle runs follow it (1, 2, ...).
            $table->string('run_type', 30)->default('regular')->after('period');
            $table->unsignedSmallInteger('sequence')->default(0)->after('run_type');
            $table->string('label', 120)->nullable()->after('sequence');
            $table->decimal('leave_accrued_days', 6, 2)->nullable();
            $table->unsignedSmallInteger('revision')->default(0);
        });

        Schema::table('payroll_runs', function (Blueprint $table) {
            $table->dropUnique(['company_profile_id', 'period']);
            $table->unique(['company_profile_id', 'period', 'sequence']);
        });

        Schema::table('payroll_items', function (Blueprint $table) {
            // Earnings NAPSA was charged on (after the monthly ceiling); off-cycle runs use the month's total.
            $table->decimal('napsa_insurable', 12, 2)->default(0);
        });

        // What a run looked like each time it was reopened.
        Schema::create('payroll_run_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payroll_run_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('revision');
            $table->text('reason');
            $table->json('totals');
            $table->json('items');
            $table->foreignId('reopened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_run_revisions');

        Schema::table('payroll_items', function (Blueprint $table) {
            $table->dropColumn('napsa_insurable');
        });

        Schema::table('payroll_runs', function (Blueprint $table) {
            $table->dropUnique(['company_profile_id', 'period', 'sequence']);
            $table->unique(['company_profile_id', 'period']);
        });

        Schema::table('payroll_runs', function (Blueprint $table) {
            $table->dropColumn(['run_type', 'sequence', 'label', 'leave_accrued_days', 'revision']);
        });
    }
};
