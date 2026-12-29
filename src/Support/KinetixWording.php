<?php

declare(strict_types=1);

namespace Happones\Kinetix\Support;

use Illuminate\Support\Facades\File;

/**
 * The app's own words in Kinetix's texts: what it calls a team
 * (`kinetix.translations.terms`) and the texts it replaces
 * (`lang/vendor/kinetix/{locale}/kinetix.php`, Laravel's place for a package's
 * lines).
 *
 * They are written into the published `lang/{locale}/kinetix.php` each time it
 * is published, because the Vue messages are compiled from that file: PHP and
 * the browser read the same text, and nothing travels with the page.
 *
 * @internal
 */
final class KinetixWording
{
    /** What can be renamed: the tenant, and the people who answer conversations. */
    public const TERMS = ['team', 'staff'];

    /**
     * The order of the `[…|…]` alternatives in `resources/wording`. A locale
     * that isn't here has none.
     */
    private const VARIANTS = [
        'en' => ['consonant', 'vowel'],
        'es' => ['m', 'f'],
        'pt' => ['m', 'f'],
        'fr' => ['m', 'f', 'm-vowel', 'f-vowel'],
        'de' => ['m', 'f', 'n'],
        'ru' => ['m', 'f', 'n'],
    ];

    /** Locales where "a" or "le" changes before a vowel, and the letters that count. */
    private const VOWELS = [
        'en' => '/^[aeio]/iu',
        'fr' => '/^[aeiouhàâäéèêëîïôöùûüœæ]/iu',
    ];

    /**
     * Write the app's words into the files a publish of
     * `kinetix-translations` just wrote.
     *
     * @param  array<string, string> $paths source => target, as published
     * @return list<string>          what couldn't be applied, and why
     */
    public static function applyTo(array $paths): array
    {
        $root     = realpath(self::root('lang'));
        $problems = [];

        foreach ($paths as $source => $target) {
            if ($root === false || realpath(dirname($source)) !== $root) {
                continue;
            }

            [$lines, $found] = self::lines(basename($source));
            $problems        = [...$problems, ...$found];
            $file            = $target.'/kinetix.php';

            if ($lines === [] || ! File::exists($file)) {
                continue;
            }

            $before = (string) File::get($file);
            $after  = self::replace($before, $lines);

            if ($after !== $before) {
                File::put($file, $after);
            }
        }

        return array_values(array_unique($problems));
    }

    /**
     * The texts of a locale the app changes, the ones it wrote itself over the
     * ones its terms give, and what is wrong with them.
     *
     * @return array{0: array<string, string>, 1: list<string>}
     */
    public static function lines(string $locale): array
    {
        $shipped = self::shipped($locale);

        if ($shipped === []) {
            return [[], []];
        }

        $lines    = [];
        $problems = [];

        foreach (self::TERMS as $term) {
            [$rendered, $problem] = self::term($locale, $term);
            $lines                = [...$lines, ...$rendered];

            if ($problem !== null) {
                $problems[] = $problem;
            }
        }

        $path = "vendor/kinetix/{$locale}/kinetix.php";
        $own  = File::exists(lang_path($path)) ? File::getRequire(lang_path($path)) : [];

        foreach (is_array($own) ? $own : [] as $key => $text) {
            if (! is_string($text) || ! array_key_exists($key, $shipped)) {
                $problems[] = "lang/{$path}: `{$key}` isn't one of Kinetix's texts";

                continue;
            }

            $lines[(string) $key] = $text;
        }

        return [$lines, $problems];
    }

    /**
     * The texts a word gives in a locale, by key.
     *
     * @param  array<string, mixed>  $word one, many, gender and the cases its language needs
     * @return array<string, string>
     */
    public static function render(string $locale, string $term, array $word): array
    {
        $forms   = self::forms($locale, $word);
        $variant = self::variant($locale, $word);

        return array_map(static fn (string $template): string => strtr(
            (string) preg_replace_callback(
                '/\[([^\[\]]*)\]/u',
                static fn (array $match): string => explode('|', $match[1])[$variant] ?? '',
                $template,
            ),
            $forms,
        ), self::wording($locale)[$term] ?? []);
    }

