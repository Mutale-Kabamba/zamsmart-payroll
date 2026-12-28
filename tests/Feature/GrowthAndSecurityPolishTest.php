<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Models\PromoCode;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GrowthAndSecurityPolishTest extends TestCase
{
    use RefreshDatabase;

    public function test_og_default_image_exists_and_is_1200x630(): void
    {
        $path = public_path('img/og-default.png');
        $this->assertFileExists($path);
        $info = getimagesize($path);
        $this->assertSame(1200, $info[0]);
        $this->assertSame(630, $info[1]);
    }

    public function test_register_page_prefills_ref_code_from_query_param(): void
    {
        PromoCode::create([
            'code' => 'LAUNCH25',
            'label' => 'Launch Offer',
            'discount_pct' => 25,
            'is_active' => true,
        ]);

        $this->get(route('register', ['ref' => 'launch25']))
            ->assertOk()
            ->assertSee('LAUNCH25', false);
    }

    public function test_bank_change_requires_whatsapp_otp_when_waapi_is_configured(): void
    {
        config([
            'services.waapi.enabled' => true,
            'services.waapi.base_url' => 'https://waapi.app/api/v1',
            'services.waapi.instance_id' => '12345',
            'services.waapi.token' => 'test-secret',
        ]);

        $capturedOtp = null;
        Http::fake([
            'https://waapi.app/api/v1/instances/12345/client/action/send-message' => function ($req) use (&$capturedOtp) {
                if (preg_match('/\*(\d{6})\*/', $req['message'], $m)) {
                    $capturedOtp = $m[1];
                }

                return Http::response(['status' => 'success'], 200);
            },
        ]);

        $company = CompanyProfile::create([
            'name' => 'OTP Bank Ltd',
            'status' => CompanyProfile::STATUS_APPROVED,
            'pay_day' => 28,
            'wcfcb_rate' => 0.015,
            'sdl_applicable' => true,
        ]);
        Tenant::set($company);

        $user = User::create([
            'name' => 'Bank User',
            'email' => 'bank@otp.zm',
            'password' => bcrypt('password'),
            'role' => User::ROLE_EMPLOYEE,
            'company_profile_id' => $company->id,
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        Employee::create([
            'company_profile_id' => $company->id,
            'user_id' => $user->id,
            'staff_no' => 'EMP-50',
            'first_name' => 'Mwamba',
            'last_name' => 'Chanda',
            'whatsapp_phone' => '0971234567',
            'job_title' => 'Officer',
            'hire_date' => '2025-01-01',
            'status' => 'active',
        ]);

        // Missing OTP blocked
        $this->actingAs($user)
            ->post(route('portal.bank-change.store'), [
                'payment_method' => 'cash',
            ])
            ->assertSessionHasErrors('whatsapp_otp');

        // Send OTP then submit successfully
        $this->actingAs($user)
            ->postJson(route('profile.phone.send-otp'), ['phone' => '0971234567'])
            ->assertOk();

        $this->assertNotNull($capturedOtp);

        $this->actingAs($user)
            ->post(route('portal.bank-change.store'), [
                'payment_method' => 'cash',
                'whatsapp_otp' => $capturedOtp,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();
    }
}
