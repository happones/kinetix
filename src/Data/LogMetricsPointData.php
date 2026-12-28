<?php

declare(strict_types=1);

namespace Happones\Kinetix\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One bar of {@see LogMetricsData}: the calls from `at` until the next bar.
 */
#[TypeScript]
class LogMetricsPointData extends Data
{
    public function __construct(
        public string $at,
        public int $total,
        public int $failed,
    ) {}
}
