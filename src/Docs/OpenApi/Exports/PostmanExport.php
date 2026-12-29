<?php

declare(strict_types=1);

namespace Happones\Kinetix\Docs\OpenApi\Exports;

use Closure;
use Happones\Kinetix\Docs\OpenApi\OpenApiDocument;
use Happones\Kinetix\Docs\OpenApi\OperationReader;
use Happones\Kinetix\Docs\OpenApi\Samples\SampleRequest;
use Happones\Kinetix\Docs\Placeholders;
use Happones\Kinetix\Support\KinetixTrans;
use Symfony\Component\HttpFoundation\Response;

/**
 * The reference as a collection (format v2.1): a folder per resource, each
 * endpoint with its parameters, body and example answers. The address and the
 * credentials are variables of the collection; the credentials go out empty.
 *
 * @internal
 *
 * @phpstan-type Tag array{name: string, slug: string, description: string, operations: array<int, array<string, mixed>>}
 */
final class PostmanExport
{
    private const SCHEMA = 'https://schema.getpostman.com/json/collection/v2.1.0/collection.json';

    private readonly OperationReader $operations;

    /** @var array<string, string> the variables in use, with their descriptions */
    private array $credentials = [];

    /**
     * @param Closure(string): string $text a text of the document, in the reader's language
     */
    public function __construct(private readonly OpenApiDocument $document, private readonly string $locale, private readonly Closure $text)
    {
        $this->operations = new OperationReader($document);
    }

    /**
     * @param  string               $id what makes this collection the same one the next time it's downloaded
     * @return array<string, mixed>
     */
    public function collection(string $id, string $title): array
    {
        $info    = $this->document->info();
        $default = $this->auth($this->document->securityFor([]));
        $folders = array_map(fn (array $tag): array => $this->folder($tag, $default), array_values($this->document->tags()));

        $variables = [$this->variable('base_url', $this->document->baseUrl(), $this->label('base_url'))];

        foreach ($this->credentials as $name => $description) {
            $variables[] = $this->variable($name, '', $description);
        }

        return [
            'info' => array_filter([
                '_postman_id' => (string) preg_replace('/^(.{8})(.{4})(.{4})(.{4})(.{12})$/', '$1-$2-$3-$4-$5', md5($id)),
                'name'        => $title,
                'description' => ($this->text)(trim((string) ($info['description'] ?? ''))),
                'version'     => is_scalar($info['version'] ?? null) ? (string) $info['version'] : '',
                'schema'      => self::SCHEMA,
            ], static fn (string $value): bool => $value !== ''),
            'auth'     => $default,
            'variable' => $variables,
            'item'     => $folders,
        ];
    }

    /**
     * @param  Tag                  $tag
     * @param  array<string, mixed> $default
     * @return array<string, mixed>
     */
    private function folder(array $tag, array $default): array
    {
        return [
            'name'        => $tag['name'] === OpenApiDocument::UNTAGGED ? $this->label('other') : ($this->text)($tag['name']),
            'description' => ($this->text)($tag['description']),
            'item'        => array_map(fn (array $operation): array => $this->item($operation, $default), $tag['operations']),
        ];
    }

    /**
     * @param  array<string, mixed> $operation
     * @param  array<string, mixed> $default
     * @return array<string, mixed>
     */
    private function item(array $operation, array $default): array
    {
        [$type, $media] = $this->operations->content((array) ($operation['requestBody'] ?? []));
        $sample         = $this->operations->request($operation, $type, $media);
        $description    = ($this->text)(trim((string) ($operation['description'] ?? '')));

        if (! empty($operation['deprecated'])) {
            $description = trim('**'.$this->label('deprecated').'.** '.$this->label('deprecated_help')."\n\n".$description);
        }

        $request = [
            'method'      => $sample->method,
            'header'      => $this->headers($operation, $sample),
            'url'         => $this->url($operation),
            'description' => $description,
        ];

        $body = $this->body($sample);
        $auth = $this->auth($this->document->securityFor($operation));

        if ($body !== null) {
            $request['body'] = $body;
        }

        // Said only when it isn't the collection's.
        if ($auth !== $default) {
            $request['auth'] = $auth;
        }

        return [
            'name'     => OperationReader::title($operation, $this->text),
            'request'  => $request,
            'response' => $this->responses($operation, $request),
        ];
    }

