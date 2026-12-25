<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Work schedules: how each employer operates (Mon–Fri, Mon–Sat half day, rotating 3 shifts, 4 on 4 off…).
 * A schedule is a list of shifts (or days off) per day: 7 entries Mon–Sun for a weekly schedule,
 * or a 2–56 day cycle from anchor_date for a rotating one. Employees on a rotation can start at a
 * different day of the cycle (schedule_offset), so crews can be staggered.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shift_templates', function (Blueprint $table) {
            $table->boolean('is_half_day')->default(false)->after('is_night');
        });

        Schema::create('work_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_profile_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('kind', 10)->default('weekly'); // weekly | rotating
            $table->json('days');
            $table->date('anchor_date')->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['company_profile_id', 'is_active']);
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->foreignId('work_schedule_id')->nullable()->after('job_category')->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('schedule_offset')->default(0)->after('work_schedule_id');
        });

        // Half-day Saturdays make a month 24.5 working days.
        Schema::table('payroll_items', function (Blueprint $table) {
            $table->decimal('working_days_in_month', 4, 1)->default(22)->change();
        });
    }

    public function down(): void
    {
        Schema::table('payroll_items', function (Blueprint $table) {
            $table->unsignedTinyInteger('working_days_in_month')->default(22)->change();
        });
        Schema::table('employees', function (Blueprint $table) {
            $table->dropConstrainedForeignId('work_schedule_id');
            $table->dropColumn('schedule_offset');
        });
        Schema::dropIfExists('work_schedules');
        Schema::table('shift_templates', fn (Blueprint $table) => $table->dropColumn('is_half_day'));
    }
};
