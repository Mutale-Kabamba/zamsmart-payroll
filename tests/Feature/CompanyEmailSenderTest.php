<?php

namespace Tests\Feature;

use App\Http\Controllers\EmailSenderController;
use App\Mail\CompanyAccessGrantedMail;
use App\Mail\VerifyEmailMail;
use App\Models\ActivityLog;
use App\Models\CompanyMailSetting;
use App\Models\CompanyProfile;
use App\Models\User;
use App\Services\PlanGateService;
use App\Support\Tenant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class CompanyEmailSenderTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private CompanyProfile $company;

    /** What reached the employer's own server, and the configs it was built with. */
    private array $ownServerMessages = [];

    private array $builtConfigs = [];

    private bool $ownServerFails = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        config(['mail.default' => 'array', 'mail.from.address' => 'noreply@zamsmart.test', 'mail.from.name' => 'ZamSmart Payroll']);

        $this->admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        $this->company = $this->admin->company;
        $this->company->forceFill(['email' => 'office@zamsmart.co.zm'])->save();

        // Stand-in for the employer's SMTP server.
        Mail::extend('smtp', function (array $config) {
            $this->builtConfigs[] = $config;

            return new class($this) extends AbstractTransport
            {
                public function __construct(private readonly CompanyEmailSenderTest $test)
                {
                    parent::__construct();
                }

                protected function doSend(SentMessage $message): void
                {
                    $this->test->receivedOnOwnServer($message);
                }

                public function __toString(): string
                {
                    return 'fake-smtp';
                }
            };
        });
    }

    public function receivedOnOwnServer(SentMessage $message): void
    {
        if ($this->ownServerFails) {
            throw new TransportException('Connection could not be established with host "smtp.acme.test"');
        }

        $this->ownServerMessages[] = $message->getOriginalMessage();
    }

    /** @return array<int, Email> */
    private function platformMessages(): array
    {
        return collect(app('mail.manager')->mailer('array')->getSymfonyTransport()->messages())
            ->map(fn (SentMessage $m) => $m->getOriginalMessage())->all();
    }

    private function sendEmployerMail(string $to = 'staff@example.com'): void
    {
        Tenant::run($this->company, fn () => Mail::to($to)->send(
            new CompanyAccessGrantedMail($this->admin, $this->admin, $this->company->name, 'HR')
        ));
    }

    private function ownServer(array $overrides = []): CompanyMailSetting
    {
        return Tenant::run($this->company, fn () => CompanyMailSetting::create(array_merge([
            'mode' => 'smtp', 'from_name' => 'Acme Payroll', 'from_address' => 'payroll@acme.co.zm',
            'smtp_host' => '8.8.8.8', 'smtp_port' => 587, 'smtp_encryption' => 'tls',
            'smtp_username' => 'payroll@acme.co.zm', 'smtp_password' => 'super-secret-pw',
            'verified_at' => now(),
        ], $overrides)));
    }

    public function test_without_settings_mail_shows_the_company_name_via_zamsmart_and_replies_to_the_company(): void
    {
        $this->sendEmployerMail();

        $email = collect($this->platformMessages())->last();
        $this->assertSame('noreply@zamsmart.test', $email->getFrom()[0]->getAddress());
        $this->assertSame($this->company->name.' via ZamSmart', $email->getFrom()[0]->getName());
        $this->assertSame('office@zamsmart.co.zm', $email->getReplyTo()[0]->getAddress());
    }

    public function test_custom_name_and_reply_to_apply_but_platform_mail_is_unchanged(): void
    {
        Tenant::run($this->company, fn () => CompanyMailSetting::create(['from_name' => 'Acme HR', 'reply_to_address' => 'hr@acme.co.zm', 'reply_to_name' => 'HR Team']));

        $this->sendEmployerMail();
        $email = collect($this->platformMessages())->last();
        $this->assertSame('Acme HR via ZamSmart', $email->getFrom()[0]->getName());
        $this->assertSame('hr@acme.co.zm', $email->getReplyTo()[0]->getAddress());
        $this->assertSame('HR Team', $email->getReplyTo()[0]->getName());

        Tenant::run($this->company, fn () => Mail::to('x@example.com')->send(new VerifyEmailMail($this->admin, 'https://example.com/verify', '1 hour')));
        $platform = collect($this->platformMessages())->last();
        $this->assertSame('ZamSmart Payroll', $platform->getFrom()[0]->getName());
        $this->assertEmpty($platform->getReplyTo());
    }

    public function test_verified_own_server_sends_from_the_company_address(): void
    {
        $this->ownServer();
        $this->sendEmployerMail();

        $this->assertCount(1, $this->ownServerMessages);
        $this->assertSame('payroll@acme.co.zm', $this->ownServerMessages[0]->getFrom()[0]->getAddress());
        $this->assertSame('Acme Payroll', $this->ownServerMessages[0]->getFrom()[0]->getName());
        $this->assertSame('8.8.8.8', end($this->builtConfigs)['host']);
        $this->assertSame('super-secret-pw', end($this->builtConfigs)['password']);
        $this->assertCount(0, $this->platformMessages());
    }

    public function test_unverified_server_or_missing_plan_feature_falls_back_to_zamsmart(): void
    {
        $setting = $this->ownServer(['verified_at' => null]);
        $this->sendEmployerMail();
        $this->assertCount(0, $this->ownServerMessages);
        $this->assertSame('Acme Payroll via ZamSmart', collect($this->platformMessages())->last()->getFrom()[0]->getName());

        $setting->forceFill(['verified_at' => now()])->saveQuietly();
        $this->partialMock(PlanGateService::class, fn ($m) => $m->shouldReceive('hasFeature')->andReturnUsing(fn ($c, $f) => $f !== 'custom_email_sender'));
        $this->sendEmployerMail();
        $this->assertCount(0, $this->ownServerMessages);
        $this->assertCount(2, $this->platformMessages());
    }

    public function test_a_failing_own_server_falls_back_and_admins_are_told_once_after_three_failures(): void
    {
        $setting = $this->ownServer();
        $this->ownServerFails = true;

        for ($i = 1; $i <= 4; $i++) {
            $this->sendEmployerMail("staff{$i}@example.com");
        }

        $setting->refresh();
        $this->assertSame(CompanyMailSetting::MAX_FAILURES, $setting->consecutive_failures);
        $this->assertStringContainsString('Connection could not be established', $setting->last_error);

        $messages = collect($this->platformMessages());
        // Every email still arrived, through ZamSmart, with the branded name.
        foreach (range(1, 4) as $i) {
            $this->assertTrue($messages->contains(fn (Email $e) => $e->getTo()[0]->getAddress() === "staff{$i}@example.com"
                && $e->getFrom()[0]->getName() === 'Acme Payroll via ZamSmart'));
        }
        // The 4th email skipped the paused server; admins were warned exactly once.
        $warnings = $messages->filter(fn (Email $e) => str_contains((string) $e->getSubject(), "isn't accepting"));
        $this->assertCount($this->company->admins()->count(), $warnings);

        // A successful test resets it (done via the settings page below); a later success also clears the counter.
        $this->ownServerFails = false;
        $setting->forceFill(['consecutive_failures' => 1])->saveQuietly();
        $this->sendEmployerMail();
        $this->assertSame(0, $setting->fresh()->consecutive_failures);
    }

    public function test_queued_mail_keeps_the_company_sender_on_the_worker(): void
    {
        Tenant::run($this->company, fn () => CompanyMailSetting::create(['from_name' => 'Acme HR']));
        config(['queue.default' => 'database']);

        // Queued while the employer is active...
        Tenant::run($this->company, fn () => Mail::to('emp@example.com')->queue(
            new CompanyAccessGrantedMail($this->admin, $this->admin, $this->company->name, 'HR')
        ));
        $this->assertCount(0, $this->platformMessages());

        // ...sent later by the worker with no tenant set.
        $this->assertNull(Tenant::company());
        $this->artisan('queue:work', ['connection' => 'database', '--once' => true, '--stop-when-empty' => true]);

        $email = collect($this->platformMessages())->last();
        $this->assertNotNull($email);
        $this->assertSame('Acme HR via ZamSmart', $email->getFrom()[0]->getName());
        $this->assertSame('office@zamsmart.co.zm', $email->getReplyTo()[0]->getAddress());
    }

    public function test_settings_page_saves_and_hides_the_password(): void
    {
        $this->actingAs($this->admin)->get(route('settings.email.index'))->assertOk()->assertSee('Email Sender')->assertSee('via ZamSmart');

        $this->actingAs($this->admin)->post(route('settings.email.update'), [
            'mode' => 'smtp', 'from_name' => 'Acme Payroll', 'from_address' => 'payroll@acme.co.zm',
            'smtp_host' => '8.8.8.8', 'smtp_port' => 587, 'smtp_encryption' => 'tls',
            'smtp_username' => 'payroll@acme.co.zm', 'smtp_password' => 'super-secret-pw',
        ])->assertRedirect(route('settings.email.index'))->assertSessionHasNoErrors();

        $setting = CompanyMailSetting::withoutGlobalScopes()->where('company_profile_id', $this->company->id)->firstOrFail();
        $this->assertSame('super-secret-pw', $setting->smtp_password);
        $this->assertNotSame('super-secret-pw', $setting->getRawOriginal('smtp_password'));
        $this->assertNull($setting->verified_at);

        // Blank password keeps the saved one; the page never shows it.
        $this->actingAs($this->admin)->post(route('settings.email.update'), [
            'mode' => 'smtp', 'from_address' => 'payroll@acme.co.zm', 'smtp_host' => '8.8.8.8', 'smtp_port' => 587, 'smtp_encryption' => 'tls', 'smtp_password' => '',
        ])->assertSessionHasNoErrors();
        $this->assertSame('super-secret-pw', $setting->fresh()->smtp_password);
        $this->actingAs($this->admin)->get(route('settings.email.index'))->assertOk()->assertDontSee('super-secret-pw')->assertSee('saved');

        // Test send verifies it.
        $this->actingAs($this->admin)->post(route('settings.email.test'))->assertSessionHas('success');
        $this->assertNotNull($setting->fresh()->verified_at);
        $this->assertSame($this->admin->email, $this->ownServerMessages[0]->getTo()[0]->getAddress());

        // Changing the server means testing again.
        $this->actingAs($this->admin)->post(route('settings.email.update'), [
            'mode' => 'smtp', 'from_address' => 'payroll@acme.co.zm', 'smtp_host' => '1.1.1.1', 'smtp_port' => 587, 'smtp_encryption' => 'tls',
        ])->assertSessionHasNoErrors();
        $this->assertNull($setting->fresh()->verified_at);

        $this->assertFalse(ActivityLog::query()->withoutGlobalScopes()->where('description', 'like', '%super-secret%')->exists());
    }

    public function test_failed_test_send_shows_a_readable_error(): void
    {
        $this->ownServer(['verified_at' => null]);
        $this->ownServerFails = true;

        $this->actingAs($this->admin)->post(route('settings.email.test'))->assertSessionHas('error', fn ($m) => str_contains($m, 'couldn\'t connect'));
        $this->assertNull(CompanyMailSetting::withoutGlobalScopes()->first()->verified_at);
    }

    public function test_private_hosts_and_odd_ports_are_rejected(): void
    {
        foreach (['127.0.0.1', 'localhost', '10.0.0.5', '192.168.1.10', '169.254.169.254', 'mail.internal'] as $host) {
            $this->actingAs($this->admin)->post(route('settings.email.update'), [
                'mode' => 'smtp', 'from_address' => 'payroll@acme.co.zm', 'smtp_host' => $host, 'smtp_port' => 587, 'smtp_encryption' => 'tls',
            ])->assertSessionHasErrors('smtp_host');
        }

        $this->actingAs($this->admin)->post(route('settings.email.update'), [
            'mode' => 'smtp', 'from_address' => 'payroll@acme.co.zm', 'smtp_host' => '8.8.8.8', 'smtp_port' => 3306, 'smtp_encryption' => 'tls',
        ])->assertSessionHasErrors('smtp_port');

        $this->assertNull(EmailSenderController::hostProblem('8.8.8.8'));
        $this->assertFalse(CompanyMailSetting::withoutGlobalScopes()->exists());
    }

    public function test_own_server_needs_the_plan_and_settings_need_manage_settings(): void
    {
        $this->partialMock(PlanGateService::class, fn ($m) => $m->shouldReceive('hasFeature')->andReturnUsing(fn ($c, $f) => $f !== 'custom_email_sender'));

        $this->actingAs($this->admin)->get(route('settings.email.index'))->assertOk()->assertSee('Enterprise')->assertDontSee('SMTP host');
        $this->actingAs($this->admin)->post(route('settings.email.update'), [
            'mode' => 'smtp', 'from_address' => 'payroll@acme.co.zm', 'smtp_host' => '8.8.8.8', 'smtp_port' => 587, 'smtp_encryption' => 'tls',
        ])->assertSessionHasErrors('mode');

        // Name and reply-to still work on any plan.
        $this->actingAs($this->admin)->post(route('settings.email.update'), ['mode' => 'platform', 'from_name' => 'Acme HR'])->assertSessionHasNoErrors();

        $hr = User::where('email', 'hr@zamsmart.co.zm')->firstOrFail();
        $this->actingAs($hr)->get(route('settings.email.index'))->assertForbidden();
        $this->actingAs($hr)->post(route('settings.email.update'), ['mode' => 'platform'])->assertForbidden();
    }

    public function test_another_employers_settings_are_never_used_or_shown(): void
    {
        $this->ownServer(['from_name' => 'Acme Secret Sender']);
        $other = CompanyProfile::where('id', '!=', $this->company->id)->first() ?? CompanyProfile::create(['name' => 'Other Ltd']);
        $other->forceFill(['status' => CompanyProfile::STATUS_APPROVED])->save();
        $otherAdmin = User::create(['name' => 'Other Admin', 'email' => 'other-admin@example.com', 'password' => 'password', 'role' => User::ROLE_ADMIN, 'company_profile_id' => $other->id]);
        $otherAdmin->forceFill(['email_verified_at' => now()])->save();

        $this->actingAs($otherAdmin)->get(route('settings.email.index'))->assertOk()->assertDontSee('Acme Secret Sender')->assertDontSee('payroll@acme.co.zm');
    }
}
