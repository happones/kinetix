<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Api\ApiLog;
use Happones\Kinetix\Support\OptionalColumns;
use Happones\Kinetix\Tests\TestCase;
use Happones\Kinetix\Webhooks\WebhookEndpoint;
use Happones\Kinetix\Webhooks\WebhookLog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Application;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

/**
 * The numbers above the log feeds.
 */
class LogMetricsTest extends TestCase
{
    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('kinetix.api_logs.enabled', true);
        $app['config']->set('kinetix.webhooks.enabled', true);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-28 12:30:00');
        OptionalColumns::flush();

        foreach ([
            '2026_01_01_000004_create_kinetix_webhook_endpoints_table',
            '2026_01_01_000005_create_kinetix_webhook_logs_table',
            '2026_01_01_000018_create_kinetix_api_logs_table',
        ] as $name) {
            $this->migration($name)->up();
        }

        Gate::define('viewKinetixApiLogs', static fn ($user = null): bool => true);
        Gate::define('webhooks.manage', static fn ($user = null): bool => true);
    }

    private function migration(string $name): Migration
    {
        return require __DIR__.'/../../database/migrations/'.$name.'.php';
    }

    private function request(string $at, int $status = 200, ?int $ms = 100): void
    {
        ApiLog::create(['method' => 'GET', 'path' => '/x', 'status' => $status, 'duration_ms' => $ms, 'created_at' => $at]);
    }

    public function test_calls_are_counted_in_the_bar_they_fall_in(): void
    {
        $this->request('2026-12-27 12:29:59'); // before the period
        $this->request('2026-12-27 12:30:00'); // the first instant of the first bar
        $this->request('2026-12-28 11:29:59', 500); // the last of the one before the last
        $this->request('2026-12-28 11:30:00', 404);
        $this->request('2026-12-28 12:30:00');
        $this->request('2026-12-28 12:30:01'); // later than now

        $response = $this->getJson('/_kinetix/api-logs/metrics')->assertOk()
            ->assertJsonPath('range', 'day')
            ->assertJsonPath('total', 4)
            ->assertJsonPath('failed', 2)
            ->assertJsonCount(24, 'points');

        $points = $response->json('points');
        $this->assertSame([1, 0], [$points[0]['total'], $points[0]['failed']]);
        $this->assertSame([0, 0], [$points[1]['total'], $points[1]['failed']]);
        $this->assertSame([1, 1], [$points[22]['total'], $points[22]['failed']]);
        $this->assertSame([2, 1], [$points[23]['total'], $points[23]['failed']]);
        $this->assertTrue(Carbon::parse($points[0]['at'])->equalTo('2026-12-27 12:30:00'));
    }

    public function test_every_range_covers_its_period_and_an_unknown_one_is_refused(): void
    {
        foreach (['hour' => ['11:30', 12], 'day' => ['-1 day', 24], 'week' => ['-7 days', 28], 'month' => ['-30 days', 30]] as $range => [$from, $bars]) {
            $response = $this->getJson("/_kinetix/api-logs/metrics?range={$range}")->assertOk()->assertJsonCount($bars, 'points');

            $this->assertTrue(Carbon::parse($response->json('from'))->equalTo(Carbon::now()->modify($from)));
        }

        $this->getJson('/_kinetix/api-logs/metrics?range=year')->assertUnprocessable();
        $this->getJson('/_kinetix/api-logs/metrics?range[]=day')->assertUnprocessable();
    }

    public function test_the_percentiles_are_nearest_rank_and_skip_calls_without_a_duration(): void
    {
        $this->getJson('/_kinetix/api-logs/metrics')->assertOk()
            ->assertJsonPath('medianMs', null)
            ->assertJsonPath('p95Ms', null);

        $this->request('2026-12-28 12:00:00', 200, null);
        $this->request('2026-12-28 12:00:00', 200, 70);
        $this->getJson('/_kinetix/api-logs/metrics')->assertJsonPath('medianMs', 70)->assertJsonPath('p95Ms', 70);

        ApiLog::query()->delete();

        foreach (range(1, 100) as $ms) {
            $this->request('2026-12-28 12:00:00', 200, $ms);
        }

        $this->getJson('/_kinetix/api-logs/metrics')->assertJsonPath('medianMs', 50)->assertJsonPath('p95Ms', 95);
    }

    public function test_times_stored_in_the_apps_zone_are_compared_there(): void
    {
        config(['app.timezone' => 'America/Mexico_City']);
        $this->request('2026-12-28 06:29:00'); // 12:29 UTC

        $points = $this->getJson('/_kinetix/api-logs/metrics?range=hour')->assertOk()->json('points');
        $this->assertSame(1, $points[11]['total']);
    }

    public function test_deliveries_are_measured_by_how_they_ended(): void
    {
        $endpoint = WebhookEndpoint::create(['name' => 'A', 'url' => 'https://a.test', 'secret' => 's', 'events' => []]);
        $log      = static fn (array $values) => WebhookLog::create(['webhook_endpoint_id' => $endpoint->id, 'event' => 'e', ...$values]);

        $log(['success' => false]);
        // Without the columns: every attempt counts, no duration.
        $this->getJson('/_kinetix/webhooks/logs/metrics')->assertOk()
            ->assertJsonPath('total', 1)->assertJsonPath('failed', 1)->assertJsonPath('medianMs', null);

        $this->migration('2026_01_01_000058_add_delivery_to_kinetix_webhook_logs_table')->up();
        $log(['success' => false, 'delivery_id' => 'a', 'duration_ms' => 900]);
        $log(['success' => true, 'delivery_id' => 'a', 'duration_ms' => 40]);
        // An endpoint that is gone is nobody's.
        WebhookLog::create(['webhook_endpoint_id' => 99, 'event' => 'e', 'success' => false]);

        $this->getJson('/_kinetix/webhooks/logs/metrics')->assertOk()
            ->assertJsonPath('total', 2)->assertJsonPath('failed', 1)->assertJsonPath('medianMs', 40);
    }

    public function test_the_numbers_are_closed_to_whoever_may_not_read_the_feed(): void
    {
        Gate::define('viewKinetixApiLogs', static fn ($user = null): bool => false);
        Gate::define('webhooks.manage', static fn ($user = null): bool => false);

        $this->getJson('/_kinetix/api-logs/metrics')->assertForbidden();
        $this->getJson('/_kinetix/webhooks/logs/metrics')->assertForbidden();
    }

    public function test_the_metrics_index_replaces_the_listing_one_which_doctor_still_accepts(): void
    {
        $names = static fn (): array => array_column(Schema::getIndexes('kinetix_api_logs'), 'name');
        $index = $this->migration('2026_01_01_000060_cover_metrics_in_kinetix_api_logs_index');

        // An app that never added the team column.
        $index->up();
        $this->assertContains('kinetix_api_logs_metrics_index', $names());
        $index->down();
        $this->assertNotContains('kinetix_api_logs_metrics_index', $names());

        $this->migration('2026_01_01_000026_add_team_id_to_kinetix_api_logs_table')->up();
        $this->migration('2026_01_01_000046_add_team_created_index_to_kinetix_api_logs_table')->up();
        $index->up();
        $index->up();
        $this->assertNotContains('kinetix_api_logs_team_created_index', $names());

        // A host that re-runs the older one doesn't get it twice.
        $this->migration('2026_01_01_000046_add_team_created_index_to_kinetix_api_logs_table')->up();
        $this->assertNotContains('kinetix_api_logs_team_created_index', $names());
        $this->artisan('kinetix:doctor', ['--json' => true])->doesntExpectOutputToContain('kinetix_api_logs (team_id');

        $index->down();
        $this->assertContains('kinetix_api_logs_team_created_index', $names());
    }
}
