<?php

declare(strict_types=1);

namespace Happones\Kinetix\Support;

use Happones\Kinetix\Permissions\PermissionTeam;
use Happones\Kinetix\Teams\TeamSwitcherManager;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Routing\RouteRegistrar;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Resolves team scoping per module with tri-state inheritance: a module's
 * `kinetix.{module}.teams` set to `true`/`false` wins; `null` (the default)
 * inherits the global `kinetix.teams`. One switch covers the whole suite,
 * per-module overrides stay possible (e.g. team-scoped app, personal billing).
 */
class KinetixTeams
{
    /** The {@see Memo} store team resolutions live in. */
    private const MEMO = 'kinetix.teams.current';

    /** How many {@see withoutAborting()} calls are running (they nest). */
    private static int $lenient = 0;

    /**
     * Whether the given module scopes its data per team.
     */
    public static function enabledFor(string $module): bool
    {
        $value = config("kinetix.{$module}.teams");

        if ($value === null) {
            return (bool) config('kinetix.teams', false);
        }

        return (bool) $value;
    }

    /**
     * The apex domain whose subdomains carry the team (`kinetix.tenancy.domain`,
     * e.g. `example.com` for `acme.example.com`), or null when the team rides in
     * the path (`/acme/...`). Only with teams on.
     */
    public static function domain(): ?string
    {
        $domain = config('kinetix.tenancy.domain');

        return config('kinetix.teams', false) && is_string($domain) && $domain !== '' ? $domain : null;
    }

    /**
     * Whether the team is read from the request host rather than a path segment.
     */
    public static function inHost(): bool
    {
        return static::domain() !== null;
    }

    /**
     * The path prefix of a team-scoped route group: `{current_team}/{prefix}`
     * with the team in the path, the bare prefix with it in the host or with
     * teams off.
     */
    public static function routePrefix(string $prefix): string
    {
        return config('kinetix.teams', false) && ! static::inHost() ? '{current_team}/'.$prefix : $prefix;
    }

    /**
     * A route group for team-scoped endpoints. With the team in the host it is
     * bound to `{parameter}.{domain}`, so the parameter still reaches the
     * routes — and everything reading `$request->route('current_team')` — as
     * it does from the path.
     *
     * @param array<int, string>|string $middleware
     */
    public static function routes(array|string $middleware, string $parameter = 'current_team'): RouteRegistrar
    {
        $routes = Route::middleware($middleware);

        return static::inHost() ? $routes->domain('{'.$parameter.'}.'.static::domain()) : $routes;
    }

    /**
     * The team key a MODULE should scope its data to: the active team when that
     * module is team-scoped, `null` otherwise.
     *
     * This is the one call every module should make. Resolving the team by hand
     * (`auth()->user()->currentTeam`) silently ignores the `{current_team}`
     * segment, so a request served for team B writes and reads team A's rows —
     * and skips the membership check {@see currentTeamKey()} performs.
     */
    public static function keyFor(string $module, ?Request $request = null): int|string|null
    {
        return static::enabledFor($module) ? static::currentTeamKey($request) : null;
    }

    /**
     * The route parameters that carry the active team on this request, in
     * the order they are read: `{current_team}` always, then the configured
     * `kinetix.tenancy.team_parameters` (default `['team']`), then the one a
     * Kinetix route declares for itself (the Billing routes' `{team}`).
     *
     * A host whose own routes use `{team}` for something else (a public page
     * of a business) sets `team_parameters` to `[]`: `{team}` is then never
     * read as the panel team, so a signed-in non-member opening that page is
     * not answered with the membership 404.
     *
     * @return list<string>
     */
    public static function teamParameters(?Request $request = null): array
    {
        $request ??= request();
        $route = $request->route();

        return static::teamParametersOf($route instanceof RoutingRoute ? $route : null);
    }

