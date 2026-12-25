<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Optional USD contracts: amounts agreed in USD, paid and taxed in ZMW at the run's exchange rate. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_contracts', function (Blueprint $table) {
            $table->string('currency', 3)->default('ZMW');
        });
        Schema::table('payroll_runs', function (Blueprint $table) {
            $table->decimal('exchange_rate', 12, 4)->nullable(); // ZMW per 1 USD
        });
        Schema::table('payroll_items', function (Blueprint $table) {
            $table->string('currency', 3)->default('ZMW'); // the contract's currency when calculated
        });
    }

    public function down(): void
    {
        Schema::table('employee_contracts', fn (Blueprint $t) => $t->dropColumn('currency'));
        Schema::table('payroll_runs', fn (Blueprint $t) => $t->dropColumn('exchange_rate'));
        Schema::table('payroll_items', fn (Blueprint $t) => $t->dropColumn('currency'));
    }
};
