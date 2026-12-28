<?php

namespace App\Support;

use App\Models\CompanyProfile;

/**
 * Resolves an employer's adaptive branding (WCAG contrast-safe tokens, derived hover/soft shades,
 * 1-click palettes, sidebar mode, corner radius, typography, support email, portal greeting,
 * 8 email templates, and custom PDF footer).
 *
 * Strictly gated to Enterprise & Custom / Bureau plans even during the free promo window.
 */
class CompanyBrand
{
    public const DEFAULT_PRIMARY = '#05214f';

    public const DEFAULT_ACCENT = '#4aa8ff';

    public const DEFAULT_EMAIL_TEMPLATE = 'classic_navy';

    public const BRAND_COOKIE = 'zs_brand_slug';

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

    /** @var array<string, array{name: string, primary: string, accent: string}> */
    public const PALETTES = [
        'zamsmart' => ['name' => 'ZamSmart Navy', 'primary' => '#05214f', 'accent' => '#4aa8ff'],
        'emerald_bank' => ['name' => 'Emerald Bank', 'primary' => '#064e3b', 'accent' => '#10b981'],
        'copper_mine' => ['name' => 'Copper Mine', 'primary' => '#431407', 'accent' => '#ea580c'],
        'charcoal_legal' => ['name' => 'Charcoal Legal', 'primary' => '#18181b', 'accent' => '#71717a'],
        'royal_indigo' => ['name' => 'Royal Indigo', 'primary' => '#1e1b4b', 'accent' => '#6366f1'],
        'warm_terracotta' => ['name' => 'Warm Terracotta', 'primary' => '#7c2d12', 'accent' => '#f59e0b'],
        'forest_ngo' => ['name' => 'Forest NGO', 'primary' => '#14532d', 'accent' => '#84cc16'],
    ];

    public const SIDEBAR_MODES = [
        'brand' => 'Solid Brand Color',
        'dark' => 'Dark Slate (#0f172a)',
        'light' => 'Clean Light (White)',
    ];

    public const RADII = [
        'sharp' => ['label' => 'Sharp', 'card' => '2px', 'btn' => '2px'],
        'balanced' => ['label' => 'Balanced', 'card' => '10px', 'btn' => '8px'],
        'rounded' => ['label' => 'Rounded', 'card' => '16px', 'btn' => '999px'],
    ];

    public const FONTS = [
        'titillium' => ['label' => 'Titillium Web', 'css' => '"Titillium Web", ui-sans-serif, system-ui, sans-serif', 'pdf' => 'DejaVu Sans'],
        'sans' => ['label' => 'Inter / Clean Sans', 'css' => 'Inter, ui-sans-serif, system-ui, sans-serif', 'pdf' => 'DejaVu Sans'],
        'serif' => ['label' => 'Classic Serif', 'css' => 'Georgia, "Times New Roman", serif', 'pdf' => 'DejaVu Serif'],
    ];

    /** @var array<string, array{name: string, desc: string, tag: string}> */
    public const PORTAL_THEMES = [
        'default' => ['name' => 'ZamSmart Default', 'desc' => 'Flat solid navy shell with crisp hairline borders.', 'tag' => 'Standard'],
        'curved' => ['name' => 'Curved Brand Shell', 'desc' => 'Solid brand sidebar with rounded white active-tab cutout & curved login.', 'tag' => 'Jobie-inspired'],
        'hub' => ['name' => 'Light HR Hub', 'desc' => 'Crisp white sidebar, soft greeting bar & structured quick-access layout.', 'tag' => 'Creativo-inspired'],
        'minimal' => ['name' => 'Soft Minimal', 'desc' => 'Airy canvas, solid accent active pill & centered minimal avatar footer.', 'tag' => 'Niond-inspired'],
    ];

    public static function isAllowed(?CompanyProfile $company): bool
    {
        if (! $company) {
            return false;
        }

        $plan = strtolower((string) ($company->subscription?->plan_slug ?? 'starter'));

        return in_array($plan, ['enterprise', 'custom'], true);
    }

