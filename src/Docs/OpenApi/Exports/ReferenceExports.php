<?php

declare(strict_types=1);

namespace Happones\Kinetix\Docs\OpenApi\Exports;

use Composer\InstalledVersions;
use Happones\Kinetix\Docs\DocsManager;
use Happones\Kinetix\Docs\OpenApi\ApiReference;
use Happones\Kinetix\Docs\OpenApi\ApiReferences;
use Happones\Kinetix\Docs\OpenApi\OpenApiDocument;
use Happones\Kinetix\Docs\OpenApi\ReferenceTranslations;
use Happones\Kinetix\Docs\Placeholders;
use Happones\Kinetix\Support\ConfigCallback;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * An API reference as a file: a Postman collection or an OpenAPI document,
 * with what its pages publish.
 *
 * @internal
 */
final class ReferenceExports
{
    public const POSTMAN = 'postman';

    public const OPENAPI = 'openapi';

    public const FORMATS = [self::POSTMAN, self::OPENAPI];

    public function __construct(private readonly DocsManager $docs, private readonly ApiReferences $references) {}

    /**
     * The formats a section offers to download, in the configured order.
     *
     * @return array<int, string>
     */
    public function formats(string $section): array
    {
        $reference = $this->references->get($section);

        if ($reference === null) {
            return [];
        }

        return array_values(array_intersect($reference->downloads ?? (array) config('kinetix.docs.reference.downloads', self::FORMATS), self::FORMATS));
    }

    /**
     * The file, as JSON; null when the section has no document to read.
     *
     * @return array{name: string, content: string}|null
     */
    public function make(string $section, string $format, ?string $locale = null, ?Request $request = null): ?array
    {
        $reference = $this->references->get($section);
        $document  = $reference !== null ? $this->references->document($reference) : null;

        if ($reference === null || $document === null || $document->tags() === []) {
            return null;
        }

        $locale  = $this->docs->locale($locale);
        $title   = $reference->title ?? (is_string($document->info()['title'] ?? null) ? $document->info()['title'] : $section);
        $content = $format === self::OPENAPI
            ? Placeholders::mark(self::json(OpenApiExport::of($document)))
            : $this->collection($reference, $document, $title, $locale);

        // The reader's own values, as on the pages: never kept.
        $content = Placeholders::fill($content, $this->docs->placeholders($request), static fn (string $value): string => substr(self::json($value), 1, -1));
        $change  = $format === self::POSTMAN ? ConfigCallback::resolve(config('kinetix.docs.reference.postman')) : null;

        if ($change !== null) {
            $changed = $change(json_decode($content, true), $section);
            $content = is_array($changed) ? self::json($changed) : $content;
        }

        return [
            'name'    => (Str::slug($title) ?: $section).($format === self::POSTMAN ? '.postman_collection.json' : '.openapi.json'),
            'content' => $content,
        ];
    }

    private function collection(ApiReference $reference, OpenApiDocument $document, string $title, string $locale): string
    {
        $path  = ReferenceTranslations::path($this->docs->path(), $locale, $reference->section);
        $build = function () use ($reference, $document, $title, $locale, $path): string {
            $lines = ReferenceTranslations::read($path);
            $text  = static fn (string $text): string => Placeholders::mark($lines->translate($text));

            return self::json((new PostmanExport($document, $locale, $text))->collection(config('app.url').'#'.$reference->section, $text($title)));
        };

        $cache = $this->references->cache();

        if ($cache === null) {
            return $build();
        }

        $key     = "kinetix.docs.postman:{$reference->section}:{$locale}";
        $version = $this->references->version($reference, $path).':'.self::package();
        $held    = $cache->get($key);

        // One entry per section and language, replaced when the API changes.
        if (is_array($held) && ($held['version'] ?? null) === $version && is_string($held['content'] ?? null)) {
            return $held['content'];
        }

        $content = $build();
        $cache->forever($key, ['version' => $version, 'content' => $content]);

        return $content;
    }

    private static function package(): string
    {
        return InstalledVersions::isInstalled('happones/kinetix') ? (string) InstalledVersions::getReference('happones/kinetix') : 'dev';
    }

    private static function json(mixed $value): string
    {
        return json_encode($value, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_PRESERVE_ZERO_FRACTION|JSON_THROW_ON_ERROR);
    }
}
