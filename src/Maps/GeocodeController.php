<?php

declare(strict_types=1);

namespace Happones\Kinetix\Maps;

use Happones\Kinetix\Support\DescriptorAudience;
use Happones\Kinetix\Support\DescriptorRejection;
use Happones\Kinetix\Support\SignedDescriptor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Searches an address (`q`) or names a point (`lat` + `lng`) for a map
 * field. The field's signed token names the geocoder, so only one a form
 * declared can be called, and the keys stay on the server. Throttled per user
 * (`kinetix-geocode`); answers are cached by the server and the browser.
 */
class GeocodeController
{
    public function __invoke(Request $request, KinetixMaps $maps): JsonResponse
    {
        $descriptor = SignedDescriptor::open((string) $request->query('token'));
        $name       = is_array($descriptor) ? ($descriptor['geocoder'] ?? null) : null;

        if (! is_string($name) || ! $maps->exists($name)) {
            return response()->json(['message' => __('kinetix.search_invalid_token')], 400);
        }

        $rejection = SignedDescriptor::rejection($descriptor, $request, DescriptorAudience::MapGeocode);

        if ($rejection !== null) {
            return response()->json([
                'message' => $rejection === DescriptorRejection::Expired
                    ? __('kinetix.search_expired')
                    : __('kinetix.search_forbidden'),
            ], 403);
        }

        $locale   = app()->getLocale();
        $geocoder = $maps->geocoder($name);

        try {
            if ($request->filled('lat') || $request->filled('lng')) {
                $latitude  = $request->query('lat');
                $longitude = $request->query('lng');

                if (! is_numeric($latitude) || ! is_numeric($longitude) || abs((float) $latitude) > 90 || abs((float) $longitude) > 180) {
                    return response()->json(['message' => __('kinetix.map_invalid_request')], 422);
                }

                $place = $geocoder->reverse((float) $latitude, (float) $longitude, $locale);

                return $this->cacheable(['results' => $place === null ? [] : [$place]]);
            }

            $query = mb_substr(trim((string) $request->query('q', '')), 0, 200);

            if (mb_strlen($query) < 3) {
                return response()->json(['message' => __('kinetix.map_invalid_request')], 422);
            }

            $limit = min(10, max(1, (int) config('kinetix.maps.geocode_limit', 5)));

            return $this->cacheable(['results' => $geocoder->search($query, $locale, $limit)]);
        } catch (GeocodingFailed $failure) {
            report($failure);

            return response()->json(['message' => __('kinetix.map_search_failed')], 502);
        }
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function cacheable(array $payload): JsonResponse
    {
        return response()
            ->json($payload)
            ->header('Cache-Control', 'private, max-age='.max(0, (int) config('kinetix.maps.browser_cache', 3600)));
    }
}
