<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('statutory_rule_versions', function (Blueprint $table) {
            // Withholding tax on payments to contractors / consultants (Income Tax Act). Editable by the Super Admin.
            $table->decimal('wht_rate', 6, 4)->default(0.15);
            $table->decimal('wht_rate_non_resident', 6, 4)->default(0.20);
        });

        Schema::create('contractors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_profile_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('tpin', 20)->nullable();
            $table->string('nrc_number', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('service')->nullable();
            $table->boolean('is_resident')->default(true);
            $table->decimal('wht_rate', 6, 4)->nullable(); // null = rate from the statutory rules
            $table->string('payment_method', 20)->default('bank');
            $table->string('bank_name')->nullable();
            $table->string('bank_branch')->nullable();
            $table->string('bank_account_no')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('contractor_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('contractor_id')->constrained()->cascadeOnDelete();
            $table->string('period', 7); // YYYY-MM the WHT belongs to
            $table->date('payment_date');
            $table->string('invoice_no', 60)->nullable();
            $table->string('description')->nullable();
            $table->decimal('gross', 14, 2);
            $table->decimal('wht_rate', 6, 4);
            $table->decimal('wht_amount', 14, 2);
            $table->decimal('net', 14, 2);
            $table->string('status', 20)->default('pending'); // pending | approved | paid | rejected
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['company_profile_id', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contractor_payments');
        Schema::dropIfExists('contractors');
        Schema::table('statutory_rule_versions', function (Blueprint $table) {
            $table->dropColumn(['wht_rate', 'wht_rate_non_resident']);
        });
    }
};
