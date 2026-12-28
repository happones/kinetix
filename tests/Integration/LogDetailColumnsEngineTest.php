<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Integration;

use Happones\Kinetix\Api\ApiLog;
use Happones\Kinetix\Channels\Channel;
use Happones\Kinetix\Channels\ChannelWebhookLog;
use Happones\Kinetix\Support\LogMetrics;
use Happones\Kinetix\Support\OptionalColumns;
use Happones\Kinetix\Tests\TestCase;
use Happones\Kinetix\Webhooks\WebhookLog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * The columns the logs gained later, and the feed grouped by delivery, on a
 * real engine. Skipped unless KINETIX_DB_INTEGRATION is set: see
 * {@see QueryBudgetEngineTest}. It drops and creates the log tables and the lines'.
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
        Schema::dropIfExists('kinetix_channel_webhook_logs');
        Schema::dropIfExists('kinetix_channels');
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

    public function test_the_numbers_of_a_period_read_the_same_on_every_engine(): void
    {
        $this->migration('2026_01_01_000005_create_kinetix_webhook_logs_table')->up();
        $this->migration('2026_01_01_000058_add_delivery_to_kinetix_webhook_logs_table')->up();

        Carbon::setTestNow(Carbon::now()->startOfSecond());

        foreach (range(1, 100) as $ms) {
            WebhookLog::create(['webhook_endpoint_id' => 1, 'event' => 'e', 'success' => $ms > 10, 'duration_ms' => $ms, 'created_at' => now()->subMinutes($ms)]);
        }

        $metrics = LogMetrics::read(Request::create('/', 'GET', ['range' => 'day']), WebhookLog::query()->latestAttempts(), 'NOT success', 'duration_ms');

        $this->assertSame([100, 10, 50, 95], [$metrics->total, $metrics->failed, $metrics->medianMs, $metrics->p95Ms]);
        // A call exactly an hour old opens the last bar.
        $this->assertSame([40, 60], [$metrics->points[22]->total, $metrics->points[23]->total]);
    }

    public function test_the_metrics_index_takes_the_place_of_the_listing_one_and_gives_it_back(): void
    {
        foreach (['000018_create_kinetix_api_logs_table', '000026_add_team_id_to_kinetix_api_logs_table', '000046_add_team_created_index_to_kinetix_api_logs_table'] as $name) {
            $this->migration('2026_01_01_'.$name)->up();
        }

        $names     = static fn (): array => array_column(Schema::getIndexes('kinetix_api_logs'), 'name');
        $migration = $this->migration('2026_01_01_000060_cover_metrics_in_kinetix_api_logs_index');

        $migration->up();
        $migration->up();
        $this->assertContains('kinetix_api_logs_metrics_index', $names());
        $this->assertNotContains('kinetix_api_logs_team_created_index', $names());

        $migration->down();
        $migration->down();
        $this->assertNotContains('kinetix_api_logs_metrics_index', $names());
        $this->assertContains('kinetix_api_logs_team_created_index', $names());
    }

    public function test_a_providers_call_is_kept_searched_and_counted(): void
    {
        config(['kinetix.channels.enabled' => true, 'kinetix.channels.webhook_log' => ['enabled' => true, 'log_payload' => true, 'body_limit' => 1024]]);
        $this->migration('2026_01_01_000041_create_kinetix_channels_table')->up();
        $migration = $this->migration('2026_01_01_000061_create_kinetix_channel_webhook_logs_table');
        $migration->up();
        $migration->up();

        $line = Channel::create(['provider' => 'whatsapp', 'name' => 'Ventas', 'external_id' => 'x']);

        // Bytes that are no text, and an event longer than its column.
        ChannelWebhookLog::record($line, Request::create('/', 'POST', ['text' => "caf\xE9", 'token' => 't']), ChannelWebhookLog::PROCESSED, microtime(true), str_repeat('é', 150));
        ChannelWebhookLog::record($line, Request::create('/', 'POST'), ChannelWebhookLog::REJECTED, microtime(true));

        $log = ChannelWebhookLog::query()->orderBy('id')->firstOrFail();
        $this->assertSame('[redacted]', $log->payload['token']);
        $this->assertSame(100, mb_strlen((string) $log->event));

        $lines = Channel::query()->whereNull('team_id')->select('id');
        $read  = LogMetrics::read(Request::create('/'), ChannelWebhookLog::query()->whereIn('channel_id', $lines), 'status_code >= 400', 'duration_ms');
        $this->assertSame([2, 1], [$read->total, $read->failed]);

        $this->assertTrue(ChannelWebhookLog::migrated());

        $migration->down();
        OptionalColumns::flush();
        $this->assertFalse(ChannelWebhookLog::migrated());
    }
}
