<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_profiles', function (Blueprint $table) {
            if (! Schema::hasColumn('company_profiles', 'brand_logo_path')) {
                $table->string('brand_logo_path', 255)->nullable()->after('bank_account_no');
            }
            if (! Schema::hasColumn('company_profiles', 'brand_primary_color')) {
                $table->string('brand_primary_color', 20)->nullable()->after('brand_logo_path');
            }
            if (! Schema::hasColumn('company_profiles', 'brand_accent_color')) {
                $table->string('brand_accent_color', 20)->nullable()->after('brand_primary_color');
            }
            if (! Schema::hasColumn('company_profiles', 'brand_email_template')) {
                $table->string('brand_email_template', 40)->nullable()->after('brand_accent_color');
            }
            if (! Schema::hasColumn('company_profiles', 'brand_footer_text')) {
                $table->string('brand_footer_text', 255)->nullable()->after('brand_email_template');
            }
            if (! Schema::hasColumn('company_profiles', 'brand_hide_zamsmart_footer')) {
                $table->boolean('brand_hide_zamsmart_footer')->default(false)->after('brand_footer_text');
            }
        });
    }

    public function down(): void
    {
        Schema::table('company_profiles', function (Blueprint $table) {
            foreach (['brand_hide_zamsmart_footer', 'brand_footer_text', 'brand_email_template', 'brand_accent_color', 'brand_primary_color', 'brand_logo_path'] as $col) {
                if (Schema::hasColumn('company_profiles', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
