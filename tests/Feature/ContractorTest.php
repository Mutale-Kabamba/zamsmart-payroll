<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\Contractor;
use App\Models\ContractorPayment;
use App\Models\User;
use App\Support\Tenant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ContractorTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $hr;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        $this->hr = User::where('email', 'hr@zamsmart.co.zm')->firstOrFail();
    }

    private function contractor(array $overrides = []): Contractor
    {
        $this->actingAs($this->hr)->post(route('contractors.store'), array_merge([
            'name' => 'Banda IT Services', 'tpin' => '1002003004', 'service' => 'IT support', 'is_resident' => 1,
            'payment_method' => 'bank', 'bank_name' => 'Zanaco', 'bank_account_no' => '0012345678901',
        ], $overrides))->assertSessionHasNoErrors();

        return Contractor::latest('id')->firstOrFail();
    }

    private function pay(User $by, Contractor $contractor, float $gross = 10000): ContractorPayment
    {
        $this->actingAs($by)->post(route('contractors.payments.store'), [
            'contractor_id' => $contractor->id, 'gross' => $gross, 'payment_date' => '2026-12-15', 'invoice_no' => 'INV-77',
        ])->assertSessionHasNoErrors();

        return ContractorPayment::latest('id')->firstOrFail();
    }

    public function test_hr_records_a_payment_with_wht_and_an_admin_approves(): void
    {
        $payment = $this->pay($this->hr, $this->contractor());

        $this->assertSame('pending', $payment->status);
        $this->assertSame('2026-12', $payment->period);
        $this->assertEquals(0.15, $payment->wht_rate);
        $this->assertEquals(1500, $payment->wht_amount);
        $this->assertEquals(8500, $payment->net);

        $this->actingAs($this->hr)->post(route('contractors.payments.decide', $payment), ['action' => 'approve'])->assertStatus(403);
        $this->actingAs($this->admin)->post(route('contractors.payments.decide', $payment), ['action' => 'approve'])->assertSessionHasNoErrors();
        $this->assertSame('approved', $payment->fresh()->status);

        $this->actingAs($this->admin)->post(route('contractors.payments.decide', $payment), ['action' => 'paid']);
        $this->assertSame('paid', $payment->fresh()->status);
        $this->actingAs($this->hr)->delete(route('contractors.payments.destroy', $payment))->assertSessionHasErrors('payment');
    }

    public function test_non_resident_and_certificate_rates(): void
    {
        $foreign = $this->contractor(['name' => 'Overseas Consulting', 'is_resident' => 0, 'tpin' => '']);
        $this->assertEquals(2000, $this->pay($this->admin, $foreign)->wht_amount);

        $reduced = $this->contractor(['name' => 'Certified Supplier', 'wht_rate_percent' => 5]);
        $payment = $this->pay($this->admin, $reduced);
        $this->assertEquals(500, $payment->wht_amount);
        $this->assertSame('approved', $payment->status, 'Single admin: approved when recorded.');
    }

    public function test_second_admin_must_approve_when_dual_approval_is_on(): void
    {
        $second = User::create(['name' => 'Second Director', 'email' => 'd2@zamsmart.co.zm', 'password' => Hash::make('password'),
            'role' => User::ROLE_ADMIN, 'company_profile_id' => $this->admin->company_profile_id]);
        $second->forceFill(['email_verified_at' => now()])->save();

        $payment = $this->pay($this->admin, $this->contractor());
        $this->assertSame('pending', $payment->status);
        $this->actingAs($this->admin)->post(route('contractors.payments.decide', $payment), ['action' => 'approve'])->assertSessionHasErrors('payment');
        $this->actingAs($second)->post(route('contractors.payments.decide', $payment), ['action' => 'approve'])->assertSessionHasNoErrors();
    }

    public function test_wht_schedule_lists_approved_payments_with_totals(): void
    {
        $contractor = $this->contractor();
        $this->pay($this->admin, $contractor, 10000);
        $this->pay($this->admin, $contractor, 4000);
        $this->pay($this->hr, $contractor, 999); // pending: left out

        $csv = $this->actingAs($this->hr)->get(route('contractors.export', ['type' => 'wht', 'period' => '2026-12']))->assertOk()->streamedContent();
        $this->assertStringContainsString('1002003004', $csv);
        $this->assertStringContainsString('2100.00', $csv); // 15% of 14 000
        $this->assertStringNotContainsString('999.00', $csv);

        $this->actingAs($this->hr)->get(route('contractors.export', ['type' => 'bank', 'period' => '2026-12', 'format' => 'xlsx']))
            ->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_page_access_and_tenant_isolation(): void
    {
        $this->actingAs($this->hr)->get(route('contractors.index', ['period' => '2026-12']))->assertOk()->assertSee('withholding tax');
        $employee = User::where('email', 'mwansa@zamsmart.co.zm')->firstOrFail();
        $this->actingAs($employee)->get(route('contractors.index'))->assertStatus(403);

        $other = CompanyProfile::whereKeyNot($this->admin->company_profile_id)->firstOrFail();
        $foreign = Tenant::run($other, fn () => Contractor::create(['name' => 'Elsewhere Ltd']));

        $this->actingAs($this->admin)->post(route('contractors.payments.store'), [
            'contractor_id' => $foreign->id, 'gross' => 100, 'payment_date' => '2026-12-01',
        ])->assertSessionHasErrors('contractor_id');
        $this->actingAs($this->admin)->put(route('contractors.update', $foreign), ['name' => 'x', 'payment_method' => 'bank'])->assertNotFound();
    }

    public function test_tpin_must_have_ten_digits(): void
    {
        $this->actingAs($this->hr)->post(route('contractors.store'), ['name' => 'Bad TPIN', 'tpin' => '123', 'payment_method' => 'bank'])
            ->assertSessionHasErrors('tpin');
    }
}
