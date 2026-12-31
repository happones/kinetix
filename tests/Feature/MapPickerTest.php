<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Forms\Components\MapPicker;
use Happones\Kinetix\Forms\Components\TextInput;
use Happones\Kinetix\Forms\Form;
use Happones\Kinetix\Maps\Geocoder;
use Happones\Kinetix\Maps\KinetixMaps;
use Happones\Kinetix\Support\DescriptorAudience;
use Happones\Kinetix\Support\SignedDescriptor;
use Happones\Kinetix\Tests\TestCase;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class MapPlace extends Model
{
    protected $table = 'map_places';

    protected $guarded = [];

    protected $casts = ['location' => 'array'];
}

class FixedGeocoder implements Geocoder
{
    /**
     * @param array<string, mixed> $config
     */
    public function __construct(public array $config = []) {}

    public function search(string $query, string $locale, int $limit): array
    {
        return [['label' => "{$query} ({$locale})", 'latitude' => 19.4326, 'longitude' => -99.1332]];
    }

    public function reverse(float $latitude, float $longitude, string $locale): ?array
    {
        return ['label' => 'Here', 'latitude' => $latitude, 'longitude' => $longitude];
    }
}

/**
 * The map field: its value, the columns it is kept in, its validation, what
 * reaches the browser, and the address search behind it.
 */
