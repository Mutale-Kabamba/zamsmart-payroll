<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The part of a payslip's unpaid days that came from approved unpaid leave, so a draft payslip
     * can follow later leave changes without losing days HR added by hand or from attendance.
     */
    public function up(): void
    {
        Schema::table('payroll_items', function (Blueprint $table) {
            $table->decimal('leave_unpaid_days', 5, 2)->nullable()->after('unpaid_leave_days');
        });
    }

    public function down(): void
    {
        Schema::table('payroll_items', function (Blueprint $table) {
            $table->dropColumn('leave_unpaid_days');
        });
    }
};
