<?php

namespace Tests\Feature;

use App\Models\PayrollRun;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

/** Phase 1 UI: shared components, branded confirm dialog, toasts, loading guard and inline errors. */
class UiFoundationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
    }

    public function test_no_view_uses_the_browser_confirm_popup_inline(): void
    {
        $offenders = collect(File::allFiles(resource_path('views')))
            ->filter(fn ($f) => preg_match('/on(submit|click)="return confirm\(/', $f->getContents()))
            ->map(fn ($f) => $f->getRelativePathname())
            ->values()->all();

        $this->assertSame([], $offenders, 'Use data-confirm="…" (branded dialog) instead of confirm().');
    }

    public function test_button_component_renders_links_buttons_and_confirm_attributes(): void
    {
        $html = Blade::render('<x-ui.button variant="danger" confirm="Delete it?" loading-text="Deleting…">Delete</x-ui.button>');
        $this->assertStringContainsString('<button type="submit"', $html);
        $this->assertStringContainsString('data-confirm="Delete it?"', $html);
        $this->assertStringContainsString('data-confirm-tone="danger"', $html);
        $this->assertStringContainsString('data-loading-text="Deleting…"', $html);

        $link = Blade::render('<x-ui.button href="/employees" variant="secondary">Staff</x-ui.button>');
        $this->assertStringContainsString('<a href="/employees"', $link);
        $this->assertStringNotContainsString('type="submit"', $link);

        // Messages are escaped, never raw HTML.
        $xss = Blade::render('<x-ui.button :confirm="$m">Go</x-ui.button>', ['m' => '"><script>alert(1)</script>']);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $xss);
    }

    public function test_input_component_shows_inline_error_and_keeps_old_value(): void
    {
        $errors = (new ViewErrorBag)->put('default', new \Illuminate\Support\MessageBag(['period' => ['The payroll month is required.']]));
        view()->share('errors', $errors);

        $html = Blade::render('<x-ui.input name="period" label="Payroll month" required />');

        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertStringContainsString('aria-describedby="f-period-error"', $html);
        $this->assertStringContainsString('data-field-error="period"', $html);
        $this->assertStringContainsString('The payroll month is required.', $html);
        $this->assertStringContainsString('for="f-period"', $html);
    }

    public function test_badge_maps_status_to_label_and_tone(): void
    {
        $html = Blade::render('<x-ui.badge status="pending_approval" />');
        $this->assertStringContainsString('Pending Approval', $html);
        $this->assertStringContainsString('bg-amber-50', $html);
        $this->assertStringContainsString('bg-emerald-50', Blade::render('<x-ui.badge status="paid" />'));
    }

    public function test_layout_ships_toasts_confirm_dialog_and_error_summary(): void
    {
        $this->actingAs($this->admin)
            ->withSession(['success' => "Payroll 2026-11 marked as PAID — it's done."])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('id="zs-confirm"', false)
            ->assertSee('window.zsConfirm', false)
            ->assertSee('data-zs-flash', false)
            ->assertSee("Payroll 2026-11 marked as PAID — it's done.");
    }

    public function test_dashboard_leads_with_attention_items_and_this_months_payroll(): void
    {
        $this->actingAs($this->admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Needs your attention')
            ->assertSee(now()->format('F Y').' payroll')
            ->assertSee('Getting Started');
    }

    public function test_payroll_run_actions_explain_the_consequence_before_acting(): void
    {
        $this->actingAs($this->admin)->post('/payroll', ['period' => '2026-10'])->assertSessionHasNoErrors();
        $run = PayrollRun::where('period', '2026-10')->firstOrFail();
        $count = $run->items()->count();

        $this->actingAs($this->admin)->get(route('payroll.show', $run))
            ->assertOk()
            ->assertSee('aria-label="Breadcrumb"', false)
            ->assertSee("Delete the October 2026 draft and all {$count} of its payslips? This can&#039;t be undone.", false)
            ->assertSee('data-confirm-title="Send payslips"', false)
            ->assertSee('Approve &amp; Lock Payroll', false)
            ->assertSee("{$count} payslips · net pay K", false)
            ->assertSee('Once locked, the figures can&#039;t be edited', false);

        $this->actingAs($this->admin)->get(route('payroll.index'))
            ->assertOk()
            ->assertSee('Start a new month')
            ->assertSee('Generate Draft');
    }

    public function test_sidebar_is_grouped_by_task_and_pages_get_breadcrumbs(): void
    {
        $this->actingAs($this->admin)->get(route('employees.index'))
            ->assertOk()
            ->assertSeeInOrder(['Pay &amp; Compliance', 'People', 'Time &amp; Leave', 'Settings'], false)
            ->assertSee('aria-label="Breadcrumb"', false)
            ->assertSeeInOrder(['People', 'Employees']);

        // A sub-page links back to its list through the breadcrumb.
        $employee = \App\Models\Employee::firstOrFail();
        $this->actingAs($this->admin)->get(route('employees.edit', $employee))
            ->assertOk()
            ->assertSee('href="'.route('employees.index').'" class="font-medium hover:text-navy-900 hover:underline">Employees</a>', false);

        // Settings are split into labelled sections, and Roles keeps the Settings group open.
        $this->actingAs($this->admin)->get(route('settings.roles.index'))
            ->assertOk()
            ->assertSeeInOrder(['Company', 'Payroll rules', 'Team &amp; workflow'], false)
            ->assertSee("openGroup: 'settings'", false);
    }

    public function test_tables_turn_into_cards_on_phones(): void
    {
        $js = File::get(resource_path('js/app.js'));
        $css = File::get(resource_path('css/app.css'));

        $this->assertStringContainsString("classList.add('zs-stack')", $js);
        $this->assertStringContainsString('data-label', $js);
        $this->assertStringContainsString('table.zs-stack td::before', $css);
        // Must beat the layout's phone rule that forces tables to 560px.
        $this->assertStringContainsString('min-width: 0 !important', $css);
        $this->assertStringContainsString('main .grid > *', $css);
    }

    public function test_approve_and_lock_dialog_compares_with_last_month(): void
    {
        $this->actingAs($this->admin)->post('/payroll', ['period' => '2026-10'])->assertSessionHasNoErrors();
        $oct = PayrollRun::where('period', '2026-10')->firstOrFail();
        $this->actingAs($this->admin)->post(route('payroll.approve', $oct))->assertSessionHasNoErrors();

        \App\Support\Tenant::set($this->admin->company);
        \App\Models\Employee::where('status', 'active')->orderBy('id')->firstOrFail()
            ->update(['status' => 'terminated', 'termination_date' => '2026-10-31']);

        $this->actingAs($this->admin)->post('/payroll', ['period' => '2026-11'])->assertSessionHasNoErrors();
        $nov = PayrollRun::where('period', '2026-11')->firstOrFail();

        $this->actingAs($this->admin)->get(route('payroll.show', $nov))
            ->assertOk()
            ->assertSee('Compared with 2026-10: net pay', false)
            ->assertSee('1 no longer paid.', false);
    }

    public function test_glossary_term_explains_jargon_with_a_tap_tip(): void
    {
        $html = Blade::render('<x-ui.term term="napsa" />');
        $this->assertStringContainsString('aria-label="What is NAPSA?"', $html);
        $this->assertStringContainsString('role="tooltip"', $html);
        $this->assertStringContainsString('National Pension Scheme Authority', $html);

        // Unknown terms render as plain text, no button.
        $this->assertStringNotContainsString('<button', Blade::render('<x-ui.term term="nope">Something</x-ui.term>'));
    }

    public function test_portal_home_leads_with_latest_payslip_and_leave(): void
    {
        $employeeUser = User::where('email', 'mwansa@zamsmart.co.zm')->firstOrFail();

        $this->actingAs($employeeUser)->get(route('portal.index'))
            ->assertOk()
            ->assertSee('Your first payslip will appear here')
            ->assertSee('days available')
            ->assertSee('Request leave')
            ->assertSee('aria-label="What is PAYE?"', false);

        $this->actingAs($this->admin)->post('/payroll', ['period' => '2026-10'])->assertSessionHasNoErrors();
        $run = PayrollRun::where('period', '2026-10')->firstOrFail();
        $this->actingAs($this->admin)->post(route('payroll.approve', $run))->assertSessionHasNoErrors();
        $slip = $run->items()->where('employee_id', $employeeUser->employee->id)->firstOrFail();

        $this->actingAs($employeeUser)->get(route('portal.index'))
            ->assertOk()
            ->assertSee('Latest payslip')
            ->assertSee('October 2026')
            ->assertSee('K '.number_format((float) $slip->net_pay, 2))
            ->assertSee(route('payslips.download', $slip), false);
    }

    public function test_empty_lists_explain_what_goes_there(): void
    {
        $this->actingAs($this->admin)->get(route('bank-changes.index'))
            ->assertOk()->assertSee('before they reach payroll');

        \App\Support\Tenant::set($this->admin->company);
        \App\Models\Employee::query()->each(fn ($e) => $e->forceDelete());

        $this->actingAs($this->admin)->get(route('employees.index'))
            ->assertOk()
            ->assertSee('Add your first employees')
            ->assertSee('Import from Excel');
    }
}