    /**
     * {@see teamParameters()} for a given route rather than the request's:
     * what to fill with a team when building a URL to that route.
     *
     * @return list<string>
     */
    public static function teamParametersOf(?RoutingRoute $route): array
    {
        $parameters = ['current_team'];

        foreach ((array) config('kinetix.tenancy.team_parameters', ['team']) as $parameter) {
            if (is_string($parameter) && $parameter !== '') {
                $parameters[] = $parameter;
            }
        }

        $declared = $route?->getAction('kinetix_team_parameter');

        if (is_string($declared) && $declared !== '') {
            $parameters[] = $declared;
        }

        return array_values(array_unique($parameters));
    }

    /**
     * The route's team segment: the first of {@see teamParameters()} the
     * route carries. A bound model or a scalar route key; null when none.
     */
    public static function routeSegment(?Request $request = null): mixed
    {
        $request ??= request();

        foreach (static::teamParameters($request) as $parameter) {
            $value = $request->route($parameter);

            if ($value !== null) {
                return $value;
            }
        }

        return null;
    }

    /**
     * The value of ONE route parameter when it carries the team on this
     * request ({@see teamParameters()}); null otherwise.
     */
    public static function routeSegmentFor(string $parameter, ?Request $request = null): mixed
    {
        $request ??= request();

        return in_array($parameter, static::teamParameters($request), true) ? $request->route($parameter) : null;
    }

    /**
     * The active team's ROUTE key — the `{current_team}` segment Kinetix's own
     * endpoints are called under: the request's segment (a bound model's route
     * key), else the user's `currentTeam` route key. Null when teams are off or
     * no team resolves.
     *
     * A URL value, not a scoping key — scope data with {@see keyFor()}. It
     * performs no membership check, and no query on a team-routed request.
     */
    public static function currentRouteKey(?Request $request = null): int|string|null
    {
        if (! config('kinetix.teams', false)) {
            return null;
        }

        $request ??= request();

        // `{team}` is accepted too (the Billing routes use that name) unless
        // the host turned it off. The param may be a bound MODEL, so it is
        // never interpolated directly.
        $team = static::routeSegment($request);

        if ($team instanceof Model) {
            $team = $team->getRouteKey();
        }

        if ($team === null || $team === '') {
            $pinned = PermissionTeam::pinned();
            $team   = $pinned !== null && $pinned[0] instanceof Model ? $pinned[0]->getRouteKey() : null;
        }

        if ($team === null || $team === '') {
            $user = $request->user() ?? auth()->user();
            $team = $user?->currentTeam?->getRouteKey();
        }

        return $team === '' ? null : $team;
    }

    /**
     * Whether the user belongs to any team at all: a row in the configured
     * teams relation or, without one, a current team. What
     * `kinetix.team-required` checks before sending someone to the no-team page.
     */
    public static function userHasAnyTeam(Model $user): bool
    {
        $relationName = (string) config('kinetix.team_switcher.teams_relation', 'teams');

        if (method_exists($user, $relationName)) {
            $relation = $user->{$relationName}();

            if ($relation instanceof Relation) {
                return $relation->getQuery()->exists();
            }
        }

        return filled($user->getAttribute('current_team_id'));
    }

    /**
     * Move a user whose current team is `$teamKey` to another of their teams
     * (the lowest key), or to none, once they no longer belong to it. Nothing
     * changes while they are still a member, or when the current-team
     * relation isn't a belongs-to the user's row holds.
     */
    public static function moveOffTeam(Model $user, int|string $teamKey): void
    {
        $current = (string) config('kinetix.team_switcher.current_relation', 'currentTeam');

        if (! method_exists($user, $current) || self::userBelongsTo($user, $teamKey)) {
            return;
        }

        $relation = $user->{$current}();

        if (! $relation instanceof BelongsTo) {
            return;
        }

        $column = $relation->getForeignKeyName();

        if ((string) $user->getAttribute($column) !== (string) $teamKey) {
            return;
        }

        $user->forceFill([$column => self::anotherTeamKey($user)])->save();
        $user->unsetRelation($current);
    }

    /** The lowest key among the user's teams, or null when they have none. */
    private static function anotherTeamKey(Model $user): int|string|null
    {
        $relationName = (string) config('kinetix.team_switcher.teams_relation', 'teams');

        if (! method_exists($user, $relationName)) {
            return null;
        }

        $relation = $user->{$relationName}();

        if (! $relation instanceof Relation) {
            return null;
        }

        $key = $relation->getRelated()->getQualifiedKeyName();
        $id  = $relation->getQuery()->orderBy($key)->value($key);

        return is_int($id) || is_string($id) ? $id : null;
    }

