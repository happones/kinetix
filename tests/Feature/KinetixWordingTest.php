<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Support\KinetixTrans;
use Happones\Kinetix\Support\KinetixWording;
use Happones\Kinetix\Tests\TestCase;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The app's own words in Kinetix's texts: what a team is called, and the
 * texts the app replaces.
 */
class KinetixWordingTest extends TestCase
{
    private const NEGOCIO = ['one' => 'negocio', 'many' => 'negocios', 'gender' => 'm'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->clean();
    }

    protected function tearDown(): void
    {
        $this->clean();

        parent::tearDown();
    }

    /** The testbench skeleton is shared: a copy left there outranks the package's. */
    private function clean(): void
    {
        File::delete(File::glob(lang_path('*/kinetix.php')));
        File::deleteDirectory(lang_path('vendor/kinetix'));
    }

    private function publish(): void
    {
        $this->artisan('vendor:publish', ['--tag' => 'kinetix-translations', '--force' => true])->assertSuccessful();
    }

    private function own(string $locale, array $texts): void
    {
        File::ensureDirectoryExists(lang_path("vendor/kinetix/{$locale}"));
        File::put(lang_path("vendor/kinetix/{$locale}/kinetix.php"), '<?php return '.var_export($texts, true).';');
    }

    /**
     * @return array<string, string>
     */
    private function published(string $locale): array
    {
        return File::getRequire(lang_path("{$locale}/kinetix.php"));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function locales(): array
    {
        $locales = array_map('basename', glob(dirname(__DIR__, 2).'/resources/lang/*', GLOB_ONLYDIR) ?: []);

        return array_combine($locales, array_map(static fn (string $locale): array => [$locale], $locales));
    }

    #[DataProvider('locales')]
    public function test_the_default_word_gives_back_every_text_that_names_the_team(string $locale): void
    {
        $shipped = require dirname(__DIR__, 2)."/resources/lang/{$locale}/kinetix.php";
        $wording = require dirname(__DIR__, 2)."/resources/wording/{$locale}.php";
        $lines   = [];

        foreach (KinetixWording::TERMS as $term) {
            $lines += KinetixWording::render($locale, $term, $wording['default']);
        }

        foreach ($lines as $key => $text) {
            $this->assertSame($shipped[$key] ?? null, $text, $key);
        }

        // A new text that names the team needs its template too. Placeholders
        // (`:team`) are its name, and the Chinese "support team" is Kinetix's.
        $stem    = ['ru' => 'команд', 'fr' => 'équipe', 'pt' => 'equipe'][$locale] ?? $wording['default']['one'];
        $missing = array_filter($shipped, static fn (string $text, string $key): bool => ! isset($lines[$key])
            && preg_match('/(?<![:\p{L}])'.preg_quote($stem, '/').'/iu', str_replace(['联系支持团队'], '', $text)) === 1, ARRAY_FILTER_USE_BOTH);

        $this->assertSame([], $missing);
    }

    #[DataProvider('locales')]
    public function test_every_preset_reads_whole_in_every_locale(string $locale): void
    {
        $wording = require dirname(__DIR__, 2)."/resources/wording/{$locale}.php";
        $this->assertSame(['organization', 'company', 'business', 'workspace'], array_keys($wording['presets']));

        foreach ($wording['presets'] as $name => $word) {
            $this->assertSame(array_keys($wording['default']), array_keys($word), $name);

            foreach (KinetixWording::TERMS as $term) {
                foreach (KinetixWording::render($locale, $term, $word) as $key => $text) {
                    $this->assertDoesNotMatchRegularExpression('/[\[\]|]|\{(one|many|genitive|dative|accusative|prepositional)/i', $text, $key);
                    $this->assertSame(
                        preg_match_all('/:[a-z]+|\{[a-z]+\}/', $text),
                        preg_match_all('/:[a-z]+|\{(?!one|many|genitive|dative|accusative|prepositional)[a-z]+\}/i', $wording[$term][$key]),
                        $key,
                    );
                }
            }
        }
    }

    public function test_the_word_agrees_with_the_text_around_it(): void
    {
        $say = static fn (string $locale, array $word, string $key): string => KinetixWording::render($locale, 'team', $word)[$key];

        $feminine = ['one' => 'organización', 'many' => 'organizaciones', 'gender' => 'f'];
        $this->assertSame('Nueva organización', $say('es', $feminine, 'teams_new'));
        $this->assertSame('Rol global (todas las organizaciones)', $say('es', $feminine, 'role_global_create_label'));
        $this->assertSame('Nuevo negocio', $say('es', self::NEGOCIO, 'teams_new'));
        $this->assertSame('Select an account', $say('en', ['one' => 'account', 'many' => 'accounts'], 'teams_select'));
        $this->assertSame('Select a unit', $say('en', ['one' => 'unit', 'many' => 'units'], 'teams_select'));
        $this->assertSame('Select an hour', $say('en', ['one' => 'hour', 'many' => 'hours', 'vowel' => true], 'teams_select'));
        $this->assertSame('Nouvel établissement', $say('fr', ['one' => 'établissement', 'many' => 'établissements', 'gender' => 'm'], 'teams_new'));
        $this->assertSame('Changer de société', $say('fr', ['one' => 'société', 'many' => 'sociétés', 'gender' => 'f'], 'teams_switch'));
    }

    public function test_a_publish_writes_the_apps_words_and_upgrade_keeps_them(): void
    {
        config(['kinetix.translations.terms.team' => ['es' => self::NEGOCIO, 'en' => 'business']]);
        $this->own('es', ['token_name_placeholder' => "p. ej. 'ERP' \\ caja", 'teams_new' => 'Abrir negocio']);

        $this->publish();

        $shipped = require dirname(__DIR__, 2).'/resources/lang/es/kinetix.php';
        $es      = $this->published('es');
        $this->assertSame('Cambiar de negocio', $es['teams_switch']);
        $this->assertSame("p. ej. 'ERP' \\ caja", $es['token_name_placeholder']);
        // The app's own text wins over the one its word gives.
        $this->assertSame('Abrir negocio', $es['teams_new']);
        // Who answers the conversations is another word.
        $this->assertSame($shipped['flow_node_handoff'], $es['flow_node_handoff']);
        $this->assertSame(array_keys($shipped), array_keys($es));
        $this->assertSame('Switch business', $this->published('en')['teams_switch']);
        $this->assertStringContainsString('チーム', $this->published('ja')['teams_switch']);

        $this->artisan('kinetix:upgrade')->assertSuccessful();
        $this->assertSame($es, $this->published('es'));

        app()->setLocale('es');
        $this->assertSame('Cambiar de negocio', __('kinetix.teams_switch'));

        // Without them, the next publish brings the shipped texts back.
        config(['kinetix.translations.terms.team' => null]);
        File::deleteDirectory(lang_path('vendor/kinetix'));
        $this->publish();
        $this->assertSame($shipped, $this->published('es'));
    }

    public function test_a_preset_name_covers_every_locale(): void
    {
        config(['kinetix.translations.terms' => ['team' => 'company', 'staff' => 'company']]);

        $this->publish();

        $this->assertSame('Nueva empresa', $this->published('es')['teams_new']);
        $this->assertSame('Neues Unternehmen', $this->published('de')['teams_new']);
        $this->assertSame('会社を選択', $this->published('ja')['teams_select']);
        $this->assertSame('Pasar a la empresa', $this->published('es')['flow_node_handoff']);
    }

    public function test_no_code_reads_a_text_that_names_the_team_past_the_published_file(): void
    {
        config(['kinetix.translations.terms.staff' => 'company']);
        $this->publish();
        app()->setLocale('es');

        $this->assertSame('Pasado a la empresa', KinetixTrans::line('kinetix.flow_sim_handoff'));

        $wording = require dirname(__DIR__, 2).'/resources/wording/en.php';
        $keys    = implode('|', array_keys([...$wording['team'], ...$wording['staff']]));

        foreach (File::allFiles(dirname(__DIR__, 2).'/src') as $file) {
            // `flow_sim_finished_` is completed with the run's status.
            $this->assertDoesNotMatchRegularExpression("/kinetix::kinetix\\.({$keys}|flow_sim_finished_)/", $file->getContents(), $file->getRelativePathname());
        }
    }

    /**
     * @return array<string, array{mixed, string}>
     */
    public static function badWords(): array
    {
        return [
            'an unknown preset' => ['negocio', "`negocio` isn't one of"],
            'no plural'         => [['es' => ['one' => 'negocio', 'gender' => 'm']], 'needs `many`'],
            'a wrong gender'    => [['es' => ['one' => 'negocio', 'many' => 'negocios', 'gender' => 'x']], '`gender` must be m, f'],
            'a placeholder'     => [['es' => ['one' => '{x}', 'many' => 'negocios', 'gender' => 'm']], "`one` can't contain"],
            'no cases'          => [['ru' => ['one' => 'филиал', 'many' => 'филиалы', 'gender' => 'm']], 'needs `genitive`'],
            'not a word'        => [['es' => 5], 'must be a preset name or an array'],
        ];
    }

    #[DataProvider('badWords')]
    public function test_a_word_that_cannot_be_used_is_left_out_and_told(mixed $word, string $problem): void
    {
        config(['kinetix.translations.terms.team' => $word]);
        $locale = is_array($word) ? array_key_first($word) : 'es';

        [$lines, $problems] = KinetixWording::lines($locale);

        $this->assertSame([], $lines);
        $this->assertCount(1, $problems);
        $this->assertStringContainsString($problem, $problems[0]);
    }

    public function test_the_doctor_tells_what_is_wrong_or_not_published_yet(): void
    {
        $this->publish();
        $this->artisan('kinetix:doctor', ['--json' => true])->doesntExpectOutputToContain('of your own texts');

        $this->own('es', ['token_nam' => 'x', 'teams_new' => 'Abrir negocio']);

        $this->artisan('kinetix:doctor', ['--json' => true])->expectsOutputToContain("`token_nam` isn't one of Kinetix's texts");
        $this->artisan('kinetix:doctor', ['--json' => true])->expectsOutputToContain('1 of your own texts');
    }

    public function test_an_app_without_english_keeps_its_words_on_upgrade(): void
    {
        config(['kinetix.translations.locales' => 'es', 'kinetix.translations.terms.team' => ['es' => self::NEGOCIO]]);
        File::ensureDirectoryExists(lang_path('es'));
        File::put(lang_path('es/kinetix.php'), '<?php return [];');

        $this->artisan('kinetix:upgrade')->expectsOutputToContain('translations')->assertSuccessful();

        $this->assertSame('Nuevo negocio', $this->published('es')['teams_new']);
    }
}
