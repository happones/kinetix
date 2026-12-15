<?php

declare(strict_types=1);

namespace Happones\Kinetix\Forms\Components;

use Happones\Kinetix\Forms\Components\Concerns\CanBeTyped;
use Happones\Kinetix\Forms\Components\Concerns\CanHighlightCurrent;
use Happones\Kinetix\Forms\Components\Concerns\HasDateLocale;
use Happones\Kinetix\Forms\Components\Concerns\HasPickerTimezone;
use Happones\Kinetix\Support\KinetixLocale;
use Happones\Kinetix\Support\KinetixTimezone;

/**
 * A time-only field (no date). Renders the shadcn scrollable hour/minute
 * (+ AM/PM) columns by default, or a native <input type="time"> via native().
 * Stores an 'H:i' string (e.g. "14:30").
 */
class TimePicker extends Field
{
    use CanBeTyped, CanHighlightCurrent, HasDateLocale, HasPickerTimezone;

    protected bool $useCalendar = true;

    protected int $minuteStep = 5;

    // Null: the locale's clock (12h with AM/PM in `en`, 24h in `es`).
    protected ?bool $hour12 = null;

    protected function getType(): string
    {
        return 'time-picker';
    }

    /**
     * Use a 12-hour clock with an AM/PM column, whatever the locale.
     */
    public function twelveHour(bool $condition = true): static
    {
        $this->hour12 = $condition;

        return $this;
    }

    /**
     * Use a 24-hour clock (no AM/PM column), whatever the locale.
     */
    public function twentyFourHour(bool $condition = true): static
    {
        $this->hour12 = ! $condition;

        return $this;
    }

    /**
     * Opt out of the shadcn time picker and render a native <input type="time">.
     */
    public function native(bool $condition = true): static
    {
        $this->useCalendar = ! $condition;

        return $this;
    }

    /**
     * Minute granularity for the time column (default 5).
     */
    public function minuteStep(int $step): static
    {
        $this->minuteStep = max(1, $step);

        return $this;
    }

    protected bool $confirm = false;

    /**
     * Commit only via an explicit Apply button: column clicks update a DRAFT
     * inside the popover; dismissing without applying discards it.
     */
    public function confirm(bool $condition = true): static
    {
        $this->confirm = $condition;

        return $this;
    }

    protected function typedKind(): string
    {
        return 'time';
    }

    /**
     * @return array{useCalendar: bool, locale: ?string, minuteStep: int, hour12: ?bool, confirm: bool, timezone: string, typed: bool, inputFormat: ?string, highlightCurrent: bool}
     */
    protected function dateConfig(): array
    {
        return [
            'useCalendar' => $this->useCalendar,
            'locale'      => $this->dateLocale ?? KinetixLocale::bcp47(),
            'minuteStep'  => $this->minuteStep,
            'hour12'      => $this->hour12,
            'confirm'     => $this->confirm,
            'timezone'    => $this->pickerTimezone ?? KinetixTimezone::default(),
            ...$this->highlightConfig(),
            ...$this->typedConfig(),
        ];
    }
}
