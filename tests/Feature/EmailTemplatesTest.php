<?php

namespace Tests\Feature;

use App\Http\Controllers\EmailPreviewController;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmailTemplatesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        // Templates render for the signed-in employer.
        $this->actingAs(User::where('email', 'admin@zamsmart.co.zm')->firstOrFail());
    }

    public function test_every_template_renders_html_and_text_in_the_brand_layout(): void
    {
        $controller = app(EmailPreviewController::class);

        foreach (array_keys(EmailPreviewController::TEMPLATES) as $template) {
            $mailable = $controller->show($template);

            $mailable->assertSeeInHtml('ZamSmart');
            $mailable->assertSeeInHtml('#05214f', false);
            $mailable->assertSeeInText('ZamSmart');
            $mailable->assertDontSeeInText('<table');
        }
    }

    public function test_payslip_email_shows_net_pay_and_deductions(): void
    {
        $mailable = app(EmailPreviewController::class)->show('payslip');

        $mailable->assertSeeInOrderInHtml(['Net pay', 'K 10,954.00', 'Gross pay', 'K 15,000.00', 'PAYE', 'K 3,176.00']);
        $mailable->assertSeeInText('NET PAY: K 10,954.00');
        $mailable->assertSeeInHtml(route('portal.index'));
    }

    public function test_document_request_email_lists_documents_with_due_dates(): void
    {
        $mailable = app(EmailPreviewController::class)->show('document-requested');

        $mailable->assertSeeInOrderInHtml(['ZRA TPIN Certificate', 'NAPSA Social Security Card']);
        $mailable->assertSeeInHtml('Due ');
        $mailable->assertSeeInText('1. ZRA TPIN Certificate');
    }

    public function test_admin_can_preview_templates_and_employees_cannot(): void
    {
        $admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        $employee = User::where('email', 'mwansa@zamsmart.co.zm')->firstOrFail();

        foreach (array_keys(EmailPreviewController::TEMPLATES) as $template) {
            $this->actingAs($admin)->get(route('settings.mail.preview', $template))->assertOk()->assertSee('ZamSmart');
        }

        $this->actingAs($admin)->get(route('settings.mail.preview', 'nope'))->assertNotFound();
        $this->actingAs($employee)->get(route('settings.mail.preview', 'payslip'))->assertForbidden();
    }
}
