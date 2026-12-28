<?php

declare(strict_types=1);

namespace Happones\Kinetix\Support;

use Happones\Kinetix\Data\LogMetricsData;
use Happones\Kinetix\Data\LogMetricsPointData;
use Happones\Kinetix\Query\QueryBudget;
use Happones\Kinetix\Query\QueryBudgetExceeded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * How many calls a log feed holds in a period, how many failed and how long
 * they took. The caller passes the query already limited to what the user may
 * read (gate and team); nothing here widens it.
 *
 * Two grouped reads: one per bar, one per duration for the percentiles. The API
 * log's index covers both.
 *
 * @internal
 */
final class LogMetrics
{
    /** Each period's bars and how many seconds one spans. */
    private const RANGES = [
        'hour'  => [12, 300],
        'day'   => [24, 3600],
        'week'  => [28, 21600],
        'month' => [30, 86400],
    ];

    /** A busy log must not hold a database worker for a chart. */
    private const TIMEOUT_MS = 5000;

    /**
     * @template TModel of Model
     *
     * @param Builder<TModel>|null $query    null when the log has no table yet: all zeros
     * @param literal-string       $failed   SQL condition of a failed row
     * @param literal-string|null  $duration the milliseconds column, when there is one
     */
    public static function read(Request $request, ?Builder $query, string $failed, ?string $duration): LogMetricsData
    {
        $request->validate(['range' => ['nullable', 'string', 'in:'.implode(',', array_keys(self::RANGES))]]);

        $range = (string) ($request->query('range') ?: 'day');

        if ($query === null) {
            return self::measure(null, $range, $failed, $duration);
        }

        try {
            return QueryBudget::run(
                $query->getConnection(),
                self::TIMEOUT_MS,
                static fn (): LogMetricsData => self::measure($query, $range, $failed, $duration),
            );
        } catch (QueryBudgetExceeded) {
            abort(503, 'The log is too large to measure over this period.');
        }
    }

    /**
     * @template TModel of Model
     *
     * @param Builder<TModel>|null $query
     * @param literal-string       $failed
     * @param literal-string|null  $duration
     */
    private static function measure(?Builder $query, string $range, string $failed, ?string $duration): LogMetricsData
    {
        [$bars, $seconds] = self::RANGES[$range];

        $to     = Carbon::now();
        $from   = $to->copy()->subSeconds($bars * $seconds);
        $starts = array_map(static fn (int $bar): Carbon => $from->copy()->addSeconds($bar * $seconds), range(0, $bars - 1));

        [$rows, $median, $p95] = $query === null ? [[], null, null] : self::count($query, $starts, $to, $failed, $duration);

        $points = array_map(static fn (int $bar): LogMetricsPointData => new LogMetricsPointData(
            $starts[$bar]->toIso8601String(),
            (int) ($rows[$bar]->total ?? 0),
            (int) ($rows[$bar]->failed ?? 0),
        ), range(0, $bars - 1));

        return new LogMetricsData(
            range: $range,
            from: $from->toIso8601String(),
            to: $to->toIso8601String(),
            total: array_sum(array_column($points, 'total')),
            failed: array_sum(array_column($points, 'failed')),
            medianMs: $median,
            p95Ms: $p95,
            points: $points,
        );
    }

    /**
     * The rows of each bar, by its number, and the median and 95th percentile.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>                                        $query
     * @param  non-empty-list<Carbon>                                 $starts
     * @param  literal-string                                         $failed
     * @param  literal-string|null                                    $duration
     * @return array{0: array<int, object>, 1: int|null, 2: int|null}
     */
    private static function count(Builder $query, array $starts, Carbon $to, string $failed, ?string $duration): array
    {
        $model = $query->getModel();

        // Stored in the app's zone, to the second.
        $stored = static fn (Carbon $at): string => $model->fromDateTime($at->copy()->setTimezone((string) config('app.timezone', 'UTC')));

        $query = $query->toBase()->where('created_at', '>=', $stored($starts[0]))->where('created_at', '<=', $stored($to));

        $cases = '';
        $ends  = [];

        foreach (array_slice($starts, 1) as $bar => $end) {
            $cases .= " WHEN created_at < ? THEN {$bar}";
            $ends[] = $stored($end);
        }

        $rows = $query->clone()
            ->selectRaw('CASE'.$cases.' ELSE '.(count($starts) - 1).' END AS bar', $ends)
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw("SUM(CASE WHEN {$failed} THEN 1 ELSE 0 END) AS failed")
            ->groupBy('bar')
            ->get()
            ->keyBy(static fn (object $row): int => (int) $row->bar)
            ->all();

        [$median, $p95] = $duration === null ? [null, null] : self::percentiles($query, $duration, [0.5, 0.95]);

        return [$rows, $median, $p95];
    }

    /**
     * Nearest-rank percentiles. Rows are counted per duration instead of
     * sorted one by one: a period holds many calls but few distinct durations.
     *
     * @param  literal-string $duration
     * @param  list<float>    $shares
     * @return list<int|null>
     */
    private static function percentiles(QueryBuilder $query, string $duration, array $shares): array
    {
        $counts = $query->clone()
            ->whereNotNull($duration)
            ->groupBy($duration)
            ->selectRaw("{$duration} AS ms, COUNT(*) AS calls")
            ->pluck('calls', 'ms')
            ->map(static fn (mixed $calls): int => (int) $calls)
            ->sortKeys()
            ->all();
        $total = array_sum($counts);

        return array_map(static function (float $share) use ($counts, $total): ?int {
            $seen = 0;

            foreach ($counts as $ms => $calls) {
                $seen += $calls;

                if ($seen >= $share * $total) {
                    return $ms;
                }
            }

            return null;
        }, $shares);
    }
}
