# Maps

Kinetix draws maps with the library you choose: **Leaflet** (OpenStreetMap, no
key), **Google Maps**, **Mapbox GL** or **MapLibre GL**. Every map in Kinetix
talks to one small interface, so switching libraries is a config change, not a
rewrite. Addresses are searched on the server through a **geocoder**
(Nominatim, Google, Mapbox or your own), so the keys that cost money never reach
the browser.

This release ships the form field, `MapPicker`. A read-only map for detail
pages, a coordinates column for tables and a map of many records with clusters
are planned on the same drivers.

---

## 1. Installation

Kinetix never imports a map library itself: your app installs the one it uses
and registers it once, in its entry file. Your build resolves the import and
splits it into its own chunk, so pages without a map never download it.

::: code-group

```ts [Leaflet (default)]
// npm install leaflet
// resources/js/app.ts
import { registerKinetixMaps } from '@/composables/kinetixMaps';

registerKinetixMaps({
    leaflet: async () => {
        await import('leaflet/dist/leaflet.css');
        return import('leaflet');
    },
});
```

```ts [MapLibre]
// npm install maplibre-gl
registerKinetixMaps({
    maplibre: async () => {
        await import('maplibre-gl/dist/maplibre-gl.css');
        return import('maplibre-gl');
    },
});
```

```ts [Mapbox]
// npm install mapbox-gl
registerKinetixMaps({
    mapbox: async () => {
        await import('mapbox-gl/dist/mapbox-gl.css');
        return import('mapbox-gl');
    },
});
```

```ts [Google Maps]
// Nothing to install: without a loader, Kinetix loads the Maps JavaScript API
// with the browser key from kinetix.maps.drivers.google.key. Register a loader
// only to load it your own way:
registerKinetixMaps({
    google: async () => {
        const { Loader } = await import('@googlemaps/js-api-loader');
        await new Loader({ apiKey: '…', version: 'weekly' }).load();
        return window.google.maps;
    },
});
```

:::

Then pick the driver in `config/kinetix.php` (or `KINETIX_MAPS_DRIVER`):

```php
'maps' => [
    'driver' => env('KINETIX_MAPS_DRIVER', 'leaflet'), // leaflet | google | mapbox | maplibre
    'drivers' => [
        'leaflet'  => ['tiles' => 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', 'attribution' => '&copy; OpenStreetMap contributors', 'max_zoom' => 19],
        'google'   => ['key' => env('KINETIX_MAPS_GOOGLE_BROWSER_KEY'), 'map_id' => env('KINETIX_MAPS_GOOGLE_MAP_ID')],
        'mapbox'   => ['token' => env('KINETIX_MAPS_MAPBOX_PUBLIC_TOKEN'), 'style' => 'mapbox://styles/mapbox/streets-v12'],
        'maplibre' => ['style' => 'https://demotiles.maplibre.org/style.json'],
    ],
    'center'     => [20.0, 0.0], // where an empty map opens
    'zoom'       => 2,
    'point_zoom' => 16,          // the zoom a placed point is shown at
    'precise_within' => 100,     // meters; see "Approximate locations"
    // …geocoders, below
],
```

::: warning What reaches the browser
Each driver's settings are sent to the browser, and only the public ones:
`tiles`, `attribution` and `max_zoom` (Leaflet), `key` and `map_id` (Google),
`token` and `style` (Mapbox), `style` (MapLibre). Any other key in a driver's
entry stays on the server. Use keys meant to be public:

- **Google:** a browser key restricted to your domains (HTTP referrers) and to
  the Maps JavaScript API. With a **Map ID** the pin is Kinetix's own; without
  one, Google's classic marker.
- **Mapbox:** a public token (`pk.…`). `kinetix:doctor` reports an error when
  the map's token is a secret one (`sk.…`).
:::

