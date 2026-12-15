<?php

declare(strict_types=1);

namespace Happones\Kinetix\Forms\Components;

use Closure;
use Happones\Kinetix\Data\FormFieldData;
use Happones\Kinetix\Forms\Components\Concerns\CanBeTyped;
use Happones\Kinetix\Forms\Components\Concerns\CanHighlightCurrent;
use Happones\Kinetix\Forms\Components\Concerns\HasDateLocale;
use Happones\Kinetix\Forms\Components\Concerns\HasPickerTimezone;
use Happones\Kinetix\Support\DisplayTimezone;
use Happones\Kinetix\Support\KinetixLocale;
use Happones\Kinetix\Support\KinetixTimezone;
use Happones\Kinetix\Support\WallTime;
use Illuminate\Database\Eloquent\Model;

class DateTimePicker extends Field
{
    use CanBeTyped, CanHighlightCurrent, HasDateLocale, HasPickerTimezone;

    protected bool $useCalendar = true;

    protected int $minuteStep = 5;

    // Null: the locale's clock (12h with AM/PM in `en`, 24h in `es`).
    protected ?bool $hour12 = null;

    protected function getType(): string
    {
        return 'datetime-picker';
    }

    protected bool $confirm = false;

    /** @var bool|string|Closure(?Model): ?string */
    protected bool|string|Closure $userTimezone = false;

    /**
     * Show and capture the value in the user's timezone while it is stored in
     * `app.timezone` (keep that UTC). The form fills the picker with the
     * stored value converted to that zone and converts what is submitted
     * back before it is saved; the Now preset reads that zone's clock.
     *
     * `true` uses `kinetix.formats.display_timezone` (resolved for the
     * current team); a zone name or a closure given the record (null on
     * create) picks one. An empty or unknown zone converts nothing.
     *
     * @param bool|string|Closure(?Model): ?string $timezone
     */
    public function userTimezone(bool|string|Closure $timezone = true): static
    {
        $this->userTimezone = $timezone;

        return $this;
    }

    /**
     * The zone the value is shown and captured in, or null when it is shown
     * as stored.
     */
    public function getUserTimezone(?Model $record = null): ?string
    {
        $zone = match (true) {
            $this->userTimezone === false          => null,
            $this->userTimezone === true           => DisplayTimezone::current(),
            $this->userTimezone instanceof Closure => $this->evaluate($this->userTimezone, $record),
            default                                => $this->userTimezone,
        };

        return DisplayTimezone::valid($zone);
    }

    /**
     * A stored value (a Carbon, a naive value in `app.timezone`, an ISO
     * instant) as the user's wall time; anything else unchanged.
     */
    public function toUserTimezone(mixed $value, ?Model $record = null): mixed
    {
        $zone = $this->getUserTimezone($record);

        return $zone === null ? $value : WallTime::toZone($value, $zone);
    }

    /**
     * The user's wall time as the value to store: `Y-m-d H:i:s` in
     * `app.timezone`; anything else unchanged.
     */
    public function fromUserTimezone(mixed $value, ?Model $record = null): mixed
    {
        $zone = $this->getUserTimezone($record);

        return $zone === null ? $value : WallTime::fromZone($value, $zone);
    }

    public function hydrate(mixed $value, ?Model $record = null): mixed
    {
        return parent::hydrate($this->toUserTimezone($value, $record), $record);
    }

    public function dehydrate(mixed $value, ?Model $record = null): mixed
    {
        return parent::dehydrate($this->fromUserTimezone($value, $record), $record);
    }

    public function toData(string $operation, ?Model $record = null): ?FormFieldData
    {
        $data = parent::toData($operation, $record);
        $zone = $this->getUserTimezone($record);

        if ($data !== null && $zone !== null) {
            $data->timezone     = $this->pickerTimezone ?? $zone;
            $data->defaultValue = WallTime::toZone($data->defaultValue, $zone);
        }

        return $data;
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
     * Commit only via an explicit Apply button: calendar/time clicks update a
     * DRAFT inside the popover; dismissing without applying discards it.
     */
    public function confirm(bool $condition = true): static
    {
        $this->confirm = $condition;

        return $this;
    }

    /**
     * Opt out of the shadcn picker and render a plain native datetime input.
     */
    public function native(bool $condition = true): static
    {
        $this->useCalendar = ! $condition;

        return $this;
    }

    /**
     * Minute granularity for the time selects (default 5).
     */
    public function minuteStep(int $step): static
    {
        $this->minuteStep = max(1, $step);

        return $this;
    }

    protected function typedKind(): string
    {
        return 'datetime';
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
