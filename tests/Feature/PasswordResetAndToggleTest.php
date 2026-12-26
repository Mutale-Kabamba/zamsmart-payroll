<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetAndToggleTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_shows_forgot_password_link_and_toggle_script(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Forgot password?', false)
            ->assertSee(route('password.request'), false)
            ->assertSee('enhancePasswordInputs', false);
    }

    public function test_forgot_and_reset_password_flow_works(): void
    {
        Notification::fake();

        $user = User::create([
            'name' => 'Test User',
            'email' => 'reset@zamsmart.test',
            'password' => Hash::make('old-password'),
            'role' => User::ROLE_SUPER_ADMIN,
        ]);

        $this->get(route('password.request'))->assertOk();

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect()
            ->assertSessionHas('status');

        $token = Password::createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertSee('enhancePasswordInputs', false);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-strong-password',
            'password_confirmation' => 'new-strong-password',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('new-strong-password', $user->fresh()->password));
    }
}
