<?php

declare(strict_types=1);

namespace Happones\Kinetix\Channels;

use Illuminate\Http\Request;

/**
 * A driver that can tell which of its provider's events a webhook call is
 * (`messages.upsert`, `callback_query`), for the webhook log. Called only
 * after the call was verified.
 */
interface NamesWebhookEvents
{
    public function webhookEvent(Request $request): ?string;
}
