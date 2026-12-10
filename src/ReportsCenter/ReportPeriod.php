<?php

declare(strict_types=1);

namespace Happones\Kinetix\ReportsCenter;

use Happones\Kinetix\Forms\Components\Select;

/**
 * A report parameter that picks a period relative to when the run is
 * created ("previous week", "last 30 days"). The form stores the preset; each
 * run stores the dates it resolved to, so a schedule exports a fresh period
 * at every firing and a retry exports the same days again. Read it in the
 * report's `query()` with `$this->period('period')`.
 *
 *     ReportPeriod::make('period')->default(ReportPeriodPreset::PreviousWeek)
 */
class ReportPeriod extends Select
{
    public function __construct(string $name)
    {
        parent::__construct($name);

        // One preset key: the days are the server's to work out, never a
        // client's (a resolved `{from, to}` array is refused).
        $this->presets(ReportPeriodPreset::cases())->rules(['string']);
    }

    /**
     * Offer only these presets, in this order.
     *
     * @param array<int, ReportPeriodPreset> $presets
     */
    public function presets(array $presets): static
    {
        return $this->options(static fn (): array => collect($presets)
            ->mapWithKeys(static fn (ReportPeriodPreset $preset): array => [$preset->value => $preset->label()])
            ->all());
    }

    public function default(mixed $value): static
    {
        return parent::default($value instanceof ReportPeriodPreset ? $value->value : $value);
    }
}
