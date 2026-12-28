<?php

declare(strict_types=1);

namespace Happones\Kinetix\Api;

use Happones\Kinetix\Support\Concerns\ScopedToTeam;
use Happones\Kinetix\Support\OptionalColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One logged API request (see the `kinetix.api-log` middleware). Append-only:
 * no updated_at, pruned by `kinetix:api-logs:prune`.
 *
 * @property int                       $id
 * @property int|string|null           $team_id
 * @property int|null                  $user_id
 * @property int|null                  $token_id
 * @property string|null               $token_name
 * @property string                    $method
 * @property string                    $path
 * @property int                       $status
 * @property int|null                  $duration_ms
 * @property string|null               $ip
 * @property string|null               $user_agent
 * @property array<string, mixed>|null $request_body
 * @property string|null               $response_body
 * @property string|null               $request_id
 * @property array<string, mixed>|null $query_params
 * @property array<string, mixed>|null $request_headers
 * @property Carbon|null               $created_at
 */
class ApiLog extends Model
{
    use ScopedToTeam;

    public static function kinetixTeamModule(): string
    {
        return 'api_logs';
    }

    public const UPDATED_AT = null;

    protected $table = 'kinetix_api_logs';

    protected $guarded = [];

    protected $casts = [
        'request_body'    => 'array',
        'query_params'    => 'array',
        'request_headers' => 'array',
        'created_at'      => 'datetime',
    ];

    /**
     * Whether `user_agent` can be written and searched: see
     * {@see OptionalColumns}.
     */
    public static function storesUserAgent(): bool
    {
        return OptionalColumns::has(self::class, 'user_agent');
    }

    /** Whether the request's id, query and headers can be written. */
    public static function storesRequestDetails(): bool
    {
        return OptionalColumns::has(self::class, 'request_id');
    }

    /** Forget the memoized column checks (tests). */
    public static function flush(): void
    {
        OptionalColumns::flush();
    }
}
