<?php

declare(strict_types=1);

namespace Happones\Kinetix\Docs\OpenApi\Exports;

use Happones\Kinetix\Docs\OpenApi\OpenApiDocument;

/**
 * The OpenAPI document to download: what the reference pages publish and
 * nothing else. The schemas no endpoint uses, webhooks, the other servers and
 * the `x-` extensions (notes for a team's own tools) have no page, so they
 * don't go out in the file either.
 *
 * @internal
 */
final class OpenApiExport
{
    /** Keys whose value is a map named by the author, not by OpenAPI. */
    private const MAPS = ['paths', 'properties', 'patternProperties', 'schemas', 'responses', 'parameters', 'examples', 'requestBodies', 'headers', 'securitySchemes', 'links', 'callbacks', 'content', 'encoding', 'variables', 'mapping', 'scopes', '$defs', 'dependentSchemas', 'pathItems'];

    /** Keys that hold data, not a part of the document. */
    private const DATA = ['example', 'default', 'const', 'enum', 'value'];

    /** Keys whose empty value is a list; any other empty one is an object. */
    private const LISTS = ['security', 'tags', 'parameters', 'required', 'enum', 'servers', 'allOf', 'anyOf', 'oneOf', 'prefixItems', 'type', 'examples'];

    /**
     * @return array<string, mixed>
     */
    public static function of(OpenApiDocument $document): array
    {
        $spec            = self::published($document)->spec;
        $spec['servers'] = [['url' => $document->baseUrl()]];

        if (($spec['components'] ?? null) === []) {
            unset($spec['components']);
        }

        /** @var array<string, mixed> */
        return (array) self::node($spec, '', named: false);
    }

    /**
     * Without what no page shows: an operation's own servers and callbacks,
     * and the tags and ways in that only the paths left out used.
     */
    private static function published(OpenApiDocument $document): OpenApiDocument
    {
        $spec    = $document->spec;
        $tags    = array_column($document->tags(), 'name');
        $schemes = self::schemes($spec['security'] ?? []);

        foreach ((array) ($spec['paths'] ?? []) as $path => $item) {
            unset($item['servers']);

            foreach ((array) $item as $method => $operation) {
                if (is_array($operation) && in_array($method, OpenApiDocument::METHODS, true)) {
                    unset($operation['servers'], $operation['callbacks']);
                    $item[$method] = $operation;
                    $schemes       = [...$schemes, ...self::schemes($operation['security'] ?? [])];
                }
            }

            $spec['paths'][$path] = $item;
        }

        if (isset($spec['tags'])) {
            $spec['tags'] = array_values(array_filter((array) $spec['tags'], static fn ($tag): bool => in_array($tag['name'] ?? null, $tags, true)));
        }

        if (isset($spec['components']['securitySchemes'])) {
            $spec['components']['securitySchemes'] = array_intersect_key((array) $spec['components']['securitySchemes'], array_flip($schemes));
        }

        return (new OpenApiDocument($spec, $document->path))->only(['*']);
    }

    /**
     * @return array<int, string> the names a `security` list asks for
     */
    private static function schemes(mixed $security): array
    {
        $names = [];

        foreach ((array) $security as $requirement) {
            foreach (array_keys((array) $requirement) as $name) {
                $names[] = (string) $name;
            }
        }

        return $names;
    }

    /**
     * @param array<array-key, mixed> $node
     */
    private static function node(array $node, string $of, bool $named): mixed
    {
        // Read from JSON, `{}` and `[]` are the same empty array.
        if ($node === []) {
            return in_array($of, self::LISTS, true) && ! $named ? [] : (object) [];
        }

        $list = array_is_list($node);
        $map  = ! $named && ! $list && in_array($of, self::MAPS, true);
        $out  = [];

        foreach ($node as $key => $value) {
            if (! $list && ! $map && is_string($key) && str_starts_with($key, 'x-')) {
                continue;
            }

            $out[$key] = match (true) {
                ! is_array($value)                                    => $value,
                ! $list && ! $map && in_array($key, self::DATA, true) => $value,
                // The scopes a requirement asks for: `{"bearer": []}`.
                $list && ! $named && $of === 'security' => (object) $value,
                $list                                   => self::node($value, '', named: false),
                default                                 => self::node($value, (string) $key, named: $map),
            };
        }

        // `{"0": …}` would come out as a list.
        return $map ? (object) $out : $out;
    }
}
