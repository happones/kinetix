<?php

declare(strict_types=1);

namespace Happones\Kinetix\Docs\OpenApi;

/**
 * Reads a document's schemas as an API reference shows them: a tree of
 * fields, a type in words, an example value.
 *
 * @internal
 *
 * @phpstan-type Field array{name: string, type: string, required: bool, description: string, allowed: array<int, string>, limits: array<string, string>, children: array<int, array<string, mixed>>}
 */
final class SchemaReader
{
    /** How deep nested objects are spelled out. */
    private const DEPTH = 4;

    public function __construct(private readonly OpenApiDocument $document) {}

    /**
     * A schema's fields, nested objects (and arrays of them) as children.
     *
     * @param  array<string, mixed> $schema unresolved: a `$ref` already being
     *                                      spelled out (a schema that contains
     *                                      itself) isn't opened again
     * @param  string               $omit   fields flagged so are left out:
     *                                      `readOnly` in a request, `writeOnly`
     *                                      in a response
     * @param  array<string, true>  $refs   the refs being spelled out
     * @return array<int, Field>
     */
    public function fields(array $schema, string $omit = '', int $depth = 0, array $refs = []): array
    {
        if (is_string($schema['$ref'] ?? null)) {
            if (isset($refs[$schema['$ref']])) {
                return [];
            }

            $refs[$schema['$ref']] = true;
        }

        $schema = $this->schema($schema);

        if (isset($schema['items'])) {
            return $this->fields((array) $schema['items'], $omit, $depth, $refs);
        }

        $fields   = [];
        $required = array_flip(array_filter((array) ($schema['required'] ?? []), 'is_string'));

        foreach ((array) ($schema['properties'] ?? []) as $name => $raw) {
            $raw      = (array) $raw;
            $property = $this->schema($raw);

            if ($omit !== '' && ! empty($property[$omit])) {
                continue;
            }

            $recursive = is_string($raw['$ref'] ?? null) && isset($refs[$raw['$ref']]);

            $fields[] = [
                ...$this->describe($property),
                'name'     => (string) $name,
                'type'     => $recursive ? $this->refName((string) $raw['$ref']) : $this->type($property),
                'required' => isset($required[$name]),
                'children' => $recursive || $depth + 1 >= self::DEPTH ? [] : $this->fields($raw, $omit, $depth + 1, $refs),
            ];
        }

        return $fields;
    }

    /**
     * What a value may be, beyond its type.
     *
     * @param  array<string, mixed>                                                                   $schema
     * @return array{description: string, allowed: array<int, string>, limits: array<string, string>}
     */
    public function describe(array $schema): array
    {
        $schema = $this->schema($schema);
        $items  = isset($schema['items']) ? $this->schema((array) $schema['items']) : [];
        $limits = [];

        foreach (['default', 'minimum', 'maximum', 'minLength', 'maxLength'] as $limit) {
            if (is_scalar($schema[$limit] ?? null)) {
                $limits[$limit] = self::literal($schema[$limit]);
            }
        }

        return [
            'description' => trim((string) ($schema['description'] ?? '')),
            'allowed'     => array_map(self::literal(...), array_values((array) ($schema['enum'] ?? $items['enum'] ?? []))),
            'limits'      => $limits,
        ];
    }

    /**
     * `string`, `integer | null`, `Product[]`, `string (uuid)`.
     *
     * @param array<string, mixed> $schema
     */
    public function type(array $schema): string
    {
        $schema = $this->schema($schema);
        $types  = [];

        foreach (['oneOf', 'anyOf'] as $key) {
            foreach ((array) ($schema[$key] ?? []) as $each) {
                $types[] = $this->type((array) $each);
            }
        }

        if ($types === []) {
            foreach ((array) ($schema['type'] ?? (isset($schema['properties']) ? 'object' : (isset($schema['items']) ? 'array' : 'any'))) as $type) {
                $types[] = match (true) {
                    $type === 'array'                            => $this->listOf((array) ($schema['items'] ?? [])),
                    isset($schema['format']) && $type !== 'null' => $type.' ('.$schema['format'].')',
                    default                                      => (string) $type,
                };
            }
        }

        if (! empty($schema['nullable'])) {
            $types[] = 'null';
        }

        return implode(' | ', array_unique($types));
    }

