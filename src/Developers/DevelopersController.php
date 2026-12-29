<?php

declare(strict_types=1);

namespace Happones\Kinetix\Developers;

use Happones\Kinetix\Channels\ChannelWebhookLog;
use Happones\Kinetix\Data\DevelopersData;
use Happones\Kinetix\Docs\DocsManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Exceptions\UrlGenerationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

/**
 * Tells the developers screen which sections to show: the modules that are on
 * and that the user may open in the current team. Presentation only — each
 * module's own endpoints authorize again.
 */
class DevelopersController
{
    public function index(): JsonResponse
    {
        return response()->json(new DevelopersData(
            tokens: (bool) config('kinetix.tokens.enabled', false),
            webhooks: config('kinetix.webhooks.enabled', false) && Gate::allows('webhooks.manage'),
            apiLogs: config('kinetix.api_logs.enabled', false)  && Gate::allows('viewKinetixApiLogs'),
            channels: $this->readsChannels(),
            referenceUrl: $this->referenceUrl(),
        ));
    }

    /** The first API reference of the Docs module the user may open. */
    private function referenceUrl(): ?string
    {
        $route = config('kinetix.docs.routes.name', 'docs.').'section';

        if (! config('kinetix.docs.enabled', false) || ! Route::has($route)) {
            return null;
        }

        $docs    = app(DocsManager::class);
        $section = Arr::first(array_keys($docs->openApiSections()), static fn (string $key): bool => $docs->readable($key));

        if ($section === null) {
            return null;
        }

        try {
            return route($route, ['section' => $section]);
        } catch (UrlGenerationException) {
            // A docs domain with parameters of the app's own.
            return null;
        }
    }

    private function readsChannels(): bool
    {
        return ChannelWebhookLog::enabled() && Gate::allows('channels.manage');
    }
}
