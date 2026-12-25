<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 0 hardening: who prepared / last changed a payroll run (for maker-checker approval),
 * the queued payslip email batch, and the employer's dual-approval setting.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payroll_runs', function (Blueprint $table) {
            $table->foreignId('created_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->foreignId('last_edited_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            $table->timestamp('last_edited_at')->nullable()->after('last_edited_by');
            $table->string('email_batch_id')->nullable()->after('approved_at');
        });

        Schema::table('company_profiles', function (Blueprint $table) {
            $table->boolean('require_dual_approval')->default(true)->after('sdl_applicable');
        });
    }

    public function down(): void
    {
        Schema::table('payroll_runs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropConstrainedForeignId('last_edited_by');
            $table->dropColumn(['last_edited_at', 'email_batch_id']);
        });

        Schema::table('company_profiles', function (Blueprint $table) {
            $table->dropColumn('require_dual_approval');
        });
    }
};
