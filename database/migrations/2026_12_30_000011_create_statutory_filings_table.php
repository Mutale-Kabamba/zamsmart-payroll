<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('statutory_rule_versions', function (Blueprint $table) {
            // Day of the following month each return / payment is due, e.g. {"PAYE":10,"WHT":14}. Null = config default.
            $table->json('filing_due_days')->nullable();
        });

        // One row per return the employer has filed / paid; amounts due are worked out from locked payroll.
        Schema::create('statutory_filings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_profile_id')->constrained()->cascadeOnDelete();
            $table->string('period', 7);  // YYYY-MM (WCFCB: YYYY-00 for the year)
            $table->string('agency', 10); // PAYE | NAPSA | NHIMA | SDL | WCFCB | WHT
            $table->decimal('amount_due', 14, 2)->default(0);
            $table->date('due_date');
            $table->date('filed_at')->nullable();
            $table->date('paid_at')->nullable();
            $table->decimal('amount_paid', 14, 2)->nullable();
            $table->string('receipt_no', 100)->nullable();
            $table->string('proof_path')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('last_reminded_at')->nullable();
            $table->timestamps();

            $table->unique(['company_profile_id', 'period', 'agency']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('statutory_filings');
        Schema::table('statutory_rule_versions', function (Blueprint $table) {
            $table->dropColumn('filing_due_days');
        });
    }
};
