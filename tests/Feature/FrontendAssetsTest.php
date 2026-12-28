<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\FrontendAssets;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendAssetsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    protected function tearDown(): void
    {
        FrontendAssets::$forceBuilt = null;
        parent::tearDown();
    }

    public function test_built_assets_replace_the_tailwind_and_alpine_cdns(): void
    {
        FrontendAssets::$forceBuilt = true;
        $this->withoutVite(); // no manifest needed; we only assert the CDNs are gone

        $page = $this->get(route('home'))->assertOk();
        $page->assertDontSee('cdn.tailwindcss.com', false);
        $this->assertStringNotContainsString('cdn.tailwindcss.com', $page->headers->get('Content-Security-Policy'));

        $admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        $this->actingAs($admin)->get(route('dashboard'))->assertOk()
            ->assertDontSee('cdn.tailwindcss.com', false)
            ->assertDontSee('alpinejs@', false)
            // Tenant palette reaches Tailwind through CSS variables (rgb channels).
            ->assertSee('--zs-navy-900: ', false)
            ->assertSee('--zs-font-sans: ', false);
    }

    public function test_pages_fall_back_to_the_cdn_when_the_build_is_missing(): void
    {
        FrontendAssets::$forceBuilt = false;

        $page = $this->get(route('home'))->assertOk()
            ->assertSee('https://cdn.tailwindcss.com', false)
            ->assertSee('tailwind.config', false)
            ->assertSee('--zs-navy-900', false);
        $this->assertStringContainsString('https://cdn.tailwindcss.com', $page->headers->get('Content-Security-Policy'));

        $admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        $this->actingAs($admin)->get(route('dashboard'))->assertOk()
            ->assertSee('alpinejs@3.14.9', false);
    }

    public function test_theme_file_keeps_the_zamsmart_defaults(): void
    {
        $colors = FrontendAssets::theme()['colors'];

        $this->assertSame('rgb(var(--zs-navy-900, 5 33 79) / <alpha-value>)', $colors['navy']['900']);
        $this->assertSame('rgb(var(--zs-accent, 74 168 255) / <alpha-value>)', $colors['accent']['DEFAULT']);
        $this->assertArrayHasKey('950', $colors['teal']);
    }
}
