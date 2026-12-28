<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('employees') && ! Schema::hasColumn('employees', 'avatar_path')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->string('avatar_path', 255)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('employees') && Schema::hasColumn('employees', 'avatar_path')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->dropColumn('avatar_path');
            });
        }
    }
};
