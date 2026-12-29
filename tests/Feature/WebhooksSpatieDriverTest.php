<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use GuzzleHttp\Client;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\TransferStats;
use Happones\Kinetix\Support\BlockedOutboundUrl;
use Happones\Kinetix\Support\OptionalColumns;
use Happones\Kinetix\Tests\TestCase;
use Happones\Kinetix\Webhooks\DispatchWebhookJob;
use Happones\Kinetix\Webhooks\HostResolver;
use Happones\Kinetix\Webhooks\KinetixCallWebhookJob;
use Happones\Kinetix\Webhooks\KinetixWebhooks;
use Happones\Kinetix\Webhooks\WebhookDispatcher;
use Happones\Kinetix\Webhooks\WebhookEndpoint;
use Happones\Kinetix\Webhooks\WebhookLog;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Auth\User;
use Illuminate\Http\Client\Response as ClientResponse;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Spatie\WebhookServer\CallWebhookJob;
use Spatie\WebhookServer\Events\WebhookCallSucceededEvent;
use Spatie\WebhookServer\WebhookServerServiceProvider;

class WebhooksSpatieDriverTest extends TestCase
{
    /**
     * @param  Application              $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), WebhookServerServiceProvider::class];
    }

    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('kinetix.webhooks.enabled', true);
        $app['config']->set('kinetix.webhooks.driver', 'spatie');
    }

    protected function setUp(): void
    {
        parent::setUp();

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

        KinetixWebhooks::events(['order.created' => 'Order created']);
    }

    private function endpoint(array $attributes = []): WebhookEndpoint
    {
        return WebhookEndpoint::create(array_merge([
            'name'   => 'E',
            'url'    => 'https://8.8.8.8/hook',
            'secret' => 'whsec_test',
            'events' => ['order.created'],
            'active' => true,
        ], $attributes));
    }

    public function test_uses_spatie_driver(): void
    {
        $this->assertTrue(app(WebhookDispatcher::class)->usesWebhookServer());
    }

    public function test_fire_dispatches_through_spatie_and_skips_ssrf(): void
    {
        Bus::fake();

        $this->endpoint(['url' => 'https://8.8.8.8/hook']);     // public → delivered
        $this->endpoint(['url' => 'http://10.0.0.1/hook']);     // private → skipped

        KinetixWebhooks::fire('order.created', ['id' => 1]);

        Bus::assertDispatchedTimes(KinetixCallWebhookJob::class, 1);
    }

    public function test_spatie_deliveries_use_the_kinetix_job(): void
    {
        Bus::fake();

        $this->endpoint();

        KinetixWebhooks::fire('order.created', ['id' => 1]);

        Bus::assertDispatched(KinetixCallWebhookJob::class);
    }

    public function test_the_kinetix_job_pins_the_address_and_never_redirects(): void
    {
        $this->app->instance(HostResolver::class, new FakeHostResolver(['hooks.example.test' => ['93.184.216.34']]));

        $job             = new KinetixCallWebhookJob;
        $job->webhookUrl = 'https://hooks.example.test/hook';

        $client = (fn () => $this->getClient())->call($job);

        $this->assertInstanceOf(Client::class, $client);
        $this->assertFalse($client->getConfig('allow_redirects'));
        $this->assertSame(['hooks.example.test:443:93.184.216.34'], $client->getConfig('curl')[CURLOPT_RESOLVE]);
    }

    public function test_the_kinetix_job_validates_the_url_again_when_it_runs(): void
    {
        $this->app->instance(HostResolver::class, new FakeHostResolver(['rebound.example.test' => ['127.0.0.1']]));

        $job             = new KinetixCallWebhookJob;
        $job->webhookUrl = 'https://rebound.example.test/hook';

        $this->expectException(BlockedOutboundUrl::class);

        (fn () => $this->getClient())->call($job);
    }

    public function test_spatie_events_are_logged_to_the_kinetix_dashboard(): void
    {
        $endpoint = $this->endpoint();

        // Simulate spatie reporting a successful delivery of a Kinetix-dispatched call.
        event(new WebhookCallSucceededEvent(
            httpVerb: 'POST',
            webhookUrl: $endpoint->url,
            payload: ['event' => 'order.created', 'data' => ['id' => 1]],
            headers: [],
            meta: ['kinetix_endpoint_id' => $endpoint->id, 'kinetix_event' => 'order.created'],
            tags: [],
            attempt: 1,
            response: $this->deliveryResponse(new Response(200, [], 'ok')),
            errorType: null,
            errorMessage: null,
            uuid: 'test-uuid',
            transferStats: null,
        ));

        $log = WebhookLog::firstOrFail();
        $this->assertSame((int) $endpoint->id, (int) $log->webhook_endpoint_id);
        $this->assertSame('order.created', $log->event);
        $this->assertTrue($log->success);
        $this->assertSame(200, $log->status_code);
    }

    public function test_a_test_and_a_redelivery_are_signed_like_the_real_events(): void
    {
        Bus::fake();
        Gate::define('webhooks.manage', static fn (): bool => true);
        $this->actingAs(new class extends User
        {
            protected $attributes = ['id' => 1];
        });

        $endpoint = $this->endpoint();
        $log      = WebhookLog::create([
            'webhook_endpoint_id' => $endpoint->getKey(),
            'event'               => 'order.created',
            'payload'             => ['id' => 7],
        ]);

        $this->postJson(route('kinetix.webhooks.test', ['endpoint' => $endpoint->getKey()]))->assertOk();
        $this->postJson(route('kinetix.webhooks.redeliver', ['log' => $log->getKey()]))->assertOk();

        Bus::assertNotDispatched(DispatchWebhookJob::class);
        Bus::assertDispatchedTimes(KinetixCallWebhookJob::class, 2);
        Bus::assertDispatched(KinetixCallWebhookJob::class, static fn (KinetixCallWebhookJob $job): bool => $job->payload === ['event' => 'order.created', 'data' => ['id' => 7]]
            && isset($job->headers['Signature']));
    }

    public function test_a_test_carries_the_configured_headers_and_a_blocked_one_is_logged(): void
    {
        Bus::fake();
        config(['kinetix.webhooks.header_prefix' => 'X-Acme']);
        $webhooks = app(WebhookDispatcher::class);

        $webhooks->send($this->endpoint(), 'order.created', ['id' => 1], test: true);
        Bus::assertDispatched(KinetixCallWebhookJob::class, static fn (KinetixCallWebhookJob $job): bool => $job->headers['X-Acme-Test'] === '1'
            && $job->headers['X-Acme-Event']                                                                                             === 'order.created'
            && $job->headers['X-Acme-Delivery']                                                                                          === $job->uuid
            && ! isset($job->headers['X-Acme-Signature']));

        $webhooks->send($this->endpoint(['active' => false]), 'order.created', []);
        $this->assertSame(0, WebhookLog::count());

        $webhooks->send($this->endpoint(['url' => 'http://10.0.0.1/hook']), 'order.created', []);
        Bus::assertDispatchedTimes(KinetixCallWebhookJob::class, 1);
        $this->assertStringContainsString('Blocked', (string) WebhookLog::firstOrFail()->response);
    }

    public function test_a_spatie_delivery_carries_its_id_through_its_retries(): void
    {
        OptionalColumns::flush();
        (require __DIR__.'/../../database/migrations/2026_01_01_000058_add_delivery_to_kinetix_webhook_logs_table.php')->up();

        $job = $this->queuedJob('https://8.8.8.8/hook');

        $this->assertNotSame('', $job->uuid);
        $this->assertSame($job->uuid, $job->headers['X-Kinetix-Delivery']);

        event(new WebhookCallSucceededEvent(
            httpVerb: 'POST',
            webhookUrl: 'https://8.8.8.8/hook',
            payload: ['event' => 'order.created', 'data' => []],
            headers: [],
            meta: $job->meta,
            tags: [],
            attempt: 2,
            response: $this->deliveryResponse(new Response(200, [], 'ok')),
            errorType: null,
            errorMessage: null,
            uuid: $job->uuid,
            transferStats: new TransferStats(new Request('POST', 'https://8.8.8.8/hook'), null, 0.25),
        ));

        $log = WebhookLog::firstOrFail();
        $this->assertSame($job->uuid, $log->delivery_id);
        $this->assertSame(250, (int) $log->duration_ms);
    }

    public function test_on_webhook_server_4_the_request_options_pin_the_address_and_never_redirect(): void
    {
        $this->skipUnlessWebhookServer4();
        $this->app->instance(HostResolver::class, new FakeHostResolver(['hooks.example.test' => ['93.184.216.34']]));

        $job = $this->queuedJob('https://hooks.example.test/hook');

        /** @var array<string, mixed> $options */
        $options = (fn () => $this->requestOptions())->call($job);

