<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\MailTestService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class MailConfigurationTest extends TestCase
{
    use RefreshDatabase;

    /** Platform email delivery lives in the Super Admin console (employers set their own sender in Settings → Email sender). */
    private function superAdmin(): User
    {
        $this->seed(DatabaseSeeder::class);

        return User::where('email', 'superadmin@zamsmart.co.zm')->firstOrFail();
    }

    public function test_settings_page_shows_gmail_status_without_exposing_password(): void
    {
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => 'smtp.gmail.com',
            'mail.mailers.smtp.port' => 587,
            'mail.mailers.smtp.username' => 'payroll.sender@gmail.com',
            'mail.mailers.smtp.password' => 'abcd efgh ijkl mnop',
        ]);

        $this->actingAs($this->superAdmin())
            ->get(route('platform.email.index'))
            ->assertOk()
            ->assertSee('Gmail (SMTP)')
            ->assertSee('smtp.gmail.com:587')
            ->assertSee('payroll.sender@gmail.com')
            ->assertSee('Configured')
            ->assertDontSee('abcd efgh ijkl mnop');
    }

    public function test_smtp_without_credentials_is_reported_incomplete(): void
    {
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => 'smtp.gmail.com',
            'mail.mailers.smtp.username' => null,
            'mail.mailers.smtp.password' => null,
        ]);

        $status = app(MailTestService::class)->status();

        $this->assertTrue($status['is_gmail']);
        $this->assertFalse($status['is_configured']);
    }

    public function test_super_admin_can_send_a_test_email(): void
    {
        Event::fake([MessageSent::class]);

        $this->actingAs($this->superAdmin())
            ->post(route('platform.email.test'), ['test_email' => 'hr@example.com'])
            ->assertRedirect()
            ->assertSessionHas('success');

        Event::assertDispatched(MessageSent::class, fn (MessageSent $e) => array_key_exists('hr@example.com', $e->message->getTo() ? collect($e->message->getTo())->mapWithKeys(fn ($a) => [$a->getAddress() => true])->all() : []));
    }

    public function test_mail_test_command_sends_and_validates_address(): void
    {
        $this->artisan('mail:test', ['to' => 'not-an-email'])->assertExitCode(2);
        $this->artisan('mail:test', ['to' => 'hr@example.com'])->assertSuccessful();
    }
}
