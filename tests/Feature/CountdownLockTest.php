<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CountdownLockTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_non_countdown_pages_redirect_to_countdown_when_locked(): void
    {
        config(['zamsmart_policy.countdown_lock' => true]);

        $this->get('/')->assertOk()->assertSee('Launching 1 April 2027');
        $this->get('/countdown')->assertOk()->assertSee('Launching 1 April 2027');

        foreach ([
            '/features',
            '/pricing',
            '/how-it-works',
            '/compliance',
            '/publications',
            '/contact',
            '/contributors',
            '/preview-home',
            '/login',
            '/register',
            '/dashboard',
            '/platform',
            '/terms',
            '/privacy',
            '/sitemap.xml',
            '/llms.txt',
            '/verify',
        ] as $url) {
            $this->get($url)->assertRedirect(route('home'));
        }

        // Non-GET requests to non-countdown endpoints are blocked
        $this->post('/login', ['email' => 'a@b.com', 'password' => 'secret'])->assertForbidden();
        $this->post('/contact', ['name' => 'Test'])->assertForbidden();
    }

    public function test_authenticated_user_is_still_locked_to_countdown_when_enabled(): void
    {
        config(['zamsmart_policy.countdown_lock' => true]);

        $user = User::factory()->create();

        $this->actingAs($user)->get('/')->assertOk()->assertSee('Launching 1 April 2027');
        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('home'));
    }

    public function test_countdown_forms_still_work_when_locked(): void
    {
        Mail::fake();
        config(['zamsmart_policy.countdown_lock' => true]);

        $this->from('/')->post('/countdown/contribute', [
            'name' => 'Mwamba Banda',
            'email' => 'mwamba@example.com',
            'phone' => '+260977000111',
            'company' => 'HR Manager | Logistics',
            'message' => 'Department leave overlap warning is huge.',
        ])->assertRedirect('/')->assertSessionHas('success');

        $this->from('/')->post('/countdown/early-access', [
            'company_name' => 'Lusaka Logistics Ltd',
            'name' => 'Chanda Mulenga',
            'email' => 'chanda@lusakalogistics.co.zm',
            'phone' => '+260977222333',
            'staff_size' => '11-50',
            'industry' => 'Logistics',
            'current_method' => 'Excel / Spreadsheets',
        ])->assertRedirect('/')->assertSessionHas('success');

        $this->assertSame(2, Inquiry::count());
        $this->assertDatabaseHas('inquiries', ['topic' => 'Contribution', 'email' => 'mwamba@example.com']);
        $this->assertDatabaseHas('inquiries', ['topic' => 'Employer Onboarding', 'company' => 'Lusaka Logistics Ltd']);
    }
}
