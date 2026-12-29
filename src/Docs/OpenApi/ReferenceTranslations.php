<?php

declare(strict_types=1);

namespace Happones\Kinetix\Docs\OpenApi;

/**
 * An API document's texts in another language: a JSON file with the original
 * text as the key, like Laravel's `lang/es.json`, in
 * `{docs path}/{locale}/{section}/_openapi.json`. A text whose original
 * changed is untranslated again, instead of saying what the API used to do.
 *
 * @internal
 */
final readonly class ReferenceTranslations
{
    /**
     * @param array<string, string> $lines
     */
    private function __construct(private array $lines, public bool $exists) {}

    public static function path(string $docsPath, string $locale, string $section): string
    {
        return "{$docsPath}/{$locale}/{$section}/_openapi.json";
    }

    public static function read(string $path): self
    {
        $lines = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        return new self(
            array_filter(is_array($lines) ? $lines : [], static fn ($line): bool => is_string($line) && trim($line) !== ''),
            is_array($lines),
        );
    }

    public function translate(string $text): string
    {
        return $this->lines[trim($text)] ?? $text;
    }

    /**
     * @param  array<int, string> $texts
     * @return array<int, string>
     */
    public function missing(array $texts): array
    {
        return array_values(array_filter($texts, fn (string $text): bool => ! isset($this->lines[$text])));
    }
}
