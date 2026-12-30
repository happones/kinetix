<?php

declare(strict_types=1);

namespace Happones\Kinetix\Support\Concerns;

use Closure;
use Happones\Kinetix\Support\HostKeys;
use Happones\Kinetix\Support\OptionalColumns;
use Happones\Kinetix\Support\OwnerTypeColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Rows that belong to one model by key AND model type. With credential
 * profiles, a `Client` #1 and a `User` #1 are different people; a row keyed by
 * id alone would be shared between them. Always query through
 * {@see ownedBy()}, or {@see ownedRows()} on what every page reads, and write
 * with {@see updateOrCreateOwned()} or {@see ownerAttributes()}.
 *
 * Rows written before the type column existed carry no type and belong to the
 * default user model. Rows written under the owner's class name still belong
 * to it after a morph map gives that class an alias. Until the type column's
 * migration has run, rows are matched by key alone.
 */
trait OwnedByModelType
{
    /**
     * The column holding the owner's morph class.
     */
    protected static function ownerTypeColumn(): string
    {
        return OwnerTypeColumn::COLUMN;
    }

    /**
     * The column holding the owner's key.
     */
    protected static function ownerKeyColumn(): string
    {
        return 'user_id';
    }

    /**
     * The rows that belong to $owner.
     *
     * @return Builder<static>
     */
    public static function ownedBy(Model $owner): Builder
    {
        $query = static::query()->where(static::ownerKeyColumn(), $owner->getKey());

        return static::constrainToOwnerType($query, $owner);
    }

    /**
     * The rows that belong to $owner, told apart after they are read instead
     * of in SQL. It needs no look at the schema, so what every page reads
     * costs the one query it always did. `$narrow` adds conditions or an order
     * and must leave the selected columns alone.
     *
     * @param  Closure(Builder<static>): mixed|null $narrow
     * @return Collection<int, static>
     */
    public static function ownedRows(Model $owner, ?Closure $narrow = null): Collection
    {
        $query = static::query()->where(static::ownerKeyColumn(), $owner->getKey());

        if ($narrow !== null) {
            $narrow($query);
        }

        return $query->get()
            ->filter(static fn (Model $row): bool => static::rowBelongsTo($row, $owner))
            ->values()
            ->toBase();
    }

    /**
     * The rows of every owner of $owner's model type, whatever their key.
     *
     * @return Builder<static>
     */
    public static function ofOwnerType(Model $owner): Builder
    {
        return static::constrainToOwnerType(static::query(), $owner);
    }

    /**
     * $owner's row for these keys, updated or created. A row from before the
     * type column is claimed instead of leaving a second one beside it.
     *
     * @param array<string, mixed> $keys
     * @param array<string, mixed> $values
     */
    public static function updateOrCreateOwned(Model $owner, array $keys, array $values): static
    {
        $attributes = static::ownerAttributes($owner);
        $row        = static::ownedBy($owner)->where($keys)->first();

        if ($row !== null) {
            $row->fill([...$attributes, ...$values])->save();

            return $row;
        }

        return static::query()->updateOrCreate([...$attributes, ...$keys], $values);
    }

    /**
     * The rows that belong to any of $owners, in one query. Owners of
     * different model types are matched each by its own type.
     *
     * @param  Collection<int, Model> $owners
     * @return Builder<static>
     */
    public static function ownedByMany(Collection $owners): Builder
    {
        $query = static::query();

        if ($owners->isEmpty()) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(static function (Builder $any) use ($owners): void {
            foreach ($owners->groupBy(static fn (Model $owner): string => $owner::class) as $group) {
                /** @var Model $first */
                $first = $group->first();

                $any->orWhere(static function (Builder $one) use ($group, $first): void {
                    $one->whereIn(static::ownerKeyColumn(), $group->map(static fn (Model $owner): mixed => $owner->getKey())->all());

                    static::constrainToOwnerType($one, $first);
                });
            }
        });
    }

    /**
     * Whether a row belongs to $owner: the same key and the same type rules
     * {@see ownedBy()} applies in SQL. The row must be read whole: without its
     * type among the attributes, the table has none and the key decides.
     */
    public static function rowBelongsTo(Model $row, Model $owner): bool
    {
        if ((string) $row->getAttribute(static::ownerKeyColumn()) !== (string) $owner->getKey()) {
            return false;
        }

        if (! array_key_exists(static::ownerTypeColumn(), $row->getAttributes())) {
            return true;
        }

        $type = $row->getAttribute(static::ownerTypeColumn());

        if ($type === null) {
            return static::isDefaultOwner($owner);
        }

        return in_array($type, [$owner->getMorphClass(), $owner::class], true);
    }

    /**
     * The attributes that tie a row to $owner.
     *
     * @return array<string, mixed>
     */
    public static function ownerAttributes(Model $owner): array
    {
        return static::hasOwnerTypeColumn()
            ? [static::ownerKeyColumn() => $owner->getKey(), static::ownerTypeColumn() => $owner->getMorphClass()]
            : [static::ownerKeyColumn() => $owner->getKey()];
    }

    /**
     * @param  Builder<static> $query
     * @return Builder<static>
     */
    protected static function constrainToOwnerType(Builder $query, Model $owner): Builder
    {
        if (! static::hasOwnerTypeColumn()) {
            return $query;
        }

        $column = static::ownerTypeColumn();
        $types  = array_values(array_unique([$owner->getMorphClass(), $owner::class]));

        return static::isDefaultOwner($owner)
            ? $query->where(static fn (Builder $q) => $q
                ->whereIn($column, $types)
                ->orWhereNull($column))
            : $query->whereIn($column, $types);
    }

    /**
     * Drop the memoized schema check (start of a request / queued job, and
     * after a migration in tests).
     */
    public static function flushOwnerTypeColumn(): void
    {
        OptionalColumns::flush();
    }

    /**
     * Whether $owner is the default user model, which owns the untyped rows:
     * `credentials.user_model` when set, else `membership.user_model` or the
     * provider model of the guard the app booted with — the user those rows
     * were written for when one model was all there was. Never the guard of
     * this request: on `auth:client` that would hand them to the client.
     */
    protected static function isDefaultOwner(Model $owner): bool
    {
        $configured = config('kinetix.credentials.user_model');

        if (is_string($configured) && $configured !== '') {
            $defaults = [$configured];
        } else {
            $defaults = [
                config('kinetix.membership.user_model', 'App\\Models\\User'),
                HostKeys::defaultUserModelClass(),
            ];
        }

        foreach ($defaults as $default) {
            if (is_string($default) && $owner instanceof $default) {
                return true;
            }
        }

        return false;
    }

    protected static function hasOwnerTypeColumn(): bool
    {
        return OptionalColumns::has(static::class, static::ownerTypeColumn());
    }
}
