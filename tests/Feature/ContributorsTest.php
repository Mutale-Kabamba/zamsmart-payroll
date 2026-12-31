<?php

namespace Tests\Feature;

use App\Models\Contributor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContributorsTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_contributors_page_shows_waza_kamanga_and_cta(): void
    {
        $this->get(route('contributors.index'))
            ->assertOk()
            ->assertSee('Waza Kamanga')
            ->assertSee('Gemarcade / GemarPay')
            ->assertSee('Want to contribute?');
    }

    public function test_footer_contains_contributors_button_below_legal(): void
    {
        $this->get(route('features'))
            ->assertOk()
            ->assertSee('Data Processing Agreement')
            ->assertSee(route('contributors.index'));
    }

    public function test_super_admin_can_manage_contributors(): void
    {
        $owner = User::create([
            'name' => 'Super Admin',
            'email' => 'owner@zamsmart.zm',
            'password' => bcrypt('password'),
            'role' => User::ROLE_SUPER_ADMIN,
        ]);
        $owner->forceFill(['email_verified_at' => now()])->save();

        $this->actingAs($owner)->get(route('platform.contributors.index'))->assertOk()->assertSee('Waza Kamanga');

        $this->actingAs($owner)->post(route('platform.contributors.store'), [
            'name' => 'Test Adviser',
            'role_title' => 'Tax Consultant',
            'organization' => 'Lusaka Tax Co',
            'category' => 'tax_legal',
            'is_active' => '1',
            'is_featured' => '0',
        ])->assertRedirect(route('platform.contributors.index'));

        $c = Contributor::where('name', 'Test Adviser')->firstOrFail();
        $this->actingAs($owner)->post(route('platform.contributors.toggle', $c), ['field' => 'is_featured'])->assertRedirect();
        $this->assertTrue($c->fresh()->is_featured);

        $this->actingAs($owner)->delete(route('platform.contributors.destroy', $c))->assertRedirect();
        $this->assertDatabaseMissing('contributors', ['id' => $c->id]);
    }

    public function test_countdown_page_renders_and_accepts_contribution_submission(): void
    {
        $this->get(route('countdown'))
            ->assertOk()
            ->assertSee('4 March 2027')
            ->assertSee('Add to the Build')
            ->assertSee('Waza Kamanga');

        $this->post(route('countdown.contribute'), [
            'name' => 'Mwansa Phiri',
            'email' => 'mwansa@example.zm',
            'phone' => '0971234567',
            'company' => 'HR Manager | Test Co',
            'message' => 'Add shift allowance templates for mining companies.',
        ])->assertRedirect();

        $this->assertDatabaseHas('inquiries', [
            'email' => 'mwansa@example.zm',
            'topic' => 'Contribution',
        ]);

        $this->post(route('countdown.early-access'), [
            'company_name' => 'Copperbelt Logistics Ltd',
            'name' => 'Mutale Banda',
            'email' => 'mutale@copperbelt.zm',
            'phone' => '0977112233',
            'staff_size' => '11-50',
            'industry' => 'Logistics',
            'current_method' => 'Excel / Spreadsheets',
        ])->assertRedirect();

        $this->assertDatabaseHas('inquiries', [
            'email' => 'mutale@copperbelt.zm',
            'company' => 'Copperbelt Logistics Ltd',
            'topic' => 'Employer Onboarding',
        ]);
    }
}
