<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Turns the single-company app into a multi-employer platform:
 * - employer status / verification fields on company_profiles
 * - verification document uploads
 * - company_profile_id on users and every employer-owned table
 * - per-employer unique codes
 * Existing data is assigned to the existing company, which is marked approved.
 */
return new class extends Migration
{
    private const TENANT_TABLES = [
        'employees', 'payroll_runs', 'payroll_items', 'anomaly_flags',
        'leave_requests', 'employee_documents', 'pay_components', 'document_requirements',
    ];

    public function up(): void
    {
        Schema::table('company_profiles', function (Blueprint $table) {
            $table->string('status', 20)->default('pending')->index(); // pending | approved | rejected | suspended
            $table->string('pacra_number', 60)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('rejection_reason')->nullable();
            $table->text('suspended_reason')->nullable();
        });

        Schema::create('company_verification_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_profile_id')->constrained()->cascadeOnDelete();
            $table->string('type', 40); // pacra_certificate | tpin_certificate | other
            $table->string('file_path');
            $table->string('original_filename');
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('company_profile_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
        });

        foreach (self::TENANT_TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('company_profile_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            });
        }

        $this->backfill();

        Schema::table('employees', function (Blueprint $table) {
            $table->dropUnique('employees_staff_no_unique');
            $table->unique(['company_profile_id', 'staff_no']);
        });
        Schema::table('payroll_runs', function (Blueprint $table) {
            $table->dropUnique('payroll_runs_period_unique');
            $table->unique(['company_profile_id', 'period']);
        });
        Schema::table('pay_components', function (Blueprint $table) {
            $table->dropUnique('pay_components_code_unique');
            $table->unique(['company_profile_id', 'code']);
        });
        Schema::table('document_requirements', function (Blueprint $table) {
            $table->dropUnique('document_requirements_code_unique');
            $table->unique(['company_profile_id', 'code']);
        });
    }

    private function backfill(): void
    {
        $hasData = collect(self::TENANT_TABLES)->contains(fn ($t) => DB::table($t)->exists())
            || DB::table('users')->whereIn('role', ['admin', 'employee'])->exists();

        $companyId = DB::table('company_profiles')->orderBy('id')->value('id');

        if (! $companyId && ! $hasData) {
            return; // fresh install: the seeder creates employers
        }

        if (! $companyId) {
            $companyId = DB::table('company_profiles')->insertGetId([
                'name' => 'My Company', 'pay_day' => 28, 'wcfcb_rate' => 0.015,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        // The company that existed before multi-employer support is already trusted.
        DB::table('company_profiles')->update([
            'status' => 'approved',
            'submitted_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)'),
            'verified_at' => now(),
        ]);

        foreach (self::TENANT_TABLES as $name) {
            DB::table($name)->whereNull('company_profile_id')->update(['company_profile_id' => $companyId]);
        }

        DB::table('users')->whereIn('role', ['admin', 'employee'])->whereNull('company_profile_id')
            ->update(['company_profile_id' => $companyId]);
    }

    public function down(): void
    {
        Schema::table('document_requirements', function (Blueprint $table) {
            $table->dropUnique(['company_profile_id', 'code']);
            $table->unique('code');
        });
        Schema::table('pay_components', function (Blueprint $table) {
            $table->dropUnique(['company_profile_id', 'code']);
            $table->unique('code');
        });
        Schema::table('payroll_runs', function (Blueprint $table) {
            $table->dropUnique(['company_profile_id', 'period']);
            $table->unique('period');
        });
        Schema::table('employees', function (Blueprint $table) {
            $table->dropUnique(['company_profile_id', 'staff_no']);
            $table->unique('staff_no');
        });

        foreach ([...self::TENANT_TABLES, 'users'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropConstrainedForeignId('company_profile_id');
            });
        }

        Schema::dropIfExists('company_verification_documents');

        Schema::table('company_profiles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verified_by');
            $table->dropIndex(['status']);
            $table->dropColumn(['status', 'pacra_number', 'submitted_at', 'verified_at', 'rejection_reason', 'suspended_reason']);
        });
    }
};
