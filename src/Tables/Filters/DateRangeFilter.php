<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tables\Filters;

use Happones\Kinetix\Support\KinetixLocale;
use Happones\Kinetix\Tables\Filters\Concerns\InterpretsInTimezone;
use Illuminate\Database\Eloquent\Builder;

class DateRangeFilter extends Filter
{
    use InterpretsInTimezone;

    protected ?string $attribute = null;

    protected bool $useCalendar = true;

    protected int $numberOfMonths = 1;

    protected ?string $locale = null;

    protected ?string $weekdayFormat = null;

    protected bool $fixedWeeks = false;

    protected ?string $minValue = null;

    protected ?string $maxValue = null;

    protected function getType(): string
    {
        return 'date-range';
    }

    /**
     * The date column to filter by. Defaults to the filter name.
     */
    public function attribute(string $attribute): static
    {
        $this->attribute = $attribute;

        return $this;
    }

    /**
     * Render the shadcn-style range calendar (Reka UI). On by default — call
     * {@see native()} to fall back to two plain native date inputs.
     */
    public function calendar(bool $condition = true): static
    {
        $this->useCalendar = $condition;

        return $this;
    }

    /**
     * Opt out of the shadcn calendar and render plain native date inputs.
     */
    public function native(bool $condition = true): static
    {
        $this->useCalendar = ! $condition;

        return $this;
    }

    /**
     * Number of month grids shown side by side in the calendar variant.
     */
    public function months(int $count): static
    {
        $this->numberOfMonths = max(1, $count);
        $this->useCalendar    = true;

        return $this;
    }

    /**
     * BCP-47 locale for the calendar (e.g. 'es', 'fr', 'en-US').
     */
    public function locale(string $locale): static
    {
        $this->locale      = $locale;
        $this->useCalendar = true;

        return $this;
    }

    /**
     * Weekday header label format: 'narrow' (default), 'short', or 'long'.
     */
    public function weekdayFormat(string $format): static
    {
        $this->weekdayFormat = $format;
        $this->useCalendar   = true;

        return $this;
    }

    /**
     * Always render 6 week rows so the calendar height stays constant.
     */
    public function fixedWeeks(bool $condition = true): static
    {
        $this->fixedWeeks  = $condition;
        $this->useCalendar = true;

        return $this;
    }

    /**
     * Earliest selectable date (ISO 'Y-m-d'); earlier dates are disabled.
     */
    public function minValue(string $date): static
    {
        $this->minValue    = $date;
        $this->useCalendar = true;

        return $this;
    }

    /**
     * Latest selectable date (ISO 'Y-m-d'); later dates are disabled.
     */
    public function maxValue(string $date): static
    {
        $this->maxValue    = $date;
        $this->useCalendar = true;

        return $this;
    }

    protected function getExtraData(): array
    {
        return [
            'useCalendar'    => $this->useCalendar,
            'numberOfMonths' => $this->numberOfMonths,
            'locale'         => $this->locale ?? KinetixLocale::bcp47(),
            'weekdayFormat'  => $this->weekdayFormat,
            'fixedWeeks'     => $this->fixedWeeks,
            'minValue'       => $this->minValue,
            'maxValue'       => $this->maxValue,
            'timezone'       => $this->getFilterTimezone(),
        ];
    }

    /**
     * @param array{from?: string|null, to?: string|null}|mixed $value
     */
    public function apply(Builder $query, mixed $value): void
    {
        if ($this->query !== null) {
            ($this->query)($query, $value);

            return;
        }

        if (! is_array($value)) {
            return;
        }

        $attribute = $this->attribute ?? $this->name;
        $from      = $value['from']   ?? null;
        $to        = $value['to']     ?? null;
        $zone      = $this->conversionTimezone($query, $attribute);

        if ($zone !== null) {
            $start = $this->startOfDayIn($from, $zone);
            $end   = $this->startOfDayIn($to, $zone)?->addDay();

            // A bound that is not a `Y-m-d` day keeps the stored comparison.
            if ($start === null && $from !== null && $from !== '') {
                $query->whereDate($attribute, '>=', $from);
            }

            if ($end === null && $to !== null && $to !== '') {
                $query->whereDate($attribute, '<=', $to);
            }

            $this->whereInstantRange($query, $attribute, $start, $end);

            return;
        }

        if ($from !== null && $from !== '') {
            $query->whereDate($attribute, '>=', $from);
        }

        if ($to !== null && $to !== '') {
            $query->whereDate($attribute, '<=', $to);
        }
    }
}
