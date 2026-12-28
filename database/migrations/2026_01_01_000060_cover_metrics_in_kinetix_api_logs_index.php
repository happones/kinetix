<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lets the numbers above the API log (calls, failures, durations over a
 * period) be read from the index alone: MySQL and MariaDB otherwise fetch
 * every row of the period, bodies included.
 *
 * It starts with the columns of the listing index (000046), so it serves the
 * listing too and takes its place: an insert keeps the same number of indexes.
 * Without a `team_id` column it starts with `created_at`.
 *
 * Idempotent. `down()` puts the listing index back.
 */
return new class extends Migration
{
    private const TABLE = 'kinetix_api_logs';

    private const INDEX = 'kinetix_api_logs_metrics_index';

    private const LISTING = 'kinetix_api_logs_team_created_index';

    public function up(): void
    {
        if (! Schema::hasTable(self::TABLE) || $this->hasIndex(self::INDEX)) {
            return;
        }

        $columns = ['created_at', 'status', 'duration_ms'];

        if (Schema::hasColumn(self::TABLE, 'team_id')) {
            array_unshift($columns, 'team_id');
        }

        Schema::table(self::TABLE, function (Blueprint $table) use ($columns): void {
            $table->index($columns, self::INDEX);
        });

        // Only once its replacement is there: the listing never goes without.
        if ($this->hasIndex(self::LISTING)) {
            $this->drop(self::LISTING);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable(self::TABLE) || ! $this->hasIndex(self::INDEX)) {
            return;
        }

        if (Schema::hasColumn(self::TABLE, 'team_id') && ! $this->hasIndex(self::LISTING)) {
            Schema::table(self::TABLE, function (Blueprint $table): void {
                $table->index(['team_id', 'created_at'], self::LISTING);
            });
        }

        $this->drop(self::INDEX);
    }

    private function drop(string $index): void
    {
        Schema::table(self::TABLE, function (Blueprint $table) use ($index): void {
            $table->dropIndex($index);
        });
    }

    private function hasIndex(string $name): bool
    {
        foreach (Schema::getIndexes(self::TABLE) as $index) {
            if (strtolower($index['name']) === $name) {
                return true;
            }
        }

        return false;
    }
};
