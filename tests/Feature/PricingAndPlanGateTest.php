<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\CompanySubscription;
use App\Models\Employee;
use App\Models\SubscriptionInvoice;
use App\Models\User;
use App\Services\PlanGateService;
use App\Support\Tenant;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PricingAndPlanGateTest extends TestCase
{
    use RefreshDatabase;

    private CompanyProfile $company;

    private User $admin;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = CompanyProfile::create([
            'name' => 'PlanCo Zambia',
            'status' => CompanyProfile::STATUS_APPROVED,
            'attendance_enabled' => true,
        ]);

        Tenant::set($this->company);

        $this->admin = User::factory()->create([
            'company_profile_id' => $this->company->id,
            'role' => User::ROLE_ADMIN,
            'email_verified_at' => now(),
            'must_change_password' => false,
        ]);

        $this->superAdmin = User::factory()->create([
            'company_profile_id' => null,
            'role' => User::ROLE_SUPER_ADMIN,
            'email_verified_at' => now(),
            'must_change_password' => false,
        ]);
    }

    public function test_public_pricing_page_renders_with_free_until_april_banner(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-25 12:00:00', 'Africa/Lusaka'));

        $this->get(route('pricing'))
            ->assertOk()
            ->assertSee('K250')
            ->assertSee('K750')
            ->assertSee('K1,650')
            ->assertSee('1 April 2027')
            ->assertSee('No Forced Upgrades');
    }

    public function test_all_features_unlocked_before_april_2027(): void
    {
        Carbon::setTestNow(Carbon::parse('2027-03-31 23:59:00', 'Africa/Lusaka'));
        $gate = app(PlanGateService::class);

        $this->assertTrue($gate->isFreePromoActive());
        $this->assertTrue($gate->hasFeature($this->company, 'attendance_and_shifts'));
        $this->assertTrue($gate->hasFeature($this->company, 'multi_company_switcher'));
        $this->assertTrue($gate->hasFeature($this->company, 'loans_and_advances'));
    }

    public function test_features_lock_per_subscription_on_1_april_2027(): void
    {
        Carbon::setTestNow(Carbon::parse('2027-04-01 00:05:00', 'Africa/Lusaka'));
        $gate = app(PlanGateService::class);
        $this->assertFalse($gate->isFreePromoActive());

        // Starter plan blocks Growth & Enterprise features and redirects to Billing
        CompanySubscription::create([
            'company_profile_id' => $this->company->id,
            'plan_slug' => 'starter',
            'billing_cycle' => 'monthly',
            'status' => 'active',
            'current_period_start' => '2027-04-01',
            'current_period_end' => '2027-04-30',
        ]);

        $this->assertFalse($gate->hasFeature($this->company, 'loans_and_advances'));
        $this->assertFalse($gate->hasFeature($this->company, 'attendance_and_shifts'));

        $this->actingAs($this->admin)
            ->get(route('loans.index'))
            ->assertRedirect(route('settings.billing.index'))
            ->assertSessionHas('upgrade_prompt');

        // Growth unlocks loans/WHT/contracts but keeps Attendance & Multi-Co locked
        CompanySubscription::where('company_profile_id', $this->company->id)->update(['plan_slug' => 'growth']);
        $this->assertTrue($gate->hasFeature($this->company, 'loans_and_advances'));
        $this->assertTrue($gate->hasFeature($this->company, 'contractor_wht'));
        $this->assertFalse($gate->hasFeature($this->company, 'attendance_and_shifts'));
        $this->assertFalse($gate->hasFeature($this->company, 'multi_company_switcher'));

        // Enterprise unlocks Attendance & Maker-checker
        CompanySubscription::where('company_profile_id', $this->company->id)->update(['plan_slug' => 'enterprise']);
        $this->assertTrue($gate->hasFeature($this->company, 'attendance_and_shifts'));
        $this->assertTrue($gate->hasFeature($this->company, 'maker_checker'));
        $this->assertFalse($gate->hasFeature($this->company, 'multi_company_switcher'));
    }

    public function test_extra_staff_overage_and_annual_billing_calculation(): void
    {
        for ($i = 1; $i <= 15; $i++) {
            Employee::create([
                'company_profile_id' => $this->company->id,
                'staff_no' => sprintf('EMP-%03d', $i),
                'first_name' => 'Staff',
                'last_name' => (string) $i,
                'job_title' => 'Clerk',
                'hire_date' => '2026-01-01',
                'status' => 'active',
            ]);
        }

        $gate = app(PlanGateService::class);
        $monthly = $gate->calculateBill($this->company, 'starter', 'monthly');
        // Starter includes 12 staff @ K250, 3 extra @ K20 = K60 -> total K310
        $this->assertSame(15, $monthly['active_staff']);
        $this->assertSame(3, $monthly['extra_staff']);
        $this->assertSame(60.0, $monthly['extra_staff_amount']);
        $this->assertSame(310.0, $monthly['total_amount']);

        // Annual = 10 months base (K2,500) + 12 months extra (3 * K20 * 12 = K720) -> K3,220
        $annual = $gate->calculateBill($this->company, 'starter', 'annual');
        $this->assertSame(2500.0, $annual['base_amount']);
        $this->assertSame(720.0, $annual['extra_staff_amount']);
        $this->assertSame(3220.0, $annual['total_amount']);
    }

    public function test_invoice_proof_and_super_admin_activation_workflow(): void
    {
        $this->actingAs($this->admin)
            ->post(route('settings.billing.invoices.store'), [
                'plan_slug' => 'growth',
                'billing_cycle' => 'monthly',
                'payment_method' => 'mtn_momo',
            ])
            ->assertRedirect();

        $invoice = SubscriptionInvoice::firstOrFail();
        $this->assertSame(750.0, $invoice->total_amount);

        $this->actingAs($this->admin)
            ->post(route('settings.billing.invoices.proof', $invoice), [
                'payment_method' => 'mtn_momo',
                'payment_reference' => 'MP261225.1234',
            ])
            ->assertRedirect();

        $this->assertSame('pending_verification', $invoice->fresh()->status);

        $this->actingAs($this->superAdmin)
            ->post(route('platform.billing.invoices.approve', $invoice))
            ->assertRedirect();

        $this->assertSame('paid', $invoice->fresh()->status);
        $sub = CompanySubscription::where('company_profile_id', $this->company->id)->firstOrFail();
        $this->assertSame('active', $sub->status);
        $this->assertSame('growth', $sub->plan_slug);
    }
}
