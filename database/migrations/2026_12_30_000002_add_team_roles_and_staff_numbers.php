<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 1: team members can be deactivated (HR / Accountant and extra admins), and employers can
 * have staff numbers generated automatically (prefix + next number).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('deactivated_at')->nullable()->after('must_change_password');
            $table->foreignId('invited_by')->nullable()->after('deactivated_at')->constrained('users')->nullOnDelete();
        });

        Schema::table('company_profiles', function (Blueprint $table) {
            $table->string('staff_no_prefix', 12)->nullable()->after('require_dual_approval');
            $table->unsignedInteger('staff_no_next')->nullable()->after('staff_no_prefix');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('invited_by');
            $table->dropColumn('deactivated_at');
        });

        Schema::table('company_profiles', function (Blueprint $table) {
            $table->dropColumn(['staff_no_prefix', 'staff_no_next']);
        });
    }
};
