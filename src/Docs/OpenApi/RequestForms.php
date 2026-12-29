<?php

declare(strict_types=1);

namespace Happones\Kinetix\Docs\OpenApi;

use Closure;
use Happones\Kinetix\Docs\OpenApi\Samples\SampleRequest;
use Happones\Kinetix\Docs\Placeholders;
use Happones\Kinetix\Markdown\HeadingSlug;

/**
 * A resource's endpoints as forms to fill in and send: what the console needs
 * to know of each, by the id its heading has on the page.
 *
 * @internal
 */
final class RequestForms
{
    private readonly OperationReader $operations;

    /**
     * @param Closure(string): string $text a text of the document, in the reader's language
     */
    public function __construct(private readonly OpenApiDocument $document, private readonly Closure $text)
    {
        $this->operations = new OperationReader($document);
    }

    /**
     * @param  array{operations: array<int, array<string, mixed>>, ...} $tag
     * @return array<string, array<string, mixed>>
     */
    public function of(array $tag): array
    {
        $taken = [];
        $forms = [];

        foreach ($tag['operations'] as $operation) {
            $id         = HeadingSlug::unique(OperationReader::title($operation, static fn (string $text): string => $text), $taken);
            $forms[$id] = $this->form($operation);
        }

        return $forms;
    }

    /**
     * @param  array<string, mixed> $operation
     * @return array<string, mixed>
     */
    private function form(array $operation): array
    {
        [$type, $media] = $this->operations->content((array) ($operation['requestBody'] ?? []));
        $sample         = $this->operations->request($operation, $type, $media);

        return [
            'title'      => OperationReader::title($operation, $this->text),
            'method'     => $sample->method,
            'baseUrl'    => $this->document->baseUrl(),
            'path'       => (string) $operation['path'],
            'headers'    => (object) $sample->headers,
            'parameters' => $this->parameters($operation),
            'body'       => $this->body($sample),
            'auth'       => $this->auth($operation),
        ];
    }

    /**
     * @param  array<string, mixed>             $operation
     * @return array<int, array<string, mixed>>
     */
    private function parameters(array $operation): array
    {
        $parameters = [];

        foreach ($this->operations->parameters($operation) as $parameter) {
            // A page can't set a cookie of a request.
            if (! in_array($parameter['in'] ?? null, ['path', 'query', 'header'], true)) {
                continue;
            }

            $schema   = (array) ($parameter['schema'] ?? []);
            $required = ! empty($parameter['required']) || $parameter['in'] === 'path';
            $given    = $this->operations->given($parameter);

            $parameters[] = [
                'in'          => $parameter['in'],
                'name'        => (string) $parameter['name'],
                'type'        => $this->operations->schemas->type($schema),
                'required'    => $required,
                'description' => ($this->text)(trim((string) ($parameter['description'] ?? ''))),
                'options'     => array_values(array_map(strval(...), array_filter((array) ($this->operations->schemas->schema($schema)['enum'] ?? []), is_scalar(...)))),
                // Optional ones start empty, not sent; an id is asked for.
                'value' => $required ? (string) $given : '',
                'hint'  => (string) $given,
            ];
        }

        return $parameters;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function body(SampleRequest $sample): ?array
    {
        if (! $sample->hasBody()) {
            return null;
        }

        if ($sample->isJson()) {
            return ['type' => SampleRequest::JSON, 'json' => Placeholders::mark($sample->json()), 'fields' => [], 'files' => []];
        }

        $fields = [];

        foreach ($sample->fields() as $name => $value) {
            $fields[] = ['name' => (string) $name, 'value' => Placeholders::mark($value)];
        }

        return ['type' => $sample->bodyType, 'json' => null, 'fields' => $fields, 'files' => $sample->files];
    }

    /**
     * The first way in a page can send; null: none asked for.
     *
     * @param  array<string, mixed>       $operation
     * @return array<string, string>|null
     */
    private function auth(array $operation): ?array
    {
        $scheme = $this->document->securityFor($operation)[0] ?? null;
        $type   = $scheme['type']                             ?? null;

        return match (true) {
            $scheme === null                                                                                                => null,
            $type   === 'http' && strtolower((string) ($scheme['scheme'] ?? '')) === 'basic'                                => ['type' => 'basic', 'in' => 'header', 'name' => 'Authorization'],
            in_array($type, ['http', 'oauth2', 'openIdConnect'], true)                                                      => ['type' => 'bearer', 'in' => 'header', 'name' => 'Authorization'],
            $type === 'apiKey' && in_array($scheme['in'] ?? null, ['header', 'query'], true) && isset($scheme['parameter']) => ['type' => 'key', 'in' => (string) $scheme['in'], 'name' => (string) $scheme['parameter']],
            default                                                                                                         => null,
        };
    }
}
