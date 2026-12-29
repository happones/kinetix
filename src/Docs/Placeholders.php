<?php

declare(strict_types=1);

namespace Happones\Kinetix\Docs;

/**
 * `{{ name }}` in the docs: marked before a page is rendered and kept, filled
 * in for each request.
 *
 * @internal
 */
final class Placeholders
{
    /**
     * They travel through rendering as one word, so a highlighter can't split
     * them.
     */
    public static function mark(string $text): string
    {
        return (string) preg_replace('/\{\{\s*([A-Za-z][A-Za-z0-9_]*)\s*\}\}/', 'kxph__$1__kxph', $text);
    }

    /**
     * @param array<string, string>    $values
     * @param callable(string): string $escape for where the text goes
     */
    public static function fill(string $content, array $values, callable $escape): string
    {
        return (string) preg_replace_callback(
            '/kxph__([A-Za-z0-9_]+?)__kxph/',
            static fn (array $matches): string => array_key_exists($matches[1], $values) ? $escape($values[$matches[1]]) : '{{ '.$matches[1].' }}',
            $content,
        );
    }
}
