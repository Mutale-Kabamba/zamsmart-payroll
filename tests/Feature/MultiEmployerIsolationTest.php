<?php

namespace Tests\Feature;

use App\Models\AnomalyFlag;
use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\EmployeeDocument;
use App\Models\LeaveRequest;
use App\Models\PayComponent;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\User;
use App\Support\Tenant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Employers must never see each other's data, and the ZamSmart Super Admin must
 * never see any employer's operational data.
 */
class MultiEmployerIsolationTest extends TestCase
{
    use RefreshDatabase;

    private User $adminA;

    private User $adminB;

    private User $superAdmin;

    private CompanyProfile $companyB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->adminA = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        $this->superAdmin = User::where('email', 'superadmin@zamsmart.co.zm')->firstOrFail();

        // Employer B: approved, with an employee using the SAME staff number as employer A's.
        $this->companyB = CompanyProfile::create([
            'name' => 'Second Employer Ltd', 'tpin' => '2000000001', 'status' => CompanyProfile::STATUS_APPROVED,
            'pay_day' => 28, 'wcfcb_rate' => 0.015, 'email' => 'hr@second.example',
        ]);
        $this->companyB->seedDefaults();
        $this->adminB = User::create([
            'name' => 'B Admin', 'email' => 'admin@second.example', 'password' => 'password',
            'role' => User::ROLE_ADMIN, 'company_profile_id' => $this->companyB->id,
        ]);
        $this->adminB->markEmailAsVerified();

        Tenant::run($this->companyB, function () {
            $employee = Employee::create([
                'staff_no' => 'EMP-001', 'first_name' => 'Bwalya', 'last_name' => 'Second',
                'job_title' => 'Clerk', 'hire_date' => '2025-01-01', 'status' => 'active',
                'job_category' => 'general', 'bank_account_no' => '001122334455', // same account as employer A's EMP-001
            ]);
            EmployeeContract::create([
                'employee_id' => $employee->id, 'basic_salary' => 6000, 'start_date' => '2025-01-01',
                'is_active' => true, 'contract_type' => 'permanent',
            ]);
            LeaveRequest::create([
                'employee_id' => $employee->id, 'leave_type' => 'sick', 'start_date' => '2026-12-01',
                'end_date' => '2026-12-02', 'days' => 2, 'status' => 'pending',
            ]);
            EmployeeDocument::create(['employee_id' => $employee->id, 'title' => 'NRC copy', 'status' => 'requested']);
            \App\Models\EmployeeLoan::create([
                'employee_id' => $employee->id, 'type' => 'salary_advance', 'principal' => 500, 'instalment' => 250,
                'balance' => 500, 'start_period' => '2026-12', 'status' => 'pending', 'consent_signed' => true,
            ]);
            \App\Models\BankDetailChange::create([
                'employee_id' => $employee->id, 'previous' => ['bank_account_no' => '001122334455'],
                'proposed' => ['bank_account_no' => '999'], 'source' => 'portal', 'status' => 'pending',
            ]);
        });

