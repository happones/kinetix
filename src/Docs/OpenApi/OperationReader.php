<?php

declare(strict_types=1);

namespace Happones\Kinetix\Docs\OpenApi;

use Happones\Kinetix\Docs\OpenApi\Samples\SampleRequest;

/**
 * What an operation takes and answers, with examples: what the reference
 * pages and the downloads are both written from.
 *
 * @internal
 */
final class OperationReader
{
    public readonly SchemaReader $schemas;

    public function __construct(private readonly OpenApiDocument $document)
    {
        $this->schemas = new SchemaReader($document);
    }

    /**
     * What to call an operation: its summary, else its method and path.
     *
     * @param array<string, mixed>     $operation
     * @param callable(string): string $translate
     */
    public static function title(array $operation, callable $translate): string
    {
        $summary = trim((string) ($operation['summary'] ?? ''));

        return $summary === ''
            ? strtoupper((string) $operation['method']).' '.$operation['path']
            // A title is plain text: one line, no Markdown marks around its code.
            : str_replace('`', '', trim((string) preg_replace('/\s+/u', ' ', $translate($summary))));
    }

    /**
     * A response's JSON example; null when there is none to show.
     *
     * @param array<string, mixed>|null $media
     */
    public function responseExample(string $type, ?array $media): ?string
    {
        if ($media === null || ! str_contains($type, 'json')) {
            return null;
        }

        $example = $this->schemas->mediaExample($media, 'writeOnly');
        $json    = (string) json_encode($example, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);

        // An object nobody described: `{}` would say it comes empty.
        return $example === null || $json === '{}' ? null : $json;
    }

    /**
     * @param  array<string, mixed>             $operation
     * @return array<int, array<string, mixed>>
     */
    public function parameters(array $operation): array
    {
        $parameters = [];

        foreach ((array) $operation['parameters'] as $parameter) {
            $parameter = $this->document->resolve((array) $parameter);

            // The operation's own one replaces the path's.
            if (is_string($parameter['name'] ?? null)) {
                $parameters[($parameter['in'] ?? '').':'.$parameter['name']] = $parameter;
            }
        }

        return array_values($parameters);
    }

    /**
     * A parameter's example when the document gives one, as text; '' when it
     * doesn't. A made-up id (`1`) would point at somebody's first record.
     *
     * @param array<string, mixed> $parameter
     */
    public function given(array $parameter): string
    {
        $schema = $this->schemas->schema((array) ($parameter['schema'] ?? []));
        $value  = $parameter['example'] ?? $schema['example'] ?? array_values((array) ($schema['examples'] ?? []))[0] ?? $schema['default'] ?? null;

        return match (true) {
            is_bool($value)   => $value ? '1' : '0',
            is_scalar($value) => (string) $value,
            default           => '',
        };
    }

    /**
     * A body's or a response's content to show: JSON when there is some.
     *
     * @param  array<string, mixed>                           $node
     * @return array{0: string, 1: array<string, mixed>|null}
     */
    public function content(array $node): array
    {
        $content = (array) ($this->document->resolve($node)['content'] ?? []);

        if ($content === []) {
            return ['application/json', null];
        }

        $type = (string) array_key_first($content);

        foreach (array_keys($content) as $candidate) {
            if (str_contains((string) $candidate, 'json')) {
                $type = (string) $candidate;

                break;
            }
        }

        return [$type, (array) $content[$type]];
    }

    /**
     * @param array<string, mixed>      $operation
     * @param array<string, mixed>|null $media
     */
    public function request(array $operation, string $contentType, ?array $media): SampleRequest
    {
        $url   = $this->document->baseUrl().$operation['path'];
        $query = [];

        foreach ($this->parameters($operation) as $parameter) {
            if (($parameter['in'] ?? null) !== 'query' || empty($parameter['required'])) {
                continue;
            }

            $value   = $parameter['example'] ?? $this->schemas->example((array) ($parameter['schema'] ?? []));
            $query[] = $parameter['name'].'='.rawurlencode(is_scalar($value) ? (is_bool($value) ? ($value ? '1' : '0') : (string) $value) : 'value');
        }

        $schema = (array) ($media['schema'] ?? []);
        $files  = [];
        $body   = null;

        if ($media !== null) {
            $body  = json_decode((string) json_encode($this->schemas->mediaExample($media, 'readOnly')), true);
            $files = $this->files($schema);
        }

        $bodyType = match (true) {
            str_contains($contentType, 'multipart')       => SampleRequest::MULTIPART,
            str_contains($contentType, 'form-urlencoded') => SampleRequest::FORM,
            default                                       => SampleRequest::JSON,
        };
        $headers = ['Accept' => $this->accept($operation, $contentType)];

        // A form's content type (with its boundary) is set by the client.
        if ($body !== null && $bodyType === SampleRequest::JSON) {
            $headers['Content-Type'] = $contentType;
        }

        [$header, $prefix, $variable] = $this->credential($operation);

        return new SampleRequest(
            method: strtoupper((string) $operation['method']),
            url: $url.($query !== [] ? '?'.implode('&', $query) : ''),
            headers: $headers,
            body: $body,
            bodyType: $bodyType,
            files: $bodyType === SampleRequest::JSON ? [] : $files,
            credentialHeader: $header,
            credentialPrefix: $prefix,
            credentialVariable: $variable,
        );
    }

    /**
     * The type to ask for: the one the operation answers with when it goes
     * well (`application/vnd.api+json`), else the one it's sent.
     *
     * @param array<string, mixed> $operation
     */
    private function accept(array $operation, string $sent): string
    {
        foreach ((array) ($operation['responses'] ?? []) as $status => $response) {
            [$type, $media] = $this->content((array) $response);

            if ($media !== null && str_starts_with((string) $status, '2')) {
                return $type;
            }
        }

        return str_contains($sent, 'json') ? $sent : 'application/json';
    }

    /**
     * The names of a form's file fields, nested ones as a form sends them.
     *
     * @param  array<string, mixed> $schema
     * @return array<int, string>
     */
    private function files(array $schema, string $parent = '', int $depth = 0): array
    {
        $files = [];

        foreach ((array) ($this->schemas->schema($schema)['properties'] ?? []) as $name => $property) {
            $name     = $parent === '' ? (string) $name : "{$parent}[{$name}]";
            $property = $this->schemas->schema((array) $property);

            if ($this->schemas->isFile($property)) {
                $files[] = isset($property['items']) ? "{$name}[0]" : $name;
            } elseif ($depth < 3) {
                array_push($files, ...$this->files($property, $name, $depth + 1));
            }
        }

        return $files;
    }

    /**
     * The header the operation's first authentication goes in.
     *
     * @param  array<string, mixed>                        $operation
     * @return array{0: string|null, 1: string, 2: string}
     */
    private function credential(array $operation): array
    {
        $scheme = $this->document->securityFor($operation)[0] ?? [];
        $type   = $scheme['type']                             ?? null;
        $http   = strtolower((string) ($scheme['scheme'] ?? ''));

        return match (true) {
            $type === 'http' && $http === 'basic'                                                     => ['Authorization', 'Basic ', 'API_CREDENTIALS'],
            $type === 'http', $type === 'oauth2', $type === 'openIdConnect'                           => ['Authorization', 'Bearer ', 'API_TOKEN'],
            $type === 'apiKey' && ($scheme['in'] ?? null) === 'header' && isset($scheme['parameter']) => [(string) $scheme['parameter'], '', 'API_KEY'],
            default                                                                                   => [null, '', 'API_TOKEN'],
        };
    }
}
