<?php

declare(strict_types=1);

namespace Happones\Kinetix\Forms\Components\Concerns;

/**
 * The locale a calendar picker names its months and weekdays in. Unset, the
 * picker uses Kinetix's current locale (`KinetixLocale::bcp47()`).
 */
trait HasDateLocale
{
    protected ?string $dateLocale = null;

    /**
     * BCP-47 locale for the calendar (e.g. 'es', 'fr', 'en-US').
     */
    public function locale(string $locale): static
    {
        $this->dateLocale = $locale;

        return $this;
    }
}
