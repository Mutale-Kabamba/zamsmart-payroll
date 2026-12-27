<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_profiles', function (Blueprint $table) {
            if (! Schema::hasColumn('company_profiles', 'brand_sidebar_mode')) {
                $table->string('brand_sidebar_mode', 20)->default('brand')->after('brand_hide_zamsmart_footer');
            }
            if (! Schema::hasColumn('company_profiles', 'brand_radius')) {
                $table->string('brand_radius', 20)->default('balanced')->after('brand_sidebar_mode');
            }
            if (! Schema::hasColumn('company_profiles', 'brand_font')) {
                $table->string('brand_font', 20)->default('titillium')->after('brand_radius');
            }
            if (! Schema::hasColumn('company_profiles', 'brand_support_email')) {
                $table->string('brand_support_email', 150)->nullable()->after('brand_font');
            }
            if (! Schema::hasColumn('company_profiles', 'brand_portal_greeting')) {
                $table->string('brand_portal_greeting', 255)->nullable()->after('brand_support_email');
            }
            if (! Schema::hasColumn('company_profiles', 'brand_logo_dark_path')) {
                $table->string('brand_logo_dark_path', 255)->nullable()->after('brand_logo_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('company_profiles', function (Blueprint $table) {
            foreach (['brand_logo_dark_path', 'brand_portal_greeting', 'brand_support_email', 'brand_font', 'brand_radius', 'brand_sidebar_mode'] as $col) {
                if (Schema::hasColumn('company_profiles', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