    /**
     * An example value: the schema's own, else one built from its type.
     *
     * @param array<string, mixed> $schema unresolved (see fields())
     * @param string               $omit   see fields()
     * @param array<string, true>  $refs
     */
    public function example(array $schema, string $omit = '', int $depth = 0, array $refs = []): mixed
    {
        if (is_string($schema['$ref'] ?? null)) {
            $refs[$schema['$ref']] = true;
        }

        $schema = $this->schema($schema);

        if (array_key_exists('example', $schema)) {
            return $schema['example'];
        }

        if (is_array($schema['examples'] ?? null) && $schema['examples'] !== []) {
            return array_values($schema['examples'])[0];
        }

        foreach (['default', 'const'] as $key) {
            if (array_key_exists($key, $schema)) {
                return $schema[$key];
            }
        }

        if (is_array($schema['enum'] ?? null) && $schema['enum'] !== []) {
            return array_values($schema['enum'])[0];
        }

        foreach (['oneOf', 'anyOf'] as $key) {
            if (is_array($schema[$key] ?? null) && $schema[$key] !== []) {
                return $this->example((array) array_values($schema[$key])[0], $omit, $depth, $refs);
            }
        }

        if ($depth > 5) {
            return null;
        }

        $type = is_array($schema['type'] ?? null) ? (array_values($schema['type'])[0] ?? null) : ($schema['type'] ?? null);

        return match (true) {
            // A property that would contain its own schema again is left out.
            $type === 'object' || isset($schema['properties']) => (object) array_map(
                fn ($property) => $this->example((array) $property, $omit, $depth + 1, $refs),
                array_filter(
                    (array) ($schema['properties'] ?? []),
                    fn ($property): bool => ! (is_array($property) && is_string($property['$ref'] ?? null) && isset($refs[$property['$ref']]))
                        && ($omit === '' || empty($this->document->resolve((array) $property)[$omit])),
                ),
            ),
            $type === 'array'   => $this->exampleItems((array) ($schema['items'] ?? []), $omit, $depth, $refs),
            $type === 'integer' => (int) ($schema['minimum'] ?? 1),
            $type === 'number'  => $schema['minimum'] ?? 1.5,
            $type === 'boolean' => true,
            $type === 'string'  => match ($schema['format'] ?? null) {
                'date-time'  => '2026-01-01T09:00:00Z',
                'date'       => '2026-01-01',
                'email'      => 'ada@example.com',
                'uuid'       => '3f2b8c1e-7d4a-4e9b-9c2f-1a2b3c4d5e6f',
                'uri', 'url' => 'https://example.com',
                default      => 'string',
            },
            default => null,
        };
    }

    /**
     * A media object's example: its own, its first named one, else its
     * schema's.
     *
     * @param array<string, mixed> $media
     */
    public function mediaExample(array $media, string $omit): mixed
    {
        if (array_key_exists('example', $media)) {
            return $media['example'];
        }

        foreach ((array) ($media['examples'] ?? []) as $example) {
            $example = $this->document->resolve((array) $example);

            if (array_key_exists('value', $example)) {
                return $example['value'];
            }
        }

        return $this->example((array) ($media['schema'] ?? []), $omit);
    }

    /**
     * A file to upload (or a list of them).
     *
     * @param array<string, mixed> $schema
     */
    public function isFile(array $schema): bool
    {
        $schema = $this->schema($schema);

        if (isset($schema['items'])) {
            return $this->isFile((array) $schema['items']);
        }

        return ($schema['format'] ?? null) === 'binary' || ($schema['contentMediaType'] ?? null) === 'application/octet-stream';
    }

    /**
     * A schema with its `$ref` followed and its `allOf` folded in (properties
     * and required lists joined).
     *
     * @param  array<string, mixed> $schema
     * @return array<string, mixed>
     */
    public function schema(array $schema): array
    {
        $schema = $this->document->resolve($schema);

        if (! is_array($schema['allOf'] ?? null)) {
            return $schema;
        }

        $merged = array_diff_key($schema, ['allOf' => true]);
        $single = count($schema['allOf']) === 1;

        foreach ($schema['allOf'] as $part) {
            $part = $this->schema((array) $part);

            $properties = array_replace((array) ($merged['properties'] ?? []), (array) ($part['properties'] ?? []));
            $required   = [...(array) ($merged['required'] ?? []), ...(array) ($part['required'] ?? [])];
            // One part is the schema under another name; of several, each only
            // adds fields (one part's example isn't the whole's).
            $inherited = $single ? $part : array_intersect_key($part, ['type' => true]);
            $merged    = [...$inherited, ...$merged, 'properties' => $properties, 'required' => $required];
        }

        if ($merged['properties'] === []) {
            unset($merged['properties'], $merged['required']);
        }

        return $merged;
    }

    /**
     * @param array<string, mixed> $items
     */
    private function listOf(array $items): string
    {
        $type = is_string($items['$ref'] ?? null) ? $this->refName($items['$ref']) : $this->type($items);

        return (str_contains($type, ' ') ? "({$type})" : $type).'[]';
    }

    /**
     * @param  array<string, mixed> $items
     * @param  array<string, true>  $refs
     * @return array<int, mixed>
     */
    private function exampleItems(array $items, string $omit, int $depth, array $refs): array
    {
        // A list of the schema being spelled out would never end.
        if (is_string($items['$ref'] ?? null) && isset($refs[$items['$ref']])) {
            return [];
        }

        return array_filter([$this->example($items, $omit, $depth + 1, $refs)], static fn ($item): bool => $item !== null);
    }

    /**
     * `#/components/schemas/Product` → `Product`.
     */
    private function refName(string $ref): string
    {
        return (string) substr((string) strrchr($ref, '/'), 1);
    }

    private static function literal(mixed $value): string
    {
        return is_string($value) ? $value : (string) json_encode($value, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
    }
}
