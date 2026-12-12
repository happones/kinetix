<?php

declare(strict_types=1);

namespace Happones\Kinetix\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Throwable;

/**
 * Moves a date-time between the zone it is stored in (`app.timezone`) and the
 * zone a person reads and types it in. A value with a zone of its own (a
 * Carbon, an ISO string with `Z` or an offset) is an instant; a naive
 * `Y-m-d H:i[:s]` / `Y-m-dTH:i[:s]` string is read in the zone it comes from.
 * A calendar date, a bare time or anything else is returned unchanged:
 * shifting a date by an offset would move it to the day before.
 *
 * @internal
 */
final class WallTime
{
    private const DATE_TIME = '/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}(:\d{2}(\.\d+)?)?\s*(Z|[+-]\d{2}:?\d{2})?$/i';

    /**
     * A stored value as `Y-m-dTH:i` in `$zone`, the date-time picker's
     * format; with `:s` when it has seconds, so saving an untouched form
     * keeps them.
     */
    public static function toZone(mixed $value, string $zone): mixed
    {
        $instant = self::instant($value, self::storageZone());

        if ($instant === null) {
            return $value;
        }

        $local = $instant->setTimezone($zone);

        return $local->format($local->second === 0 ? 'Y-m-d\TH:i' : 'Y-m-d\TH:i:s');
    }

    /**
     * A wall time in `$zone` as `Y-m-d H:i:s` in `app.timezone`, the value to
     * store.
     */
    public static function fromZone(mixed $value, string $zone): mixed
    {
        $instant = self::instant($value, $zone);

        return $instant === null ? $value : $instant->setTimezone(self::storageZone())->format('Y-m-d H:i:s');
    }

    /**
     * A stored value as an instant in `$zone`, or null when it is not a
     * date-time (a calendar date, a bare time, anything else).
     */
    public static function inZone(mixed $value, string $zone): ?CarbonImmutable
    {
        return self::instant($value, self::storageZone())?->setTimezone($zone);
    }

    /** The zone naive values are stored in: `app.timezone`. */
    public static function storageZone(): string
    {
        return KinetixTimezone::default();
    }

    /**
     * Whether an Eloquent cast is a calendar date (`date`, `immutable_date`,
     * `date:Y-m-d`): a value with no instant, never shifted between zones.
     */
    public static function isCalendarDateCast(mixed $cast): bool
    {
        return is_string($cast) && preg_match('/^(immutable_)?date(:|$)/', $cast) === 1;
    }

    /**
     * Whether a typed year can move between zones and still be stored: years
     * 1001–9998. An offset moves a date by up to a day, and a filter's range
     * ends a year later, so a year outside that would reach `-0001-12-31`
     * or `10000-01-01`, which databases reject.
     */
    public static function isConvertibleYear(int $year): bool
    {
        return $year >= 1001 && $year <= 9998;
    }

    private static function instant(mixed $value, string $naiveZone): ?CarbonImmutable
    {
        if ($value instanceof DateTimeInterface) {
            return CarbonImmutable::instance($value);
        }

        if (! is_string($value) || preg_match(self::DATE_TIME, trim($value)) !== 1) {
            return null;
        }

        if (! self::isConvertibleYear((int) substr(trim($value), 0, 4))) {
            return null;
        }

        try {
            // An offset in the string wins over the zone given here.
            return CarbonImmutable::parse(trim($value), $naiveZone);
        } catch (Throwable) {
            return null;
        }
    }
}
