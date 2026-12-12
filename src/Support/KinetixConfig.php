<?php

declare(strict_types=1);

namespace Happones\Kinetix\Support;

/**
 * Merges the app's `config/kinetix.php` over the package defaults, key by key.
 *
 * Laravel's `mergeConfigFrom` only fills in whole top-level sections, so a key
 * added inside a section the app already publishes never reached it. Here a
 * key the app leaves out takes the package default at any depth, which lets an
 * app keep only the values it changes.
 *
 * - Two non-empty maps are merged recursively.
 * - Any other app value wins whole: a scalar, null, an empty array, a list
 *   (lists are never merged item by item, so a shorter list stays short) and a
 *   list where the package now ships a map (an older callable-array shape).
 * - In an entry set (`ENTRY_SETS`) the app's keys decide which entries exist; an
 *   entry the app keeps is still merged with the package entry of that name.
 * - A map in `WHOLE_MAPS` is one value: the app's copy replaces it whole.
 * - Keys the package does not know are kept.
 *
 * @internal
 */
final class KinetixConfig
{
    /**
     * Maps whose keys are entries the app picks (a removed entry must stay
     * removed), not settings to fill in.
     *
     * @var list<string>
     */
    public const ENTRY_SETS = [
        'locale.locales',
        'channels.providers',
        'locations.providers',
        'announcements.levels',
        'notification_preferences.channels',
        'maps.geocoders',
    ];

    /**
     * Maps that only make sense whole, such as a table's column mapping: a
     * default `active` column added to the app's own mapping would filter on
     * a column its table doesn't have. `*` stands for one key.
     *
     * @var list<string>
     */
    public const WHOLE_MAPS = [
        'locations.providers.*.*',
    ];

    /**
     * @param  array<array-key, mixed> $defaults
     * @param  array<array-key, mixed> $app
     * @return array<array-key, mixed>
     */
    public static function merge(array $defaults, array $app, string $path = ''): array
    {
        $entrySet = in_array($path, self::ENTRY_SETS, true);
        $merged   = $entrySet ? [] : $defaults;

        foreach ($app as $key => $value) {
            $default   = $defaults[$key] ?? null;
            $childPath = $path === '' ? (string) $key : "{$path}.{$key}";

            $merged[$key] = self::mergeable($default, $value) && ! self::isWhole($childPath)
                ? self::merge($default, $value, $childPath)
                : $value;
        }

        return $merged;
    }

    /**
     * @phpstan-assert-if-true array<array-key, mixed> $default
     * @phpstan-assert-if-true array<array-key, mixed> $value
     */
    private static function mergeable(mixed $default, mixed $value): bool
    {
        if (! is_array($default) || ! is_array($value)) {
            return false;
        }

        if ($default === [] || $value === []) {
            return false;
        }

        return ! array_is_list($default) && ! array_is_list($value);
    }

    private static function isWhole(string $path): bool
    {
        foreach (self::WHOLE_MAPS as $pattern) {
            if (preg_match('/^'.str_replace('\\*', '[^.]+', preg_quote($pattern, '/')).'$/', $path) === 1) {
                return true;
            }
        }

        return false;
    }
}
