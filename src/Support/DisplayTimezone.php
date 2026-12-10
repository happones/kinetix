<?php

declare(strict_types=1);

namespace Happones\Kinetix\Support;

use DateTimeZone;
use Throwable;

/**
 * The timezone dates are shown in: `config('kinetix.formats.display_timezone')`,
 * an IANA name or a callback given the current team (null outside one) that
 * returns one. Null means "as the value comes", which for Eloquent dates is
 * `app.timezone`. Display only: stored values and the date pickers keep
 * `app.timezone`.
 */
final class DisplayTimezone
{
    private const MEMO = 'formats.display-timezone';

    /**
     * Zone names already checked. Derived from the name alone, so it holds
     * across requests.
     *
     * @var array<string, bool>
     */
    private static array $known = [];

    /**
     * The timezone for the current request, or null to leave dates as they
     * come. A callback runs once per request and team; an unknown zone name
     * counts as none.
     */
    public static function current(): ?string
    {
        $setting = config('kinetix.formats.display_timezone');

        if ($setting === null || $setting === '') {
            return null;
        }

        // A zone name first: asked for every date cell, it must not reach the
        // autoloader (`class_exists`) on each one.
        if (is_string($setting) && ($zone = self::valid($setting)) !== null) {
            return $zone;
        }

        $team = KinetixTeams::currentTeamOrNull();
        $key  = md5(serialize($setting)).'|'.($team?->getKey() ?? '');

        return Memo::remember(self::MEMO, request(), $key, static function () use ($setting, $team): ?string {
            $callback = ConfigCallback::resolve($setting);

            return $callback === null ? null : self::valid($callback($team));
        });
    }

    /**
     * The zone when it is a timezone PHP knows (`America/Mexico_City`,
     * `UTC`, `+02:00`), else null.
     */
    public static function valid(mixed $zone): ?string
    {
        if (! is_string($zone) || $zone === '') {
            return null;
        }

        if (! isset(self::$known[$zone])) {
            try {
                new DateTimeZone($zone);
                self::$known[$zone] = true;
            } catch (Throwable) {
                self::$known[$zone] = false;
            }
        }

        return self::$known[$zone] ? $zone : null;
    }
}
