<?php

declare(strict_types=1);

namespace Happones\Kinetix\Webhooks;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use Happones\Kinetix\Support\BlockedOutboundUrl;
use Happones\Kinetix\Support\OutboundHttp;
use Spatie\WebhookServer\CallWebhookJob;

/**
 * The spatie/laravel-webhook-server delivery job Kinetix dispatches: the same
 * call, but the URL is validated again when the job runs (not only when it was
 * queued), the connection is pinned to the validated address, and redirects
 * are never followed.
 *
 * Both majors of the package are guarded: v3 builds its Guzzle client in
 * {@see getClient()}, v4 sends through Laravel's HTTP client with the options
 * of {@see requestOptions()}.
 *
 * Extension point: to customise spatie deliveries, point
 * `webhook-server.webhook_job` at a subclass of THIS class (a plain
 * `CallWebhookJob` subclass is replaced by this one). Override what you need,
 * but keep the guard: an override of `getClient()` or `requestOptions()` calls
 * the parent's, or keeps its `allow_redirects => false` and CURLOPT_RESOLVE pin.
 */
class KinetixCallWebhookJob extends CallWebhookJob
{
    /**
     * The Guzzle client spatie/laravel-webhook-server v3 sends with.
     */
    protected function getClient(): ClientInterface
    {
        return new Client($this->guardedOptions());
    }

    /**
     * The Guzzle options spatie/laravel-webhook-server v4 sends with: its own,
     * then the guard's, which win.
     *
     * @return array<string, mixed>
     */
    protected function requestOptions(): array
    {
        return [...parent::requestOptions(), ...$this->guardedOptions()];
    }

    /**
     * No redirects, and the connection pinned to the address the URL was
     * validated against just now.
     *
     *
     * @throws BlockedOutboundUrl When the URL now points somewhere private
     *
     * @return array<string, mixed>
     */
    private function guardedOptions(): array
    {
        $target = WebhookUrlGuard::target((string) $this->webhookUrl);

        if ($target === null) {
            throw BlockedOutboundUrl::for((string) $this->webhookUrl);
        }

        $pin = OutboundHttp::pin($target);

        return array_filter([
            'allow_redirects' => false,
            'curl'            => $pin === null ? null : [CURLOPT_RESOLVE => [$pin]],
        ], static fn (mixed $option): bool => $option !== null);
    }
}
