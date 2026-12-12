<?php

declare(strict_types=1);

namespace Happones\Kinetix\Maps;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Validates a map point `{latitude, longitude, radius}`: both coordinates or
 * neither, each within its range, and the radius (when the field has one)
 * within its bounds. A point without coordinates is empty: it fails only
 * when the field is required.
 */
class GeoPointRule implements ValidationRule
{
    public function __construct(
        protected bool $required = false,
        protected ?float $minRadius = null,
        protected ?float $maxRadius = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '' || $value === []) {
            return;
        }

        if (! is_array($value)) {
            $fail(__('kinetix.map_invalid_point'));

            return;
        }

        $latitude  = $value['latitude']  ?? null;
        $longitude = $value['longitude'] ?? null;

        if (self::blank($latitude) && self::blank($longitude)) {
            if ($this->required) {
                $fail('validation.required')->translate();
            }

            return;
        }

        if (! is_numeric($latitude) || ! is_numeric($longitude) || abs((float) $latitude) > 90 || abs((float) $longitude) > 180) {
            $fail(__('kinetix.map_invalid_point'));

            return;
        }

        if ($this->minRadius === null && $this->maxRadius === null) {
            return;
        }

        $radius = $value['radius'] ?? null;

        if (self::blank($radius)) {
            return;
        }

        if (! is_numeric($radius) || ($this->minRadius !== null && (float) $radius < $this->minRadius) || ($this->maxRadius !== null && (float) $radius > $this->maxRadius)) {
            $fail(__('kinetix.map_invalid_radius', [
                'min' => (string) ($this->minRadius ?? 0),
                'max' => (string) ($this->maxRadius ?? ''),
            ]));
        }
    }

    private static function blank(mixed $value): bool
    {
        return $value === null || $value === '';
    }
}
