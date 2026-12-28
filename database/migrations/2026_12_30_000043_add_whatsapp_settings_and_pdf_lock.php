<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('company_profiles') && ! Schema::hasColumn('company_profiles', 'whatsapp_settings')) {
            Schema::table('company_profiles', function (Blueprint $table) {
                $table->json('whatsapp_settings')->nullable();
            });
        }

        if (Schema::hasTable('employees') && ! Schema::hasColumn('employees', 'document_unlock_code')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->text('document_unlock_code')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('company_profiles') && Schema::hasColumn('company_profiles', 'whatsapp_settings')) {
            Schema::table('company_profiles', function (Blueprint $table) {
                $table->dropColumn('whatsapp_settings');
            });
        }

        if (Schema::hasTable('employees') && Schema::hasColumn('employees', 'document_unlock_code')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->dropColumn('document_unlock_code');
            });
        }
    }
};
