<?php

declare(strict_types=1);

namespace Happones\Kinetix\Webhooks;

use Happones\Kinetix\Support\ConfigCallback;
use Illuminate\Support\Str;
use UnexpectedValueException;

/**
 * What "send test" sends: the `kinetix.webhooks.test` event, or a registered
 * event with its example. The delivery id of a test starts with `test_`, so
 * sending it again from the log still marks it as a test.
 *
 * @internal
 */
final class WebhookTest
{
    public const string DEFAULT_EVENT = 'webhook.test';

    private const string ID_PREFIX = 'test_';

    public static function deliveryId(bool $test): string
    {
        return ($test ? self::ID_PREFIX : '').Str::uuid();
    }

    public static function isTest(?string $deliveryId): bool
    {
        return $deliveryId !== null && str_starts_with($deliveryId, self::ID_PREFIX);
    }

    public static function event(): string
    {
        $event = config('kinetix.webhooks.test.event');

        return is_string($event) && trim($event) !== '' ? trim($event) : self::DEFAULT_EVENT;
    }

    /**
     * @return array<string, mixed>
     */
    public static function payload(WebhookEndpoint $endpoint): array
    {
        $payload = config('kinetix.webhooks.test.payload');

        if ($payload === null) {
            return ['message' => 'This is a test event from '.config('app.name', 'Laravel').'.'];
        }

        $callback = ConfigCallback::resolve($payload);
        $data     = $callback === null ? $payload : $callback($endpoint, self::event());

        if (! is_array($data)) {
            throw new UnexpectedValueException('kinetix.webhooks.test.payload must be an array, or a callback that returns one; it gave '.get_debug_type($data).'.');
        }

        return $data;
    }
}
