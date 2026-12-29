<?php

declare(strict_types=1);

namespace Happones\Kinetix\Webhooks;

use Happones\Kinetix\Data\WebhookEndpointData;
use Happones\Kinetix\Data\WebhookLogData;
use Happones\Kinetix\Query\KinetixQuery;
use Happones\Kinetix\Query\SearchTerm;
use Happones\Kinetix\Support\KinetixTeams;
use Happones\Kinetix\Support\LogFilters;
use Happones\Kinetix\Support\LogMetrics;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Customer-facing webhook management, gated by `webhooks.manage`. Endpoints are
 * team-scoped; secrets are only ever returned at creation / rotation; URLs are
 * SSRF-validated before they're stored.
 */
class WebhookController
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('webhooks.manage');

        return response()->json([
            'endpoints' => $this->scopedEndpoints()
                ->latest()
                ->get()
                ->map(static fn (WebhookEndpoint $e): WebhookEndpointData => WebhookEndpointData::fromModel($e))
                ->values(),
            'events'   => app(WebhookEventRegistry::class)->all(),
            'examples' => app(WebhookEventRegistry::class)->withExample(),
            'catcher'  => $this->catcherUrl(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('webhooks.manage');

        $data   = $this->validatePayload($request);
        $secret = 'whsec_'.Str::random(40);

        $endpoint = WebhookEndpoint::create([
            'team_id' => $this->teamId(),
            'name'    => $data['name'],
            'url'     => $data['url'],
            'events'  => $data['events'],
            'active'  => $data['active'] ?? true,
            'secret'  => $secret,
        ]);

        // The secret is shown exactly once.
        return response()->json([
            'endpoint' => WebhookEndpointData::fromModel($endpoint),
            'secret'   => $secret,
        ], 201);
    }

    public function update(Request $request): JsonResponse
    {
        Gate::authorize('webhooks.manage');

        $endpoint = $this->findEndpoint($request);
        $data     = $this->validatePayload($request);

        $endpoint->update([
            'name'   => $data['name'],
            'url'    => $data['url'],
            'events' => $data['events'],
            'active' => $data['active'] ?? $endpoint->active,
        ]);

        return response()->json(WebhookEndpointData::fromModel($endpoint));
    }

    public function destroy(Request $request): JsonResponse
    {
        Gate::authorize('webhooks.manage');

        $this->findEndpoint($request)->delete();

        return response()->json(['status' => 'success']);
    }

    public function rotate(Request $request): JsonResponse
    {
        Gate::authorize('webhooks.manage');

        $endpoint = $this->findEndpoint($request);
        $secret   = 'whsec_'.Str::random(40);

        $endpoint->update(['secret' => $secret]);

        return response()->json(['secret' => $secret]);
    }

    /**
     * Queue a test: the `kinetix.webhooks.test` one, or the example of the
     * registered event named in `event`.
     */
    public function test(Request $request, WebhookDispatcher $webhooks, WebhookEventRegistry $events): JsonResponse
    {
        Gate::authorize('webhooks.manage');

        $endpoint = $this->findEndpoint($request);

        $event = $request->validate([
            'event' => ['nullable', 'string', Rule::in($events->withExample())],
        ])['event'] ?? null;

        $event === null
            ? $webhooks->send($endpoint, WebhookTest::event(), WebhookTest::payload($endpoint), test: true)
            : $webhooks->send($endpoint, $event, $events->example($event, $endpoint), test: true);

        return response()->json(['status' => 'queued']);
    }

    public function logs(Request $request): JsonResponse
    {
        Gate::authorize('webhooks.manage');

        $endpoint  = $this->findEndpoint($request);
        $paginator = $endpoint->logs()->with('endpoint')->latest()->paginate(15);

        return response()->json([
            'data' => $paginator->getCollection()
                ->map(static fn (WebhookLog $log): WebhookLogData => WebhookLogData::fromModel($log))
                ->values(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'total'        => $paginator->total(),
            ],
        ]);
    }

    /**
     * Delivery log across ALL of the (team-scoped) endpoints — the feed behind
     * the integration-logs viewer. Filter with `?result=success|failed`,
     * `?search=` (event / endpoint name), `?endpoint=`, `?status=` and
     * `?from=` / `?to=`. `?group=delivery` keeps the latest attempt of each
     * delivery only, so a delivery that failed and then arrived isn't a failure.
     */
    public function allLogs(Request $request): JsonResponse
    {
        Gate::authorize('webhooks.manage');

        LogFilters::validate($request, [
            'endpoint' => ['nullable', 'string', 'regex:/^'.LogFilters::ID.'$/'],
            'group'    => ['nullable', 'string', 'in:delivery'],
        ]);

        $query = WebhookLog::query()
            ->with('endpoint')
            ->whereIn('webhook_endpoint_id', $this->scopedEndpoints()->select('id'))
            ->latest()
            ->latest('id');

        LogFilters::apply($query, $request, 'status_code');

        if ($request->query('group') === 'delivery') {
            $query->latestAttempts();
        }

        if (($endpoint = (string) $request->query('endpoint')) !== '') {
            $query->where('webhook_endpoint_id', $endpoint);
        }

        if ($request->query('result') === 'success') {
            $query->where('success', true);
        } elseif ($request->query('result') === 'failed') {
            $query->where('success', false);
        }

        if (($search = SearchTerm::from($request->query('search'))) !== '') {
            KinetixQuery::search($query, $search, ['event', 'endpoint.name']);
        }

        $paginator = $query->paginate(15);

        return response()->json([
            'data' => $paginator->getCollection()
                ->map(static fn (WebhookLog $log): WebhookLogData => WebhookLogData::fromModel($log))
                ->values(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'total'        => $paginator->total(),
            ],
        ]);
    }

    /**
     * The deliveries in numbers over `?range=hour|day|week|month` (default
     * `day`), each counted once, by its latest attempt.
     */
    public function metrics(Request $request): JsonResponse
    {
        Gate::authorize('webhooks.manage');

        $query = WebhookLog::query()
            ->whereIn('webhook_endpoint_id', $this->scopedEndpoints()->select('id'))
            ->latestAttempts();

        return response()->json(LogMetrics::read($request, $query, 'NOT success', WebhookLog::storesDeliveries() ? 'duration_ms' : null));
    }

    public function showLog(Request $request): JsonResponse
    {
        Gate::authorize('webhooks.manage');

        return response()->json(WebhookLogData::fromModel($this->findLog($request)));
    }

    /** Every attempt of the delivery a log belongs to, oldest first. */
    public function attempts(Request $request): JsonResponse
    {
        Gate::authorize('webhooks.manage');

        $log        = $this->findLog($request);
        $deliveryId = $log->getAttributes()['delivery_id'] ?? null;

        $attempts = $deliveryId === null ? collect([$log]) : WebhookLog::query()
            ->with('endpoint')
            ->where('webhook_endpoint_id', $log->webhook_endpoint_id)
            ->where('delivery_id', $deliveryId)
            ->orderBy('id')
            ->limit(50)
            ->get();

        return response()->json($attempts->map(static fn (WebhookLog $attempt): WebhookLogData => WebhookLogData::fromModel($attempt))->values());
    }

    public function redeliver(Request $request, WebhookDispatcher $webhooks): JsonResponse
    {
        Gate::authorize('webhooks.manage');

        $log = $this->findLog($request);

        // `log_payloads` was off: there is nothing to send again, and an empty
        // event would reach the customer as a real one.
        abort_if($log->payload === null, 422, __('kinetix.logs_payload_missing'));

        $webhooks->send(
            $log->endpoint ?? abort(404),
            $log->event,
            $log->payload,
            test: WebhookTest::isTest($log->getAttributes()['delivery_id'] ?? null),
        );

        return response()->json(['status' => 'queued']);
    }

    /**
     * @return array{name: string, url: string, events: array<int, string>, active?: bool}
     */
    protected function validatePayload(Request $request): array
    {
        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'url'      => ['required', 'url', 'max:2048'],
            'events'   => ['required', 'array', 'min:1'],
            'events.*' => ['string', Rule::in(array_keys(app(WebhookEventRegistry::class)->all()))],
            'active'   => ['sometimes', 'boolean'],
        ]);

        abort_unless(WebhookUrlGuard::isAllowed($validated['url']), 422, 'The webhook URL is not allowed.');

        return $validated;
    }

    /**
     * @return Builder<WebhookEndpoint>
     */
    protected function scopedEndpoints(): Builder
    {
        return WebhookEndpoint::query()->where('team_id', $this->teamId());
    }

    protected function findEndpoint(Request $request): WebhookEndpoint
    {
        return $this->scopedEndpoints()->whereKey($request->route('endpoint'))->firstOrFail();
    }

    /** One delivery of the team's endpoints, or a 404. */
    protected function findLog(Request $request): WebhookLog
    {
        return WebhookLog::query()
            ->with('endpoint')
            ->whereKey($request->route('log'))
            ->whereIn('webhook_endpoint_id', $this->scopedEndpoints()->select('id'))
            ->firstOrFail();
    }

    /** The service recommended to try webhooks; null for none. */
    protected function catcherUrl(): ?string
    {
        $url = config('kinetix.webhooks.catcher_url');

        return is_string($url) && preg_match('#\Ahttps?://[^\s/]#i', $url) === 1 ? $url : null;
    }

    protected function teamId(): int|string|null
    {
        return KinetixTeams::keyFor('webhooks');
    }
}
