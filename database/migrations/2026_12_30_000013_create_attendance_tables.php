<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Optional attendance & shifts module (off by default per employer). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_profiles', function (Blueprint $table) {
            $table->boolean('attendance_enabled')->default(false);
            $table->decimal('attendance_daily_hours', 4, 2)->default(8);
        });

        Schema::create('work_sites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_profile_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->unsignedInteger('radius_m')->default(200);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('shift_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_profile_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('start_time', 5); // HH:MM
            $table->string('end_time', 5);   // earlier than start = ends next day
            $table->unsignedSmallInteger('break_minutes')->default(0);
            $table->boolean('is_night')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('shift_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->date('work_date');
            $table->foreignId('shift_template_id')->constrained()->cascadeOnDelete();
            $table->foreignId('work_site_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['employee_id', 'work_date']);
            $table->index(['company_profile_id', 'work_date']);
        });

        Schema::create('attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shift_assignment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('work_site_id')->nullable()->constrained()->nullOnDelete();
            $table->date('work_date');
            $table->timestamp('clock_in_at');
            $table->timestamp('clock_out_at')->nullable();
            $table->decimal('in_latitude', 10, 7)->nullable();
            $table->decimal('in_longitude', 10, 7)->nullable();
            $table->unsignedInteger('in_accuracy_m')->nullable();
            $table->unsignedInteger('in_distance_m')->nullable();
            $table->boolean('in_within_geofence')->nullable(); // null = no location or no sites set up
            $table->decimal('out_latitude', 10, 7)->nullable();
            $table->decimal('out_longitude', 10, 7)->nullable();
            $table->unsignedInteger('out_accuracy_m')->nullable();
            $table->boolean('out_within_geofence')->nullable();
            $table->decimal('hours_worked', 5, 2)->nullable();
            $table->decimal('overtime_normal_hours', 5, 2)->default(0);
            $table->decimal('overtime_holiday_hours', 5, 2)->default(0);
            $table->boolean('is_night')->default(false);
            $table->string('source')->default('web'); // web | manual
            $table->string('edit_reason')->nullable();
            $table->foreignId('edited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['company_profile_id', 'work_date']);
            $table->index(['employee_id', 'work_date']);
        });

        Schema::create('shift_swaps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requester_assignment_id')->constrained('shift_assignments')->cascadeOnDelete();
            $table->foreignId('colleague_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('colleague_assignment_id')->nullable()->constrained('shift_assignments')->cascadeOnDelete(); // null = colleague covers, requester gets the day off
            $table->string('status')->default('pending'); // pending (colleague) | accepted (HR) | approved | declined | rejected | cancelled
            $table->string('note', 255)->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shift_swaps');
        Schema::dropIfExists('attendance_records');
        Schema::dropIfExists('shift_assignments');
        Schema::dropIfExists('shift_templates');
        Schema::dropIfExists('work_sites');
        Schema::table('company_profiles', fn (Blueprint $t) => $t->dropColumn(['attendance_enabled', 'attendance_daily_hours']));
    }
};
