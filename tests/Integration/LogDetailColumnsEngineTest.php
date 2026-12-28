<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Integration;

use Happones\Kinetix\Api\ApiLog;
use Happones\Kinetix\Support\OptionalColumns;
use Happones\Kinetix\Tests\TestCase;
use Happones\Kinetix\Webhooks\WebhookLog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * The columns the logs gained later, and the feed grouped by delivery, on a
 * real engine. Skipped unless KINETIX_DB_INTEGRATION is set: see
 * {@see QueryBudgetEngineTest}. It drops and creates the two log tables.
 */
class LogDetailColumnsEngineTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $engine = (string) getenv('KINETIX_DB_INTEGRATION');

        if (! in_array($engine, ['mysql', 'mariadb', 'pgsql'], true)) {
            $this->markTestSkipped('Set KINETIX_DB_INTEGRATION=mysql|mariadb|pgsql to run the engine tests.');
        }

        config(['database.default' => 'engine', 'database.connections.engine' => [
            'driver'   => $engine,
            'host'     => (string) getenv('DB_HOST'),
            'port'     => (string) (getenv('DB_PORT') ?: ($engine === 'pgsql' ? '5432' : '3306')),
            'database' => (string) getenv('DB_DATABASE'),
            'username' => (string) getenv('DB_USERNAME'),
            'password' => (string) getenv('DB_PASSWORD'),
            'charset'  => $engine === 'pgsql' ? 'utf8' : 'utf8mb4',
        ]]);

        Schema::dropIfExists('kinetix_webhook_logs');
        Schema::dropIfExists('kinetix_api_logs');
        OptionalColumns::flush();
    }

    private function migration(string $name): Migration
    {
        return require __DIR__.'/../../database/migrations/'.$name.'.php';
    }

    public function test_deliveries_are_grouped_and_the_migration_runs_both_ways(): void
    {
        $this->migration('2026_01_01_000005_create_kinetix_webhook_logs_table')->up();
        $migration = $this->migration('2026_01_01_000058_add_delivery_to_kinetix_webhook_logs_table');

        $migration->up();
        $migration->up();

        foreach ([[1, null], [1, null], [1, 'a'], [1, 'a'], [1, 'b'], [2, 'a']] as [$endpoint, $delivery]) {
            WebhookLog::create(['webhook_endpoint_id' => $endpoint, 'event' => 'order.created', 'delivery_id' => $delivery]);
        }

        // Rows from before the ids stand alone; an id never joins two endpoints.
        $this->assertSame([1, 2, 4, 5, 6], WebhookLog::query()->latestAttempts()->orderBy('id')->pluck('id')->all());

        $migration->down();
        $migration->down();
        OptionalColumns::flush();

        $this->assertFalse(Schema::hasColumn('kinetix_webhook_logs', 'duration_ms'));
        $this->assertSame(6, WebhookLog::query()->latestAttempts()->count());
    }

    public function test_request_details_are_kept_and_the_migration_runs_both_ways(): void
    {
        $this->migration('2026_01_01_000018_create_kinetix_api_logs_table')->up();
        $migration = $this->migration('2026_01_01_000059_add_request_details_to_kinetix_api_logs_table');

        $migration->up();
        $migration->up();

        ApiLog::create([
            'method'          => 'GET',
            'path'            => '/api/v1/orders',
            'status'          => 200,
            'request_id'      => str_repeat('a', 64),
            'query_params'    => ['q' => 'café', 'n' => ['x' => '1']],
            'request_headers' => null,
            'created_at'      => now(),
        ]);

        $log = ApiLog::query()->where('request_id', 'like', '%aaa%')->firstOrFail();
        $this->assertEquals(['q' => 'café', 'n' => ['x' => '1']], $log->query_params);
        $this->assertNull($log->request_headers);

        $migration->down();
        $this->assertFalse(Schema::hasColumn('kinetix_api_logs', 'request_id'));
    }
}
