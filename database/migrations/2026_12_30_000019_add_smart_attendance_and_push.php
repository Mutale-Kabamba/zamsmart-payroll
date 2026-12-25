<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_profiles', function (Blueprint $table) {
            if (! Schema::hasColumn('company_profiles', 'require_geofence_clock_in')) {
                $table->boolean('require_geofence_clock_in')->default(true);
            }
            if (! Schema::hasColumn('company_profiles', 'auto_clock_out_after_away_minutes')) {
                $table->unsignedSmallInteger('auto_clock_out_after_away_minutes')->default(20);
            }
            if (! Schema::hasColumn('company_profiles', 'geofence_max_accuracy_m')) {
                $table->unsignedSmallInteger('geofence_max_accuracy_m')->default(150);
            }
            if (! Schema::hasColumn('company_profiles', 'shift_prompts_enabled')) {
                $table->boolean('shift_prompts_enabled')->default(true);
            }
        });

        Schema::table('shift_templates', function (Blueprint $table) {
            if (! Schema::hasColumn('shift_templates', 'break_start_time')) {
                $table->string('break_start_time', 5)->nullable();
            }
            if (! Schema::hasColumn('shift_templates', 'break_end_time')) {
                $table->string('break_end_time', 5)->nullable();
            }
            if (! Schema::hasColumn('shift_templates', 'break_is_paid')) {
                $table->boolean('break_is_paid')->default(false);
            }
            if (! Schema::hasColumn('shift_templates', 'min_hours_for_break')) {
                $table->decimal('min_hours_for_break', 4, 2)->default(5.00);
            }
        });

        Schema::table('employees', function (Blueprint $table) {
            if (! Schema::hasColumn('employees', 'bypass_geofence')) {
                $table->boolean('bypass_geofence')->default(false);
            }
        });

        Schema::table('attendance_records', function (Blueprint $table) {
            if (! Schema::hasColumn('attendance_records', 'scheduled_end_at')) {
                $table->timestamp('scheduled_end_at')->nullable();
            }
            if (! Schema::hasColumn('attendance_records', 'away_since_at')) {
                $table->timestamp('away_since_at')->nullable();
            }
            if (! Schema::hasColumn('attendance_records', 'last_seen_at')) {
                $table->timestamp('last_seen_at')->nullable();
            }
            if (! Schema::hasColumn('attendance_records', 'last_within_geofence')) {
                $table->boolean('last_within_geofence')->nullable();
            }
            if (! Schema::hasColumn('attendance_records', 'break_minutes_deducted')) {
                $table->unsignedSmallInteger('break_minutes_deducted')->nullable();
            }
            if (! Schema::hasColumn('attendance_records', 'auto_note')) {
                $table->string('auto_note', 255)->nullable();
            }
        });

        if (! Schema::hasTable('attendance_apologies')) {
            Schema::create('attendance_apologies', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_profile_id')->constrained()->cascadeOnDelete();
                $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
                $table->date('work_date');
                $table->string('type', 20)->default('late'); // late | sick | absent | remote | other
                $table->string('reason', 500);
                $table->string('status', 20)->default('pending'); // pending | approved | declined
                $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('decided_at')->nullable();
                $table->string('decision_note', 255)->nullable();
                $table->timestamps();
                $table->index(['company_profile_id', 'work_date']);
                $table->index(['employee_id', 'work_date']);
            });
        }

        if (! Schema::hasTable('push_subscriptions')) {
            Schema::create('push_subscriptions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_profile_id')->nullable()->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('endpoint', 500)->unique();
                $table->string('p256dh', 255);
                $table->string('auth', 255);
                $table->string('content_encoding', 30)->nullable();
                $table->string('platform', 20)->default('web');
                $table->timestamp('last_used_at')->nullable();
                $table->timestamps();
                $table->index(['user_id', 'platform']);
            });
        }

        if (! Schema::hasTable('attendance_prompts')) {
            Schema::create('attendance_prompts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_profile_id')->constrained()->cascadeOnDelete();
                $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
                $table->date('work_date');
                $table->string('prompt_type', 30); // arrival_clock_in | cob_clock_out | auto_clock_out
                $table->timestamp('sent_at');
                $table->timestamps();
                $table->unique(['employee_id', 'work_date', 'prompt_type'], 'attendance_prompts_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_prompts');
        Schema::dropIfExists('push_subscriptions');
        Schema::dropIfExists('attendance_apologies');

        Schema::table('attendance_records', function (Blueprint $table) {
            $table->dropColumn([
                'scheduled_end_at', 'away_since_at', 'last_seen_at',
                'last_within_geofence', 'break_minutes_deducted', 'auto_note',
            ]);
        });

        Schema::table('employees', fn (Blueprint $t) => $t->dropColumn('bypass_geofence'));

        Schema::table('shift_templates', function (Blueprint $table) {
            $table->dropColumn(['break_start_time', 'break_end_time', 'break_is_paid', 'min_hours_for_break']);
        });

        Schema::table('company_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'require_geofence_clock_in', 'auto_clock_out_after_away_minutes',
                'geofence_max_accuracy_m', 'shift_prompts_enabled',
            ]);
        });
    }
};
