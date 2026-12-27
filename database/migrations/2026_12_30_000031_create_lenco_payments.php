<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lenco_payments', function (Blueprint $table) {
            $table->id();
            // Our reference, made on the server before Lenco is contacted.
            $table->string('reference', 64)->unique();
            $table->foreignId('company_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_invoice_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('ZMW');
            $table->string('channel', 20); // mobile-money | checkout
            $table->string('phone', 20)->nullable();
            $table->string('operator', 20)->nullable();
            $table->string('status', 30)->default('pending'); // pending | pay-offline | successful | failed | amount_mismatch
            // Lenco's own id: unique, so a retried webhook can never credit twice.
            $table->string('lenco_collection_id', 64)->nullable()->unique();
            $table->string('lenco_reference', 64)->nullable();
            $table->decimal('amount_received', 12, 2)->nullable();
            $table->string('reason', 255)->nullable();
            $table->foreignId('initiated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lenco_payments');
    }
};
