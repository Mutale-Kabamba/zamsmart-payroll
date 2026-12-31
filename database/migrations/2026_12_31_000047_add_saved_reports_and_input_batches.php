<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('saved_reports')) {
            Schema::create('saved_reports', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_profile_id')->constrained('company_profiles')->cascadeOnDelete();
                $table->string('name', 120);
                $table->json('fields');
                $table->json('headings')->nullable();
                $table->json('filters')->nullable();
                $table->boolean('include_header')->default(true);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('payroll_input_batches')) {
            Schema::create('payroll_input_batches', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_profile_id')->constrained('company_profiles')->cascadeOnDelete();
                $table->foreignId('payroll_run_id')->nullable()->constrained('payroll_runs')->nullOnDelete();
                $table->string('filename', 180)->nullable();
                $table->unsignedInteger('line_count')->default(0);
                $table->unsignedInteger('flagged_count')->default(0);
                $table->string('status', 20)->default('pending'); // pending | approved | rejected
                $table->foreignId('imported_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('payroll_runs', function (Blueprint $table) {
            if (! Schema::hasColumn('payroll_runs', 'reversed_at')) {
                $table->timestamp('reversed_at')->nullable();
            }
            if (! Schema::hasColumn('payroll_runs', 'reversed_by')) {
                $table->foreignId('reversed_by')->nullable()->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('payroll_runs', 'reversal_reason')) {
                $table->string('reversal_reason', 255)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_reports');
        Schema::dropIfExists('payroll_input_batches');

        Schema::table('payroll_runs', function (Blueprint $table) {
            if (Schema::hasColumn('payroll_runs', 'reversed_by')) {
                $table->dropConstrainedForeignId('reversed_by');
            }
            foreach (['reversed_at', 'reversal_reason'] as $col) {
                if (Schema::hasColumn('payroll_runs', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
