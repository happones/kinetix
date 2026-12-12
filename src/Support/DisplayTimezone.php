<?php

declare(strict_types=1);

namespace Happones\Kinetix\Support;

use Closure;
use DateTimeZone;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * The timezone dates are shown in: `config('kinetix.formats.display_timezone')`,
 * an IANA name or a callback given the current team (null outside one) that
 * returns one. Null means "as the value comes", which for Eloquent dates is
 * `app.timezone`. Display only: stored values and the date pickers keep
 * `app.timezone`.
 */
final class DisplayTimezone
{
    private const MEMO = 'formats.display-timezone';

    /**
     * Lower-cased IANA names (aliases included) to their canonical spelling,
     * built on first use. Derived from PHP's zone database, so it holds
     * across requests.
     *
     * @var array<string, string>|null
     */
    private static ?array $identifiers = null;

    /**
     * The timezone for the current request, or null to leave dates as they
     * come. A callback runs once per request and team; an unknown zone name
     * counts as none.
     */
    public static function current(): ?string
    {
        $setting = config('kinetix.formats.display_timezone');

        if ($setting === null || $setting === '') {
            return null;
        }

        // A zone name first: asked for every date cell, it must not reach the
        // autoloader (`class_exists`) on each one.
        if (is_string($setting) && ($zone = self::valid($setting)) !== null) {
            return $zone;
        }

        $team = KinetixTeams::currentTeamOrNull();
        $key  = self::settingKey($setting).'|'.($team?->getKey() ?? '');

        return Memo::remember(self::MEMO, request(), $key, static fn (): ?string => self::ask($setting, static fn () => $team));
    }

    /**
     * The timezone for a team named by its key, for work that runs with no
     * request to resolve it from (a scheduled report run). A callback hears
     * that team's model (null for a null key or an unknown one),
     * once per key and request.
     */
    public static function forTeam(int|string|null $teamKey): ?string
    {
        $setting = config('kinetix.formats.display_timezone');

        if ($setting === null || $setting === '') {
            return null;
        }

        if (is_string($setting) && ($zone = self::valid($setting)) !== null) {
            return $zone;
        }

        $key = self::settingKey($setting).'|team:'.($teamKey ?? '');

        return Memo::remember(self::MEMO, request(), $key, static fn (): ?string => self::ask($setting, static function () use ($teamKey): ?Model {
            $model = $teamKey !== null ? HostKeys::teamModel() : null;

            return $model !== null ? $model::query()->find($teamKey) : null;
        }));
    }

    /**
     * The zone when a browser can show dates in it too: an IANA name
     * (`America/Mexico_City`, `UTC`, aliases such as `US/Eastern`), given in
     * its canonical spelling, or a `+02:00` offset. Abbreviations PHP also
     * takes (`CEST`, `EST`) are null: the browser's `Intl` rejects them, so
     * the server and the page would show different times.
     */
    public static function valid(mixed $zone): ?string
    {
        if (! is_string($zone) || $zone === '') {
            return null;
        }

        if (preg_match('/^[+-](0\d|1[0-4]):[0-5]\d$/', $zone) === 1) {
            return $zone;
        }

        if (self::$identifiers === null) {
            self::$identifiers = [];

            foreach (DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC) as $name) {
                self::$identifiers[strtolower($name)] = $name;
            }
        }

        return self::$identifiers[strtolower($zone)] ?? null;
    }

    /**
     * A memo key for the setting. A closure (it works, though it breaks
     * `config:cache`) cannot be serialized: it is keyed by identity.
     */
    private static function settingKey(mixed $setting): string
    {
        return is_object($setting) ? 'object:'.spl_object_id($setting) : md5(serialize($setting));
    }

    /**
     * The callback's zone for the team `$team` resolves. A callback that
     * fails is reported and counts as no zone: dates are shown as stored
     * rather than every page with a date failing.
     *
     * @param Closure(): ?Model $team
     */
    private static function ask(mixed $setting, Closure $team): ?string
    {
        try {
            $callback = ConfigCallback::resolve($setting);

            return $callback === null ? null : self::valid($callback($team()));
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }
}
