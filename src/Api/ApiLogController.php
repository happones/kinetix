<?php

declare(strict_types=1);

namespace Happones\Kinetix\Api;

use Happones\Kinetix\Data\ApiLogData;
use Happones\Kinetix\Query\KinetixQuery;
use Happones\Kinetix\Query\SearchTerm;
use Happones\Kinetix\Support\LogFilters;
use Happones\Kinetix\Support\LogMetrics;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Read-only feed of logged API requests for the integration-logs viewer,
 * gated by `viewKinetixApiLogs` (local-only by default — define the gate).
 */
class ApiLogController
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewKinetixApiLogs');

        LogFilters::validate($request, [
            'method' => ['nullable', 'string', 'alpha', 'max:10'],
            'token'  => ['nullable', 'string', 'regex:/^'.LogFilters::ID.'$/'],
        ]);

        $query = ApiLog::query()->forCurrentTeam()->latest('created_at')->latest('id');

        LogFilters::apply($query, $request, 'status');

        if (($method = (string) $request->query('method')) !== '') {
            $query->where('method', strtoupper($method));
        }

        if (($token = (string) $request->query('token')) !== '') {
            $query->where('token_id', $token);
        }

        // Status band filter: success (2xx/3xx) vs failed (4xx/5xx).
        if ($request->query('result') === 'success') {
            $query->where('status', '<', 400);
        } elseif ($request->query('result') === 'failed') {
            $query->where('status', '>=', 400);
        }

        if (($search = SearchTerm::from($request->query('search'))) !== '') {
            KinetixQuery::search($query, $search, [
                'path',
                'token_name',
                ...(ApiLog::storesUserAgent() ? ['user_agent'] : []),
                ...(ApiLog::storesRequestDetails() ? ['request_id'] : []),
            ]);
        }

        $paginator = $query->paginate(15);

        return response()->json([
            'data' => $paginator->getCollection()
                ->map(static fn (ApiLog $log): ApiLogData => ApiLogData::fromModel($log))
                ->values(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'total'        => $paginator->total(),
            ],
        ]);
    }

    /** The feed in numbers over `?range=hour|day|week|month` (default `day`). */
    public function metrics(Request $request): JsonResponse
    {
        Gate::authorize('viewKinetixApiLogs');

        return response()->json(LogMetrics::read($request, ApiLog::query()->forCurrentTeam(), 'status >= 400', 'duration_ms'));
    }

    public function show(Request $request): JsonResponse
    {
        Gate::authorize('viewKinetixApiLogs');

        $log = ApiLog::query()->forCurrentTeam()->whereKey($request->route('log'))->firstOrFail();

        return response()->json(ApiLogData::fromModel($log));
    }
}
