<?php

declare(strict_types=1);

namespace Happones\Kinetix\Teams;

use Happones\Kinetix\Support\ConfigCallback;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;

/**
 * Where someone signed in who belongs to no team is sent, per
 * `kinetix.no_team.redirect`: null for Kinetix's page, a route name (built
 * without parameters: there is no team to fill one with), a path, or a
 * callable array given the user and returning a URL.
 *
 * @internal
 */
final class NoTeamDestination
{
    public const ROUTE = 'kinetix.teams.none';

    public static function url(Model $user): string
    {
        $setting  = config('kinetix.no_team.redirect');
        $callback = ConfigCallback::resolve($setting);

        if ($callback !== null) {
            $url = $callback($user);

            if (is_string($url) && $url !== '') {
                return $url;
            }
        }

        if (is_string($setting) && $setting !== '' && $callback === null) {
            return Route::has($setting) ? route($setting) : url($setting);
        }

        return route(self::ROUTE);
    }

    /** Whether two URLs are the same page (path only): no redirect loop. */
    public static function samePage(string $url, string $other): bool
    {
        return self::path($url) === self::path($other);
    }

    private static function path(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH);

        return '/'.trim(is_string($path) ? $path : '', '/');
    }
}