    /**
     * @return array<string, mixed>
     */
    public static function for(?CompanyProfile $company): array
    {
        $allowed = self::isAllowed($company);

        $primary = $allowed ? self::safeHex($company?->brand_primary_color, self::DEFAULT_PRIMARY) : self::DEFAULT_PRIMARY;
        $accent = $allowed ? self::safeHex($company?->brand_accent_color, self::DEFAULT_ACCENT) : self::DEFAULT_ACCENT;
        $sidebarMode = $allowed && array_key_exists((string) $company?->brand_sidebar_mode, self::SIDEBAR_MODES)
            ? (string) $company->brand_sidebar_mode
            : 'brand';
        $radiusKey = $allowed && array_key_exists((string) $company?->brand_radius, self::RADII)
            ? (string) $company->brand_radius
            : 'balanced';
        $fontKey = $allowed && array_key_exists((string) $company?->brand_font, self::FONTS)
            ? (string) $company->brand_font
            : 'titillium';
        $template = $allowed && array_key_exists((string) $company?->brand_email_template, self::EMAIL_TEMPLATES)
            ? (string) $company->brand_email_template
            : self::DEFAULT_EMAIL_TEMPLATE;
        $portalTheme = $allowed && array_key_exists((string) $company?->brand_portal_theme, self::PORTAL_THEMES)
            ? (string) $company->brand_portal_theme
            : 'default';

        $palette = self::palette($primary, $accent, $sidebarMode);

        return [
            'allowed' => $allowed,
            'primary' => $primary,
            'accent' => $accent,
            'palette' => $palette,
            'sidebar_mode' => $sidebarMode,
            'portal_theme' => $portalTheme,
            'slug' => $allowed ? ($company?->brand_slug ?: null) : null,
            'radius_key' => $radiusKey,
            'radius' => self::RADII[$radiusKey],
            'font_key' => $fontKey,
            'font' => self::FONTS[$fontKey],
            'email_template' => $template,
            'logo_path' => $allowed ? $company?->brand_logo_path : null,
            'logo_dark_path' => $allowed ? $company?->brand_logo_dark_path : null,
            'footer_text' => ($allowed && $company?->brand_footer_text) ? trim($company->brand_footer_text) : null,
            'show_zamsmart_footer' => ! ($allowed && (bool) $company?->brand_hide_zamsmart_footer),
            'support_email' => $allowed ? ($company?->brand_support_email ?: null) : null,
            'portal_greeting' => $allowed ? ($company?->brand_portal_greeting ?: null) : null,
            'slogan' => self::ZAMSMART_SLOGAN,
        ];
    }

    /**
     * Derives contrast-safe foreground text colors, hover shades, and soft tints from primary & accent.
     *
     * @return array<string, mixed>
     */
    public static function palette(string $primary, string $accent, string $sidebarMode = 'brand'): array
    {
        $onPrimary = self::contrastText($primary);
        $onAccent = self::contrastText($accent);
        $primaryHover = self::shiftLuminance($primary, self::luminance($primary) > 0.4 ? -0.10 : 0.12);
        $accentHover = self::shiftLuminance($accent, self::luminance($accent) > 0.4 ? -0.10 : 0.12);

        $sidebarBg = match ($sidebarMode) {
            'dark' => '#0f172a',
            'light' => '#ffffff',
            default => $primary,
        };
        $sidebarText = self::contrastText($sidebarBg);
        $sidebarIsLight = $sidebarText !== '#ffffff';

        // Guaranteed readable ink & button colors even when brand primary/accent is white or very pale.
        $primaryOnLight = self::readableOnLight($primary, '#0f172a', 4.5);
        $accentOnLight = self::readableOnLight($accent, '#1e293b', 4.5);
        $btnPrimaryBg = self::contrastRatio($primary, '#ffffff') >= 2.2
            ? $primary
            : (self::contrastRatio($accent, '#ffffff') >= 2.2 ? $accent : '#0f172a');
        $btnPrimaryText = self::contrastText($btnPrimaryBg);
        $btnPrimaryHover = self::shiftLuminance($btnPrimaryBg, self::luminance($btnPrimaryBg) > 0.4 ? -0.10 : 0.12);

        return [
            'on_primary' => $onPrimary,
            'on_accent' => $onAccent,
            'primary_on_light' => $primaryOnLight,
            'accent_on_light' => $accentOnLight,
            'btn_primary_bg' => $btnPrimaryBg,
            'btn_primary_text' => $btnPrimaryText,
            'btn_primary_hover' => $btnPrimaryHover,
            'primary_hover' => $primaryHover,
            'accent_hover' => $accentHover,
            'primary_soft' => self::mix($primary, '#ffffff', 0.90),
            'accent_soft' => self::mix($accent, '#ffffff', 0.88),
            'primary_border' => self::mix($primary, '#ffffff', 0.72),
            'primary_contrast_ratio' => round(self::contrastRatio($primary, $onPrimary), 2),
            'accent_contrast_ratio' => round(self::contrastRatio($accent, $onAccent), 2),
            'sidebar_bg' => $sidebarBg,
            'sidebar_text' => $sidebarText,
            'sidebar_muted' => $sidebarIsLight ? '#475569' : 'rgba(255,255,255,0.70)',
            'sidebar_border' => $sidebarIsLight ? '#e2e8f0' : 'rgba(255,255,255,0.12)',
            'sidebar_active_bg' => $sidebarIsLight ? self::mix($primaryOnLight, '#ffffff', 0.90) : 'rgba(255,255,255,0.14)',
            'sidebar_is_light' => $sidebarIsLight,
        ];
    }

    /**
     * Ensures a color has at least $minContrast against pure white (#ffffff)
     * so links, headings, amounts, and tabs never turn invisible on white surfaces.
     */
    public static function readableOnLight(string $hex, string $fallback = '#0f172a', float $minContrast = 4.5): string
    {
        $candidate = self::safeHex($hex, $fallback);
        if (self::contrastRatio($candidate, '#ffffff') >= $minContrast) {
            return $candidate;
        }

        // If very pale/desaturated (like white or off-white), jump straight to crisp dark slate fallback.
        [$r, $g, $b] = self::hexToRgb($candidate);
        if (max($r, $g, $b) - min($r, $g, $b) < 20 && self::luminance($candidate) > 0.65) {
            return $fallback;
        }

        for ($i = 1; $i <= 10; $i++) {
            $darkened = self::shiftLuminance($candidate, -$i * 0.10);
            if (self::contrastRatio($darkened, '#ffffff') >= $minContrast) {
                return $darkened;
            }
        }

        return $fallback;
    }

