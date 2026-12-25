<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('company_subscriptions')) {
            Schema::create('company_subscriptions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_profile_id')->unique()->constrained()->cascadeOnDelete();
                $table->string('plan_slug', 30)->default('growth'); // starter | growth | enterprise | custom
                $table->string('billing_cycle', 20)->default('monthly'); // monthly | annual
                $table->string('status', 30)->default('trialing'); // trialing | active | past_due | cancelled
                $table->timestamp('trial_ends_at')->nullable();
                $table->date('current_period_start')->nullable();
                $table->date('current_period_end')->nullable();
                $table->decimal('custom_monthly_price', 12, 2)->nullable();
                $table->unsignedInteger('custom_included_staff')->nullable();
                $table->decimal('custom_extra_staff_rate', 10, 2)->nullable();
                $table->unsignedTinyInteger('bureau_discount_pct')->default(0);
                $table->string('notes', 500)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('subscription_invoices')) {
            Schema::create('subscription_invoices', function (Blueprint $table) {
                $table->id();
                $table->string('invoice_no', 40)->unique();
                $table->foreignId('company_profile_id')->constrained()->cascadeOnDelete();
                $table->foreignId('company_subscription_id')->nullable()->constrained()->nullOnDelete();
                $table->string('plan_slug', 30);
                $table->string('billing_cycle', 20)->default('monthly');
                $table->date('period_start');
                $table->date('period_end');
                $table->decimal('base_amount', 12, 2)->default(0);
                $table->unsignedInteger('active_staff_count')->default(0);
                $table->unsignedInteger('extra_staff_count')->default(0);
                $table->decimal('extra_staff_amount', 12, 2)->default(0);
                $table->decimal('addon_amount', 12, 2)->default(0);
                $table->decimal('discount_amount', 12, 2)->default(0);
                $table->decimal('total_amount', 12, 2)->default(0);
                $table->string('payment_method', 30)->nullable(); // mtn_momo | airtel_money | zamtel_momo | bank_transfer
                $table->string('payment_reference', 120)->nullable();
                $table->string('proof_path', 255)->nullable();
                $table->string('status', 30)->default('unpaid'); // unpaid | pending_verification | paid | rejected | void
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('paid_at')->nullable();
                $table->string('admin_note', 255)->nullable();
                $table->timestamps();
                $table->index(['company_profile_id', 'status']);
            });
        }

        if (! Schema::hasTable('company_addons')) {
            Schema::create('company_addons', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_profile_id')->constrained()->cascadeOnDelete();
                $table->string('addon_key', 40); // dfy_small | dfy_medium
                $table->decimal('price', 12, 2)->default(0);
                $table->string('status', 30)->default('requested'); // requested | invoiced | paid | completed | cancelled
                $table->string('notes', 500)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('company_addons');
        Schema::dropIfExists('subscription_invoices');
        Schema::dropIfExists('company_subscriptions');
    }
};
