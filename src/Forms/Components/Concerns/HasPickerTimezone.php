<?php

declare(strict_types=1);

namespace Happones\Kinetix\Forms\Components\Concerns;

/**
 * The zone a date or time picker reads the clock in (its Today/Now presets
 * and the month the calendar opens on). Unset, the picker uses
 * `KinetixTimezone::default()`: `app.timezone`, the implicit zone of every
 * naive value the field stores.
 */
trait HasPickerTimezone
{
    protected ?string $pickerTimezone = null;

    /**
     * IANA timezone the picker's Today/Now presets read the clock in.
     * Defaults to Laravel's `app.timezone`.
     */
    public function timezone(string $timezone): static
    {
        $this->pickerTimezone = $timezone;

        return $this;
    }
}