    public static function contrastText(string $hex): string
    {
        return self::contrastRatio($hex, '#ffffff') >= self::contrastRatio($hex, '#0f172a')
            ? '#ffffff'
            : '#0f172a';
    }

    public static function contrastRatio(string $hexA, string $hexB): float
    {
        $l1 = self::luminance($hexA);
        $l2 = self::luminance($hexB);
        $lighter = max($l1, $l2);
        $darker = min($l1, $l2);

        return ($lighter + 0.05) / ($darker + 0.05);
    }

    public static function luminance(string $hex): float
    {
        [$r, $g, $b] = self::hexToRgb($hex);
        $convert = function (int $c): float {
            $v = $c / 255.0;

            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        };

        return 0.2126 * $convert($r) + 0.7152 * $convert($g) + 0.0722 * $convert($b);
    }

    public static function shiftLuminance(string $hex, float $amount): string
    {
        [$r, $g, $b] = self::hexToRgb($hex);
        $adjust = fn (int $c) => (int) max(0, min(255, round($amount >= 0 ? $c + (255 - $c) * $amount : $c * (1 + $amount))));

        return sprintf('#%02x%02x%02x', $adjust($r), $adjust($g), $adjust($b));
    }

    public static function mix(string $hexA, string $hexB, float $weightB = 0.5): string
    {
        [$r1, $g1, $b1] = self::hexToRgb($hexA);
        [$r2, $g2, $b2] = self::hexToRgb($hexB);
        $w = max(0.0, min(1.0, $weightB));

        return sprintf(
            '#%02x%02x%02x',
            (int) round($r1 * (1 - $w) + $r2 * $w),
            (int) round($g1 * (1 - $w) + $g2 * $w),
            (int) round($b1 * (1 - $w) + $b2 * $w),
        );
    }

    /** "r g b" channels for CSS variables used as rgb(var(--x) / <alpha-value>) in Tailwind. */
    public static function rgbChannels(string $hex): string
    {
        return implode(' ', self::hexToRgb($hex));
    }

    /** @return array{0: int, 1: int, 2: int} */
    private static function hexToRgb(string $hex): array
    {
        $hex = ltrim(self::safeHex($hex, self::DEFAULT_PRIMARY), '#');

        return [
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        ];
    }

    public static function zamLogoDataUri(): ?string
    {
        $path = public_path('img/Zamlogo.png');
        if (! is_file($path)) {
            return null;
        }

        $data = @file_get_contents($path);

        return $data === false ? null : 'data:image/png;base64,'.base64_encode($data);
    }

    public static function safeHex(?string $hex, string $fallback): string
    {
        $hex = trim((string) $hex);

        return preg_match('/^#[0-9a-fA-F]{6}$/', $hex) ? strtolower($hex) : $fallback;
    }

    /** Returns the company's custom login slug when eligible for Custom Branding, else null. */
    public static function loginSlug(?CompanyProfile $company): ?string
    {
        if (! self::isAllowed($company)) {
            return null;
        }

        $slug = strtolower(trim((string) ($company?->brand_slug ?? '')));

        return $slug !== '' && preg_match('/^[a-z0-9-]+$/', $slug) ? $slug : null;
    }

    /** Returns the company's branded login URL when eligible, else the standard ZamSmart login URL. */
    public static function loginUrl(?CompanyProfile $company): string
    {
        $slug = self::loginSlug($company);

        return $slug ? route('login.branded', $slug) : route('login');
    }

    /**
     * Returns the URL for the company's uploaded logo (with automatic fallback to the other variant
     * if only one logo was uploaded), or null if no logo is set or plan is ineligible.
     */
    public static function logoUrl(?CompanyProfile $company, string $variant = 'light'): ?string
    {
        if (! self::isAllowed($company)) {
            return null;
        }

        $primaryPath = $variant === 'dark' ? $company?->brand_logo_dark_path : $company?->brand_logo_path;
        $fallbackPath = $variant === 'dark' ? $company?->brand_logo_path : $company?->brand_logo_dark_path;
        $chosenVariant = $primaryPath ? $variant : ($fallbackPath ? ($variant === 'dark' ? 'light' : 'dark') : null);

        if (! $chosenVariant) {
            return null;
        }

        $slug = self::loginSlug($company);
        $v = $company?->updated_at?->timestamp ?? 1;

        if ($slug) {
            return route('brand.logo.public', ['slug' => $slug, 'variant' => $chosenVariant]).'?v='.$v;
        }

        // If no slug is set yet, fall back to authenticated route for staff viewing their own branding
        return auth()->check() && auth()->user()->can('manage-settings')
            ? route('settings.branding.logo', $chosenVariant).'?v='.$v
            : null;
    }
}
