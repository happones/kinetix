<?php

declare(strict_types=1);

namespace Happones\Kinetix\Support;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;
use Throwable;

/**
 * Column builders for the migration columns that reference HOST models
 * (`user_id`, `team_id`, morph ids, `invited_by`, …), typed after the model
 * they point to instead of hardcoding `unsignedBigInteger`.
 *
 * By default (`kinetix.key_types.* = 'auto'`) the type is detected from the
 * primary key of the app's own models at migrate time: a `HasUlids` key →
 * `ulid`, a `HasUuids` key → `uuid`, a string `$keyType` → `string`, anything
 * else → `bigint`. A model that uses the traits only for a secondary column
 * (`uniqueIds() = ['ulid']`) keeps its own key type. Hosts can pin a
 * type explicitly via config/env when detection can't see their setup.
 *
 * Morph columns (`commentable_id`, `subject_id`, …) can point at ANY model, so
 * they cannot be detected — they follow `kinetix.key_types.morph`, which
 * defaults to `bigint`.
 */
class HostKeys
{
    /** The key types a column can be pinned to via config. */
    protected const TYPES = ['bigint', 'uuid', 'ulid', 'string'];

    /** The guard `config/auth.php` names, as it was when the app booted. */
    protected static ?string $defaultGuard = null;

    /**
     * A column referencing the app's User model (`user_id`, `invited_by`,
     * `created_by_id`, …).
     */
    public static function user(Blueprint $table, string $column = 'user_id'): ColumnDefinition
    {
        return static::column($table, $column, static::type('user'));
    }

    /**
     * A column referencing the app's Team model.
     */
    public static function team(Blueprint $table, string $column = 'team_id'): ColumnDefinition
    {
        return static::column($table, $column, static::type('team'));
    }

    /**
     * The id half of a morph pair (`commentable_id`, `taggable_id`,
     * `subject_id`, `causer_id`). Config-driven — a morph can target any model.
     */
    public static function morph(Blueprint $table, string $column): ColumnDefinition
    {
        return static::column($table, $column, static::type('morph'));
    }

    /**
     * The resolved key type for a kind: the configured value when pinned,
     * otherwise detected from the relevant host model.
     *
     * @return 'bigint'|'uuid'|'ulid'|'string'
     */
    public static function type(string $kind): string
    {
        $configured = (string) config(
            "kinetix.key_types.{$kind}",
            $kind === 'morph' ? 'bigint' : 'auto',
        );

        if (in_array($configured, static::TYPES, true)) {
            return $configured;
        }

        return match ($kind) {
            'user'  => static::detect(static::userModelClass()),
            'team'  => static::detect(static::teamModel()),
            default => 'bigint',
        };
    }

    protected static function column(Blueprint $table, string $column, string $type): ColumnDefinition
    {
        return match ($type) {
            'uuid'   => $table->uuid($column),
            'ulid'   => $table->ulid($column),
            'string' => $table->string($column),
            default  => $table->unsignedBigInteger($column),
        };
    }

    /**
     * Detect a model class's key type from its primary key.
     *
     * `HasUuids`/`HasUlids` only say the model generates unique ids for the
     * columns in its `uniqueIds()` — often a public `uuid`/`ulid` column next
     * to an auto-incrementing id — so they count only when the primary key is
     * one of those columns. `HasUlids` is checked first because it composes
     * `HasUuids` internally.
     *
     * @return 'bigint'|'uuid'|'ulid'|'string'
     */
    protected static function detect(?string $model): string
    {
        if ($model === null || ! class_exists($model)) {
            return 'bigint';
        }

        $traits = class_uses_recursive($model);

        $generated = match (true) {
            in_array(HasUlids::class, $traits, true) => 'ulid',
            in_array(HasUuids::class, $traits, true) => 'uuid',
            default                                  => null,
        };

        try {
            $instance = new $model;
        } catch (Throwable) {
            // A model that can't be built is judged by its traits alone.
            return $generated ?? 'bigint';
        }

        if (! $instance instanceof Model) {
            return 'bigint';
        }

        if ($generated !== null && in_array($instance->getKeyName(), $instance->uniqueIds(), true)) {
            return $generated;
        }

        return $instance->getKeyType() === 'string' ? 'string' : 'bigint';
    }

    /**
     * The app's User model class: the default guard's provider model, falling
     * back to the web guard's provider when that guard names none (`auth:sanctum`
     * makes the provider-less token guard the default one), then to
     * `App\Models\User`. Null when the configured model is not a class name.
     *
     * @return class-string|null
     */
    public static function userModelClass(): ?string
    {
        return static::modelOfGuard(config('auth.defaults.guard', 'web'));
    }

    /**
     * The user model of the guard the app BOOTED with. `auth:client` (or
     * `Auth::shouldUse()`) makes `client` the default guard for the rest of
     * the request, and {@see userModelClass()} follows it; whoever has to
     * know the app's main user model, whatever guard this request runs on,
     * asks here.
     *
     * @return class-string|null
     */
    public static function defaultUserModelClass(): ?string
    {
        return static::modelOfGuard(static::$defaultGuard ?? config('auth.defaults.guard', 'web'));
    }

    /**
     * The models that sign in to this app: those of `auth.providers` and of
     * the credential profiles. With two or more, a key alone doesn't say who
     * someone is.
     *
     * @return list<class-string>
     */
    public static function accountModels(): array
    {
        $models = [
            ...array_column((array) config('auth.providers', []), 'model'),
            ...array_column((array) config('kinetix.credentials.profiles', []), 'user_model'),
        ];

        $classes = [];

        foreach ($models as $model) {
            if (is_string($model) && class_exists($model)) {
                $classes[ltrim($model, '\\')] = true;
            }
        }

        /** @var list<class-string> */
        return array_keys($classes);
    }

    /** @internal called once, when the package boots */
    public static function rememberDefaultGuard(): void
    {
        $guard = config('auth.defaults.guard');

        static::$defaultGuard = is_string($guard) ? $guard : null;
    }

    /**
     * @return class-string|null
     */
    protected static function modelOfGuard(mixed $guard): ?string
    {
        $provider = config("auth.guards.{$guard}.provider") ?? config('auth.guards.web.provider', 'users');

        $model = config("auth.providers.{$provider}.model", 'App\\Models\\User');

        /** @var class-string|null */
        return is_string($model) ? $model : null;
    }

    /**
     * The app's Team model, derived from the User's teams relation (the same
     * relation `KinetixTeams` resolves at runtime). Detection failures fall
     * back to bigint — pin `kinetix.key_types.team` when the relation isn't
     * inspectable at migrate time.
     */
    public static function teamModel(): ?string
    {
        $user = static::userModelClass();

        if ($user === null || ! class_exists($user)) {
            return null;
        }

        try {
            $relationName = (string) config('kinetix.team_switcher.teams_relation', 'teams');
            $instance     = new $user;

            if (! $instance instanceof Model || ! method_exists($instance, $relationName)) {
                return null;
            }

            $relation = $instance->{$relationName}();

            return $relation instanceof Relation
                ? $relation->getRelated()::class
                : null;
        } catch (Throwable) {
            return null;
        }
    }
}