    /**
     * @param  array<string, mixed>             $operation
     * @return array<int, array<string, mixed>>
     */
    private function headers(array $operation, SampleRequest $sample): array
    {
        $headers = [];

        foreach ($sample->headers as $name => $value) {
            $headers[] = ['key' => $name, 'value' => $value];
        }

        foreach ($this->operations->parameters($operation) as $parameter) {
            if (($parameter['in'] ?? null) === 'header') {
                $headers[] = $this->parameter($parameter);
            }
        }

        return $headers;
    }

    /**
     * @param  array<string, mixed> $operation
     * @return array<string, mixed>
     */
    private function url(array $operation): array
    {
        $query    = [];
        $examples = [];
        $about    = [];

        foreach ($this->operations->parameters($operation) as $parameter) {
            if (($parameter['in'] ?? null) === 'query') {
                $query[] = $this->parameter($parameter);
            } elseif (($parameter['in'] ?? null) === 'path') {
                // Only an example the document gives: a made-up `1` would send
                // "Delete" to somebody's first record.
                $given                        = $this->document->resolve((array) ($parameter['schema'] ?? []));
                $examples[$parameter['name']] = isset($parameter['example']) || isset($given['example']) || isset($given['examples']) ? $this->example($parameter) : '';
                $about[$parameter['name']]    = ($this->text)(trim((string) ($parameter['description'] ?? '')));
            }
        }

        $path      = [];
        $variables = [];

        foreach (explode('/', trim((string) $operation['path'], '/')) as $segment) {
            // A whole segment is a variable of the request (`:product`); one
            // inside a segment (`{name}.json`) can't be, so its example goes.
            if (preg_match('/^\{([^{}]+)\}$/', $segment, $matches) === 1) {
                $variables[] = ['key' => $matches[1], 'value' => $examples[$matches[1]] ?? '', 'description' => $about[$matches[1]] ?? ''];
                $path[]      = ':'.$matches[1];
            } else {
                $path[] = (string) preg_replace_callback('/\{([^{}]+)\}/', static fn (array $matches): string => rawurlencode(($examples[$matches[1]] ?? '') ?: $matches[1]), $segment);
            }
        }

        $sent = array_filter($query, static fn (array $each): bool => empty($each['disabled']));

        return array_filter([
            'raw' => '{{base_url}}/'.implode('/', $path)
                .($sent === [] ? '' : '?'.implode('&', array_map(static fn (array $each): string => $each['key'].'='.rawurlencode($each['value']), $sent))),
            'host'     => ['{{base_url}}'],
            'path'     => $path,
            'query'    => $query,
            'variable' => $variables,
        ]);
    }

    /**
     * A query parameter or a header. An optional one is listed, switched off.
     *
     * @param  array<string, mixed>                                                    $parameter
     * @return array{key: string, value: string, description: string, disabled?: true}
     */
    private function parameter(array $parameter): array
    {
        $entry = [
            'key'         => (string) $parameter['name'],
            'value'       => $this->example($parameter),
            'description' => ($this->text)(trim((string) ($parameter['description'] ?? ''))),
        ];

        return empty($parameter['required']) ? [...$entry, 'disabled' => true] : $entry;
    }

    /**
     * @param array<string, mixed> $parameter
     */
    private function example(array $parameter): string
    {
        $value = $parameter['example'] ?? $this->operations->schemas->example((array) ($parameter['schema'] ?? []));

        return match (true) {
            is_bool($value)   => $value ? '1' : '0',
            is_scalar($value) => (string) $value,
            default           => '',
        };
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
            return ['mode' => 'raw', 'raw' => Placeholders::mark($sample->json()), 'options' => ['raw' => ['language' => 'json']]];
        }

