<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pay_components', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 120);
            $table->string('category', 20); // earning | deduction
            $table->string('calculation_type', 30)->default('fixed'); // fixed | percentage_basic | percentage_gross | rate_x_qty
            $table->decimal('default_value', 12, 2)->default(0);
            $table->boolean('is_taxable')->default(true);
            $table->boolean('is_pro_rata')->default(false);
            $table->boolean('requires_consent')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['category', 'is_active', 'sort_order']);
        });

        Schema::create('payroll_item_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pay_component_id')->nullable()->constrained()->nullOnDelete();
            $table->string('category', 20); // earning | deduction
            $table->string('code', 50)->nullable();
            $table->string('name', 120);
            $table->string('calculation_type', 30)->default('fixed'); // fixed | percentage_basic | percentage_gross | rate_x_qty
            $table->decimal('rate', 12, 4)->default(0);
            $table->decimal('quantity', 10, 2)->default(1);
            $table->decimal('amount', 12, 2)->default(0);
            $table->boolean('is_taxable')->default(true);
            $table->boolean('is_pro_rata')->default(false);
            $table->boolean('consent_signed')->default(true);
            $table->string('source', 20)->default('one_off'); // contract | one_off
            $table->boolean('save_to_contract')->default(false);
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index(['payroll_item_id', 'category']);
            $table->index('pay_component_id');
        });

        Schema::table('employee_contracts', function (Blueprint $table) {
            $table->json('recurring_earnings')->nullable()->after('non_taxable_allowances');
        });
    }

    public function down(): void
    {
        Schema::table('employee_contracts', function (Blueprint $table) {
            $table->dropColumn('recurring_earnings');
        });

        Schema::dropIfExists('payroll_item_lines');
        Schema::dropIfExists('pay_components');
    }
};
