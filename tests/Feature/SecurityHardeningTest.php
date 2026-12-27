<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        RateLimiter::clear('login:admin@zamsmart.co.zm|127.0.0.1');
        RateLimiter::clear('login-ip:127.0.0.1');
    }

    public function test_login_locks_after_five_wrong_passwords_even_with_the_right_one(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.post'), ['email' => 'admin@zamsmart.co.zm', 'password' => 'wrong-'.$i])
                ->assertSessionHasErrors(['email' => 'Invalid email or password.']);
        }

        $this->post(route('login.post'), ['email' => 'admin@zamsmart.co.zm', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertStringContainsString('Too many sign-in attempts', session('errors')->first('email'));
    }

    public function test_a_successful_login_clears_earlier_failures(): void
    {
        for ($i = 0; $i < 4; $i++) {
            $this->post(route('login.post'), ['email' => 'admin@zamsmart.co.zm', 'password' => 'wrong']);
        }
        $this->post(route('login.post'), ['email' => 'admin@zamsmart.co.zm', 'password' => 'password'])->assertRedirect();
        $this->assertAuthenticated();
        $this->assertSame(0, RateLimiter::attempts('login:admin@zamsmart.co.zm|127.0.0.1'));
    }

    public function test_signed_in_pages_are_never_cached_but_public_pages_can_be(): void
    {
        $public = $this->get(route('home'));
        $this->assertStringNotContainsString('no-store', (string) $public->headers->get('Cache-Control'));

        $admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        $page = $this->actingAs($admin)->get(route('dashboard'));
        $page->assertOk();
        $this->assertStringContainsString('no-store', $page->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', $page->headers->get('Cache-Control'));
    }
}
