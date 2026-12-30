<?php

declare(strict_types=1);

namespace Happones\Kinetix\Forms\Components\Concerns;

use Closure;
use Illuminate\Database\Eloquent\Model;

/**
 * A control that is only ever on or off: an empty state is off. It renders
 * off, so it submits `false` — not a `null` that a plain `boolean` rule
 * rejects although the user left the control as they saw it.
 */
trait HoldsOnOrOff
{
    /**
     * Say, behind the help icon, what happens while it's on and while it's
     * off; the state it's in now is marked. Plain text, or a Closure given the
     * record. Goes with `help()` or alone.
     */
    public function helpStates(
        string|Closure|null $on = null,
        string|Closure|null $off = null,
        string|Closure|null $onLabel = null,
        string|Closure|null $offLabel = null,
    ): static {
        $this->helpStates = compact('on', 'off', 'onLabel', 'offLabel');

        return $this;
    }

    public function hydrate(mixed $value, ?Model $record = null): mixed
    {
        return parent::hydrate($value ?? false, $record);
    }
}
