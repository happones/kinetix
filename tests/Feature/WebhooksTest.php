<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Permissions\KinetixPermissions;
use Happones\Kinetix\Permissions\PermissionTeam;
use Happones\Kinetix\Support\OptionalColumns;
use Happones\Kinetix\Tests\TestCase;
use Happones\Kinetix\Webhooks\DispatchWebhookJob;
use Happones\Kinetix\Webhooks\HostResolver;
use Happones\Kinetix\Webhooks\KinetixWebhooks;
use Happones\Kinetix\Webhooks\WebhookEndpoint;
use Happones\Kinetix\Webhooks\WebhookLog;
use Happones\Kinetix\Webhooks\WebhookUrlGuard;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionServiceProvider;
use Spatie\Permission\Traits\HasRoles;

class WebhookUser extends Authenticatable
{
    use HasRoles;

    protected $table = 'users';

    public $timestamps = false;

    protected $guarded = [];

    protected $guard_name = 'web';
}

class FakeHostResolver extends HostResolver
{
    /**
     * @param array<string, list<string>> $records
     */
    public function __construct(public array $records = []) {}

    public function resolve(string $host): array
    {
        return $this->records[$host] ?? [];
    }
}

class WebhooksTest extends TestCase
{
    /**
     * @param  Application              $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), PermissionServiceProvider::class];
    }

    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('cache.default', 'array');
        $app['config']->set('kinetix.webhooks.enabled', true);
        // spatie/laravel-webhook-server is installed (dev dep), which would flip
        // the `auto` driver to spatie; pin this suite to the native delivery job.
        $app['config']->set('kinetix.webhooks.driver', 'native');
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTables();

        KinetixWebhooks::events(['order.created' => 'Order created', 'order.shipped' => 'Order shipped']);

        foreach (KinetixPermissions::all() as $name) {
            Permission::findOrCreate($name, 'web');
        }
    }

    private function createTables(): void
    {
        Schema::create('users', function ($table) {
            $table->increments('id');
            $table->string('name')->nullable();
        });

        foreach (['permissions', 'roles'] as $name) {
            Schema::create($name, function ($table) {
                $table->bigIncrements('id');
                $table->string('name');
                $table->string('guard_name');
                $table->timestamps();
                $table->unique(['name', 'guard_name']);
            });
        }

        Schema::create('role_has_permissions', function ($table) {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
            $table->primary(['permission_id', 'role_id']);
        });
        Schema::create('model_has_permissions', function ($table) {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->primary(['permission_id', 'model_id', 'model_type']);
        });
        Schema::create('model_has_roles', function ($table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->primary(['role_id', 'model_id', 'model_type']);
        });

        Schema::create('kinetix_webhook_endpoints', function ($table) {
            $table->id();
            $table->unsignedBigInteger('team_id')->nullable()->index();
            $table->string('name');
            $table->string('url');
            $table->string('secret');
            $table->json('events');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('kinetix_webhook_logs', function ($table) {
            $table->id();
            $table->unsignedBigInteger('webhook_endpoint_id')->index();
            $table->string('event');
            $table->json('payload')->nullable();
            $table->unsignedSmallInteger('status_code')->nullable();
            $table->boolean('success')->default(false);
            $table->unsignedSmallInteger('attempt')->default(1);
            $table->text('response')->nullable();
            $table->timestamps();
        });
    }

    private function manager(): WebhookUser
    {
        $user = WebhookUser::create(['name' => 'Manager']);
        $user->givePermissionTo('webhooks.manage');

        return $user;
    }

    private function endpoint(array $attributes = []): WebhookEndpoint
    {
        return WebhookEndpoint::create(array_merge([
            'name'   => 'Endpoint',
            'url'    => 'https://8.8.8.8/hook',
            'secret' => 'whsec_test',
            'events' => ['order.created'],
            'active' => true,
        ], $attributes));
    }

    public function test_all_logs_feed_includes_payload_endpoint_and_filters_by_result(): void
    {
        $endpoint = $this->endpoint();
        WebhookLog::create([
            'webhook_endpoint_id' => $endpoint->id,
            'event'               => 'order.created',
            'payload'             => ['order_id' => 7],
            'status_code'         => 200,
            'success'             => true,
            'attempt'             => 1,
            'response'            => '{"ok":true}',
        ]);
        WebhookLog::create([
            'webhook_endpoint_id' => $endpoint->id,
            'event'               => 'order.shipped',
            'payload'             => ['order_id' => 8],
            'status_code'         => 500,
            'success'             => false,
            'attempt'             => 3,
        ]);

        $all = $this->actingAs($this->manager())
            ->getJson('/_kinetix/webhooks/logs')
            ->assertOk();

        $this->assertSame(2, $all->json('pagination.total'));
        // Enriched payload for the viewer: what was sent, where, and the reply.
        $row = collect($all->json('data'))->firstWhere('event', 'order.created');
        $this->assertSame(['order_id' => 7], $row['payload']);
        $this->assertSame('{"ok":true}', $row['response']);
        $this->assertSame('Endpoint', $row['endpointName']);
        $this->assertSame('https://8.8.8.8/hook', $row['endpointUrl']);

        // Result filter narrows to failures.
        $failed = $this->actingAs($this->manager())
            ->getJson('/_kinetix/webhooks/logs?result=failed')
            ->assertOk();
        $this->assertSame(1, $failed->json('pagination.total'));
        $this->assertSame('order.shipped', $failed->json('data.0.event'));
    }

    public function test_the_deliveries_feed_filters_by_endpoint_and_status(): void
    {
        $first  = $this->endpoint();
        $second = $this->endpoint(['name' => 'Second']);
        $other  = $this->endpoint(['team_id' => 9]);
        foreach ([[$first, 200], [$first, 503], [$second, 200], [$other, 200]] as [$endpoint, $status]) {
            WebhookLog::create(['webhook_endpoint_id' => $endpoint->id, 'event' => 'order.created', 'payload' => [], 'status_code' => $status, 'success' => $status < 300]);
        }
        $this->actingAs($this->manager());
        $total = fn (string $query): int => $this->getJson("/_kinetix/webhooks/logs?{$query}")->assertOk()->json('pagination.total');

        $this->assertSame(2, $total("endpoint={$first->id}"));
        $this->assertSame(1, $total("endpoint={$first->id}&status=5xx"));
        // Another team's endpoint never widens the feed.
        $this->assertSame(0, $total("endpoint={$other->id}"));
        $this->getJson('/_kinetix/webhooks/logs?endpoint=abc')->assertUnprocessable();
    }

    public function test_one_delivery_is_read_only_by_its_team(): void
    {
        $ours   = WebhookLog::create(['webhook_endpoint_id' => $this->endpoint()->id, 'event' => 'order.created', 'payload' => ['id' => 1]]);
        $theirs = WebhookLog::create(['webhook_endpoint_id' => $this->endpoint(['team_id' => 9])->id, 'event' => 'order.created', 'payload' => ['id' => 2]]);

        $this->actingAs(WebhookUser::create(['name' => 'Nobody']));
        $this->getJson("/_kinetix/webhooks/logs/{$ours->id}")->assertForbidden();

        $this->actingAs($this->manager());
        $this->getJson("/_kinetix/webhooks/logs/{$ours->id}")->assertOk()->assertJson(['payload' => ['id' => 1], 'endpointName' => 'Endpoint']);
        $this->getJson("/_kinetix/webhooks/logs/{$theirs->id}")->assertNotFound();
    }

    private function addDeliveryColumns(): void
    {
        OptionalColumns::flush();
        (require __DIR__.'/../../database/migrations/2026_01_01_000058_add_delivery_to_kinetix_webhook_logs_table.php')->up();
    }

    private function runDelivery(DispatchWebhookJob $job): void
    {
        try {
            $job->handle();
        } catch (\RuntimeException) {
            // A non-2xx answer is retried by the queue.
        }
    }

    public function test_the_retries_of_a_delivery_share_an_id_and_the_feed_shows_the_last_one(): void
    {
        $this->addDeliveryColumns();
        Http::fake(['*' => Http::sequence()->push('down', 500)->push('ok', 200)->push('down', 500)]);

        $endpoint = $this->endpoint(['url' => 'https://8.8.8.8/hook']);
        $job      = new DispatchWebhookJob($endpoint->id, 'order.created', ['id' => 1]);
        $this->runDelivery($job);
        // The queue restores the same job for the retry.
        $this->runDelivery(unserialize(serialize($job)));
        $this->runDelivery(new DispatchWebhookJob($endpoint->id, 'order.shipped', ['id' => 2]));

        $sent = Http::recorded()->map(static fn (array $pair): string => $pair[0]->header('X-Kinetix-Delivery')[0])->all();
        $this->assertSame($sent[0], $sent[1]);
        $this->assertNotSame($sent[0], $sent[2]);
        $this->assertSame($sent, WebhookLog::query()->orderBy('id')->pluck('delivery_id')->all());
        $this->assertNotNull(WebhookLog::firstOrFail()->duration_ms);

        $this->actingAs($this->manager());

        // Per attempt unless asked: other readers of the feed see no change.
        $this->getJson('/_kinetix/webhooks/logs')->assertOk()->assertJsonPath('pagination.total', 3);
        $this->getJson('/_kinetix/webhooks/logs?group=delivery')->assertOk()->assertJsonPath('pagination.total', 2);
        $this->getJson('/_kinetix/webhooks/logs?group=delivery&result=failed')->assertOk()
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('data.0.event', 'order.shipped');
        $this->getJson('/_kinetix/webhooks/logs?group=other')->assertUnprocessable();

        $first = WebhookLog::firstOrFail();
        $this->getJson("/_kinetix/webhooks/logs/{$first->id}/attempts")->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.statusCode', 500)
            ->assertJsonPath('1.statusCode', 200)
            ->assertJsonPath('1.deliveryId', $sent[0]);
    }

    public function test_the_attempts_of_another_teams_delivery_are_not_found(): void
    {
        $this->addDeliveryColumns();
        $mine   = $this->endpoint();
        $theirs = $this->endpoint(['team_id' => 9]);

        // The same id on both: only the endpoint tells them apart.
        foreach ([$mine, $theirs] as $endpoint) {
            WebhookLog::create(['webhook_endpoint_id' => $endpoint->id, 'event' => 'order.created', 'delivery_id' => 'same']);
        }

        $this->actingAs($this->manager());

        [$own, $other] = WebhookLog::query()->orderBy('id')->get()->all();
        $this->getJson("/_kinetix/webhooks/logs/{$own->id}/attempts")->assertOk()->assertJsonCount(1);
        $this->getJson("/_kinetix/webhooks/logs/{$other->id}/attempts")->assertNotFound();
        $this->getJson('/_kinetix/webhooks/logs/metrics')->assertOk()->assertJsonPath('total', 1);
        // Nor does it hide this team's row.
        $this->getJson('/_kinetix/webhooks/logs?group=delivery')->assertOk()->assertJsonPath('pagination.total', 1);
    }

    public function test_without_the_new_columns_deliveries_are_sent_once_and_listed(): void
    {
        OptionalColumns::flush();
        Http::fake(['*' => Http::response('ok', 200)]);

        (new DispatchWebhookJob($this->endpoint(['url' => 'https://8.8.8.8/hook'])->id, 'order.created', []))->handle();

        Http::assertSentCount(1);
        $log = WebhookLog::firstOrFail();

        $this->actingAs($this->manager());
        $this->getJson('/_kinetix/webhooks/logs?group=delivery')->assertOk()
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('data.0.deliveryId', null);
        $this->getJson("/_kinetix/webhooks/logs/{$log->id}/attempts")->assertOk()->assertJsonCount(1);
    }

    public function test_doctor_warns_until_the_delivery_columns_are_there(): void
    {
        config(['kinetix.webhooks.enabled' => true]);

        $this->artisan('kinetix:doctor', ['--json' => true])->expectsOutputToContain('has no `delivery_id` column');

        $this->addDeliveryColumns();
        $this->artisan('kinetix:doctor', ['--json' => true])->doesntExpectOutputToContain('has no `delivery_id` column');
    }

    public function test_a_job_queued_before_deliveries_had_an_id_still_runs(): void
    {
        $this->addDeliveryColumns();
        Http::fake(['*' => Http::response('ok', 200)]);

        $job    = new DispatchWebhookJob($this->endpoint(['url' => 'https://8.8.8.8/hook'])->id, 'order.created', []);
        $values = array_diff_key($job->__serialize(), array_flip(['deliveryId', "\0".DispatchWebhookJob::class."\0seconds"]));
        $old    = (new \ReflectionClass(DispatchWebhookJob::class))->newInstanceWithoutConstructor();
        $old->__unserialize($values);

        $old->handle();

        Http::assertSent(static fn ($request): bool => ! $request->hasHeader('X-Kinetix-Delivery'));
        $this->assertNull(WebhookLog::firstOrFail()->delivery_id);
    }

    public function test_a_delivery_without_a_stored_payload_is_not_sent_again(): void
    {
        Bus::fake();
        $endpoint = $this->endpoint();
        $unstored = WebhookLog::create(['webhook_endpoint_id' => $endpoint->id, 'event' => 'order.created', 'payload' => null]);
        $empty    = WebhookLog::create(['webhook_endpoint_id' => $endpoint->id, 'event' => 'order.created', 'payload' => []]);
        $this->actingAs($this->manager());

        $this->postJson("/_kinetix/webhooks/logs/{$unstored->id}/redeliver")->assertUnprocessable();
        Bus::assertNotDispatched(DispatchWebhookJob::class);

        // An event that really had no data can be repeated.
        $this->postJson("/_kinetix/webhooks/logs/{$empty->id}/redeliver")->assertOk();
        Bus::assertDispatchedTimes(DispatchWebhookJob::class, 1);

        // Never compared with the key: PostgreSQL fails on it, MySQL reads "1abc" as 1.
        DB::enableQueryLog();

        foreach (['abc', "{$empty->id}abc", str_repeat('9', 30)] as $id) {
            $this->postJson("/_kinetix/webhooks/logs/{$id}/redeliver")->assertNotFound();
        }

        $this->assertStringNotContainsString('kinetix_webhook_logs', (string) json_encode(DB::getQueryLog()));
        Bus::assertDispatchedTimes(DispatchWebhookJob::class, 1);
    }

    public function test_ssrf_guard_blocks_private_and_allows_public(): void
    {
        $this->assertFalse(WebhookUrlGuard::isAllowed('http://127.0.0.1/x'));
        $this->assertFalse(WebhookUrlGuard::isAllowed('http://10.0.0.1/x'));
        $this->assertFalse(WebhookUrlGuard::isAllowed('http://169.254.169.254/latest/meta-data'));
        $this->assertFalse(WebhookUrlGuard::isAllowed('ftp://8.8.8.8'));
        $this->assertTrue(WebhookUrlGuard::isAllowed('https://8.8.8.8/hook'));

        config()->set('kinetix.webhooks.allow_private', true);
        $this->assertTrue(WebhookUrlGuard::isAllowed('http://127.0.0.1/x'));
    }

    public function test_fire_dispatches_only_to_active_subscribed_endpoints(): void
    {
        Bus::fake();

        $this->endpoint(['events' => ['order.created']]);            // match
        $this->endpoint(['events' => ['order.shipped']]);            // wrong event
        $this->endpoint(['events' => ['order.created'], 'active' => false]); // inactive

        KinetixWebhooks::fire('order.created', ['id' => 1]);

        Bus::assertDispatchedTimes(DispatchWebhookJob::class, 1);
    }

    public function test_fire_for_reaches_the_named_teams_endpoints_whatever_team_the_request_serves(): void
    {
        Bus::fake();
        config()->set('kinetix.teams', true);

        $theirs   = $this->endpoint(['team_id' => 5]);
        $platform = $this->endpoint(['team_id' => null]);
        $this->endpoint(['team_id' => 6]);

        KinetixWebhooks::fireFor(5, 'order.created', ['id' => 1]);
        KinetixWebhooks::fireFor(null, 'order.created', ['id' => 2]);

        Bus::assertDispatchedTimes(DispatchWebhookJob::class, 2);
        Bus::assertDispatched(DispatchWebhookJob::class, fn (DispatchWebhookJob $job): bool => $job->endpointId === $theirs->getKey() && $job->payload === ['id' => 1]);
        Bus::assertDispatched(DispatchWebhookJob::class, fn (DispatchWebhookJob $job): bool => $job->endpointId === $platform->getKey() && $job->payload === ['id' => 2]);
    }

    public function test_fire_without_a_resolvable_team_delivers_nothing_with_teams_on(): void
    {
        Bus::fake();
        Log::spy();
        config()->set('kinetix.teams', true);

        $this->endpoint(['team_id' => 5]);
        $this->endpoint(['team_id' => null]);

        KinetixWebhooks::fire('order.created', ['tenant_data' => 'team 5 secret']);

        Bus::assertNotDispatched(DispatchWebhookJob::class);
        Log::shouldHaveReceived('warning')
            ->withArgs(fn (string $message, array $context): bool => $context === ['event' => 'order.created'])
            ->once();
    }

    public function test_the_platform_setting_restores_the_old_unresolved_team_behaviour(): void
    {
        Bus::fake();
        config()->set('kinetix.teams', true);
        config()->set('kinetix.webhooks.unresolved_team', 'platform');

        $team     = $this->endpoint(['team_id' => 5]);
        $platform = $this->endpoint(['team_id' => null]);

        KinetixWebhooks::fire('order.created', ['id' => 1]);

        Bus::assertDispatchedTimes(DispatchWebhookJob::class, 1);
        Bus::assertDispatched(DispatchWebhookJob::class, fn (DispatchWebhookJob $job): bool => $job->endpointId === $platform->getKey());
        Bus::assertNotDispatched(DispatchWebhookJob::class, fn (DispatchWebhookJob $job): bool => $job->endpointId === $team->getKey());
    }

    public function test_fire_in_a_team_request_reaches_only_that_teams_endpoints(): void
    {
        Bus::fake();
        config()->set('kinetix.teams', true);

        $theirs = $this->endpoint(['team_id' => 5]);
        $this->endpoint(['team_id' => 6]);
        $this->endpoint(['team_id' => null]);

        $route = new Route('POST', '{current_team}/orders', fn () => null);
        $route->bind(request());
        $route->setParameter('current_team', 5);
        request()->setRouteResolver(fn (): Route => $route);

        KinetixWebhooks::fire('order.created', ['id' => 1]);

        Bus::assertDispatchedTimes(DispatchWebhookJob::class, 1);
        Bus::assertDispatched(DispatchWebhookJob::class, fn (DispatchWebhookJob $job): bool => $job->endpointId === $theirs->getKey());
    }

    public function test_an_authenticated_users_current_team_is_not_a_team_outside_a_request(): void
    {
        Bus::fake();
        Log::spy();
        config()->set('kinetix.teams', true);

        $this->endpoint(['team_id' => 6]);
        $this->endpoint(['team_id' => null]);

        $team     = new WebhookUser(['name' => 'Team']);
        $team->id = 6;

        $user = new class extends WebhookUser
        {
            public ?Model $team = null;

            public function getCurrentTeamAttribute(): ?Model
            {
                return $this->team;
            }
        };
        $user->team = $team;
        $this->actingAs($user);

        KinetixWebhooks::fire('order.created', ['id' => 1]);

        Bus::assertNotDispatched(DispatchWebhookJob::class);
        Log::shouldHaveReceived('warning')->once();
    }

    public function test_a_pinned_team_is_the_team_of_a_fire_from_a_job(): void
    {
        Bus::fake();
        config()->set('kinetix.teams', true);

        $theirs = $this->endpoint(['team_id' => 6]);
        $this->endpoint(['team_id' => null]);

        PermissionTeam::pin(6, fn () => KinetixWebhooks::fire('order.created', ['id' => 1]));

        Bus::assertDispatchedTimes(DispatchWebhookJob::class, 1);
        Bus::assertDispatched(DispatchWebhookJob::class, fn (DispatchWebhookJob $job): bool => $job->endpointId === $theirs->getKey());
    }

    public function test_teams_on_with_webhooks_not_team_scoped_fires_to_the_platform_endpoints(): void
    {
        Bus::fake();
        config()->set('kinetix.teams', true);
        config()->set('kinetix.webhooks.teams', false);

        $platform = $this->endpoint(['team_id' => null]);

        KinetixWebhooks::fire('order.created', ['id' => 1]);

        Bus::assertDispatched(DispatchWebhookJob::class, fn (DispatchWebhookJob $job): bool => $job->endpointId === $platform->getKey());
    }

    public function test_fire_with_teams_off_still_reaches_the_endpoints(): void
    {
        Bus::fake();
        config()->set('kinetix.teams', false);

        $endpoint = $this->endpoint(['team_id' => null]);

        KinetixWebhooks::fire('order.created', ['id' => 1]);

        Bus::assertDispatched(DispatchWebhookJob::class, fn (DispatchWebhookJob $job): bool => $job->endpointId === $endpoint->getKey());
    }

    public function test_fire_for_a_team_model_is_taken_as_the_team(): void
    {
        Bus::fake();
        config()->set('kinetix.teams', true);

        $theirs = $this->endpoint(['team_id' => 5]);
        $this->endpoint(['team_id' => null]);

        $team     = new WebhookUser(['name' => 'Team']);
        $team->id = 5;

        KinetixWebhooks::fireFor($team, 'order.created', ['id' => 1]);

        Bus::assertDispatchedTimes(DispatchWebhookJob::class, 1);
        Bus::assertDispatched(DispatchWebhookJob::class, fn (DispatchWebhookJob $job): bool => $job->endpointId === $theirs->getKey());
    }

    public function test_fire_for_ignores_the_team_when_webhooks_are_not_team_scoped(): void
    {
        Bus::fake();
        config()->set('kinetix.teams', false);

        $platform = $this->endpoint(['team_id' => null]);

        KinetixWebhooks::fireFor(5, 'order.created', ['id' => 1]);

        Bus::assertDispatched(DispatchWebhookJob::class, fn (DispatchWebhookJob $job): bool => $job->endpointId === $platform->getKey());
    }

    public function test_unregistered_event_does_not_dispatch(): void
    {
        Bus::fake();
        $this->endpoint(['events' => ['ghost']]);

        KinetixWebhooks::fire('ghost', []);

        Bus::assertNotDispatched(DispatchWebhookJob::class);
    }

    public function test_job_delivers_signed_payload_and_logs_success(): void
    {
        Http::fake(['*' => Http::response('ok', 200)]);

        $endpoint = $this->endpoint(['url' => 'https://8.8.8.8/hook', 'secret' => 'shh']);

        (new DispatchWebhookJob($endpoint->id, 'order.created', ['id' => 7]))->handle();

        Http::assertSent(function ($request) {
            $expected = hash_hmac('sha256', $request->body(), 'shh');

            return $request->hasHeader('X-Kinetix-Signature', $expected)
                && $request->hasHeader('X-Kinetix-Event', 'order.created');
        });

        $log = WebhookLog::firstOrFail();
        $this->assertTrue($log->success);
        $this->assertSame(200, $log->status_code);
    }

    public function test_log_payloads_off_keeps_the_entry_without_the_payload(): void
    {
        config()->set('kinetix.webhooks.log_payloads', false);
        config()->set('kinetix.webhooks.response_limit', 5);
        Http::fake(['*' => Http::response('a-very-long-response-body', 200)]);

        $endpoint = $this->endpoint();
        (new DispatchWebhookJob($endpoint->id, 'order.created', ['secret_field' => 'pii']))->handle();

        $log = WebhookLog::firstOrFail();
        $this->assertNull($log->payload);
        // The stored response honors the configurable cap (5 chars + ellipsis).
        $this->assertSame('a-ver...', $log->response);
        $this->assertTrue($log->success);
    }

    public function test_job_blocks_ssrf_url_without_sending(): void
    {
        Http::fake();

        $endpoint = $this->endpoint(['url' => 'http://10.0.0.1/hook']);

        (new DispatchWebhookJob($endpoint->id, 'order.created', []))->handle();

        Http::assertNothingSent();
        $log = WebhookLog::firstOrFail();
        $this->assertFalse($log->success);
        $this->assertStringContainsString('Blocked', (string) $log->response);
    }

    public function test_endpoint_crud_is_gated_and_returns_secret_once(): void
    {
        $response = $this->actingAs($this->manager())
            ->postJson('/_kinetix/webhooks', [
                'name'   => 'My hook',
                'url'    => 'https://8.8.8.8/hook',
                'events' => ['order.created'],
            ])
            ->assertCreated()
            ->assertJsonStructure(['endpoint' => ['id', 'name', 'url', 'events'], 'secret']);

        // The secret is returned on create but never in the listing.
        $this->actingAs($this->manager())
            ->getJson('/_kinetix/webhooks')
            ->assertOk()
            ->assertJsonMissingPath('endpoints.0.secret');

        $this->actingAs(WebhookUser::create(['name' => 'Nobody']))
            ->getJson('/_kinetix/webhooks')
            ->assertForbidden();
    }

    public function test_store_rejects_ssrf_url(): void
    {
        $this->actingAs($this->manager())
            ->postJson('/_kinetix/webhooks', [
                'name'   => 'Bad',
                'url'    => 'http://169.254.169.254/',
                'events' => ['order.created'],
            ])
            ->assertStatus(422);
    }

    private function resolver(array $records): void
    {
        $this->app->instance(HostResolver::class, new FakeHostResolver($records));
    }

    public function test_every_address_of_a_host_is_checked_ipv6_included(): void
    {
        $this->resolver([
            'dual.example.test'   => ['93.184.216.34', '::1'],
            'public.example.test' => ['93.184.216.34', '2606:2800:220:1:248:1893:25c8:1946'],
        ]);

        $this->assertFalse(WebhookUrlGuard::isAllowed('https://dual.example.test/hook'));
        $this->assertTrue(WebhookUrlGuard::isAllowed('https://public.example.test/hook'));
        $this->assertFalse(WebhookUrlGuard::isAllowed('https://unresolvable.example.test/hook'));
    }

    public function test_special_use_ranges_are_blocked(): void
    {
        foreach ([
            'http://100.100.100.200/latest/meta-data',  // CGNAT (a cloud metadata service lives here)
            'http://[::ffff:127.0.0.1]/x',              // IPv4-mapped loopback
            'http://[::1]/x',
            'http://[fd00::1]/x',
            'http://198.18.0.1/x',
            'http://[64:ff9b:1::a00:1]/x',              // local-use IPv4/IPv6 translation
            'http://0.0.0.0/x',
        ] as $url) {
            $this->assertFalse(WebhookUrlGuard::isAllowed($url), $url);
        }

        $this->assertTrue(WebhookUrlGuard::isAllowed('http://[2606:2800:220:1:248:1893:25c8:1946]/x'));
    }

    public function test_delivery_is_pinned_to_the_validated_address_and_never_redirects(): void
    {
        $this->resolver(['hooks.example.test' => ['93.184.216.34']]);
        $seen = [];

        Http::fake(function ($request, array $options) use (&$seen) {
            $seen[] = $options;

            return Http::response('ok', 200);
        });

        $endpoint = $this->endpoint(['url' => 'https://hooks.example.test/hook']);
        (new DispatchWebhookJob($endpoint->id, 'order.created', []))->handle();

        $this->assertCount(1, $seen);
        $this->assertFalse($seen[0]['allow_redirects']);
        $this->assertSame(['hooks.example.test:443:93.184.216.34'], $seen[0]['curl'][CURLOPT_RESOLVE]);
    }

    public function test_a_redirect_is_not_followed_by_default(): void
    {
        Http::fake(['*' => Http::response('', 302, ['Location' => 'http://10.0.0.1/admin'])]);

        $endpoint = $this->endpoint();

        try {
            (new DispatchWebhookJob($endpoint->id, 'order.created', []))->handle();
        } catch (\RuntimeException) {
            // A non-2xx answer is retried by the queue.
        }

        Http::assertSentCount(1);
        $this->assertSame(302, WebhookLog::firstOrFail()->status_code);
    }

    public function test_a_followed_redirect_is_validated_again(): void
    {
        config()->set('kinetix.webhooks.follow_redirects', 2);
        Http::fake(['*' => Http::response('', 307, ['Location' => 'http://10.0.0.1/admin'])]);

        $endpoint = $this->endpoint();
        (new DispatchWebhookJob($endpoint->id, 'order.created', []))->handle();

        Http::assertSentCount(1);
        $log = WebhookLog::firstOrFail();
        $this->assertFalse($log->success);
        $this->assertStringContainsString('Blocked', (string) $log->response);
    }

    public function test_a_followed_redirect_keeps_the_method_on_307_and_is_pinned(): void
    {
        config()->set('kinetix.webhooks.follow_redirects', 2);
        $this->resolver(['next.example.test' => ['93.184.216.34']]);
        $seen = [];

        Http::fake(function ($request, array $options) use (&$seen) {
            $seen[] = [$request->method(), $request->url(), $options['curl'][CURLOPT_RESOLVE] ?? null, $request->body()];

            return count($seen) === 1
                ? Http::response('', 307, ['Location' => 'https://next.example.test/hook'])
                : Http::response('ok', 200);
        });

        $endpoint = $this->endpoint();
        (new DispatchWebhookJob($endpoint->id, 'order.created', ['id' => 1]))->handle();

        $this->assertCount(2, $seen);
        $this->assertSame('POST', $seen[1][0]);
        $this->assertSame('https://next.example.test/hook', $seen[1][1]);
        $this->assertSame(['next.example.test:443:93.184.216.34'], $seen[1][2]);
        $this->assertSame($seen[0][3], $seen[1][3]);
        $this->assertTrue(WebhookLog::firstOrFail()->success);
    }

    public function test_the_test_endpoint_is_rate_limited(): void
    {
        Bus::fake();
        $endpoint = $this->endpoint();
        $manager  = $this->manager();

        for ($i = 1; $i <= 6; $i++) {
            $this->actingAs($manager)->postJson("/_kinetix/webhooks/{$endpoint->id}/test")->assertOk();
        }

        $this->actingAs($manager)->postJson("/_kinetix/webhooks/{$endpoint->id}/test")->assertStatus(429);
    }
}
