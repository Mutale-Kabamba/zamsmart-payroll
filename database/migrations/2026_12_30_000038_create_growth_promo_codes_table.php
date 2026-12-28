<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('promo_codes')) {
            Schema::create('promo_codes', function (Blueprint $table) {
                $table->id();
                $table->string('code', 40)->unique();
                $table->string('label', 120);
                $table->string('partner_name', 120)->nullable();
                $table->unsignedTinyInteger('discount_pct')->default(10);
                $table->unsignedTinyInteger('commission_pct')->default(0);
                $table->unsignedInteger('max_redemptions')->nullable();
                $table->unsignedInteger('redemptions')->default(0);
                $table->date('expires_at')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('promo_codes');
    }
};
