<?php

declare(strict_types=1);

namespace Happones\Kinetix\Data;

use Happones\Kinetix\Api\ApiLog;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class ApiLogData extends Data
{
    /**
     * @param array<string, mixed>|null $requestBody
     */
    public function __construct(
        public int|string|null $id,
        public string $method,
        public string $path,
        public int $status,
        public ?int $durationMs,
        public ?string $tokenName,
        public ?string $ip,
        public ?array $requestBody,
        public ?string $responseBody,
        public ?string $createdAt,
        public ?string $userAgent = null,
        public int|string|null $tokenId = null,
        public ?string $requestId = null,
        /** @var array<array-key, mixed>|null The query string, when `api_logs.log_query` is on. */
        public ?array $query = null,
        /** @var array<string, mixed>|null The headers listed in `api_logs.log_headers`. */
        public ?array $requestHeaders = null,
    ) {}

    public static function fromModel(ApiLog $log): self
    {
        // Absent until the app migrates: a strict model throws on them.
        $detailed = array_key_exists('request_id', $log->getAttributes());

        return new self(
            $log->getKey(),
            $log->method,
            $log->path,
            $log->status,
            $log->duration_ms,
            $log->token_name,
            $log->ip,
            $log->request_body,
            $log->response_body,
            $log->created_at?->toIso8601String(),
            // Absent until the app migrates: a strict model throws on it.
            $log->getAttributes()['user_agent'] ?? null,
            $log->token_id,
            ...($detailed ? [$log->request_id, $log->query_params, $log->request_headers] : []),
        );
    }
}
