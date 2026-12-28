<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\User;
use App\Services\PlanGateService;
use App\Support\PlanCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformPlansSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_plan_updates_sync_to_pricing_and_billing(): void
    {
        $owner = User::create([
            'name' => 'Owner',
            'email' => 'owner@zamsmart.space',
            'password' => bcrypt('password'),
            'role' => User::ROLE_SUPER_ADMIN,
        ]);
        $owner->forceFill(['email_verified_at' => now()])->save();

        $this->actingAs($owner)
            ->get(route('platform.plans.index'))
            ->assertOk()
            ->assertSee('Pricing Tiers (ZMW)', false)
            ->assertSee('Public Feature Matrix', false);

        // Update Starter monthly price from K250 to K350
        $plans = PlanCatalog::plans();
        $plans['starter']['monthly_price'] = 350;
        $plans['starter']['annual_price'] = 3500;
        $plans['starter']['included_staff'] = 15;

        $this->actingAs($owner)
            ->put(route('platform.plans.update'), ['plans' => $plans])
            ->assertRedirect();

        // Syncs to PlanCatalog
        $this->assertEquals(350.0, (float) PlanCatalog::plan('starter')['monthly_price']);
        $this->assertSame(15, (int) PlanCatalog::plan('starter')['included_staff']);

        // Syncs to public /pricing page
        $this->get(route('pricing'))
            ->assertOk()
            ->assertSee('350', false);

        // Syncs to PlanGateService billing calculator
        $company = CompanyProfile::create([
            'name' => 'Sync Co Ltd',
            'status' => CompanyProfile::STATUS_APPROVED,
            'pay_day' => 28,
            'wcfcb_rate' => 0.015,
            'sdl_applicable' => true,
        ]);
        $bill = app(PlanGateService::class)->calculateBill($company, 'starter', 'monthly');
        $this->assertEquals(350.0, (float) $bill['base_amount']);

        // Reset restores default K250
        $this->actingAs($owner)->post(route('platform.plans.reset'))->assertRedirect();
        $this->assertEquals(250.0, (float) PlanCatalog::plan('starter')['monthly_price']);
    }
}
