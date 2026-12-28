<?php

declare(strict_types=1);

namespace Happones\Kinetix\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * The filters every integration log feed shares: an HTTP status (`404`) or
 * class of them (`4xx`), and a period of instants. A malformed value is a 422,
 * never ignored: a feed that silently drops a filter reads as "no matches".
 *
 * @internal
 */
final class LogFilters
{
    /** An id in a route or a filter: digits that fit a signed 64-bit integer. */
    public const ID = '[0-9]{1,18}';

    /**
     * @param array<string, list<string>> $rules the feed's own filters
     */
    public static function validate(Request $request, array $rules = []): void
    {
        $request->validate([
            'status' => ['nullable', 'string', 'regex:/^[1-5](xx|[0-9]{2})$/'],
            'from'   => ['nullable', 'string', 'date'],
            'to'     => ['nullable', 'string', 'date'],
            ...$rules,
        ]);
    }

    /**
     * @template TModel of Model
     *
     * @param Builder<TModel> $query
     */
    public static function apply(Builder $query, Request $request, string $statusColumn): void
    {
        $status = $request->query('status');

        if (is_string($status) && $status !== '') {
            if (str_ends_with($status, 'xx')) {
                $class = (int) $status[0] * 100;
                $query->whereBetween($statusColumn, [$class, $class + 99]);
            } else {
                $query->where($statusColumn, (int) $status);
            }
        }

        foreach (['from' => '>=', 'to' => '<='] as $key => $operator) {
            $value = $request->query($key);

            if (is_string($value) && $value !== '') {
                // Stored in the app's zone: an instant from the browser isn't.
                $query->where('created_at', $operator, Carbon::parse($value)->setTimezone((string) config('app.timezone', 'UTC')));
            }
        }
    }
}
