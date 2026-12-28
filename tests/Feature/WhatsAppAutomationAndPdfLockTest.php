<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Models\PayrollRun;
use App\Models\StatutoryRuleVersion;
use App\Models\User;
use App\Services\WhatsApp\WhatsAppNotificationService;
use App\Support\PdfLock;
use App\Support\Tenant;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppAutomationAndPdfLockTest extends TestCase
{
    use RefreshDatabase;

    private CompanyProfile $company;

    private User $admin;

    private User $empUser;

    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.waapi.enabled' => true,
            'services.waapi.base_url' => 'https://waapi.app/api/v1',
            'services.waapi.instance_id' => '12345',
            'services.waapi.token' => 'test-secret',
            'services.waapi.admin_phone' => '0971112222',
        ]);

        $this->company = CompanyProfile::create([
            'name' => 'ZamSmart Lock Ltd',
            'status' => CompanyProfile::STATUS_APPROVED,
            'pay_day' => 28,
            'wcfcb_rate' => 0.015,
            'sdl_applicable' => true,
        ]);
        Tenant::set($this->company);

        $this->admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@lock.zm',
            'password' => bcrypt('password'),
            'role' => User::ROLE_ADMIN,
            'phone' => '0970001111',
            'company_profile_id' => $this->company->id,
        ]);
        $this->admin->forceFill(['email_verified_at' => now()])->save();

        $this->empUser = User::create([
            'name' => 'Chileshe Mwale',
            'email' => 'chileshe@lock.zm',
            'password' => bcrypt('password'),
            'role' => User::ROLE_EMPLOYEE,
            'company_profile_id' => $this->company->id,
        ]);
        $this->empUser->forceFill(['email_verified_at' => now()])->save();

        $this->employee = Employee::create([
            'company_profile_id' => $this->company->id,
            'user_id' => $this->empUser->id,
            'staff_no' => 'EMP-88',
            'first_name' => 'Chileshe',
            'last_name' => 'Mwale',
            'whatsapp_phone' => '0961234567',
            'job_title' => 'Analyst',
            'hire_date' => '2025-01-01',
            'status' => 'active',
        ]);
    }

    public function test_employee_can_set_and_remove_pdf_unlock_code_and_pdf_is_encrypted(): void
    {
        Http::fake([
            'https://waapi.app/api/v1/instances/12345/client/action/send-message' => Http::response(['status' => 'success'], 200),
        ]);

        // Set unlock code
        $this->actingAs($this->empUser)
            ->patch(route('portal.profile.document-lock'), [
                'unlock_code' => '4829',
                'unlock_code_confirmation' => '4829',
            ])
            ->assertRedirect();

        $this->employee->refresh();
        $this->assertTrue($this->employee->hasDocumentLock());
        $this->assertSame('4829', $this->employee->document_unlock_code);
        // Never leaks in JSON serialization
        $this->assertArrayNotHasKey('document_unlock_code', $this->employee->toArray());

        // Generated PDF contains native /Encrypt dictionary
        $pdf = Pdf::loadHTML('<p>Confidential Payslip</p>');
        PdfLock::apply($pdf, $this->employee);
        $this->assertStringContainsString('/Encrypt', $pdf->output());

        // Remove unlock code
        $this->actingAs($this->empUser)
            ->patch(route('portal.profile.document-lock'), ['remove_lock' => '1'])
            ->assertRedirect();
        $this->assertFalse($this->employee->fresh()->hasDocumentLock());
    }

    public function test_org_whatsapp_settings_toggle_controls_notifications(): void
    {
        Http::fake([
            'https://waapi.app/api/v1/instances/12345/client/action/send-message' => Http::response(['status' => 'success'], 200),
        ]);

        $this->actingAs($this->admin)
            ->put(route('settings.whatsapp.update'), [
                'settings' => [
                    'approvals' => '1',
                    'decisions' => '0',
                    'onboarding_invites' => '1',
                    'compliance_reminders' => '1',
                    'security_alerts' => '1',
                ],
            ])
            ->assertRedirect();

        $this->company->refresh();
        $this->assertTrue($this->company->whatsappAlertEnabled('approvals'));
        $this->assertFalse($this->company->whatsappAlertEnabled('decisions'));

        $svc = app(WhatsAppNotificationService::class);
        $this->assertFalse($svc->notifyDecision($this->employee, 'Leave Request', 'approved'));
        $this->assertTrue($svc->notifyApprovalNeeded($this->admin, $this->company, 'Leave Request', '3 days annual leave'));
        $this->assertTrue($svc->notifySuperAdmin('New employer registered!'));
    }

    public function test_compliance_whatsapp_reminder_command_sends_to_admin(): void
    {
        Http::fake([
            'https://waapi.app/api/v1/instances/12345/client/action/send-message' => Http::response(['status' => 'success'], 200),
        ]);

        $rules = StatutoryRuleVersion::create([
            'name' => 'Zambia 2026',
            'effective_from' => '2026-01-01',
            'paye_bands' => [['up_to' => null, 'rate' => 0.2]],
            'napsa_base' => 'gross',
            'napsa_employee_rate' => 0.05,
            'napsa_employer_rate' => 0.05,
            'napsa_insurable_ceiling' => 34164,
            'napsa_max_employee_contribution' => 1708.20,
            'nhima_base' => 'basic',
            'nhima_employee_rate' => 0.01,
            'nhima_employer_rate' => 0.01,
            'sdl_rate' => 0.005,
            'overtime_normal_multiplier' => 1.5,
            'overtime_holiday_multiplier' => 2.0,
        ]);

        PayrollRun::create([
            'company_profile_id' => $this->company->id,
            'period' => '2026-12',
            'pay_date' => '2026-12-28',
            'statutory_rule_version_id' => $rules->id,
            'status' => 'paid',
            'sequence' => 0,
            'total_paye' => 3000,
            'total_napsa_employee' => 800,
            'total_napsa_employer' => 800,
            'total_nhima_employee' => 160,
            'total_nhima_employer' => 160,
            'total_sdl' => 80,
            'total_wcfcb' => 240,
        ]);

        $this->artisan('compliance:send-whatsapp-reminders', ['--force' => true])
            ->expectsOutputToContain('Sent compliance WhatsApp reminders to 1 organisation(s).')
            ->assertExitCode(0);
    }
}
