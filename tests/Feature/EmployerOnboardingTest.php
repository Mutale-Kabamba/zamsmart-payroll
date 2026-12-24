<?php

namespace Tests\Feature;

use App\Mail\EmployerAwaitingVerificationMail;
use App\Mail\EmployerInvitedMail;
use App\Mail\EmployerStatusMail;
use App\Mail\VerifyEmailMail;
use App\Models\CompanyProfile;
use App\Models\DocumentRequirement;
use App\Models\PayComponent;
use App\Models\User;
use App\Support\Tenant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EmployerOnboardingTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Mail::fake();
        Storage::fake('local');
        $this->superAdmin = User::where('email', 'superadmin@zamsmart.co.zm')->firstOrFail();
    }

    private function signUpPayload(array $overrides = []): array
    {
        return array_replace_recursive([
            'company' => [
                'name' => 'Lusaka Fresh Foods Ltd', 'tpin' => '1234567890', 'pacra_number' => '120250001111',
                'napsa_employer_no' => 'NAP-1', 'nhima_employer_no' => 'NHI-1',
                'address' => 'Plot 5, Great East Road, Lusaka', 'phone' => '+260 977 000000', 'email' => 'hr@lusakafresh.example',
            ],
            'admin' => [
                'name' => 'Natasha Phiri', 'email' => 'natasha@lusakafresh.example',
                'password' => 'secret123', 'password_confirmation' => 'secret123',
            ],
            'documents' => [
                'pacra_certificate' => UploadedFile::fake()->create('pacra.pdf', 200, 'application/pdf'),
                'tpin_certificate' => UploadedFile::fake()->create('tpin.pdf', 200, 'application/pdf'),
            ],
            'accept_terms' => '1',
        ], $overrides);
    }

    /** Opens the confirmation link emailed to $email (the latest one sent). */
    private function confirmEmail(string $email)
    {
        $mail = Mail::sent(VerifyEmailMail::class, fn ($m) => $m->hasTo($email))->last();
        $this->assertNotNull($mail, "No verification email was sent to {$email}.");

        return $this->get($mail->verifyUrl);
    }

    private function signUp(): CompanyProfile
    {
        $this->post(route('register.store'), $this->signUpPayload())->assertRedirect(route('verification.notice'));
        $this->confirmEmail('natasha@lusakafresh.example')->assertRedirect(route('account.status'));
        $this->post(route('logout'));

        return CompanyProfile::where('name', 'Lusaka Fresh Foods Ltd')->firstOrFail();
    }

    public function test_employer_can_sign_up_and_waits_for_verification(): void
    {
        $this->post(route('register.store'), $this->signUpPayload())->assertRedirect(route('verification.notice'));

        $company = CompanyProfile::where('name', 'Lusaka Fresh Foods Ltd')->firstOrFail();
        $this->assertSame(CompanyProfile::STATUS_PENDING, $company->status);
        $this->assertCount(2, $company->verificationDocuments);
        foreach ($company->verificationDocuments as $doc) {
            $this->assertStringStartsWith("companies/{$company->id}/verification/", $doc->file_path);
            Storage::disk('local')->assertExists($doc->file_path);
        }

        $user = User::where('email', 'natasha@lusakafresh.example')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(User::ROLE_ADMIN, $user->role);
        $this->assertSame($company->id, $user->company_profile_id);

        $this->assertFalse($user->hasVerifiedEmail());

        // Until the email is confirmed: only the inbox page, and nothing goes to the Super Admin yet.
        Mail::assertSent(VerifyEmailMail::class, fn ($m) => $m->hasTo('natasha@lusakafresh.example'));
        Mail::assertNotSent(EmployerStatusMail::class);
        Mail::assertNotSent(EmployerAwaitingVerificationMail::class);
        $this->get(route('verification.notice'))->assertOk()->assertSee('natasha@lusakafresh.example');
        foreach (['account.status', 'dashboard', 'portal.index'] as $route) {
            $this->get(route($route))->assertRedirect(route('verification.notice'));
        }

        $this->confirmEmail('natasha@lusakafresh.example')->assertRedirect(route('account.status'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        Mail::assertSent(EmployerStatusMail::class, fn ($m) => $m->event === 'received' && $m->hasTo('natasha@lusakafresh.example'));
        Mail::assertSent(EmployerAwaitingVerificationMail::class, fn ($m) => $m->hasTo('superadmin@zamsmart.co.zm'));

        // Pending: status page only.
        $this->get(route('account.status'))->assertOk()->assertSee('verifying your company');
        foreach (['dashboard', 'employees.index', 'payroll.index', 'portal.index'] as $route) {
            $this->get(route($route))->assertRedirect(route('account.status'));
        }
    }

    public function test_sign_up_requires_documents_terms_and_valid_tpin(): void
    {
        $payload = $this->signUpPayload(['company' => ['tpin' => '123']]);
        unset($payload['documents'], $payload['accept_terms']);

        $this->post(route('register.store'), $payload)
            ->assertSessionHasErrors(['company.tpin', 'documents.pacra_certificate', 'documents.tpin_certificate', 'accept_terms']);
        $this->assertGuest();
        $this->assertFalse(CompanyProfile::where('name', 'Lusaka Fresh Foods Ltd')->exists());
    }

    public function test_super_admin_approves_employer_who_can_then_use_the_system(): void
    {
        $company = $this->signUp();

        $this->actingAs($this->superAdmin)->get(route('platform.employers.index'))->assertOk()->assertSee('Lusaka Fresh Foods Ltd');
        $this->get(route('platform.employers.show', $company))->assertOk()->assertSee('1234567890');
        $doc = $company->verificationDocuments->first();
        $this->get(route('platform.employers.document', [$company, $doc]))->assertOk();

        $this->post(route('platform.employers.approve', $company))->assertRedirect();

        $company->refresh();
        $this->assertSame(CompanyProfile::STATUS_APPROVED, $company->status);
        $this->assertSame($this->superAdmin->id, $company->verified_by);
        Mail::assertSent(EmployerStatusMail::class, fn ($m) => $m->event === 'approved');

        // Defaults seeded for the new employer only.
        Tenant::run($company, function () {
            $this->assertGreaterThan(0, PayComponent::count());
            $this->assertGreaterThan(0, DocumentRequirement::count());
        });

        $admin = User::where('email', 'natasha@lusakafresh.example')->firstOrFail();
        $this->actingAs($admin)->get(route('dashboard'))->assertOk();
        $this->get(route('employees.index'))->assertOk()->assertDontSee('Mwansa');
    }

    public function test_reject_requires_reason_and_employer_can_resubmit(): void
    {
        $company = $this->signUp();

        $this->actingAs($this->superAdmin)->post(route('platform.employers.reject', $company), [])->assertSessionHasErrors('reason');
        $this->post(route('platform.employers.reject', $company), ['reason' => 'TPIN on certificate does not match.'])->assertRedirect();
        $this->assertSame(CompanyProfile::STATUS_REJECTED, $company->fresh()->status);
        Mail::assertSent(EmployerStatusMail::class, fn ($m) => $m->event === 'rejected');

        $admin = User::where('email', 'natasha@lusakafresh.example')->firstOrFail();
        $this->actingAs($admin)->get(route('account.status'))->assertOk()->assertSee('TPIN on certificate does not match.');

        $this->post(route('account.resubmit'), [
            'company' => array_merge($this->signUpPayload()['company'], ['tpin' => '1234567891']),
            'documents' => ['tpin_certificate' => UploadedFile::fake()->create('tpin-new.pdf', 100, 'application/pdf')],
        ])->assertRedirect(route('account.status'));

        $company->refresh();
        $this->assertSame(CompanyProfile::STATUS_PENDING, $company->status);
        $this->assertSame('1234567891', $company->tpin);
        $this->assertCount(3, $company->verificationDocuments);
        Mail::assertSent(EmployerAwaitingVerificationMail::class, fn ($m) => $m->resubmitted);
    }

    public function test_suspended_employer_is_locked_out_until_reactivated(): void
    {
        $company = CompanyProfile::findOrFail(1);
        $admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        $employee = User::where('email', 'mwansa@zamsmart.co.zm')->firstOrFail();

        $this->actingAs($this->superAdmin)->post(route('platform.employers.suspend', $company), ['reason' => 'Unpaid subscription'])->assertRedirect();
        $this->assertSame(CompanyProfile::STATUS_SUSPENDED, $company->fresh()->status);

        $this->actingAs($admin)->get(route('dashboard'))->assertRedirect(route('account.status'));
        $this->get(route('account.status'))->assertSee('Unpaid subscription');
        $this->actingAs($employee)->get(route('portal.index'))->assertRedirect(route('account.status'));

        $this->actingAs($this->superAdmin)->post(route('platform.employers.reactivate', $company))->assertRedirect();
        $this->actingAs($admin->fresh())->get(route('dashboard'))->assertOk();
    }

    public function test_invalid_transitions_are_refused(): void
    {
        $approved = CompanyProfile::findOrFail(1);

        $this->actingAs($this->superAdmin)
            ->post(route('platform.employers.reject', $approved), ['reason' => 'x'])
            ->assertSessionHasErrors('status');
        $this->assertSame(CompanyProfile::STATUS_APPROVED, $approved->fresh()->status);
    }

    public function test_super_admin_registers_employer_and_admin_sets_password_from_invite(): void
    {
        $this->actingAs($this->superAdmin)->post(route('platform.employers.store'), [
            'company' => $this->signUpPayload()['company'],
            'admin' => ['name' => 'Natasha Phiri', 'email' => 'natasha@lusakafresh.example'],
        ])->assertRedirect();

        $company = CompanyProfile::where('name', 'Lusaka Fresh Foods Ltd')->firstOrFail();
        $this->assertSame(CompanyProfile::STATUS_APPROVED, $company->status);

        $inviteUrl = null;
        Mail::assertSent(EmployerInvitedMail::class, function ($m) use (&$inviteUrl) {
            $inviteUrl = $m->setPasswordUrl;

            return $m->hasTo('natasha@lusakafresh.example');
        });

        $this->post(route('logout'));
        $path = parse_url($inviteUrl, PHP_URL_PATH);
        parse_str((string) parse_url($inviteUrl, PHP_URL_QUERY), $query);
        $token = basename($path);

        $this->get($inviteUrl)->assertOk()->assertSee('natasha@lusakafresh.example');

        $this->post(route('password.set.store'), [
            'token' => 'wrong-token', 'email' => $query['email'], 'password' => 'newpass123', 'password_confirmation' => 'newpass123',
        ])->assertSessionHasErrors('email');

        $this->post(route('password.set.store'), [
            'token' => $token, 'email' => $query['email'], 'password' => 'newpass123', 'password_confirmation' => 'newpass123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->assertTrue(User::where('email', 'natasha@lusakafresh.example')->first()->hasVerifiedEmail(), 'Opening the emailed invite link confirms the address.');
        $this->post(route('logout'));
        $this->post(route('login.post'), ['email' => 'natasha@lusakafresh.example', 'password' => 'newpass123'])->assertRedirect(route('dashboard'));
    }

    public function test_only_super_admin_can_use_the_platform_console(): void
    {
        $admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();

        $this->actingAs($admin)->get(route('platform.employers.index'))->assertForbidden();
        $this->post(route('platform.employers.approve', 2))->assertForbidden();
        $this->get(route('platform.employers.index'))->assertForbidden();
    }

    public function test_create_super_admin_command(): void
    {
        $this->artisan('zamsmart:create-super-admin', ['--name' => 'Ops Lead', '--email' => 'ops@zamsmart.co.zm'])
            ->expectsQuestion('Password (min 8 characters, letters and numbers)', 'strongpass1')
            ->expectsQuestion('Confirm password', 'strongpass1')
            ->assertSuccessful();

        $user = User::where('email', 'ops@zamsmart.co.zm')->firstOrFail();
        $this->assertTrue($user->isSuperAdmin());
        $this->assertNull($user->company_profile_id);
        $this->assertTrue($user->hasVerifiedEmail());
    }

    public function test_create_super_admin_defaults_to_the_zamsmart_gmail_and_can_invite(): void
    {
        $this->artisan('zamsmart:create-super-admin', ['--invite' => true])->assertSuccessful();

        $user = User::where('email', 'zamsmartpayroll@gmail.com')->firstOrFail();
        $this->assertTrue($user->isSuperAdmin());
        $this->assertSame('ZamSmart Super Admin', $user->name);
        $this->assertFalse($user->hasVerifiedEmail());

        $url = null;
        Mail::assertSent(\App\Mail\SuperAdminInvitedMail::class, function ($m) use (&$url) {
            $url = $m->setPasswordUrl;

            return $m->hasTo('zamsmartpayroll@gmail.com');
        });
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        $this->get($url)->assertOk();
        $this->post(route('password.set.store'), [
            'token' => basename(parse_url($url, PHP_URL_PATH)), 'email' => $query['email'],
            'password' => 'platform2027', 'password_confirmation' => 'platform2027',
        ])->assertRedirect(route('platform.employers.index'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        // Running it again is safe: nothing new is created; --invite sends a fresh link.
        $this->artisan('zamsmart:create-super-admin')->expectsOutputToContain('already a Super Admin')->assertSuccessful();
        $this->artisan('zamsmart:create-super-admin', ['--invite' => true])->assertSuccessful();
        Mail::assertSent(\App\Mail\SuperAdminInvitedMail::class, 2);
        $this->assertSame(1, User::where('email', 'zamsmartpayroll@gmail.com')->count());

        // An employer's email can't become the Super Admin.
        $this->artisan('zamsmart:create-super-admin', ['--email' => 'admin@zamsmart.co.zm', '--invite' => true])->assertFailed();
    }
}
