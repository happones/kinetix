<?php

declare(strict_types=1);

namespace Happones\Kinetix\Channels;

use Happones\Kinetix\Support\LoggedPayload;
use Happones\Kinetix\Support\OptionalColumns;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\RecordNotFoundException;
use Illuminate\Database\RecordsNotFoundException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * What became of one call a provider made to a line's webhook
 * (`channels.webhook_log`). It belongs to the line's team through the line.
 * What was in it are the team's customers' messages, so only the counts are
 * kept unless `log_payload` is on. Append-only, pruned by
 * `kinetix:channel-webhooks:prune`.
 *
 * @property int|string                $id
 * @property int|string                $channel_id
 * @property string|null               $event
 * @property string                    $outcome
 * @property int                       $status_code
 * @property int|null                  $duration_ms
 * @property int                       $messages
 * @property string|null               $error
 * @property array<string, mixed>|null $payload
 * @property Carbon|null               $created_at
 */
class ChannelWebhookLog extends Model
{
    public const PROCESSED = 'processed';

    /** Authentic, but nothing in it is of use to Kinetix. */
    public const IGNORED = 'ignored';

    /** Without the line's secret, or for a provider that is off. */
    public const REJECTED = 'rejected';

    /** Reading it, or a listener, threw. */
    public const FAILED = 'failed';

    /** Rejected calls kept per line and minute: anyone can send them. */
    private const REJECTED_PER_MINUTE = 10;

    public const UPDATED_AT = null;

    protected $table = 'kinetix_channel_webhook_logs';

    protected $guarded = [];

    protected $casts = [
        'payload'    => 'array',
        'created_at' => 'datetime',
    ];

    public static function enabled(): bool
    {
        return config('kinetix.channels.enabled', false) && config('kinetix.channels.webhook_log.enabled', false);
    }

    /** Whether its table is there: an app can turn the log on before it migrates. */
    public static function migrated(): bool
    {
        return OptionalColumns::has(self::class, 'id');
    }

    /**
     * @return BelongsTo<Channel, $this>
     */
    public function channel(): BelongsTo
    {
        return $this->belongsTo(Channel::class, 'channel_id');
    }

    /**
     * Keep one call. Never throws: the log must not make a provider send the
     * call again.
     */
    public static function record(
        Channel $line,
        Request $request,
        string $outcome,
        float $startedAt,
        ?string $event = null,
        ?WebhookResult $result = null,
        ?Throwable $error = null,
    ): void {
        if (! self::enabled()) {
            return;
        }

        try {
            $rejected = $outcome === self::REJECTED;

            if ($rejected && ! RateLimiter::attempt("kinetix-channel-webhook-rejected:{$line->getKey()}", self::REJECTED_PER_MINUTE, static fn (): bool => true)) {
                return;
            }

            self::create([
                'channel_id'  => $line->getKey(),
                'event'       => $event === null || $event === '' ? null : mb_substr(mb_scrub($event, 'UTF-8'), 0, 100, 'UTF-8'),
                'outcome'     => $outcome,
                'status_code' => match (true) {
                    $rejected       => 401,
                    $error !== null => self::statusOf($error),
                    default         => 200,
                },
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                'messages'    => $result === null ? 0 : count($result->messages) + count($result->sent),
                // The class only: a message can quote the customer's text.
                'error'   => $error === null ? null : mb_substr($error::class, 0, 255),
                'payload' => ! $rejected && config('kinetix.channels.webhook_log.log_payload', false)
                    ? LoggedPayload::from($request->all(), (int) config('kinetix.channels.webhook_log.body_limit', 10240))
                    : null,
            ]);
        } catch (Throwable) {
            // The table may not be there yet: `kinetix:doctor` says so.
        }
    }

    /** The status Laravel answers an exception with, which is what the provider got. */
    private static function statusOf(Throwable $error): int
    {
        return match (true) {
            $error instanceof HttpExceptionInterface                                              => $error->getStatusCode(),
            $error instanceof HttpResponseException                                               => $error->getResponse()->getStatusCode(),
            $error instanceof ValidationException                                                 => $error->status,
            $error instanceof AuthorizationException                                              => $error->status() ?? 403,
            $error instanceof AuthenticationException                                             => 401,
            $error instanceof RecordsNotFoundException, $error instanceof RecordNotFoundException => 404,
            default                                                                               => 500,
        };
    }
}