        // Both employers run payroll for the SAME period (allowed: periods are unique per employer).
        $this->actingAs($this->adminA)->post(route('payroll.store'), ['period' => '2026-12'])->assertRedirect();
        $this->actingAs($this->adminB)->post(route('payroll.store'), ['period' => '2026-12'])->assertRedirect();
    }

    private function recordsOfB(): array
    {
        return Tenant::run($this->companyB, fn () => [
            'employee' => Employee::firstOrFail(),
            'run' => PayrollRun::firstOrFail(),
            'item' => PayrollItem::firstOrFail(),
            'leave' => LeaveRequest::firstOrFail(),
            'document' => EmployeeDocument::firstOrFail(),
            'loan' => \App\Models\EmployeeLoan::firstOrFail(),
            'bankChange' => \App\Models\BankDetailChange::firstOrFail(),
        ]);
    }

    public function test_each_employer_only_sees_its_own_records(): void
    {
        $this->actingAs($this->adminA);
        $this->assertSame(4, Employee::count());
        $this->assertSame(1, PayrollRun::count());
        $this->assertFalse(Employee::where('first_name', 'Bwalya')->exists());

        $this->actingAs($this->adminB);
        $this->assertSame(1, Employee::count());
        $this->assertSame(1, PayrollRun::count());
        $this->assertSame(1, PayrollItem::count());
        $this->assertSame(PayComponent::withoutGlobalScopes()->where('company_profile_id', $this->companyB->id)->count(), PayComponent::count());
    }

    public function test_employer_cannot_open_another_employers_records_by_id(): void
    {
        $b = $this->recordsOfB();
        $this->actingAs($this->adminA);

        $this->get(route('employees.edit', $b['employee']))->assertNotFound();
        $this->get(route('employees.documents.index', $b['employee']))->assertNotFound();
        $this->get(route('payroll.show', $b['run']))->assertNotFound();
        $this->get(route('payroll.export', [$b['run'], 'paye']))->assertNotFound();
        $this->post(route('payroll.items.preview', $b['item']), [])->assertNotFound();
        $this->get(route('payslips.download', $b['item']))->assertNotFound();
        $this->post(route('leave.decide', $b['leave']), ['status' => 'approved'])->assertNotFound();
        $this->get(route('documents.download', $b['document']))->assertNotFound();
        $this->post(route('loans.approve', $b['loan']))->assertNotFound();
        $this->post(route('loans.payoff', $b['loan']), ['amount' => 1])->assertNotFound();
        $this->post(route('bank-changes.approve', $b['bankChange']))->assertNotFound();
        $this->get(route('loans.index'))->assertOk()->assertDontSee('Bwalya');
        $this->get(route('bank-changes.index'))->assertOk()->assertDontSee('Bwalya');

        $this->assertSame('pending', $b['leave']->fresh()->status);
        $this->assertSame('pending', $b['loan']->fresh()->status);
        $this->assertSame('pending', $b['bankChange']->fresh()->status);
    }

    public function test_bulk_actions_reject_another_employers_ids(): void
    {
        $b = $this->recordsOfB();

        $this->actingAs($this->adminA)
            ->post(route('documents.bulk-prompt'), ['employee_ids' => [$b['employee']->id], 'title' => 'Payslip consent'])
            ->assertSessionHasErrors('employee_ids.0');
    }

    public function test_anomaly_checks_do_not_compare_across_employers(): void
    {
        // A and B both have an employee paid into account 001122334455; that is not a duplicate within either employer.
        $this->actingAs($this->adminB);
        $this->assertFalse(AnomalyFlag::where('code', 'DUPLICATE_BANK_ACCOUNT')->exists());
        $this->actingAs($this->adminA);
        $this->assertFalse(AnomalyFlag::where('code', 'DUPLICATE_BANK_ACCOUNT')->exists());
    }

    public function test_employer_cannot_attach_another_employers_login_to_an_employee(): void
    {
        $this->actingAs($this->adminA)->post(route('employees.store'), [
            'staff_no' => 'EMP-900', 'first_name' => 'Fake', 'last_name' => 'Person', 'job_title' => 'Clerk',
            'hire_date' => '2026-01-01', 'email' => 'admin@second.example', 'create_portal_account' => '1',
            'basic_salary' => 5000, 'contract_type' => 'permanent', 'job_category' => 'general',
            'payment_method' => 'bank', 'status' => 'active',
        ])->assertSessionHasErrors('email');

        $this->assertSame($this->companyB->id, User::where('email', 'admin@second.example')->value('company_profile_id'));
    }

    public function test_super_admin_cannot_see_or_reach_any_employer_data(): void
    {
        $b = $this->recordsOfB();
        $this->actingAs($this->superAdmin);

        // Tenant models return nothing for the super admin, even when queried directly.
        $this->assertSame(0, Employee::count());
        $this->assertSame(0, PayrollRun::count());
        $this->assertSame(0, PayrollItem::count());
        $this->assertSame(0, LeaveRequest::count());

        foreach (['dashboard', 'employees.index', 'payroll.index', 'leave.index', 'documents.index', 'settings.index', 'portal.index'] as $route) {
            $this->get(route($route))->assertRedirect(route('platform.dashboard'));
        }

        $this->get(route('payroll.show', $b['run']))->assertNotFound();
        $this->get(route('payslips.download', $b['item']))->assertNotFound();

        // The console shows registration details only.
        $this->get(route('platform.employers.show', $this->companyB))
            ->assertOk()
            ->assertSee('Second Employer Ltd')
            ->assertDontSee('Bwalya')
            ->assertDontSee('EMP-001');
    }

    public function test_signed_whatsapp_payslip_link_still_works_without_a_session(): void
    {
        $b = $this->recordsOfB();
        $url = URL::temporarySignedRoute('payslips.signed-download', now()->addDay(), ['payrollItem' => $b['item']->id]);

        $this->get($url)->assertOk();
        $this->assertStringStartsWith("companies/{$this->companyB->id}/payslips/", $b['item']->fresh()->pdf_path);
    }
}
