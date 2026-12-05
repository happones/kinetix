<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Unit;

use Happones\Kinetix\KinetixServiceProvider;
use Happones\Kinetix\Support\KinetixConfig;
use Happones\Kinetix\Tests\TestCase;

/**
 * The app's config/kinetix.php is merged over the package defaults key by
 * key, so a published copy never misses keys added inside its sections.
 */
class KinetixConfigTest extends TestCase
{
    public function test_a_key_missing_inside_a_section_takes_the_package_default(): void
    {
        $merged = KinetixConfig::merge(
            ['inbox' => ['enabled' => false, 'mirror_sent' => true, 'poll' => ['list' => 10, 'thread' => 5]]],
            ['inbox' => ['enabled' => true, 'poll' => ['list' => 30]]],
        );

        $this->assertSame(
            ['inbox' => ['enabled' => true, 'mirror_sent' => true, 'poll' => ['list' => 30, 'thread' => 5]]],
            $merged,
        );
    }

    public function test_a_whole_missing_section_takes_the_package_default(): void
    {
        $this->assertSame(
            ['teams' => true, 'tags' => ['enabled' => false]],
            KinetixConfig::merge(['teams' => false, 'tags' => ['enabled' => false]], ['teams' => true]),
        );
    }

    public function test_scalars_null_and_false_from_the_app_win(): void
    {
        $merged = KinetixConfig::merge(
            ['a' => 'x', 'b' => 5, 'c' => true, 'd' => ['ttl' => 60]],
            ['a' => null, 'b' => 0, 'c' => false, 'd' => false],
        );

        $this->assertSame(['a' => null, 'b' => 0, 'c' => false, 'd' => false], $merged);
    }

    public function test_a_list_replaces_the_default_list_whole(): void
    {
        $merged = KinetixConfig::merge(
            ['tenancy' => ['team_parameters' => ['team']], 'middleware' => ['web', 'auth'], 'blocked' => ['php', 'svg', 'js']],
            ['tenancy' => ['team_parameters' => []], 'middleware' => ['web'], 'blocked' => ['php']],
        );

        $this->assertSame(
            ['tenancy' => ['team_parameters' => []], 'middleware' => ['web'], 'blocked' => ['php']],
            $merged,
        );
    }

    public function test_an_empty_array_from_the_app_wins_over_a_default_map(): void
    {
        $this->assertSame(
            ['labels' => []],
            KinetixConfig::merge(['labels' => ['switch' => 'a', 'create' => 'b']], ['labels' => []]),
        );
    }

    public function test_an_older_callable_list_shape_is_kept_whole(): void
    {
        $defaults = ['permissions' => ['owner_bypass' => ['using' => null, 'only' => null, 'except' => []]]];

        $this->assertSame(
            ['permissions' => ['owner_bypass' => ['App\\Bypass', 'check']]],
            KinetixConfig::merge($defaults, ['permissions' => ['owner_bypass' => ['App\\Bypass', 'check']]]),
        );
        $this->assertSame(
            ['permissions' => ['owner_bypass' => true]],
            KinetixConfig::merge($defaults, ['permissions' => ['owner_bypass' => true]]),
        );
        $this->assertSame(
            ['permissions' => ['owner_bypass' => ['using' => true, 'only' => null, 'except' => []]]],
            KinetixConfig::merge($defaults, ['permissions' => ['owner_bypass' => ['using' => true]]]),
        );
    }

    public function test_an_entry_set_keeps_only_the_apps_entries_and_merges_each_one(): void
    {
        $defaults = [
            'locale'   => ['enabled' => false, 'locales' => ['en' => 'English', 'es' => 'Español', 'de' => 'Deutsch']],
            'channels' => ['providers' => [
                'whatsapp' => ['enabled' => true, 'qr_ttl' => 30, 'typing' => ['enabled' => false, 'min_ms' => 800]],
                'telegram' => ['enabled' => true, 'timeout' => 10],
            ]],
        ];

        $merged = KinetixConfig::merge($defaults, [
            'locale'   => ['locales' => ['es' => 'Español']],
            'channels' => ['providers' => ['whatsapp' => ['qr_ttl' => 60, 'typing' => ['enabled' => true]]]],
        ]);

        $this->assertSame(['enabled' => false, 'locales' => ['es' => 'Español']], $merged['locale']);
        $this->assertSame(
            ['whatsapp' => ['enabled' => true, 'qr_ttl' => 60, 'typing' => ['enabled' => true, 'min_ms' => 800]]],
            $merged['channels']['providers'],
        );
    }

