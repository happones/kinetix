<?php

declare(strict_types=1);

namespace Happones\Kinetix\Channels;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

/**
 * Where providers call a line: `POST {prefix}/channels/webhook/{public_id}`.
 * Outside the web middleware (no session, no CSRF), so it's authenticated by
 * the line's own secret, which each driver checks in its provider's header.
 */
class ChannelWebhookController
{
    public function __invoke(Request $request, ChannelManager $manager): JsonResponse
    {
        $startedAt = microtime(true);
        $line      = Channel::query()->where('public_id', (string) $request->route('channel'))->first();

        // The same answer for an unknown line and a wrong secret: nothing to
        // learn by probing.
        if ($line === null || ! $manager->has($line->provider) || ! $manager->for($line)->verifyWebhook($line, $request)) {
            if ($line !== null) {
                ChannelWebhookLog::record($line, $request, ChannelWebhookLog::REJECTED, $startedAt);
            }

            return response()->json(['status' => 'unauthorized'], 401);
        }

        $driver = $manager->for($line);
        $event  = $driver instanceof NamesWebhookEvents && ChannelWebhookLog::enabled()
            ? rescue(static fn (): ?string => $driver->webhookEvent($request))
            : null;

        try {
            $result = $driver->parseWebhook($line, $request);
            $manager->apply($line, $result);
        } catch (Throwable $error) {
            ChannelWebhookLog::record($line, $request, ChannelWebhookLog::FAILED, $startedAt, $event, error: $error);

            // Providers rarely ask for JSON, and Laravel would answer a failed
            // validation with a redirect to the previous page.
            $request->headers->set('Accept', 'application/json');

            throw $error;
        }

        ChannelWebhookLog::record($line, $request, $result->isEmpty() ? ChannelWebhookLog::IGNORED : ChannelWebhookLog::PROCESSED, $startedAt, $event, $result);

        return response()->json(['status' => 'ok']);
    }
}
