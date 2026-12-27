<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\CompanySubscription;
use App\Models\LencoPayment;
use App\Models\SubscriptionInvoice;
use App\Models\User;
use App\Services\PlanGateService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class LencoPaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private SubscriptionInvoice $invoice;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        config(['services.lenco' => [
            'enabled' => true, 'base_url' => 'https://lenco.test/access/v2', 'secret_key' => 'sk_test_secret',
            'public_key' => 'pk_test_public', 'widget_url' => 'https://pay.sandbox.lenco.co/js/v1/inline.js', 'currency' => 'ZMW',
        ]]);
        RateLimiter::clear('pay:1');

        $this->admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        $this->invoice = app(PlanGateService::class)->createInvoice($this->admin->company, 'growth', 'monthly');
        $this->invoice->forceFill(['total_amount' => 850.00])->save();
    }

    private function collection(string $reference, array $overrides = []): array
    {
        return array_merge([
            'id' => 'col_'.substr(md5($reference), 0, 10), 'reference' => $reference, 'lencoReference' => 'LEN123',
            'amount' => '850.00', 'fee' => '8.50', 'currency' => 'ZMW', 'status' => 'successful', 'type' => 'mobile-money',
            'reasonForFailure' => null,
        ], $overrides);
    }

    private function webhook(array $payload, ?string $signature = null)
    {
        $body = json_encode($payload);
        $signature ??= hash_hmac('sha512', $body, hash('sha256', 'sk_test_secret'));

        return $this->call('POST', route('webhooks.lenco'), [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_X_LENCO_SIGNATURE' => $signature,
        ], $body);
    }

    private function startMobileMoney(array $extra = []): LencoPayment
    {
        Http::fake(['lenco.test/access/v2/collections/mobile-money' => fn ($request) => Http::response(['status' => true, 'message' => '', 'data' => $this->collection($request['reference'], ['status' => 'pay-offline'])])]);

        $this->actingAs($this->admin)->post(route('settings.billing.lenco.mobile-money', $this->invoice), array_merge(['phone' => '0961111111', 'operator' => 'mtn'], $extra))
            ->assertSessionHasNoErrors()->assertSessionHas('lenco_payment');

        return LencoPayment::latest('id')->firstOrFail();
    }

    public function test_amount_and_reference_come_from_the_server_and_a_signed_webhook_activates_the_plan(): void
    {
        $payment = $this->startMobileMoney(['amount' => '1.00']);

        $this->assertSame('850.00', (string) $payment->amount, 'the browser cannot choose the amount');
        $this->assertSame('pay-offline', $payment->status);
        $this->assertMatchesRegularExpression('/^ZSP-[A-Z0-9]{6}-[a-f0-9]{32}$/', $payment->reference);
        Http::assertSent(fn ($r) => $r->url() === 'https://lenco.test/access/v2/collections/mobile-money'
            && $r['amount'] == 850.0 && $r['reference'] === $payment->reference && $r->hasHeader('Authorization', 'Bearer sk_test_secret'));

        $this->webhook(['event' => 'collection.successful', 'data' => $this->collection($payment->reference)])->assertOk()->assertJson(['status' => 'successful']);

        $this->assertSame('paid', $this->invoice->fresh()->status);
        $this->assertSame('successful', $payment->fresh()->status);
        $sub = CompanySubscription::where('company_profile_id', $this->admin->company_profile_id)->first();
        $this->assertSame('growth', $sub->plan_slug);
        $this->assertSame('active', $sub->status);
    }

    public function test_invalid_or_missing_signatures_are_rejected_with_401(): void
    {
        $payment = $this->startMobileMoney();
        $payload = ['event' => 'collection.successful', 'data' => $this->collection($payment->reference)];

        $this->webhook($payload, 'not-a-valid-signature')->assertStatus(401);
        $this->webhook($payload, hash_hmac('sha512', json_encode($payload), 'wrong-key'))->assertStatus(401);
        $this->call('POST', route('webhooks.lenco'), [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], json_encode($payload))->assertStatus(401);

        $this->assertSame('unpaid', $this->invoice->fresh()->status);
    }

    public function test_duplicate_webhooks_do_not_double_credit(): void
    {
        $payment = $this->startMobileMoney();
        $payload = ['event' => 'collection.successful', 'data' => $this->collection($payment->reference)];

        $this->webhook($payload)->assertJson(['status' => 'successful']);
        $paidAt = $this->invoice->fresh()->paid_at;
        $this->travel(5)->minutes();
        $this->webhook($payload)->assertOk()->assertJson(['status' => 'unchanged']);

        $this->assertEquals($paidAt, $this->invoice->fresh()->paid_at);
        $this->assertSame(1, LencoPayment::where('status', 'successful')->count());
    }

    public function test_amount_or_currency_mismatch_is_rejected(): void
    {
        $payment = $this->startMobileMoney();
        $this->webhook(['event' => 'collection.successful', 'data' => $this->collection($payment->reference, ['amount' => '85.00'])])->assertJson(['status' => 'amount_mismatch']);
        $this->assertSame('unpaid', $this->invoice->fresh()->status);
        $this->assertSame('amount_mismatch', $payment->fresh()->status);

        $this->travel(11)->minutes();
        $second = $this->startMobileMoney();
        $this->webhook(['event' => 'collection.successful', 'data' => $this->collection($second->reference, ['currency' => 'USD'])])->assertJson(['status' => 'amount_mismatch']);
        $this->assertSame('unpaid', $this->invoice->fresh()->status);
    }

    public function test_failed_collections_and_unknown_references_change_nothing_paid(): void
    {
        $payment = $this->startMobileMoney();
        $this->webhook(['event' => 'collection.failed', 'data' => $this->collection($payment->reference, ['status' => 'failed', 'reasonForFailure' => 'Not enough funds'])])->assertJson(['status' => 'failed']);
        $this->assertSame('Not enough funds', $payment->fresh()->reason);

        $this->webhook(['event' => 'collection.successful', 'data' => $this->collection('ZSP-UNKNOWN-1')])->assertOk()->assertJson(['status' => 'ignored']);
        $this->webhook(['event' => 'transfer.successful', 'data' => []])->assertOk()->assertJson(['status' => 'ignored']);
        $this->assertSame('unpaid', $this->invoice->fresh()->status);
    }

    public function test_reconciliation_confirms_payments_whose_webhook_never_came(): void
    {
        $payment = $this->startMobileMoney();
        $this->travel(11)->minutes();

        Http::fake(['lenco.test/access/v2/collections/status/*' => Http::response(['status' => true, 'data' => $this->collection($payment->reference)])]);
        $this->artisan('lenco:reconcile')->assertSuccessful();

        $this->assertSame('successful', $payment->fresh()->status);
        $this->assertSame('paid', $this->invoice->fresh()->status);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/collections/status/'.$payment->reference));
    }

    public function test_status_endpoint_asks_lenco_and_checkout_returns_only_public_data(): void
    {
        $res = $this->actingAs($this->admin)->postJson(route('settings.billing.lenco.checkout', $this->invoice))->assertOk();
        $this->assertSame('pk_test_public', $res->json('key'));
        $this->assertSame(850.0, (float) $res->json('amount'));
        $this->assertStringNotContainsString('sk_test_secret', $res->getContent());

        $payment = LencoPayment::findOrFail($res->json('payment_id'));
        Http::fake(['lenco.test/*' => Http::response(['status' => true, 'data' => $this->collection($payment->reference, ['type' => 'card'])])]);
        $this->actingAs($this->admin)->getJson(route('settings.billing.lenco.status', $payment))->assertOk()->assertJson(['status' => 'successful', 'invoice_paid' => true]);
    }

    public function test_payment_prompts_are_rate_limited_and_other_employers_get_404(): void
    {
        Http::fake(['lenco.test/*' => fn ($request) => Http::response(['status' => true, 'data' => $this->collection($request['reference'], ['status' => 'failed', 'reasonForFailure' => 'Declined'])])]);
        for ($i = 0; $i < 3; $i++) {
            $this->actingAs($this->admin)->post(route('settings.billing.lenco.mobile-money', $this->invoice), ['phone' => '0962222222', 'operator' => 'mtn'])->assertRedirect();
        }
        $this->actingAs($this->admin)->post(route('settings.billing.lenco.mobile-money', $this->invoice), ['phone' => '0962222222', 'operator' => 'mtn'])->assertStatus(429);

        $other = CompanyProfile::create(['name' => 'Other Ltd']);
        $other->forceFill(['status' => CompanyProfile::STATUS_APPROVED])->save();
        $otherAdmin = User::create(['name' => 'Other', 'email' => 'other-pay@example.com', 'password' => 'password', 'role' => User::ROLE_ADMIN, 'company_profile_id' => $other->id]);
        $otherAdmin->forceFill(['email_verified_at' => now()])->save();

        $this->actingAs($otherAdmin)->postJson(route('settings.billing.lenco.checkout', $this->invoice))->assertNotFound();
        $this->actingAs($otherAdmin)->getJson(route('settings.billing.lenco.status', LencoPayment::first()))->assertNotFound();
    }

    public function test_everything_is_off_until_lenco_is_enabled(): void
    {
        config(['services.lenco.enabled' => false]);
        $this->actingAs($this->admin)->postJson(route('settings.billing.lenco.checkout', $this->invoice))->assertNotFound();
        $this->actingAs($this->admin)->get(route('settings.billing.index'))->assertOk()->assertDontSee('online');
    }
}
