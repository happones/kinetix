<?php

declare(strict_types=1);

namespace Happones\Kinetix\Support;

/**
 * Timezone helpers shared by date/calendar components.
 */
class KinetixTimezone
{
    /**
     * The application's timezone (`app.timezone`, e.g. `America/Mexico_City`):
     * the zone every naive date-time Kinetix stores and the pickers produce
     * is read in. UTC when it is unset or not a zone PHP knows.
     */
    public static function default(): string
    {
        return DisplayTimezone::valid(config('app.timezone')) ?? 'UTC';
    }
}
