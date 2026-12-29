<?php

declare(strict_types=1);

namespace Happones\Kinetix\Webhooks;

use Closure;
use UnexpectedValueException;

/**
 * The catalog of subscribable platform events (name => human label). Only
 * registered events can be subscribed to or fired. Bound as a singleton;
 * populated via `KinetixWebhooks::events([...])`.
 */
class WebhookEventRegistry
{
    /**
     * @var array<string, string>
     */
    protected array $events = [];

    /**
     * @var array<string, array<string, mixed>|Closure>
     */
    protected array $examples = [];

    /**
     * Name => label, name => `['label' => ..., 'example' => ...]`, or a plain
     * list of names. The example is the `data` "send test" sends for that
     * event: an array, or a closure given the endpoint.
     *
     * @param array<int|string, string|array{label?: string, example?: array<string, mixed>|Closure}> $events
     */
    public function register(array $events): void
    {
        foreach ($events as $name => $definition) {
            if (is_int($name)) {
                if (is_string($definition)) {
                    $this->events[$definition] = $definition;
                }

                continue;
            }

            if (is_string($definition)) {
                $this->events[$name] = $definition;

                continue;
            }

            $this->events[$name] = $definition['label'] ?? $name;

            if (isset($definition['example'])) {
                $this->examples[$name] = $definition['example'];
            }
        }
    }

    /**
     * @return array<string, string>
     */
    public function all(): array
    {
        return $this->events;
    }

    public function has(string $name): bool
    {
        return array_key_exists($name, $this->events);
    }

    /**
     * The events "send test" can send an example of.
     *
     * @return list<string>
     */
    public function withExample(): array
    {
        return array_keys($this->examples);
    }

    /**
     * @return array<string, mixed>
     */
    public function example(string $name, WebhookEndpoint $endpoint): array
    {
        $example = $this->examples[$name] ?? [];
        $data    = $example instanceof Closure ? $example($endpoint) : $example;

        if (! is_array($data)) {
            throw new UnexpectedValueException("The example of the webhook event [{$name}] must be an array; it gave ".get_debug_type($data).'.');
        }

        return $data;
    }
}
