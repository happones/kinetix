<?php

declare(strict_types=1);

namespace Happones\Kinetix\Support;

use DateTimeZone;
use Throwable;

/**
 * Timezone helpers shared by date/calendar components.
 */
class KinetixTimezone
{
    /** @var array<string, bool> zone names PHP was asked about */
    private static array $phpZones = [];

    /**
     * The application's timezone (`app.timezone`, e.g. `America/Mexico_City`):
     * the zone every naive date-time Kinetix stores and the pickers produce
     * is read in. UTC when it is unset or not a zone PHP knows.
     */
    public static function default(): string
    {
        $zone = config('app.timezone');

        if (! is_string($zone) || $zone === '') {
            return 'UTC';
        }

        // PHP's own check, not DisplayTimezone::valid(): this is the zone PHP
        // already runs in, abbreviations (`CEST`) included.
        if (! isset(self::$phpZones[$zone])) {
            try {
                new DateTimeZone($zone);
                self::$phpZones[$zone] = true;
            } catch (Throwable) {
                self::$phpZones[$zone] = false;
            }
        }

        return self::$phpZones[$zone] ? $zone : 'UTC';
    }
}
