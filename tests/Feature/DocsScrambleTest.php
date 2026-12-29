<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\ScrambleServiceProvider;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Happones\Kinetix\Docs\DocsManager;
use Happones\Kinetix\Tests\TestCase;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

class DocsScrambleTest extends TestCase
{
    private string $watched;

    private int $generated = 0;

    /**
     * @param Application $app
     */
    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), ScrambleServiceProvider::class];
    }

    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $this->watched = 'storage/kinetix-watched-'.uniqid().'.php';
        File::put($app->basePath($this->watched), '1');

        $app['config']->set('app.url', 'https://acme.test');
        $app['config']->set('app.debug', false);
        $app['config']->set('cache.default', 'array');
        $app['config']->set('kinetix.docs.enabled', true);
        $app['config']->set('kinetix.docs.path', sys_get_temp_dir().'/kinetix-no-docs');
        $app['config']->set('kinetix.docs.openapi', ['reference' => ['scramble' => 'default', 'include' => ['v1/*']]]);
        $app['config']->set('kinetix.docs.reference.watch', [$this->watched]);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Route::post('api/v1/gadgets', [GadgetController::class, 'store']);
        Route::get('api/internal/secrets', [GadgetController::class, 'secrets']);

        Scramble::configure()->withDocumentTransformers(function (): void {
            $this->generated++;
        });
    }

    protected function tearDown(): void
    {
        File::delete(base_path($this->watched));

        parent::tearDown();
    }

    private function page(string $host = 'acme.test'): string
    {
        $this->app->forgetScopedInstances();

        return (string) $this->withHeader('X-Inertia', 'true')->withHeader('X-Inertia-Version', '1')
            ->get("http://{$host}/docs/reference/gadget")->assertOk()->json('props.docs.page.html');
    }

    public function test_the_reference_is_written_from_the_routes_with_nothing_to_export(): void
    {
        $html = $this->page();

        $this->assertStringContainsString('Create a gadget', $html);
        $this->assertStringContainsString('<code>title</code><span class="kx-api-type">string</span><span class="kx-api-required">', $html);
        $this->assertStringContainsString('Maximum length: <code>80</code>', $html);
    }

    public function test_a_route_not_listed_is_nowhere_in_the_docs(): void
    {
        $pages = app(DocsManager::class)->searchIndex();

        $this->assertCount(2, $pages);
        $this->assertStringNotContainsStringIgnoringCase('secret', (string) json_encode($pages));
    }

    public function test_without_an_include_list_nothing_is_published(): void
    {
        config()->set('kinetix.docs.openapi', ['reference' => ['scramble' => 'default']]);

        $this->assertSame([], app(DocsManager::class)->sections());
        $this->assertSame(0, $this->generated);
        $this->artisan('kinetix:docs-check')->expectsOutputToContain('include')->assertFailed();
    }

    public function test_the_document_is_generated_once_until_a_watched_file_changes(): void
    {
        $this->page();
        $this->page();
        $this->assertSame(1, $this->generated);

        File::put(base_path($this->watched), 'edited');
        clearstatcache();

        $this->page();
        $this->assertSame(2, $this->generated);
    }

    public function test_a_document_written_right_after_an_edit_is_written_again(): void
    {
        // Edited a moment ago: this process may still run the code from before.
        $before = $this->page();
        $this->assertStringNotContainsString('Added later', $before);

        Scramble::configure()->withDocumentTransformers(function (OpenApi $document): void {
            $document->paths[0]->operations['post']->summary('Added later');
        });
        $this->page();
        $this->assertSame(1, $this->generated);

        // The same files a minute later: written again, rendered again, kept.
        $this->travel(61)->seconds();
        $this->assertStringContainsString('Added later', $this->page());
        $this->travel(1)->days();
        $this->page();
        $this->assertSame(2, $this->generated);
    }

    public function test_a_process_on_other_routes_writes_its_own_document(): void
    {
        touch(base_path($this->watched), time() - 3600);
        clearstatcache();
        $this->page();

        Route::get('api/v1/gadgets', [GadgetController::class, 'secrets']);
        $this->page();
        $this->assertSame(2, $this->generated);
    }

    public function test_a_forged_host_never_reaches_the_document_everybody_reads(): void
    {
        $this->assertStringNotContainsString('evil.test', $this->page('evil.test'));
        $this->assertStringContainsString('https://acme.test/api/v1/gadgets', $this->page());
        $this->assertSame(1, $this->generated);
    }

    public function test_a_failure_is_reported_and_not_repeated_on_every_visit(): void
    {
        Exceptions::fake();
        config()->set('kinetix.docs.openapi', ['reference' => ['scramble' => 'nope', 'include' => ['*']]]);

        for ($visit = 0; $visit < 2; $visit++) {
            $this->app->forgetScopedInstances();
            $this->get('/docs/reference')->assertNotFound();
        }

        Exceptions::assertReportedCount(1);
        $this->artisan('kinetix:docs-check')->expectsOutputToContain('nope')->assertFailed();
    }
}

class GadgetController extends Controller
{
    /**
     * Create a gadget.
     *
     * @return array{id: int}
     */
    public function store(Request $request): array
    {
        $request->validate(['title' => ['required', 'string', 'max:80']]);

        return ['id' => 1];
    }

    /**
     * Read the secrets.
     *
     * @return array{secret: string}
     */
    public function secrets(): array
    {
        return ['secret' => 'x'];
    }
}
