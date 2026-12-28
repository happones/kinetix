<?php

declare(strict_types=1);

namespace Happones\Kinetix\Api\Middleware;

use Closure;
use Happones\Kinetix\Api\ApiLog;
use Happones\Kinetix\Support\KinetixTeams;
use Happones\Kinetix\Support\SensitiveKeys;
use Happones\Kinetix\Tokens\KinetixTokens;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Logs API requests to `kinetix_api_logs` — apply the `kinetix.api-log` alias
 * to your API routes/group. The row is written in terminate() (after the
 * response is sent) so logging adds no request latency; bodies are captured
 * only when enabled and always truncated. Secret-looking keys are redacted
 * at any depth of the request body and of a JSON response body
 * ({@see SensitiveKeys}); other response bodies are stored as they are.
 *
 *     Route::middleware(['auth:sanctum', 'kinetix.api-log'])->prefix('api/v1')->group(…);
 */
class LogApiRequest
{
    /** A JSON response larger than this is not decoded to redact it. */
    private const MAX_REDACTABLE_BYTES = 1_048_576;

    /** What such a response is stored as: no raw prefix is kept. */
    private const TOO_LARGE = '[omitted: too large to redact]';

    /** The width of the `user_agent` column, in characters. */
    private const MAX_USER_AGENT = 512;

    public function handle(Request $request, Closure $next): Response
    {
        // Stored on the request: Laravel resolves a FRESH middleware instance
        // for terminate(), so instance state would not survive.
        $request->attributes->set('kinetix_api_log_started_at', microtime(true));

        $response = $next($request);

        $this->identify($request, $response);

        return $response;
    }

    public function terminate(Request $request, Response $response): void
    {
        if (! config('kinetix.api_logs.enabled', false)) {
            return;
        }

        try {
            ApiLog::query()->create([
                ...$this->teamAttributes($request),
                'user_id'     => $request->user()?->getAuthIdentifier(),
                'token_id'    => $this->tokenId($request),
                'token_name'  => $this->tokenName($request),
                'method'      => $request->getMethod(),
                'path'        => '/'.ltrim($request->path(), '/'),
                'status'      => $response->getStatusCode(),
                'duration_ms' => is_float($startedAt = $request->attributes->get('kinetix_api_log_started_at'))
                    ? (int) round((microtime(true) - $startedAt) * 1000)
                    : null,
                'ip' => $request->ip(),
                ...$this->userAgentAttributes($request),
                'request_body'  => $this->requestBody($request),
                'response_body' => $this->responseBody($response),
                ...$this->requestDetails($request),
                'created_at' => now(),
            ]);
        } catch (Throwable) {
            // Logging must never break the API response path.
        }
    }

    /**
     * The team the request belongs to: the token's own team when it has one (it
     * is what the request acted on), else what the request resolves to. An API
     * route rarely carries a `{current_team}` segment, so the fallback is the
     * token holder's currentTeam. The `kinetix.token-team` pin is already gone
     * by terminate(), hence the token is read again here.
     *
     * @return array<string, int|string|null>
     */
    protected function teamAttributes(Request $request): array
    {
        if (! KinetixTeams::enabledFor(ApiLog::kinetixTeamModule())) {
            return [];
        }

        $user  = $request->user();
        $token = $user !== null && method_exists($user, 'currentAccessToken') ? $user->currentAccessToken() : null;
        $team  = $token instanceof Model ? KinetixTokens::teamOf($token) : null;

        return $team === null ? ApiLog::teamAttributes() : ['team_id' => $team];
    }

    /**
     * The client's User-Agent. A header is whatever the client sends, so bytes
     * that aren't UTF-8 are replaced: a strict database would refuse the row,
     * and a caller could keep its requests out of the log that way.
     *
     * @return array<string, string|null>
     */
    protected function userAgentAttributes(Request $request): array
    {
        if (! config('kinetix.api_logs.log_user_agent', true) || ! ApiLog::storesUserAgent()) {
            return [];
        }

        $agent = trim(str_replace("\0", '', mb_scrub((string) $request->userAgent(), 'UTF-8')));

        return ['user_agent' => $agent === '' ? null : mb_substr($agent, 0, self::MAX_USER_AGENT, 'UTF-8')];
    }

    /**
     * Give the request an id and send it back, so a client can quote the call
     * it is asking about: the id the app already put on the response, else a
     * well-formed one the request came with (a proxy's), else a new one.
     */
    private function identify(Request $request, Response $response): void
    {
        $header = config('kinetix.api_logs.request_id_header', 'X-Request-Id');

        if (! config('kinetix.api_logs.enabled', false)
            || ! is_string($header) || preg_match('/^[A-Za-z0-9-]+$/', $header) !== 1) {
            return;
        }

        $id = null;

        foreach ([$response->headers->get($header), $request->headers->get($header)] as $given) {
            if (is_string($given) && preg_match('/^[A-Za-z0-9._:-]{1,64}$/D', $given) === 1) {
                $id = $given;

                break;
            }
        }

        $id ??= (string) Str::uuid();

        $request->attributes->set('kinetix_api_log_request_id', $id);

        if (! $response->headers->has($header)) {
            $response->headers->set($header, $id);
        }
    }

