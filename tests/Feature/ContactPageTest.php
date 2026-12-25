<?php

namespace Tests\Feature;

use App\Mail\ContactInquiryMail;
use App\Models\Inquiry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_page_renders_and_sends_email(): void
    {
        Mail::fake();

        $this->get(route('contact.show'))
            ->assertOk()
            ->assertSee('Send us a message');

        $this->post(route('contact.send'), [
            'name' => 'Chanda Mulenga',
            'email' => 'chanda@example.co.zm',
            'phone' => '+260977112233',
            'company' => 'Copperbelt Logistics Ltd',
            'topic' => 'Request a Demo',
            'message' => 'We have 45 employees and would like a walkthrough of ZamSmart Payroll.',
        ])->assertRedirect();

        Mail::assertSent(ContactInquiryMail::class, function (ContactInquiryMail $mail) {
            return $mail->inquiry['email'] === 'chanda@example.co.zm'
                && $mail->hasReplyTo('chanda@example.co.zm', 'Chanda Mulenga');
        });

        $inquiry = Inquiry::firstOrFail();
        $this->assertSame('Request a Demo', $inquiry->topic);
        $this->assertSame(Inquiry::STATUS_NEW, $inquiry->status);
    }

    public function test_contact_form_validates_required_fields(): void
    {
        Mail::fake();

        $this->post(route('contact.send'), [
            'name' => '',
            'email' => 'not-an-email',
            'topic' => 'General Inquiry',
            'message' => 'Hi',
        ])->assertSessionHasErrors(['name', 'email', 'message']);

        Mail::assertNothingSent();
    }
}
