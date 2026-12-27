<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_profiles', function (Blueprint $table) {
            if (! Schema::hasColumn('company_profiles', 'brand_portal_theme')) {
                $table->string('brand_portal_theme', 30)->default('default')->after('brand_logo_dark_path');
            }
            if (! Schema::hasColumn('company_profiles', 'brand_slug')) {
                $table->string('brand_slug', 80)->nullable()->unique()->after('brand_portal_theme');
            }
        });
    }

    public function down(): void
    {
        Schema::table('company_profiles', function (Blueprint $table) {
            if (Schema::hasColumn('company_profiles', 'brand_slug')) {
                $table->dropUnique(['brand_slug']);
                $table->dropColumn('brand_slug');
            }
            if (Schema::hasColumn('company_profiles', 'brand_portal_theme')) {
                $table->dropColumn('brand_portal_theme');
            }
        });
    }
};
