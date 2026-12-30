<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\Contractor;
use App\Models\ContractorPayment;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\EmployeeDocument;
use App\Models\PieceWorkLog;
use App\Models\User;
use App\Services\Payroll\PayrollRunService;
use App\Services\PieceWorkService;
use App\Support\Tenant;
use Database\Seeders\StatutoryRulesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use RuntimeException;
use Tests\TestCase;

class WorkerTypesComplianceTest extends TestCase
{
    use RefreshDatabase;

    private CompanyProfile $company;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(StatutoryRulesSeeder::class);

        $this->company = CompanyProfile::create([
            'name' => 'ZamSmart Test Co',
            'status' => CompanyProfile::STATUS_APPROVED,
            'pay_day' => 28,
            'wcfcb_rate' => 0.015,
            'sdl_applicable' => true,
            'require_dual_approval' => false,
        ]);

        $this->admin = User::create([
            'name' => 'HR Admin',
            'email' => 'hr@test.zm',
            'password' => bcrypt('password'),
            'role' => User::ROLE_ADMIN,
            'company_profile_id' => $this->company->id,
        ]);
        $this->admin->forceFill(['email_verified_at' => now()])->save();

        Tenant::set($this->company);
    }

    public function test_academic_intern_exemption_requires_attachment_letter(): void
    {
        $payload = [
            'staff_no' => 'INT-001',
            'first_name' => 'Mwape',
            'last_name' => 'Chanda',
            'job_title' => 'IT Intern',
            'job_category' => 'general',
            'payment_method' => 'cash',
            'hire_date' => '2026-12-01',
            'status' => 'active',
            'contract_type' => 'internship',
            'internship_subtype' => 'academic_attachment',
            'institution_name' => 'University of Zambia',
            'basic_salary' => 1500,
            'leave_accrual_rate' => 0,
            'napsa_exempt' => '1',
        ];

        $this->actingAs($this->admin)
            ->post(route('employees.store'), $payload)
            ->assertSessionHasErrors('attachment_letter_document_id');

        $emp = Employee::create([
            'company_profile_id' => $this->company->id,
            'staff_no' => 'INT-002',
            'first_name' => 'Bwalya',
            'last_name' => 'Kunda',
            'job_title' => 'Intern',
            'job_category' => 'general',
            'payment_method' => 'cash',
            'hire_date' => '2026-12-01',
            'status' => 'active',
        ]);
        $letter = EmployeeDocument::create([
            'company_profile_id' => $this->company->id,
            'employee_id' => $emp->id,
            'title' => 'UNZA Attachment Letter',
            'status' => 'approved',
        ]);

        $this->actingAs($this->admin)
            ->post(route('employees.store'), array_merge($payload, ['attachment_letter_document_id' => $letter->id]))
            ->assertRedirect(route('employees.index'));

        $this->assertDatabaseHas('employee_contracts', [
            'contract_type' => 'internship',
            'internship_subtype' => 'academic_attachment',
            'institution_name' => 'University of Zambia',
            'attachment_letter_document_id' => $letter->id,
        ]);
    }

    public function test_piece_work_logs_feed_payroll_and_respect_dual_approval(): void
    {
        $worker = Employee::create([
            'company_profile_id' => $this->company->id,
            'staff_no' => 'PW-001',
            'first_name' => 'Jere',
            'last_name' => 'Phiri',
            'job_title' => 'Harvester',
            'job_category' => 'general',
            'pay_basis' => 'piece_rate',
            'payment_method' => 'cash',
            'hire_date' => '2026-01-01',
            'status' => 'active',
        ]);
        EmployeeContract::create([
            'employee_id' => $worker->id,
            'contract_type' => 'casual',
            'pay_basis' => 'piece_rate',
            'piece_unit_label' => 'crate',
            'piece_default_rate' => 50,
            'basic_salary' => 0,
            'start_date' => '2026-01-01',
            'is_active' => true,
        ]);

        $service = app(PieceWorkService::class);
        $log = $service->record([
            'employee_id' => $worker->id,
            'work_date' => '2026-12-10',
            'quantity' => 120,
            'hours_worked' => 160,
        ], $this->admin, autoApproveIfSimple: true);

        $this->assertEquals('approved', $log->status);
        $this->assertEquals(6000.0, $log->total_amount);

        // Payroll pulls the approved K6,000 piece-work earnings instead of K0 basic
        $run = app(PayrollRunService::class)->createDraftRun('2026-12', '2026-12-28');
        $item = $run->items()->where('employee_id', $worker->id)->firstOrFail();
        $this->assertEquals(6000.0, (float) $item->gross_pay);
        $this->assertEquals(300.0, (float) $item->napsa_employee);
        $this->assertEquals(60.0, (float) $item->nhima_employee);

        // Dual approval blocks self-approval when another admin exists
        $this->company->update(['require_dual_approval' => true]);
        User::create([
            'name' => 'Second Admin',
            'email' => 'admin2@test.zm',
            'password' => bcrypt('password'),
            'role' => User::ROLE_ADMIN,
            'company_profile_id' => $this->company->id,
        ]);
        $pending = $service->record([
            'employee_id' => $worker->id,
            'work_date' => '2026-12-15',
            'quantity' => 10,
        ], $this->admin);
        $this->assertEquals('pending', $pending->status);
        $this->expectException(RuntimeException::class);
        $service->approve($pending, $this->admin);
    }

    public function test_consultant_wht_certificate_pdf_and_signed_link(): void
    {
        $contractor = Contractor::create([
            'company_profile_id' => $this->company->id,
            'name' => 'Lusaka Legal Advisory',
            'engagement_type' => 'individual_consultant',
            'tpin' => '1009988776',
            'is_resident' => true,
            'has_own_tpin' => true,
            'invoice_based' => true,
            'payment_method' => 'bank',
            'is_active' => true,
        ]);
        $this->assertFalse($contractor->hasMisclassificationRisk());

        $payment = ContractorPayment::create([
            'company_profile_id' => $this->company->id,
            'contractor_id' => $contractor->id,
            'period' => '2026-12',
            'payment_date' => '2026-12-20',
            'invoice_no' => 'INV-2026-01',
            'description' => 'Tax advisory retainer',
            'gross' => 10000,
            'wht_rate' => 0.15,
            'wht_amount' => 1500,
            'net' => 8500,
            'status' => 'approved',
            'created_by' => $this->admin->id,
            'approved_by' => $this->admin->id,
            'approved_at' => now(),
        ]);

        // Unsigned public download must be rejected
        $this->get(route('wht-certificate.signed', $payment))->assertForbidden();

        // Signed public download (for WhatsApp) streams PDF
        $signedUrl = URL::temporarySignedRoute('wht-certificate.signed', now()->addDays(14), ['payment' => $payment->id]);
        $this->get($signedUrl)
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_worker_type_ui_pages_render_cleanly(): void
    {
        $this->actingAs($this->admin)->get(route('piece-work.index'))->assertOk()->assertSee('Piece work');
        $this->actingAs($this->admin)->get(route('employees.create'))->assertOk()->assertSee('Internship / Attachment');
        $this->actingAs($this->admin)->get(route('contractors.index'))->assertOk()->assertSee('Independent Consultant Check');
    }
}
