<?php

declare(strict_types=1);

namespace Happones\Kinetix\Forms\Components;

use Happones\Kinetix\Data\FormFieldData;
use Happones\Kinetix\Forms\Contracts\WritesAttributes;
use Happones\Kinetix\Maps\GeoPointRule;
use Happones\Kinetix\Maps\KinetixMaps;
use Happones\Kinetix\Support\DescriptorAudience;
use Happones\Kinetix\Support\SignedDescriptor;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * A point on a map, optionally with a radius drawn around it (a geofence).
 * The person searches an address, uses their device's location, clicks or
 * drags the pin, or types the coordinates.
 *
 * Its value is `{latitude, longitude, radius}`. By default it is kept in the
 * attribute named after the field (cast it to `array`); name the columns to
 * keep each part in its own:
 *
 *     MapPicker::make('location')
 *         ->latitude('latitude')
 *         ->longitude('longitude')
 *         ->radius('geofence_radius', min: 10, max: 5000, default: 150)
 *         ->geocodeFrom(['address']);
 *
 * The map is drawn by the driver in `kinetix.maps.driver` (Leaflet, Google,
 * Mapbox or MapLibre, registered by the app: see the maps docs). Addresses
 * are searched on the server through `kinetix.maps.geocoder`, so its key
 * never reaches the browser.
 */
class MapPicker extends Field implements WritesAttributes
{
    protected ?string $latitudeColumn = null;

    protected ?string $longitudeColumn = null;

    protected bool $hasRadius = false;

    protected ?string $radiusColumn = null;

    protected float $minRadius = 1.0;

    protected float $maxRadius = 50000.0;

    protected ?float $defaultRadius = null;

    protected float $radiusStep = 1.0;

    /**
     * The geocoder's name; null = `kinetix.maps.geocoder`.
     */
    protected ?string $geocoder = null;

    protected bool $searchable = true;

    /**
     * @var list<string>
     */
    protected array $geocodeFrom = [];

    protected bool $myLocation = true;

    /**
     * Meters; false = `kinetix.maps.precise_within`, null = never warn.
     */
    protected float|false|null $preciseWithin = false;

    protected ?string $driver = null;

    /**
     * @var array{0: float, 1: float}|null
     */
    protected ?array $center = null;

    protected ?int $zoom = null;

    protected int $height = 320;

    protected function getType(): string
    {
        return 'map-picker';
    }

    /**
     * Keep the latitude in its own column.
     */
    public function latitude(string $column): static
    {
        $this->latitudeColumn = $column;

        return $this;
    }

    /**
     * Keep the longitude in its own column.
     */
    public function longitude(string $column): static
    {
        $this->longitudeColumn = $column;

        return $this;
    }

    /**
     * Draw a radius around the pin, in meters, between $min and $max. Kept in
     * $column, or in the field's own value when no column is named.
     */
    public function radius(?string $column = null, float $min = 1, float $max = 50000, ?float $default = null, float $step = 1): static
    {
        if ($min < 0 || $max <= $min || $step <= 0) {
            throw new InvalidArgumentException("MapPicker [{$this->name}]: the radius needs 0 <= min < max and a positive step.");
        }

        $this->hasRadius     = true;
        $this->radiusColumn  = $column;
        $this->minRadius     = $min;
        $this->maxRadius     = $max;
        $this->defaultRadius = $default === null ? null : min($max, max($min, $default));
        $this->radiusStep    = $step;

        return $this;
    }

    /**
     * Search addresses with this geocoder (a `kinetix.maps.geocoders` name or
     * a Geocoder class) instead of the default one.
     */
    public function geocoder(string $name): static
    {
        $this->geocoder = $name;

        return $this;
    }

    /**
     * Show the address search (on by default, when a geocoder is set).
     */
    public function searchable(bool $condition = true): static
    {
        $this->searchable = $condition;

        return $this;
    }

    /**
     * Offer "Locate from the address": searches what these fields of the
     * same form hold (a text input, an AddressPicker) and places the pin on
     * the best match.
     *
     * @param list<string>|string $fields
     */
    public function geocodeFrom(array|string $fields): static
    {
        $this->geocodeFrom = is_array($fields) ? $fields : [$fields];

        return $this;
    }

    /**
     * Offer "Use my location" (the device's position; on by default).
     */
    public function myLocation(bool $condition = true): static
    {
        $this->myLocation = $condition;

        return $this;
    }

    /**
     * Warn that "Use my location" placed an approximate pin when the device
     * may be off by more than $meters, instead of
     * `kinetix.maps.precise_within`. Null never warns.
     */
    public function preciseWithin(int|float|null $meters): static
    {
        if ($meters !== null && $meters < 0) {
            throw new InvalidArgumentException("MapPicker [{$this->name}]: preciseWithin() takes 0 meters or more, or null.");
        }

        $this->preciseWithin = $meters === null ? null : (float) $meters;

        return $this;
    }

    /**
     * Draw this field with another map driver than `kinetix.maps.driver`.
     */
    public function driver(string $driver): static
    {
        if (! in_array($driver, KinetixMaps::DRIVERS, true)) {
            throw new InvalidArgumentException("MapPicker [{$this->name}]: unknown map driver [{$driver}].");
        }

        $this->driver = $driver;

        return $this;
    }

