<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Support\CompanyBrand;
use App\Support\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BrandingController extends Controller
{
    public function index(): View
    {
        $company = Tenant::company();
        $brand = CompanyBrand::for($company);
        $templates = CompanyBrand::EMAIL_TEMPLATES;
        $palettes = CompanyBrand::PALETTES;
        $sidebarModes = CompanyBrand::SIDEBAR_MODES;
        $portalThemes = CompanyBrand::PORTAL_THEMES;
        $radii = CompanyBrand::RADII;
        $fonts = CompanyBrand::FONTS;
        $zamLogo = CompanyBrand::zamLogoDataUri();

        return view('admin.settings.branding', compact(
            'company', 'brand', 'templates', 'palettes', 'sidebarModes', 'portalThemes', 'radii', 'fonts', 'zamLogo'
        ));
    }

    public function update(Request $request): RedirectResponse
    {
        $company = Tenant::company();

        if (! CompanyBrand::isAllowed($company)) {
            return back()->withErrors(['branding' => 'Custom Branding is available only on Enterprise and Custom / Bureau plans.']);
        }

        $data = $request->validate([
            'brand_primary_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'brand_accent_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'brand_portal_theme' => ['nullable', Rule::in(array_keys(CompanyBrand::PORTAL_THEMES))],
            'brand_slug' => ['nullable', 'string', 'max:80', 'regex:/^[a-z0-9-]+$/', Rule::unique('company_profiles', 'brand_slug')->ignore($company->id)],
            'brand_sidebar_mode' => ['nullable', Rule::in(array_keys(CompanyBrand::SIDEBAR_MODES))],
            'brand_radius' => ['nullable', Rule::in(array_keys(CompanyBrand::RADII))],
            'brand_font' => ['nullable', Rule::in(array_keys(CompanyBrand::FONTS))],
            'brand_email_template' => ['required', Rule::in(array_keys(CompanyBrand::EMAIL_TEMPLATES))],
            'brand_footer_text' => ['nullable', 'string', 'max:255'],
            'brand_support_email' => ['nullable', 'email', 'max:150'],
            'brand_portal_greeting' => ['nullable', 'string', 'max:255'],
            'brand_hide_zamsmart_footer' => ['nullable', 'boolean'],
            'brand_logo' => ['nullable', 'image', 'max:2048'],
            'brand_logo_dark' => ['nullable', 'image', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
            'remove_logo_dark' => ['nullable', 'boolean'],
        ]);

        $logoPath = $company->brand_logo_path;
        if ($request->boolean('remove_logo') && $logoPath) {
            Storage::disk()->delete($logoPath);
            $logoPath = null;
        }
        if ($request->hasFile('brand_logo')) {
            if ($logoPath) {
                Storage::disk()->delete($logoPath);
            }
            $logoPath = \App\Support\ImageOptimizer::storeLogo($request->file('brand_logo'), $company->storagePath('branding'));
        }

        $logoDarkPath = $company->brand_logo_dark_path;
        if ($request->boolean('remove_logo_dark') && $logoDarkPath) {
            Storage::disk()->delete($logoDarkPath);
            $logoDarkPath = null;
        }
        if ($request->hasFile('brand_logo_dark')) {
            if ($logoDarkPath) {
                Storage::disk()->delete($logoDarkPath);
            }
            $logoDarkPath = \App\Support\ImageOptimizer::storeLogo($request->file('brand_logo_dark'), $company->storagePath('branding'));
        }

        $slug = ! empty($data['brand_slug'])
            ? strtolower(trim($data['brand_slug']))
            : ($company->brand_slug ?: \Illuminate\Support\Str::slug($company->name));

        $company->update([
            'brand_primary_color' => strtolower($data['brand_primary_color']),
            'brand_accent_color' => strtolower($data['brand_accent_color']),
            'brand_portal_theme' => $data['brand_portal_theme'] ?? 'default',
            'brand_slug' => $slug ?: null,
            'brand_sidebar_mode' => $data['brand_sidebar_mode'] ?? 'brand',
            'brand_radius' => $data['brand_radius'] ?? 'balanced',
            'brand_font' => $data['brand_font'] ?? 'titillium',
            'brand_email_template' => $data['brand_email_template'],
            'brand_footer_text' => $data['brand_footer_text'] ?? null,
            'brand_support_email' => $data['brand_support_email'] ?? null,
            'brand_portal_greeting' => $data['brand_portal_greeting'] ?? null,
            'brand_hide_zamsmart_footer' => $request->boolean('brand_hide_zamsmart_footer'),
            'brand_logo_path' => $logoPath,
            'brand_logo_dark_path' => $logoDarkPath,
        ]);

        ActivityLog::record('settings', 'Updated custom company branding', route('settings.branding.index'));

        return back()->with('success', 'Adaptive branding saved across your workspace, employee portal, PDFs, and email templates.');
    }

    public function reset(): RedirectResponse
    {
        $company = Tenant::company();
        if (! CompanyBrand::isAllowed($company)) {
            return back()->withErrors(['branding' => 'Custom Branding is available only on Enterprise and Custom / Bureau plans.']);
        }

        $company->update([
            'brand_primary_color' => null,
            'brand_accent_color' => null,
            'brand_portal_theme' => 'default',
            'brand_sidebar_mode' => 'brand',
            'brand_radius' => 'balanced',
            'brand_font' => 'titillium',
            'brand_email_template' => CompanyBrand::DEFAULT_EMAIL_TEMPLATE,
            'brand_footer_text' => null,
            'brand_support_email' => null,
            'brand_portal_greeting' => null,
            'brand_hide_zamsmart_footer' => false,
        ]);

        ActivityLog::record('settings', 'Reset company branding to ZamSmart defaults', route('settings.branding.index'));

        return back()->with('success', 'Branding reset to ZamSmart defaults.');
    }

    public function previewEmail(Request $request, string $template): Response
    {
        abort_unless(array_key_exists($template, CompanyBrand::EMAIL_TEMPLATES), 404);

        $company = Tenant::company();
        $brand = CompanyBrand::for($company);
        if ($brand['allowed']) {
            if ($request->filled('primary')) {
                $brand['primary'] = CompanyBrand::safeHex($request->query('primary'), $brand['primary']);
            }
            if ($request->filled('accent')) {
                $brand['accent'] = CompanyBrand::safeHex($request->query('accent'), $brand['accent']);
            }
            $brand['palette'] = CompanyBrand::palette($brand['primary'], $brand['accent'], $brand['sidebar_mode']);
        }

        $html = view('emails.layouts.branded', [
            'company' => $company,
            'brand' => $brand,
            'template' => $template,
            'heading' => 'Your December 2026 Payslip is Ready',
        ])->render();

        return response($html, 200, ['Content-Type' => 'text/html']);
    }

    public function logo(string $variant = 'light'): Response
    {
        $company = Tenant::company();
        $path = $variant === 'dark' ? $company?->brand_logo_dark_path : $company?->brand_logo_path;
        abort_unless($company && $path && Storage::disk()->exists($path), 404);

        return response(Storage::disk()->get($path), 200, [
            'Content-Type' => Storage::disk()->mimeType($path) ?: 'image/png',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /** Public company logo route so employees, branded login, and 2FA challenge can display it. */
    public function publicLogo(string $slug, string $variant = 'light'): Response
    {
        $company = \App\Models\CompanyProfile::where('brand_slug', strtolower(trim($slug)))->firstOrFail();
        abort_unless(CompanyBrand::isAllowed($company), 404);

        $path = $variant === 'dark'
            ? ($company->brand_logo_dark_path ?: $company->brand_logo_path)
            : ($company->brand_logo_path ?: $company->brand_logo_dark_path);

        abort_unless($path && Storage::disk()->exists($path), 404);

        return response(Storage::disk()->get($path), 200, [
            'Content-Type' => Storage::disk()->mimeType($path) ?: 'image/png',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    /** Public branded company login page at /login/{slug}. */
    public function brandedLogin(string $slug): Response|RedirectResponse
    {
        $company = \App\Models\CompanyProfile::where('brand_slug', strtolower(trim($slug)))->firstOrFail();
        $brand = CompanyBrand::for($company);
        abort_unless($brand['allowed'], 404);

        if (\Illuminate\Support\Facades\Auth::check()) {
            return redirect(\Illuminate\Support\Facades\Auth::user()->homeRoute());
        }

        $theme = in_array($brand['portal_theme'], ['curved', 'hub', 'minimal'], true)
            ? $brand['portal_theme']
            : 'curved';

        return response(view("auth.branded.{$theme}", [
            'company' => $company,
            'brand' => $brand,
            'isPreview' => false,
        ]))->withCookie(AuthController::brandCookie($company->brand_slug));
    }

    /** Live login page preview inside Settings -> Branding. */
    public function previewLogin(Request $request, string $theme): View
    {
        abort_unless(in_array($theme, ['curved', 'hub', 'minimal'], true), 404);

        $company = Tenant::company();
        $brand = CompanyBrand::for($company);
        if ($brand['allowed']) {
            if ($request->filled('primary')) {
                $brand['primary'] = CompanyBrand::safeHex($request->query('primary'), $brand['primary']);
            }
            if ($request->filled('accent')) {
                $brand['accent'] = CompanyBrand::safeHex($request->query('accent'), $brand['accent']);
            }
            $brand['palette'] = CompanyBrand::palette($brand['primary'], $brand['accent'], $brand['sidebar_mode']);
        }

        return view("auth.branded.{$theme}", [
            'company' => $company,
            'brand' => $brand,
            'isPreview' => true,
        ]);
    }
}
