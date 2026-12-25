<?php

namespace Tests\Feature;

use App\Mail\DocumentRequestedMail;
use App\Mail\PayslipMail;
use App\Models\DocumentRequirement;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\PayComponent;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PayrollWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_can_run_full_payroll_lifecycle_export_and_dispatch(): void
    {
        Mail::fake();
        Storage::fake('local');

        $admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();

        // 1. Admin dashboard & views render cleanly
        $this->actingAs($admin)->get('/dashboard')->assertOk();
        $this->actingAs($admin)->get('/employees')->assertOk();
        $this->actingAs($admin)->get('/leave')->assertOk();
        $this->actingAs($admin)->get('/settings')->assertOk();

        // 2. Generate draft payroll for 2026-12
        $response = $this->actingAs($admin)->post('/payroll', [
            'period' => '2026-12',
        ]);
        $run = PayrollRun::where('period', '2026-12')->firstOrFail();
        $response->assertRedirect(route('payroll.show', $run));

        $this->assertEquals(4, $run->items()->count());
        $this->assertGreaterThan(0, $run->total_net);

        // 3. Adjust an item (add overtime & bonus) and recalculate
        $item = $run->items()->firstOrFail();
        $initialGross = $item->gross_pay;
        $this->actingAs($admin)->patch(route('payroll.items.update', $item), [
            'unpaid_leave_days' => 0,
            'overtime_normal_hours' => 8,
            'overtime_holiday_hours' => 0,
            'bonus' => 1000,
        ])->assertRedirect();

        $item->refresh();
        $this->assertGreaterThan($initialGross, $item->gross_pay);

        // 4. Approve payroll run -> generates PDFs & freezes snapshots
        $this->actingAs($admin)->post(route('payroll.approve', $run))->assertRedirect();
        $run->refresh();
        $this->assertEquals('approved', $run->status);
        $this->assertNotNull($item->fresh()->snapshot);
        $this->assertNotNull($item->fresh()->pdf_path);

        // 5. Export all 4 statutory & bank CSV schedules
        foreach (['zra-paye', 'napsa', 'nhima', 'bank-batch'] as $type) {
            $exportResp = $this->actingAs($admin)->get(route('payroll.export', [$run, $type]));
            $exportResp->assertOk();
            $this->assertStringContainsString('text/csv', (string) $exportResp->headers->get('content-type'));
        }

        // 6. Email dispatch & WhatsApp share link
        $this->actingAs($admin)->post(route('payroll.items.email', $item))->assertRedirect();
        Mail::assertSent(PayslipMail::class);

        $waResp = $this->actingAs($admin)->get(route('payroll.items.whatsapp', $item));
        $waResp->assertRedirect();
        $this->assertStringStartsWith('https://wa.me/260', (string) $waResp->headers->get('Location'));
    }

    public function test_employee_portal_access_and_admin_route_protection(): void
    {
        $admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        $employeeUser = User::where('email', 'mwansa@zamsmart.co.zm')->firstOrFail();

        // Approve a payroll run first so employee has a payslip in vault
        $this->actingAs($admin)->post('/payroll', ['period' => '2026-12']);
        $run = PayrollRun::where('period', '2026-12')->firstOrFail();
        $this->actingAs($admin)->post(route('payroll.approve', $run));

        // Employee can access ESS portal, submit leave, and download P9
        $this->actingAs($employeeUser)->get('/portal')->assertOk()->assertSee('2026-12');
        $this->actingAs($employeeUser)->get('/portal/p9/2026')->assertOk();

        $this->actingAs($employeeUser)->post('/portal/leave', [
            'leave_type' => 'annual',
            'start_date' => '2027-01-04',
            'end_date' => '2027-01-06',
            'days' => 3,
            'reason' => 'Personal rest',
        ])->assertRedirect();

        // Employee is forbidden from admin routes
        $this->actingAs($employeeUser)->get('/employees')->assertForbidden();
        $this->actingAs($employeeUser)->get('/payroll')->assertForbidden();

        // Employee can download their own payslip, but NOT another employee's payslip
        $ownItem = PayrollItem::where('employee_id', $employeeUser->employee->id)->firstOrFail();
        $otherItem = PayrollItem::where('employee_id', '!=', $employeeUser->employee->id)->firstOrFail();

        $this->actingAs($employeeUser)->get(route('payslips.download', $ownItem))->assertOk();
        $this->actingAs($employeeUser)->get(route('payslips.download', $otherItem))->assertForbidden();
    }

    public function test_dynamic_item_lines_preview_save_and_contract_sync(): void
    {
        $admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();

        // 1. Create a draft run and confirm payroll_item_lines are seeded from contracts
        $this->actingAs($admin)->post('/payroll', ['period' => '2026-12'])->assertRedirect();
        $run = PayrollRun::where('period', '2026-12')->firstOrFail();
        $item = $run->items()->with('employee.activeContract', 'lines')->firstOrFail();
        $this->assertGreaterThan(0, $item->lines->count());

        $actingComp = PayComponent::where('code', 'ACTING')->firstOrFail();
        $perDiemComp = PayComponent::where('code', 'PER_DIEM')->firstOrFail();
        $unionComp = PayComponent::where('code', 'UNION_DUES')->firstOrFail();

        // 2. Preview endpoint computes % of basic, rate x qty (non-taxable), and warns on missing consent
        $payload = [
            'working_days_in_month' => 22,
            'unpaid_leave_days' => 0,
            'overtime_normal_hours' => 4,
            'overtime_holiday_hours' => 0,
            'lines' => [
                [
                    'pay_component_id' => $actingComp->id,
                    'category' => 'earning',
                    'code' => 'ACTING',
                    'name' => 'Acting Allowance',
                    'calculation_type' => 'percentage_basic',
                    'rate' => 15,
                    'quantity' => 1,
                    'is_taxable' => true,
                    'is_pro_rata' => false,
                    'source' => 'one_off',
                    'save_to_contract' => true,
                ],
                [
                    'pay_component_id' => $perDiemComp->id,
                    'category' => 'earning',
                    'code' => 'PER_DIEM',
                    'name' => 'Field / Subsistence Allowance',
                    'calculation_type' => 'rate_x_qty',
                    'rate' => 350,
                    'quantity' => 3,
                    'is_taxable' => false,
                    'is_pro_rata' => false,
                    'source' => 'one_off',
                    'save_to_contract' => false,
                ],
                [
                    'pay_component_id' => $unionComp->id,
                    'category' => 'deduction',
                    'code' => 'UNION_DUES',
                    'name' => 'Trade Union Dues',
                    'calculation_type' => 'percentage_basic',
                    'rate' => 2,
                    'quantity' => 1,
                    'consent_signed' => false,
                    'source' => 'one_off',
                    'save_to_contract' => true,
                ],
            ],
        ];

        $preview = $this->actingAs($admin)
            ->postJson(route('payroll.items.preview', $item), $payload)
            ->assertOk()
            ->json();

        // 15% of 32,000 = 4,800; 3 x 350 = 1,050 non-taxable; 2% of 32,000 = 640 deduction
        $this->assertEquals(4800.0, $preview['other_taxable_allowances']);
        $this->assertEquals(1050.0, $preview['non_taxable_allowances']);
        $this->assertEquals(640.0, $preview['voluntary_deductions_total']);
        $this->assertNotEmpty($preview['warnings']);

        // 3. Persist via JSON PATCH & verify payroll_item_lines + contract sync
        $this->actingAs($admin)
            ->patchJson(route('payroll.items.update', $item), $payload)
            ->assertOk();

        $item->refresh()->load('lines');
        $this->assertCount(3, $item->lines);
        $this->assertEquals(4800.0, $item->lines->firstWhere('code', 'ACTING')->amount);
        $this->assertEquals(1050.0, $item->lines->firstWhere('code', 'PER_DIEM')->amount);
        $this->assertEquals(640.0, $item->lines->firstWhere('code', 'UNION_DUES')->amount);

        // Contract should now have ACTING in recurring_earnings and UNION_DUES in recurring_deductions (but NOT PER_DIEM)
        $contract = $item->employee->activeContract->fresh();
        $this->assertTrue(collect($contract->recurring_earnings)->contains('code', 'ACTING'));
        $this->assertFalse(collect($contract->recurring_earnings)->contains('code', 'PER_DIEM'));
        $this->assertTrue(collect($contract->recurring_deductions)->contains('code', 'UNION_DUES'));

        // 4. Settings catalog create & toggle
        $this->actingAs($admin)->post(route('settings.components.store'), [
            'name' => 'Shift Allowance',
            'category' => 'earning',
            'calculation_type' => 'fixed',
            'default_value' => 750,
            'is_taxable' => 1,
        ])->assertRedirect();

        $shiftComp = PayComponent::where('name', 'Shift Allowance')->firstOrFail();
        $this->assertTrue($shiftComp->is_active);

        $this->actingAs($admin)->patch(route('settings.components.toggle', $shiftComp))->assertRedirect();
        $this->assertFalse($shiftComp->fresh()->is_active);
    }

    public function test_employee_document_prompts_uploads_review_bulk_prompt_and_security(): void
    {
        Mail::fake();
        Storage::fake('local');

        $admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        $employeeUser = User::where('email', 'mwansa@zamsmart.co.zm')->firstOrFail();
        $mwansa = $employeeUser->employee;

        // 1. Creating a new employee auto-assigns all required document prompts and sends email
        $this->actingAs($admin)->post(route('employees.store'), [
            'staff_no' => 'EMP-099',
            'first_name' => 'Bwalya',
            'last_name' => 'Tembo',
            'email' => 'bwalya@zamsmart.co.zm',
            'job_title' => 'Driver',
            'job_category' => 'general',
            'hire_date' => '2026-12-01',
            'status' => 'active',
            'payment_method' => 'bank',
            'contract_type' => 'permanent',
            'basic_salary' => 5000,
        ])->assertRedirect(route('employees.index'));

        $newEmp = Employee::where('staff_no', 'EMP-099')->firstOrFail();
        $requiredCount = DocumentRequirement::active()->where('is_required', true)->count();
        $this->assertEquals($requiredCount, $newEmp->documents()->count());
        // Required document prompts are shown as an in-app notification on login rather than emailing on create.
        Mail::assertNotSent(DocumentRequestedMail::class);

        // 2. HR Documents Hub & Bulk Prompt
        $this->actingAs($admin)->get(route('documents.index'))->assertOk();
        $this->actingAs($admin)->get(route('employees.documents.index', $mwansa))->assertOk();

        $this->actingAs($admin)->post(route('documents.bulk-prompt'), [
            'title' => '2026 Tax Clearance',
            'instructions' => 'Upload latest ZRA clearance PDF',
            'target' => 'all_active',
            'skip_existing' => 1,
        ])->assertRedirect();

        $mwansaDoc = EmployeeDocument::where('employee_id', $mwansa->id)
            ->where('title', '2026 Tax Clearance')
            ->firstOrFail();
        $this->assertEquals('requested', $mwansaDoc->status);

        // 3. Employee sees prompt on dedicated Documents page and uploads PDF
        $this->actingAs($employeeUser)->get(route('portal.index'))
            ->assertOk()
            ->assertSee('Upload Documents');

        $this->actingAs($employeeUser)->get(route('portal.documents'))
            ->assertOk()
            ->assertSee('2026 Tax Clearance');

        // Verify all other dedicated employee portal pages render cleanly
        $this->actingAs($employeeUser)->get(route('portal.payslips'))->assertOk();
        $this->actingAs($employeeUser)->get(route('portal.leave'))->assertOk();
        $this->actingAs($employeeUser)->get(route('portal.requests'))->assertOk();

        $fakePdf = UploadedFile::fake()->create('clearance.pdf', 120, 'application/pdf');
        $this->actingAs($employeeUser)->post(route('portal.documents.upload', $mwansaDoc), [
            'file' => $fakePdf,
        ])->assertRedirect();

        $mwansaDoc->refresh();
        $this->assertEquals('uploaded', $mwansaDoc->status);
        $this->assertNotNull($mwansaDoc->file_path);
        Storage::disk('local')->assertExists($mwansaDoc->file_path);

        // 4. Owning employee and admin can download; another employee cannot upload/download
        $this->actingAs($employeeUser)->get(route('documents.download', $mwansaDoc))->assertOk();
        $this->actingAs($admin)->get(route('documents.download', $mwansaDoc))->assertOk();

        $otherDoc = $newEmp->documents()->firstOrFail();
        $this->actingAs($employeeUser)->post(route('portal.documents.upload', $otherDoc), [
            'file' => UploadedFile::fake()->create('hijack.pdf', 50, 'application/pdf'),
        ])->assertForbidden();

        // 5. HR rejects with note, then approves after re-upload
        $this->actingAs($admin)->post(route('documents.review', $mwansaDoc), [
            'decision' => 'rejected',
            'review_note' => 'Scan is blurry, please re-upload.',
        ])->assertRedirect();
        $this->assertEquals('rejected', $mwansaDoc->fresh()->status);

        $this->actingAs($admin)->post(route('documents.review', $mwansaDoc), [
            'decision' => 'approved',
        ])->assertRedirect();
        $this->assertEquals('approved', $mwansaDoc->fresh()->status);

        // 6. Settings document requirement catalog create & toggle
        $this->actingAs($admin)->post(route('settings.document-requirements.store'), [
            'name' => 'Police Clearance Certificate',
            'description' => 'Issued within last 6 months.',
            'is_required' => 1,
            'has_expiry' => 1,
        ])->assertRedirect();

        $policeReq = DocumentRequirement::where('name', 'Police Clearance Certificate')->firstOrFail();
        $this->assertTrue($policeReq->is_active);
        $this->actingAs($admin)->patch(route('settings.document-requirements.toggle', $policeReq))->assertRedirect();
        $this->assertFalse($policeReq->fresh()->is_active);
    }
}