class MapPickerTest extends TestCase
{
    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('cache.default', 'array');
        $app['config']->set('app.name', 'Acme');
        $app['config']->set('app.url', 'https://acme.test');
    }

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('map_places', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedInteger('geofence_radius')->nullable();
            $table->json('location')->nullable();
            $table->timestamps();
        });
    }

    private function columns(): MapPicker
    {
        return MapPicker::make('location')
            ->latitude('latitude')
            ->longitude('longitude')
            ->radius('geofence_radius', min: 10, max: 5000, default: 150);
    }

    public function test_a_point_is_filled_from_its_columns_and_saved_back_to_them(): void
    {
        $place = MapPlace::create(['name' => 'Plant', 'latitude' => 19.4326077, 'longitude' => -99.133208, 'geofence_radius' => 200]);

        $form = Form::make(new MapPlace)->schema([TextInput::make('name'), $this->columns()])->fill($place->fresh());

        $this->assertSame(
            ['latitude' => 19.4326077, 'longitude' => -99.133208, 'radius' => 200.0],
            $this->formData($form)['location'],
        );

        $state = $form->getState(['location' => ['latitude' => '20.6596988', 'longitude' => '-103.3496092', 'radius' => 300]]);

        $this->assertArrayNotHasKey('location', $state);
        $this->assertSame(['name' => 'Plant', 'latitude' => 20.6596988, 'longitude' => -103.3496092, 'geofence_radius' => 300.0], $state);

        $place->update($state);
        $this->assertSame('20.6596988', (string) $place->fresh()->latitude);
    }

    public function test_removing_the_point_clears_every_column(): void
    {
        $form = Form::make(new MapPlace)->schema([$this->columns()])->fill(new MapPlace);

        $this->assertNull($this->formData($form)['location']);
        $this->assertSame(
            ['latitude' => null, 'longitude' => null, 'geofence_radius' => null],
            $form->getState(['location' => null]),
        );
    }

    public function test_without_columns_the_point_is_kept_under_the_fields_own_name(): void
    {
        $place = MapPlace::create(['location' => ['latitude' => 1.5, 'longitude' => 2.5]]);
        $field = MapPicker::make('location')->radius(default: 50);

        $form = Form::make(new MapPlace)->schema([$field])->fill($place->fresh());

        $this->assertSame(['latitude' => 1.5, 'longitude' => 2.5, 'radius' => null], $this->formData($form)['location']);
        $this->assertSame(
            ['location' => ['latitude' => 1.1234568, 'longitude' => 2.0, 'radius' => 75.0]],
            $form->getState(['location' => ['latitude' => 1.123456789, 'longitude' => 2, 'radius' => 75]]),
            'kept whole under its name, coordinates rounded to 7 decimals',
        );
    }

    public function test_values_given_by_column_are_composed_into_the_field(): void
    {
        $form = Form::make()->schema([$this->columns()])->fill(['latitude' => '10.5', 'longitude' => '-20.25', 'geofence_radius' => 80]);

        $this->assertSame(['latitude' => 10.5, 'longitude' => -20.25, 'radius' => 80.0], $this->formData($form)['location']);
    }

    public function test_one_column_alone_is_a_mistake(): void
    {
        $this->expectException(InvalidArgumentException::class);

        MapPicker::make('location')->latitude('latitude')->attributeNames();
    }

    public function test_validation_checks_the_ranges_the_pair_and_the_radius(): void
    {
        $field = $this->columns()->required();
        $check = fn (mixed $value): bool => Validator::make(['location' => $value], ['location' => $field->getRules()])->passes();

        $this->assertTrue($check(['latitude' => 19.4, 'longitude' => -99.1, 'radius' => 150]));
        $this->assertTrue($check(['latitude' => '-90', 'longitude' => '180', 'radius' => null]));
        $this->assertFalse($check(null), 'required');
        $this->assertFalse($check(['latitude' => null, 'longitude' => null]), 'an empty point is no point');
        $this->assertFalse($check(['latitude' => 91, 'longitude' => 0]));
        $this->assertFalse($check(['latitude' => 0, 'longitude' => -181]));
        $this->assertFalse($check(['latitude' => 10, 'longitude' => null]), 'both or neither');
        $this->assertFalse($check(['latitude' => 'north', 'longitude' => 1]));
        $this->assertFalse($check(['latitude' => 1, 'longitude' => 1, 'radius' => 5]), 'below the minimum');
        $this->assertFalse($check(['latitude' => 1, 'longitude' => 1, 'radius' => 5001]), 'above the maximum');
        $this->assertFalse($check('19.4,-99.1'));

        $optional = $this->columns();
        $this->assertTrue(Validator::make(['location' => null], ['location' => $optional->getRules()])->passes());
        $this->assertTrue(Validator::make(['location' => ['latitude' => null, 'longitude' => null]], ['location' => $optional->getRules()])->passes());
    }

    public function test_a_form_refuses_a_point_out_of_range(): void
    {
        $form = Form::make(new MapPlace)->schema([$this->columns()])->fill(new MapPlace);

        $this->expectException(ValidationException::class);

        $form->validate(['location' => ['latitude' => 120, 'longitude' => 0]]);
    }

    public function test_the_browser_gets_the_drivers_public_settings_and_a_geocode_token(): void
    {
        config()->set('kinetix.maps.driver', 'google');
        config()->set('kinetix.maps.drivers.google', ['key' => 'browser-key', 'map_id' => 'abc', 'server_key' => 'never']);

        $data = $this->columns()->geocodeFrom('address')->center(19.43, -99.13)->toData('create');

        $config = $data?->mapConfig;
        $this->assertSame('map-picker', $data?->type);
        $this->assertSame('google', $config['driver']);
        $this->assertSame(['key' => 'browser-key', 'map_id' => 'abc'], $config['settings'], 'only the settings meant to be public');
        $this->assertSame([19.43, -99.13], $config['center']);
        $this->assertSame(16, $config['zoom']);
        $this->assertSame(['min' => 10.0, 'max' => 5000.0, 'step' => 1.0, 'default' => 150.0], $config['radius']);
        $this->assertSame(['address'], $config['geocodeFrom']);
        $this->assertTrue($config['searchable']);

        $payload = SignedDescriptor::open((string) $config['geocodeToken']);
        $this->assertSame('nominatim', $payload['geocoder'] ?? null);
        $this->assertSame(DescriptorAudience::MapGeocode->value, $payload['aud'] ?? null);
    }

    public function test_a_device_location_is_called_approximate_past_a_configurable_margin(): void
    {
        $margin = static fn (MapPicker $field): mixed => $field->toData('create')?->mapConfig['preciseWithin'];

        $this->assertSame(100.0, $margin(MapPicker::make('location')));

        config()->set('kinetix.maps.precise_within', 250);
        $this->assertSame(250.0, $margin(MapPicker::make('location')));
        $this->assertSame(20.0, $margin(MapPicker::make('location')->preciseWithin(20)), 'a field sets its own');
        $this->assertNull($margin(MapPicker::make('location')->preciseWithin(null)), 'a field can turn it off');

        config()->set('kinetix.maps.precise_within', null);
        $this->assertNull($margin(MapPicker::make('location')), 'and so can the app');
        $this->assertSame(20.0, $margin(MapPicker::make('location')->preciseWithin(20)));
    }

    public function test_a_negative_margin_fails_loudly(): void
    {
        $this->expectException(InvalidArgumentException::class);

        MapPicker::make('location')->preciseWithin(-1);
    }

    public function test_without_a_geocoder_there_is_no_search(): void
    {
        config()->set('kinetix.maps.geocoder', null);

        $config = $this->columns()->geocodeFrom('address')->toData('create')?->mapConfig;

        $this->assertNull($config['geocodeToken']);
        $this->assertFalse($config['searchable']);
        $this->assertSame([], $config['geocodeFrom']);
    }

    public function test_an_unknown_geocoder_fails_loudly(): void
    {
        $this->expectException(InvalidArgumentException::class);

        MapPicker::make('location')->geocoder('nope')->toData('create');
    }

    public function test_an_unknown_driver_fails_loudly(): void
    {
        $this->expectException(InvalidArgumentException::class);

        MapPicker::make('location')->driver('bing');
    }

    public function test_nominatim_is_searched_with_the_apps_identity_and_answers_are_cached(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/search*' => Http::response([
                ['display_name' => 'Zócalo, CDMX', 'lat' => '19.4326', 'lon' => '-99.1332'],
                ['display_name' => 'Broken', 'lat' => 'x', 'lon' => '1'],
            ]),
        ]);

        app()->setLocale('es');

        $this->getJson(route('kinetix.forms.geocode', ['token' => $this->token('nominatim'), 'q' => '  Zócalo  ']))
            ->assertOk()
            ->assertHeader('Cache-Control', 'max-age=3600, private')
            ->assertExactJson(['results' => [['label' => 'Zócalo, CDMX', 'latitude' => 19.4326, 'longitude' => -99.1332]]]);

        $this->getJson(route('kinetix.forms.geocode', ['token' => $this->token('nominatim'), 'q' => 'zócalo']))->assertOk();

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => $request['q'] === 'Zócalo'
            && $request['accept-language']                            === 'es'
            && $request['format']                                     === 'jsonv2'
            && $request->header('User-Agent')[0]                      === 'Acme (https://acme.test)');
    }

    public function test_google_and_mapbox_answers_are_read(): void
    {
        config()->set('kinetix.maps.geocoders.google.key', 'server-key');
        config()->set('kinetix.maps.geocoders.mapbox.token', 'sk.server');

        Http::fake([
            'maps.googleapis.com/*' => Http::sequence()
                ->push(['status' => 'OK', 'results' => [['formatted_address' => 'Guadalajara', 'geometry' => ['location' => ['lat' => 20.67, 'lng' => -103.35]]]]])
                ->push(['status' => 'ZERO_RESULTS', 'results' => []])
                ->push(['status' => 'REQUEST_DENIED']),
            'api.mapbox.com/*' => Http::response(['features' => [
                ['properties' => ['full_address' => 'Monterrey'], 'geometry' => ['coordinates' => [-100.31, 25.68]]],
            ]]),
        ]);

        $this->getJson(route('kinetix.forms.geocode', ['token' => $this->token('google'), 'q' => 'Guadalajara']))
            ->assertExactJson(['results' => [['label' => 'Guadalajara', 'latitude' => 20.67, 'longitude' => -103.35]]]);
        $this->getJson(route('kinetix.forms.geocode', ['token' => $this->token('google'), 'q' => 'Nowhere at all']))
            ->assertExactJson(['results' => []]);
        $this->getJson(route('kinetix.forms.geocode', ['token' => $this->token('google'), 'q' => 'Denied place']))
            ->assertStatus(502);
        $this->getJson(route('kinetix.forms.geocode', ['token' => $this->token('mapbox'), 'q' => 'Monterrey']))
            ->assertExactJson(['results' => [['label' => 'Monterrey', 'latitude' => 25.68, 'longitude' => -100.31]]]);

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'googleapis') && $request['key'] === 'server-key');
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'mapbox') && $request['access_token'] === 'sk.server');
    }

    public function test_a_failure_is_not_cached_and_never_shows_the_url(): void
    {
        config()->set('kinetix.maps.geocoders.google.key', 'secret-key');

        Http::fake(['maps.googleapis.com/*' => Http::sequence()
            ->push('down', 500)
            ->push(['status' => 'OK', 'results' => []])]);

        $response = $this->getJson(route('kinetix.forms.geocode', ['token' => $this->token('google'), 'q' => 'Puebla']))
            ->assertStatus(502);

        $this->assertStringNotContainsString('secret-key', (string) $response->getContent());

        $this->getJson(route('kinetix.forms.geocode', ['token' => $this->token('google'), 'q' => 'Puebla']))
            ->assertOk();
    }

    public function test_an_apps_own_geocoder_answers_searches_and_points(): void
    {
        config()->set('kinetix.maps.geocoders.ours', ['driver' => FixedGeocoder::class, 'region' => 'mx']);

        $this->getJson(route('kinetix.forms.geocode', ['token' => $this->token('ours'), 'q' => 'Centro']))
            ->assertExactJson(['results' => [['label' => 'Centro (en)', 'latitude' => 19.4326, 'longitude' => -99.1332]]]);

        $this->getJson(route('kinetix.forms.geocode', ['token' => $this->token('ours'), 'lat' => '19.5', 'lng' => '-99.5']))
            ->assertExactJson(['results' => [['label' => 'Here', 'latitude' => 19.5, 'longitude' => -99.5]]]);

        $geocoder = app(KinetixMaps::class)->geocoder('ours')->inner();
        $this->assertInstanceOf(FixedGeocoder::class, $geocoder);
        $this->assertSame('mx', $geocoder->config['region']);

        // A class may be named directly.
        $this->getJson(route('kinetix.forms.geocode', ['token' => $this->token(FixedGeocoder::class), 'q' => 'Norte']))->assertOk();
    }

    public function test_the_endpoint_refuses_bad_tokens_and_requests(): void
    {
        $this->getJson(route('kinetix.forms.geocode', ['token' => 'forged', 'q' => 'Centro']))->assertStatus(400);
        $this->getJson(route('kinetix.forms.geocode', ['token' => $this->token('unknown'), 'q' => 'Centro']))->assertStatus(400);

        $foreign = SignedDescriptor::seal(['geocoder' => 'nominatim'], DescriptorAudience::AddressLocations);
        $this->getJson(route('kinetix.forms.geocode', ['token' => $foreign, 'q' => 'Centro']))->assertForbidden();

        $this->getJson(route('kinetix.forms.geocode', ['token' => $this->token('nominatim'), 'q' => 'ab']))->assertStatus(422);
        $this->getJson(route('kinetix.forms.geocode', ['token' => $this->token('nominatim'), 'lat' => '95', 'lng' => '0']))->assertStatus(422);
    }

    public function test_searches_are_throttled(): void
    {
        config()->set('kinetix.maps.geocode_throttle', '2,1');
        config()->set('kinetix.maps.geocoders.ours', ['driver' => FixedGeocoder::class]);

        foreach ([1, 2] as $attempt) {
            $this->getJson(route('kinetix.forms.geocode', ['token' => $this->token('ours'), 'q' => "Place {$attempt}"]))->assertOk();
        }

        $this->getJson(route('kinetix.forms.geocode', ['token' => $this->token('ours'), 'q' => 'Place 3']))->assertStatus(429);
    }

    public function test_the_doctor_flags_a_secret_token_a_missing_key_and_an_unknown_geocoder(): void
    {
        $messages = function (): array {
            Artisan::call('kinetix:doctor', ['--json' => true]);

            return array_column((array) json_decode(Artisan::output(), true)['findings'], 'level', 'message');
        };

        $this->assertSame([], array_filter($messages(), static fn (string $message): bool => str_contains($message, 'maps.') || str_contains($message, 'map driver'), ARRAY_FILTER_USE_KEY));

        config()->set('kinetix.maps.driver', 'mapbox');
        config()->set('kinetix.maps.drivers.mapbox.token', 'sk.secret');
        config()->set('kinetix.maps.geocoder', 'missing');

        $found = $messages();
        $this->assertSame('error', $found['maps.drivers.mapbox.token is a secret token, and it is sent to the browser'] ?? null);
        $this->assertSame('error', $found['maps.geocoder names [missing], which is not in maps.geocoders'] ?? null);

        config()->set('kinetix.maps.drivers.mapbox.token', null);
        $this->assertSame('warning', $messages()['the mapbox map driver has no token, so map fields show no map'] ?? null);
    }

    private function token(string $geocoder): string
    {
        return SignedDescriptor::seal(['geocoder' => $geocoder], DescriptorAudience::MapGeocode);
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Form $form): array
    {
        $data = (new \ReflectionProperty($form, 'data'))->getValue($form);

        return is_array($data) ? $data : [];
    }
}
