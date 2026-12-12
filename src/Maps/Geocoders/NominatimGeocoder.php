<?php

declare(strict_types=1);

namespace Happones\Kinetix\Maps\Geocoders;

/**
 * OpenStreetMap's Nominatim. The public instance needs no key, but its usage
 * policy allows about one request per second, asks for an identifying User-Agent
 * (Kinetix sends the app's name and URL) and forbids searching on every
 * keystroke: the map field searches only when asked. Point `url` at your
 * own instance for real traffic.
 */
class NominatimGeocoder extends HttpGeocoder
{
    public function search(string $query, string $locale, int $limit): array
    {
        $rows = $this->get($this->url('search'), [
            'q'               => $query,
            'format'          => 'jsonv2',
            'limit'           => $limit,
            'accept-language' => $this->language($locale),
            ...$this->contact(),
        ]);

        $results = [];

        foreach ($rows as $row) {
            if (is_array($row) && ($result = $this->result($row['display_name'] ?? null, $row['lat'] ?? null, $row['lon'] ?? null)) !== null) {
                $results[] = $result;
            }
        }

        return $results;
    }

    public function reverse(float $latitude, float $longitude, string $locale): ?array
    {
        $row = $this->get($this->url('reverse'), [
            'lat'             => $latitude,
            'lon'             => $longitude,
            'format'          => 'jsonv2',
            'accept-language' => $this->language($locale),
            ...$this->contact(),
        ]);

        return $this->result($row['display_name'] ?? null, $row['lat'] ?? null, $row['lon'] ?? null);
    }

    private function url(string $path): string
    {
        return rtrim((string) ($this->config['url'] ?? 'https://nominatim.openstreetmap.org'), '/').'/'.$path;
    }

    /**
     * The contact address Nominatim asks heavy users for, when one is set.
     *
     * @return array<string, string>
     */
    private function contact(): array
    {
        $email = $this->config['email'] ?? null;

        return is_string($email) && $email !== '' ? ['email' => $email] : [];
    }
}
