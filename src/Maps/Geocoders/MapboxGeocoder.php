<?php

declare(strict_types=1);

namespace Happones\Kinetix\Maps\Geocoders;

/**
 * Mapbox's Geocoding API (v6). Needs an access token (`token`); use one kept
 * on the server, not the public `pk.` token the browser map uses.
 */
class MapboxGeocoder extends HttpGeocoder
{
    private const URL = 'https://api.mapbox.com/search/geocode/v6/';

    public function search(string $query, string $locale, int $limit): array
    {
        return $this->features('forward', [
            'q'        => $query,
            'limit'    => $limit,
            'language' => $this->language($locale),
        ]);
    }

    public function reverse(float $latitude, float $longitude, string $locale): ?array
    {
        return $this->features('reverse', [
            'latitude'  => $latitude,
            'longitude' => $longitude,
            'limit'     => 1,
            'language'  => $this->language($locale),
        ])[0] ?? null;
    }

    /**
     * @param  array<string, scalar>                                         $query
     * @return list<array{label: string, latitude: float, longitude: float}>
     */
    private function features(string $endpoint, array $query): array
    {
        $json = $this->get(self::URL.$endpoint, [...$query, 'access_token' => (string) ($this->config['token'] ?? '')]);

        $results = [];

        foreach ((array) ($json['features'] ?? []) as $feature) {
            if (! is_array($feature)) {
                continue;
            }

            $properties  = (array) ($feature['properties'] ?? []);
            $coordinates = (array) ($feature['geometry']['coordinates'] ?? []);
            $label       = $properties['full_address'] ?? $properties['name'] ?? null;

            if (($result = $this->result($label, $coordinates[1] ?? null, $coordinates[0] ?? null)) !== null) {
                $results[] = $result;
            }
        }

        return $results;
    }
}
