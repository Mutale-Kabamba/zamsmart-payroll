<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payroll_runs', function (Blueprint $table) {
            // regular = the month's main payroll (sequence 0); off-cycle runs follow it (1, 2, ...).
            if (! Schema::hasColumn('payroll_runs', 'run_type')) {
                $table->string('run_type', 30)->default('regular')->after('period');
            }
            if (! Schema::hasColumn('payroll_runs', 'sequence')) {
                $table->unsignedSmallInteger('sequence')->default(0)->after('run_type');
            }
            if (! Schema::hasColumn('payroll_runs', 'label')) {
                $table->string('label', 120)->nullable()->after('sequence');
            }
            if (! Schema::hasColumn('payroll_runs', 'leave_accrued_days')) {
                $table->decimal('leave_accrued_days', 6, 2)->nullable();
            }
            if (! Schema::hasColumn('payroll_runs', 'revision')) {
                $table->unsignedSmallInteger('revision')->default(0);
            }
        });

        // Add the replacement unique index FIRST so MySQL keeps an index backing the company_profile_id FK.
        Schema::table('payroll_runs', function (Blueprint $table) {
            if (! Schema::hasIndex('payroll_runs', ['company_profile_id', 'period', 'sequence'], 'unique')) {
                $table->unique(['company_profile_id', 'period', 'sequence']);
            }
        });

        Schema::table('payroll_runs', function (Blueprint $table) {
            if (Schema::hasIndex('payroll_runs', ['company_profile_id', 'period'], 'unique')) {
                $table->dropUnique(['company_profile_id', 'period']);
            }
        });

        if (! Schema::hasColumn('payroll_items', 'napsa_insurable')) {
            Schema::table('payroll_items', function (Blueprint $table) {
                // Earnings NAPSA was charged on (after the monthly ceiling); off-cycle runs use the month's total.
                $table->decimal('napsa_insurable', 12, 2)->default(0);
            });
        }

        if (! Schema::hasTable('payroll_run_revisions')) {
            // What a run looked like each time it was reopened.
            Schema::create('payroll_run_revisions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_profile_id')->constrained()->cascadeOnDelete();
                $table->foreignId('payroll_run_id')->constrained()->cascadeOnDelete();
                $table->unsignedSmallInteger('revision');
                $table->text('reason');
                $table->json('totals');
                $table->json('items');
                $table->foreignId('reopened_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_run_revisions');

        if (Schema::hasColumn('payroll_items', 'napsa_insurable')) {
            Schema::table('payroll_items', function (Blueprint $table) {
                $table->dropColumn('napsa_insurable');
            });
        }

        Schema::table('payroll_runs', function (Blueprint $table) {
            if (! Schema::hasIndex('payroll_runs', ['company_profile_id', 'period'], 'unique')) {
                $table->unique(['company_profile_id', 'period']);
            }
        });

        Schema::table('payroll_runs', function (Blueprint $table) {
            if (Schema::hasIndex('payroll_runs', ['company_profile_id', 'period', 'sequence'], 'unique')) {
                $table->dropUnique(['company_profile_id', 'period', 'sequence']);
            }
        });

        Schema::table('payroll_runs', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['run_type', 'sequence', 'label', 'leave_accrued_days', 'revision'],
                fn (string $c) => Schema::hasColumn('payroll_runs', $c),
            ));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
