<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tables\Filters;

use Happones\Kinetix\Tables\Filters\Concerns\InterpretsInTimezone;
use Illuminate\Database\Eloquent\Builder;

/**
 * Filters a date column by year. Value is a 'Y' string (e.g. "2026").
 */
class YearFilter extends Filter
{
    use InterpretsInTimezone;

    protected ?string $attribute = null;

    protected bool $useCalendar = true;

    protected ?string $minValue = null;

    protected ?string $maxValue = null;

    protected function getType(): string
    {
        return 'year';
    }

    public function attribute(string $attribute): static
    {
        $this->attribute = $attribute;

        return $this;
    }

    public function native(bool $condition = true): static
    {
        $this->useCalendar = ! $condition;

        return $this;
    }

    public function minValue(string $value): static
    {
        $this->minValue = $value;

        return $this;
    }

    public function maxValue(string $value): static
    {
        $this->maxValue = $value;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getExtraData(): array
    {
        return [
            'useCalendar' => $this->useCalendar,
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
        $first  = $zone === null ? null : $this->startOfDayIn(sprintf('%04d-01-01', (int) $value), $zone);

        if ($first !== null) {
            $this->whereInstantRange($query, $column, $first, $first->addYear());

            return;
        }

        $query->whereYear($column, (int) $value);
    }
}
