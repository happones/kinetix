<?php

declare(strict_types=1);

namespace Happones\Kinetix\Maps;

use Happones\Kinetix\Maps\Geocoders\GoogleGeocoder;
use Happones\Kinetix\Maps\Geocoders\MapboxGeocoder;
use Happones\Kinetix\Maps\Geocoders\NominatimGeocoder;
use InvalidArgumentException;

/**
 * The map drivers and geocoders named in `kinetix.maps`.
 *
 * A geocoder entry's `driver` is `nominatim`, `google`, `mapbox` or the class
 * of a {@see Geocoder}, built through the container with the entry as
 * `$config`. A Geocoder class may also be named directly. Every geocoder
 * comes back wrapped in a {@see CachedGeocoder} (one instance per name and
 * request).
 */
class KinetixMaps
{
    /**
     * The map drivers the browser can draw with.
     */
    public const DRIVERS = ['leaflet', 'google', 'mapbox', 'maplibre'];

    /**
     * The geocoder drivers Kinetix ships.
     *
     * @var array<string, class-string<Geocoder>>
     */
    private const GEOCODERS = [
        'nominatim' => NominatimGeocoder::class,
        'google'    => GoogleGeocoder::class,
        'mapbox'    => MapboxGeocoder::class,
    ];

    /**
     * What each map driver's settings may send to the browser: keys meant to
     * be public (a browser key restricted by referrer, a `pk.` token), never
     * a server key.
     *
     * @var array<string, list<string>>
     */
    private const PUBLIC_SETTINGS = [
        'leaflet'  => ['tiles', 'attribution', 'max_zoom'],
        'google'   => ['key', 'map_id'],
        'mapbox'   => ['token', 'style'],
        'maplibre' => ['style'],
    ];

    /**
     * @var array<string, CachedGeocoder>
     */
    private array $resolved = [];

    public function defaultDriver(): string
    {
        $driver = (string) config('kinetix.maps.driver', 'leaflet');

        return in_array($driver, self::DRIVERS, true) ? $driver : 'leaflet';
    }

    /**
     * The browser's settings for a map driver: its public settings, the
     * default center and zoom, and how exact a device's location must be.
     *
     * @return array{driver: string, settings: array<string, mixed>, center: array{0: float, 1: float}, zoom: int, pointZoom: int, preciseWithin: float|null}
     */
    public function clientConfig(?string $driver = null): array
    {
        $driver ??= $this->defaultDriver();

        if (! in_array($driver, self::DRIVERS, true)) {
            throw new InvalidArgumentException("Unknown map driver [{$driver}]: use one of ".implode(', ', self::DRIVERS).'.');
        }

        $settings = (array) config("kinetix.maps.drivers.{$driver}", []);
        $center   = (array) config('kinetix.maps.center', [20.0, 0.0]);
        $precise  = config('kinetix.maps.precise_within', 100);

        return [
            'driver'        => $driver,
            'settings'      => array_intersect_key($settings, array_flip(self::PUBLIC_SETTINGS[$driver])),
            'center'        => [(float) ($center[0] ?? 20.0), (float) ($center[1] ?? 0.0)],
            'zoom'          => (int) config('kinetix.maps.zoom', 2),
            'pointZoom'     => (int) config('kinetix.maps.point_zoom', 16),
            'preciseWithin' => is_numeric($precise) ? max(0.0, (float) $precise) : null,
        ];
    }

    /**
     * The geocoder the map fields use when they name none; null when the
     * app turned geocoding off.
     */
    public function defaultGeocoder(): ?string
    {
        $name = config('kinetix.maps.geocoder', 'nominatim');

        return is_string($name) && $name !== '' ? $name : null;
    }

    /**
     * Whether $name resolves to a geocoder (a configured entry or a class).
     */
    public function exists(string $name): bool
    {
        return is_array($this->entry($name))
            || (class_exists($name) && is_subclass_of($name, Geocoder::class));
    }

    public function geocoder(?string $name = null): CachedGeocoder
    {
        $name ??= $this->defaultGeocoder() ?? throw new InvalidArgumentException('Geocoding is off: kinetix.maps.geocoder is empty.');

        return $this->resolved[$name] ??= new CachedGeocoder(
            $this->make($name),
            $name,
            (int) config('kinetix.maps.geocode_cache', 86400),
        );
    }

    protected function make(string $name): Geocoder
    {
        $config = $this->entry($name);

        if (! is_array($config)) {
            if (class_exists($name) && is_subclass_of($name, Geocoder::class)) {
                return app()->make($name);
            }

            throw new InvalidArgumentException("Unknown geocoder [{$name}]: add it to kinetix.maps.geocoders.");
        }

        $driver = $config['driver'] ?? $name;
        $class  = is_string($driver) ? (self::GEOCODERS[$driver] ?? $driver) : null;

        if (is_string($class) && class_exists($class) && is_subclass_of($class, Geocoder::class)) {
            return app()->make($class, ['config' => $config]);
        }

        throw new InvalidArgumentException("The geocoder [{$name}] has an invalid driver: use nominatim, google, mapbox or a Geocoder class.");
    }

    /**
     * A geocoder's entry, read as a map: a class name holds backslashes, not
     * dots, but a name is never walked as a path.
     */
    private function entry(string $name): mixed
    {
        $entries = config('kinetix.maps.geocoders', []);

        return is_array($entries) ? ($entries[$name] ?? null) : null;
    }
}