        $this->assertFalse($options['allow_redirects']);
        $this->assertSame(['hooks.example.test:443:93.184.216.34'], $options['curl'][CURLOPT_RESOLVE]);
        // The package's own transport options stay.
        $this->assertArrayHasKey('verify', $options);
    }

    public function test_on_webhook_server_4_a_url_that_now_resolves_privately_is_never_called(): void
    {
        $this->skipUnlessWebhookServer4();
        $this->app->instance(HostResolver::class, new FakeHostResolver(['rebound.example.test' => ['93.184.216.34']]));

        $job = $this->queuedJob('https://rebound.example.test/hook');

        // The name points somewhere private by the time the job runs.
        $this->app->instance(HostResolver::class, new FakeHostResolver(['rebound.example.test' => ['127.0.0.1']]));
        Http::fake();
        $job->tries                   = 1;
        $job->throwExceptionOnFailure = false;

        $job->handle();

        Http::assertNothingSent();
    }

    /**
     * The delivery job Kinetix queues for an endpoint at this URL.
     */
    private function queuedJob(string $url): KinetixCallWebhookJob
    {
        Bus::fake();
        $this->endpoint(['url' => $url]);

        KinetixWebhooks::fire('order.created', ['id' => 1]);

        $job = null;
        Bus::assertDispatched(KinetixCallWebhookJob::class, function (KinetixCallWebhookJob $queued) use (&$job): bool {
            $job = $queued;

            return true;
        });

        $this->assertInstanceOf(KinetixCallWebhookJob::class, $job);

        return $job;
    }

    private function skipUnlessWebhookServer4(): void
    {
        if (! method_exists(CallWebhookJob::class, 'requestOptions')) {
            $this->markTestSkipped('spatie/laravel-webhook-server 3 builds its client in getClient().');
        }
    }

    /**
     * The response a delivery event carries: Guzzle's in v3, Laravel's in v4.
     */
    private function deliveryResponse(Response $response): Response|ClientResponse
    {
        return method_exists(CallWebhookJob::class, 'requestOptions') ? new ClientResponse($response) : $response;
    }
}
