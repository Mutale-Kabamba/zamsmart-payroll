<?php

namespace Tests\Feature;

use App\Models\AccountingAccount;
use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\User;
use App\Services\Payroll\AccountingJournalService;
use App\Services\Payroll\EcaLeaveComplianceService;
use App\Services\Payroll\LiabilityScheduleService;
use App\Services\Payroll\PayrollRunService;
use App\Support\Tenant;
use Carbon\Carbon;
use Database\Seeders\StatutoryRulesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GemarPayGapsTest extends TestCase
{
    use RefreshDatabase;

    private CompanyProfile $company;
    private User $admin;
    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(StatutoryRulesSeeder::class);

        $this->company = CompanyProfile::create([
            'name' => 'GemarPay Test Ltd',
            'status' => CompanyProfile::STATUS_APPROVED,
            'pay_day' => 28,
            'wcfcb_rate' => 0.015,
            'sdl_applicable' => true,
            'napsa_employer_no' => 'NAP-9988',
            'nhima_employer_no' => 'NHI-7766',
        ]);

        $this->admin = User::create([
            'name' => 'Finance Admin',
            'email' => 'finance@test.zm',
            'password' => bcrypt('password'),
            'role' => User::ROLE_ADMIN,
            'company_profile_id' => $this->company->id,
        ]);
        $this->admin->forceFill(['email_verified_at' => now()])->save();

        Tenant::set($this->company);

        $this->employee = Employee::create([
            'company_profile_id' => $this->company->id,
            'staff_no' => 'EMP-010',
            'first_name' => 'Chanda Grace',
            'last_name' => 'Mulenga',
            'date_of_birth' => '1992-05-14',
            'nrc_number' => '123456/10/1',
            'tpin' => '1002233445',
            'napsa_ssn' => '99887766',
            'nhima_number' => 'NHI-1234',
            'job_title' => 'Accountant',
            'department' => 'Finance',
            'branch' => 'Lusaka HQ',
            'cost_centre' => 'CC-FIN',
            'job_category' => 'skilled',
            'payment_method' => 'bank',
            'bank_name' => 'Zanaco',
            'bank_account_no' => '0123456789',
            'hire_date' => '2023-01-10',
            'annual_leave_balance' => 10.0,
            'status' => 'active',
        ]);

        EmployeeContract::create([
            'employee_id' => $this->employee->id,
            'contract_type' => 'fixed_term',
            'basic_salary' => 11000,
            'gratuity_rate' => 0.25,
            'start_date' => '2023-01-10',
            'is_active' => true,
        ]);
    }

    public function test_accounting_journals_are_strictly_balanced_and_match_net_pay(): void
    {
        $run = app(PayrollRunService::class)->createDraftRun('2026-12', '2026-12-28');
        $service = app(AccountingJournalService::class);

        $journal = $service->payrollJournal($run);
        $this->assertTrue($journal['balanced']);
        $this->assertEquals($journal['total_debits'], $journal['total_credits']);

        $netTotal = round((float) $run->items()->sum('net_pay'), 2);
        $this->assertEquals($netTotal, $journal['net_pay_check']);

        $netLine = collect($journal['lines'])->firstWhere('account', '2100');
        $this->assertNotNull($netLine);
        $this->assertEquals($netTotal, $netLine['credit']);

        $bank = $service->bankPaymentJournal($run);
        $this->assertTrue($bank['balanced']);
        $this->assertEquals($netTotal, $bank['total_debits']);

        // Customize COA mapping via HTTP
        $this->actingAs($this->admin)
            ->post(route('accounting.accounts.update'), [
                'accounts' => ['bank' => ['code' => '1010', 'name' => 'Zanaco Operating Bank']],
            ])
            ->assertRedirect();
        $this->assertEquals('1010', AccountingAccount::mapFor($this->company->id)['bank']['code']);
    }

    public function test_liability_schedules_and_eca_rules(): void
    {
        $run = app(PayrollRunService::class)->createDraftRun('2026-12', '2026-12-28');
        $schedule = app(LiabilityScheduleService::class)->forRun($run);

        $this->assertTrue($schedule['provisional']);
        $this->assertGreaterThan(0, $schedule['totals']['gratuity_closing']);
        $this->assertGreaterThan(0, $schedule['totals']['leave_closing_zmw']);

        $eca = app(EcaLeaveComplianceService::class);

        // Short-term sick leave: 26 full, 26 half, rest unpaid
        $sick = $eca->sickLeaveBreakdown(20, 40, isLongTerm: false);
        $this->assertEquals(6.0, $sick['full_pay_days']);
        $this->assertEquals(26.0, $sick['half_pay_days']);
        $this->assertEquals(8.0, $sick['unpaid_days']);

        // Maternity: > 24 months continuous service = paid, 14 wks
        $mat = $eca->maternityEligibility($this->employee, 'standard', Carbon::parse('2026-12-01'));
        $this->assertTrue($mat['is_paid']);
        $this->assertEquals(14, $mat['weeks_allowed']);
        $this->assertEquals(1, $eca->mothersDayDaysPerMonth());

        // Probation: 3m default, 6m extended
        $this->assertEquals('2026-04-01', $eca->probationEndDate(Carbon::parse('2026-01-01'))->toDateString());
        $this->assertEquals('2026-07-01', $eca->probationEndDate(Carbon::parse('2026-01-01'), true)->toDateString());

        // Notice: resignation capped at available pay + shortfall reported
        $resign = $eca->calculateNotice('employee', 15000, 30, 10, availableFinalPay: 5000);
        $this->assertEquals(20, $resign['missing_days']);
        $this->assertEquals(5000.0, $resign['notice_recovery_deduction']);
        $this->assertEquals(5000.0, $resign['employee_shortfall_owed']);
    }

    public function test_portal_csvs_approval_pack_zip_and_ui_pages(): void
    {
        $run = app(PayrollRunService::class)->createDraftRun('2026-12', '2026-12-28');

        // UI pages render cleanly
        $this->actingAs($this->admin)->get(route('accounting.index'))->assertOk()->assertSee('Accounting Journals');
        $this->actingAs($this->admin)->get(route('accounting.liabilities', $run))->assertOk()->assertSee('Liability Schedules');
        $this->actingAs($this->admin)->get(route('reports.builder'))->assertOk()->assertSee('Custom Report Builder');

        // Portal CSVs
        $napsa = $this->actingAs($this->admin)->get(route('accounting.portal-return', [$run, 'napsa-portal']));
        $napsa->assertOk();
        $napsaBody = $napsa->streamedContent();
        $this->assertStringContainsString('NAP-9988', $napsaBody);
        $this->assertStringContainsString('14/05/1992', $napsaBody);
        $this->assertStringContainsString('Mulenga,Chanda,Grace', $napsaBody);
        $this->assertStringNotContainsString('Employer Number', $napsaBody);

        $zra = $this->actingAs($this->admin)->get(route('accounting.portal-return', [$run, 'zra-paye-portal']));
        $zra->assertOk();
        $zraBody = $zra->streamedContent();
        $this->assertStringContainsString('tpin,employmentNature,grossEmoluments', $zraBody);
        $this->assertStringContainsString('TEMPORAL', $zraBody);

        // Journal CSV, Remittance CSV, Approval Pack PDF, Custom Report CSV
        $this->actingAs($this->admin)->get(route('accounting.journal.export', [$run, 'payroll']))->assertOk();
        $this->actingAs($this->admin)->get(route('accounting.journal.export', [$run, 'bank']))->assertOk();
        $this->actingAs($this->admin)->get(route('accounting.remittance', $run))->assertOk();
        $this->actingAs($this->admin)->get(route('accounting.approval-pack', $run))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($this->admin)->post(route('reports.builder.export'), [
            'payroll_run_id' => $run->id,
            'fields' => ['staff_no', 'full_name', 'net_pay'],
            'include_header' => '1',
        ])->assertOk();
    }

    public function test_quick_wins_and_larger_features_end_to_end(): void
    {
        $run = app(PayrollRunService::class)->createDraftRun('2026-12', '2026-12-28');

        // 1. Auto-probation command clears overdue probation and writes ActivityLog
        $this->employee->update(['probation_end_date' => now()->subDay()->toDateString()]);
        $this->artisan('zamsmart:process-probations')->assertExitCode(0);
        $this->assertNull($this->employee->fresh()->probation_end_date);
        $this->assertDatabaseHas('activity_logs', ['company_profile_id' => $this->company->id, 'area' => 'people']);

        // 2. LeaveService::ecaAssessment() wires ECA s.38 / s.41-45 / s.47
        $leaveService = app(\App\Services\LeaveService::class);
        $this->assertEquals(5.0, $leaveService->ecaAssessment($this->employee, 'sick', 5)['full_pay_days']);
        $this->assertTrue($leaveService->ecaAssessment($this->employee, 'maternity', 14)['is_paid']);
        $this->assertEquals(1, $leaveService->ecaAssessment($this->employee, 'mothers_day', 1)['days_per_month']);

        // 3. Missing details & Cost Pivot views render cleanly
        $this->actingAs($this->admin)->get(route('accounting.missing-details'))->assertOk()->assertSee('Missing Employee Details');
        $this->actingAs($this->admin)->get(route('reports.pivot', $run))->assertOk()->assertSee('Cost Pivot Summary');

        // 4. Saved custom reports CRUD
        $this->actingAs($this->admin)->post(route('reports.builder.save'), [
            'name' => 'Zanaco Payout Layout',
            'fields' => ['staff_no', 'full_name', 'bank_account_no', 'net_pay'],
            'include_header' => '1',
        ])->assertRedirect();
        $this->assertDatabaseHas('saved_reports', ['name' => 'Zanaco Payout Layout']);

        // 5. Formal payroll run reversal preserves record & metadata
        $run->forceFill(['status' => 'approved', 'approved_at' => now()])->save();
        $this->actingAs($this->admin)->post(route('accounting.reverse', $run), [
            'reason' => 'Correction needed for December overtime',
        ])->assertRedirect();
        $this->assertEquals('reversed', $run->fresh()->status);

        // 6. Piece-work bulk CSV upload
        $csv = "staff_no,work_date,unit_label,quantity,rate_per_unit,hours_worked,notes\nEMP-010,2026-12-20,crate,15,40,6,Site A\n";
        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('piece.csv', $csv);
        $this->actingAs($this->admin)->post(route('piece-work.import'), ['csv_file' => $file])->assertRedirect();
        $this->assertDatabaseHas('piece_work_logs', ['employee_id' => $this->employee->id, 'quantity' => 15, 'total_amount' => 600]);
    }
}
