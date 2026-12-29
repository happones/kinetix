<?php

declare(strict_types=1);

namespace Happones\Kinetix\Webhooks;

use Closure;
use Illuminate\Database\Eloquent\Model;

/**
 * Static entry point for webhooks. Declare the subscribable events and fire them:
 *
 *     KinetixWebhooks::events(['order.created' => 'Order created']); // in a provider
 *     KinetixWebhooks::fire('order.created', ['id' => $order->id]);  // in your domain code
 *     if ($order->team_id !== null) {                                    // outside a team's request
 *         KinetixWebhooks::fireFor($order->team_id, 'order.created', [...]);
 *     }                                                                  // (null would mean the platform's endpoints)
 *
 * Firing queues a signed delivery to every active, subscribed endpoint.
 */
class KinetixWebhooks
{
    public static function registry(): WebhookEventRegistry
    {
        return app(WebhookEventRegistry::class);
    }

    public static function dispatcher(): WebhookDispatcher
    {
        return app(WebhookDispatcher::class);
    }

    /**
     * Name => label, or name => `['label' => ..., 'example' => [...]]` to let
     * customers test the event with realistic data.
     *
     * @param array<int|string, string|array{label?: string, example?: array<string, mixed>|Closure}> $events
     */
    public static function events(array $events): void
    {
        static::registry()->register($events);
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fire(string $event, array $payload = []): void
    {
        static::dispatcher()->fire($event, $payload);
    }

    /**
     * Fire to one team's endpoints, `null` for the platform's, whatever team
     * the request serves.
     *
     * @param array<string, mixed> $payload
     */
    public static function fireFor(Model|int|string|null $team, string $event, array $payload = []): void
    {
        static::dispatcher()->fireFor($team, $event, $payload);
    }
}
