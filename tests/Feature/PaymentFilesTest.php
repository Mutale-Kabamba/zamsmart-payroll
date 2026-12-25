<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\PayrollRun;
use App\Models\User;
use App\Support\PaymentDetails;
use App\Support\Tenant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentFilesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        Tenant::set($this->admin->company);
    }

    protected function tearDown(): void
    {
        Tenant::forget();
        parent::tearDown();
    }

    public function test_mobile_numbers_and_providers(): void
    {
        $this->assertSame('0971234567', PaymentDetails::normalizeMobile('+260 97 123 4567'));
        $this->assertSame('0761234567', PaymentDetails::normalizeMobile('761234567'));
        $this->assertNull(PaymentDetails::normalizeMobile('0211234567'), 'Landline');
        $this->assertSame('260971234567', PaymentDetails::msisdn('0971234567'));
        $this->assertSame('airtel', PaymentDetails::providerForNumber('0771234567'));
        $this->assertSame('mtn', PaymentDetails::providerForNumber('0961234567'));
        $this->assertSame('zamtel', PaymentDetails::providerForNumber('0951234567'));

        $this->assertNotEmpty(PaymentDetails::problems('mobile_money', 'MTN MoMo', '0971234567'));
        $this->assertSame([], PaymentDetails::problems('mobile_money', 'Airtel', '0971234567'));
        $this->assertNotEmpty(PaymentDetails::problems('bank', 'Zanaco', '12AB'));
        $this->assertNotEmpty(PaymentDetails::problems('bank', 'Zanaco', '0123456789012', '12', true));
        $this->assertSame([], PaymentDetails::problems('bank', 'Zanaco', '0123 4567 89012', '010203', true));
    }

    public function test_employee_form_refuses_a_number_on_the_wrong_network(): void
    {
        $employee = Employee::where('status', 'active')->firstOrFail();
        $page = $this->actingAs($this->admin)->get(route('employees.edit', $employee));
        $page->assertOk()->assertSee('bank_sort_code', false);

        $payload = fn (array $pay) => array_merge($this->formFor($employee), $pay);
        $this->actingAs($this->admin)->put(route('employees.update', $employee), $payload(['payment_method' => 'mobile_money', 'bank_name' => 'MTN', 'bank_account_no' => '0971234567']))
            ->assertSessionHasErrors('bank_account_no');
        $this->actingAs($this->admin)->put(route('employees.update', $employee), $payload(['payment_method' => 'mobile_money', 'bank_name' => '', 'bank_account_no' => '+260 97 123 4567']))
            ->assertSessionHasNoErrors();

        $change = \App\Models\BankDetailChange::where('employee_id', $employee->id)->latest('id')->first();
        $saved = $change && $change->status === 'pending' ? $change->proposed : $employee->fresh()->only(['bank_name', 'bank_account_no']);
        $this->assertSame('0971234567', $saved['bank_account_no']);
        $this->assertSame('Airtel Money', $saved['bank_name']);
    }

    public function test_payout_files_split_by_channel_after_approval(): void
    {
        $employees = Employee::where('status', 'active')->orderBy('id')->get();
        $employees[0]->update(['payment_method' => 'bank', 'bank_name' => 'Zanaco', 'bank_account_no' => '0123456789012', 'bank_sort_code' => '010203']);
        $employees[1]->update(['payment_method' => 'mobile_money', 'bank_name' => 'Airtel Money', 'bank_account_no' => '0971234567']);
        $employees[2]->update(['payment_method' => 'mobile_money', 'bank_name' => 'MTN MoMo', 'bank_account_no' => '0961234567']);

        $this->actingAs($this->admin)->post('/payroll', ['period' => '2026-11']);
        $run = PayrollRun::where('period', '2026-11')->firstOrFail();

        $this->actingAs($this->admin)->get(route('payroll.payouts', [$run, 'airtel']))->assertSessionHasErrors('payouts');

        $this->actingAs($this->admin)->post(route('payroll.approve', $run))->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->get(route('payroll.show', $run))->assertOk()->assertSee('Payment files')->assertSee('Airtel Money bulk payout');

        $airtel = $this->actingAs($this->admin)->get(route('payroll.payouts', [$run, 'airtel']))->assertOk()->streamedContent();
        $this->assertStringContainsString('260971234567', $airtel);
        $this->assertStringNotContainsString('260961234567', $airtel, 'MTN numbers are not in the Airtel file.');
        $this->assertStringNotContainsString($employees[0]->full_name, $airtel);

        $bank = $this->actingAs($this->admin)->get(route('payroll.payouts', [$run, 'zanaco']))->assertOk()->streamedContent();
        $this->assertStringContainsString('0123456789012', $bank);
        $this->assertStringContainsString('010203', $bank);
        $this->assertStringNotContainsString('0971234567', $bank);
        $this->assertSame('zanaco', $run->company->fresh()->payout_bank_layout, 'Last bank layout is remembered.');

        $xlsx = $this->actingAs(User::where('email', 'hr@zamsmart.co.zm')->first())->get(route('payroll.payouts', [$run, 'mtn']).'?format=xlsx');
        $xlsx->assertOk();
        $this->assertStringStartsWith('PK', $xlsx->streamedContent());

        $this->actingAs(User::where('email', 'mwansa@zamsmart.co.zm')->first())->get(route('payroll.payouts', [$run, 'mtn']))->assertForbidden();
        $this->actingAs($this->admin)->get(route('payroll.payouts', [$run, 'nope']))->assertNotFound();
    }

    public function test_problems_are_listed_before_upload(): void
    {
        $employee = Employee::where('status', 'active')->firstOrFail();
        $employee->update(['payment_method' => 'mobile_money', 'bank_name' => 'MTN MoMo', 'bank_account_no' => '0971234567']);

        $this->actingAs($this->admin)->post('/payroll', ['period' => '2026-11']);
        $run = PayrollRun::where('period', '2026-11')->firstOrFail();
        $this->actingAs($this->admin)->post(route('payroll.approve', $run));

        $this->actingAs($this->admin)->get(route('payroll.show', $run))->assertSee('before uploading')->assertSee('is Airtel Money, not MTN MoMo');
    }

    /** The edit form's current values, enough to resubmit it. */
    private function formFor(Employee $employee): array
    {
        $contract = $employee->activeContract;

        return [
            'staff_no' => $employee->staff_no, 'first_name' => $employee->first_name, 'last_name' => $employee->last_name,
            'job_title' => $employee->job_title, 'job_category' => $employee->job_category ?? 'general',
            'hire_date' => $employee->hire_date->toDateString(), 'status' => $employee->status,
            'contract_type' => $contract?->contract_type ?? 'permanent', 'basic_salary' => $contract?->basic_salary ?? 5000,
            'email' => $employee->email,
        ];
    }
}
