<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\CompanySubscription;
use App\Models\User;
use App\Support\CompanyBrand;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomBrandingTest extends TestCase
{
    use RefreshDatabase;

    private function makeCompanyWithPlan(string $planSlug): array
    {
        $company = CompanyProfile::create([
            'name' => ucfirst($planSlug).' Corp',
            'status' => CompanyProfile::STATUS_APPROVED,
            'pay_day' => 28,
            'wcfcb_rate' => 0.015,
            'sdl_applicable' => true,
        ]);

        CompanySubscription::create([
            'company_profile_id' => $company->id,
            'plan_slug' => $planSlug,
            'billing_cycle' => 'monthly',
            'status' => 'active',
        ]);

        $admin = User::create([
            'name' => 'Admin',
            'email' => $planSlug.'@brand.test',
            'password' => bcrypt('password'),
            'role' => User::ROLE_ADMIN,
            'company_profile_id' => $company->id,
        ]);
        $admin->forceFill(['email_verified_at' => now()])->save();

        return [$company->fresh('subscription'), $admin];
    }

    public function test_growth_plan_is_locked_to_zamsmart_branding_and_footer_strip(): void
    {
        [$company, $admin] = $this->makeCompanyWithPlan('growth');
        Tenant::set($company);

        $this->assertFalse(CompanyBrand::isAllowed($company));
        $brand = CompanyBrand::for($company);
        $this->assertTrue($brand['show_zamsmart_footer']);
        $this->assertEquals('Payroll made easy, compliant & smart.', $brand['slogan']);
        $this->assertEquals('#05214f', $brand['primary']);

        // Cannot save custom branding on Growth plan
        $this->actingAs($admin)
            ->post(route('settings.branding.update'), [
                'brand_primary_color' => '#112233',
                'brand_accent_color' => '#ff6600',
                'brand_email_template' => 'bold_banner',
            ])
            ->assertSessionHasErrors('branding');

        // PDF footer shows ZamSmart dark-blue strip + slogan
        $footerHtml = view('pdf._brand-footer', ['company' => $company])->render();
        $this->assertStringContainsString('#05214f', $footerHtml);
        $this->assertStringContainsString('Payroll made easy, compliant &amp; smart.', $footerHtml);
    }

    public function test_enterprise_plan_can_customize_colors_email_template_and_footer(): void
    {
        [$company, $admin] = $this->makeCompanyWithPlan('enterprise');
        Tenant::set($company);

        $this->assertTrue(CompanyBrand::isAllowed($company));

        $this->actingAs($admin)
            ->get(route('settings.company'))
            ->assertOk()
            ->assertSee(route('settings.branding.index'), false)
            ->assertSee('Branding', false);

        $this->actingAs($admin)
            ->get(route('settings.branding.index'))
            ->assertOk()
            ->assertSee('Email Template Style', false);

        $this->actingAs($admin)
            ->post(route('settings.branding.update'), [
                'brand_primary_color' => '#1e293b',
                'brand_accent_color' => '#10b981',
                'brand_email_template' => 'bold_banner',
                'brand_footer_text' => 'Confidential — Enterprise Corp',
                'brand_hide_zamsmart_footer' => '1',
            ])
            ->assertRedirect();

        $company = $company->fresh('subscription');
        $brand = CompanyBrand::for($company);
        $this->assertEquals('#1e293b', $brand['primary']);
        $this->assertEquals('#10b981', $brand['accent']);
        $this->assertEquals('bold_banner', $brand['email_template']);
        $this->assertFalse($brand['show_zamsmart_footer']);

        // Custom PDF footer replaces ZamSmart strip
        $footerHtml = view('pdf._brand-footer', ['company' => $company])->render();
        $this->assertStringContainsString('Confidential — Enterprise Corp', $footerHtml);
        $this->assertStringNotContainsString('Payroll made easy, compliant &amp; smart.', $footerHtml);

        // All 8 email templates preview cleanly
        foreach (array_keys(CompanyBrand::EMAIL_TEMPLATES) as $tpl) {
            $this->actingAs($admin)
                ->get(route('settings.branding.email-preview', $tpl))
                ->assertOk();
        }
    }

    public function test_adaptive_contrast_engine_and_reset_to_defaults(): void
    {
        // Dark color -> white foreground text
        $darkPal = CompanyBrand::palette('#05214f', '#facc15', 'light');
        $this->assertEquals('#ffffff', $darkPal['on_primary']);
        $this->assertEquals('#0f172a', $darkPal['on_accent']);
        $this->assertTrue($darkPal['sidebar_is_light']);
        $this->assertGreaterThanOrEqual(4.5, $darkPal['primary_contrast_ratio']);

        // Light color -> dark slate foreground text
        $lightPal = CompanyBrand::palette('#fef08a', '#1e293b', 'brand');
        $this->assertEquals('#0f172a', $lightPal['on_primary']);
        $this->assertEquals('#ffffff', $lightPal['on_accent']);

        // White/pale brand colors MUST still produce crisp readable on-light ink & button backgrounds
        $whitePal = CompanyBrand::palette('#ffffff', '#f8fafc', 'light');
        $this->assertGreaterThanOrEqual(4.5, CompanyBrand::contrastRatio($whitePal['primary_on_light'], '#ffffff'));
        $this->assertGreaterThanOrEqual(4.5, CompanyBrand::contrastRatio($whitePal['accent_on_light'], '#ffffff'));
        $this->assertGreaterThanOrEqual(4.5, CompanyBrand::contrastRatio($whitePal['btn_primary_bg'], $whitePal['btn_primary_text']));
        $this->assertGreaterThanOrEqual(2.2, CompanyBrand::contrastRatio($whitePal['btn_primary_bg'], '#ffffff'));

        [$company, $admin] = $this->makeCompanyWithPlan('custom');
        Tenant::set($company);

        $this->actingAs($admin)
            ->post(route('settings.branding.update'), [
                'brand_primary_color' => '#064e3b',
                'brand_accent_color' => '#10b981',
                'brand_sidebar_mode' => 'light',
                'brand_radius' => 'rounded',
                'brand_font' => 'serif',
                'brand_email_template' => 'executive_dark',
                'brand_support_email' => 'hr@custom.co.zm',
                'brand_portal_greeting' => 'Welcome to Custom HR',
            ])
            ->assertRedirect();

        $company = $company->fresh('subscription');
        $brand = CompanyBrand::for($company);
        $this->assertEquals('light', $brand['sidebar_mode']);
        $this->assertEquals('rounded', $brand['radius_key']);
        $this->assertEquals('serif', $brand['font_key']);
        $this->assertEquals('hr@custom.co.zm', $brand['support_email']);
        $this->assertEquals('Welcome to Custom HR', $brand['portal_greeting']);

        // Reset restores defaults
        $this->actingAs($admin)->post(route('settings.branding.reset'))->assertRedirect();
        $resetBrand = CompanyBrand::for($company->fresh('subscription'));
        $this->assertEquals(CompanyBrand::DEFAULT_PRIMARY, $resetBrand['primary']);
        $this->assertEquals('brand', $resetBrand['sidebar_mode']);
        $this->assertEquals('balanced', $resetBrand['radius_key']);
        $this->assertEquals('default', $resetBrand['portal_theme']);
        $this->assertTrue($resetBrand['show_zamsmart_footer']);
    }

    public function test_portal_themes_and_branded_login_pages_work_for_enterprise_and_block_growth(): void
    {
        [$enterprise, $entAdmin] = $this->makeCompanyWithPlan('enterprise');
        Tenant::set($enterprise);

        $this->actingAs($entAdmin)
            ->post(route('settings.branding.update'), [
                'brand_primary_color' => '#3b0764',
                'brand_accent_color' => '#a855f7',
                'brand_portal_theme' => 'curved',
                'brand_slug' => 'acme-zambia',
                'brand_email_template' => 'classic_navy',
                'brand_portal_greeting' => 'Hello Acme Team',
            ])
            ->assertRedirect();

        // Live preview works for all 3 custom themes
        foreach (['curved', 'hub', 'minimal'] as $theme) {
            $this->actingAs($entAdmin)
                ->get(route('settings.branding.login-preview', $theme))
                ->assertOk()
                ->assertSee('Hello Acme Team', false);
        }

        // Public branded login page works for Enterprise slug (when signed out)
        auth()->logout();
        $this->get(route('login.branded', 'acme-zambia'))
            ->assertOk()
            ->assertSee('Hello Acme Team', false)
            ->assertSee('enhancePasswordInputs', false);

        // Authenticated portal injects data-zs-theme="curved"
        $entAdmin->unsetRelation('company');
        $this->actingAs($entAdmin->fresh('company.subscription'))
            ->get(route('settings.branding.index'))
            ->assertOk()
            ->assertSee('data-zs-theme="curved"', false);

        // Non-enterprise company slug returns 404
        [$growth] = $this->makeCompanyWithPlan('growth');
        $growth->update(['brand_slug' => 'growth-co', 'brand_portal_theme' => 'hub']);
        $this->get(route('login.branded', 'growth-co'))->assertNotFound();
    }

    public function test_branded_login_authentication_tenant_isolation_and_auto_routing(): void
    {
        [$enterprise, $entAdmin] = $this->makeCompanyWithPlan('enterprise');
        $enterprise->update(['brand_slug' => 'acme-login', 'brand_portal_theme' => 'hub']);

        [$otherCompany, $otherAdmin] = $this->makeCompanyWithPlan('growth');

        // Form posts to login.branded.post and sets remembered company cookie
        $this->get(route('login.branded', 'acme-login'))
            ->assertOk()
            ->assertSee(route('login.branded.post', 'acme-login'), false)
            ->assertCookie(CompanyBrand::BRAND_COOKIE, 'acme-login');

        // Member of ANOTHER company is blocked from signing in at /login/acme-login
        $this->from(route('login.branded', 'acme-login'))
            ->post(route('login.branded.post', 'acme-login'), [
                'email' => $otherAdmin->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('login.branded', 'acme-login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // Member of the matching company signs in cleanly and gets the cookie
        $this->post(route('login.branded.post', 'acme-login'), [
            'email' => $entAdmin->email,
            'password' => 'password',
        ])
            ->assertRedirect()
            ->assertCookie(CompanyBrand::BRAND_COOKIE, 'acme-login');
        $this->assertAuthenticatedAs($entAdmin);

        // Already-authenticated user visiting /login/acme-login is redirected home
        $this->get(route('login.branded', 'acme-login'))->assertRedirect();

        // Logout sends Enterprise user straight back to /login/acme-login
        $this->post(route('logout'))
            ->assertRedirect(route('login.branded', 'acme-login'))
            ->assertCookie(CompanyBrand::BRAND_COOKIE, 'acme-login');
        $this->assertGuest();

        // /login with cookie auto-routes to /login/acme-login
        $this->withCookie(CompanyBrand::BRAND_COOKIE, 'acme-login')
            ->get(route('login'))
            ->assertRedirect(route('login.branded', 'acme-login'));

        // /login?company=acme-login redirects to /login/acme-login
        $this->get(route('login', ['company' => 'acme-login']))
            ->assertRedirect(route('login.branded', 'acme-login'));

        // /login?standard=1 clears cookie and shows standard login
        $this->withCookie(CompanyBrand::BRAND_COOKIE, 'acme-login')
            ->get(route('login', ['standard' => 1]))
            ->assertOk()
            ->assertCookieExpired(CompanyBrand::BRAND_COOKIE);

        // Branded login URL helper resolves correctly per plan
        $this->assertEquals(route('login.branded', 'acme-login'), CompanyBrand::loginUrl($enterprise->fresh('subscription')));
        $this->assertEquals(route('login'), CompanyBrand::loginUrl($otherCompany->fresh('subscription')));
    }

    public function test_uploaded_logo_and_themed_two_factor_challenge_apply_everywhere(): void
    {
        \Illuminate\Support\Facades\Storage::fake();

        [$enterprise, $entAdmin] = $this->makeCompanyWithPlan('enterprise');
        $logoPath = $enterprise->storagePath('branding/logo.png');
        \Illuminate\Support\Facades\Storage::disk()->put($logoPath, 'fake-png-bytes');

        $enterprise->update([
            'brand_slug' => 'logo-co',
            'brand_portal_theme' => 'minimal',
            'brand_primary_color' => '#064e3b',
            'brand_accent_color' => '#10b981',
            'brand_logo_path' => $logoPath,
        ]);

        // Public logo endpoint works for both light and dark (falls back to light)
        $this->get(route('brand.logo.public', ['slug' => 'logo-co', 'variant' => 'light']))
            ->assertOk()
            ->assertSee('fake-png-bytes', false);
        $this->get(route('brand.logo.public', ['slug' => 'logo-co', 'variant' => 'dark']))
            ->assertOk()
            ->assertSee('fake-png-bytes', false);

        // Branded login displays the uploaded logo
        $this->get(route('login.branded', 'logo-co'))
            ->assertOk()
            ->assertSee('/brand-logo/logo-co/', false);

        // Employee portal displays the uploaded logo (no 403!)
        $employeeUser = User::create([
            'name' => 'Portal Employee',
            'email' => 'emp@logoco.test',
            'password' => bcrypt('password'),
            'role' => User::ROLE_EMPLOYEE,
            'company_profile_id' => $enterprise->id,
        ]);
        $employeeUser->forceFill(['email_verified_at' => now()])->save();

        \App\Models\Employee::create([
            'company_profile_id' => $enterprise->id,
            'user_id' => $employeeUser->id,
            'staff_no' => 'EMP-LOGO-1',
            'first_name' => 'Portal',
            'last_name' => 'Employee',
            'job_title' => 'Officer',
            'hire_date' => '2026-01-01',
            'email' => 'emp@logoco.test',
            'status' => 'active',
        ]);

        $this->actingAs($employeeUser->fresh('company.subscription'))
            ->get(route('portal.index'))
            ->assertOk()
            ->assertSee('/brand-logo/logo-co/', false);

        // Themed 2FA challenge renders company theme, logo, and back link to /login/logo-co
        auth()->logout();
        $this->withSession([
            \App\Http\Controllers\TwoFactorChallengeController::SESSION_KEY => [
                'id' => $entAdmin->id,
                'remember' => false,
                'expires' => now()->addMinutes(5)->timestamp,
            ],
        ])
            ->get(route('two-factor.challenge'))
            ->assertOk()
            ->assertSee('/brand-logo/logo-co/', false)
            ->assertSee('#10b981', false)
            ->assertSee(route('login.branded', 'logo-co'), false);

        // Non-enterprise company logo endpoint returns 404
        [$growth] = $this->makeCompanyWithPlan('growth');
        $growth->update(['brand_slug' => 'growth-logo', 'brand_logo_path' => $logoPath]);
        $this->get(route('brand.logo.public', ['slug' => 'growth-logo', 'variant' => 'light']))->assertNotFound();
    }
}
