<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tables\Filters;

use Happones\Kinetix\Support\KinetixLocale;
use Happones\Kinetix\Tables\Filters\Concerns\InterpretsInTimezone;
use Illuminate\Database\Eloquent\Builder;

class DateFilter extends Filter
{
    use InterpretsInTimezone;

    protected ?string $attribute = null;

    protected string $operator = '=';

    protected bool $useCalendar = true;

    protected ?string $locale = null;

    protected ?string $minValue = null;

    protected ?string $maxValue = null;

    protected function getType(): string
    {
        return 'date';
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
     * Comparison operator applied to the date (=, >=, <=, >, <).
     */
    public function operator(string $operator): static
    {
        $this->operator = $operator;

        return $this;
    }

    /**
     * Opt out of the shadcn calendar and render a plain native date input.
     */
    public function native(bool $condition = true): static
    {
        $this->useCalendar = ! $condition;

        return $this;
    }

    /**
     * BCP-47 locale for the calendar (e.g. 'es', 'fr', 'en-US').
     */
    public function locale(string $locale): static
    {
        $this->locale = $locale;

        return $this;
    }

    /**
     * Earliest selectable date (ISO 'Y-m-d').
     */
    public function minValue(string $date): static
    {
        $this->minValue = $date;

        return $this;
    }

    /**
     * Latest selectable date (ISO 'Y-m-d').
     */
    public function maxValue(string $date): static
    {
        $this->maxValue = $date;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getExtraData(): array
    {
        return [
            'useCalendar' => $this->useCalendar,
            'locale'      => $this->locale ?? KinetixLocale::bcp47(),
            'minValue'    => $this->minValue,
            'maxValue'    => $this->maxValue,
            'timezone'    => $this->getFilterTimezone(),
        ];
    }

    public function apply(Builder $query, mixed $value): void
    {
        if ($this->query !== null) {
            ($this->query)($query, $value);

            return;
        }

        if ($value === null || $value === '') {
            return;
        }

        $column = $this->attribute ?? $this->name;
        $zone   = $this->conversionTimezone($query, $column);
        $start  = $zone === null ? null : $this->startOfDayIn($value, $zone);

        if ($start === null) {
            $query->whereDate($column, $this->operator, $value);

            return;
        }

        // The picked day in the reader's zone, as a range of stored instants.
        $next = $start->addDay();

        match ($this->operator) {
            '='     => $this->whereInstantRange($query, $column, $start, $next),
            '>='    => $this->whereInstantRange($query, $column, $start, null),
            '>'     => $this->whereInstantRange($query, $column, $next, null),
            '<='    => $this->whereInstantRange($query, $column, null, $next),
            '<'     => $this->whereInstantRange($query, $column, null, $start),
            default => $query->whereDate($column, $this->operator, $value),
        };
    }
}
