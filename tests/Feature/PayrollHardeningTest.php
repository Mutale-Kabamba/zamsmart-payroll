<?php

namespace Tests\Feature;

use App\Jobs\SendPayslipEmailJob;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\User;
use App\Services\Payroll\PayslipPdfService;
use App\Services\Payroll\StatutoryExportService;
use App\Support\Tenant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Bus\PendingBatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Phase 0: YTD accuracy, exports, maker-checker approval and queued payslip emails. */
class PayrollHardeningTest extends TestCase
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
        $this->actingAs($this->admin)->post('/payroll', ['period' => $period])->assertRedirect();

        return PayrollRun::where('period', $period)->firstOrFail();
    }

    private function secondAdmin(): User
    {
        $user = User::create([
            'name' => 'Second Director',
            'email' => 'director2@zamsmart.co.zm',
            'password' => 'password',
            'role' => User::ROLE_ADMIN,
            'company_profile_id' => $this->admin->company_profile_id,
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        return $user;
    }

    public function test_ytd_counts_locked_runs_and_this_payslip_but_not_other_drafts(): void
    {
        Storage::fake('local');

        $january = $this->draftRun('2027-01');
        $this->actingAs($this->admin)->post(route('payroll.approve', $january))->assertRedirect();
        $this->assertSame('approved', $january->fresh()->status);

        $this->draftRun('2027-02');          // left as an unfinished draft
        $march = $this->draftRun('2027-03');

        $marchItem = $march->items()->firstOrFail();
        $janItem = $january->items()->where('employee_id', $marchItem->employee_id)->firstOrFail();

        Tenant::set($this->admin->company);
        $captured = null;
        $this->app['view']->composer('pdf.payslip', function ($view) use (&$captured) {
            $captured = $view->getData()['ytd'];
        });
        app(PayslipPdfService::class)->generate($marchItem, true);

        $this->assertEqualsWithDelta($janItem->gross_pay + $marchItem->gross_pay, $captured['gross_pay'], 0.01);
        $this->assertEqualsWithDelta($janItem->paye + $marchItem->paye, $captured['paye'], 0.01);
    }

    public function test_exports_include_new_returns_and_excel_keeps_identifiers_as_text(): void
    {
        $run = $this->draftRun('2027-01');
        $item = $run->items()->with('employee')->firstOrFail();
        $item->employee->update(['nrc_number' => '0012345678', 'napsa_ssn' => '000123456789']);

        foreach (array_keys(array_merge(...array_values(StatutoryExportService::TYPES))) as $type) {
            $this->actingAs($this->admin)->get(route('payroll.export', [$run, $type]))
                ->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        }

        $xlsx = $this->actingAs($this->admin)->get(route('payroll.export', [$run, 'napsa']).'?format=xlsx');
        $xlsx->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $xlsx->headers->get('content-type'));

        $path = tempnam(sys_get_temp_dir(), 'xl');
        file_put_contents($path, $xlsx->streamedContent());
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($path) === true);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $strings = (string) $zip->getFromName('xl/sharedStrings.xml');
        $zip->close();
        @unlink($path);

        // Leading zeros survive: the SSN is stored as a string cell, not a number
        $this->assertStringContainsString('000123456789', $sheet.$strings);
        $this->assertStringNotContainsString('<v>123456789</v>', $sheet);

        $this->actingAs($this->admin)->get(route('payroll.export', [$run, 'unknown']))->assertNotFound();
    }

    public function test_napsa_return_reports_capped_insurable_earnings_and_journal_balances(): void
    {
        $run = $this->draftRun('2027-01');
        $run->load('items.employee', 'statutoryRuleVersion', 'company');
        $service = app(StatutoryExportService::class);

        [, , $napsaRows] = $service->build($run, 'napsa');
        $ceiling = (float) $run->statutoryRuleVersion->napsa_insurable_ceiling;
        foreach ($napsaRows as $row) {
            $this->assertLessThanOrEqual($ceiling, $row[3]);
        }

        [, , $journal] = $service->build($run, 'journal');
        $total = end($journal);
        $this->assertSame('Total', $total[0]);
        $this->assertEqualsWithDelta($total[1], $total[2], 0.01);
    }

    public function test_dual_approval_blocks_the_preparer_when_another_admin_exists(): void
    {
        Storage::fake('local');
        $run = $this->draftRun('2027-01');
        $this->assertSame($this->admin->id, $run->created_by);

        // Alone, the only admin may approve their own run.
        $this->assertNull(app(\App\Services\Payroll\PayrollRunService::class)->selfApprovalBlockReason($run, $this->admin));

        $second = $this->secondAdmin();

        $this->actingAs($this->admin)->get(route('payroll.show', $run))->assertOk()->assertSee('Waiting for a second admin');
        $this->actingAs($this->admin)->post(route('payroll.approve', $run))->assertSessionHasErrors('approve');
        $this->assertSame('draft', $run->fresh()->status);

        // Editing a payslip makes the editor a preparer too.
        $item = $run->items()->firstOrFail();
        $this->actingAs($second)->patch(route('payroll.items.update', $item), ['unpaid_leave_days' => 0, 'overtime_normal_hours' => 2, 'overtime_holiday_hours' => 0])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($second->id, $run->fresh()->last_edited_by);
        $this->actingAs($second)->post(route('payroll.approve', $run))->assertSessionHasErrors('approve');

        // A run prepared by someone else (or with the setting off) can be approved.
        $run->forceFill(['last_edited_by' => $this->admin->id])->save();
        $this->actingAs($second)->post(route('payroll.approve', $run))->assertSessionHasNoErrors();
        $this->assertSame('approved', $run->fresh()->status);
        $this->assertSame($second->id, $run->fresh()->approved_by);
    }

    public function test_dual_approval_can_be_switched_off(): void
    {
        Storage::fake('local');
        $run = $this->draftRun('2027-01');
        $this->secondAdmin();
        $this->admin->company->update(['require_dual_approval' => false]);

        $this->actingAs($this->admin)->post(route('payroll.approve', $run))->assertSessionHasNoErrors();
        $this->assertSame('approved', $run->fresh()->status);
    }

    public function test_email_all_queues_one_job_per_payslip_and_reports_progress(): void
    {
        Bus::fake();
        $run = $this->draftRun('2027-01');

        $this->actingAs($this->admin)->post(route('payroll.email-all', $run))
            ->assertRedirect()->assertSessionHas('success');

        Bus::assertBatched(fn (PendingBatch $batch) => $batch->jobs->count() === $run->items()->count()
            && $batch->jobs->every(fn ($job) => $job instanceof SendPayslipEmailJob));
    }

    public function test_payslip_email_job_sends_and_logs_delivery_without_a_signed_in_user(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        Storage::fake('local');
        $run = $this->draftRun('2027-01');
        $item = $run->items()->with('employee')->firstOrFail();
        $item->employee->update(['email' => 'payslip-test@zamsmart.co.zm']);

        auth()->logout();
        Tenant::forget();
        (new SendPayslipEmailJob($item->id))->handle(app(\App\Services\Payroll\PayslipDeliveryService::class));

        $this->assertDatabaseHas('payslip_deliveries', ['payroll_item_id' => $item->id, 'channel' => 'email', 'status' => 'sent']);
        $this->assertNull(Tenant::id());
    }

    public function test_email_status_endpoint_returns_progress_for_the_batch(): void
    {
        $run = $this->draftRun('2027-01');
        $this->actingAs($this->admin)->post(route('payroll.email-all', $run));

        $run->refresh();
        $this->assertNotNull($run->email_batch_id);

        $this->actingAs($this->admin)->getJson(route('payroll.email-status', $run))
            ->assertOk()
            ->assertJsonPath('total', $run->items()->count())
            ->assertJsonPath('finished', true);
    }
}
