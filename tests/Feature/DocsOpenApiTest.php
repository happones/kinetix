<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Docs\DocsManager;
use Happones\Kinetix\Docs\OpenApi\ApiReferences;
use Happones\Kinetix\Docs\OpenApi\OpenApiDocument;
use Happones\Kinetix\Tests\Fakes\ShoutSample;
use Happones\Kinetix\Tests\TestCase;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Testing\TestResponse;
use Symfony\Component\Yaml\Yaml;

class DocsOpenApiTest extends TestCase
{
    private string $docsPath;

    private string $specPath;

    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $this->docsPath = sys_get_temp_dir().'/kinetix-docs-openapi-'.uniqid();
        $this->specPath = $this->docsPath.'/openapi.json';

        $app['config']->set('kinetix.docs.enabled', true);
        $app['config']->set('kinetix.docs.path', $this->docsPath);
        $app['config']->set('kinetix.docs.openapi', ['reference' => $this->specPath]);
        $app['config']->set('kinetix.docs.cache.enabled', false);
        $app['config']->set('app.url', 'https://acme.test');

        File::ensureDirectoryExists($this->docsPath.'/en/guide');
        File::put($this->docsPath.'/en/guide/index.md', "---\nsection: Guide\norder: 1\n---\nHello.");
        File::put($this->specPath, (string) json_encode($this->spec()));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->docsPath);

        parent::tearDown();
    }

    /**
     * @return array<string, mixed>
     */
    private function spec(): array
    {
        $product = ['$ref' => '#/components/schemas/Product'];

        return [
            'openapi'  => '3.1.0',
            'info'     => ['title' => 'Acme API', 'version' => '2.1.0', 'description' => 'Manage your **catalog**.'],
            'servers'  => [['url' => '/api/v1']],
            'security' => [['bearerAuth' => []]],
            'tags'     => [['name' => 'Products', 'description' => 'The catalog.']],
            'paths'    => [
                '/products' => [
                    'get' => [
                        'tags'       => ['Products'],
                        'summary'    => 'List products',
                        'parameters' => [['name' => 'page[size]', 'in' => 'query', 'schema' => ['type' => 'integer'], 'description' => 'Per page | max 100']],
                        'responses'  => ['200' => ['description' => 'The products', 'content' => ['application/json' => ['schema' => ['type' => 'array', 'items' => $product]]]]],
                    ],
                    'post' => [
                        'tags'        => ['Products'],
                        'summary'     => 'Create a product',
                        'requestBody' => ['content' => ['application/json' => ['schema' => $product]]],
                        'responses'   => ['201' => ['description' => 'Created', 'content' => ['application/json' => ['schema' => $product]]]],
                    ],
                ],
                '/products/{id}' => [
                    'parameters' => [['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string', 'format' => 'uuid']]],
                    'delete'     => [
                        'tags'       => ['Products'],
                        'summary'    => 'Delete a product',
                        'deprecated' => true,
                        'responses'  => ['204' => ['description' => 'Deleted']],
                    ],
                ],
                '/ping' => [
                    'get' => ['summary' => 'Ping', 'security' => [], 'responses' => ['200' => ['description' => 'Pong']]],
                ],
            ],
            'components' => [
                'securitySchemes' => ['bearerAuth' => ['type' => 'http', 'scheme' => 'bearer']],
                'schemas'         => [
                    'Product' => [
                        'allOf' => [
                            ['$ref' => '#/components/schemas/Named'],
                            [
                                'type'       => 'object',
                                'required'   => ['price'],
                                'properties' => [
                                    'price'      => ['type' => 'number', 'example' => 12.5],
                                    'createdAt'  => ['type' => 'string', 'format' => 'date-time', 'readOnly' => true],
                                    'secret'     => ['type' => 'string', 'writeOnly' => true, 'example' => 'shh'],
                                    'status'     => ['type' => 'string', 'enum' => ['draft', 'active']],
                                    'dimensions' => ['type' => 'object', 'properties' => ['width' => ['type' => 'integer']]],
                                    'parent'     => ['$ref' => '#/components/schemas/Product'],
                                ],
                            ],
                        ],
                    ],
                    'Named' => ['type' => 'object', 'required' => ['name'], 'properties' => ['name' => ['type' => 'string', 'example' => "O'Brien mug"]]],
                ],
            ],
        ];
    }

    private function inertia(string $uri): TestResponse
    {
        return $this->withHeader('X-Inertia', 'true')->withHeader('X-Inertia-Version', '1')->get($uri);
    }

    public function test_the_document_becomes_a_section_with_a_page_per_tag(): void
    {
        $section = app(DocsManager::class)->section('reference');

        $this->assertSame('Acme API', $section?->title);
        $this->assertSame(['', 'products', 'other'], array_map(fn ($page) => $page->slug, $section->pages));
        $this->assertSame(['guide', 'reference'], array_keys(app(DocsManager::class)->sections()));
    }

    public function test_the_landing_page_has_the_base_url_authentication_and_resources(): void
    {
        $html = $this->inertia('/docs/reference')->assertOk()->json('props.docs.page.html');

        $this->assertStringContainsString('<strong>catalog</strong>', $html);
        $this->assertStringContainsString('https://acme.test/api/v1', $html);
        $this->assertStringContainsString('<li>Bearer token</li>', $html);
        $this->assertStringContainsString('href="/docs/reference/products"', $html);
        $this->assertStringContainsString('Version 2.1.0', $html);
        // Every endpoint is one click away, at its own heading.
        $this->assertStringContainsString('href="/docs/reference/products#create-a-product"', $html);
    }

    public function test_a_tag_page_lists_its_operations_with_parameters_bodies_samples_and_responses(): void
    {
        $response = $this->inertia('/docs/reference/products')->assertOk();
        $html     = $response->json('props.docs.page.html');
        $this->assertSame(
            ['List products', 'Create a product', 'Delete a product'],
            array_column($response->json('props.docs.page.toc'), 'text'),
        );
        // Parameters, by where they go.
        $this->assertStringContainsString('>Query parameters</p>', $html);
        $this->assertStringContainsString('<code>page[size]</code><span class="kx-api-type">integer</span></div>', $html);
        $this->assertStringContainsString('Per page | max 100', $html);
        $this->assertStringContainsString('<code>id</code><span class="kx-api-type">string (uuid)</span><span class="kx-api-required">Required</span>', $html);
        // The request body: allOf merged, nested objects under their parent,
        // enums listed.
        $this->assertStringContainsString('<span class="kx-api-of"> dimensions</span></summary><ul class="kx-api-fields"><li><div class="kx-api-field"><code>width</code>', $html);
        $this->assertStringContainsString('Allowed values: <code>draft</code> <code>active</code>', $html);
        $this->assertStringContainsString('<code>name</code><span class="kx-api-type">string</span><span class="kx-api-required">', $html);
        // Samples in three languages, authenticated, with an example body
        // (read as text: the code is highlighted token by token).
        $code = html_entity_decode(strip_tags($html), ENT_QUOTES);
        $this->assertSame(3, substr_count($html, 'data-kx-sync'));
        $this->assertSame(['GET', 'POST', 'DELETE'], array_column($response->json('props.docs.page.toc'), 'method'));
        $this->assertSame('reference', $response->json('props.docs.page.layout'));
        preg_match_all('/\sid="([^"]+)"/', $html, $ids);
        $this->assertSame($ids[1], array_unique($ids[1]), 'Two pieces of the page share an id.');
        $this->assertStringContainsString('Authorization: Bearer $API_TOKEN', $code);
        $this->assertStringContainsString("withToken(env('API_TOKEN'))", $code);
        $this->assertStringContainsString("'name' => 'O\\'Brien mug'", $code);
        $this->assertStringContainsString('"name": "O\'\\\'\'Brien mug"', $code);
        // A request leaves out what the server fills in; a response, what
        // only goes in.
        [$body, $responses] = explode('>Responses</p>', explode('>Create a product<', $html)[1]);
        $this->assertStringNotContainsString('<code>createdAt</code>', $body);
        $this->assertStringContainsString('<code>secret</code>', $body);
        $this->assertStringContainsString('<code>createdAt</code>', $responses);
        $this->assertStringContainsString('"createdAt": "2026-01-01T09:00:00Z"', $code);
        // Three request samples (curl, PHP, JavaScript), no response example.
        $this->assertSame(3, substr_count($code, '"secret"') + substr_count($code, "'secret'"));
        // A schema that contains itself is spelled out once: the field names
        // its schema instead of opening it again, and examples leave it out.
        $this->assertStringContainsString('<code>parent</code><span class="kx-api-type">Product</span></div></li>', $html);
        $this->assertStringNotContainsString('"parent"', $code);
        // Deprecation, responses and their examples.
        $this->assertStringContainsString('kx-callout-warning', $html);
        $this->assertStringContainsString('<span class="kx-api-status" data-status="2">204</span>', $html);
        $this->assertStringContainsString('&quot;price&quot;: 12.5', $html);
    }

    public function test_an_operation_without_security_sends_no_token(): void
    {
        $html = $this->inertia('/docs/reference/other')->assertOk()->json('props.docs.page.html');

        $this->assertStringNotContainsString('Bearer', $html);
    }

    public function test_a_written_page_wins_over_the_generated_one(): void
    {
        File::ensureDirectoryExists($this->docsPath.'/en/reference');
        File::put($this->docsPath.'/en/reference/products.md', "---\ntitle: Our products\n---\nHand-written.");

        $this->inertia('/docs/reference/products')
            ->assertJsonPath('props.docs.page.title', 'Our products')
            ->assertJsonPath('props.docs.page.editUrl', null);

        $this->assertSame(1, collect(app(DocsManager::class)->section('reference')->pages)->where('slug', 'products')->count());
    }

    public function test_written_pages_come_before_the_generated_ones(): void
    {
        File::ensureDirectoryExists($this->docsPath.'/en/reference');
        File::put($this->docsPath.'/en/reference/zz-authentication.md', "---\ntitle: Authentication\n---\nTokens.");

        $this->assertSame(
            ['', 'zz-authentication', 'products', 'other'],
            array_map(fn ($page) => $page->slug, app(DocsManager::class)->section('reference')->pages),
        );
    }

    public function test_the_reference_is_searchable(): void
    {
        $products = collect($this->getJson('/docs/search.json')->json('data'))->firstWhere('url', '/docs/reference/products');

        $this->assertSame('Products', $products['title']);
        $this->assertContains('Create a product', array_column($products['headings'], 'text'));
    }

    public function test_a_yaml_document_reads_like_json(): void
    {
        if (! class_exists(Yaml::class)) {
            $this->markTestSkipped('symfony/yaml is not installed.');
        }

        $yaml = $this->docsPath.'/openapi.yaml';
        File::put($yaml, Yaml::dump($this->spec(), 10));
        config()->set('kinetix.docs.openapi', ['reference' => $yaml]);

        $this->assertSame('Acme API', app(DocsManager::class)->section('reference')?->title);
    }

    public function test_an_unreadable_document_adds_no_section_and_the_check_says_why(): void
    {
        config()->set('kinetix.docs.openapi', ['reference' => $this->docsPath.'/missing.json']);

        $this->assertNull(app(DocsManager::class)->section('reference'));

        $this->artisan('kinetix:docs-check')
            ->expectsOutputToContain('OpenAPI document not found')
            ->assertFailed();
    }

    public function test_tag_slugs_are_kebab_case(): void
    {
        $document = new OpenApiDocument([
            'openapi' => '3.1.0',
            'paths'   => [
                '/a' => ['get' => ['tags' => ['AuthMethod'], 'responses' => []]],
                '/b' => ['get' => ['tags' => ['Order items'], 'responses' => []]],
            ],
        ], 'inline');

        $this->assertSame(['auth-method', 'order-items'], array_column($document->tags(), 'slug'));
    }

    public function test_labels_follow_the_reader_and_texts_their_translation(): void
    {
        app()->setLocale('es');

        // No Spanish docs: the API's own words, inside a page in Spanish.
        $page = $this->inertia('/docs/reference/products')->assertOk()->json('props.docs.page');
        $this->assertStringContainsString('>Cuerpo de la petición <code>', $page['html']);
        $this->assertStringContainsString('>List products<', $page['html']);

        $this->artisan('kinetix:docs-translate', ['locale' => 'es'])
            ->expectsOutputToContain('to translate in')
            ->assertSuccessful();

        $file  = $this->docsPath.'/es/reference/_openapi.json';
        $lines = json_decode((string) File::get($file), true);
        $this->assertSame('', $lines['List products']);
        $this->assertArrayNotHasKey('Other', $lines);

        File::put($file, (string) json_encode([...$lines, 'List products' => 'Listar productos', 'Products' => 'Productos', 'Per page | max 100' => 'Por página']));
        $this->app->forgetScopedInstances();

        $page = $this->inertia('/docs/reference/products')->assertOk()->json('props.docs.page');
        $this->assertSame('Productos', $page['title']);
        $this->assertFalse($page['fallback']);
        $this->assertStringContainsString('Por página', $page['html']);
        // The same address in every language.
        $this->assertStringContainsString('<h2 id="list-products">Listar productos', $page['html']);

        // Run again: what was translated stays.
        $this->artisan('kinetix:docs-translate', ['locale' => 'es'])->assertSuccessful();
        $this->assertSame('Listar productos', json_decode((string) File::get($file), true)['List products']);

        $this->artisan('kinetix:docs-check', ['--strict' => true])->expectsOutputToContain('not translated yet')->assertFailed();
    }

    public function test_the_texts_to_translate_are_the_ones_a_reader_sees(): void
    {
        $document = new OpenApiDocument(['openapi' => '3.1.0', 'paths' => ['/a' => ['get' => [
            'tags'        => ['Things'],
            'summary'     => 'Read',
            'requestBody' => ['content' => ['application/json' => ['schema' => ['properties' => [
                'example'     => ['type' => 'string', 'description' => 'A field called example'],
                'description' => ['type' => 'string', 'description' => '404', 'example' => 'sample'],
                'meta'        => ['type' => 'object', 'example' => ['description' => 'Sample data']],
            ]]]]],
        ]]]], 'inline');

        $this->assertEqualsCanonicalizing(['Things', 'Read', 'A field called example', '404'], $document->texts());
    }

    public function test_a_response_nobody_described_shows_its_status_and_no_empty_example(): void
    {
        File::put($this->specPath, (string) json_encode(['openapi' => '3.1.0', 'info' => ['title' => 'Acme API'], 'paths' => ['/a' => ['get' => [
            'tags'      => ['Things'],
            'responses' => ['200' => ['description' => '', 'content' => ['application/json' => ['schema' => ['type' => 'object']]]]],
        ]]]]));

        $html = $this->inertia('/docs/reference/things')->assertOk()->json('props.docs.page.html');

        $this->assertStringContainsString('data-status="2">200</span><span>OK', $html);
        $this->assertStringNotContainsString('Example response', $html);
    }

    public function test_a_broken_translation_file_is_not_written_over(): void
    {
        File::ensureDirectoryExists($this->docsPath.'/es/reference');
        File::put($this->docsPath.'/es/reference/_openapi.json', '{"List products": "Listar",}');

        $this->artisan('kinetix:docs-translate', ['locale' => 'es'])->expectsOutputToContain('not valid JSON')->assertFailed();
        $this->assertSame('{"List products": "Listar",}', File::get($this->docsPath.'/es/reference/_openapi.json'));

        $this->artisan('kinetix:docs-translate', ['locale' => '../../es'])->assertFailed();
    }

    public function test_only_the_listed_paths_and_what_they_use_are_published(): void
    {
        config()->set('kinetix.docs.openapi', ['reference' => ['spec' => $this->specPath, 'include' => ['api/v1/*'], 'exclude' => ['products/*']]]);

        $document = app(ApiReferences::class)->document(app(ApiReferences::class)->get('reference'));
        $this->assertSame(['/products', '/ping'], array_keys($document->spec['paths']));

        $ping = $document->only(['ping']);
        $this->assertArrayNotHasKey('schemas', $ping->spec['components']);
        $this->assertStringNotContainsString('dimensions', (string) json_encode($ping->spec));
        $this->assertSame([], $document->only([])->spec['paths']);
    }

    public function test_a_reference_behind_an_ability_is_hidden_from_everyone_else(): void
    {
        config()->set('kinetix.docs.openapi', ['reference' => ['spec' => $this->specPath, 'can' => 'read-api-docs']]);

        $this->inertia('/docs/reference')->assertNotFound();
        $this->inertia('/docs/reference/products')->assertNotFound();
        $guest = $this->inertia('/docs/guide')->assertOk();
        $this->assertSame(['guide'], array_column($guest->json('props.docs.sections'), 'key'));
        $this->assertStringNotContainsString('Create a product', $this->getJson('/docs/search.json')->getContent());

        Gate::define('read-api-docs', static fn (?object $user = null): bool => true);

        $reader = $this->inertia('/docs/reference')->assertOk();
        $this->assertStringContainsString('Create a product', $this->getJson('/docs/search.json')->getContent());
        // The browser keeps the index by its address: not the same one.
        $this->assertNotSame($guest->json('props.docs.searchUrl'), $reader->json('props.docs.searchUrl'));
    }

    public function test_an_ability_that_is_not_a_name_lets_nobody_in(): void
    {
        config()->set('kinetix.docs.openapi', ['reference' => ['spec' => $this->specPath, 'can' => ['a', 'b']]]);

        $this->inertia('/docs/reference')->assertNotFound();
    }

    public function test_the_samples_are_configurable(): void
    {
        config()->set('kinetix.docs.reference.samples', ['python', ShoutSample::class, 'nope']);

        $code = html_entity_decode(strip_tags($this->inertia('/docs/reference/products')->json('props.docs.page.html')), ENT_QUOTES);

        $this->assertStringContainsString('requests.post(', $code);
        $this->assertStringContainsString("os.environ['API_TOKEN']", $code);
        $this->assertStringContainsString('POST HTTPS://ACME.TEST/API/V1/PRODUCTS', $code);
        $this->assertStringNotContainsString('curl', $code);
    }

    public function test_a_form_with_a_file_is_sent_as_a_form(): void
    {
        $spec                      = $this->spec();
        $spec['paths']['/uploads'] = ['post' => [
            'summary'     => 'Upload',
            'requestBody' => ['content' => ['multipart/form-data' => ['schema' => ['type' => 'object', 'properties' => [
                'name'    => ['type' => 'string', 'example' => 'Ada'],
                'file'    => ['type' => 'string', 'format' => 'binary'],
                'contact' => ['type' => 'object', 'properties' => [
                    'email' => ['type' => 'string', 'example' => 'ada@example.com'],
                    'vip'   => ['type' => 'boolean', 'example' => false],
                    'photo' => ['type' => 'string', 'format' => 'binary'],
                ]],
                'pages' => ['type' => 'array', 'items' => ['type' => 'string', 'format' => 'binary']],
            ]]]]],
            'responses' => ['201' => ['description' => 'Done']],
        ]];
        File::put($this->specPath, (string) json_encode($spec));
        config()->set('kinetix.docs.reference.samples', ['curl', 'php', 'javascript', 'python']);

        $code = html_entity_decode(strip_tags($this->inertia('/docs/reference/other')->json('props.docs.page.html')), ENT_QUOTES);

        $this->assertStringContainsString("-F 'name=Ada'", $code);
        $this->assertStringContainsString("-F 'file=@file'", $code);
        // The names a form uses: Laravel validates `contact.email`.
        $this->assertStringContainsString("-F 'contact[email]=ada@example.com'", $code);
        $this->assertStringContainsString("-F 'contact[vip]=0'", $code);
        $this->assertStringContainsString("-F 'contact[photo]=@file'", $code);
        $this->assertStringContainsString("-F 'pages[0]=@file'", $code);
        $this->assertStringNotContainsString("-F 'contact={", $code);
        $this->assertStringContainsString("attach('file'", $code);
        $this->assertStringContainsString("body.append('file', file)", $code);
        $this->assertStringContainsString('files={"file": open("file", "rb"), ', $code);
        $this->assertStringNotContainsString('Content-Type', $code);
    }

    public function test_text_from_the_document_cannot_break_out_of_the_page(): void
    {
        $spec                                         = $this->spec();
        $spec['paths']['/ping']['get']['summary']     = '<img src=x onerror=alert(1)>';
        $spec['paths']['/ping']['get']['description'] = "<script>alert(1)</script>\n\n[x](javascript:alert(1))";
        $spec['paths']['/ping']['get']['responses']   = ['200" onclick="x' => ['description' => '<b onclick=x>Pong</b>', 'content' => ['application/json' => ['example' => ['a' => "```\n<script>alert(2)</script>"]]]]];
        File::put($this->specPath, (string) json_encode($spec));

        $html = $this->inertia('/docs/reference/other')->json('props.docs.page.html');

        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertDoesNotMatchRegularExpression('/<[^>]*\sonclick=/', $html);
    }
}
