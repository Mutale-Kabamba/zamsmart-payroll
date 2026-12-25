<?php

namespace Tests\Feature;

use App\Models\DocumentRequirement;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentRequirementToggleTest extends TestCase
{
    use RefreshDatabase;

    public function test_toggles_save_in_place_and_still_work_without_javascript(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        $this->actingAs($admin);
        $req = DocumentRequirement::where('company_profile_id', $admin->company_profile_id)->firstOrFail();
        $required = (bool) $req->is_required;
        $expiry = (bool) $req->has_expiry;

        $this->patchJson(route('settings.document-requirements.update', $req), ['toggle_required' => 1])
            ->assertOk()->assertJson(['is_required' => ! $required, 'has_expiry' => $expiry, 'is_active' => true]);

        $this->patchJson(route('settings.document-requirements.update', $req), ['toggle_expiry' => 1])
            ->assertOk()->assertJson(['is_required' => ! $required, 'has_expiry' => ! $expiry]);

        $this->patchJson(route('settings.document-requirements.toggle', $req))
            ->assertOk()->assertJson(['is_active' => false]);

        $req->refresh();
        $this->assertSame(! $required, (bool) $req->is_required);
        $this->assertSame(! $expiry, (bool) $req->has_expiry);
        $this->assertFalse((bool) $req->is_active);

        // Plain form post (no JavaScript) still redirects back with a message.
        $this->from(route('settings.index'))->patch(route('settings.document-requirements.toggle', $req))
            ->assertRedirect(route('settings.index'))->assertSessionHas('success');

        $this->get(route('settings.index'))->assertOk()->assertSee('docRequirement(', false);
    }

    public function test_employee_cannot_toggle(): void
    {
        $this->seed(DatabaseSeeder::class);
        $employee = User::where('email', 'mwansa@zamsmart.co.zm')->firstOrFail();
        $req = DocumentRequirement::where('company_profile_id', $employee->company_profile_id)->firstOrFail();

        $this->actingAs($employee)->patchJson(route('settings.document-requirements.toggle', $req))->assertStatus(403);
        $this->assertTrue((bool) $req->fresh()->is_active);
    }
}