        $fields = [];

        foreach ($sample->fields() as $name => $value) {
            $fields[] = ['key' => (string) $name, 'value' => Placeholders::mark($value), 'type' => 'text'];
        }

        foreach ($sample->files as $name) {
            $fields[] = ['key' => $name, 'type' => 'file', 'src' => []];
        }

        return $sample->bodyType === SampleRequest::MULTIPART
            ? ['mode' => 'formdata', 'formdata' => $fields]
            : ['mode' => 'urlencoded', 'urlencoded' => $fields];
    }

    /**
     * @param  array<string, mixed>             $operation
     * @param  array<string, mixed>             $request
     * @return array<int, array<string, mixed>>
     */
    private function responses(array $operation, array $request): array
    {
        $responses = [];

        foreach ((array) ($operation['responses'] ?? []) as $status => $response) {
            $response       = $this->document->resolve((array) $response);
            [$type, $media] = $this->operations->content($response);
            $example        = $this->operations->responseExample($type, $media);
            $text           = Response::$statusTexts[(int) $status] ?? '';

            // `default` and `4XX` are not one answer to show.
            if ($text === '' || ($media !== null && $example === null)) {
                continue;
            }

            $responses[] = [
                'name'                     => $status.' '.(self::line(($this->text)((string) ($response['description'] ?? ''))) ?: $text),
                'originalRequest'          => $request,
                'status'                   => $text,
                'code'                     => (int) $status,
                '_postman_previewlanguage' => $example === null ? 'text' : 'json',
                'header'                   => $example === null ? [] : [['key' => 'Content-Type', 'value' => $type]],
                'cookie'                   => [],
                'body'                     => $example === null ? '' : Placeholders::mark($example),
            ];
        }

        return $responses;
    }

    /**
     * The first way in that the format knows. Its secrets are variables, and
     * the ones in use are remembered to be declared, empty.
     *
     * @param  array<int, array<string, mixed>> $schemes
     * @return array<string, mixed>
     */
    private function auth(array $schemes): array
    {
        $scheme = $schemes[0] ?? null;
        $http   = strtolower((string) ($scheme['scheme'] ?? ''));
        $field  = static fn (string $key, string $value): array => ['key' => $key, 'value' => $value, 'type' => 'string'];

        if ($scheme === null) {
            return ['type' => 'noauth'];
        }

        $type  = $scheme['type'] ?? null;
        $about = ($this->text)(trim((string) ($scheme['description'] ?? '')));

        if ($type === 'http' && $http === 'basic') {
            $this->credentials += ['username' => $about, 'password' => ''];

            return ['type' => 'basic', 'basic' => [$field('username', '{{username}}'), $field('password', '{{password}}')]];
        }

        if (in_array($type, ['http', 'oauth2', 'openIdConnect'], true)) {
            $this->credentials += ['token' => $about ?: $this->label('auth_bearer')];

            return ['type' => 'bearer', 'bearer' => [$field('token', '{{token}}')]];
        }

        if ($type === 'apiKey' && in_array($scheme['in'] ?? null, ['header', 'query'], true) && isset($scheme['parameter'])) {
            $this->credentials += ['api_key' => $about];

            return ['type' => 'apikey', 'apikey' => [$field('key', (string) $scheme['parameter']), $field('value', '{{api_key}}'), $field('in', (string) $scheme['in'])]];
        }

        return ['type' => 'noauth'];
    }

    /**
     * @return array{key: string, value: string, type: string, description: string}
     */
    private function variable(string $key, string $value, string $description): array
    {
        return ['key' => $key, 'value' => $value, 'type' => 'string', 'description' => $description];
    }

    private static function line(string $text): string
    {
        return str_replace('`', '', trim((string) preg_replace('/\s+/u', ' ', $text)));
    }

    private function label(string $name): string
    {
        return KinetixTrans::own("docs_api_{$name}", $this->locale, []);
    }
}
