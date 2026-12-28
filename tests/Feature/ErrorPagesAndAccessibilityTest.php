<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ErrorPagesAndAccessibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_pages_get_the_branded_404(): void
    {
        $this->get('/this-page-does-not-exist')
            ->assertNotFound()
            ->assertSee('Page not found')
            ->assertSee('Go to homepage')
            ->assertSee('noindex', false)
            ->assertDontSee('Not Found</div>', false);
    }

    public function test_wrong_method_gets_the_branded_405(): void
    {
        $this->get('/webhooks/lenco')
            ->assertStatus(405)
            ->assertSee('This page can&#039;t be opened that way', false);
    }

    public function test_403_shows_the_user_facing_reason(): void
    {
        Route::get('/_test/forbidden', fn () => abort(403, 'Please confirm your email address first.'));

        $this->get('/_test/forbidden')
            ->assertForbidden()
            ->assertSee('Please confirm your email address first.');
    }

    public function test_500_never_leaks_exception_details(): void
    {
        config(['app.debug' => false]);
        Route::get('/_test/boom', fn () => throw new \RuntimeException('secret-db-password-in-message'));

        $this->get('/_test/boom')
            ->assertStatus(500)
            ->assertSee('Something went wrong on our side')
            ->assertDontSee('secret-db-password-in-message')
            ->assertDontSee('RuntimeException');
    }

    public function test_every_layout_has_a_skip_link_to_the_content(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach ([route('home'), route('pricing'), route('login')] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('href="#content"', false)
                ->assertSee('id="content"', false);
        }

        $admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        $this->actingAs($admin)->get(route('dashboard'))->assertOk()
            ->assertSee('Skip to main content')
            ->assertSee('<main id="content"', false);
    }

    public function test_marketing_auth_and_platform_layouts_opt_into_accessible_accent_text(): void
    {
        $this->get(route('home'))->assertSee('class="zs-ink', false);
        $this->get(route('login'))->assertSee('class="zs-ink', false);
        $this->assertStringContainsString('--zs-accent-ink', file_get_contents(resource_path('css/app.css')));
        $this->assertStringContainsString('--zs-accent-ink', json_encode(\App\Support\FrontendAssets::theme()));
    }
}