    /**
     * Whether the user is a member of the given team, through the configured
     * teams relation. Used where the team comes from a record rather than
     * from the URL (a link opened later, from anywhere).
     */
    public static function userBelongsTo(?Model $user, int|string $teamKey): bool
    {
        if ($user === null) {
            return false;
        }

        $relationName = (string) config('kinetix.team_switcher.teams_relation', 'teams');

        if (method_exists($user, $relationName)) {
            $relation = $user->{$relationName}();

            if ($relation instanceof Relation) {
                return $relation->getQuery()
                    ->where($relation->getRelated()->getQualifiedKeyName(), $teamKey)
                    ->exists();
            }
        }

        // No teams relation to check against: only the team the user is on.
        return (string) $user->getAttribute('current_team_id') === (string) $teamKey;
    }

    /**
     * Resolve the current team's PRIMARY KEY for data scoping. The
     * `{current_team}` route segment is the team's ROUTE key (the host may
     * route teams by slug/uuid — `Team::getRouteKeyName()`), so it must never
     * be stored as a team id directly. Resolution order:
     *
     *  - a Model bound to the param (host-registered binding) → its key, once
     *    the same teams relation confirms the user belongs to it (404 if not);
     *  - a scalar segment → looked up through the authenticated user's teams
     *    relation (`kinetix.team_switcher.teams_relation`, default `teams`)
     *    by the related model's route key name — which doubles as the
     *    MEMBERSHIP check: a segment that isn't one of the user's teams
     *    aborts 404;
     *  - no relation on the user → the raw segment (legacy id-keyed fallback);
     *  - no segment → the user's `currentTeam` key.
     *
     * The segment resolution is memoized per request, per user identity and
     * per segment ({@see currentTeam()}), so asking again costs no query.
     */
    public static function currentTeamKey(?Request $request = null): int|string|null
    {
        return self::resolveCurrent($request ?? request())[1];
    }

    /**
     * The active team MODEL for the request: the same resolution and
     * membership check as {@see currentTeamKey()}, memoized per request.
     *
     * Null when no team resolves, and in the legacy no-relation mode, where
     * only the raw segment is known.
     *
     * The memo is keyed by the request, the user's identity, the segment and
     * the teams relation, so another user or another team on the same
     * request resolves again — and a non-member answer is never stored (it
     * aborts 404 before anything is kept). Code that changes the user's
     * membership and asks again within the same request calls
     * {@see forgetCurrentTeam()} first.
     */
    public static function currentTeam(?Request $request = null): ?Model
    {
        return self::resolveCurrent($request ?? request())[0];
    }

    /**
     * The current team's key like {@see currentTeamKey()}, but null instead
     * of a 404 when the URL names a team that isn't the user's (another
     * team, or a slug that no longer exists). For display code that must
     * never answer the request: layouts, shared props, error pages. Data
     * scoping keeps using {@see currentTeamKey()} / {@see keyFor()}.
     */
    public static function currentTeamKeyOrNull(?Request $request = null): int|string|null
    {
        return self::withoutAborting(static fn (): int|string|null => self::currentTeamKey($request));
    }

    /**
     * The current team model like {@see currentTeam()}, but null instead of
     * a 404 for a team that isn't the user's ({@see currentTeamKeyOrNull()}).
     */
    public static function currentTeamOrNull(?Request $request = null): ?Model
    {
        return self::withoutAborting(static fn (): ?Model => self::currentTeam($request));
    }

    /**
     * Run `$callback` with a team resolution that answers "no team" instead
     * of aborting 404 when the URL names a team that isn't the user's. Every
     * `kinetix_*` shared prop runs this way: an error page renders them for
     * the very URL that failed, and a 404 thrown while rendering a 404 is
     * uncaught. Nothing is remembered for the refused team, so a later
     * {@see currentTeamKey()} still aborts.
     *
     * @template TResult
     *
     * @param  callable(): TResult $callback
     * @return TResult
     */
    public static function withoutAborting(callable $callback): mixed
    {
        self::$lenient++;

        try {
            return $callback();
        } finally {
            self::$lenient--;
        }
    }

