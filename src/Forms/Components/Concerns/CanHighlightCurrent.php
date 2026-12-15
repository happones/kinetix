<?php

declare(strict_types=1);

namespace Happones\Kinetix\Forms\Components\Concerns;

/**
 * A picker marks where "now" is: today in a calendar, the current month or
 * year in their grids, the current hour and minute in the time columns. Read
 * in the picker's timezone. On by default.
 */
trait CanHighlightCurrent
{
    protected bool $highlightCurrent = true;

    /**
     * Mark today (or this month, this year, the current time) in the picker;
     * `false` leaves every cell plain.
     */
    public function highlightCurrent(bool $condition = true): static
    {
        $this->highlightCurrent = $condition;

        return $this;
    }

    /**
     * @return array{highlightCurrent: bool}
     */
    protected function highlightConfig(): array
    {
        return ['highlightCurrent' => $this->highlightCurrent];
    }
}
