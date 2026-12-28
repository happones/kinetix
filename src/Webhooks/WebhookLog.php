<?php

declare(strict_types=1);

namespace Happones\Kinetix\Webhooks;

use Happones\Kinetix\Support\OptionalColumns;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;

/**
 * One delivery attempt of a webhook event to an endpoint.
 *
 * @property int|string                $id
 * @property int|string                $webhook_endpoint_id
 * @property string                    $event
 * @property array<string, mixed>|null $payload
 * @property int|null                  $status_code
 * @property bool                      $success
 * @property int                       $attempt
 * @property string|null               $response
 * @property string|null               $delivery_id
 * @property int|null                  $duration_ms
 * @property Carbon|null               $created_at
 */
class WebhookLog extends Model
{
    protected $table = 'kinetix_webhook_logs';

    protected $guarded = [];

    /**
     * @return BelongsTo<WebhookEndpoint, $this>
     */
    public function endpoint(): BelongsTo
    {
        return $this->belongsTo(WebhookEndpoint::class, 'webhook_endpoint_id');
    }

    /** Whether the delivery and the duration of an attempt can be written. */
    public static function storesDeliveries(): bool
    {
        return OptionalColumns::has(self::class, 'delivery_id');
    }

    /**
     * The delivery an attempt belongs to and how long it took, as columns;
     * nothing until the app migrates.
     *
     * @return array<string, int|string|null>
     */
    public static function deliveryAttributes(?string $deliveryId, ?float $seconds): array
    {
        return self::storesDeliveries() ? [
            'delivery_id' => $deliveryId,
            'duration_ms' => $seconds === null ? null : (int) round($seconds * 1000),
        ] : [];
    }

    /**
     * One row per delivery: its latest attempt. Attempts logged before
     * deliveries had an id each stand on their own.
     *
     * @param Builder<self> $query
     */
    public function scopeLatestAttempts(Builder $query): void
    {
        if (! self::storesDeliveries()) {
            return;
        }

        $table = $this->getTable();

        $query->whereNotExists(static function (QueryBuilder $later) use ($table): void {
            $later->selectRaw('1')
                ->from("{$table} as later")
                ->whereColumn('later.delivery_id', "{$table}.delivery_id")
                ->whereColumn('later.webhook_endpoint_id', "{$table}.webhook_endpoint_id")
                ->whereColumn('later.id', '>', "{$table}.id");
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'success' => 'boolean',
        ];
    }
}
