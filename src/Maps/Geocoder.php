<?php

declare(strict_types=1);

namespace Happones\Kinetix\Maps;

/**
 * Turns an address into coordinates (and back) for the map fields.
 *
 * Kinetix ships Nominatim, Google and Mapbox. Implement this to search
 * anywhere else (your own service, a paid provider) and register it in
 * `kinetix.maps.geocoders`:
 *
 *     'geocoders' => ['ours' => ['driver' => \App\Maps\OurGeocoder::class]],
 *
 * The class is built through the container with its entry as `$config`.
 * Kinetix caches every answer ({@see CachedGeocoder}), so an implementation
 * can call its source plainly. Throw {@see GeocodingFailed} when the source
 * can't answer; return an empty list when it found nothing.
 */
interface Geocoder
{
    /**
     * The places matching $query, best first, at most $limit of them.
     *
     * @return list<array{label: string, latitude: float, longitude: float}>
     */
    public function search(string $query, string $locale, int $limit): array;

    /**
     * The place at a point, or null when there is none.
     *
     * @return array{label: string, latitude: float, longitude: float}|null
     */
    public function reverse(float $latitude, float $longitude, string $locale): ?array;
}
