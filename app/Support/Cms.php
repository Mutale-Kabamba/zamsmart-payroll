<?php

namespace App\Support;

use App\Models\CmsEntry;
use Illuminate\Support\Facades\Cache;

/**
 * Reads and writes the editable content of the public website. Values saved by
 * the Super Admin override the defaults in config/cms.php.
 */
class Cms
{
    private const CACHE_KEY = 'cms.entries';

    /** @var array<string, ?string>|null */
    private static ?array $entries = null;

    /** @var array<string, array<string, mixed>>|null */
    private static ?array $fields = null;

    public static function get(string $key, ?string $fallback = null): ?string
    {
        $entries = self::entries();

        if (array_key_exists($key, $entries) && $entries[$key] !== null && $entries[$key] !== '') {
            return $entries[$key];
        }

        return self::fields()[$key]['default'] ?? $fallback;
    }

    /** Only the saved value, without falling back to the default (e.g. legal bodies). */
    public static function saved(string $key): ?string
    {
        $value = self::entries()[$key] ?? null;

        return $value === '' ? null : $value;
    }

    public static function enabled(string $key): bool
    {
        return (string) self::get($key) === '1';
    }

    /** @param array<string, ?string> $values */
    public static function save(array $values): void
    {
        foreach ($values as $key => $value) {
            CmsEntry::updateOrCreate(['key' => $key], ['value' => $value, 'updated_by' => auth()->id()]);
        }

        self::flush();
    }

    public static function forget(array $keys): void
    {
        CmsEntry::whereIn('key', $keys)->delete();
        self::flush();
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        self::$entries = null;
    }

    /** Every field defined in config/cms.php, keyed by its key. */
    public static function fields(): array
    {
        if (self::$fields !== null) {
            return self::$fields;
        }

        $fields = [];
        foreach (config('cms.pages', []) as $page) {
            foreach ($page['groups'] as $group) {
                foreach ($group as $field) {
                    $fields[$field['key']] = $field;
                }
            }
        }
        foreach (config('cms.settings', []) as $group) {
            foreach ($group as $field) {
                $fields[$field['key']] = $field;
            }
        }

        return self::$fields = $fields;
    }

    private static function entries(): array
    {
        if (self::$entries !== null) {
            return self::$entries;
        }

        // Before migrations have run (fresh install), fall back to the defaults.
        return self::$entries = rescue(
            fn () => Cache::rememberForever(self::CACHE_KEY, fn () => CmsEntry::pluck('value', 'key')->all()),
            [],
            report: false,
        );
    }
}
