<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Cleans HTML from the rich text editor (Quill) before it is saved or shown on
 * the public site. Only formatting tags survive; scripts, event handlers,
 * iframes, unsafe links and arbitrary CSS are removed.
 */
class RichText
{
    /** Quill's formatting classes that we style on the site. */
    private const CLASS_PATTERN = '/^ql-(align-(center|right|justify)|indent-[1-8]|size-(small|large|huge)|syntax)$/';

    /** Only text colour and highlight are kept from inline styles, with plain colour values. */
    private const STYLE_PROPERTIES = ['color', 'background-color'];

    private const COLOR_PATTERN = '/^(#[0-9a-f]{3,8}|rgba?\(\s*[\d.]+%?\s*,\s*[\d.]+%?\s*,\s*[\d.]+%?\s*(,\s*[\d.]+\s*)?\))$/i';

    private static ?HtmlSanitizer $sanitizer = null;

    public static function clean(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $clean = self::sanitizer()->sanitize($html);

        $clean = preg_replace_callback('/\sclass="([^"]*)"/', function (array $m) {
            $keep = array_filter(preg_split('/\s+/', html_entity_decode($m[1])), fn ($c) => preg_match(self::CLASS_PATTERN, $c));

            return $keep ? ' class="'.e(implode(' ', $keep)).'"' : '';
        }, $clean);

        return preg_replace_callback('/\sstyle="([^"]*)"/', function (array $m) {
            $keep = [];
            foreach (explode(';', html_entity_decode($m[1])) as $declaration) {
                [$property, $value] = array_map('trim', explode(':', $declaration, 2) + [1 => '']);
                if (in_array(strtolower($property), self::STYLE_PROPERTIES, true) && preg_match(self::COLOR_PATTERN, $value)) {
                    $keep[] = strtolower($property).': '.$value;
                }
            }

            return $keep ? ' style="'.e(implode('; ', $keep)).'"' : '';
        }, $clean);
    }

    /** True when the editor content has no visible text (e.g. Quill's empty "<p><br></p>"). */
    public static function isBlank(?string $html): bool
    {
        return self::plainText($html) === '';
    }

    /** Readable plain text, with spaces where blocks and line breaks were. */
    public static function plainText(?string $html): string
    {
        $text = preg_replace('/<(br|\/p|\/h[1-6]|\/li|\/blockquote|\/pre|\/div)\b[^>]*>/i', ' ', (string) $html);
        $text = html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $text));
    }

    private static function sanitizer(): HtmlSanitizer
    {
        if (self::$sanitizer) {
            return self::$sanitizer;
        }

        $config = (new HtmlSanitizerConfig)
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowRelativeLinks(false)
            ->forceAttribute('a', 'rel', 'noopener noreferrer')
            ->forceAttribute('a', 'target', '_blank')
            ->withMaxInputLength(200000);

        // Quill puts colour/highlight on whichever element wraps the text (e.g. <strong style="color: ...">),
        // so style is allowed on every formatting element; the filter in clean() keeps only colours.
        foreach (['p', 'h2', 'h3', 'h4', 'blockquote', 'ul', 'ol', 'li', 'pre'] as $block) {
            $config = $config->allowElement($block, ['class', 'style']);
        }
        foreach (['br', 'hr'] as $void) {
            $config = $config->allowElement($void);
        }
        foreach (['strong', 'b', 'em', 'i', 'u', 's', 'sub', 'sup', 'code'] as $inline) {
            $config = $config->allowElement($inline, ['class', 'style']);
        }
        $config = $config
            ->allowElement('span', ['class', 'style'])
            ->allowElement('a', ['href', 'title', 'style']);

        foreach (['table', 'thead', 'tbody', 'tr'] as $table) {
            $config = $config->allowElement($table);
        }
        foreach (['th', 'td'] as $cell) {
            $config = $config->allowElement($cell, ['colspan', 'rowspan']);
        }

        // Layout wrappers (e.g. pasted from a web page) are removed but their text is kept.
        // Anything not listed here or above, such as script, style and iframe, is dropped entirely.
        foreach (['div', 'section', 'article', 'header', 'footer', 'main', 'aside', 'nav', 'figure', 'figcaption',
            'h1', 'h5', 'h6', 'small', 'mark', 'font', 'center', 'label', 'abbr', 'cite', 'q', 'del', 'ins', 'dl', 'dt', 'dd', 'caption'] as $wrapper) {
            $config = $config->blockElement($wrapper);
        }

        return self::$sanitizer = new HtmlSanitizer($config);
    }
}
