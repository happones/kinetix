<?php

declare(strict_types=1);

namespace Happones\Kinetix\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class FilterData extends Data
{
    /**
     * @param array<int|string, mixed>|null $options value => label, or a list of {value, label} when JS would reorder the keys (see OptionList)
     */
    public function __construct(
        public string $name,
        public string $label,
        public mixed $default,
        public string $type,
        // SelectFilter specific
        public ?array $options = null,
        // DateRangeFilter specific — render the shadcn-style range calendar
        public bool $useCalendar = false,
        public int $numberOfMonths = 1,
        public ?string $locale = null,
        public ?string $weekdayFormat = null,
        public bool $fixedWeeks = false,
        public ?string $minValue = null,
        public ?string $maxValue = null,
        // DateTimeFilter specific — minute granularity + 12h clock toggle.
        public int $minuteStep = 5,
        /** DateTimeFilter: null = the picker follows the locale's clock. */
        public ?bool $hour12 = false,
        // WeekFilter — first day of week (0=Sun … 6=Sat).
        public ?int $weekStartsOn = null,
        // Searchable filters specific
        public bool $isSearchable = false,
        public ?string $searchToken = null,
        // MultiSelectFilter — a "Select all" checkbox above the options.
        public bool $isBulkToggleable = false,
        // FormFilter specific — a multi-field form (serialized FormFieldData[])
        // whose values are passed as an array to the filter's query callback.
        public ?array $schema = null,
        // Date filters — the zone picked dates are read in: the one the
        // Today/Now/This-week presets read the clock in.
        public ?string $timezone = null,
    ) {}
}