    /**
     * Drop every memoized team resolution (all requests). Call after changing
     * a user's team membership mid-request.
     */
    public static function forgetCurrentTeam(): void
    {
        Memo::flush(self::MEMO);
    }

    /**
     * What has ALREADY been resolved for this request, with no query and no
     * abort: null until {@see currentTeam()} / {@see currentTeamKey()} ran
     * for the same user and segment. For `Gate::before` paths that must never
     * turn an authorization check into a 404.
     *
     * @internal
     */
    public static function resolvedCurrentTeam(?Request $request = null): ?Model
    {
        $request ??= request();
        $param = self::segment($request);

        if ($param === null) {
            return null;
        }

        $resolved = Memo::peek(self::MEMO, $request, self::memoKey($param, self::requestUser($request)));

        return is_array($resolved) && $resolved[0] instanceof Model ? $resolved[0] : null;
    }

    /**
     * The team model and key for the request. Only the SEGMENT paths are
     * memoized: the no-segment fallback reads `$user->currentTeam`, which
     * Eloquent's relation cache already makes one query.
     *
     * @return array{0: Model|null, 1: int|string|null}
     */
    private static function resolveCurrent(Request $request): array
    {
        // `{current_team}` is the canonical segment; `{team}` is accepted too
        // (see teamParameters()) because the Billing routes (and hosts that
        // predate the rename) use that name — without this a Kinetix component
        // rendered inside such a page would silently fall back to the user's
        // `currentTeam`.
        $pinned = PermissionTeam::pinned();

        if ($pinned !== null) {
            return $pinned;
        }

        $param = self::segment($request);
        $user  = self::requestUser($request);

        if ($param === null) {
            $team = $user?->currentTeam;

            return [$team instanceof Model ? $team : null, $team instanceof Model ? $team->getKey() : null];
        }

        $memoKey = self::memoKey($param, $user);

        if (self::$lenient > 0) {
            return self::resolveSegmentLeniently($request, $param, $user, $memoKey);
        }

        /** @var array{0: Model|null, 1: int|string|null} */
        return Memo::remember(
            self::MEMO,
            $request,
            $memoKey,
            static fn (): array => self::resolveSegment($param, $user),
        );
    }

    /**
     * {@see resolveSegment()} for {@see withoutAborting()}: a team that isn't
     * the user's resolves to no team and is not memoized, so the strict path
     * asks again and aborts. A member's team is memoized as usual.
     *
     * @return array{0: Model|null, 1: int|string|null}
     */
    private static function resolveSegmentLeniently(Request $request, mixed $param, mixed $user, string $memoKey): array
    {
        $resolved = Memo::peek(self::MEMO, $request, $memoKey);

        if (is_array($resolved)) {
            /** @var array{0: Model|null, 1: int|string|null} $resolved */
            return $resolved;
        }

        try {
            $resolved = self::resolveSegment($param, $user);
        } catch (NotFoundHttpException) {
            return [null, null];
        }

        /** @var array{0: Model|null, 1: int|string|null} */
        return Memo::remember(self::MEMO, $request, $memoKey, static fn (): array => $resolved);
    }

    /**
     * Resolve a route segment (a bound model or a route key) to the team, with
     * the membership check. Aborts 404 for a team that isn't the user's.
     *
     * @return array{0: Model|null, 1: int|string|null}
     */
    private static function resolveSegment(mixed $param, mixed $user): array
    {
        if ($param instanceof Model) {
            return [$param, static::boundTeamKey($user, $param)];
        }

        $relationName = (string) config('kinetix.team_switcher.teams_relation', 'teams');

        if ($user instanceof Model && method_exists($user, $relationName)) {
            $relation = $user->{$relationName}();

            if ($relation instanceof Relation) {
                $related = $relation->getRelated();
                $team    = $relation
                    ->where($related->qualifyColumn($related->getRouteKeyName()), $param)
                    ->first();

                // Not one of the user's teams (or not a team at all).
                abort_if(! $team instanceof Model, 404);

                return [$team, $team->getKey()];
            }
        }

        // No teams relation to resolve/verify against — legacy behaviour:
        // trust the segment as the key (id-routed teams). Membership is the
        // host's responsibility in this mode.
        return [null, is_int($param) ? $param : (string) $param];
    }

