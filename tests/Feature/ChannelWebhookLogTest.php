<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Closure;
use Happones\Kinetix\Channels\Channel;
use Happones\Kinetix\Channels\ChannelWebhookLog;
use Happones\Kinetix\Channels\Drivers\TelegramDriver;
use Happones\Kinetix\Channels\Drivers\WhatsAppDriver;
use Happones\Kinetix\Channels\Events\ChannelMessageReceived;
use Happones\Kinetix\Channels\Evolution\EvolutionGateway;
use Happones\Kinetix\Tests\Fakes\FakeEvolutionGateway;
use Happones\Kinetix\Tests\TestCase;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\RecordNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Spatie\Permission\PermissionServiceProvider;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

/**
 * What providers sent to the lines' webhooks and what became of it.
 */
class ChannelWebhookLogTest extends TestCase
{
    private const FEED = '/_kinetix/channels/webhook-logs';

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

        $app['config']->set('kinetix.channels.enabled', true);
        $app['config']->set('kinetix.channels.webhook_log.enabled', ! str_contains($this->name(), 'switched_off'));
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance(EvolutionGateway::class, new FakeEvolutionGateway);
        Gate::define('channels.manage', static fn ($user = null): bool => true);

        foreach (['000041_create_kinetix_channels', '000061_create_kinetix_channel_webhook_logs'] as $name) {
            (require __DIR__."/../../database/migrations/2026_01_01_{$name}_table.php")->up();
        }
    }

    private function line(array $attributes = []): Channel
    {
        return Channel::create(['provider' => 'whatsapp', 'name' => 'Sales', 'external_id' => 'x', ...$attributes]);
    }

    private function hook(Channel $line, array $payload, ?string $secret = null): TestResponse
    {
        $header = $line->provider === 'telegram' ? TelegramDriver::SECRET_HEADER : WhatsAppDriver::SECRET_HEADER;

        return $this->postJson("/_kinetix/channels/webhook/{$line->public_id}", $payload, [$header => $secret ?? $line->webhook_secret]);
    }

    /**
     * @return array<string, mixed>
     */
    private function message(string $text = 'My card is 4242'): array
    {
        return ['event' => 'messages.upsert', 'data' => [
            'key'     => ['id' => 'A1', 'remoteJid' => '5215512345678@s.whatsapp.net', 'fromMe' => false],
            'message' => ['conversation' => $text],
        ]];
    }

    public function test_a_call_is_logged_by_what_became_of_it_without_its_content(): void
    {
        $line = $this->line();
        $this->hook($line, $this->message())->assertOk();
        $this->hook($line, ['event' => 'presence.update'])->assertOk();
        $this->hook($this->line(['provider' => 'telegram', 'name' => 'Bot']), ['update_id' => 1, 'poll' => []])->assertOk();

        $data = $this->getJson(self::FEED)->assertOk()->assertJsonPath('pagination.total', 3)->json('data');

        $this->assertSame([['poll', 'ignored', 0], ['presence.update', 'ignored', 0], ['messages.upsert', 'processed', 1]],
            array_map(static fn (array $row): array => [$row['event'], $row['outcome'], $row['messages']], $data));
        $this->assertSame(['Sales', 'whatsapp', 200], [$data[2]['channelName'], $data[2]['provider'], $data[2]['statusCode']]);
        $this->assertStringNotContainsString('4242', (string) json_encode(DB::table('kinetix_channel_webhook_logs')->get()));
        $this->assertStringNotContainsString('5215512345678', (string) json_encode(DB::table('kinetix_channel_webhook_logs')->get()));
    }

    public function test_the_content_is_kept_when_asked_redacted_and_capped(): void
    {
        config(['kinetix.channels.webhook_log.log_payload' => true]);
        $line = $this->line();

        $this->hook($line, [...$this->message(), 'apikey' => 'evo-key'])->assertOk();
        $this->hook($line, $this->message(str_repeat('a', 20000)))->assertOk();

        [$first, $second] = ChannelWebhookLog::query()->orderBy('id')->get()->all();
        $this->assertSame('My card is 4242', $first->payload['data']['message']['conversation']);
        $this->assertSame('[redacted]', $first->payload['apikey']);
        $this->assertSame(['_truncated' => true], $second->payload);
    }

    public function test_a_wrong_secret_is_logged_without_what_it_sent_and_only_so_often(): void
    {
        config(['kinetix.channels.webhook_log.log_payload' => true]);
        $line = $this->line();

        foreach (range(1, 15) as $ignored) {
            $this->hook($line, $this->message(), 'guess')->assertUnauthorized();
        }

        $this->assertSame(10, ChannelWebhookLog::query()->count());
        $log = ChannelWebhookLog::firstOrFail();
        $this->assertSame(['rejected', 401, null, null], [$log->outcome, (int) $log->status_code, $log->event, $log->payload]);

        // A line nobody has, nothing to keep.
        $this->postJson('/_kinetix/channels/webhook/01JUNKNOWN')->assertUnauthorized();
        // The limit is each line's own, and never holds back a real call.
        $this->hook($this->line(), [], 'guess')->assertUnauthorized();
        $this->hook($line, $this->message())->assertOk();
        $this->assertSame(12, ChannelWebhookLog::query()->count());

        RateLimiter::clear("kinetix-channel-webhook-rejected:{$line->id}");
    }

    public function test_a_listener_that_throws_is_logged_by_its_class_and_still_throws(): void
    {
        Event::listen(ChannelMessageReceived::class, static fn () => throw new RuntimeException('Could not store "My card is 4242"'));

        $this->hook($this->line(), $this->message())->assertStatus(500);

        $log = ChannelWebhookLog::firstOrFail();
        $this->assertSame(['failed', 500, 'messages.upsert', RuntimeException::class], [$log->outcome, (int) $log->status_code, $log->event, $log->error]);
        $this->assertStringNotContainsString('4242', (string) json_encode($log->getAttributes()));
    }

    public function test_a_missing_table_never_fails_the_call(): void
    {
        Schema::drop('kinetix_channel_webhook_logs');

        $this->hook($this->line(), $this->message())->assertOk();
        $this->artisan('kinetix:doctor', ['--json' => true])->expectsOutputToContain('kinetix_channel_webhook_logs table is missing');
    }

    public function test_a_missing_table_reads_as_an_empty_log(): void
    {
        Schema::drop('kinetix_channel_webhook_logs');

        $this->getJson(self::FEED)->assertOk()->assertExactJson([
            'data'       => [],
            'pagination' => ['current_page' => 1, 'last_page' => 1, 'total' => 0],
        ]);
        $this->getJson(self::FEED.'/metrics?range=week')->assertOk()
            ->assertJsonPath('total', 0)->assertJsonPath('failed', 0)->assertJsonPath('medianMs', null)->assertJsonCount(28, 'points');
        $this->getJson(self::FEED.'/1')->assertNotFound();
        $this->artisan('kinetix:channel-webhooks:prune')->assertSuccessful();

        Gate::define('channels.manage', static fn ($user = null): bool => false);

        foreach (['', '/metrics', '/1'] as $path) {
            $this->getJson(self::FEED.$path)->assertForbidden();
        }
    }

    /**
     * @return array<string, array{Closure(): Throwable, int}>
     */
    public static function failures(): array
    {
        return [
            'validation'       => [static fn (): Throwable => ValidationException::withMessages(['text' => 'No']), 422],
            'model not found'  => [static fn (): Throwable => (new ModelNotFoundException)->setModel(Channel::class), 404],
            'record not found' => [static fn (): Throwable => new RecordNotFoundException('No'), 404],
            'denied'           => [static fn (): Throwable => new AuthorizationException, 403],
            'denied as 404'    => [static fn (): Throwable => (new AuthorizationException)->withStatus(404), 404],
            'unauthenticated'  => [static fn (): Throwable => new AuthenticationException, 401],
            'aborted'          => [static fn (): Throwable => new HttpException(409), 409],
            'a response'       => [static fn (): Throwable => new HttpResponseException(response()->json([], 418)), 418],
            'anything else'    => [static fn (): Throwable => new RuntimeException('No'), 500],
        ];
    }

    /**
     * @param Closure(): Throwable $failure
     */
    #[DataProvider('failures')]
    public function test_the_status_logged_is_the_one_the_provider_got(Closure $failure, int $status): void
    {
        Event::listen(ChannelMessageReceived::class, static fn () => throw $failure());
        $line = $this->line();

        // As a provider calls: a JSON body, without asking for JSON back.
        $this->call('POST', "/_kinetix/channels/webhook/{$line->public_id}", server: [
            'CONTENT_TYPE'                                                           => 'application/json',
            'HTTP_ACCEPT'                                                            => '*/*',
            'HTTP_'.strtoupper(str_replace('-', '_', WhatsAppDriver::SECRET_HEADER)) => $line->webhook_secret,
        ], content: (string) json_encode($this->message()))->assertStatus($status);

        $log = ChannelWebhookLog::firstOrFail();
        $this->assertSame(['failed', $status], [$log->outcome, (int) $log->status_code]);
    }

    public function test_the_log_switched_off_keeps_nothing_and_has_no_endpoint(): void
    {
        $this->hook($this->line(), $this->message())->assertOk();

        $this->assertSame(0, ChannelWebhookLog::query()->count());
        // Only `PUT|DELETE channels/{channel}` is left at that path.
        $this->getJson(self::FEED)->assertMethodNotAllowed();
    }

    public function test_only_the_lines_the_user_sees_are_in_the_feed_and_its_numbers(): void
    {
        $mine   = $this->line();
        $theirs = $this->line(['team_id' => 5, 'name' => 'Theirs']);
        $hidden = $this->line(['name' => 'Personal']);

        foreach ([$mine, $theirs, $hidden] as $line) {
            $this->hook($line, ['event' => 'presence.update'])->assertOk();
        }

        config(['kinetix.channels.visible' => [self::class, 'withoutPersonal']]);

        $this->getJson(self::FEED)->assertOk()->assertJsonPath('pagination.total', 1)->assertJsonPath('data.0.channelName', 'Sales');
        $this->getJson(self::FEED.'/metrics')->assertOk()->assertJsonPath('total', 1);

        foreach ([$mine->id => 200, $theirs->id => 404, $hidden->id => 404] as $line => $status) {
            $id = ChannelWebhookLog::query()->where('channel_id', $line)->value('id');
            $this->getJson(self::FEED."/{$id}")->assertStatus($status);
        }
    }

    /**
     * @param Builder<Channel> $query
     */
    public static function withoutPersonal(Builder $query): void
    {
        $query->where('name', '!=', 'Personal');
    }

    #[DefineEnvironment('withTeams')]
    public function test_with_teams_each_one_reads_its_own_lines_calls(): void
    {
        $this->hook($this->line(['team_id' => 7]), ['event' => 'presence.update'])->assertOk();
        $this->hook($this->line(['team_id' => 8]), ['event' => 'presence.update'])->assertOk();
        $this->hook($this->line(), ['event' => 'presence.update'])->assertOk();

        $this->getJson(self::FEED)->assertNotFound();
        $id = $this->getJson('/7'.self::FEED)->assertOk()->assertJsonPath('pagination.total', 1)->json('data.0.id');
        $this->getJson('/7'.self::FEED.'/metrics')->assertOk()->assertJsonPath('total', 1);
        $this->getJson('/7'.self::FEED."/{$id}")->assertOk();
        $this->getJson('/8'.self::FEED."/{$id}")->assertNotFound();
    }

    /**
     * @param Application $app
     */
    protected function withTeams($app): void
    {
        $app['config']->set('kinetix.teams', true);
    }

    public function test_the_feed_is_filtered_and_closed_without_the_ability(): void
    {
        $line = $this->line();
        $this->hook($line, ['event' => 'presence.update']);
        $this->hook($line, [], 'guess');

        $this->getJson(self::FEED.'?result=failed')->assertJsonPath('pagination.total', 1)->assertJsonPath('data.0.outcome', 'rejected');
        $this->getJson(self::FEED.'?result=success&search=presence')->assertJsonPath('pagination.total', 1);
        $this->getJson(self::FEED.'?search=sales')->assertJsonPath('pagination.total', 2);
        $this->getJson(self::FEED.'?status=4xx')->assertJsonPath('pagination.total', 1);
        $this->getJson(self::FEED.'?status=abc')->assertUnprocessable();
        $this->getJson(self::FEED.'/metrics')->assertJsonPath('total', 2)->assertJsonPath('failed', 1);

        Gate::define('channels.manage', static fn ($user = null): bool => false);

        foreach (['', '/metrics', '/1'] as $path) {
            $this->getJson(self::FEED.$path)->assertForbidden();
        }
    }

    public function test_old_calls_are_pruned(): void
    {
        $line = $this->line();
        $this->hook($line, []);
        ChannelWebhookLog::query()->update(['created_at' => now()->subDays(15)]);
        $this->hook($line, []);

        $this->artisan('kinetix:channel-webhooks:prune')->assertSuccessful();
        $this->assertSame(1, ChannelWebhookLog::query()->count());
    }
}
