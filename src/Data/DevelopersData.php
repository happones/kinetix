<?php

declare(strict_types=1);

namespace Happones\Kinetix\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the signed-in user may open on the developers screen.
 */
#[TypeScript]
class DevelopersData extends Data
{
    public function __construct(
        public bool $tokens,
        public bool $webhooks,
        public bool $apiLogs,
        /** The API reference of the Docs module, when one is configured. */
        public ?string $referenceUrl = null,
        /** The log of providers' calls to the team's messaging lines. */
        public bool $channels = false,
    ) {}
}
