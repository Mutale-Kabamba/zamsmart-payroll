<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommandPaletteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function search(string $email, string $q)
    {
        return $this->actingAs(User::where('email', $email)->firstOrFail())->getJson(route('search', ['q' => $q]));
    }

    public function test_finds_employees_by_name_parts_staff_no_and_runs_by_month(): void
    {
        $employee = Employee::withoutGlobalScopes()->whereHas('user', fn ($u) => $u->where('email', 'mwansa@zamsmart.co.zm'))->firstOrFail();

        $byName = $this->search('admin@zamsmart.co.zm', $employee->first_name.' '.mb_substr($employee->last_name, 0, 3))->assertOk()->json('results');
        $this->assertContains($employee->full_name, array_column($byName, 'label'));

        $byStaffNo = $this->search('hr@zamsmart.co.zm', $employee->staff_no)->json('results');
        $this->assertSame(route('employees.edit', $employee), collect($byStaffNo)->firstWhere('group', 'Employees')['url']);

        $this->actingAs(User::where('email', 'admin@zamsmart.co.zm')->first())->post('/payroll', ['period' => '2026-11']);
        $runs = collect($this->search('admin@zamsmart.co.zm', 'nov 2026')->json('results'))->where('group', 'Payroll runs');
        $this->assertCount(1, $runs);

        $pages = collect($this->search('admin@zamsmart.co.zm', 'napsa')->json('results'))->pluck('label');
        $this->assertContains('Compliance centre', $pages);
    }

    public function test_results_stay_inside_the_employer_and_respect_roles(): void
    {
        $other = Employee::withoutGlobalScopes()->where('company_profile_id', '!=', User::where('email', 'admin@zamsmart.co.zm')->first()->company_profile_id)->first();
        if ($other) {
            $labels = array_column($this->search('admin@zamsmart.co.zm', $other->last_name)->json('results'), 'label');
            $this->assertNotContains($other->full_name, $labels);
        }

        $hrPages = collect($this->search('hr@zamsmart.co.zm', '')->json('results'))->pluck('label');
        $this->assertNotContains('Team', $hrPages);
        $this->assertNotContains('Settings', $hrPages);
        $this->assertContains('Team', collect($this->search('admin@zamsmart.co.zm', 'team')->json('results'))->pluck('label'));

        $this->search('mwansa@zamsmart.co.zm', 'a')->assertForbidden();
        $this->search('superadmin@zamsmart.co.zm', 'a')->assertStatus(403);
    }

    public function test_palette_renders_for_staff_only(): void
    {
        $this->actingAs(User::where('email', 'admin@zamsmart.co.zm')->first())->get(route('dashboard'))->assertSee('commandPalette(', false);
        $this->actingAs(User::where('email', 'mwansa@zamsmart.co.zm')->first())->get(route('portal.index'))->assertDontSee('commandPalette(', false);
    }
}
