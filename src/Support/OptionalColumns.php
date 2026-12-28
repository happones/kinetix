<?php

declare(strict_types=1);

namespace Happones\Kinetix\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Whether a column added by a later migration is there yet. An app can
 * upgrade before it migrates: naming a missing column fails the insert, which
 * stops a log in silence or sends a webhook again.
 *
 * Only a "yes" is remembered, and only until the next request or job
 * ({@see KinetixStateReset}): a long-lived worker sees a migration or its
 * rollback without a restart.
 *
 * @internal
 */
final class OptionalColumns
{
    /** @var array<string, true> */
    private static array $found = [];

    /**
     * @param class-string<Model> $model
     */
    public static function has(string $model, string $column): bool
    {
        $record     = new $model;
        $connection = $record->getConnectionName();
        $key        = "{$connection}|{$record->getTable()}|{$column}";

        if (isset(self::$found[$key])) {
            return true;
        }

        try {
            if (! Schema::connection($connection)->hasColumn($record->getTable(), $column)) {
                return false;
            }
        } catch (Throwable) {
            return false;
        }

        return self::$found[$key] = true;
    }

    /** Forget what was found. */
    public static function flush(): void
    {
        self::$found = [];
    }
}
