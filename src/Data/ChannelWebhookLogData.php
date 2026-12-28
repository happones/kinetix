<?php

declare(strict_types=1);

namespace Happones\Kinetix\Data;

use Happones\Kinetix\Channels\ChannelWebhookLog;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One call a provider made to a line's webhook.
 */
#[TypeScript]
class ChannelWebhookLogData extends Data
{
    public function __construct(
        public int|string $id,
        /** The provider's name for it; null when the call was rejected or the driver doesn't say. */
        public ?string $event,
        /** `processed`, `ignored`, `rejected` or `failed`. */
        public string $outcome,
        public int $statusCode,
        public ?int $durationMs,
        /** Messages it carried, the line's own included. */
        public int $messages,
        /** The class of the exception that stopped it. */
        public ?string $error,
        /** @var array<array-key, mixed>|null When `channels.webhook_log.log_payload` is on. */
        public ?array $payload,
        public ?string $channelName,
        public ?string $provider,
        public ?string $createdAt,
    ) {}

    public static function fromModel(ChannelWebhookLog $log): self
    {
        return new self(
            id: $log->getKey(),
            event: $log->event,
            outcome: $log->outcome,
            statusCode: (int) $log->status_code,
            durationMs: $log->duration_ms === null ? null : (int) $log->duration_ms,
            messages: (int) $log->messages,
            error: $log->error,
            payload: $log->payload,
            channelName: $log->channel?->name,
            provider: $log->channel?->provider,
            createdAt: $log->created_at?->toIso8601String(),
        );
    }
}
