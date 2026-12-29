<?php

declare(strict_types=1);

namespace Happones\Kinetix\Markdown;

/**
 * Rendered HTML as one line of text: what search reads. Permalinks and the
 * code blocks' labels and buttons (tabs included) aren't content.
 *
 * @internal
 */
final class HtmlText
{
    public static function from(string $html): string
    {
        $html = (string) preg_replace('/<a [^>]*class="kx-md-anchor"[^>]*>.*?<\/a>|<span class="kx-code-label">.*?<\/span>|<button\b.*?<\/button>/s', ' ', $html);
        $text = html_entity_decode(strip_tags(str_replace('<', ' <', $html)), ENT_QUOTES|ENT_HTML5);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
