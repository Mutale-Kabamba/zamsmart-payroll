<?php

namespace App\Support;

use App\Models\CompanyProfile;

/**
 * Resolves an employer's branding (colors, logo, 8 email templates, custom PDF footer).
 * Strictly gated to Enterprise & Custom / Bureau plans even during the free promo window.
 */
class CompanyBrand
{
    public const DEFAULT_PRIMARY = '#05214f';

    public const DEFAULT_ACCENT = '#4aa8ff';

    public const DEFAULT_EMAIL_TEMPLATE = 'classic_navy';

    public const ZAMSMART_SLOGAN = 'Payroll made easy, compliant & smart.';

    /** @var array<string, array{name: string, desc: string}> */
    public const EMAIL_TEMPLATES = [
        'classic_navy' => ['name' => 'Classic Navy', 'desc' => 'Solid dark header bar, clean white card, crisp accent rule.'],
        'minimal_clean' => ['name' => 'Minimal Clean', 'desc' => 'Pure white canvas, thin top accent line, generous spacing.'],
        'modern_split' => ['name' => 'Modern Split', 'desc' => 'Branded left accent stripe with compact metadata header.'],
        'bold_banner' => ['name' => 'Bold Banner', 'desc' => 'Full-width primary hero header with centered brand mark.'],
        'corporate_ledger' => ['name' => 'Corporate Ledger', 'desc' => 'Structured bordered card built for finance & payslips.'],
        'executive_dark' => ['name' => 'Executive Dark', 'desc' => 'Deep slate header with refined light/accent typography.'],
        'warm_friendly' => ['name' => 'Warm Friendly', 'desc' => 'Soft rounded card and tinted frame for approachable HR notes.'],
        'compact_utility' => ['name' => 'Compact Utility', 'desc' => 'Tight, high-density layout optimized for mobile screens.'],
    ];

    /**
     * Strictly checks whether the company's plan is Enterprise or Custom / Bureau
     * (intentionally ignores the global free-until-April-2027 promo bypass).
     */
    public static function isAllowed(?CompanyProfile $company): bool
    {
        if (! $company) {
            return false;
        }

        $plan = strtolower((string) ($company->subscription?->plan_slug ?? 'starter'));

        return in_array($plan, ['enterprise', 'custom'], true);
    }

    /**
     * @return array{
     *     allowed: bool,
     *     primary: string,
     *     accent: string,
     *     email_template: string,
     *     logo_path: ?string,
     *     footer_text: ?string,
     *     show_zamsmart_footer: bool,
     *     slogan: string,
     * }
     */
    public static function for(?CompanyProfile $company): array
    {
        $allowed = self::isAllowed($company);

        if (! $allowed || ! $company) {
            return [
                'allowed' => false,
                'primary' => self::DEFAULT_PRIMARY,
                'accent' => self::DEFAULT_ACCENT,
                'email_template' => self::DEFAULT_EMAIL_TEMPLATE,
                'logo_path' => null,
                'footer_text' => null,
                'show_zamsmart_footer' => true,
                'slogan' => self::ZAMSMART_SLOGAN,
            ];
        }

        $primary = self::safeHex($company->brand_primary_color, self::DEFAULT_PRIMARY);
        $accent = self::safeHex($company->brand_accent_color, self::DEFAULT_ACCENT);
        $template = array_key_exists((string) $company->brand_email_template, self::EMAIL_TEMPLATES)
            ? (string) $company->brand_email_template
            : self::DEFAULT_EMAIL_TEMPLATE;

        return [
            'allowed' => true,
            'primary' => $primary,
            'accent' => $accent,
            'email_template' => $template,
            'logo_path' => $company->brand_logo_path,
            'footer_text' => $company->brand_footer_text ? trim($company->brand_footer_text) : null,
            'show_zamsmart_footer' => ! (bool) $company->brand_hide_zamsmart_footer,
            'slogan' => self::ZAMSMART_SLOGAN,
        ];
    }

    /** Base64 data URI for Zamlogo.png so DomPDF always embeds it cleanly offline. */
    public static function zamLogoDataUri(): ?string
    {
        $path = public_path('img/Zamlogo.png');
        if (! is_file($path)) {
            return null;
        }

        $data = @file_get_contents($path);
        if ($data === false) {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode($data);
    }

    public static function safeHex(?string $hex, string $fallback): string
    {
        $hex = trim((string) $hex);

        return preg_match('/^#[0-9a-fA-F]{6}$/', $hex) ? strtolower($hex) : $fallback;
    }
}
