<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Support\OptionalColumns;
use Happones\Kinetix\Tests\TestCase;
use Happones\Kinetix\Webhooks\DispatchWebhookJob;
use Happones\Kinetix\Webhooks\KinetixWebhooks;
use Happones\Kinetix\Webhooks\WebhookEndpoint;
use Happones\Kinetix\Webhooks\WebhookLog;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Auth\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use UnexpectedValueException;

class WebhookTestPayload
{
    /**
     * @return array<string, mixed>
     */
    public function __invoke(WebhookEndpoint $endpoint, string $event): array
    {
        return ['endpoint' => $endpoint->name, 'event' => $event];
    }
}

class WebhookTestDeliveryTest extends TestCase
{
    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('app.name', 'Acme');
        $app['config']->set('queue.default', 'sync');
        $app['config']->set('kinetix.webhooks.enabled', true);
        $app['config']->set('kinetix.webhooks.driver', 'native');
        $app['config']->set('kinetix.webhooks.test_throttle', false);
    }

    protected function setUp(): void
    {
        parent::setUp();

        OptionalColumns::flush();

        foreach (glob(__DIR__.'/../../database/migrations/*webhook*.php') ?: [] as $migration) {
            if (! str_contains($migration, 'channel')) {
                (require $migration)->up();
            }
        }

        Gate::define('webhooks.manage', static fn (): bool => true);
        $this->actingAs((new User)->forceFill(['id' => 1]));
        Http::fake(['*' => Http::response('ok')]);

        KinetixWebhooks::events([
            'order.created' => [
                'label'   => 'Order created',
                'example' => static fn (WebhookEndpoint $endpoint): array => ['id' => 1042, 'to' => $endpoint->name],
            ],
            'order.shipped' => ['label' => 'Order shipped', 'example' => ['id' => 7]],
            'order.lost'    => ['label' => 'Order lost'],
            'order.paid'    => 'Order paid',
        ]);
    }

    private function endpoint(bool $active = true): WebhookEndpoint
    {
        return WebhookEndpoint::create([
            'name'   => 'ERP',
            'url'    => 'https://8.8.8.8/hook',
            'secret' => 'whsec_test',
            'events' => ['order.created'],
            'active' => $active,
        ]);
    }

    /**
     * @param array<string, mixed> $body
     */
    private function assertDelivered(array $body): void
    {
        Http::assertSent(static fn (Request $request): bool => $request->data() === $body);
    }

    public function test_the_default_test_names_the_app(): void
    {
        $this->postJson("/_kinetix/webhooks/{$this->endpoint()->id}/test")->assertOk();

        $this->assertDelivered(['event' => 'webhook.test', 'data' => ['message' => 'This is a test event from Acme.']]);
    }

    public function test_the_app_chooses_the_event_and_the_payload(): void
    {
        $endpoint = $this->endpoint();
        config(['kinetix.webhooks.test' => ['event' => 'acme.ping', 'payload' => ['hello' => 'world']]]);

        $this->postJson("/_kinetix/webhooks/{$endpoint->id}/test")->assertOk();
        $this->assertDelivered(['event' => 'acme.ping', 'data' => ['hello' => 'world']]);

        config(['kinetix.webhooks.test.payload' => WebhookTestPayload::class]);

        $this->postJson("/_kinetix/webhooks/{$endpoint->id}/test")->assertOk();
        $this->assertDelivered(['event' => 'acme.ping', 'data' => ['endpoint' => 'ERP', 'event' => 'acme.ping']]);
    }

    public function test_a_payload_that_is_not_an_array_says_so(): void
    {
        config(['kinetix.webhooks.test.payload' => 'hello']);
        $this->withoutExceptionHandling()->expectException(UnexpectedValueException::class);

        $this->postJson("/_kinetix/webhooks/{$this->endpoint()->id}/test");
    }

    public function test_an_event_with_an_example_can_be_tested(): void
    {
        $endpoint = $this->endpoint();

        $this->getJson('/_kinetix/webhooks')->assertOk()
            ->assertJsonPath('events', [
                'order.created' => 'Order created',
                'order.shipped' => 'Order shipped',
                'order.lost'    => 'Order lost',
                'order.paid'    => 'Order paid',
            ])
            ->assertJsonPath('examples', ['order.created', 'order.shipped']);

        $this->postJson("/_kinetix/webhooks/{$endpoint->id}/test", ['event' => 'order.created'])->assertOk();
        $this->assertDelivered(['event' => 'order.created', 'data' => ['id' => 1042, 'to' => 'ERP']]);

        foreach (['order.lost', 'order.paid', 'nope', ['order.created']] as $event) {
            $this->postJson("/_kinetix/webhooks/{$endpoint->id}/test", ['event' => $event])->assertUnprocessable();
        }

        Http::assertSentCount(1);
    }

    public function test_a_test_is_marked_and_stays_marked_when_sent_again(): void
    {
        $endpoint = $this->endpoint();
        $this->postJson("/_kinetix/webhooks/{$endpoint->id}/test", ['event' => 'order.created'])->assertOk();

        $log = WebhookLog::firstOrFail();
        $this->postJson("/_kinetix/webhooks/logs/{$log->id}/redeliver")->assertOk();

        Http::assertSentCount(2);
        Http::recorded()->each(fn (array $pair) => $this->assertSame(['1'], $pair[0]->header('X-Kinetix-Test')));
        $this->assertCount(2, WebhookLog::pluck('delivery_id')->unique());

        KinetixWebhooks::fire('order.created', ['id' => 1]);
        $real = WebhookLog::latest('id')->firstOrFail();
        $this->postJson("/_kinetix/webhooks/logs/{$real->id}/redeliver")->assertOk();

        Http::assertSentCount(4);
        Http::recorded()->slice(2)->each(fn (array $pair) => $this->assertFalse($pair[0]->hasHeader('X-Kinetix-Test')));
    }

    public function test_the_screen_recommends_the_configured_catcher_or_none(): void
    {
        $this->getJson('/_kinetix/webhooks')->assertJsonPath('catcher', 'https://webhookcatcher.com');

        foreach (['https://hooks.acme.test/try' => 'https://hooks.acme.test/try', '' => null, 'javascript:alert(1)' => null] as $url => $shown) {
            config(['kinetix.webhooks.catcher_url' => $url]);
            $this->getJson('/_kinetix/webhooks')->assertJsonPath('catcher', $shown);
        }

        config(['kinetix.webhooks.catcher_url' => null]);
        $this->getJson('/_kinetix/webhooks')->assertJsonPath('catcher', null);
    }

    public function test_an_inactive_endpoint_gets_no_test(): void
    {
        $this->postJson("/_kinetix/webhooks/{$this->endpoint(active: false)->id}/test")->assertOk();

        Http::assertNothingSent();
    }

    public function test_the_app_names_the_headers(): void
    {
        config(['kinetix.webhooks.header_prefix' => 'X-Acme-']);

        dispatch_sync(new DispatchWebhookJob($this->endpoint()->id, 'order.created', ['id' => 1], true));

        Http::assertSent(static fn (Request $request): bool => $request->hasHeader('X-Acme-Event', 'order.created')
            && $request->hasHeader('X-Acme-Signature', hash_hmac('sha256', $request->body(), 'whsec_test'))
            && $request->hasHeader('X-Acme-Delivery')
            && $request->hasHeader('X-Acme-Test', '1')
            && ! $request->hasHeader('X-Kinetix-Event'));
    }

    /**
     * @return array<string, array{mixed, bool}>
     */
    public static function unusablePrefixes(): array
    {
        return [
            'spaces'     => ['X Acme', true],
            'line break' => ["X-Acme\r\nX-Evil: 1", true],
            'accent'     => ['X-Compañía', true],
            'empty'      => ['', false],
            'null'       => [null, false],
        ];
    }

    #[DataProvider('unusablePrefixes')]
    public function test_a_prefix_that_cannot_name_a_header_is_not_used(mixed $prefix, bool $warned): void
    {
        config(['kinetix.webhooks.header_prefix' => $prefix]);

        dispatch_sync(new DispatchWebhookJob($this->endpoint()->id, 'order.created', []));

        Http::assertSent(static fn (Request $request): bool => $request->hasHeader('X-Kinetix-Event', 'order.created'));

        Artisan::call('kinetix:doctor');
        $this->assertSame($warned, str_contains(Artisan::output(), 'header_prefix'));
    }
}
