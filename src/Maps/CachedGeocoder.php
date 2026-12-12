<?php

declare(strict_types=1);

namespace Happones\Kinetix\Maps;

use Illuminate\Support\Facades\Cache;

/**
 * Caches a geocoder's answers for `kinetix.maps.geocode_cache` seconds,
 * keyed by the geocoder's name, the locale and the normalized query. A
 * failure is never cached. The answers are public places, not a team's
 * data, so every team and user shares them.
 */
final class CachedGeocoder implements Geocoder
{
    public function __construct(
        private readonly Geocoder $geocoder,
        private readonly string $name,
        private readonly int $ttl,
    ) {}

    public function inner(): Geocoder
    {
        return $this->geocoder;
    }

    public function search(string $query, string $locale, int $limit): array
    {
        $normalized = mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $query)));

        return $this->remember(
            "search:{$locale}:{$limit}:".hash('sha256', $normalized),
            fn (): array => $this->geocoder->search($query, $locale, $limit),
        );
    }

    public function reverse(float $latitude, float $longitude, string $locale): ?array
    {
        // ~11 m of rounding: a pin nudged by a pixel reuses the answer.
        $point = round($latitude, 4).','.round($longitude, 4);

        /** @var array{label: string, latitude: float, longitude: float}|null */
        return $this->remember(
            "reverse:{$locale}:{$point}",
            fn (): ?array => $this->geocoder->reverse($latitude, $longitude, $locale),
        );
    }

    /**
     * @template T
     *
     * @param  callable(): T $resolve
     * @return T
     */
    private function remember(string $key, callable $resolve): mixed
    {
        if ($this->ttl <= 0) {
            return $resolve();
        }

        return Cache::remember("kinetix:maps:geocode:{$this->name}:{$key}", $this->ttl, $resolve);
    }
}
