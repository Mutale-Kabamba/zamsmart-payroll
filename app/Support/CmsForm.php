<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/** Validates and saves a group of CMS fields (pages and site settings share this). */
class CmsForm
{
    /**
     * @param  array<int, array<string, mixed>>  $fields
     * @return int number of fields changed
     */
    public static function save(Request $request, array $fields): int
    {
        $input = (array) $request->input('cms', []);
        $rules = [];
        $attributes = [];

        foreach ($fields as $field) {
            $name = self::name($field['key']);
            $attributes["cms.{$name}"] = $field['label'];
            $rules["cms.{$name}"] = match ($field['type']) {
                'email' => ['nullable', 'email', 'max:150'],
                'url' => ['nullable', 'url:http,https', 'max:500'],
                'toggle' => ['nullable', 'in:0,1'],
                'textarea' => ['nullable', 'string', 'max:3000'],
                'richtext' => ['nullable', 'string', 'max:200000'],
                default => ['nullable', 'string', 'max:300'],
            };
        }

        Validator::make(['cms' => $input], $rules, [], $attributes)->validate();

        $save = [];
        $forget = [];
        foreach ($fields as $field) {
            $name = self::name($field['key']);

            // Only fields that were submitted change (toggles always submit a hidden 0).
            if (! array_key_exists($name, $input)) {
                continue;
            }

            $value = $field['type'] === 'toggle'
                ? ((string) ($input[$name] ?? '0') === '1' ? '1' : '0')
                : trim((string) ($input[$name] ?? ''));

            if ($field['type'] === 'richtext') {
                $value = RichText::isBlank($value) ? '' : RichText::clean($value);
            }

            $default = (string) ($field['default'] ?? '');
            $current = (string) Cms::get($field['key']);

            if ($value === $current) {
                continue;
            }

            // An empty field, or the default text, simply means "use the default".
            if ($value === '' || $value === $default) {
                $forget[] = $field['key'];
            } else {
                $save[$field['key']] = $value;
            }
        }

        if ($forget) {
            Cms::forget($forget);
        }
        if ($save) {
            Cms::save($save);
        }

        return count($save) + count($forget);
    }

    /** Dots aren't allowed in input names that Laravel reads back as arrays. */
    public static function name(string $key): string
    {
        return str_replace('.', '__', $key);
    }
}