    /**
     * The route's team segment ({@see routeSegment()}).
     */
    private static function segment(Request $request): mixed
    {
        return static::routeSegment($request);
    }

    /**
     * The request's user. Outside a routed HTTP request (queued jobs,
     * console, unit tests) the request has no user resolver — fall back to
     * the auth guard.
     */
    private static function requestUser(Request $request): mixed
    {
        return $request->user() ?? auth()->user();
    }

    /**
     * The memo key of a segment resolution: the segment, the user's identity
     * and the teams relation the membership is checked through.
     */
    private static function memoKey(mixed $param, mixed $user): string
    {
        $segment = $param instanceof Model
            ? 'm:'.$param::class.'#'.$param->getKey()
            : 's:'.(is_scalar($param) ? (string) $param : get_debug_type($param));

        $identity = $user instanceof Authenticatable
            ? $user::class.'#'.$user->getAuthIdentifier()
            : 'guest';

        return implode('|', [$segment, $identity, (string) config('kinetix.team_switcher.teams_relation', 'teams')]);
    }

    /**
     * The key of a team the host bound to the route segment itself
     * (`Route::bind` / `Route::model`), held to the same membership check as
     * a scalar segment: a bound team that isn't one of the user's aborts 404.
     * Without a user or a teams relation the key is trusted, as the scalar
     * path does.
     */
    protected static function boundTeamKey(mixed $user, Model $team): int|string
    {
        $relationName = (string) config('kinetix.team_switcher.teams_relation', 'teams');

        if (! $user instanceof Model || ! method_exists($user, $relationName)) {
            return $team->getKey();
        }

        $relation = $user->{$relationName}();

        if (! $relation instanceof Relation) {
            return $team->getKey();
        }

        $isMember = $relation->getQuery()
            ->where($relation->getRelated()->getQualifiedKeyName(), $team->getKey())
            ->exists();

        abort_unless($isMember, 404);

        return $team->getKey();
    }

    /**
     * Where to send someone who just created a team: what
     * `kinetix.team_switcher.redirect_after_create` says (a route name or a
     * callable array), else the app's own `$default`.
     *
     *     return redirect(KinetixTeams::redirectAfterCreate($team, route('teams.edit', $team)));
     */
    public static function redirectAfterCreate(Model $team, string $default): string
    {
        return app(TeamSwitcherManager::class)->redirectAfterCreate($team, $default);
    }

    /**
     * The members of a team: what the host's `$resolver` (a callable array
     * receiving the team key) returns, else the team model's `$relation`.
     * Without a team key (an app that isn't team-scoped), the user model's
     * first 500 rows, which is what the Inbox lists. With `$failClosed`, a
     * team that can't be resolved (no key, no team model) has NO members
     * instead: for callers that must never reach people outside the team.
     *
     * @return Collection<int, Model>
     */
    public static function members(int|string|null $teamKey, mixed $resolver = null, string $relation = 'members', bool $failClosed = false): Collection
    {
        $callback = ConfigCallback::resolve($resolver);

        if ($callback !== null) {
            return collect($callback($teamKey))->filter(static fn ($user): bool => $user instanceof Model)->values();
        }

        $teamModel = HostKeys::teamModel();

        if ($teamKey !== null && $teamModel !== null) {
            $team = $teamModel::query()->find($teamKey);

            return $team instanceof Model && method_exists($team, $relation)
                ? $team->{$relation}()->get()->values()
                : collect();
        }

        if ($failClosed) {
            return collect();
        }

        $userModel = config('auth.providers.users.model');

        return is_string($userModel) && class_exists($userModel) ? $userModel::query()->limit(500)->get() : collect();
    }
}
