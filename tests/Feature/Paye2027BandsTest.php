<?php

namespace Tests\Feature;

use App\Models\StatutoryRuleVersion;
use App\Models\User;
use App\Services\Payroll\PayrollCalculatorService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class Paye2027BandsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function rules(string $date): StatutoryRuleVersion
    {
        return StatutoryRuleVersion::activeForDate($date);
    }

    public function test_pay_date_selects_the_right_rule_version(): void
    {
        $this->assertSame('Zambia Statutory Rules 2025/2026', $this->rules('2026-12-31')->name);
        $this->assertSame('Zambia Statutory Rules 2027 (Proposed)', $this->rules('2027-01-01')->name);
    }

    public function test_2027_version_adds_39_5_percent_band_and_keeps_other_settings(): void
    {
        $old = $this->rules('2026-12-31');
        $new = $this->rules('2027-01-01');

        $this->assertSame(
            [['min' => 9200, 'max' => 37000, 'rate' => 0.37], ['min' => 37000, 'max' => null, 'rate' => 0.395]],
            array_slice($new->paye_bands, -2),
        );

        foreach (['napsa_employee_rate', 'napsa_insurable_ceiling', 'nhima_employee_rate', 'overtime_normal_multiplier', 'minimum_wages'] as $field) {
            $this->assertEquals($old->{$field}, $new->{$field}, "{$field} should carry over to 2027");
        }
    }

    public function test_paye_is_unchanged_up_to_k37000_and_higher_above_it(): void
    {
        $calc = app(PayrollCalculatorService::class);
        $bands2026 = $this->rules('2026-12-31')->paye_bands;
        $bands2027 = $this->rules('2027-01-01')->paye_bands;

        // At or below K37,000 nothing changes.
        foreach ([5100, 15000, 37000] as $taxable) {
            $this->assertSame($calc->calculatePaye($taxable, $bands2026), $calc->calculatePaye($taxable, $bands2027), "K{$taxable}");
        }

        // K15,000: 400 + 630 + 5,800 × 37% = 3,176
        $this->assertSame(3176.0, $calc->calculatePaye(15000, $bands2027));

        // K50,000: 400 + 630 + 27,800 × 37% + 13,000 × 39.5% = 16,451  (2026: 16,126)
        $this->assertSame(16126.0, $calc->calculatePaye(50000, $bands2026));
        $this->assertSame(16451.0, $calc->calculatePaye(50000, $bands2027));
    }

    public function test_super_admin_edits_rules_and_employers_see_them_read_only(): void
    {
        Carbon::setTestNow('2026-12-25');
        $superAdmin = User::where('email', 'superadmin@zamsmart.co.zm')->firstOrFail();
        $admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        $next = StatutoryRuleVersion::where('name', 'Zambia Statutory Rules 2027 (Proposed)')->firstOrFail();

        $this->actingAs($superAdmin)->get(route('platform.statutory-rules.index'))
            ->assertOk()
            ->assertSee('value="Zambia Statutory Rules 2025/2026"', false)
            ->assertSee('In force');

        $this->actingAs($superAdmin)->get(route('platform.statutory-rules.index', ['rule' => $next->id]))
            ->assertOk()
            ->assertSee('value="Zambia Statutory Rules 2027 (Proposed)"', false)
            ->assertSee('Upcoming');

        // Employers: read-only summary of the version in force, and no way to change it.
        $this->actingAs($admin)->get(route('settings.index'))
            ->assertOk()
            ->assertSee('Zambia Statutory Rules 2025/2026')
            ->assertSee('Read-only')
            ->assertDontSee('Update Statutory Rules');

        $this->actingAs($admin)->post(route('platform.statutory-rules.update', $next), ['name' => 'Hacked'])->assertForbidden();
        $this->assertSame('Zambia Statutory Rules 2027 (Proposed)', $next->fresh()->name);

        Carbon::setTestNow();
    }
}
