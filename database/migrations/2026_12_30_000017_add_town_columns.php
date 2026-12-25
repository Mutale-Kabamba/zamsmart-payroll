<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// District town (one of Zambia's 116 districts, config/zambia.php) for the employer and its work sites.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_profiles', function (Blueprint $table) {
            $table->string('town', 60)->nullable()->after('address');
        });
        Schema::table('work_sites', function (Blueprint $table) {
            $table->string('town', 60)->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('company_profiles', fn (Blueprint $table) => $table->dropColumn('town'));
        Schema::table('work_sites', fn (Blueprint $table) => $table->dropColumn('town'));
    }
};
