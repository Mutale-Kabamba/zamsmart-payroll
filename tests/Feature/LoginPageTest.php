<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders_with_link_to_employer_sign_up(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('register'))
            ->assertSee(route('home'));
    }

    public function test_each_role_lands_in_the_right_place_after_sign_in(): void
    {
        $this->seed(DatabaseSeeder::class);

        $cases = [
            'admin@zamsmart.co.zm' => route('dashboard'),
            'mwansa@zamsmart.co.zm' => route('portal.index'),
            'superadmin@zamsmart.co.zm' => route('platform.employers.index'),
            'owner@kafuevalley.example' => route('account.status'), // pending employer
        ];

        foreach ($cases as $email => $expected) {
            $this->post(route('login.post'), ['email' => $email, 'password' => 'password', 'remember' => '1'])
                ->assertRedirect($expected);
            $this->assertAuthenticated();
            $this->post(route('logout'));
        }
    }
}
