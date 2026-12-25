<?php

namespace App\Support;

use Illuminate\Support\Arr;

/**
 * Zambia's 10 provinces and 116 districts (config/zambia.php 'provinces').
 * Used by address pickers (company profile, work sites) and the marketing SEO "area served" data.
 */
class ZambiaPlaces
{
    /** @return array<string, list<string>> province => district towns, A-Z */
    public static function byProvince(): array
    {
        return collect(config('zambia.provinces', []))
            ->map(fn (array $p) => collect($p['districts'])->sort()->values()->all())
            ->all();
    }

    /** @return list<string> every district town, A-Z */
    public static function towns(): array
    {
        return collect(static::byProvince())->flatten()->unique()->sort()->values()->all();
    }

    /** @return list<string> */
    public static function provinces(): array
    {
        return array_keys(config('zambia.provinces', []));
    }

    /** @return array<string, string> province => capital */
    public static function capitals(): array
    {
        return Arr::map(config('zambia.provinces', []), fn (array $p) => $p['capital']);
    }

    public static function provinceOf(?string $town): ?string
    {
        if ($town === null || $town === '') {
            return null;
        }
        foreach (static::byProvince() as $province => $towns) {
            if (in_array($town, $towns, true)) {
                return $province;
            }
        }

        return null;
    }

    public static function isTown(?string $town): bool
    {
        return static::provinceOf($town) !== null;
    }

    /**
     * schema.org areaServed: the country, its 10 provinces and (optionally) every district town.
     *
     * @return list<array<string, mixed>>
     */
    public static function schemaAreaServed(bool $withTowns = true): array
    {
        $country = ['@type' => 'Country', 'name' => 'Zambia', 'identifier' => 'ZM'];
        $areas = [$country];
        foreach (config('zambia.provinces', []) as $province => $p) {
            $areas[] = ['@type' => 'AdministrativeArea', 'name' => $province.' Province', 'identifier' => $p['code'], 'containedInPlace' => $country];
        }
        if ($withTowns) {
            foreach (static::byProvince() as $province => $towns) {
                foreach ($towns as $town) {
                    $areas[] = ['@type' => 'City', 'name' => $town, 'containedInPlace' => ['@type' => 'AdministrativeArea', 'name' => $province.' Province']];
                }
            }
        }

        return $areas;
    }

    /** "Kitwe, Copperbelt Province" or null. */
    public static function label(?string $town): ?string
    {
        $province = static::provinceOf($town);

        return $province ? $town.', '.$province.' Province' : null;
    }
}
