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

class ApiLogUserAgentTest extends TestCase
{
    private const COLUMN_MIGRATION = '2026_01_01_000057_add_user_agent_to_kinetix_api_logs_table';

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
        $router->get('/api/v1/orders', fn () => response()->json(['ok' => true]))->middleware(['kinetix.api-log']);
    }

    protected function setUp(): void
    {
        parent::setUp();

        ApiLog::flush();
        $this->migration('2026_01_01_000018_create_kinetix_api_logs_table')->up();
        $this->migration(self::COLUMN_MIGRATION)->up();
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

    private function callAs(string $agent): ApiLog
    {
        $this->getJson('/api/v1/orders', ['User-Agent' => $agent])->assertOk();

        return ApiLog::query()->latest('id')->firstOrFail();
    }

    public function test_the_client_is_stored_and_reaches_the_viewer(): void
    {
        Gate::define('viewKinetixApiLogs', static fn ($user = null): bool => true);

        $this->assertSame('Acme-CLI/2.1.0', $this->callAs('Acme-CLI/2.1.0')->user_agent);
        $this->callAs('n8n');

        $this->getJson('/_kinetix/api-logs')->assertOk()
            ->assertJsonPath('data.0.userAgent', 'n8n')
            ->assertJsonPath('data.1.userAgent', 'Acme-CLI/2.1.0');

        $this->getJson('/_kinetix/api-logs?search=acme-cli')->assertOk()
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('data.0.userAgent', 'Acme-CLI/2.1.0');
    }

    public function test_a_long_client_is_cut_by_characters_and_an_empty_one_is_null(): void
    {
        $stored = (string) $this->callAs(str_repeat('é', 600))->user_agent;

        $this->assertSame(512, mb_strlen($stored));
        $this->assertNull($this->callAs('  ')->user_agent);
    }

    /** A strict database refuses such bytes: the caller would go unlogged. */
    public function test_bytes_that_are_not_utf8_are_replaced(): void
    {
        $stored = (string) $this->callAs("bad\xC3\x28-agent")->user_agent;

        $this->assertTrue(mb_check_encoding($stored, 'UTF-8'));
        $this->assertStringContainsString('-agent', $stored);
    }

    public function test_it_is_not_stored_when_turned_off(): void
    {
        config()->set('kinetix.api_logs.log_user_agent', false);

        $this->assertNull($this->callAs('Acme-CLI/2.1.0')->user_agent);
    }

    public function test_an_app_that_has_not_migrated_keeps_logging_and_searching(): void
    {
        Gate::define('viewKinetixApiLogs', static fn ($user = null): bool => true);
        $this->migration(self::COLUMN_MIGRATION)->down();
        $this->assertFalse(Schema::hasColumn('kinetix_api_logs', 'user_agent'));

        $this->assertSame('/api/v1/orders', $this->callAs('Acme-CLI/2.1.0')->path);
        Model::preventAccessingMissingAttributes();
        $this->getJson('/_kinetix/api-logs?search=orders')->assertOk()
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('data.0.userAgent', null);
        $this->artisan('kinetix:doctor')->expectsOutputToContain('has no `user_agent` column');

        // The same process sees the column once the migration has run, and
        // running it again changes nothing.
        $this->migration(self::COLUMN_MIGRATION)->up();
        $this->migration(self::COLUMN_MIGRATION)->up();

        $this->assertSame('Acme-CLI/2.1.0', $this->callAs('Acme-CLI/2.1.0')->user_agent);
    }
}
