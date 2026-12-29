<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Support\KinetixTeams;
use Happones\Kinetix\Tests\TestCase;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Auth\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

class DocsConsoleTest extends TestCase
{
    private string $docsPath;

    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $this->docsPath = sys_get_temp_dir().'/kinetix-docs-console-'.uniqid();

        $app['config']->set('kinetix.docs.enabled', true);
        $app['config']->set('kinetix.docs.path', $this->docsPath);
        $app['config']->set('kinetix.docs.openapi', ['api' => ['spec' => $this->docsPath.'/openapi.json', 'console' => true]]);
        $app['config']->set('kinetix.docs.cache.enabled', false);
        $app['config']->set('app.url', 'https://acme.test');

        File::ensureDirectoryExists($this->docsPath.'/en');
        File::put($this->docsPath.'/openapi.json', (string) json_encode([
            'openapi'  => '3.1.0',
            'info'     => ['title' => 'Acme API', 'version' => '1'],
            'servers'  => [['url' => '/api']],
            'security' => [['bearer' => []]],
            'paths'    => [
                '/products/{product}' => ['put' => [
                    'tags'       => ['Products'],
                    'summary'    => 'Update a product',
                    'parameters' => [
                        ['name' => 'product', 'in' => 'path', 'schema' => ['type' => 'integer']],
                        ['name' => 'status', 'in' => 'query', 'description' => 'For {{ team }}.', 'schema' => ['type' => 'string', 'enum' => ['draft', 'live'], 'example' => 'live']],
                        ['name' => 'session', 'in' => 'cookie', 'schema' => ['type' => 'string']],
                    ],
                    'requestBody' => ['content' => ['application/json' => ['schema' => ['type' => 'object', 'properties' => ['name' => ['type' => 'string', 'example' => 'Mug']]]]]],
                    'responses'   => ['200' => ['description' => 'OK']],
                ]],
                '/files' => ['post' => [
                    'tags'        => ['Products'],
                    'summary'     => 'Upload',
                    'security'    => [['key' => []]],
                    'requestBody' => ['content' => ['multipart/form-data' => ['schema' => ['type' => 'object', 'properties' => ['title' => ['type' => 'string', 'example' => 'Front'], 'file' => ['type' => 'string', 'format' => 'binary']]]]]],
                    'responses'   => ['201' => ['description' => 'OK']],
                ]],
            ],
            'components' => ['securitySchemes' => ['bearer' => ['type' => 'http', 'scheme' => 'bearer'], 'key' => ['type' => 'apiKey', 'in' => 'header', 'name' => 'X-Key']]],
        ]));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->docsPath);

        parent::tearDown();
    }

    /**
     * @return array<string, mixed>
     */
    private function page(string $uri = '/docs/api/products'): array
    {
        $this->app->forgetScopedInstances();

        return $this->withHeader('X-Inertia', 'true')->withHeader('X-Inertia-Version', '1')->get($uri)->assertOk()->json('props.docs.page');
    }

    public function test_it_is_off_until_the_app_asks_for_it(): void
    {
        $this->assertFalse(config('kinetix.docs.reference.console'));
        config()->set('kinetix.docs.openapi.api.console', null);

        $page = $this->page();

        $this->assertNull($page['console']);
        $this->assertStringNotContainsString('data-kx-try', $page['html']);
        $this->get('/docs/api/products/requests.json')->assertNotFound();
    }

    public function test_each_endpoint_has_a_button_and_a_form(): void
    {
        $page  = $this->page();
        $forms = $this->get($page['console']['url'])->assertOk()->json();

        preg_match_all('/data-kx-try="([^"]+)"/', $page['html'], $buttons);
        $this->assertSame(array_keys($forms), $buttons[1]);
        $this->assertSame(['update-a-product', 'upload'], $buttons[1]);

        $update = $forms['update-a-product'];
        $this->assertSame(['PUT', 'https://acme.test/api', '/products/{product}'], [$update['method'], $update['baseUrl'], $update['path']]);
        $this->assertSame(['type' => 'bearer', 'in' => 'header', 'name' => 'Authorization'], $update['auth']);
        $this->assertSame('Mug', json_decode($update['body']['json'], true)['name']);

        // No made-up id, the optional one not sent, and no cookies.
        $this->assertSame([['product', true, '', ''], ['status', false, '', 'live']], array_map(
            static fn (array $each): array => [$each['name'], $each['required'], $each['value'], $each['hint']],
            $update['parameters'],
        ));
        $this->assertSame(['draft', 'live'], $update['parameters'][1]['options']);

        $this->assertSame('key', $forms['upload']['auth']['type']);
        $this->assertSame(['type' => 'multipart', 'json' => null, 'fields' => [['name' => 'title', 'value' => 'Front']], 'files' => ['file']], $forms['upload']['body']);
    }

    public function test_the_forms_carry_the_readers_own_values(): void
    {
        config()->set('kinetix.docs.placeholders', [self::class, 'placeholders']);

        $this->get('/docs/api/products/requests.json?team=A+%22B%22')->assertJsonPath('update-a-product.parameters.1.description', 'For A "B".');
    }

    /**
     * @return array<string, string>
     */
    public static function placeholders(?Request $request): array
    {
        return ['team' => (string) $request?->query('team')];
    }

    public function test_the_forms_open_for_whoever_can_open_the_page(): void
    {
        config()->set('kinetix.docs.openapi.api.can', 'read-api');

        $this->get('/docs/api/products/requests.json')->assertNotFound();
    }

    public function test_the_apps_own_api_takes_a_console_request_for_any_clients(): void
    {
        config()->set('sanctum.stateful', ['acme.test']);
        Route::middleware('api')->post('api/whoami', static fn (Request $request): array => [EnsureFrontendRequestsAreStateful::fromFrontend($request)]);

        $this->post('/api/whoami', headers: ['Origin' => 'https://acme.test'])->assertExactJson([true]);
        $this->post('/api/whoami', headers: ['Origin' => 'https://acme.test', 'X-Kinetix-Console' => '1'])->assertExactJson([false]);
    }

    public function test_the_landing_page_has_nothing_to_try(): void
    {
        $this->assertNull($this->page('/docs/api')['console']);
        $this->get('/docs/api/nope/requests.json')->assertNotFound();
    }

    public function test_a_token_is_offered_to_a_signed_in_user_and_names_the_team_it_acts_on(): void
    {
        config()->set('kinetix.tokens.enabled', true);
        $this->assertFalse($this->page()['console']['tokens']);

        $user = new DocsConsoleUser;
        $user->forceFill(['id' => 1]);
        $user->setRelation('currentTeam', (new User)->forceFill(['id' => 7, 'name' => 'Acme']));
        $this->actingAs($user);

        $console = $this->page()['console'];
        $this->assertTrue($console['tokens']);
        $this->assertNull($console['team'], 'With teams off there is none.');

        config()->set('kinetix.teams', true);
        $this->assertNull($this->page()['console']['team'], 'Tokens not tied to a team.');

        config()->set('kinetix.tokens.team_ability', 'team:');
        $acme = $this->page()['console'];
        $this->assertSame('Acme', $acme['team']);

        // The browser forgets the token of the team before.
        $user->setRelation('currentTeam', (new User)->forceFill(['id' => 8, 'name' => 'Other']));
        KinetixTeams::forgetCurrentTeam();
        $other = $this->page()['console'];
        $this->assertSame('Other', $other['team']);
        $this->assertNotSame($acme['reader'], $other['reader']);
    }

    public function test_the_link_to_developers_is_built_for_the_reader(): void
    {
        Route::get('settings/developers', static fn (): string => '')->name('developers');
        Route::get('{current_team}/developers', static fn (): string => '')->name('team.developers');
        Route::get('{account}/developers', static fn (): string => '')->name('account.developers');
        Route::getRoutes()->refreshNameLookups();
        config()->set('kinetix.docs.reference.developers', 'developers');

        $this->assertNull($this->page()['console']['developersUrl'], 'Nobody is signed in.');

        $user = new DocsConsoleUser;
        $user->forceFill(['id' => 1]);
        $user->setRelation('currentTeam', (new User)->forceFill(['id' => 7, 'name' => 'Acme']));
        $this->actingAs($user);
        config()->set('kinetix.teams', true);

        $links = [];

        foreach (['developers', 'team.developers', 'account.developers', 'nope', [self::class, 'link'], [self::class, 'script']] as $setting) {
            config()->set('kinetix.docs.reference.developers', $setting);
            $links[] = $this->page()['console']['developersUrl'];
        }

        $this->assertSame([url('settings/developers'), url('7/developers'), null, null, 'https://dev.acme.test', null], $links);
    }

    public static function link(): string
    {
        return 'https://dev.acme.test';
    }

    public static function script(): string
    {
        return 'javascript:alert(1)';
    }
}

class DocsConsoleUser extends User
{
    public function createToken(): void {}
}
