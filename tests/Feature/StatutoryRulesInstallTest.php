<?php

namespace Tests\Feature;

use App\Models\StatutoryRuleVersion;
use App\Models\User;
use Database\Seeders\StatutoryRulesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** A live server never runs the demo seeder; the rule sets must still be installable. */
class StatutoryRulesInstallTest extends TestCase
{
    use RefreshDatabase;

    private function superAdmin(): User
    {
        $user = User::create(['name' => 'Ops', 'email' => 'ops@zamsmart.example', 'password' => 'secret123', 'role' => User::ROLE_SUPER_ADMIN]);
        $user->markEmailAsVerified();

        return $user;
    }

    public function test_migrations_install_the_default_rules_on_a_fresh_database(): void
    {
        // RefreshDatabase ran every migration on an empty database, as `migrate --force` does on a new live server.
        $this->assertEqualsCanonicalizing(
            [StatutoryRulesSeeder::RULES_2026, StatutoryRulesSeeder::RULES_2027],
            StatutoryRuleVersion::pluck('name')->all(),
        );
        $this->assertSame(StatutoryRulesSeeder::RULES_2026, StatutoryRuleVersion::activeForDate('2026-12-25')->name);
        $this->assertSame(StatutoryRulesSeeder::RULES_2027, StatutoryRuleVersion::activeForDate('2027-01-25')->name);
        $this->assertEquals(0.395, collect(StatutoryRuleVersion::activeForDate('2027-01-25')->paye_bands)->last()['rate']);
    }

    public function test_super_admin_can_install_defaults_from_the_empty_page(): void
    {
        StatutoryRuleVersion::query()->delete();
        $admin = $this->superAdmin();

        $this->actingAs($admin)->get(route('platform.statutory-rules.index'))
            ->assertOk()->assertSee('Install default Zambian rule sets');

        $this->post(route('platform.statutory-rules.install-defaults'))
            ->assertRedirect(route('platform.statutory-rules.index'))->assertSessionHas('success');
        $this->assertSame(2, StatutoryRuleVersion::count());
        $this->get(route('platform.statutory-rules.index'))->assertOk()->assertDontSee('Install default Zambian rule sets');
    }

    public function test_installing_again_never_overwrites_edited_rates(): void
    {
        StatutoryRuleVersion::where('name', StatutoryRulesSeeder::RULES_2026)->update(['napsa_insurable_ceiling' => 40000]);

        $this->assertSame(0, (new StatutoryRulesSeeder)->run());
        $this->assertEquals(40000, StatutoryRuleVersion::where('name', StatutoryRulesSeeder::RULES_2026)->value('napsa_insurable_ceiling'));
    }

    public function test_employer_admins_cannot_install_rules(): void
    {
        $company = \App\Models\CompanyProfile::create(['name' => 'X Ltd', 'tpin' => '3333333333', 'status' => 'approved']);
        $admin = User::create(['name' => 'A', 'email' => 'a@x.example', 'password' => 'secret123', 'role' => User::ROLE_ADMIN, 'company_profile_id' => $company->id]);
        $admin->markEmailAsVerified();

        $this->actingAs($admin)->post(route('platform.statutory-rules.install-defaults'))->assertForbidden();
    }
}
