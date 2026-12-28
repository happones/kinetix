<?php

declare(strict_types=1);

namespace Happones\Kinetix\Channels;

use Happones\Kinetix\Data\ChannelWebhookLogData;
use Happones\Kinetix\Query\KinetixQuery;
use Happones\Kinetix\Query\SearchTerm;
use Happones\Kinetix\Support\KinetixTeams;
use Happones\Kinetix\Support\LogFilters;
use Happones\Kinetix\Support\LogMetrics;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * The calls providers made to the team's lines, gated by `channels.manage`
 * and limited to the lines the user sees in the line manager.
 */
class ChannelWebhookLogController
{
    /** Newest first. Filters: `?result=`, `?search=` (event / line), `?status=`, `?from=`, `?to=`. */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('channels.manage');

        LogFilters::validate($request);

        if (! ChannelWebhookLog::migrated()) {
            return response()->json([
                'data'       => [],
                'pagination' => ['current_page' => 1, 'last_page' => 1, 'total' => 0],
            ]);
        }

        $query = $this->scoped()->with('channel')->latest('created_at')->latest('id');

        LogFilters::apply($query, $request, 'status_code');

        if ($request->query('result') === 'success') {
            $query->where('status_code', '<', 400);
        } elseif ($request->query('result') === 'failed') {
            $query->where('status_code', '>=', 400);
        }

        if (($search = SearchTerm::from($request->query('search'))) !== '') {
            KinetixQuery::search($query, $search, ['event', 'channel.name']);
        }

        $paginator = $query->paginate(15);

        return response()->json([
            'data' => $paginator->getCollection()
                ->map(static fn (ChannelWebhookLog $log): ChannelWebhookLogData => ChannelWebhookLogData::fromModel($log))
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
        Gate::authorize('channels.manage');

        return response()->json(LogMetrics::read(
            $request,
            ChannelWebhookLog::migrated() ? $this->scoped() : null,
            'status_code >= 400',
            'duration_ms',
        ));
    }

    public function show(Request $request): JsonResponse
    {
        Gate::authorize('channels.manage');

        abort_unless(ChannelWebhookLog::migrated(), 404);

        return response()->json(ChannelWebhookLogData::fromModel(
            $this->scoped()->with('channel')->whereKey($request->route('log'))->firstOrFail(),
        ));
    }

    /**
     * @return Builder<ChannelWebhookLog>
     */
    protected function scoped(): Builder
    {
        return ChannelWebhookLog::query()->whereIn('channel_id', Channel::query()
            ->where('team_id', KinetixTeams::keyFor('channels'))
            ->visibleTo(auth()->user())
            ->select('id'));
    }
}
