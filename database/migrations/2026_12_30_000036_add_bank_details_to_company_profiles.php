<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('company_profiles')) {
            Schema::table('company_profiles', function (Blueprint $table) {
                if (! Schema::hasColumn('company_profiles', 'bank_branch')) {
                    $table->string('bank_branch', 120)->nullable();
                }
                if (! Schema::hasColumn('company_profiles', 'bank_code')) {
                    $table->string('bank_code', 20)->nullable();
                }
                if (! Schema::hasColumn('company_profiles', 'bank_swift_code')) {
                    $table->string('bank_swift_code', 20)->nullable();
                }
                if (! Schema::hasColumn('company_profiles', 'bank_sort_code')) {
                    $table->string('bank_sort_code', 20)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('company_profiles')) {
            Schema::table('company_profiles', function (Blueprint $table) {
                foreach (['bank_branch', 'bank_code', 'bank_swift_code', 'bank_sort_code'] as $col) {
                    if (Schema::hasColumn('company_profiles', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
