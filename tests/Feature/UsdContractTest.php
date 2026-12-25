<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\PayrollRun;
use App\Models\User;
use App\Services\Payroll\PayrollCalculatorService;
use App\Services\Payroll\PayslipPdfService;
use App\Support\Tenant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UsdContractTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        Tenant::set($this->admin->company);
        $this->employee = Employee::where('status', 'active')->whereHas('activeContract')->orderBy('id')->firstOrFail();
        $this->employee->activeContract->update([
            'currency' => 'USD', 'basic_salary' => 1000, 'housing_allowance' => 200, 'transport_allowance' => 0,
            'recurring_earnings' => [], 'recurring_deductions' => [],
        ]);
    }

    protected function tearDown(): void
    {
        Tenant::forget();
        parent::tearDown();
    }

    private function item(PayrollRun $run)
    {
        return $run->items()->where('employee_id', $this->employee->id)->with('lines')->firstOrFail();
    }

    public function test_a_run_with_usd_contracts_needs_an_exchange_rate(): void
    {
        $this->actingAs($this->admin)->get(route('payroll.index'))->assertSee('K per USD');
        $this->actingAs($this->admin)->post('/payroll', ['period' => '2026-11'])->assertSessionHasErrors('period');
        $this->assertSame(0, PayrollRun::count());
    }

    public function test_usd_pay_is_converted_and_taxed_in_kwacha(): void
    {
        $this->actingAs($this->admin)->post('/payroll', ['period' => '2026-11', 'exchange_rate' => 25])->assertSessionHasNoErrors();
        $run = PayrollRun::firstOrFail();
        $item = $this->item($run);

        $this->assertSame('USD', $item->currency);
        $this->assertEqualsWithDelta(25000, $item->basic_salary, 0.01);
        $this->assertEqualsWithDelta(5000, (float) $item->lines->firstWhere('code', 'HOUSING')->amount, 0.01);
        $this->assertEqualsWithDelta(30000, $item->gross_pay, 0.01);

        // Same as a kwacha contract of K25,000 + K5,000 housing.
        $kwacha = $this->employee->activeContract->replicate()->fill(['currency' => 'ZMW', 'basic_salary' => 25000, 'housing_allowance' => 5000]);
        $expected = app(PayrollCalculatorService::class)->calculate($kwacha, $run->statutoryRuleVersion, $run->company, [
            'lines' => app(PayrollCalculatorService::class)->buildDefaultLines($kwacha),
        ]);
        $this->assertEqualsWithDelta($expected['paye'], $item->paye, 0.01);
        $this->assertEqualsWithDelta($expected['net_pay'], $item->net_pay, 0.01);

        $this->assertSame(1000.0, (float) $this->employee->activeContract->fresh()->basic_salary, 'The contract stays in USD.');
        $this->actingAs($this->admin)->get(route('payroll.show', $run))->assertOk()->assertSee('USD contracts')->assertSee('25.0000');
    }

    public function test_changing_the_rate_recalculates_usd_payslips_only(): void
    {
        $this->actingAs($this->admin)->post('/payroll', ['period' => '2026-11', 'exchange_rate' => 25]);
        $run = PayrollRun::firstOrFail();
        $other = $run->items()->where('employee_id', '!=', $this->employee->id)->firstOrFail();
        $otherNet = (float) $other->net_pay;

        $this->actingAs($this->admin)->post(route('payroll.exchange-rate', $run), ['exchange_rate' => 27.5])->assertSessionHasNoErrors();

        $this->assertEqualsWithDelta(27500, $this->item($run)->basic_salary, 0.01);
        $this->assertEqualsWithDelta(5500, (float) $this->item($run)->lines->firstWhere('code', 'HOUSING')->amount, 0.01);
        $this->assertEqualsWithDelta($otherNet, (float) $other->fresh()->net_pay, 0.001);

        $this->actingAs($this->admin)->post(route('payroll.approve', $run));
        $this->actingAs($this->admin)->post(route('payroll.exchange-rate', $run), ['exchange_rate' => 30])->assertSessionHasErrors('exchange_rate');
    }

    public function test_payslip_shows_the_usd_equivalent_and_saved_lines_stay_in_usd(): void
    {
        $this->actingAs($this->admin)->post('/payroll', ['period' => '2026-11', 'exchange_rate' => 25]);
        $run = PayrollRun::firstOrFail();
        $item = $this->item($run);

        // A new recurring allowance saved to the contract from the run (K2,500 at 25 = USD 100).
        $lines = $item->lines->map(fn ($l) => $l->only(['pay_component_id', 'category', 'code', 'name', 'calculation_type', 'rate', 'quantity', 'is_taxable', 'is_pro_rata', 'consent_signed', 'source', 'notes']))->all();
        $lines[] = ['category' => 'earning', 'code' => 'FUEL', 'name' => 'Fuel', 'calculation_type' => 'fixed', 'rate' => 2500, 'quantity' => 1, 'is_taxable' => true, 'is_pro_rata' => false, 'consent_signed' => true, 'source' => 'one_off', 'save_to_contract' => true];
        $this->actingAs($this->admin)->patchJson(route('payroll.items.update', $item), [
            'unpaid_leave_days' => 0, 'overtime_normal_hours' => 0, 'overtime_holiday_hours' => 0, 'lines' => $lines,
        ])->assertOk();
        $fuel = collect($this->employee->activeContract->fresh()->recurring_earnings)->firstWhere('code', 'FUEL');
        $this->assertEqualsWithDelta(100, $fuel['rate'], 0.01);

        $this->actingAs($this->admin)->post(route('payroll.approve', $run))->assertSessionHasNoErrors();
        $html = view('pdf.payslip', app(PayslipPdfService::class)->viewData($this->item($run->fresh())))->render();
        $this->assertStringContainsString('Contract in USD', $html);
    }

    public function test_employee_form_saves_the_currency(): void
    {
        $this->actingAs($this->admin)->get(route('employees.edit', $this->employee))->assertOk()->assertSee('name="currency"', false);
        $this->assertTrue(EmployeeContract::where('employee_id', $this->employee->id)->first()->isForeign());
    }
}
