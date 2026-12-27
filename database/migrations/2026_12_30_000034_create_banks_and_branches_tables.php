<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('banks')) {
            Schema::create('banks', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120);
                $table->string('short_name', 40)->unique();
                $table->string('category', 40)->default('commercial_bank'); // commercial_bank | building_society | savings_bank
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('bank_branches')) {
            Schema::create('bank_branches', function (Blueprint $table) {
                $table->id();
                $table->foreignId('bank_id')->constrained('banks')->cascadeOnDelete();
                $table->string('name', 120);
                $table->string('town', 80)->nullable();
                $table->string('province', 80)->nullable();
                $table->string('address', 255)->nullable();
                $table->timestamps();

                $table->unique(['bank_id', 'name', 'town']);
                $table->index(['bank_id', 'town']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_branches');
        Schema::dropIfExists('banks');
    }
};
