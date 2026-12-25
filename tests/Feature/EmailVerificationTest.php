<?php

namespace Tests\Feature;

use App\Mail\EmployeePortalInviteMail;
use App\Mail\EmployerAwaitingVerificationMail;
use App\Mail\VerifyEmailMail;
use App\Models\CompanyProfile;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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
        $this->get($mail->verifyUrl)->assertRedirect(route('account.status'))->assertSessionHas('success');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        Mail::assertSent(EmployerAwaitingVerificationMail::class);
    }

    public function test_new_employer_is_signed_in_to_wait_for_approval_after_confirming(): void
    {
        $user = $this->unverifiedApplicant();
        $url = $user->emailVerificationUrl();

        $this->get($url)->assertRedirect(route('account.status'));
        $this->assertAuthenticatedAs($user);
        $this->get(route('account.status'))->assertOk();
        $this->get(route('dashboard'))->assertRedirect();

        // Clicking the same link again later does not sign anyone in.
        $this->post(route('logout'));
        $this->assertGuest();
        $this->get($url)->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_confirming_signs_out_someone_else_and_signs_in_the_applicant(): void
    {
        $user = $this->unverifiedApplicant();
        $other = User::where('email', 'hr@zamsmart.co.zm')->firstOrFail();

        $this->actingAs($other)->get($user->emailVerificationUrl())->assertRedirect(route('account.status'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_deactivated_applicant_is_not_signed_in(): void
    {
        $user = $this->unverifiedApplicant();
        $user->forceFill(['deactivated_at' => now()])->save();

        $this->get($user->emailVerificationUrl())->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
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

    /** HR creates a portal login; returns the invite email the employee receives. */
    private function hrCreatesPortalLogin(): EmployeePortalInviteMail
    {
        $admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();

        $this->actingAs($admin)->post(route('employees.store'), [
            'staff_no' => 'EMP-150', 'first_name' => 'Mutinta', 'last_name' => 'Hamweemba',
            'email' => 'mutinta@zamsmart.co.zm', 'job_title' => 'Accountant', 'job_category' => 'general',
            'hire_date' => '2026-12-01', 'status' => 'active', 'payment_method' => 'bank',
            'contract_type' => 'permanent', 'basic_salary' => 9000, 'create_portal_account' => '1',
        ])->assertRedirect(route('employees.index'));
        $this->post(route('logout'));

        $mail = Mail::sent(EmployeePortalInviteMail::class, fn ($m) => $m->hasTo('mutinta@zamsmart.co.zm'))->last();
        $this->assertNotNull($mail, 'The employee was not sent their portal login.');

        return $mail;
    }

    public function test_hr_created_employee_gets_generated_password_and_must_change_it_then_confirm(): void
    {
        $mail = $this->hrCreatesPortalLogin();

        $employee = User::where('email', 'mutinta@zamsmart.co.zm')->firstOrFail();
        $this->assertSame(User::ROLE_EMPLOYEE, $employee->role);
        $this->assertTrue($employee->must_change_password);
        $this->assertFalse($employee->hasVerifiedEmail());
        $this->assertGreaterThanOrEqual(12, strlen($mail->temporaryPassword));
        $this->assertFalse(Hash::check('password', $employee->password));
        $this->assertTrue(Hash::check($mail->temporaryPassword, $employee->password));
        $html = $mail->render();
        $this->assertStringContainsString($mail->temporaryPassword, $html);
        $this->assertStringContainsString('Confirm my email', $html);
        Mail::assertNotSent(VerifyEmailMail::class);

        // Signs in without confirming first: must choose a password before anything else.
        $this->post(route('login.post'), ['email' => 'mutinta@zamsmart.co.zm', 'password' => $mail->temporaryPassword])
            ->assertRedirect(route('password.change'));
        foreach (['portal.index', 'verification.notice', 'profile.show'] as $route) {
            $this->get(route($route))->assertRedirect(route('password.change'));
        }
        $this->get(route('password.change'))->assertOk()->assertSee('Choose your');

        $this->post(route('password.change.update'), ['password' => $mail->temporaryPassword, 'password_confirmation' => $mail->temporaryPassword])
            ->assertSessionHasErrors('password');
        $this->post(route('password.change.update'), ['password' => 'mutinta2027', 'password_confirmation' => 'mutinta2027'])
            ->assertRedirect(route('verification.notice'));
        $this->assertFalse($employee->fresh()->must_change_password);

        // Then the resend prompt, in case the original link expired.
        $this->get(route('portal.index'))->assertRedirect(route('verification.notice'));
        $this->get(route('verification.notice'))->assertOk()->assertSee('Resend confirmation email');
        $this->post(route('verification.send'))->assertSessionHas('success');
        $resent = Mail::sent(VerifyEmailMail::class, fn ($m) => $m->hasTo('mutinta@zamsmart.co.zm'))->last();
        $this->assertStringNotContainsString($mail->temporaryPassword, $resent->render());

        $this->get($resent->verifyUrl)->assertRedirect(route('portal.index'));
        $this->get(route('portal.index'))->assertOk();
    }

    public function test_employee_can_confirm_from_the_email_before_signing_in(): void
    {
        $mail = $this->hrCreatesPortalLogin();

        $this->get($mail->verifyUrl)->assertRedirect(route('login'));
        $this->assertTrue(User::where('email', 'mutinta@zamsmart.co.zm')->first()->hasVerifiedEmail());

        $this->post(route('login.post'), ['email' => 'mutinta@zamsmart.co.zm', 'password' => $mail->temporaryPassword])
            ->assertRedirect(route('password.change'));
        $this->post(route('password.change.update'), ['password' => 'mutinta2027', 'password_confirmation' => 'mutinta2027'])
            ->assertRedirect(route('portal.index'));
        $this->get(route('portal.index'))->assertOk();
    }

    public function test_expired_invite_link_still_lets_the_employee_sign_in_and_resend(): void
    {
        $mail = $this->hrCreatesPortalLogin();
        $this->travel(2)->hours();

        $this->get($mail->verifyUrl)->assertRedirect(route('login'))->assertSessionHasErrors('link');

        $this->post(route('login.post'), ['email' => 'mutinta@zamsmart.co.zm', 'password' => $mail->temporaryPassword])
            ->assertRedirect(route('password.change'));
        $this->post(route('password.change.update'), ['password' => 'mutinta2027', 'password_confirmation' => 'mutinta2027'])
            ->assertRedirect(route('verification.notice'));
        $this->post(route('verification.send'))->assertSessionHas('success');
        Mail::assertSent(VerifyEmailMail::class, fn ($m) => $m->hasTo('mutinta@zamsmart.co.zm'));
    }

    public function test_hr_can_resend_login_details_with_a_new_temporary_password(): void
    {
        $first = $this->hrCreatesPortalLogin();
        $admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        $employee = \App\Models\Employee::where('staff_no', 'EMP-150')->firstOrFail();

        $this->actingAs($admin)->get(route('employees.edit', $employee))
            ->assertOk()->assertSee('Resend login details')->assertSee('email not confirmed');

        $this->post(route('employees.resend-login', $employee))->assertSessionHas('success');
        $second = Mail::sent(EmployeePortalInviteMail::class, fn ($m) => $m->hasTo('mutinta@zamsmart.co.zm'))->last();
        $this->assertNotSame($first->temporaryPassword, $second->temporaryPassword);
        $this->assertNotNull($second->verifyUrl);
        $this->post(route('logout'));

        // Old password stops working; the new one works and must be changed.
        $this->post(route('login.post'), ['email' => 'mutinta@zamsmart.co.zm', 'password' => $first->temporaryPassword])->assertSessionHasErrors();
        $this->post(route('login.post'), ['email' => 'mutinta@zamsmart.co.zm', 'password' => $second->temporaryPassword])
            ->assertRedirect(route('password.change'));
        $this->post(route('password.change.update'), ['password' => 'mutinta2027', 'password_confirmation' => 'mutinta2027']);
        $this->get($second->verifyUrl)->assertRedirect(route('portal.index'));
        $this->post(route('logout'));

        // After they've confirmed and set a password, a resend works as an HR password reset, without a confirm link.
        $this->actingAs($admin)->post(route('employees.resend-login', $employee))->assertSessionHas('success');
        $third = Mail::sent(EmployeePortalInviteMail::class, fn ($m) => $m->hasTo('mutinta@zamsmart.co.zm'))->last();
        $this->assertNull($third->verifyUrl);
        $this->assertStringContainsString('Sign in', $third->render());
        $this->assertTrue($employee->user->fresh()->must_change_password);
    }

    public function test_resend_login_is_refused_without_a_portal_login_or_for_another_employer(): void
    {
        $admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        $noLogin = \App\Models\Employee::whereNull('user_id')->firstOrFail();

        $this->actingAs($admin)->post(route('employees.resend-login', $noLogin))->assertSessionHasErrors('portal');
        Mail::assertNotSent(EmployeePortalInviteMail::class);

        $other = CompanyProfile::create(['name' => 'Other Ltd', 'tpin' => '2222222222', 'status' => CompanyProfile::STATUS_APPROVED]);
        $otherEmployee = \App\Support\Tenant::run($other, fn () => \App\Models\Employee::create([
            'staff_no' => 'O-1', 'first_name' => 'Other', 'last_name' => 'Person', 'job_title' => 'Clerk',
            'hire_date' => '2026-01-01', 'status' => 'active', 'job_category' => 'general',
        ]));
        $this->post(route('employees.resend-login', $otherEmployee->id))->assertNotFound();
    }

    public function test_failed_email_leaves_the_password_unchanged(): void
    {
        $this->hrCreatesPortalLogin();
        $admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        $employee = \App\Models\Employee::where('staff_no', 'EMP-150')->firstOrFail();
        $before = $employee->user->password;

        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP down'));
        $this->actingAs($admin)->post(route('employees.resend-login', $employee))->assertSessionHasErrors('portal');
        $this->assertSame($before, $employee->user->fresh()->password);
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
        $this->get(route('settings.mail.preview', 'employee-portal-invite'))
            ->assertOk()->assertSee('Temporary password');
        $this->get(route('settings.index'))->assertOk()->assertSee('Email verification:');
    }
}
