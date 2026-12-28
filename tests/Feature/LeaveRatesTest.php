<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeaveRatesTest extends TestCase
{
    use RefreshDatabase;

    private CompanyProfile $company;

    private User $admin;

    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = CompanyProfile::create([
            'name' => 'ZamSmart Leave Rates Ltd',
            'status' => CompanyProfile::STATUS_APPROVED,
            'pay_day' => 28,
            'wcfcb_rate' => 0.015,
            'sdl_applicable' => true,
        ]);
        Tenant::set($this->company);

        $this->admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@leaverates.zm',
            'password' => bcrypt('password'),
            'role' => User::ROLE_ADMIN,
            'company_profile_id' => $this->company->id,
        ]);
        $this->admin->forceFill(['email_verified_at' => now()])->save();

        $this->employee = Employee::create([
            'company_profile_id' => $this->company->id,
            'staff_no' => 'EMP-55',
            'first_name' => 'Lombe',
            'last_name' => 'Banda',
            'job_title' => 'Operations Manager',
            'hire_date' => '2024-01-01',
            'status' => 'active',
            'annual_leave_balance' => 10.0,
        ]);

        EmployeeContract::create([
            'employee_id' => $this->employee->id,
            'contract_type' => 'permanent',
            'basic_salary' => 26000.00,
            'start_date' => '2024-01-01',
            'is_active' => true,
        ]);
    }

    public function test_org_leave_rates_validate_statutory_minimum_and_save(): void
    {
        // Reject below statutory minimum (2.0 days/month)
        $this->actingAs($this->admin)
            ->put(route('settings.leave-types.rates'), [
                'leave_accrual_rate' => 1.5,
                'leave_daily_divisor' => 26,
            ])
            ->assertSessionHasErrors('leave_accrual_rate');

        // Accept valid org defaults
        $this->actingAs($this->admin)
            ->put(route('settings.leave-types.rates'), [
                'leave_accrual_rate' => 2.5,
                'leave_daily_divisor' => 26,
            ])
            ->assertRedirect();

        $this->company->refresh();
        $this->assertEquals(2.5, (float) $this->company->leave_accrual_rate);
        $this->assertSame(26, (int) $this->company->leave_daily_divisor);

        // Exit settlement uses org divisor 26 -> 26,000 / 26 = 1,000/day
        $res = $this->actingAs($this->admin)
            ->postJson(route('employees.exit-settlement.calculate'), [
                'employee_id' => $this->employee->id,
                'exit_date' => '2026-01-01',
                'reason' => 'resignation',
            ])
            ->assertOk()
            ->json();

        $this->assertSame(26, $res['daily_divisor']);
        $this->assertEquals(1000.00, $res['daily_rate']);
    }

    public function test_contract_override_takes_precedence_over_org_default(): void
    {
        $this->company->update([
            'leave_accrual_rate' => 2.5,
            'leave_daily_divisor' => 26,
        ]);

        $this->employee->activeContract->update([
            'leave_accrual_rate' => 3.0,
            'leave_daily_divisor' => 20,
        ]);
        $this->employee->load('activeContract');

        $this->assertEquals(3.0, $this->employee->effectiveLeaveAccrualRate($this->company));
        $this->assertSame(20, $this->employee->effectiveLeaveDailyDivisor($this->company));

        // Exit settlement uses contract override divisor 20 -> 26,000 / 20 = 1,300/day
        $res = $this->actingAs($this->admin)
            ->postJson(route('employees.exit-settlement.calculate'), [
                'employee_id' => $this->employee->id,
                'exit_date' => '2026-01-01',
                'reason' => 'resignation',
            ])
            ->assertOk()
            ->json();

        $this->assertSame(20, $res['daily_divisor']);
        $this->assertEquals(1300.00, $res['daily_rate']);
    }
}
