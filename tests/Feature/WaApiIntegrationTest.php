<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\StatutoryRuleVersion;
use App\Models\User;
use App\Services\Payroll\PayslipDeliveryService;
use App\Services\WhatsApp\WaApiClient;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WaApiIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.waapi.enabled' => true,
            'services.waapi.base_url' => 'https://waapi.app/api/v1',
            'services.waapi.instance_id' => '12345',
            'services.waapi.token' => 'test-secret-token',
        ]);
    }

    public function test_phone_normalization_supports_zambian_and_international_numbers(): void
    {
        $this->assertSame('260971234567@c.us', WaApiClient::toChatId('0971234567'));
        $this->assertSame('260571234567@c.us', WaApiClient::toChatId('0571234567'));
        $this->assertSame('260561234567@c.us', WaApiClient::toChatId('0561234567'));
        $this->assertSame('260551234567@c.us', WaApiClient::toChatId('0551234567'));
        $this->assertSame('260971234567@c.us', WaApiClient::toChatId('+260 97 123 4567'));
        $this->assertSame('27821234567@c.us', WaApiClient::toChatId('+27821234567'));
        $this->assertNull(WaApiClient::toChatId('abc'));
    }

    public function test_whatsapp_otp_send_and_verify_flow(): void
    {
        $capturedOtp = null;
        Http::fake([
            'https://waapi.app/api/v1/instances/12345/client/action/send-message' => function ($request) use (&$capturedOtp) {
                if (preg_match('/\*(\d{6})\*/', $request['message'], $m)) {
                    $capturedOtp = $m[1];
                }

                return Http::response(['status' => 'success'], 200);
            },
        ]);

        $company = CompanyProfile::create([
            'name' => 'WaAPI Demo Ltd',
            'status' => CompanyProfile::STATUS_APPROVED,
            'pay_day' => 28,
            'wcfcb_rate' => 0.015,
            'sdl_applicable' => true,
        ]);
        Tenant::set($company);

        $user = User::create([
            'name' => 'Verify User',
            'email' => 'verify@demo.zm',
            'password' => bcrypt('password'),
            'role' => User::ROLE_EMPLOYEE,
            'company_profile_id' => $company->id,
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        // Send OTP
        $this->actingAs($user)
            ->postJson(route('profile.phone.send-otp'), ['phone' => '0971234567'])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertNotNull($capturedOtp);

        // Wrong code rejected
        $this->actingAs($user)
            ->postJson(route('profile.phone.verify-otp'), ['code' => '000000'])
            ->assertStatus(422)
            ->assertJson(['ok' => false]);

        // Correct code verifies phone
        $this->actingAs($user)
            ->postJson(route('profile.phone.verify-otp'), ['code' => $capturedOtp])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertNotNull($user->fresh()->phone_verified_at);
        $this->assertSame('0971234567', $user->fresh()->phone);
    }

    public function test_payslip_delivery_sends_via_waapi_and_logs_record(): void
    {
        Http::fake([
            'https://waapi.app/api/v1/instances/12345/client/action/send-media' => Http::response(['status' => 'success'], 200),
        ]);

        $company = CompanyProfile::create([
            'name' => 'WaAPI Payslip Ltd',
            'status' => CompanyProfile::STATUS_APPROVED,
            'pay_day' => 28,
            'wcfcb_rate' => 0.015,
            'sdl_applicable' => true,
        ]);
        Tenant::set($company);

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

        $employee = Employee::create([
            'company_profile_id' => $company->id,
            'staff_no' => 'EMP-99',
            'first_name' => 'Kelvin',
            'last_name' => 'Mwamba',
            'job_title' => 'Engineer',
            'whatsapp_phone' => '0961234567',
            'hire_date' => '2025-01-01',
            'status' => 'active',
        ]);

        $run = PayrollRun::create([
            'company_profile_id' => $company->id,
            'period' => '2026-12',
            'pay_date' => '2026-12-28',
            'statutory_rule_version_id' => $rules->id,
            'status' => 'approved',
            'sequence' => 0,
        ]);

        $item = PayrollItem::create([
            'company_profile_id' => $company->id,
            'payroll_run_id' => $run->id,
            'employee_id' => $employee->id,
            'basic_salary' => 10000,
            'gross_pay' => 10000,
            'net_pay' => 8000,
        ]);

        $res = app(PayslipDeliveryService::class)->sendViaWaApi($item);
        $this->assertTrue($res['ok']);
        $this->assertDatabaseHas('payslip_deliveries', [
            'payroll_item_id' => $item->id,
            'channel' => 'whatsapp_api',
            'status' => 'sent',
        ]);
    }

    public function test_super_admin_whatsapp_console_loads_and_sends_test(): void
    {
        Http::fake([
            'https://waapi.app/api/v1/instances/12345/client/status' => Http::response(['clientStatus' => ['instanceStatus' => 'ready']], 200),
            'https://waapi.app/api/v1/instances/12345/client/action/send-message' => Http::response(['status' => 'success'], 200),
        ]);

        $superAdmin = User::create([
            'name' => 'Owner',
            'email' => 'owner@zamsmart.space',
            'password' => bcrypt('password'),
            'role' => User::ROLE_SUPER_ADMIN,
        ]);
        $superAdmin->forceFill(['email_verified_at' => now()])->save();

        $this->actingAs($superAdmin)
            ->get(route('platform.whatsapp.index'))
            ->assertOk()
            ->assertSee('WhatsApp &amp; WaAPI Delivery', false)
            ->assertSee('ready', false);

        $this->actingAs($superAdmin)
            ->post(route('platform.whatsapp.test'), ['phone' => '0971234567'])
            ->assertRedirect();
    }
}
