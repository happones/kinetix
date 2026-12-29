<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Docs\DocsManager;
use Happones\Kinetix\Tests\TestCase;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;

class DocsExportTest extends TestCase
{
    private string $docsPath;

    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $this->docsPath = sys_get_temp_dir().'/kinetix-docs-export-'.uniqid();

        $app['config']->set('kinetix.docs.enabled', true);
        $app['config']->set('kinetix.docs.path', $this->docsPath);
        $app['config']->set('kinetix.docs.openapi', ['api' => ['spec' => $this->docsPath.'/openapi.json', 'exclude' => ['admin/*']]]);
        $app['config']->set('cache.default', 'array');
        $app['config']->set('app.url', 'https://acme.test');

        File::ensureDirectoryExists($this->docsPath.'/en');
        $this->write($this->spec());
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->docsPath);

        parent::tearDown();
    }

    /**
     * @param array<string, mixed> $spec
     */
    private function write(array $spec): void
    {
        File::put($this->docsPath.'/openapi.json', (string) json_encode($spec));
    }

    /**
     * @return array<string, mixed>
     */
    private function spec(): array
    {
        $body = ['type' => 'object', 'required' => ['name'], 'properties' => ['name' => ['type' => 'string', 'example' => 'Mug'], 'meta' => ['type' => 'object', 'properties' => (object) []], 'security' => ['type' => 'object', 'properties' => (object) []]]];

        return [
            'openapi'    => '3.1.0',
            'info'       => ['title' => 'Acme API', 'version' => '2.1.0', 'description' => 'For {{ team }}.', 'x-notes' => 'internal notes'],
            'servers'    => [['url' => 'https://api.acme.test/v1'], ['url' => 'https://staging.internal']],
            'security'   => [['bearer' => []]],
            'tags'       => [['name' => 'Products', 'description' => 'The catalog.'], ['name' => 'Backoffice', 'description' => 'Staff only.']],
            'webhooks'   => ['secret' => (object) []],
            'x-internal' => 'hidden',
            'paths'      => [
                '/products/{product}' => [
                    'parameters' => [['name' => 'product', 'in' => 'path', 'required' => true, 'description' => 'Its id.', 'schema' => ['type' => 'integer', 'example' => 7]]],
                    'get'        => [
                        'tags'       => ['Products'], 'summary' => 'Read a `product`',
                        'parameters' => [
                            ['name' => 'fields', 'in' => 'query', 'schema' => ['type' => 'string']],
                            ['name' => 'lang', 'in' => 'query', 'required' => true, 'schema' => ['type' => 'string', 'example' => 'es mx']],
                        ],
                        'responses' => ['200' => ['description' => 'It', 'content' => ['application/json' => ['schema' => $body]]], 'default' => ['description' => 'Error']],
                    ],
                    'put' => ['tags' => ['Products'], 'summary' => 'Update', 'security' => [['basic' => []]], 'requestBody' => ['content' => ['application/json' => ['schema' => $body]]], 'responses' => ['204' => ['description' => 'Done']]],
                ],
                '/products/{product}/photo' => ['post' => [
                    'tags'        => ['Products'], 'summary' => 'Upload', 'deprecated' => true,
                    'requestBody' => ['content' => ['multipart/form-data' => ['schema' => ['type' => 'object', 'properties' => [
                        'file' => ['type' => 'string', 'format' => 'binary'],
                        'crop' => ['type' => 'object', 'properties' => ['x' => ['type' => 'integer', 'example' => 3]]],
                    ]]]]],
                    'responses' => ['201' => ['description' => 'Stored']],
                ]],
                '/ping'          => ['get' => ['servers' => [['url' => 'https://ping.internal']], 'callbacks' => ['onPing' => (object) []], 'summary' => 'Ping', 'security' => [], 'responses' => ['200' => ['description' => 'Pong']]]],
                '/admin/secrets' => ['get' => ['tags' => ['Backoffice'], 'security' => [['staffKey' => []]], 'summary' => 'Secrets', 'responses' => ['200' => ['$ref' => '#/components/responses/Secret']]]],
            ],
            'components' => [
                'securitySchemes' => ['bearer' => ['type' => 'http', 'scheme' => 'bearer', 'description' => 'From Developers.'], 'basic' => ['type' => 'http', 'scheme' => 'basic'], 'staffKey' => ['type' => 'apiKey', 'in' => 'header', 'name' => 'X-Staff']],
                'responses'       => ['Secret' => ['description' => 'Not for you']],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function download(string $format): array
    {
        $this->app->forgetScopedInstances();

        return (array) json_decode((string) $this->get("/docs/api/{$format}.json")->assertOk()->getContent(), true);
    }

    public function test_the_collection_has_a_folder_per_resource_and_the_variables_to_fill_in(): void
    {
        $this->get('/docs/api/postman.json')->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="acme-api.postman_collection.json"');

        $collection = $this->download('postman');

        $this->assertSame('Acme API', $collection['info']['name']);
        $this->assertSame('https://schema.getpostman.com/json/collection/v2.1.0/collection.json', $collection['info']['schema']);
        $this->assertSame(['Products', 'Other'], array_column($collection['item'], 'name'));
        $this->assertSame('bearer', $collection['auth']['type']);

        // The address filled in; the credentials never.
        $this->assertSame(
            ['base_url' => 'https://api.acme.test/v1', 'token' => '', 'username' => '', 'password' => ''],
            array_column($collection['variable'], 'value', 'key'),
        );
        $this->assertSame('From Developers.', $collection['variable'][1]['description']);

        // The same collection the next time, so importing it again updates it.
        $this->assertSame($collection['info']['_postman_id'], $this->download('postman')['info']['_postman_id']);
    }

    public function test_a_request_carries_its_parameters_body_and_answers(): void
    {
        [$read, $update, $upload] = $this->download('postman')['item'][0]['item'];

        $this->assertSame('Read a product', $read['name']);
        $this->assertSame('{{base_url}}/products/:product?lang=es%20mx', $read['request']['url']['raw']);
        $this->assertSame(['products', ':product'], $read['request']['url']['path']);
        $this->assertSame([['key' => 'product', 'value' => '7', 'description' => 'Its id.']], $read['request']['url']['variable']);
        $this->assertSame([true, false], array_map(static fn (array $each): bool => $each['disabled'] ?? false, $read['request']['url']['query']));
        $this->assertArrayNotHasKey('auth', $read['request']);
        $this->assertSame(['200 It'], array_column($read['response'], 'name'));
        $this->assertSame('Mug', json_decode($read['response'][0]['body'], true)['name']);

        $this->assertSame('basic', $update['request']['auth']['type']);
        $this->assertSame('Mug', json_decode($update['request']['body']['raw'], true)['name']);
        $this->assertSame(204, $update['response'][0]['code']);

        $this->assertSame('formdata', $upload['request']['body']['mode']);
        $this->assertSame([['key' => 'crop[x]', 'value' => '3', 'type' => 'text'], ['key' => 'file', 'type' => 'file', 'src' => []]], $upload['request']['body']['formdata']);
        $this->assertNotContains('Content-Type', array_column($upload['request']['header'], 'key'));
        $this->assertStringContainsString('Deprecated', $upload['request']['description']);

        $this->assertSame('noauth', $this->download('postman')['item'][1]['item'][0]['request']['auth']['type']);
    }

    public function test_a_request_asks_for_the_type_the_operation_answers_with(): void
    {
        $spec                                                         = $this->spec();
        $spec['paths']['/ping']['get']['responses']['200']['content'] = ['application/vnd.api+json' => ['schema' => ['type' => 'string']]];
        $this->write($spec);

        $this->assertSame(['key' => 'Accept', 'value' => 'application/vnd.api+json'], $this->download('postman')['item'][1]['item'][0]['request']['header'][0]);
    }

    public function test_an_id_nobody_gave_an_example_of_is_left_to_fill_in(): void
    {
        $spec = $this->spec();
        unset($spec['paths']['/products/{product}']['parameters'][0]['schema']['example']);
        $this->write($spec);

        $this->assertSame('', $this->download('postman')['item'][0]['item'][0]['request']['url']['variable'][0]['value']);
    }

    public function test_the_files_hold_only_what_the_pages_publish(): void
    {
        $spec = $this->download('openapi');

        $this->assertSame([['url' => 'https://api.acme.test/v1']], $spec['servers']);
        $this->assertArrayNotHasKey('/admin/secrets', $spec['paths']);

        foreach (['openapi', 'postman'] as $format) {
            $file = (string) $this->get("/docs/api/{$format}.json")->getContent();

            foreach (['secrets', 'Not for you', 'staging.internal', 'internal notes', 'hidden', 'webhooks', 'Backoffice', 'Staff', 'ping.internal', 'onPing'] as $private) {
                $this->assertStringNotContainsStringIgnoringCase($private, $file);
            }
        }
    }

    public function test_the_document_keeps_the_shape_openapi_asks_for(): void
    {
        $file = json_decode((string) $this->get('/docs/api/openapi.json')->getContent());

        // An empty object isn't an empty list, nor the other way round.
        $this->assertSame([], $file->security[0]->bearer);
        $this->assertSame([], $file->paths->{'/ping'}->get->security);
        $this->assertIsObject($file->paths->{'/products/{product}'}->put->requestBody->content->{'application/json'}->schema->properties->meta->properties);
        $this->assertIsObject($file->paths->{'/products/{product}'}->put->requestBody->content->{'application/json'}->schema->properties->security->properties);
        $this->assertIsObject($file->paths->{'/ping'}->get->responses);
    }

    public function test_the_collection_is_in_the_readers_language(): void
    {
        File::ensureDirectoryExists($this->docsPath.'/es/api');
        File::put($this->docsPath.'/es/api/_openapi.json', (string) json_encode(['Products' => 'Productos', 'Update' => 'Actualizar', 'Mug' => 'Taza']));
        $this->download('postman');
        app()->setLocale('es');

        $folders = $this->download('postman')['item'];

        $this->assertSame(['Productos', 'Otros'], array_column($folders, 'name'));
        $this->assertSame('Actualizar', $folders[0]['item'][1]['name']);
        // An example is data, not a text.
        $this->assertStringContainsString('Mug', $folders[0]['item'][1]['request']['body']['raw']);
    }

    public function test_each_reader_gets_their_own_values_and_none_are_kept(): void
    {
        config()->set('kinetix.docs.placeholders', [self::class, 'team']);

        foreach (['A "quoted" team', 'Other'] as $team) {
            $this->app->forgetScopedInstances();
            $file = $this->get('/docs/api/postman.json?team='.urlencode($team))->assertOk()->getContent();
            $this->assertSame("For {$team}.", json_decode((string) $file, true)['info']['description']);
        }
    }

    /**
     * @return array<string, string>
     */
    public static function team(?Request $request): array
    {
        return ['team' => (string) $request?->query('team')];
    }

    public function test_the_collection_follows_the_document(): void
    {
        $this->download('postman');

        $spec                                     = $this->spec();
        $spec['paths']['/ping']['get']['summary'] = 'Pong';
        $this->write($spec);
        touch($this->docsPath.'/openapi.json', time() + 5);
        clearstatcache();

        $this->assertSame('Pong', $this->download('postman')['item'][1]['item'][0]['name']);
    }

    public function test_the_app_can_change_the_collection(): void
    {
        config()->set('kinetix.docs.reference.postman', [self::class, 'withScript']);

        $this->assertSame('api', $this->download('postman')['event'][0]['listen']);
        $this->assertArrayNotHasKey('event', $this->download('openapi'));
    }

    /**
     * @param  array<string, mixed> $collection
     * @return array<string, mixed>
     */
    public static function withScript(array $collection, string $section): array
    {
        return [...$collection, 'event' => [['listen' => $section]]];
    }

    public function test_a_file_opens_for_whoever_can_open_the_section(): void
    {
        config()->set('kinetix.docs.openapi.api.can', 'read-api');
        $this->get('/docs/api/postman.json')->assertNotFound();
        $this->get('/docs/api/openapi.json')->assertNotFound();

        Gate::define('read-api', static fn ($user = null): bool => true);
        $this->app->forgetScopedInstances();
        $this->get('/docs/api/postman.json')->assertOk();
    }

    public function test_downloads_can_be_turned_off(): void
    {
        $offered = function (): array {
            $this->app->forgetScopedInstances();

            return $this->withHeader('X-Inertia', 'true')->withHeader('X-Inertia-Version', '1')->get('/docs/api')->json('props.docs.section.downloads');
        };

        $this->assertSame([
            ['format' => 'postman', 'url' => '/docs/api/postman.json'],
            ['format' => 'openapi', 'url' => '/docs/api/openapi.json'],
        ], $offered());

        config()->set('kinetix.docs.reference.downloads', ['openapi']);
        $this->assertSame(['openapi'], array_column($offered(), 'format'));
        $this->get('/docs/api/postman.json')->assertNotFound();

        config()->set('kinetix.docs.openapi.api.downloads', false);
        $this->assertSame([], $offered());
        $this->get('/docs/api/openapi.json')->assertNotFound();

        // A section of written pages has no file.
        $this->get('/docs/guide/openapi.json')->assertNotFound();
    }

    public function test_the_command_writes_or_prints_the_file(): void
    {
        $output = $this->docsPath.'/out/api.json';

        $this->artisan('kinetix:docs-export', ['--output' => $output])->assertSuccessful();
        $this->assertSame('Acme API', json_decode((string) File::get($output), true)['info']['name']);

        $this->artisan('kinetix:docs-export', ['section' => 'api', '--format' => 'openapi'])->expectsOutputToContain('"openapi": "3.1.0"')->assertSuccessful();
        $this->artisan('kinetix:docs-export', ['--format' => 'word'])->assertFailed();
        $this->artisan('kinetix:docs-export', ['section' => 'nope'])->assertFailed();
        $this->assertNotNull(app(DocsManager::class)->section('api'));
    }
}
