<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketingPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_render_with_shared_navigation(): void
    {
        foreach (['home', 'features', 'how-it-works', 'compliance'] as $route) {
            $this->get(route($route))
                ->assertOk()
                ->assertSee(route('features'))
                ->assertSee(route('how-it-works'))
                ->assertSee(route('compliance'))
                ->assertSee(route('login'));
        }
    }

    public function test_compliance_page_shows_active_statutory_rates(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->travelTo('2026-12-25');

        $this->get(route('compliance'))
            ->assertOk()
            ->assertSee('Zambia Statutory Rules 2025/2026')
            ->assertSee('K 37,236.00')
            ->assertSee('K 1,861.80')
            ->assertSee('37%');

        $this->travelTo('2027-01-15');

        $this->get(route('compliance'))
            ->assertOk()
            ->assertSee('Zambia Statutory Rules 2027 (Proposed)')
            ->assertSee('39.5%');
    }

    public function test_compliance_page_handles_missing_rule_set(): void
    {
        \App\Models\StatutoryRuleVersion::query()->delete();

        $this->get(route('compliance'))
            ->assertOk()
            ->assertSee('No statutory rule set is configured yet');
    }

    public function test_signed_in_users_are_sent_from_home_to_their_area(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        $this->actingAs($admin)->get(route('home'))->assertRedirect(route('dashboard'));
    }
}
