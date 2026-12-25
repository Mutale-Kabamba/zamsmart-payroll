<?php

namespace Tests\Feature;

use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VerifyPayslipTest extends TestCase
{
    use RefreshDatabase;

    private PayrollRun $run;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Mail::fake();
        Storage::fake('local');

        $admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        $this->actingAs($admin)->post('/payroll', ['period' => '2026-12']);
        $this->run = PayrollRun::where('period', '2026-12')->firstOrFail();
    }

    private function approve(): void
    {
        $admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        $this->actingAs($admin)->post(route('payroll.approve', $this->run))->assertSessionHasNoErrors();
        auth()->logout();
    }

    public function test_draft_payslips_have_no_code_and_approval_issues_unique_codes(): void
    {
        $this->assertSame(0, $this->run->items()->whereNotNull('verification_code')->count());

        $this->approve();

        $codes = $this->run->items()->pluck('verification_code');
        $this->assertCount(4, $codes->filter());
        $this->assertCount(4, $codes->unique());
        $codes->each(fn ($c) => $this->assertMatchesRegularExpression('/^[A-HJKMNP-Z2-9]{12}$/', $c));
    }

    public function test_public_page_confirms_a_genuine_payslip_with_minimal_details(): void
    {
        $this->approve();
        $item = $this->run->items()->with('employee')->firstOrFail();

        $response = $this->get(route('payslips.verify', $item->verification_code))->assertOk();
        $response->assertSee('Genuine payslip')
            ->assertSee(number_format($item->net_pay, 2))
            ->assertSee('December 2026')
            ->assertSee('noindex', false);

        // Name is masked; identifiers stay private.
        $parts = explode(' ', $item->employee->full_name);
        $response->assertSee($parts[0])->assertDontSee($item->employee->full_name);
        if ($item->employee->nrc_number) {
            $response->assertDontSee($item->employee->nrc_number);
        }
        if ($item->employee->bank_account_no) {
            $response->assertDontSee($item->employee->bank_account_no);
        }
    }

    public function test_typed_codes_are_forgiving_about_case_and_dashes(): void
    {
        $this->approve();
        $code = $this->run->items()->firstOrFail()->verification_code;
        $typed = strtolower(implode('-', str_split($code, 4)));

        $this->get(route('payslips.verify.form', ['code' => $typed]))->assertRedirect(route('payslips.verify', $code));
        $this->get('/verify/'.$typed)->assertOk()->assertSee('Genuine payslip');
    }

    public function test_unknown_code_and_unapproved_run_are_not_valid(): void
    {
        $this->get(route('payslips.verify', 'ABCDEFGHJKMN'))->assertOk()->assertSee('No valid payslip found')->assertDontSee('Genuine payslip');

        $this->approve();
        $item = $this->run->items()->firstOrFail();
        $this->run->fresh()->update(['status' => 'draft']); // e.g. reopened

        $this->get(route('payslips.verify', $item->verification_code))->assertSee('No valid payslip found');
    }

    public function test_form_page_renders(): void
    {
        $this->get(route('payslips.verify.form'))->assertOk()->assertSee('Verification code');
    }

    public function test_payslip_pdf_is_generated_with_the_qr_code(): void
    {
        $this->approve();
        $item = PayrollItem::whereNotNull('pdf_path')->firstOrFail();

        Storage::disk('local')->assertExists($item->pdf_path);
        $html = view('pdf.payslip', [
            'company' => $this->run->company, 'item' => $item, 'run' => $this->run, 'employee' => $item->employee,
            'ytd' => ['gross_pay' => 0, 'paye' => 0, 'napsa_employee' => 0, 'nhima_employee' => 0, 'net_pay' => 0],
            'loanBalances' => [], 'verifyUrl' => route('payslips.verify', $item->verification_code), 'verifyQr' => 'data:image/png;base64,AAA',
        ])->render();
        $this->assertStringContainsString($item->formattedVerificationCode(), $html);
    }
}
