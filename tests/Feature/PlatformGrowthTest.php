<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\CompanySubscription;
use App\Models\PromoCode;
use App\Models\SubscriptionInvoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformGrowthTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::create([
            'name' => 'Platform Owner',
            'email' => 'owner@zamsmart.space',
            'password' => bcrypt('password'),
            'role' => User::ROLE_SUPER_ADMIN,
        ]);
        $this->superAdmin->forceFill(['email_verified_at' => now()])->save();

        $company = CompanyProfile::create([
            'name' => 'Growth Tenant Ltd',
            'status' => CompanyProfile::STATUS_APPROVED,
            'pay_day' => 28,
            'wcfcb_rate' => 0.015,
            'sdl_applicable' => true,
        ]);

        $sub = CompanySubscription::create([
            'company_profile_id' => $company->id,
            'plan_slug' => 'growth',
            'status' => 'active',
            'custom_monthly_price' => 1500.00,
            'current_period_start' => now()->startOfMonth(),
            'current_period_end' => now()->endOfMonth(),
        ]);

        SubscriptionInvoice::create([
            'company_profile_id' => $company->id,
            'company_subscription_id' => $sub->id,
            'invoice_no' => 'INV-2026-001',
            'plan_slug' => 'growth',
            'period_start' => now()->startOfMonth(),
            'period_end' => now()->endOfMonth(),
            'base_amount' => 1500.00,
            'total_amount' => 1500.00,
            'status' => 'paid',
            'paid_at' => now(),
        ]);
    }

    public function test_growth_hub_shows_mrr_arr_and_collected_revenue(): void
    {
        $this->actingAs($this->superAdmin)
            ->get(route('platform.growth.index'))
            ->assertOk()
            ->assertSee('Growth &amp; Revenue Hub', false)
            ->assertSee('K1,500.00', false)
            ->assertSee('K18,000.00', false);
    }

    public function test_super_admin_can_create_toggle_and_delete_promo_codes(): void
    {
        $this->actingAs($this->superAdmin)
            ->post(route('platform.growth.promos.store'), [
                'code' => 'partner20',
                'label' => 'Accounting Firm Launch',
                'partner_name' => 'Lusaka Audit Partners',
                'discount_pct' => 20,
                'commission_pct' => 15,
            ])
            ->assertRedirect();

        $promo = PromoCode::firstOrFail();
        $this->assertSame('PARTNER20', $promo->code);
        $this->assertTrue($promo->is_active);
        $this->assertStringContainsString('/register?ref=PARTNER20', $promo->referralUrl());

        $this->actingAs($this->superAdmin)
            ->patch(route('platform.growth.promos.toggle', $promo))
            ->assertRedirect();
        $this->assertFalse($promo->fresh()->is_active);

        $this->actingAs($this->superAdmin)
            ->delete(route('platform.growth.promos.destroy', $promo))
            ->assertRedirect();
        $this->assertDatabaseCount('promo_codes', 0);
    }
}
