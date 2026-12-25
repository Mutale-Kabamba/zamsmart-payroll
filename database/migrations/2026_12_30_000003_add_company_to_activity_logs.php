<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Employer actions (payroll, team, loans…) are logged against the employer so they appear in the
 * employer's own audit trail and never in the ZamSmart platform log.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->foreignId('company_profile_id')->nullable()->after('user_id')->constrained()->cascadeOnDelete();
            $table->index(['company_profile_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropIndex(['company_profile_id', 'created_at']);
            $table->dropConstrainedForeignId('company_profile_id');
        });
    }
};