::: tip The tiles are someone's server
OpenStreetMap's tile server is run by volunteers and its
[usage policy](https://operations.osmfoundation.org/policies/tiles/) rules out
heavy traffic. For production, point `tiles` at a tile provider (or your own
server), and remember your Content-Security-Policy must allow the tile and
library hosts of the driver you use.
:::

A driver whose library isn't registered (or fails to load) shows the field
without its map, with a note. The person can still type the coordinates.

---

## 2. The `MapPicker` field

A point on a map, optionally with a radius drawn around it (a geofence). The
person can search an address, use their device's location, click the map,
drag the pin, or type the coordinates.

```php
use Happones\Kinetix\Forms\Components\MapPicker;

MapPicker::make('location')
    ->latitude('latitude')
    ->longitude('longitude')
    ->radius('geofence_radius', min: 10, max: 5000, default: 150)
    ->geocodeFrom(['address'])
    ->required();
```

### Where the value is kept

The value is `{ latitude, longitude, radius }`, or `null` when there is no
point. Coordinates are rounded to 7 decimals (about a centimeter).

- **In its own columns** — name them with `latitude()` and `longitude()` (both
  are needed), and give the radius a column in `radius()`. The form fills the
  field from those columns and saves them back: `getState()` returns
  `latitude`, `longitude` and `geofence_radius`, not `location`. Removing the
  point writes `null` to every column.
- **In one column** — without `latitude()`/`longitude()`, the whole value is
  kept in the attribute named after the field. Cast it to `array`.

A `decimal(10, 7)` column holds a coordinate exactly. Index the pair
(`$table->index(['latitude', 'longitude'])`) if you will search by area.

On a settings page each column is its own setting (`company.office_latitude`,
`company.office_longitude`), read back into the field.

### Methods

| Method | What it does |
|---|---|
| `latitude(string $column)` / `longitude(string $column)` | Keep each coordinate in its own column. |
| `radius(?string $column = null, float $min = 1, float $max = 50000, ?float $default = null, float $step = 1)` | Draw a radius in meters around the pin, validated between `$min` and `$max`. A new point gets `$default`. Without a column, the radius is part of the field's own value. |
| `geocodeFrom(array\|string $fields)` | Add **Locate from the address**: searches what those fields of the same form hold (text inputs, an `AddressPicker`) and places the pin on the best match. |
| `searchable(bool $condition = true)` | Show the address search (on by default, when a geocoder is set). |
| `geocoder(string $name)` | Search with another entry of `maps.geocoders`, or a `Geocoder` class. |
| `myLocation(bool $condition = true)` | **Use my location** (on by default; the browser asks the person, and it needs HTTPS). |
| `preciseWithin(int\|float\|null $meters)` | How far off the device may be before the pin is called approximate, instead of `maps.precise_within`. `null` never warns. |
| `driver(string $driver)` | Draw this field with another driver than `maps.driver`. |
| `center(float $latitude, float $longitude, ?int $zoom = null)` | Where the map opens while the field is empty. |
| `height(int $pixels)` | The map's height (320 by default, at least 160). |

### Approximate locations

A computer has no GPS: its browser estimates where it is from the network, and
can be off by kilometers. When the device says it may be off by more than
`maps.precise_within` meters (100 by default), **Use my location** still places
the pin, and:

- the map zooms to show everywhere the device may be, not to the pin;
- a notice says how far off it may be ("Your location is approximate (±5 km).")
  and what to do: drag the pin, or search the address when the field has a
  search. It goes away when the pin moves, by any means.

The notice doesn't block saving, and the margin isn't part of the value. Set it
to what your use can bear, for the app or for one field:

```php
MapPicker::make('entrance')->preciseWithin(20);   // a door
MapPicker::make('region')->preciseWithin(null);   // any point in the area will do
```

### Validation

The field validates itself (`GeoPointRule`): latitude between -90 and 90,
longitude between -180 and 180, both or neither, and the radius within its
bounds. A point without coordinates counts as empty, so `required()` refuses
it.

### Using it

- **Search** runs when the person presses Enter or **Search**, never on every
  keystroke: some geocoders forbid it, and each search may cost you a request.
  The places found are listed; choosing one places the pin and zooms to it.
- **Click** the map to place the pin; **drag** it to move it. The radius
  follows.
- **Latitude** and **longitude** inputs are always there: they are how the
  field is used by keyboard and screen reader, and the way to paste exact
  coordinates. The field's label points to the search input (or to the
  latitude when there is no search). Placing the pin announces its position.
