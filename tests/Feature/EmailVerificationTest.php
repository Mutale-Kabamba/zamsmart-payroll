<?php

namespace Tests\Feature;

use App\Mail\EmployerAwaitingVerificationMail;
use App\Mail\VerifyEmailMail;
use App\Models\CompanyProfile;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Mail::fake();
        $this->superAdmin = User::where('email', 'superadmin@zamsmart.co.zm')->firstOrFail();
    }

    /** A pending applicant who has not confirmed their email yet. */
    private function unverifiedApplicant(string $email = 'applicant@newco.example'): User
    {
        $company = CompanyProfile::create(['name' => 'NewCo Ltd', 'tpin' => '1111111111', 'status' => CompanyProfile::STATUS_PENDING, 'submitted_at' => now()]);

        return User::create([
            'name' => 'Chanda Mulenga', 'email' => $email, 'password' => 'secret123',
            'role' => User::ROLE_ADMIN, 'company_profile_id' => $company->id,
        ]);
    }

    public function test_seeded_and_existing_users_are_already_confirmed(): void
    {
        $this->assertSame(0, User::whereNull('email_verified_at')->count());
    }

    public function test_tampered_or_expired_links_are_refused(): void
    {
        $user = $this->unverifiedApplicant();

        $expired = URL::temporarySignedRoute('verification.verify', now()->subMinute(), ['id' => $user->id, 'hash' => sha1($user->email)]);
        $this->get($expired)->assertRedirect(route('login'))->assertSessionHasErrors('link');

        $wrongHash = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1('someone@else.example')]);
        $this->get($wrongHash)->assertRedirect(route('login'));

        $this->get(str_replace("/{$user->id}/", '/'.($user->id + 1).'/', $user->emailVerificationUrl()))->assertRedirect(route('login'));

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_link_works_when_signed_out_and_expiry_is_configurable(): void
    {
        config(['auth.verification.expire' => 120]);
        $user = $this->unverifiedApplicant();
        $user->sendEmailVerificationNotification();

        $mail = Mail::sent(VerifyEmailMail::class)->last();
        $this->assertSame('2 hours', $mail->expiry);
        $this->assertStringContainsString('2 hours', $mail->render());

        $this->travel(119)->minutes();
        $this->get($mail->verifyUrl)->assertRedirect(route('login'))->assertSessionHas('success');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        Mail::assertSent(EmployerAwaitingVerificationMail::class);
    }

    public function test_resend_and_correct_a_mistyped_address(): void
    {
        $user = $this->unverifiedApplicant('typo@newc0.example');
        $this->actingAs($user);

        $this->post(route('verification.send'))->assertSessionHas('success');
        Mail::assertSent(VerifyEmailMail::class, fn ($m) => $m->hasTo('typo@newc0.example'));

        $this->post(route('verification.change-email'), ['email' => 'admin@zamsmart.co.zm'])->assertSessionHasErrors('email');

        $this->post(route('verification.change-email'), ['email' => 'chanda@newco.example'])->assertSessionHas('success');
        $this->assertSame('chanda@newco.example', $user->fresh()->email);

        // A link for the old address no longer works; the new one does.
        $old = Mail::sent(VerifyEmailMail::class, fn ($m) => $m->hasTo('typo@newc0.example'))->last();
        $this->get($old->verifyUrl)->assertRedirect(route('verification.notice'));
        $new = Mail::sent(VerifyEmailMail::class, fn ($m) => $m->hasTo('chanda@newco.example'))->last();
        $this->get($new->verifyUrl)->assertRedirect(route('account.status'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_super_admin_cannot_approve_until_the_applicant_confirms(): void
    {
        $user = $this->unverifiedApplicant();
        $company = $user->company;

        $this->actingAs($this->superAdmin)->get(route('platform.employers.show', $company))
            ->assertOk()->assertSee('Email not confirmed yet')->assertDontSee('Approve employer');
        $this->post(route('platform.employers.approve', $company))->assertSessionHasErrors('status');
        $this->assertTrue($company->fresh()->isPending());

        $user->markEmailAsVerified();
        $this->post(route('platform.employers.approve', $company))->assertSessionHasNoErrors();
        $this->assertTrue($company->fresh()->isApproved());
    }

    public function test_changing_email_in_profile_requires_confirming_the_new_address(): void
    {
        $admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();

        $this->actingAs($admin)->patch(route('profile.update'), ['name' => $admin->name, 'email' => 'hr.manager@zamsmart.co.zm'])
            ->assertRedirect(route('verification.notice'));

        $this->assertNull($admin->fresh()->email_verified_at);
        Mail::assertSent(VerifyEmailMail::class, fn ($m) => $m->hasTo('hr.manager@zamsmart.co.zm'));
        $this->get(route('dashboard'))->assertRedirect(route('verification.notice'));

        // Saving the profile without changing the email doesn't ask again.
        $admin->markEmailAsVerified();
        $this->patch(route('profile.update'), ['name' => 'New Name', 'email' => 'hr.manager@zamsmart.co.zm'])->assertSessionHas('success');
        $this->assertNotNull($admin->fresh()->email_verified_at);
    }

    public function test_verification_can_be_switched_off(): void
    {
        config(['auth.verification.required' => false]);
        $user = $this->unverifiedApplicant();

        $this->actingAs($user)->get(route('account.status'))->assertOk();
        $this->get(route('verification.notice'))->assertRedirect(route('account.status'));

        $this->actingAs($this->superAdmin)->post(route('platform.employers.approve', $user->company))->assertSessionHasNoErrors();
        $this->assertTrue($user->company->fresh()->isApproved());
    }

    public function test_verification_email_preview_renders(): void
    {
        $admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();

        $this->actingAs($admin)->get(route('settings.mail.preview', 'verify-email'))
            ->assertOk()->assertSee('Confirm my email');
        $this->get(route('settings.index'))->assertOk()->assertSee('Email verification:');
    }
}
