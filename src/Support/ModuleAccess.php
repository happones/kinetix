<?php

declare(strict_types=1);

namespace Happones\Kinetix\Support;

use Closure;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\PermissionRegistrar;

/**
 * Who may open the modules guarded by one ability (Reports Center, PDF
 * templates, API logs…), when the app has not defined that ability itself.
 *
 * Kinetix then defines it from `kinetix.{module}.authorize`:
 *
 *  - `null` (the default): allowed only in the `local` environment, so a
 *    module switched on never opens in production by accident;
 *  - a permission or ability name (`'reports.view'`): the user's `can()`;
 *  - a callable array or invokable class, `($user, ...$arguments): bool`.
 *
 * An app's own `Gate::define()` always wins. `kinetix:doctor` reports a
 * module that is on while its ability still answers "local only".
 *
 * @internal
 */
final class ModuleAccess
{
    /**
     * Each guarded ability and the config section of its module.
     *
     * @var array<string, string>
     */
    public const ABILITIES = [
        'viewKinetixPdf'             => 'pdf',
        'viewKinetixApiLogs'         => 'api_logs',
        'manageKinetixAnnouncements' => 'announcements',
        'viewKinetixQueue'           => 'queue',
        'viewKinetixMail'            => 'mail_templates',
        'viewKinetixHealth'          => 'health',
        'viewKinetixReportsCenter'   => 'reports_center',
        'revealKinetixConfidential'  => 'confidential',
    ];

    /**
     * The definitions Kinetix made, to tell them from the app's own.
     *
     * @var array<string, Closure>
     */
    private static array $fallbacks = [];

    /**
     * Define `$ability` from its module's `authorize` option, unless the app
     * already defined it.
     */
    public static function define(string $ability, bool $local): void
    {
        if (Gate::has($ability)) {
            return;
        }

        $fallback = static fn ($user = null, mixed ...$arguments): bool => self::decide($ability, $user, $arguments, $local);

        self::$fallbacks[$ability] = $fallback;

        Gate::define($ability, $fallback);
    }

    /**
     * @param array<int, mixed> $arguments
     */
    public static function decide(string $ability, mixed $user, array $arguments, bool $local): bool
    {
        $rule = self::rule($ability);

        if ($rule === null) {
            return $local;
        }

        $callback = ConfigCallback::resolve($rule);

        if ($callback !== null) {
            return $callback($user, ...$arguments) === true;
        }

        // A permission name. Naming the ability itself would ask this same
        // definition again, forever.
        if (! is_string($rule) || $rule === $ability || $user === null) {
            return false;
        }

        return Gate::forUser($user)->check($rule, $arguments);
    }

    /**
     * The module's `authorize` option; null when unset or empty.
     */
    public static function rule(string $ability): mixed
    {
        $module = self::ABILITIES[$ability] ?? null;
        $rule   = $module === null ? null : config("kinetix.{$module}.authorize");

        return $rule === '' || $rule === [] ? null : $rule;
    }

    /**
     * Whether `authorize` holds something Kinetix can use: unset, a
     * permission name, or a callback.
     */
    public static function ruleIsUsable(string $ability): bool
    {
        $rule = self::rule($ability);

        if ($rule === null || ConfigCallback::resolve($rule) !== null) {
            return true;
        }

        return is_string($rule) && $rule !== $ability;
    }

    /**
     * Whether a permission-name rule has something to answer it: a Gate
     * definition for that name, or spatie/laravel-permission (whose roles
     * answer `can()`). Without either, nobody passes.
     */
    public static function ruleIsAnswered(string $ability): bool
    {
        $rule = self::rule($ability);

        if (! is_string($rule) || ConfigCallback::resolve($rule) !== null) {
            return true;
        }

        return Gate::has($rule) || class_exists(PermissionRegistrar::class);
    }

    /**
     * Whether the module is on and its ability still answers through
     * Kinetix's definition with no `authorize`: open in `local` only.
     */
    public static function isLocalOnly(string $ability): bool
    {
        $module = self::ABILITIES[$ability] ?? null;

        if ($module === null || ! config("kinetix.{$module}.enabled", false) || self::rule($ability) !== null) {
            return false;
        }

        $current = Gate::abilities()[$ability] ?? null;

        return $current !== null && $current === (self::$fallbacks[$ability] ?? null);
    }
}
