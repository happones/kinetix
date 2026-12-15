<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tables\Filters;

use Closure;
use Happones\Kinetix\Data\FilterData;
use Happones\Kinetix\Support\AutoLabel;
use Happones\Kinetix\Support\OptionList;
use Illuminate\Database\Eloquent\Builder;

class Filter
{
    protected string $name;

    protected string $label;

    protected ?Closure $query = null;

    protected mixed $default = null;

    /**
     * The table's model class, injected by Table (relationship resolution).
     *
     * @var class-string|null
     */
    protected ?string $modelClass = null;

    public function __construct(string $name)
    {
        $this->name  = $name;
        $this->label = AutoLabel::from($name);
    }

    public static function make(string $name): static
    {
        return new static($name);
    }

    public function label(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function query(Closure $callback): static
    {
        $this->query = $callback;

        return $this;
    }

    public function default(mixed $value): static
    {
        $this->default = $value;

        return $this;
    }

    /**
     * Inject the owning table's model class (called by Table before use).
     *
     * @param class-string $modelClass
     */
    public function forModel(string $modelClass): static
    {
        $this->modelClass = $modelClass;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function apply(Builder $query, mixed $value): void
    {
        if ($this->query !== null) {
            ($this->query)($query, $value);
        }
    }

    /**
     * Convert the filter definition to FilterData.
     */
    public function toData(): FilterData
    {
        $extra = $this->getExtraData();

        return new FilterData(
            name: $this->name,
            label: $this->label,
            default: $this->default,
            type: $this->getType(),
            options: OptionList::forWire($extra['options'] ?? null),
            useCalendar: $extra['useCalendar']           ?? false,
            numberOfMonths: $extra['numberOfMonths']     ?? 1,
            locale: $extra['locale']                     ?? null,
            weekdayFormat: $extra['weekdayFormat']       ?? null,
            fixedWeeks: $extra['fixedWeeks']             ?? false,
            minValue: $extra['minValue']                 ?? null,
            maxValue: $extra['maxValue']                 ?? null,
            minuteStep: $extra['minuteStep']             ?? 5,
            hour12: $extra['hour12']                     ?? (array_key_exists('hour12', $extra) ? null : false),
            weekStartsOn: $extra['weekStartsOn']         ?? null,
            isSearchable: $extra['isSearchable']         ?? false,
            searchToken: $extra['searchToken']           ?? null,
            isBulkToggleable: $extra['isBulkToggleable'] ?? false,
            schema: $extra['schema']                     ?? null,
            timezone: $extra['timezone']                 ?? null,
        );
    }

    /**
     * Get extra attributes for subclass filters.
     *
     * @return array<string, mixed>
     */
    protected function getExtraData(): array
    {
        return [];
    }

    /**
     * Convert the filter definition to array for frontend rendering.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->toData()->toArray();
    }

    protected function getType(): string
    {
        return 'checkbox';
    }
}