    /**
     * Where the map opens while the field has no point, and how close.
     */
    public function center(float $latitude, float $longitude, ?int $zoom = null): static
    {
        $this->center = [$latitude, $longitude];
        $this->zoom   = $zoom;

        return $this;
    }

    /**
     * The map's height in pixels (320 by default).
     */
    public function height(int $pixels): static
    {
        $this->height = max(160, $pixels);

        return $this;
    }

    public function attributeNames(): array
    {
        if ($this->latitudeColumn === null && $this->longitudeColumn === null) {
            return [];
        }

        if ($this->latitudeColumn === null || $this->longitudeColumn === null) {
            throw new InvalidArgumentException("MapPicker [{$this->name}]: name both the latitude() and the longitude() column.");
        }

        return array_values(array_filter([$this->latitudeColumn, $this->longitudeColumn, $this->radiusColumn]));
    }

    public function stateFromAttributes(array $attributes): mixed
    {
        return $this->point([
            'latitude'  => $attributes[$this->latitudeColumn]  ?? null,
            'longitude' => $attributes[$this->longitudeColumn] ?? null,
            'radius'    => $this->radiusColumn === null ? null : ($attributes[$this->radiusColumn] ?? null),
        ]);
    }

    public function attributesFromState(mixed $state): array
    {
        $point = $this->point($state);

        $attributes = [
            (string) $this->latitudeColumn  => $point['latitude']  ?? null,
            (string) $this->longitudeColumn => $point['longitude'] ?? null,
        ];

        if ($this->radiusColumn !== null) {
            $attributes[$this->radiusColumn] = $point['radius'] ?? null;
        }

        return $attributes;
    }

    public function hydrate(mixed $value, ?Model $record = null): mixed
    {
        return parent::hydrate($this->point($value), $record);
    }

    /**
     * The point as it is saved: coordinates rounded to 7 decimals (about a
     * centimeter), or null when there are none.
     */
    public function dehydrate(mixed $value, ?Model $record = null): mixed
    {
        return parent::dehydrate($this->point($value), $record);
    }

    public function getRules(?Model $record = null): array
    {
        $rules = parent::getRules($record);

        $rules[] = new GeoPointRule(
            in_array('required', $rules, true),
            $this->hasRadius ? $this->minRadius : null,
            $this->hasRadius ? $this->maxRadius : null,
        );

        if (! in_array('required', $rules, true) && ! in_array('nullable', $rules, true)) {
            array_unshift($rules, 'nullable');
        }

        return $rules;
    }

    public function toData(string $operation, ?Model $record = null): ?FormFieldData
    {
        $data = parent::toData($operation, $record);

        if ($data === null) {
            return null;
        }

        $maps     = app(KinetixMaps::class);
        $client   = $maps->clientConfig($this->driver);
        $geocoder = $this->geocoder ?? $maps->defaultGeocoder();

        if ($geocoder !== null && ! $maps->exists($geocoder)) {
            throw new InvalidArgumentException("MapPicker [{$this->name}]: unknown geocoder [{$geocoder}]; add it to kinetix.maps.geocoders.");
        }

        $searches = $geocoder !== null && ($this->searchable || $this->geocodeFrom !== []);

        $data->mapConfig = [
            ...$client,
            'center'        => $this->center ?? $client['center'],
            'zoom'          => $this->zoom   ?? ($this->center !== null ? $client['pointZoom'] : $client['zoom']),
            'height'        => $this->height,
            'geocodeToken'  => $searches ? SignedDescriptor::seal(['geocoder' => $geocoder], DescriptorAudience::MapGeocode) : null,
            'searchable'    => $searches && $this->searchable,
            'geocodeFrom'   => $searches ? $this->geocodeFrom : [],
            'myLocation'    => $this->myLocation,
            'preciseWithin' => $this->preciseWithin === false ? $client['preciseWithin'] : $this->preciseWithin,
            'radius'        => $this->hasRadius ? [
                'min'     => $this->minRadius,
                'max'     => $this->maxRadius,
                'step'    => $this->radiusStep,
                'default' => $this->defaultRadius,
            ] : null,
        ];

        return $data;
    }

    /**
     * A value as the field keeps it, or null when it has no coordinates.
     *
     * @return array{latitude: float, longitude: float, radius: float|null}|null
     */
    protected function point(mixed $value): ?array
    {
        if (is_string($value) && $value !== '') {
            $value = json_decode($value, true);
        }

        if (! is_array($value)) {
            return null;
        }

        $latitude  = $value['latitude']  ?? null;
        $longitude = $value['longitude'] ?? null;

        if (! is_numeric($latitude) || ! is_numeric($longitude)) {
            return null;
        }

        $radius = $value['radius'] ?? null;

        return [
            'latitude'  => round((float) $latitude, 7),
            'longitude' => round((float) $longitude, 7),
            'radius'    => $this->hasRadius && is_numeric($radius) ? (float) $radius : null,
        ];
    }
}
