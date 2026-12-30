<?php

declare(strict_types=1);

namespace Happones\Kinetix\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the owner's model TYPE to a table that keyed its rows by `user_id`
 * alone, so the accounts of two models that sign in (a `Client` #1 and a
 * `User` #1) stop sharing a row. Existing rows keep a null type and stay with
 * the default user model ({@see Concerns\OwnedByModelType}).
 *
 * Every step checks what's already there, and a new unique key is added
 * before the old one goes: a run that stops halfway is finished by the next
 * one and never leaves the table without its key. Published migrations call
 * this class, so its signatures don't change.
 */
final class OwnerTypeColumn
{
    public const COLUMN = 'user_type';

    /**
     * @param array<string, list<string>> $uniques the new keys, by index name:
     *                                             the columns each had before
     *                                             the type joined them. Names
     *                                             are given because the
     *                                             generated ones can run past
     *                                             MySQL's 64 characters.
     */
    public static function add(string $table, array $uniques = []): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        if (! Schema::hasColumn($table, self::COLUMN)) {
            Schema::table($table, static function (Blueprint $blueprint): void {
                $blueprint->string(self::COLUMN, 191)->nullable()->after('user_id');
            });
        }

        foreach ($uniques as $name => $columns) {
            $typed = [...$columns, self::COLUMN];

            if (! Schema::hasColumns($table, $columns)) {
                continue;
            }

            if (self::uniqueOn($table, $typed) === null) {
                Schema::table($table, static fn (Blueprint $blueprint) => $blueprint->unique($typed, $name));
            }

            self::dropUniqueOn($table, $columns);
        }
    }

    /**
     * Undo {@see add()}. The old keys come back first: when two models already
     * hold a row under the same id this fails there, before anything is lost.
     *
     * @param array<string, list<string>> $uniques
     */
    public static function drop(string $table, array $uniques = []): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, self::COLUMN)) {
            return;
        }

        foreach ($uniques as $columns) {
            if (Schema::hasColumns($table, $columns) && self::uniqueOn($table, $columns) === null) {
                Schema::table($table, static fn (Blueprint $blueprint) => $blueprint->unique($columns));
            }
        }

        foreach ($uniques as $columns) {
            self::dropUniqueOn($table, [...$columns, self::COLUMN]);
        }

        Schema::table($table, static fn (Blueprint $blueprint) => $blueprint->dropColumn(self::COLUMN));
    }

    /**
     * @param list<string> $columns
     */
    private static function dropUniqueOn(string $table, array $columns): void
    {
        $name = self::uniqueOn($table, $columns);

        if ($name !== null) {
            Schema::table($table, static fn (Blueprint $blueprint) => $blueprint->dropUnique($name));
        }
    }

    /**
     * The name of the table's unique index on exactly these columns, if any.
     *
     * @param list<string> $columns
     */
    private static function uniqueOn(string $table, array $columns): ?string
    {
        foreach (Schema::getIndexes($table) as $index) {
            if ($index['unique'] && ! $index['primary'] && $index['columns'] === $columns) {
                return $index['name'];
            }
        }

        return null;
    }
}