    public function test_a_column_mapping_is_replaced_whole(): void
    {
        $defaults = ['locations' => ['providers' => ['world' => [
            'driver'     => 'database',
            'connection' => null,
            'countries'  => ['table' => 'countries', 'key' => 'id', 'name' => 'name', 'active' => 'status'],
        ]]]];

        $merged = KinetixConfig::merge($defaults, ['locations' => ['providers' => ['world' => [
            'connection' => 'geo',
            'countries'  => ['table' => 'paises', 'key' => 'id', 'name' => 'nombre'],
        ]]]]);

        // The provider entry is merged; its own column mapping is not.
        $this->assertSame([
            'driver'     => 'database',
            'connection' => 'geo',
            'countries'  => ['table' => 'paises', 'key' => 'id', 'name' => 'nombre'],
        ], $merged['locations']['providers']['world']);
    }

    public function test_every_entry_set_names_a_map_of_the_package_config(): void
    {
        $defaults = require __DIR__.'/../../config/kinetix.php';

        foreach (KinetixConfig::ENTRY_SETS as $path) {
            $value = data_get($defaults, $path);

            $this->assertIsArray($value, $path);
            $this->assertNotSame([], $value, $path);
            $this->assertFalse(array_is_list($value), $path);
        }
    }

    public function test_keys_the_package_does_not_know_are_kept(): void
    {
        $this->assertSame(
            ['tags' => ['enabled' => true, 'mine' => 1], 'custom' => ['x' => 1]],
            KinetixConfig::merge(['tags' => ['enabled' => false]], ['tags' => ['enabled' => true, 'mine' => 1], 'custom' => ['x' => 1]]),
        );
    }

    public function test_the_provider_fills_a_partial_app_config_with_every_package_key(): void
    {
        $package = require __DIR__.'/../../config/kinetix.php';

        config()->set('kinetix', ['teams' => true, 'inbox' => ['enabled' => true], 'locale' => ['locales' => ['es' => 'Español']]]);

        $provider = new KinetixServiceProvider($this->app);
        (fn () => $this->mergeKinetixConfig())->call($provider);

        $this->assertTrue(config('kinetix.teams'));
        $this->assertTrue(config('kinetix.inbox.enabled'));
        $this->assertSame($package['inbox']['mirror_sent'], config('kinetix.inbox.mirror_sent'));
        $this->assertSame($package['tenancy']['team_parameters'], config('kinetix.tenancy.team_parameters'));
        $this->assertSame(['es' => 'Español'], config('kinetix.locale.locales'));
        $this->assertSame(array_keys($package), array_keys((array) config('kinetix')));
    }

    /**
     * The reference file stays a reference: a key's explanation is at most a
     * few lines, the rest lives in the docs page its section header names.
     */
    public function test_config_comments_stay_short(): void
    {
        $lines   = file(__DIR__.'/../../config/kinetix.php', FILE_IGNORE_NEW_LINES) ?: [];
        $start   = (int) array_search('return [', $lines, true);
        $run     = 0;
        $longest = [0, 0];

        foreach (array_slice($lines, $start, preserve_keys: true) as $number => $line) {
            // Prose comments only: commented-out code and section rules don't count.
            $prose = preg_match('~^\s*//(?!\s*[\'\[\]]|\s*@var|\s*──)~u', $line) === 1;
            $run   = $prose ? $run + 1 : 0;

            if ($run > $longest[0]) {
                $longest = [$run, $number + 1];
            }
        }

        $this->assertLessThanOrEqual(4, $longest[0], "A comment of {$longest[0]} lines ends at config/kinetix.php:{$longest[1]}.");
        $this->assertDoesNotMatchRegularExpression('~^\s*/\*~m', implode("\n", array_slice($lines, $start)), 'Use // comments inside the array.');
    }

    public function test_the_published_stub_changes_nothing_by_itself(): void
    {
        $this->assertSame([], require __DIR__.'/../../config/stubs/kinetix.php');
    }
}
