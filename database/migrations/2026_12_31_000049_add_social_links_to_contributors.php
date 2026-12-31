<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contributors', function (Blueprint $table) {
            if (! Schema::hasColumn('contributors', 'x_url')) {
                $table->string('x_url', 255)->nullable();
            }
            if (! Schema::hasColumn('contributors', 'facebook_url')) {
                $table->string('facebook_url', 255)->nullable();
            }
            if (! Schema::hasColumn('contributors', 'instagram_url')) {
                $table->string('instagram_url', 255)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('contributors', function (Blueprint $table) {
            foreach (['x_url', 'facebook_url', 'instagram_url'] as $col) {
                if (Schema::hasColumn('contributors', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