- The scroll wheel zooms the map only once it has focus, and on a phone Google
  Maps moves with two fingers, so the page still scrolls past it.

---

## 3. Geocoders: searching addresses

```php
'maps' => [
    // The address search: a geocoders entry, or null to turn it off.
    'geocoder'  => env('KINETIX_MAPS_GEOCODER', 'nominatim'),
    'geocoders' => [
        'nominatim' => [
            'driver' => 'nominatim',
            'url'    => env('KINETIX_MAPS_NOMINATIM_URL', 'https://nominatim.openstreetmap.org'),
            'email'  => env('KINETIX_MAPS_NOMINATIM_EMAIL'),
        ],
        'google' => ['driver' => 'google', 'key' => env('KINETIX_MAPS_GOOGLE_SERVER_KEY')],
        'mapbox' => ['driver' => 'mapbox', 'token' => env('KINETIX_MAPS_MAPBOX_SERVER_TOKEN')],
    ],
    'geocode_limit'    => 5,      // results per search (at most 10)
    'geocode_cache'    => 86400,  // seconds the server keeps an answer (0 = never)
    'browser_cache'    => 3600,   // seconds the browser keeps it
    'geocode_throttle' => '30,1', // searches per user per minute
],
```

- **Nominatim** (OpenStreetMap) needs no key. Kinetix identifies your app to it
  (`User-Agent: <app.name> (<app.url>)`), as its
  [usage policy](https://operations.osmfoundation.org/policies/nominatim/)
  requires. The public instance allows about one search per second: point
  `url` at your own instance, or another geocoder, for real traffic.
- **Google** uses the Geocoding API with a **server** key, restricted to that
  API and to your servers.
- **Mapbox** uses the Geocoding API (v6) with a token kept on the server.

The map fields call `GET {prefix}/forms/geocode` (`kinetix.forms.geocode`), with
a token the field signs for the current user and team that names its geocoder.
So a person can only call a geocoder a form offers them, a token from one team
(empresa) searches nothing in another, and each search is throttled per user
(`kinetix-geocode`). Answers are cached by query and language, and shared by
every team: they are public places, not anyone's data. A failure is never
cached, and its message never carries the request's URL (it may hold a key).

What a person types in the search box is sent to the geocoder you configure.
Tell your users if that matters to them.

### Your own geocoder

```php
use Happones\Kinetix\Maps\Geocoder;
use Happones\Kinetix\Maps\GeocodingFailed;

class CatalogGeocoder implements Geocoder
{
    /** @param array<string, mixed> $config its maps.geocoders entry */
    public function __construct(private array $config = []) {}

    public function search(string $query, string $locale, int $limit): array
    {
        // [['label' => 'Av. Reforma 1, CDMX', 'latitude' => 19.43, 'longitude' => -99.15], …]
    }

    public function reverse(float $latitude, float $longitude, string $locale): ?array
    {
        // The place at that point, or null.
    }
}
```

Register it under a name (`'geocoders' => ['catalog' => ['driver' => CatalogGeocoder::class, …]]`)
or name the class directly (`->geocoder(CatalogGeocoder::class)`). Kinetix
builds it through the container with its entry as `$config` and caches its
answers. Throw `GeocodingFailed` when your source can't answer; the field then
says the search isn't available.

---

## 4. Teams

`MapPicker` saves into the record like any other field, so the record's own team
scoping applies. The geocode endpoint lives under the team's URL in a team app,
and its token holds for the user and the team it was signed for. Map settings and
geocoder answers are global: they hold no team's data. With teams off, nothing
changes.

---

## 5. Checks

`kinetix:doctor` reports:

- an **error** when `maps.drivers.mapbox.token` is a secret token (`sk.…`);
- an **error** when `maps.geocoder` names an entry that doesn't exist;
- a **warning** when the Google or Mapbox driver is chosen without its key or
  token.
