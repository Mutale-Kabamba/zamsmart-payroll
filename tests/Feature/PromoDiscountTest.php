<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\CompanySubscription;
use App\Models\PromoCode;
use App\Models\SubscriptionInvoice;
use App\Models\User;
use App\Services\PlanGateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PromoDiscountTest extends TestCase
{
    use RefreshDatabase;

    public function test_referral_code_applies_discount_to_invoices_and_tracks_partner_commission(): void
    {
        PromoCode::create([
            'code' => 'AUDIT20',
            'label' => 'Audit Partner Deal',
            'partner_name' => 'Lusaka Audit Firm',
            'discount_pct' => 20,
            'commission_pct' => 15,
            'is_active' => true,
        ]);

        $company = CompanyProfile::create([
            'name' => 'Referred Co Ltd',
            'status' => CompanyProfile::STATUS_APPROVED,
            'pay_day' => 28,
            'wcfcb_rate' => 0.015,
            'sdl_applicable' => true,
            'referral_code' => 'AUDIT20',
        ]);

        $sub = CompanySubscription::create([
            'company_profile_id' => $company->id,
            'plan_slug' => 'custom',
            'status' => 'active',
            'custom_monthly_price' => 1000.00,
        ]);

        $bill = app(PlanGateService::class)->calculateBill($company, 'custom', 'monthly');
        $this->assertSame(20, $bill['discount_pct']);
        $this->assertEquals(200.00, $bill['discount_amount']);
        $this->assertEquals(800.00, $bill['total_amount']);

        // Paid invoice earns 15% partner commission on K800 = K120.00
        SubscriptionInvoice::create([
            'company_profile_id' => $company->id,
            'company_subscription_id' => $sub->id,
            'invoice_no' => 'ZS-202612-TEST1',
            'plan_slug' => 'custom',
            'period_start' => now()->startOfMonth(),
            'period_end' => now()->endOfMonth(),
            'base_amount' => 1000.00,
            'discount_amount' => 200.00,
            'total_amount' => 800.00,
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $superAdmin = User::create([
            'name' => 'Owner',
            'email' => 'owner@zamsmart.space',
            'password' => bcrypt('password'),
            'role' => User::ROLE_SUPER_ADMIN,
        ]);
        $superAdmin->forceFill(['email_verified_at' => now()])->save();

        $this->actingAs($superAdmin)
            ->get(route('platform.growth.index'))
            ->assertOk()
            ->assertSee('K120.00', false);
    }
}
