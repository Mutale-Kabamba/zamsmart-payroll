<?php

namespace Tests\Feature;

use App\Mail\ContractReadyMail;
use App\Models\ContractDocument;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ContractDocumentTest extends TestCase
{
    use RefreshDatabase;

    private User $hr;

    private User $employeeUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Mail::fake();
        Storage::fake('local');

        $this->hr = User::where('email', 'hr@zamsmart.co.zm')->firstOrFail();
        $this->employeeUser = User::where('email', 'mwansa@zamsmart.co.zm')->firstOrFail();
    }

    private function draft(): ContractDocument
    {
        $employee = $this->employeeUser->employee;
        $this->actingAs($this->hr)->post(route('employees.contracts.store', $employee))->assertRedirect();

        return ContractDocument::latest('id')->firstOrFail();
    }

    /** Builder form payload with every field the checklist needs. */
    private function complete(ContractDocument $doc, array $overrides = []): array
    {
        $p = array_replace_recursive($doc->particulars, [
            'employer' => ['address' => 'Plot 12, Cairo Road, Lusaka'],
            'employee' => ['address' => 'House 4, Kabulonga, Lusaka', 'nrc' => '123456/10/1'],
            'job' => ['duties' => 'Run daily operations', 'place_of_work' => 'Lusaka head office'],
        ], $overrides);

        return ['p' => $p];
    }

    public function test_draft_is_prefilled_from_the_employee_record(): void
    {
        $doc = $this->draft();
        $employee = $this->employeeUser->employee->load('activeContract');

        $this->assertSame('draft', $doc->status);
        $this->assertSame($employee->full_name, $doc->get('employee.full_name'));
        $this->assertSame($employee->job_title, $doc->get('job.title'));
        $this->assertEquals((float) $employee->activeContract->basic_salary, $doc->get('pay.basic_salary'));
        $this->assertSame(48, $doc->get('hours.hours_per_week'));
        $this->assertStringContainsString('Sick leave', (string) $doc->get('leave.other'));

        $this->actingAs($this->hr)->get(route('contracts.edit', $doc))->assertOk()->assertSee('Checklist')->assertSee('Main duties');
    }

    public function test_cannot_send_until_required_particulars_are_filled(): void
    {
        $doc = $this->draft();
        $doc->update(['particulars' => array_replace_recursive($doc->particulars, ['job' => ['duties' => null]])]);

        $this->actingAs($this->hr)->put(route('contracts.update', $doc), ['p' => $doc->particulars, 'action' => 'send'])
            ->assertSessionHasErrors('contract');
        $this->assertSame('draft', $doc->fresh()->status);
        Mail::assertNothingQueued();
    }

    public function test_checklist_warns_on_short_notice_low_gratuity_and_minimum_wage(): void
    {
        // Management is exempt from the Minimum Wage Floors; check a general worker.
        $this->employeeUser->employee->update(['job_category' => 'general']);
        $doc = $this->draft();
        $this->actingAs($this->hr)->put(route('contracts.update', $doc), $this->complete($doc, [
            'term' => ['contract_type' => 'fixed_term', 'end_date' => '2027-12-31', 'probation_months' => 6],
            'pay' => ['gratuity_percent' => 10, 'basic_salary' => 100],
            'notice' => ['notice_days' => 7],
        ]))->assertSessionHasNoErrors();

        $warnings = app(\App\Services\ContractDocumentService::class)->checklist($doc->fresh())['warnings'];
        $text = implode(' ', $warnings);
        $this->assertStringContainsString('gratuity of at least 25%', $text);
        $this->assertStringContainsString('Probation is longer', $text);
        $this->assertStringContainsString('Notice is shorter', $text);
        $this->assertStringContainsString('minimum wage', $text);
    }

    public function test_send_sign_and_labour_commissioner_notice(): void
    {
        $doc = $this->draft();
        $this->actingAs($this->hr)->put(route('contracts.update', $doc), $this->complete($doc) + ['action' => 'send'])->assertSessionHasNoErrors();

        $doc->refresh();
        $this->assertSame('sent', $doc->status);
        Storage::disk('local')->assertExists($doc->pdf_path);
        Mail::assertQueued(ContractReadyMail::class, fn ($mail) => $mail->hasTo($this->employeeUser->email));

        // Sent contracts are locked.
        $this->actingAs($this->hr)->put(route('contracts.update', $doc), $this->complete($doc))->assertSessionHasErrors('contract');

        // Employee sees it and signs with their typed name.
        $this->actingAs($this->employeeUser)->get(route('portal.index'))->assertOk()->assertSee('ready to sign');
        $this->actingAs($this->employeeUser)->get(route('portal.contracts.pdf', $doc))->assertOk()->assertHeader('content-type', 'application/pdf');

        $this->actingAs($this->employeeUser)->post(route('portal.contracts.accept', $doc), ['typed_name' => 'Someone Else', 'agree' => 1])->assertSessionHasErrors('contract');
        $this->actingAs($this->employeeUser)->post(route('portal.contracts.accept', $doc), ['typed_name' => '  '.strtoupper($doc->get('employee.full_name')).' ', 'agree' => 1])
            ->assertSessionHasNoErrors();

        $doc->refresh();
        $this->assertSame('accepted', $doc->status);
        $this->assertNotNull($doc->accepted_at);
        $this->assertSame('127.0.0.1', $doc->accepted_ip);
        // Permanent contract: Labour Commissioner within 30 days.
        $this->assertSame(now()->addDays(30)->toDateString(), $doc->commissioner_notice_due->toDateString());

        $admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('Tell the Labour Commissioner');

        $this->actingAs($this->hr)->post(route('contracts.notified', $doc), ['notified_on' => now()->toDateString(), 'reference' => 'LC/2026/77'])->assertSessionHasNoErrors();
        $this->assertSame('LC/2026/77', $doc->fresh()->commissioner_reference);
        $this->actingAs($admin)->get(route('dashboard'))->assertDontSee('Tell the Labour Commissioner');
    }

    public function test_short_fixed_term_contract_needs_no_commissioner_notice(): void
    {
        $doc = $this->draft();
        $this->actingAs($this->hr)->put(route('contracts.update', $doc), $this->complete($doc, [
            'term' => ['contract_type' => 'fixed_term', 'start_date' => '2027-01-01', 'end_date' => '2027-03-31'],
            'pay' => ['gratuity_percent' => 25],
        ]) + ['action' => 'send'])->assertSessionHasNoErrors();

        $this->actingAs($this->employeeUser)->post(route('portal.contracts.accept', $doc), ['typed_name' => $doc->get('employee.full_name'), 'agree' => 1]);
        $this->assertNull($doc->fresh()->commissioner_notice_due);
    }

    public function test_employee_can_ask_for_changes_and_others_cannot_touch_the_contract(): void
    {
        $doc = $this->draft();
        $this->actingAs($this->hr)->put(route('contracts.update', $doc), $this->complete($doc) + ['action' => 'send']);

        // Another user's portal cannot open or sign it.
        $other = User::where('role', User::ROLE_EMPLOYEE)->whereKeyNot($this->employeeUser->id)->where('company_profile_id', $this->employeeUser->company_profile_id)->first();
        if ($other?->employee) {
            $this->actingAs($other)->get(route('portal.contracts.pdf', $doc))->assertNotFound();
            $this->actingAs($other)->post(route('portal.contracts.accept', $doc), ['typed_name' => 'x', 'agree' => 1])->assertNotFound();
        }
        $this->actingAs($this->employeeUser)->get(route('contracts.edit', $doc))->assertStatus(403);

        $this->actingAs($this->employeeUser)->post(route('portal.contracts.decline', $doc), ['reason' => 'My start date is wrong'])->assertSessionHasNoErrors();
        $this->assertSame('declined', $doc->fresh()->status);
        $this->actingAs($this->hr)->get(route('contracts.edit', $doc))->assertSee('My start date is wrong');
    }

    public function test_withdraw_and_new_contract_replaces_waiting_one(): void
    {
        $first = $this->draft();
        $this->actingAs($this->hr)->put(route('contracts.update', $first), $this->complete($first) + ['action' => 'send']);

        $second = $this->draft();
        $this->actingAs($this->hr)->put(route('contracts.update', $second), $this->complete($second) + ['action' => 'send'])->assertSessionHasNoErrors();
        $this->assertSame('void', $first->fresh()->status);

        $this->actingAs($this->hr)->post(route('contracts.void', $second))->assertRedirect();
        $this->assertSame('void', $second->fresh()->status);
    }

    public function test_pdf_renders_the_particulars(): void
    {
        $doc = $this->draft();
        $this->actingAs($this->hr)->put(route('contracts.update', $doc), $this->complete($doc));

        $html = view('pdf.contract', ['doc' => $doc->fresh(), 'p' => $doc->fresh()->particulars])->render();
        $this->assertStringContainsString('Employment Code Act No. 3 of 2019', $html);
        $this->assertStringContainsString('Run daily operations', $html);
        $this->assertStringContainsString('House 4, Kabulonga', $html);

        $this->actingAs($this->hr)->get(route('contracts.pdf', $doc))->assertOk()->assertHeader('content-type', 'application/pdf');
    }
}
