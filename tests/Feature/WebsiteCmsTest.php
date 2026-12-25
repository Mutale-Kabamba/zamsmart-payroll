<?php

namespace Tests\Feature;

use App\Mail\InquiryReplyMail;
use App\Models\ActivityLog;
use App\Models\Faq;
use App\Models\Inquiry;
use App\Models\User;
use App\Support\CmsForm;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class WebsiteCmsTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Mail::fake();
        $this->superAdmin = User::where('email', 'superadmin@zamsmart.co.zm')->firstOrFail();
    }

    /** Public pages send signed-in users to their own area, so check the website signed out. */
    private function visitor(): static
    {
        $this->post(route('logout'));

        return $this;
    }

    private function cms(array $values): array
    {
        return ['cms' => collect($values)->mapWithKeys(fn ($v, $k) => [CmsForm::name($k) => $v])->all()];
    }

    public function test_dashboard_and_console_sections_render_for_the_super_admin(): void
    {
        $this->actingAs($this->superAdmin);

        $this->get(route('platform.dashboard'))->assertOk()->assertSee('Employers to verify')->assertSee('Latest enquiries');
        foreach (['platform.pages.index', 'platform.legal.index', 'platform.faqs.index', 'platform.inquiries.index', 'platform.settings.edit', 'platform.activity'] as $route) {
            $this->get(route($route))->assertOk();
        }
        foreach (array_keys(config('cms.pages')) as $page) {
            $this->get(route('platform.pages.edit', $page))->assertOk();
        }
        $this->get(route('platform.pages.edit', 'nope'))->assertNotFound();
    }

    public function test_employer_admins_cannot_reach_the_cms(): void
    {
        $admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();

        $this->actingAs($admin)->get(route('platform.pages.index'))->assertForbidden();
        $this->put(route('platform.pages.update', 'home'), $this->cms(['home.slide1_title' => 'Hacked']))->assertForbidden();
        $this->get(route('platform.inquiries.index'))->assertForbidden();
    }

    public function test_page_text_edits_go_live_and_empty_fields_restore_the_original(): void
    {
        $this->get(route('home'))->assertSee('Done Right');

        $this->actingAs($this->superAdmin)->put(route('platform.pages.update', 'home'), $this->cms([
            'home.slide1_subtitle' => 'Made Simple',
            'home.features_intro' => 'Built for Zambian HR teams.',
            'home.meta_title' => 'ZamSmart — Payroll for Zambia',
        ]))->assertSessionHas('success');

        $this->visitor()->get(route('home'))->assertOk()
            ->assertSee('Made Simple')->assertDontSee('Done Right')
            ->assertSee('Built for Zambian HR teams.')
            ->assertSee('<title>ZamSmart — Payroll for Zambia</title>', false);
        $this->assertTrue(ActivityLog::where('area', 'pages')->exists());

        // Clearing the field brings back the original wording.
        $this->actingAs($this->superAdmin)->put(route('platform.pages.update', 'home'), $this->cms(['home.slide1_subtitle' => '']));
        $this->visitor()->get(route('home'))->assertSee('Done Right')->assertSee('Built for Zambian HR teams.');

        $this->actingAs($this->superAdmin)->post(route('platform.pages.reset', 'home'));
        $this->visitor()->get(route('home'))->assertDontSee('Built for Zambian HR teams.')->assertSee('One focused tool for HR teams');
    }

    public function test_hero_and_cta_text_on_inner_pages_is_editable(): void
    {
        $this->actingAs($this->superAdmin)->put(route('platform.pages.update', 'compliance'), $this->cms(['compliance.hero_subtitle' => 'Zero Guesswork']));
        $this->put(route('platform.pages.update', 'cta'), $this->cms(['cta.title' => 'Pay your team', 'cta.button_label' => 'Get started']));

        $this->get(route('compliance'))->assertSee('Zero Guesswork');
        $this->get(route('features'))->assertSee('Pay your team')->assertSee('Get started');
    }

    public function test_site_settings_update_contact_details_footer_and_announcement(): void
    {
        $this->actingAs($this->superAdmin)->put(route('platform.settings.update'), $this->cms(['site.email' => 'not-an-email']))
            ->assertSessionHasErrors('cms.'.CmsForm::name('site.email'));

        $this->put(route('platform.settings.update'), $this->cms([
            'site.email' => 'hello@zamsmart.example',
            'site.phone' => '+260 211 000 111',
            'site.social_linkedin' => 'https://www.linkedin.com/company/zamsmart',
            'site.announcement_enabled' => '1',
            'site.announcement_text' => 'New: 2027 PAYE bands are live',
            'site.announcement_link_url' => 'https://zamsmart.example/publications',
        ]))->assertSessionHas('success');

        $this->get(route('contact.show'))->assertOk()
            ->assertSee('hello@zamsmart.example')
            ->assertSee('+260 211 000 111')
            ->assertSee('tel:+260211000111', false)
            ->assertSee('wa.me/260211000111', false);
        $this->visitor()->get(route('home'))
            ->assertSee('New: 2027 PAYE bands are live')
            ->assertSee('https://www.linkedin.com/company/zamsmart', false)
            ->assertSee('mailto:hello@zamsmart.example', false);

        $this->actingAs($this->superAdmin)->put(route('platform.settings.update'), $this->cms(['site.announcement_enabled' => '0']));
        $this->visitor()->get(route('home'))->assertDontSee('New: 2027 PAYE bands are live');
    }

    public function test_legal_pages_open_with_the_current_text_and_publish_cleaned_rich_text(): void
    {
        $this->actingAs($this->superAdmin)->get(route('platform.legal.edit', 'terms'))->assertOk()
            ->assertSee('Acceptance of Terms')
            ->assertSee('quill@1.3.7', false);

        $this->put(route('platform.legal.update', 'terms'), [
            'title' => 'Terms of', 'subtitle' => 'Service.', 'intro' => 'Updated terms.', 'effective' => 'January 2027',
            'body' => '<h2>1. New clause</h2><p>Be nice.<script>alert(1)</script></p>',
        ])->assertSessionHas('success');

        $this->get(route('legal.terms'))->assertOk()
            ->assertSee('<h2>1. New clause</h2>', false)
            ->assertSee('January 2027')
            ->assertSee('Terms of')
            ->assertDontSee('Acceptance of Terms')
            ->assertDontSee('alert(1)', false);

        $this->post(route('platform.legal.reset', 'terms'));
        $this->get(route('legal.terms'))->assertSee('Acceptance of Terms');
    }

    public function test_faqs_can_be_added_edited_hidden_reordered_and_deleted(): void
    {
        $this->get(route('how-it-works'))->assertSee('What counts as a blocker?');
        $this->actingAs($this->superAdmin);

        $this->post(route('platform.faqs.store'), ['question' => 'Is there a mobile app?', 'answer' => 'The portal works on any phone browser.', 'is_published' => '1']);
        $faq = Faq::where('question', 'Is there a mobile app?')->firstOrFail();
        $this->get(route('how-it-works'))->assertSee('Is there a mobile app?');

        $this->post(route('platform.faqs.move', $faq), ['direction' => 'up']);
        $this->assertSame(Faq::count() - 1, $faq->fresh()->sort_order);

        $this->put(route('platform.faqs.update', $faq), ['question' => 'Is there a mobile app?', 'answer' => 'Not yet.']); // unticked = hidden
        $this->get(route('how-it-works'))->assertDontSee('Is there a mobile app?');

        $this->delete(route('platform.faqs.destroy', $faq));
        $this->assertNull($faq->fresh());
    }

    public function test_enquiries_are_saved_and_can_be_answered_from_the_inbox(): void
    {
        $this->post(route('contact.send'), [
            'name' => 'Natasha Banda', 'email' => 'natasha@example.co.zm', 'phone' => '+260 977 123 456',
            'company' => 'Kitwe Traders', 'topic' => 'Request a Demo', 'message' => 'Please show us how payslips go out on WhatsApp.',
        ])->assertSessionHas('success');

        $inquiry = Inquiry::firstOrFail();
        $this->assertSame('new', $inquiry->status);

        $this->actingAs($this->superAdmin)->get(route('platform.dashboard'))->assertSee('Natasha Banda');
        $this->get(route('platform.inquiries.index'))->assertOk()->assertSee('Natasha Banda');
        $this->get(route('platform.inquiries.show', $inquiry))->assertOk()->assertSee('Please show us how payslips go out on WhatsApp.');
        $this->assertSame('open', $inquiry->fresh()->status);

        $this->post(route('platform.inquiries.reply', $inquiry), ['subject' => 'Your ZamSmart demo', 'body' => 'Happy to help — how about Tuesday at 10:00?'])
            ->assertSessionHas('success');
        Mail::assertSent(InquiryReplyMail::class, fn ($m) => $m->hasTo('natasha@example.co.zm') && str_contains($m->render(), 'how about Tuesday'));
        $this->assertSame('replied', $inquiry->fresh()->status);
        $this->assertCount(1, $inquiry->replies);

        $this->patch(route('platform.inquiries.update', $inquiry), ['status' => 'closed', 'notes' => 'Demo booked.']);
        $this->assertSame('Demo booked.', $inquiry->fresh()->notes);
        $this->get(route('platform.inquiries.index'))->assertDontSee('Natasha Banda'); // closed items leave the inbox
        $this->get(route('platform.inquiries.index', ['status' => 'closed']))->assertSee('Natasha Banda');

        $this->delete(route('platform.inquiries.destroy', $inquiry))->assertRedirect(route('platform.inquiries.index'));
        $this->assertSame(0, Inquiry::count());
    }

    public function test_a_failed_reply_email_is_not_recorded_as_sent(): void
    {
        $inquiry = Inquiry::create(['name' => 'A', 'email' => 'a@example.com', 'topic' => 'General Inquiry', 'message' => 'Hello there team', 'status' => 'open']);
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP down'));

        $this->actingAs($this->superAdmin)->post(route('platform.inquiries.reply', $inquiry), ['subject' => 'Hi', 'body' => 'Reply text'])
            ->assertSessionHasErrors('body');
        $this->assertSame(0, $inquiry->replies()->count());
        $this->assertSame('open', $inquiry->fresh()->status);
    }

    public function test_contact_enquiry_is_kept_even_if_the_alert_email_fails(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP down'));

        $this->post(route('contact.send'), [
            'name' => 'B', 'email' => 'b@example.com', 'topic' => 'Technical Support', 'message' => 'The portal will not load for me.',
        ])->assertSessionHas('success')->assertSessionHasNoErrors();
        $this->assertSame(1, Inquiry::count());
    }

    public function test_rich_text_keeps_editor_colours_on_formatted_text_but_strips_other_css(): void
    {
        $clean = \App\Support\RichText::clean(
            '<p><strong style="color: rgb(230, 0, 0);">red bold</strong> '
            .'<em style="background-color: #ffff00; position: fixed">highlight</em> '
            .'<a href="https://example.com" style="color: #0066cc; background: url(javascript:x)">link</a> '
            .'<u style="color: expression(alert(1))">u</u></p>'
            .'<h2 class="ql-align-center" style="color: rgb(0, 71, 178);">Heading</h2>'
        );

        $this->assertStringContainsString('<strong style="color: rgb(230, 0, 0)">red bold</strong>', $clean);
        $this->assertStringContainsString('<em style="background-color: #ffff00">highlight</em>', $clean);
        $this->assertStringContainsString('style="color: #0066cc"', $clean);
        $this->assertStringContainsString('<u>u</u>', $clean);
        $this->assertStringContainsString('<h2 class="ql-align-center" style="color: rgb(0, 71, 178)">', $clean);
        $this->assertStringNotContainsString('position', $clean);
        $this->assertStringNotContainsString('javascript', $clean);
        $this->assertStringNotContainsString('expression', $clean);
    }
}
