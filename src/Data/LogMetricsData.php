<?php

declare(strict_types=1);

namespace Happones\Kinetix\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A log feed measured over a period that ends now.
 */
#[TypeScript]
class LogMetricsData extends Data
{
    /**
     * @param array<int, LogMetricsPointData> $points oldest first, empty bars included
     */
    public function __construct(
        /** `hour`, `day`, `week` or `month`. */
        public string $range,
        public string $from,
        public string $to,
        public int $total,
        public int $failed,
        /** Null when no call kept its duration. */
        public ?int $medianMs,
        public ?int $p95Ms,
        public array $points,
    ) {}
}
