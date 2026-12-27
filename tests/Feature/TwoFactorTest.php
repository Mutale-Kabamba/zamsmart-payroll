<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Totp;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
    }

    private function enable(User $user): string
    {
        $secret = Totp::generateSecret();
        $user->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now()])->save();

        return $secret;
    }

    public function test_totp_matches_the_rfc_6238_test_vector(): void
    {
        // RFC 6238 SHA-1 secret "12345678901234567890" at T=59s → 94287082 (last 6 digits 287082).
        $secret = Totp::base32Encode('12345678901234567890');
        $this->assertSame('287082', Totp::codeAt($secret, intdiv(59, 30)));
        $this->assertSame(1, Totp::verify($secret, '287082', null, 59));
        $this->assertNull(Totp::verify($secret, '287082', 1, 59), 'a used step is refused');
    }

    public function test_staff_set_up_2fa_with_a_scanned_code_and_get_recovery_codes(): void
    {
        $this->actingAs($this->admin)->get(route('two-factor.show'))->assertOk()->assertSee('Scan this QR code');
        $secret = session('two_factor_pending_secret');

        $this->actingAs($this->admin)->post(route('two-factor.confirm'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->actingAs($this->admin)->post(route('two-factor.confirm'), ['code' => Totp::currentCode($secret)])
            ->assertRedirect(route('two-factor.show'))->assertSessionHas('recovery_codes', fn ($codes) => count($codes) === 8);

        $this->admin->refresh();
        $this->assertTrue($this->admin->hasTwoFactor());
        $this->assertNotSame($secret, $this->admin->getRawOriginal('two_factor_secret'), 'secret is encrypted at rest');
    }

    public function test_sign_in_needs_the_code_after_the_password(): void
    {
        $secret = $this->enable($this->admin);

        $this->post(route('login.post'), ['email' => $this->admin->email, 'password' => 'password'])
            ->assertRedirect(route('two-factor.challenge'));
        $this->assertGuest();
        $this->get(route('dashboard'))->assertRedirect(route('login'));

        $this->post(route('two-factor.verify'), ['code' => '111111'])->assertSessionHasErrors('code');
        $this->assertGuest();

        $code = Totp::currentCode($secret);
        $this->post(route('two-factor.verify'), ['code' => $code])->assertRedirect();
        $this->assertAuthenticatedAs($this->admin);

        // The same code can't be replayed for another sign-in.
        auth()->logout();
        $this->post(route('login.post'), ['email' => $this->admin->email, 'password' => 'password']);
        $this->post(route('two-factor.verify'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_recovery_codes_work_once(): void
    {
        $this->enable($this->admin);
        $codes = $this->admin->regenerateRecoveryCodes();

        $this->post(route('login.post'), ['email' => $this->admin->email, 'password' => 'password']);
        $this->post(route('two-factor.verify'), ['code' => strtoupper($codes[0])])->assertRedirect();
        $this->assertAuthenticatedAs($this->admin);
        $this->assertCount(7, $this->admin->fresh()->two_factor_recovery_codes);

        auth()->logout();
        $this->post(route('login.post'), ['email' => $this->admin->email, 'password' => 'password']);
        $this->post(route('two-factor.verify'), ['code' => $codes[0]])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_wrong_codes_are_rate_limited_and_the_challenge_expires(): void
    {
        $secret = $this->enable($this->admin);
        $this->post(route('login.post'), ['email' => $this->admin->email, 'password' => 'password']);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('two-factor.verify'), ['code' => '000000']);
        }
        $this->post(route('two-factor.verify'), ['code' => Totp::currentCode($secret)])->assertSessionHasErrors('code');
        $this->assertGuest();

        $this->travel(6)->minutes();
        $this->post(route('two-factor.verify'), ['code' => Totp::currentCode($secret)])->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_required_roles_are_sent_to_setup_and_cannot_turn_it_off(): void
    {
        config(['security.two_factor.enforce' => true]);

        $this->actingAs($this->admin)->get(route('dashboard'))->assertRedirect(route('two-factor.show'));
        $this->actingAs($this->admin)->get(route('two-factor.show'))->assertOk()->assertSee('Required for your role');

        $this->enable($this->admin);
        $this->actingAs($this->admin)->get(route('dashboard'))->assertOk();
        $this->actingAs($this->admin)->delete(route('two-factor.disable'), ['current_password' => 'password'])->assertSessionHasErrors('current_password');
        $this->assertTrue($this->admin->fresh()->hasTwoFactor());

        $superAdmin = User::where('email', 'superadmin@zamsmart.co.zm')->firstOrFail();
        $this->actingAs($superAdmin)->get(route('platform.dashboard'))->assertRedirect(route('two-factor.show'));
    }

    public function test_employees_are_not_forced_and_can_opt_out_with_their_password(): void
    {
        config(['security.two_factor.enforce' => true]);
        $employee = User::create(['name' => 'Emp', 'email' => 'emp2fa@example.com', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE, 'company_profile_id' => $this->admin->company_profile_id]);
        $employee->forceFill(['email_verified_at' => now()])->save();

        $this->assertFalse($employee->requiresTwoFactor());
        $this->enable($employee);
        $this->actingAs($employee)->delete(route('two-factor.disable'), ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->actingAs($employee)->delete(route('two-factor.disable'), ['current_password' => 'password'])->assertSessionHasNoErrors();
        $this->assertFalse($employee->fresh()->hasTwoFactor());
    }

    public function test_an_admin_can_reset_a_colleagues_2fa_and_the_command_works(): void
    {
        $hr = User::where('email', 'hr@zamsmart.co.zm')->firstOrFail();
        $this->enable($hr);

        $this->actingAs($hr)->post(route('settings.team.reset-two-factor', $this->admin))->assertForbidden();
        $this->actingAs($this->admin)->post(route('settings.team.reset-two-factor', $hr))->assertSessionHas('success');
        $this->assertFalse($hr->fresh()->hasTwoFactor());

        $this->enable($this->admin);
        $this->artisan('user:reset-two-factor', ['email' => $this->admin->email])->assertSuccessful();
        $this->assertFalse($this->admin->fresh()->hasTwoFactor());
    }
}
