<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Integration;

use Happones\Kinetix\Support\OwnerTypeColumn;
use Happones\Kinetix\Tests\TestCase;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Moves the per-user tables' unique keys onto key + type on a real engine,
 * where an index name or an index row can be too long. Skipped unless
 * KINETIX_DB_INTEGRATION is mysql, mariadb or pgsql (see
 * {@see QueryBudgetEngineTest} for the variables); the database must be
 * disposable, and every table it creates is dropped.
 */
class OwnerTypeColumnEngineTest extends TestCase
{
    /** Table, columns of a unique key before the type joins them. */
    private const KEYS = [
        ['kinetix_accessibility', ['user_id']],
        ['kinetix_announcement_views', ['user_id', 'team_id']],
        ['kinetix_announcement_dismissals', ['user_id', 'announcement_id']],
        ['kinetix_tour_state', ['user_id', 'tour_id']],
        ['kinetix_onboarding', ['user_id', 'team_id']],
        ['kinetix_dismissals', ['user_id', 'key']],
        ['kinetix_wizard_completions', ['user_id', 'team_id', 'slug']],
        ['kinetix_connected_accounts', ['provider', 'provider_id']],
        ['kinetix_connected_accounts', ['user_id', 'provider']],
    ];

    private const CREATE = ['000006', '000007', '000008', '000009', '000013', '000014', '000028', '000029', '000023', '000036'];

    private const TYPES = ['000062', '000063', '000064', '000065', '000066', '000067', '000068', '000069'];

    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $engine = (string) getenv('KINETIX_DB_INTEGRATION');

        if (! in_array($engine, ['mysql', 'mariadb', 'pgsql'], true)) {
            return;
        }

        $app['config']->set('database.connections.engine', [
            'driver'   => $engine,
            'host'     => (string) getenv('DB_HOST'),
            'port'     => (string) (getenv('DB_PORT') ?: ($engine === 'pgsql' ? '5432' : '3306')),
            'database' => (string) getenv('DB_DATABASE'),
            'username' => (string) getenv('DB_USERNAME'),
            'password' => (string) getenv('DB_PASSWORD'),
            'charset'  => $engine === 'pgsql' ? 'utf8' : 'utf8mb4',
            'prefix'   => 'kxit_',
        ]);
        $app['config']->set('database.default', 'engine');
        // The widest key a host can have.
        $app['config']->set('kinetix.key_types.user', 'string');
    }

    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') !== 'engine') {
            $this->markTestSkipped('Set KINETIX_DB_INTEGRATION=mysql|mariadb|pgsql to run the engine tests.');
        }

        $this->dropTables();
        $this->migrate(self::CREATE);
    }

    protected function tearDown(): void
    {
        if (config('database.default') === 'engine') {
            $this->dropTables();
        }

        parent::tearDown();
    }

    private function dropTables(): void
    {
        foreach ([...array_column(self::KEYS, 0), 'kinetix_saved_views', 'kinetix_announcements'] as $table) {
            Schema::dropIfExists($table);
        }
    }

    /**
     * @param list<string> $numbers
     */
    private function migrate(array $numbers, string $direction = 'up'): void
    {
        foreach ($numbers as $number) {
            $files = glob(__DIR__."/../../database/migrations/2026_01_01_{$number}_*.php");
            $this->assertIsArray($files);
            $this->assertCount(1, $files);

            (require $files[0])->{$direction}();
        }
    }

    /**
     * @param list<string> $columns
     */
    private function hasUnique(string $table, array $columns): bool
    {
        foreach (Schema::getIndexes($table) as $index) {
            if ($index['unique'] && $index['columns'] === $columns) {
                return true;
            }
        }

        return false;
    }

    public function test_the_keys_move_to_the_type_and_back(): void
    {
        $this->migrate(self::TYPES);
        $this->migrate(self::TYPES);

        foreach (self::KEYS as [$table, $columns]) {
            $this->assertTrue($this->hasUnique($table, [...$columns, OwnerTypeColumn::COLUMN]), $table);
            $this->assertFalse($this->hasUnique($table, $columns), $table);
        }

        $this->migrate(self::TYPES, 'down');

        foreach (self::KEYS as [$table, $columns]) {
            $this->assertTrue($this->hasUnique($table, $columns), $table);
            $this->assertFalse(Schema::hasColumn($table, OwnerTypeColumn::COLUMN), $table);
        }
    }

    public function test_undoing_it_over_rows_of_two_models_fails_and_loses_nothing(): void
    {
        $this->migrate(self::TYPES);

        foreach (['App\\Models\\User', 'App\\Models\\Client'] as $type) {
            DB::table('kinetix_dismissals')->insert(['user_id' => '1', 'user_type' => $type, 'key' => 'beta']);
        }

        try {
            $this->migrate(['000066'], 'down');
            $this->fail('Two people were merged into one row.');
        } catch (UniqueConstraintViolationException) {
            $this->assertSame(2, DB::table('kinetix_dismissals')->distinct()->count('user_type'));
            $this->assertTrue($this->hasUnique('kinetix_dismissals', ['user_id', 'key', OwnerTypeColumn::COLUMN]));
        }
    }
}
