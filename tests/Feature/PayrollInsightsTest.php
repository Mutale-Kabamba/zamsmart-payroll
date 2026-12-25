<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\PayrollRun;
use App\Models\User;
use App\Services\Payroll\PayrollInsightsService;
use App\Support\Tenant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollInsightsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
    }

    private function draftRun(string $period): PayrollRun
    {
        $this->actingAs($this->admin)->post('/payroll', ['period' => $period]);

        return PayrollRun::where('period', $period)->where('sequence', 0)->firstOrFail();
    }

    public function test_first_run_has_no_comparison_and_page_shows_stepper(): void
    {
        $run = $this->draftRun('2026-10');
        Tenant::set($this->admin->company);
        $insights = app(PayrollInsightsService::class)->forRun($run);

        $this->assertNull($insights['previous']);
        $this->assertNull($insights['net']['change']);
        $this->assertSame($run->items()->count(), $insights['headcount']);

        $this->actingAs($this->admin)->get(route('payroll.show', $run))->assertOk()
            ->assertSee('Verify inputs')->assertSee('Resolve alerts')->assertSee('Approve &amp; lock', false)
            ->assertSee('aria-current="step"', false)->assertSee('first locked month');
    }

    public function test_compares_with_last_locked_run_and_names_movers(): void
    {
        $oct = $this->draftRun('2026-10');
        $this->actingAs($this->admin)->post(route('payroll.approve', $oct))->assertSessionHasNoErrors();

        Tenant::set($this->admin->company);
        $leaver = Employee::where('status', 'active')->orderBy('id')->firstOrFail();
        $leaver->update(['status' => 'terminated', 'termination_date' => '2026-10-31']);

        $nov = $this->draftRun('2026-11');
        $insights = app(PayrollInsightsService::class)->forRun($nov);

        $this->assertSame('2026-10', $insights['previous']->period);
        $this->assertContains($leaver->full_name, $insights['leavers']);
        $this->assertEqualsWithDelta((float) $nov->items()->sum('net_pay') - (float) $oct->items()->sum('net_pay'), $insights['net']['change'], 0.01);
        $this->assertTrue(collect($insights['notes'])->contains(fn ($n) => str_contains($n, 'no longer paid')));

        $this->actingAs($this->admin)->get(route('payroll.show', $nov))->assertOk()->assertSee('vs 2026-10')->assertSee('no longer paid');
    }

    public function test_blocker_count_and_jump_link(): void
    {
        $run = $this->draftRun('2026-10');
        $item = $run->items()->firstOrFail();
        Tenant::set($this->admin->company);
        $run->anomalyFlags()->create([
            'company_profile_id' => $run->company_profile_id, 'employee_id' => $item->employee_id,
            'payroll_item_id' => $item->id, 'code' => 'TEST', 'severity' => 'blocker', 'title' => 'Test blocker', 'message' => 'Test blocker',
        ]);

        $insights = app(PayrollInsightsService::class)->forRun($run->fresh());
        $this->assertSame(1, $insights['blockers']);
        $this->assertSame($item->id, $insights['first_blocker_item']);

        $this->actingAs($this->admin)->get(route('payroll.show', $run))->assertSee('#item-'.$item->id, false)->assertSee('1 blocking');
    }
}
