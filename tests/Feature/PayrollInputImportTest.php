<?php

namespace Tests\Feature;

use App\Models\PayrollRun;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Phase 1: month-end variable inputs imported into a draft run. */
class PayrollInputImportTest extends TestCase
{
    use RefreshDatabase;

    private User $hr;

    private PayrollRun $run;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
        $this->hr = User::where('email', 'hr@zamsmart.co.zm')->firstOrFail();
        $this->actingAs($this->hr)->post('/payroll', ['period' => '2027-01']);
        $this->run = PayrollRun::where('period', '2027-01')->firstOrFail();
    }

    public function test_inputs_sheet_downloads_for_a_draft_run(): void
    {
        $this->actingAs($this->hr)->get(route('payroll.show', $this->run))->assertOk()->assertSee('Month-end inputs from a spreadsheet');
        $response = $this->actingAs($this->hr)->get(route('payroll.inputs.template', $this->run));
        $response->assertOk();
        $this->assertStringContainsString('Payroll_Inputs_2027-01.xlsx', (string) $response->headers->get('content-disposition'));
    }

    public function test_uploaded_inputs_recalculate_matching_payslips_only(): void
    {
        $items = $this->run->items()->with('employee')->get();
        $first = $items[0];
        $second = $items[1];
        $untouched = $items[2];
        $grossBefore = [$first->gross_pay, $second->gross_pay, $untouched->gross_pay];

        $csv = implode("\n", [
            'Staff No,Employee,Overtime hours (1.5x),Unpaid days,BONUS - Performance Bonus,Mystery column',
            "{$first->employee->staff_no},x,10,,1500,abc",
            "{$second->employee->staff_no},x,,2,,",
            "{$untouched->employee->staff_no},x,,,,",
            'NOPE-999,x,5,,,',
        ]);

        $this->actingAs($this->hr)->post(route('payroll.inputs.import', $this->run), [
            'file' => UploadedFile::fake()->createWithContent('inputs.csv', $csv),
        ])->assertSessionHasNoErrors()->assertSessionHas('success', fn ($m) => str_contains($m, '2 payslips recalculated')
            && str_contains($m, 'NOPE-999') && str_contains($m, 'Mystery column'));

        $first->refresh()->load('lines');
        $this->assertEquals(10.0, $first->overtime_normal_hours);
        $this->assertEquals(1500.0, (float) $first->lines->firstWhere('code', 'BONUS')->amount);
        $this->assertGreaterThan($grossBefore[0], $first->gross_pay);

        $second->refresh();
        $this->assertEquals(2.0, $second->unpaid_leave_days);
        $this->assertLessThan($grossBefore[1], $second->gross_pay);

        $this->assertEquals($grossBefore[2], $untouched->fresh()->gross_pay);
        $this->assertSame($this->hr->id, $this->run->fresh()->last_edited_by);

        // A zero removes the one-off bonus again.
        $this->actingAs($this->hr)->post(route('payroll.inputs.import', $this->run), [
            'file' => UploadedFile::fake()->createWithContent('inputs.csv', "Staff No,BONUS\n{$first->employee->staff_no},0\n"),
        ])->assertSessionHasNoErrors();
        $this->assertNull($first->fresh()->lines()->where('code', 'BONUS')->first());
    }

    public function test_locked_runs_and_bad_files_are_refused(): void
    {
        $this->actingAs($this->hr)->post(route('payroll.inputs.import', $this->run), [
            'file' => UploadedFile::fake()->createWithContent('inputs.csv', "Name,Bonus\nA,1\n"),
        ])->assertSessionHasErrors('inputs');

        $this->run->update(['status' => 'approved']);
        $this->actingAs($this->hr)->post(route('payroll.inputs.import', $this->run), [
            'file' => UploadedFile::fake()->createWithContent('inputs.csv', "Staff No,Bonus\nEMP-001,1\n"),
        ])->assertSessionHasErrors('inputs');
    }
}
