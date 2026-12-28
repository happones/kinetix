<?php

declare(strict_types=1);

namespace Happones\Kinetix\Webhooks;

use Happones\Kinetix\Support\BlockedOutboundUrl;
use Happones\Kinetix\Support\OutboundHttp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Delivers one event to one endpoint: re-checks SSRF, signs the body with the
 * endpoint secret (HMAC-SHA256, `X-Kinetix-Signature`), POSTs it — pinned to
 * the validated address, following redirects only up to
 * `kinetix.webhooks.follow_redirects`, each one re-checked
 * ({@see OutboundHttp}) — and logs the attempt. Non-2xx / transport errors
 * throw so the queue retries with backoff; a refused URL is logged and dropped.
 *
 * Every attempt of a delivery carries the same `X-Kinetix-Delivery` id, so the
 * receiver can tell a retry from a new event.
 */
class DispatchWebhookJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * Declared with a default, not promoted: a job queued before the upgrade
     * is restored without it.
     */
    public ?string $deliveryId = null;

    /** Seconds the last attempt took; null when nothing was sent. */
    private ?float $seconds = null;

    /**
     * @param array<string, mixed> $payload
     */
    public function __construct(
        public int|string $endpointId,
        public string $event,
        public array $payload,
    ) {
        $this->deliveryId = (string) Str::uuid();
    }

    public function tries(): int
    {
        return (int) config('kinetix.webhooks.tries', 3);
    }

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [10, 60, 300];
    }

    public function handle(): void
    {
        $endpoint = WebhookEndpoint::find($this->endpointId);

        if ($endpoint === null || ! $endpoint->active) {
            return;
        }

        $attempt = $this->attempts() > 0 ? $this->attempts() : 1;

        if (! WebhookUrlGuard::isAllowed($endpoint->url)) {
            $this->log($endpoint, null, false, $attempt, 'Blocked: URL failed SSRF validation.');

            return; // do not retry a blocked URL
        }

        $body      = (string) json_encode(['event' => $this->event, 'data' => $this->payload]);
        $signature = hash_hmac('sha256', $body, $endpoint->secret);
        $startedAt = microtime(true);

        try {
            $response = OutboundHttp::send(
                Http::timeout((int) config('kinetix.webhooks.timeout', 10))
                    ->withHeaders(array_filter([
                        'X-Kinetix-Event'     => $this->event,
                        'X-Kinetix-Signature' => $signature,
                        'X-Kinetix-Delivery'  => $this->deliveryId,
                    ], static fn (?string $value): bool => $value !== null))
                    ->withBody($body, 'application/json'),
                'POST',
                $endpoint->url,
                [],
                max(0, (int) config('kinetix.webhooks.follow_redirects', 0)),
            );
        } catch (BlockedOutboundUrl $e) {
            $this->log($endpoint, null, false, $attempt, $e->getMessage());

            return; // do not retry a blocked URL
        } catch (\Throwable $e) {
            $this->seconds = microtime(true) - $startedAt;
            $this->log($endpoint, null, false, $attempt, Str::limit($e->getMessage(), 1000));

            throw $e; // retry
        }

        $this->seconds = microtime(true) - $startedAt;

        $this->log($endpoint, $response->status(), $response->successful(), $attempt, Str::limit($response->body(), (int) config('kinetix.webhooks.response_limit', 1000)));

        if (! $response->successful()) {
            throw new RuntimeException("Webhook delivery to endpoint {$endpoint->getKey()} returned {$response->status()}.");
        }
    }

    protected function log(WebhookEndpoint $endpoint, ?int $status, bool $success, int $attempt, ?string $response): void
    {
        WebhookLog::create([
            'webhook_endpoint_id' => $endpoint->getKey(),
            'event'               => $this->event,
            'payload'             => config('kinetix.webhooks.log_payloads', true) ? $this->payload : null,
            'status_code'         => $status,
            'success'             => $success,
            'attempt'             => $attempt,
            'response'            => $response,
            ...WebhookLog::deliveryAttributes($this->deliveryId, $this->seconds),
        ]);
    }
}