    /**
     * @return array{0: array<string, string>, 1: string|null}
     */
    private static function term(string $locale, string $term): array
    {
        $setting = config("kinetix.translations.terms.{$term}");
        $word    = is_array($setting) ? ($setting[$locale] ?? null) : $setting;

        if ($word === null || $word === '') {
            return [[], null];
        }

        $name    = "kinetix.translations.terms.{$term}".(is_array($setting) ? ".{$locale}" : '');
        $presets = self::wording($locale)['presets'] ?? [];

        if (is_string($word)) {
            return isset($presets[$word])
                ? [self::render($locale, $term, $presets[$word]), null]
                : [[], "{$name}: `{$word}` isn't one of ".implode(', ', array_keys($presets)).'. Write your own word as an array'];
        }

        $problem = is_array($word) ? self::problem($locale, $word) : 'must be a preset name or an array';

        return $problem === null ? [self::render($locale, $term, $word), null] : [[], "{$name}: {$problem}"];
    }

    /**
     * What a word lacks to be used in a locale: exactly what the locale's own
     * default word has.
     *
     * @param array<array-key, mixed> $word
     */
    private static function problem(string $locale, array $word): ?string
    {
        foreach (array_keys(self::wording($locale)['default'] ?? []) as $form) {
            $value = $word[$form] ?? null;

            if (! is_string($value) || trim($value) === '') {
                return "needs `{$form}`";
            }

            // They mean something to the translator or to vue-i18n.
            if (preg_match('/[{}|:@\[\]]/', $value) === 1) {
                return "`{$form}` can't contain { } [ ] | : @";
            }
        }

        $genders = array_values(array_intersect(self::VARIANTS[$locale] ?? [], ['m', 'f', 'n']));

        return $genders === [] || in_array($word['gender'], $genders, true)
            ? null
            : '`gender` must be '.implode(', ', $genders);
    }

    /**
     * @param  array<string, mixed>  $word
     * @return array<string, string>
     */
    private static function forms(string $locale, array $word): array
    {
        $forms = [];

        foreach (array_keys(self::wording($locale)['default'] ?? []) as $form) {
            $value                         = (string) ($word[$form] ?? '');
            $forms['{'.$form.'}']          = $value;
            $forms['{'.ucfirst($form).'}'] = mb_strtoupper(mb_substr($value, 0, 1)).mb_substr($value, 1);
        }

        return $forms;
    }

    /**
     * @param array<string, mixed> $word
     */
    private static function variant(string $locale, array $word): int
    {
        $before = self::VOWELS[$locale] ?? null;
        $vowel  = $before !== null && ($word['vowel'] ?? preg_match($before, (string) $word['one']) === 1);
        $name   = $locale === 'en'
            ? ($vowel ? 'vowel' : 'consonant')
            : ($word['gender'] ?? 'm').($vowel ? '-vowel' : '');

        return (int) array_search($name, self::VARIANTS[$locale] ?? [], true);
    }

    /**
     * The file with some of its lines changed: the shipped files hold one
     * `'key' => 'text',` per line, so the rest stays as it was.
     *
     * @param array<string, string> $lines
     */
    private static function replace(string $php, array $lines): string
    {
        return (string) preg_replace_callback(
            '/^(\s*\'([^\']+)\'\s*=>\s*).+,(\s*)$/m',
            static fn (array $match): string => isset($lines[$match[2]])
                ? $match[1].var_export($lines[$match[2]], true).','.$match[3]
                : $match[0],
            $php,
        );
    }

    /**
     * @return array<string, string>
     */
    private static function shipped(string $locale): array
    {
        $file = self::root("lang/{$locale}/kinetix.php");

        return is_file($file) ? require $file : [];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private static function wording(string $locale): array
    {
        $file = self::root("wording/{$locale}.php");

        return is_file($file) ? require $file : [];
    }

    private static function root(string $path): string
    {
        return dirname(__DIR__, 2).'/resources/'.$path;
    }
}