    /**
     * The request's id, its query string (`log_query`) and the headers listed
     * in `log_headers`. A name that looks like a secret is redacted, even one
     * the app listed.
     *
     * @return array<string, mixed>
     */
    private function requestDetails(Request $request): array
    {
        if (! ApiLog::storesRequestDetails()) {
            return [];
        }

        $query = config('kinetix.api_logs.log_query', false)
            ? $this->storable($request->query->all())
            : null;

        $headers = [];

        foreach ((array) config('kinetix.api_logs.log_headers', []) as $name) {
            if (is_string($name) && $name !== '' && ($value = $request->headers->get($name)) !== null) {
                $headers[strtolower($name)] = $value;
            }
        }

        return [
            'request_id'      => $request->attributes->get('kinetix_api_log_request_id'),
            'query_params'    => $query,
            'request_headers' => $this->storable($headers),
        ];
    }

    protected function tokenId(Request $request): int|string|null
    {
        $user = $request->user();

        if ($user === null || ! method_exists($user, 'currentAccessToken')) {
            return null;
        }

        return $user->currentAccessToken()?->getKey();
    }

    protected function tokenName(Request $request): ?string
    {
        $user = $request->user();

        if ($user === null || ! method_exists($user, 'currentAccessToken')) {
            return null;
        }

        $token = $user->currentAccessToken();

        return $token !== null ? ($token->name ?? null) : null;
    }

    /**
     * The request body with every secret-looking key redacted, at any depth
     * ({@see SensitiveKeys}), before the size cap.
     *
     * @return array<string, mixed>|null
     */
    protected function requestBody(Request $request): ?array
    {
        if (! config('kinetix.api_logs.log_request_body', false)) {
            return null;
        }

        return $this->storable($request->except(['_token']));
    }

    /**
     * Client data ready for a JSON column: secret-looking keys redacted, bytes
     * that aren't UTF-8 replaced, null when empty. One past `body_limit`
     * becomes a marker.
     *
     * @param  array<array-key, mixed>      $data
     * @return array<array-key, mixed>|null
     */
    private function storable(array $data): ?array
    {
        if ($data === []) {
            return null;
        }

        $data = $this->scrub(SensitiveKeys::redact($data, $this->extraRedactions()));

        return strlen((string) json_encode($data)) > (int) config('kinetix.api_logs.body_limit', 10240)
            ? ['_truncated' => true]
            : $data;
    }

    /**
     * Without this, one such byte makes the whole row fail, and a caller could
     * keep its requests out of the log that way.
     *
     * @param  array<array-key, mixed> $data
     * @return array<array-key, mixed>
     */
    private function scrub(array $data): array
    {
        $clean = [];

        foreach ($data as $key => $value) {
            $clean[is_string($key) ? mb_scrub($key, 'UTF-8') : $key] = match (true) {
                is_string($value) => mb_scrub($value, 'UTF-8'),
                is_array($value)  => $this->scrub($value),
                default           => $value,
            };
        }

        return $clean;
    }

    /**
     * The response body: a JSON one with its secret-looking keys redacted
     * BEFORE it is cut to the size cap, so the cut never exposes a secret
     * the redaction would have hidden. A JSON body too large to decode is
     * stored as a marker; any other body as it is (truncated).
     */
    protected function responseBody(Response $response): ?string
    {
        if (! config('kinetix.api_logs.log_response_body', false)) {
            return null;
        }

        $content = (string) $response->getContent();

        if ($content === '') {
            return null;
        }

        if ($this->looksLikeJson($response, $content)) {
            if (strlen($content) > self::MAX_REDACTABLE_BYTES) {
                return self::TOO_LARGE;
            }

            $decoded = json_decode($content, true);

            if (is_array($decoded)) {
                $content = (string) json_encode(
                    SensitiveKeys::redact($decoded, $this->extraRedactions()),
                    JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE,
                );
            }
        }

        $limit = (int) config('kinetix.api_logs.body_limit', 10240);

        return strlen($content) > $limit ? substr($content, 0, $limit).'…' : $content;
    }

    /** Whether the response is JSON: by its Content-Type, or by its first character. */
    private function looksLikeJson(Response $response, string $content): bool
    {
        if (str_contains(strtolower((string) $response->headers->get('Content-Type', '')), 'json')) {
            return true;
        }

        $first = ltrim($content)[0] ?? '';

        return $first === '{' || $first === '[';
    }

    /**
     * The host's `api_logs.redact` additions, lower-cased.
     *
     * @return list<string>
     */
    private function extraRedactions(): array
    {
        return array_values(array_map(
            static fn (mixed $key): string => strtolower((string) $key),
            array_filter((array) config('kinetix.api_logs.redact', []), is_scalar(...)),
        ));
    }
}
