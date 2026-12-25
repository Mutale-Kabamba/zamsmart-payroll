<?php

namespace Tests\Feature;

use Tests\TestCase;

class SecurityAndSeoTest extends TestCase
{
    public function test_public_pages_include_security_headers_seo_geo_and_json_ld(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy')
            ->assertHeader('Content-Security-Policy')
            ->assertHeaderMissing('X-Robots-Tag')
            ->assertSee('lang="en-ZM"', false)
            ->assertSee('rel="canonical"', false)
            ->assertSee('og:locale', false)
            ->assertSee('geo.region', false)
            ->assertSee('ZM-09', false)
            ->assertSee('application/ld+json', false)
            ->assertSee('"@context":"https://schema.org"', false)
            ->assertSee('SoftwareApplication', false)
            ->assertSee('/llms.txt', false)
            ->assertSee('/sitemap.xml', false);
    }

    public function test_private_and_auth_routes_send_noindex_header(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertSee('noindex, nofollow', false);

        $this->get(route('register'))
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
    }

    public function test_sitemap_xml_lists_public_pages_and_excludes_private_routes(): void
    {
        $response = $this->get(route('sitemap'));

        $response->assertOk();
        $this->assertStringContainsString('application/xml', (string) $response->headers->get('Content-Type'));
        $response->assertSee('<urlset', false)
            ->assertSee(route('home'), false)
            ->assertSee(route('features'), false)
            ->assertSee(route('compliance'), false)
            ->assertSee(route('contact.show'), false)
            ->assertSee(route('legal.privacy'), false)
            ->assertDontSee('/platform', false)
            ->assertDontSee('/payroll', false);
    }

    public function test_llms_txt_and_llms_full_txt_are_served(): void
    {
        $this->get(route('llms'))
            ->assertOk()
            ->assertSee('# ZamSmart Payroll', false)
            ->assertSee('zamsmartpayroll@gmail.com', false)
            ->assertSee('/llms-full.txt', false);

        $this->get(route('llms.full'))
            ->assertOk()
            ->assertSee('Extended Reference for Answer Engines', false)
            ->assertSee('Republic of Zambia', false);
    }

    public function test_contact_page_includes_local_business_json_ld(): void
    {
        $this->get(route('contact.show'))
            ->assertOk()
            ->assertSee('ContactPage', false)
            ->assertSee('LocalBusiness', false)
            ->assertSee('+260772640546', false);
    }
}
