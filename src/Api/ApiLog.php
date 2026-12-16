<?php

declare(strict_types=1);

namespace Happones\Kinetix\Api;

use Happones\Kinetix\Support\Concerns\ScopedToTeam;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Throwable;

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
        'request_body' => 'array',
        'created_at'   => 'datetime',
    ];

    /** Whether the table has its `user_agent` column, once it was found. */
    private static bool $hasUserAgent = false;

    /**
     * Whether `user_agent` can be written and searched. An app can upgrade
     * before it migrates: naming the missing column would fail every insert,
     * and the logger swallows its errors, so the log would stop in silence.
     * Only a "yes" is remembered: a long-lived worker sees the column as soon
     * as the migration has run.
     */
    public static function storesUserAgent(): bool
    {
        if (self::$hasUserAgent) {
            return true;
        }

        try {
            $log = new self;

            return self::$hasUserAgent = Schema::connection($log->getConnectionName())
                ->hasColumn($log->getTable(), 'user_agent');
        } catch (Throwable) {
            return false;
        }
    }

    /** Forget the memoized column check (tests). */
    public static function flush(): void
    {
        self::$hasUserAgent = false;
    }
}
