<?php

namespace Tests\Feature;

use App\Models\AttendanceApology;
use App\Models\AttendancePrompt;
use App\Models\AttendanceRecord;
use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Models\ShiftAssignment;
use App\Models\ShiftTemplate;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Models\WorkSite;
use App\Services\AttendanceAutomationService;
use App\Services\AttendanceService;
use App\Support\Tenant;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmartAttendanceTest extends TestCase
{
    use RefreshDatabase;

    private CompanyProfile $company;

    private Employee $employee;

    private User $employeeUser;

    private User $admin;

    private WorkSite $site;

    private ShiftTemplate $shift;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = CompanyProfile::create([
            'name' => 'SmartCo Zambia',
            'status' => CompanyProfile::STATUS_APPROVED,
            'attendance_enabled' => true,
            'attendance_daily_hours' => 8,
            'require_geofence_clock_in' => true,
            'auto_clock_out_after_away_minutes' => 20,
            'geofence_max_accuracy_m' => 150,
            'shift_prompts_enabled' => true,
        ]);

        Tenant::set($this->company);

        $this->admin = User::factory()->create([
            'company_profile_id' => $this->company->id,
            'role' => User::ROLE_ADMIN,
            'email_verified_at' => now(),
            'must_change_password' => false,
        ]);

        $this->employeeUser = User::factory()->create([
            'company_profile_id' => $this->company->id,
            'role' => User::ROLE_EMPLOYEE,
            'email_verified_at' => now(),
            'must_change_password' => false,
        ]);

        $this->site = WorkSite::create([
            'company_profile_id' => $this->company->id,
            'name' => 'Lusaka HQ',
            'latitude' => -15.4167000,
            'longitude' => 28.2833000,
            'radius_m' => 200,
            'is_active' => true,
        ]);

        $this->shift = ShiftTemplate::create([
            'company_profile_id' => $this->company->id,
            'name' => 'Day Shift',
            'start_time' => '08:00',
            'end_time' => '17:00',
            'break_minutes' => 60,
            'break_start_time' => '13:00',
            'break_end_time' => '14:00',
            'break_is_paid' => false,
            'min_hours_for_break' => 5.00,
            'is_active' => true,
        ]);

        $schedule = WorkSchedule::create([
            'company_profile_id' => $this->company->id,
            'name' => 'Mon-Fri',
            'kind' => 'weekly',
            'days' => [$this->shift->id, $this->shift->id, $this->shift->id, $this->shift->id, $this->shift->id, null, null],
            'is_default' => true,
            'is_active' => true,
        ]);

        $this->employee = Employee::create([
            'company_profile_id' => $this->company->id,
            'user_id' => $this->employeeUser->id,
            'staff_no' => 'EMP-001',
            'first_name' => 'Mwamba',
            'last_name' => 'Banda',
            'job_title' => 'Accountant',
            'nrc_number' => '111111/10/1',
            'hire_date' => '2025-01-01',
            'status' => 'active',
            'work_schedule_id' => $schedule->id,
        ]);
    }

    public function test_strict_geofence_blocks_outside_clock_in_and_allows_remote_apology(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-15 08:05:00', 'Africa/Lusaka'));
        $service = app(AttendanceService::class);

        // Far from site (~5km away) -> blocked
        try {
            $service->clockIn($this->employee, ['latitude' => -15.4600, 'longitude' => 28.2833, 'accuracy' => 15]);
            $this->fail('Expected clock-in outside geofence to be blocked.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('must be at your work site', $e->getMessage());
        }

        // Approved remote apology -> allowed even outside geofence
        AttendanceApology::create([
            'company_profile_id' => $this->company->id,
            'employee_id' => $this->employee->id,
            'work_date' => '2026-06-15',
            'type' => 'remote',
            'reason' => 'Client meeting offsite',
            'status' => 'approved',
            'decided_by' => $this->admin->id,
            'decided_at' => now(),
        ]);

        $record = $service->clockIn($this->employee, ['latitude' => -15.4600, 'longitude' => 28.2833, 'accuracy' => 15]);
        $this->assertNotNull($record->scheduled_end_at);
        $this->assertSame('17:00', AttendanceService::local($record->scheduled_end_at)->format('H:i'));
    }

    public function test_arrival_prompt_triggers_once_and_skips_when_absent_apology_approved(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-15 07:55:00', 'Africa/Lusaka'));
        $automation = app(AttendanceAutomationService::class);

        $res1 = $automation->handleLocationPing($this->employee, [
            'latitude' => -15.4167,
            'longitude' => 28.2833,
            'accuracy' => 12,
        ]);
        $this->assertSame('prompt_clock_in', $res1['action']);
        $this->assertSame(1, AttendancePrompt::count());

        // Second ping does not duplicate the prompt row.
        $automation->handleLocationPing($this->employee, [
            'latitude' => -15.4167,
            'longitude' => 28.2833,
            'accuracy' => 12,
        ]);
        $this->assertSame(1, AttendancePrompt::count());

        // Approved sick apology skips prompt for another date.
        Carbon::setTestNow(Carbon::parse('2026-06-16 07:55:00', 'Africa/Lusaka'));
        AttendanceApology::create([
            'company_profile_id' => $this->company->id,
            'employee_id' => $this->employee->id,
            'work_date' => '2026-06-16',
            'type' => 'sick',
            'reason' => 'Flu',
            'status' => 'approved',
        ]);

        $res2 = $automation->handleLocationPing($this->employee, [
            'latitude' => -15.4167,
            'longitude' => 28.2833,
            'accuracy' => 12,
        ]);
        $this->assertSame('skip', $res2['action']);
        $this->assertSame('apology', $res2['reason']);
    }

    public function test_away_20_min_after_cob_auto_clocks_out_capped_at_shift_end(): void
    {
        $service = app(AttendanceService::class);
        $automation = app(AttendanceAutomationService::class);

        Carbon::setTestNow(Carbon::parse('2026-06-15 08:00:00', 'Africa/Lusaka'));
        $record = $service->clockIn($this->employee, ['latitude' => -15.4167, 'longitude' => 28.2833, 'accuracy' => 10]);

        // Still inside at 17:15 -> keeps counting
        Carbon::setTestNow(Carbon::parse('2026-06-15 17:15:00', 'Africa/Lusaka'));
        $res = $automation->handleLocationPing($this->employee, ['latitude' => -15.4167, 'longitude' => 28.2833, 'accuracy' => 10]);
        $this->assertSame('counting', $res['action']);
        $this->assertNull($record->fresh()->clock_out_at);

        // Leaves at 17:10 (within 20 min after 17:00 COB)
        $record->update(['away_since_at' => Carbon::parse('2026-06-15 17:10:00', 'Africa/Lusaka')->setTimezone(config('app.timezone'))]);

        // 20 minutes later (17:30) still outside -> auto-clocks out capped at 17:00 shift end!
        Carbon::setTestNow(Carbon::parse('2026-06-15 17:30:00', 'Africa/Lusaka'));
        $res = $automation->handleLocationPing($this->employee, ['latitude' => -15.4600, 'longitude' => 28.2833, 'accuracy' => 10]);
        $this->assertSame('auto_clocked_out', $res['action']);

        $record->refresh();
        $this->assertSame('17:00', AttendanceService::local($record->clock_out_at)->format('H:i'));
        $this->assertSame('auto_geofence_out', $record->source);
        $this->assertSame(60, $record->break_minutes_deducted);
        $this->assertSame(8.0, $record->hours_worked);
    }

    public function test_staying_late_keeps_overtime_when_leaving_later(): void
    {
        $service = app(AttendanceService::class);
        $automation = app(AttendanceAutomationService::class);

        Carbon::setTestNow(Carbon::parse('2026-06-15 08:00:00', 'Africa/Lusaka'));
        $record = $service->clockIn($this->employee, ['latitude' => -15.4167, 'longitude' => 28.2833, 'accuracy' => 10]);

        // Left at 18:30 (well past 17:20 grace window)
        Carbon::setTestNow(Carbon::parse('2026-06-15 18:30:00', 'Africa/Lusaka'));
        $automation->handleLocationPing($this->employee, ['latitude' => -15.4600, 'longitude' => 28.2833, 'accuracy' => 10]);

        // Away for 20 min (18:50) -> auto-clocks out at 18:30, preserving 1.5h OT
        Carbon::setTestNow(Carbon::parse('2026-06-15 18:50:00', 'Africa/Lusaka'));
        $res = $automation->handleLocationPing($this->employee, ['latitude' => -15.4600, 'longitude' => 28.2833, 'accuracy' => 10]);
        $this->assertSame('auto_clocked_out', $res['action']);

        $record->refresh();
        $this->assertSame('18:30', AttendanceService::local($record->clock_out_at)->format('H:i'));
        $this->assertSame(9.5, $record->hours_worked);
        $this->assertSame(1.5, $record->overtime_normal_hours);
    }

    public function test_admin_can_update_smart_settings_and_approve_apology(): void
    {
        $this->actingAs($this->admin)
            ->patch(route('attendance.settings.update'), [
                'require_geofence_clock_in' => '1',
                'shift_prompts_enabled' => '1',
                'auto_clock_out_after_away_minutes' => 25,
                'geofence_max_accuracy_m' => 120,
            ])
            ->assertRedirect();

        $this->company->refresh();
        $this->assertSame(25, $this->company->auto_clock_out_after_away_minutes);
        $this->assertSame(120, $this->company->geofence_max_accuracy_m);

        $this->actingAs($this->employeeUser)
            ->post(route('portal.attendance.apologies.store'), [
                'work_date' => '2026-06-18',
                'type' => 'remote',
                'reason' => 'Site inspection in Kitwe',
            ])
            ->assertRedirect();

        $apology = AttendanceApology::firstOrFail();
        $this->actingAs($this->admin)
            ->post(route('attendance.apologies.decide', $apology), [
                'decision' => 'approve',
                'decision_note' => 'Approved for Kitwe trip',
            ])
            ->assertRedirect();

        $this->assertSame('approved', $apology->fresh()->status);
    }
}
