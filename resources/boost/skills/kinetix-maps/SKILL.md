---
name: kinetix-maps
description: "Maps in Kinetix: the MapPicker form field (point + optional radius/geofence, own columns or one array attribute), map drivers (Leaflet, Google, Mapbox, MapLibre) registered by the app, and server-side geocoders (Nominatim, Google, Mapbox, custom). Activates when capturing a location or geofence, configuring kinetix.maps, registering a map library, or writing a Geocoder."
license: MIT
metadata:
  author: happones
---

# Kinetix Maps Development

## When to Apply

Activate this skill when:
- A form captures a location (latitude/longitude) or a geofence radius.
- Choosing or configuring a map driver (`kinetix.maps.driver`) or a geocoder (`kinetix.maps.geocoder`).
- Registering the map library in the app's entry file, or writing a custom `Geocoder`.

## Documentation

Read `docs/maps.md` (the field, drivers, geocoders, teams, doctor checks) and the `MapPicker` / custom field sections of `docs/forms.md`.

## The field

```php
use Happones\Kinetix\Forms\Components\MapPicker;

MapPicker::make('location')
    ->latitude('latitude')            // own columns: both are required together
    ->longitude('longitude')
    ->radius('geofence_radius', min: 10, max: 5000, default: 150)   // meters; column optional
    ->geocodeFrom(['address'])        // "Locate from the address" over sibling fields
    ->required();
```

- Value: `{latitude, longitude, radius}` or `null`; coordinates rounded to 7 decimals. Without `latitude()`/`longitude()` the whole value is kept under the field's own name (cast it to `array`).
- With columns, `Form::fill($record)` reads them and `getState()` returns the columns (`latitude`, `longitude`, `geofence_radius`), never `location`. A settings page stores one setting per column. The seam is `Forms\Contracts\WritesAttributes` (`attributeNames()`, `stateFromAttributes()`, `attributesFromState()`).
- Self-validating (`Maps\GeoPointRule`): lat -90..90, lng -180..180, both or neither, radius within bounds; an empty point fails `required()`.
- Other methods: `searchable(false)`, `geocoder('name'|Class::class)`, `myLocation(false)`, `driver('google')`, `center(lat, lng, ?zoom)`, `height(px)`.
- "Use my location" past `kinetix.maps.precise_within` meters (default 100, `null` = never; per field `preciseWithin(20)` / `preciseWithin(null)`) places the pin, zooms out to the device's margin and shows a notice until the pin moves. It never blocks saving and the margin isn't stored.
- The latitude/longitude inputs are always rendered (keyboard and screen-reader path, and the fallback when the map can't be drawn). Search runs on Enter/button only, never per keystroke.

## Drivers (browser)

Kinetix never imports a map library. The app installs one and registers it in `resources/js/app.ts`:

```ts
import { registerKinetixMaps } from '@/composables/kinetixMaps';

registerKinetixMaps({
    leaflet: async () => {
        await import('leaflet/dist/leaflet.css');
        return import('leaflet');
    },
    // maplibre: () => import('maplibre-gl'), mapbox: () => import('mapbox-gl'),
    // google: optional — without it Kinetix loads the Maps JS API with drivers.google.key
});
```

- `kinetix.maps.driver`: `leaflet` (default, OSM tiles, no key) | `google` | `mapbox` | `maplibre`. Only public settings reach the browser: leaflet `tiles`/`attribution`/`max_zoom`, google `key`/`map_id`, mapbox `token`/`style`, maplibre `style`. Use a referrer-restricted Google browser key and a Mapbox `pk.` token; `kinetix:doctor` errors on an `sk.` map token.
- An unregistered or failing library: the field shows a note instead of the map and still takes typed coordinates.
- Adapters share `KinetixMapView` (`setView`, `setPin`, `setCircle`, `onClick`, `onPinMoved`, `resize`, `destroy`) via `createKinetixMap()`; the composable is `useKinetixMap()`. Never import a map library in published code.

## Geocoders (server)

- `kinetix.maps.geocoder` (default `nominatim`, `null` turns search off) names an entry of `kinetix.maps.geocoders`: driver `nominatim` (`url`, `email`), `google` (`key`, a server key), `mapbox` (`token`, server-side), or a class implementing `Happones\Kinetix\Maps\Geocoder` (`search($query, $locale, $limit)`, `reverse($lat, $lng, $locale)`, results `{label, latitude, longitude}`), built with its entry as `$config`. Throw `Maps\GeocodingFailed` when the source can't answer.
- Endpoint `GET {prefix}/forms/geocode` (`kinetix.forms.geocode`): signed token (`DescriptorAudience::MapGeocode`, user + team) naming the geocoder, throttled per user (`kinetix-geocode`, `maps.geocode_throttle` `'30,1'`), answers cached server-side (`geocode_cache`) and in the browser (`browser_cache`), failures never cached and never carry the URL.
- Nominatim's public instance: identifying User-Agent (app name + URL), ~1 req/s, no autocomplete — use your own instance or another geocoder for real traffic.

## Teams

Values save into the record (its own team scoping applies). The geocode token holds only for the user and team it was signed for; geocoder answers and map settings are global (public places, no team data). Teams-off unchanged.
