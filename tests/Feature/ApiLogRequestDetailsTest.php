<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Api\ApiLog;
use Happones\Kinetix\Tests\TestCase;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Application;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * The id, the query string and the headers of a logged API request.
 */
class ApiLogRequestDetailsTest extends TestCase
{
    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('kinetix.api_logs.enabled', true);
    }

    /**
     * @param Router $router
     */
    protected function defineRoutes($router): void
    {
        $router->any('/api/v1/orders', fn () => response()->json(['ok' => true]))->middleware('kinetix.api-log');
        $router->get('/api/v1/own', fn () => response()->json([])->header('X-Request-Id', 'from-the-app'))
            ->middleware('kinetix.api-log');
        $router->get('/api/v1/broken', fn () => abort(500))->middleware('kinetix.api-log');
    }

    protected function setUp(): void
    {
        parent::setUp();

        ApiLog::flush();
        $this->migration('2026_01_01_000018_create_kinetix_api_logs_table')->up();
        $this->details()->up();
    }

    protected function tearDown(): void
    {
        ApiLog::flush();
        Model::preventAccessingMissingAttributes(false);

        parent::tearDown();
    }

    private function migration(string $name): Migration
    {
        return require __DIR__.'/../../database/migrations/'.$name.'.php';
    }

    private function details(): Migration
    {
        return $this->migration('2026_01_01_000059_add_request_details_to_kinetix_api_logs_table');
    }

    private function log(): ApiLog
    {
        return ApiLog::query()->latest('id')->firstOrFail();
    }

    public function test_the_response_carries_the_id_that_was_logged(): void
    {
        Gate::define('viewKinetixApiLogs', static fn ($user = null): bool => true);

        $id = $this->getJson('/api/v1/orders')->assertOk()->headers->get('X-Request-Id');

        $this->assertTrue(Str::isUuid($id));
        $this->assertSame($id, $this->log()->request_id);

        $this->getJson('/api/v1/orders');
        $this->getJson("/_kinetix/api-logs?search={$id}")->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.requestId', $id);
    }

    public function test_an_error_answer_carries_its_id_too(): void
    {
        $id = $this->getJson('/api/v1/broken')->assertStatus(500)->headers->get('X-Request-Id');

        $this->assertNotNull($id);
        $this->assertSame($id, $this->log()->request_id);
    }

    public function test_an_id_already_set_is_kept_and_a_malformed_one_is_not(): void
    {
        $this->getJson('/api/v1/own')->assertHeader('X-Request-Id', 'from-the-app');
        $this->assertSame('from-the-app', $this->log()->request_id);

        $this->getJson('/api/v1/orders', ['X-Request-Id' => 'proxy-1.a'])->assertHeader('X-Request-Id', 'proxy-1.a');

        foreach (['<script>', str_repeat('a', 65), "a\nb"] as $bad) {
            $id = $this->getJson('/api/v1/orders', ['X-Request-Id' => $bad])->headers->get('X-Request-Id');
            $this->assertTrue(Str::isUuid($id));
        }
    }

    public function test_the_header_can_be_renamed_or_turned_off(): void
    {
        config(['kinetix.api_logs.request_id_header' => 'Request-Id']);
        $this->getJson('/api/v1/orders')->assertHeader('Request-Id')->assertHeaderMissing('X-Request-Id');

        config(['kinetix.api_logs.request_id_header' => null]);
        $this->getJson('/api/v1/orders')->assertOk()->assertHeaderMissing('X-Request-Id');
        $this->assertNull($this->log()->request_id);

        config(['kinetix.api_logs.request_id_header' => 'X-Request-Id', 'kinetix.api_logs.enabled' => false]);
        $this->getJson('/api/v1/orders')->assertHeaderMissing('X-Request-Id');
    }

    public function test_the_query_is_kept_only_when_asked_and_without_its_secrets(): void
    {
        $this->getJson('/api/v1/orders?email=a@b.test');
        $this->assertNull($this->log()->query_params);

        config(['kinetix.api_logs.log_query' => true]);
        $this->getJson('/api/v1/orders?status=paid&api_key=abc&filter[token]=t');

        $this->assertSame(
            ['status' => 'paid', 'api_key' => '[redacted]', 'filter' => ['token' => '[redacted]']],
            $this->log()->query_params,
        );
    }

    public function test_only_listed_headers_are_kept_and_a_secret_one_never_is(): void
    {
        config(['kinetix.api_logs.log_headers' => ['Accept', 'X-Tenant', 'Authorization', 'Cookie', 'X-Missing']]);

        $this->getJson('/api/v1/orders', ['X-Tenant' => 'acme', 'Authorization' => 'Bearer s3cret', 'X-Other' => 'no']);

        $headers = $this->log()->request_headers;

        $this->assertSame('application/json', $headers['accept']);
        $this->assertSame('acme', $headers['x-tenant']);
        $this->assertSame('[redacted]', $headers['authorization']);
        $this->assertArrayNotHasKey('x-missing', $headers);
        $this->assertArrayNotHasKey('x-other', $headers);
        $this->assertStringNotContainsString('s3cret', (string) json_encode($this->log()->getAttributes()));
    }

    public function test_bytes_that_are_not_text_do_not_keep_a_request_out_of_the_log(): void
    {
        config(['kinetix.api_logs.log_query' => true, 'kinetix.api_logs.log_request_body' => true]);

        $this->get('/api/v1/orders?q=%FF&a%FE=1')->assertOk();
        $this->assertSame(1, ApiLog::query()->count());
        $this->assertSame('?', $this->log()->query_params['q']);

        $this->post('/api/v1/orders', ['name' => "caf\xE9", 'deep' => ['x' => "\xFF"]])->assertOk();
        $this->assertSame(2, ApiLog::query()->count());
        $this->assertSame('caf?', $this->log()->request_body['name']);
    }

    public function test_doctor_warns_until_the_columns_are_there(): void
    {
        $this->artisan('kinetix:doctor', ['--json' => true])->doesntExpectOutputToContain('has no `request_id` column');

        $this->details()->down();
        $this->artisan('kinetix:doctor', ['--json' => true])->expectsOutputToContain('has no `request_id` column');
    }

    public function test_an_app_that_has_not_migrated_keeps_logging(): void
    {
        Gate::define('viewKinetixApiLogs', static fn ($user = null): bool => true);

        $this->details()->down();
        ApiLog::flush();
        $this->assertFalse(Schema::hasColumn('kinetix_api_logs', 'request_id'));
        Model::preventAccessingMissingAttributes();

        $this->getJson('/api/v1/orders')->assertOk();
        $this->assertSame(1, ApiLog::query()->count());
        $this->getJson('/_kinetix/api-logs?search=orders')->assertOk()->assertJsonPath('data.0.requestId', null);

        // No restart needed once the migration runs.
        $this->details()->up();
        $this->getJson('/api/v1/orders')->assertOk();
        $this->assertNotNull($this->log()->request_id);
    }
}
