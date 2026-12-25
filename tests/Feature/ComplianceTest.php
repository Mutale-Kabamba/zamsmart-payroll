<?php

namespace Tests\Feature;

use App\Mail\FilingReminderMail;
use App\Models\Contractor;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\StatutoryFiling;
use App\Models\User;
use App\Services\ComplianceService;
use App\Support\Tenant;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ComplianceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $hr;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Mail::fake();
        Storage::fake('local');
        Carbon::setTestNow('2026-12-20 09:00:00');
        $this->admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        $this->hr = User::where('email', 'hr@zamsmart.co.zm')->firstOrFail();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function approvedRun(string $period): PayrollRun
    {
        $this->actingAs($this->admin)->post('/payroll', ['period' => $period]);
        $run = PayrollRun::where('period', $period)->firstOrFail();
        $this->actingAs($this->admin)->post(route('payroll.approve', $run))->assertSessionHasNoErrors();

        return $run->fresh();
    }

    private function obligations()
    {
        Tenant::set($this->admin->company);

        return app(ComplianceService::class)->obligations();
    }

    public function test_returns_are_worked_out_from_approved_payroll(): void
    {
        $run = $this->approvedRun('2026-11');
        $rows = $this->obligations()->keyBy(fn ($r) => "{$r['period']}:{$r['agency']}");

        $paye = $rows['2026-11:PAYE'];
        $this->assertEqualsWithDelta((float) $run->items()->sum('paye'), $paye['amount'], 0.01);
        $this->assertSame('2026-12-10', $paye['due']->toDateString());
        $this->assertSame('overdue', $paye['status']); // 20 Dec is past 10 Dec

        $napsa = $rows['2026-11:NAPSA'];
        $this->assertEqualsWithDelta((float) PayrollItem::where('payroll_run_id', $run->id)->get()->sum(fn ($i) => $i->napsa_employee + $i->napsa_employer), $napsa['amount'], 0.01);

        // Draft runs do not count.
        $this->actingAs($this->admin)->post('/payroll', ['period' => '2026-12']);
        $this->assertFalse($this->obligations()->contains(fn ($r) => $r['period'] === '2026-12' && $r['agency'] === 'PAYE'));
    }

    public function test_wht_from_contractor_payments_is_due_on_the_14th(): void
    {
        Tenant::set($this->admin->company);
        $contractor = Contractor::create(['name' => 'Consultant', 'tpin' => '1000000001']);
        $this->actingAs($this->admin)->post(route('contractors.payments.store'), [
            'contractor_id' => $contractor->id, 'gross' => 2000, 'payment_date' => '2026-12-05',
        ]);

        $wht = $this->obligations()->first(fn ($r) => $r['agency'] === 'WHT');
        $this->assertEquals(300, $wht['amount']);
        $this->assertSame('2027-01-14', $wht['due']->toDateString());
        $this->assertSame('upcoming', $wht['status']);
    }

    public function test_recording_a_filing_with_proof_marks_it_done(): void
    {
        $this->approvedRun('2026-11');

        $this->actingAs($this->hr)->post(route('compliance.record'), [
            'period' => '2026-11', 'agency' => 'PAYE', 'filed_at' => '2026-12-08', 'paid_at' => '2026-12-09',
            'receipt_no' => 'PRN-12345', 'amount_paid' => 100,
            'proof' => UploadedFile::fake()->create('receipt.pdf', 40, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $filing = StatutoryFiling::firstOrFail();
        $this->assertSame('PRN-12345', $filing->receipt_no);
        Storage::disk('local')->assertExists($filing->proof_path);

        $paye = $this->obligations()->first(fn ($r) => $r['period'] === '2026-11' && $r['agency'] === 'PAYE');
        $this->assertSame('done', $paye['status']);

        $this->actingAs($this->hr)->get(route('compliance.index'))->assertOk()->assertSee('PRN-12345')->assertSee('Amount paid differs');
        $this->actingAs($this->hr)->get(route('compliance.proof', $filing))->assertOk();
    }

    public function test_daily_reminder_goes_to_admin_and_hr_until_filed(): void
    {
        $this->approvedRun('2026-11');

        $this->artisan('zamsmart:filing-reminders')->assertSuccessful();
        Mail::assertQueued(FilingReminderMail::class, fn ($m) => $m->hasTo('admin@zamsmart.co.zm'));
        Mail::assertQueued(FilingReminderMail::class, fn ($m) => $m->hasTo('hr@zamsmart.co.zm'));
        Mail::assertNotQueued(FilingReminderMail::class, fn ($m) => $m->hasTo('mwansa@zamsmart.co.zm'));

        $mail = Mail::queued(FilingReminderMail::class)->first();
        $this->assertStringContainsString('overdue', $mail->envelope()->subject);

        // File and pay everything: no more reminders.
        foreach ($this->obligations() as $row) {
            $this->actingAs($this->hr)->post(route('compliance.record'), ['period' => $row['period'], 'agency' => $row['agency'], 'filed_at' => '2026-12-08', 'paid_at' => '2026-12-08']);
        }
        Mail::fake();
        $this->artisan('zamsmart:filing-reminders')->assertSuccessful();
        Mail::assertNothingQueued();
    }

    public function test_dashboard_lists_overdue_returns_and_access_rules(): void
    {
        $this->approvedRun('2026-11');

        $this->actingAs($this->admin)->get(route('dashboard'))->assertOk()->assertSee('PAYE for Nov 2026');
        $employee = User::where('email', 'mwansa@zamsmart.co.zm')->firstOrFail();
        $this->actingAs($employee)->get(route('compliance.index'))->assertStatus(403);
    }

    public function test_super_admin_can_change_due_days(): void
    {
        Tenant::set($this->admin->company);
        $rules = \App\Models\StatutoryRuleVersion::activeForDate('2026-11-30');
        $rules->update(['filing_due_days' => ['PAYE' => 14]]);

        $this->assertSame('2026-12-14', app(ComplianceService::class)->dueDate('2026-11', 'PAYE')->toDateString());
        $this->assertSame('2026-12-10', app(ComplianceService::class)->dueDate('2026-11', 'NAPSA')->toDateString(), 'Others fall back to config.');
    }
}
