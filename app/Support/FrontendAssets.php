<?php

namespace App\Support;

/**
 * Decides how pages get their CSS/JS.
 *
 * Normally the Vite build (public/build) serves compiled Tailwind and a bundled Alpine, so no
 * third-party script runs on payroll pages. If a deploy ever ships without `npm run build`,
 * pages fall back to the Tailwind/Alpine CDNs instead of failing with a missing-manifest error.
 */
final class FrontendAssets
{
    /** Test hook: force built (true) or CDN fallback (false). */
    public static ?bool $forceBuilt = null;

    public static function built(): bool
    {
        return self::$forceBuilt ?? (self::hot() !== null || is_file(public_path('build/manifest.json')));
    }

    /** Vite dev server origin when `npm run dev` is running, else null. */
    public static function hot(): ?string
    {
        $file = public_path('hot');

        return is_file($file) ? rtrim(trim((string) file_get_contents($file)), '/') : null;
    }

    /** Tailwind theme extension shared with tailwind.config.js. */
    public static function theme(): array
    {
        static $theme;

        return $theme ??= json_decode((string) file_get_contents(resource_path('css/tailwind-theme.json')), true) ?: [];
    }
}
