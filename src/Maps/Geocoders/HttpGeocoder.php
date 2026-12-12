<?php

declare(strict_types=1);

namespace Happones\Kinetix\Maps\Geocoders;

use Happones\Kinetix\Maps\Geocoder;
use Happones\Kinetix\Maps\GeocodingFailed;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * What the shipped geocoders share: one GET with a short timeout, and
 * failures that never repeat the URL (it may hold a key).
 *
 * @internal
 */
abstract class HttpGeocoder implements Geocoder
{
    /**
     * @param array<string, mixed> $config the geocoder's `kinetix.maps.geocoders` entry
     */
    public function __construct(protected array $config = []) {}

    /**
     * @param  array<string, scalar>   $query
     * @return array<array-key, mixed>
     */
    protected function get(string $url, array $query): array
    {
        try {
            $response = $this->request()->get($url, $query);
        } catch (Throwable) {
            throw new GeocodingFailed(static::class.': the request failed.');
        }

        if (! $response->successful()) {
            throw new GeocodingFailed(static::class.': the service answered '.$response->status().'.');
        }

        return $this->json($response);
    }

    protected function request(): PendingRequest
    {
        return Http::acceptJson()
            ->timeout(max(1, (int) ($this->config['timeout'] ?? 5)))
            ->withUserAgent($this->userAgent());
    }

    /**
     * Who is asking, as some services require: the app's name and URL.
     */
    protected function userAgent(): string
    {
        $app = trim((string) config('app.name', 'Laravel'));
        $url = trim((string) config('app.url', ''));

        return $url === '' ? "{$app} (Kinetix)" : "{$app} (Kinetix; {$url})";
    }

    /**
     * @return array<array-key, mixed>
     */
    protected function json(Response $response): array
    {
        $json = $response->json();

        return is_array($json) ? $json : [];
    }

    /**
     * A result in the shape the map fields read, or null when it lacks a
     * usable point.
     *
     * @return array{label: string, latitude: float, longitude: float}|null
     */
    protected function result(mixed $label, mixed $latitude, mixed $longitude): ?array
    {
        if (! is_numeric($latitude) || ! is_numeric($longitude) || ! is_scalar($label)) {
            return null;
        }

        $latitude  = (float) $latitude;
        $longitude = (float) $longitude;

        if (abs($latitude) > 90 || abs($longitude) > 180) {
            return null;
        }

        return ['label' => (string) $label, 'latitude' => $latitude, 'longitude' => $longitude];
    }

    /**
     * The language a service is asked to answer in: `es_MX` → `es-MX`.
     */
    protected function language(string $locale): string
    {
        return str_replace('_', '-', $locale);
    }
}
