<?php

declare(strict_types=1);

namespace Happones\Kinetix\Teams\Middleware;

use Closure;
use Happones\Kinetix\Support\KinetixTeams;
use Happones\Kinetix\Teams\NoTeamDestination;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * `kinetix.team-required`: a signed-in user who belongs to no team (their
 * access was revoked, or they never had one) is sent to the page
 * `kinetix.no_team.redirect` names instead of a 403 or 404. A JSON request
 * gets a 409 with that URL.
 *
 * Passes through for guests (let `auth` handle them), with teams off, for
 * anyone in at least one team, and on the destination itself.
 */
class EnsureUserHasTeam
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! config('kinetix.teams', false) || ! $user instanceof Model || KinetixTeams::userHasAnyTeam($user)) {
            return $next($request);
        }

        if ($request->routeIs(NoTeamDestination::ROUTE)) {
            return $next($request);
        }

        $url = NoTeamDestination::url($user);

        if (NoTeamDestination::samePage($url, $request->url())) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('kinetix.no_team_title'),
                'url'     => $url,
            ], Response::HTTP_CONFLICT);
        }

        return redirect()->to($url);
    }
}
