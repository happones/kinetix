<?php

declare(strict_types=1);

namespace Happones\Kinetix\Maps\Geocoders;

use Happones\Kinetix\Maps\GeocodingFailed;

/**
 * Google's Geocoding API. Needs a server key (`key`), restricted to that
 * API and to your servers' addresses: it never reaches the browser.
 */
class GoogleGeocoder extends HttpGeocoder
{
    private const URL = 'https://maps.googleapis.com/maps/api/geocode/json';

    public function search(string $query, string $locale, int $limit): array
    {
        return array_slice($this->results([
            'address'  => $query,
            'language' => $this->language($locale),
        ]), 0, $limit);
    }

    public function reverse(float $latitude, float $longitude, string $locale): ?array
    {
        return $this->results([
            'latlng'   => $latitude.','.$longitude,
            'language' => $this->language($locale),
        ])[0] ?? null;
    }

    /**
     * @param  array<string, scalar>                                         $query
     * @return list<array{label: string, latitude: float, longitude: float}>
     */
    private function results(array $query): array
    {
        $json   = $this->get(self::URL, [...$query, 'key' => (string) ($this->config['key'] ?? '')]);
        $status = $json['status'] ?? null;

        if ($status === 'ZERO_RESULTS') {
            return [];
        }

        if ($status !== 'OK') {
            throw new GeocodingFailed(static::class.': the service answered '.(is_string($status) ? $status : 'an error').'.');
        }

        $results = [];

        foreach ((array) ($json['results'] ?? []) as $row) {
            $location = is_array($row) ? ($row['geometry']['location'] ?? null) : null;

            if (is_array($location) && ($result = $this->result($row['formatted_address'] ?? null, $location['lat'] ?? null, $location['lng'] ?? null)) !== null) {
                $results[] = $result;
            }
        }

        return $results;
    }
}
