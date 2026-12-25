<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_profile_id')->constrained()->cascadeOnDelete();
            $table->string('code', 40);
            $table->string('name', 100);
            $table->decimal('days_per_year', 6, 2)->nullable(); // null = no yearly limit
            $table->boolean('is_paid')->default(true);
            $table->boolean('accrues')->default(false);        // annual leave: built up by payroll
            $table->boolean('allow_negative')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(50);
            $table->timestamps();

            $table->unique(['company_profile_id', 'code']);
        });

        // Every movement of a leave balance, with what caused it.
        Schema::create('leave_ledger', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('leave_type', 40);
            $table->string('entry_type', 20); // opening | accrual | taken | adjustment | reversal
            $table->decimal('days', 7, 2);    // + adds to the balance, - takes from it
            $table->decimal('balance_after', 7, 2)->nullable();
            $table->foreignId('leave_request_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('payroll_run_id')->nullable()->constrained()->nullOnDelete();
            $table->string('note')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['employee_id', 'leave_type']);
        });

        Schema::table('leave_requests', function (Blueprint $table) {
            $table->boolean('half_day')->default(false)->after('days');
            $table->timestamp('cancelled_at')->nullable();
        });

        // Opening balance for every existing employee, so the ledger explains today's figure.
        $now = now();
        DB::table('employees')->select(['id', 'company_profile_id', 'annual_leave_balance'])->orderBy('id')
            ->chunk(500, function ($employees) use ($now) {
                $rows = [];
                foreach ($employees as $e) {
                    if ($e->company_profile_id === null) {
                        continue;
                    }
                    $rows[] = [
                        'company_profile_id' => $e->company_profile_id, 'employee_id' => $e->id, 'leave_type' => 'annual',
                        'entry_type' => 'opening', 'days' => (float) $e->annual_leave_balance, 'balance_after' => (float) $e->annual_leave_balance,
                        'note' => 'Balance when the leave ledger started', 'created_at' => $now, 'updated_at' => $now,
                    ];
                }
                if ($rows) {
                    DB::table('leave_ledger')->insert($rows);
                }
            });
    }

    public function down(): void
    {
        Schema::table('leave_requests', function (Blueprint $table) {
            $table->dropColumn(['half_day', 'cancelled_at']);
        });
        Schema::dropIfExists('leave_ledger');
        Schema::dropIfExists('leave_types');
    }
};
