<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tables\Filters\Concerns;

use Carbon\CarbonImmutable;
use Closure;
use Happones\Kinetix\Support\DisplayTimezone;
use Happones\Kinetix\Support\WallTime;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

/**
 * A date filter reads the day, week, month or year the user picks in the
 * zone the table shows its dates in, and queries the matching range of
 * stored (app.timezone) values.
 */
trait InterpretsInTimezone
{
    /** @var bool|string|Closure(): ?string|null */
    protected bool|string|Closure|null $filterTimezone = null;

    /**
     * The zone the picked dates are read in.
     *
     * - `null` (default): `kinetix.formats.display_timezone` (resolved for the
     *   current team), for a column the model casts as a date-time or one of
     *   its timestamp columns;
     * - `true`: the display timezone, for any column;
     * - a zone name, or a closure that returns one: that zone, for any column;
     * - `false`: never, the picked date is compared as stored.
     *
     * A column cast as `date` is never converted: a calendar date has no
     * instant to shift.
     *
     * @param bool|string|Closure(): ?string|null $timezone
     */
    public function timezone(bool|string|Closure|null $timezone): static
    {
        $this->filterTimezone = $timezone;

        return $this;
    }

    /**
     * The zone the picked values are read in, whatever the column: the one
     * the pickers' Today/Now presets read the clock in. Null when the filter
     * compares values as stored.
     */
    public function getFilterTimezone(): ?string
    {
        $setting = $this->filterTimezone;

        if ($setting === false) {
            return null;
        }

        if ($setting instanceof Closure) {
            return DisplayTimezone::valid($setting());
        }

        if (is_string($setting)) {
            return DisplayTimezone::valid($setting);
        }

        return DisplayTimezone::current();
    }

    /**
     * The zone to convert this column's bounds from, or null to keep the
     * stored-value comparison: no zone, the storage zone itself, a `date`
     * column, or (by default) a column not known to hold date-times.
     */
    protected function conversionTimezone(Builder $query, string $column): ?string
    {
        $zone = $this->getFilterTimezone();

        if ($zone === null || $zone === WallTime::storageZone()) {
            return null;
        }

        $kind = $this->columnDateKind($query, $column);

        if ($kind === 'date') {
            return null;
        }

        if ($kind === null && $this->filterTimezone === null) {
            return null;
        }

        return $zone;
    }

    /**
     * Restrict the column to `[$start, $end)`, two instants given in any zone
     * and compared as app.timezone wall times. A null bound is open.
     */
    protected function whereInstantRange(Builder $query, string $column, ?CarbonImmutable $start, ?CarbonImmutable $end): void
    {
        if ($start !== null) {
            $query->where($column, '>=', $this->storedValue($query, $start));
        }

        if ($end !== null) {
            $query->where($column, '<', $this->storedValue($query, $end));
        }
    }

    /**
     * Midnight of a `Y-m-d` day in the zone, or null when it is not a date.
     */
    protected function startOfDayIn(mixed $day, string $zone): ?CarbonImmutable
    {
        if (! is_string($day) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) !== 1) {
            return null;
        }

        if (! WallTime::isConvertibleYear((int) substr($day, 0, 4))) {
            return null;
        }

        try {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $day, $zone);
        } catch (Throwable) {
            return null;
        }

        return $date instanceof CarbonImmutable && $date->format('Y-m-d') === $day ? $date : null;
    }

    /**
     * An instant as the model stores it: an app.timezone wall time in the
     * model's date format.
     */
    protected function storedValue(Builder $query, CarbonImmutable $instant): mixed
    {
        return $query->getModel()->fromDateTime($instant->setTimezone(WallTime::storageZone()));
    }

    /**
     * 'date' for a column cast as a calendar date, 'datetime' for one cast as
     * a date-time (or a timestamp column), null when the model does not say.
     */
    private function columnDateKind(Builder $query, string $column): ?string
    {
        $model = $query->getModel();
        $table = $model->getTable();

        if (str_starts_with($column, $table.'.')) {
            $column = substr($column, strlen($table) + 1);
        }

        if (str_contains($column, '.')) {
            return null;
        }

        $cast = $model->getCasts()[$column] ?? null;

        if (WallTime::isCalendarDateCast($cast)) {
            return 'date';
        }

        if (is_string($cast)) {
            if (preg_match('/^(immutable_|custom_)?(datetime|timestamp)(:|$)/', $cast) === 1) {
                return 'datetime';
            }
        }

        return in_array($column, $model->getDates(), true) ? 'datetime' : null;
    }
}
