<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->boolean('napsa_exempt')->default(false)->after('napsa_ssn');
            $table->string('napsa_exemption_category', 50)->nullable()->after('napsa_exempt');
            $table->string('napsa_exemption_ref', 100)->nullable()->after('napsa_exemption_category');
            $table->date('napsa_exemption_scheme_joined_at')->nullable()->after('napsa_exemption_ref');
            $table->foreignId('napsa_exemption_document_id')->nullable()->after('napsa_exemption_scheme_joined_at')
                ->constrained('employee_documents')->nullOnDelete();
            $table->foreignId('napsa_exemption_verified_by')->nullable()->after('napsa_exemption_document_id')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('napsa_exemption_verified_at')->nullable()->after('napsa_exemption_verified_by');
        });

        if (Schema::hasTable('benefit_schemes') && ! Schema::hasColumn('benefit_schemes', 'scheme_category')) {
            Schema::table('benefit_schemes', function (Blueprint $table) {
                $table->string('scheme_category', 40)->nullable()->after('type');
            });
        }
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropConstrainedForeignId('napsa_exemption_verified_by');
            $table->dropConstrainedForeignId('napsa_exemption_document_id');
            $table->dropColumn([
                'napsa_exempt',
                'napsa_exemption_category',
                'napsa_exemption_ref',
                'napsa_exemption_scheme_joined_at',
                'napsa_exemption_verified_at',
            ]);
        });

        if (Schema::hasTable('benefit_schemes') && Schema::hasColumn('benefit_schemes', 'scheme_category')) {
            Schema::table('benefit_schemes', function (Blueprint $table) {
                $table->dropColumn('scheme_category');
            });
        }
    }
};
