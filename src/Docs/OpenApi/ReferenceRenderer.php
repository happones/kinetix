<?php

declare(strict_types=1);

namespace Happones\Kinetix\Docs\OpenApi;

use Closure;
use Happones\Kinetix\Docs\OpenApi\Samples\RequestSample;
use Happones\Kinetix\Docs\OpenApi\Samples\SampleRequest;
use Happones\Kinetix\Markdown\HeadingSlug;
use Happones\Kinetix\Markdown\HtmlText;
use Happones\Kinetix\Markdown\MarkdownRenderer;
use Happones\Kinetix\Markdown\RenderedMarkdown;
use Happones\Kinetix\Support\KinetixTrans;
use Symfony\Component\HttpFoundation\Response;

/**
 * An API document as reference pages for `<KinetixDocs>`: what each operation
 * does on one side, the code to call it on the other.
 *
 * - the landing page: the API's description, base URL and authentication,
 *   and every endpoint by resource;
 * - one page per tag: each operation with its parameters, body, responses
 *   and a request in every configured language.
 *
 * Texts from the document are markdown, as OpenAPI defines them, and go
 * through Kinetix's renderer (raw HTML stripped); everything else is escaped.
 *
 * @internal
 *
 * @phpstan-import-type Field from SchemaReader
 *
 * @phpstan-type Tag array{name: string, slug: string, description: string, operations: array<int, array<string, mixed>>}
 */
final class ReferenceRenderer
{
    private const COPY_ICON = '<svg class="kx-code-copy-idle" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg>'
        .'<svg class="kx-code-copy-done" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20 6 9 17l-5-5"/></svg>';

    private readonly SchemaReader $schemas;

    /** Numbers the pieces rendered apart, to keep their ids unique. */
    private int $piece = 0;

    /**
     * @param string                    $locale    the language of the labels
     * @param array<int, RequestSample> $samples
     * @param Closure(string): string   $translate a text of the document in the reader's language
     * @param Closure(string): string   $prepare   applied to the document's markdown and code (placeholders)
     */
    public function __construct(
        private readonly OpenApiDocument $document,
        private readonly MarkdownRenderer $markdown,
        private readonly string $locale,
        private readonly array $samples,
        private readonly Closure $translate,
        private readonly Closure $prepare,
    ) {
        $this->schemas = new SchemaReader($document);
    }

    /**
     * @param callable(string): string $tagUrl a tag slug's page link
     */
    public function landing(callable $tagUrl): RenderedMarkdown
    {
        $info  = $this->document->info();
        $taken = [];
        $intro = trim((string) ($info['description'] ?? '')) !== ''
            ? $this->markdown->render(($this->prepare)(($this->translate)((string) $info['description'])), $this->locale, anchors: true)
            : null;
        $toc = $intro->toc ?? [];

        foreach ($toc as $entry) {
            $taken[$entry['id']] = true;
        }

        $main    = $intro->html ?? '';
        $schemes = (array) ($this->document->spec['components']['securitySchemes'] ?? []);

        if ($schemes !== []) {
            $main .= $this->heading($this->label('authentication'), $taken, $toc).'<ul>';

            foreach ($schemes as $scheme) {
                $scheme = $this->document->resolve((array) $scheme);
                $main .= '<li>'.$this->scheme($scheme).$this->text((string) ($scheme['description'] ?? '')).'</li>';
            }

            $main .= '</ul>';
        }

        $code = $this->code($this->document->baseUrl(), 'text', $this->label('base_url'));

        if (is_scalar($info['version'] ?? null)) {
            $code .= '<p class="kx-api-version">'.e($this->label('version', ['version' => (string) $info['version']])).'</p>';
        }

        $html = $this->columns($main, $code).$this->heading($this->label('resources'), $taken, $toc).'<div class="kx-api-resources">';

        foreach ($this->document->tags() as $tag) {
            $url = $tagUrl($tag['slug']);
            $html .= '<div class="kx-api-resource"><p class="kx-api-resource-name"><a href="'.e($url).'">'.e($this->tagName($tag)).'</a></p><ul>';

            foreach ($this->operations($tag) as [$id, $title, $operation]) {
                $html .= '<li><a href="'.e("{$url}#{$id}").'">'.$this->method((string) $operation['method']).'<span>'.e($title).'</span></a></li>';
            }

            $html .= '</ul></div>';
        }

        return $this->page($html.'</div>', $toc);
    }

    /**
     * @param Tag $tag
     */
    public function tag(array $tag): RenderedMarkdown
    {
        $html = $this->text($tag['description']);
        $toc  = [];

        foreach ($this->operations($tag) as [$id, $title, $operation]) {
            $html .= $this->operation($id, $title, $operation);
            $toc[] = ['level' => 2, 'id' => $id, 'text' => $title, 'method' => strtoupper((string) $operation['method'])];
        }

        return $this->page($html, $toc);
    }

    /**
     * The tag's name in the reader's language; "Other" for what has none.
     *
     * @param Tag $tag
     */
    public function tagName(array $tag): string
    {
        return $tag['name'] === OpenApiDocument::UNTAGGED ? $this->label('other') : ($this->translate)($tag['name']);
    }

    /**
     * The tag's operations with their heading. The id comes from the original
     * text, so a link to an endpoint works in every language.
     *
     * @param  Tag                                                              $tag
     * @return array<int, array{0: string, 1: string, 2: array<string, mixed>}>
     */
    private function operations(array $tag): array
    {
        $taken      = [];
        $operations = [];

        foreach ($tag['operations'] as $operation) {
            $summary      = $this->line((string) ($operation['summary'] ?? ''));
            $fallback     = strtoupper((string) $operation['method']).' '.$operation['path'];
            $operations[] = [
                HeadingSlug::unique($summary !== '' ? $summary : $fallback, $taken),
                // A title is plain text: no Markdown marks around its code.
                $summary !== '' ? str_replace('`', '', $this->line(($this->translate)((string) $operation['summary']))) : $fallback,
                $operation,
            ];
        }

        return $operations;
    }

    /**
     * @param array<string, mixed> $operation
     */
    private function operation(string $id, string $title, array $operation): string
    {
        $path = (string) $operation['path'];
        $main = '<h2 id="'.e($id).'">'.e($title).$this->anchor($id, $title).'</h2>'
            .'<div class="kx-api-endpoint">'.$this->method((string) $operation['method'])
            .'<code>'.preg_replace('/\{[^}]+\}/', '<var>$0</var>', e($path)).'</code>'
            .$this->copyButton($this->document->baseUrl().$path).'</div>';

        if (! empty($operation['deprecated'])) {
            $main .= '<div class="kx-callout kx-callout-warning" role="note"><p class="kx-callout-title">'.e($this->label('deprecated')).'</p>'
                .'<p>'.e($this->label('deprecated_help')).'</p></div>';
        }

        $main .= $this->text((string) ($operation['description'] ?? ''));
        $schemes = $this->document->securityFor($operation);

        if ($schemes !== []) {
            $main .= '<p class="kx-api-auth"><strong>'.e($this->label('authentication')).':</strong> '
                .implode(' · ', array_unique(array_map($this->scheme(...), $schemes))).'</p>';
        }

        $main .= $this->parameters($operation);

        [$contentType, $media] = $this->content((array) ($operation['requestBody'] ?? []));

        if ($media !== null) {
            $main .= $this->part($this->label('request_body'), $contentType)
                .$this->body((array) ($media['schema'] ?? []), 'readOnly');
        }

        [$responses, $examples] = $this->responses($operation);

        return $this->columns($main.$responses, $this->samples($operation, $contentType, $media).$examples, $id);
    }

    /**
     * @param array<string, mixed> $operation
     */
    private function parameters(array $operation): string
    {
        $groups = ['path' => [], 'query' => [], 'header' => [], 'cookie' => []];

        foreach ($this->parameterList($operation) as $parameter) {
            $schema   = (array) ($parameter['schema'] ?? []);
            $describe = $this->schemas->describe($schema);

            if (isset($groups[$parameter['in'] ?? ''])) {
                $groups[$parameter['in']][] = [
                    ...$describe,
                    'name'        => (string) $parameter['name'],
                    'type'        => $this->schemas->type($schema),
                    'required'    => ! empty($parameter['required']),
                    'description' => trim((string) ($parameter['description'] ?? '')) ?: $describe['description'],
                    'children'    => [],
                ];
            }
        }

        $html = '';

        foreach ($groups as $in => $fields) {
            if ($fields !== []) {
                $html .= $this->part($this->label("{$in}_parameters")).$this->fields($fields);
            }
        }

        return $html;
    }

    /**
     * @param  array<string, mixed>             $operation
     * @return array<int, array<string, mixed>>
     */
    private function parameterList(array $operation): array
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
     * A body's or a response's content to show: JSON when there is some.
     *
     * @param  array<string, mixed>                           $node
     * @return array{0: string, 1: array<string, mixed>|null}
     */
    private function content(array $node): array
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
     * @param  array<string, mixed>        $operation
     * @return array{0: string, 1: string} the list, and the examples
     */
    private function responses(array $operation): array
    {
        $html   = '';
        $fences = [];

        foreach ((array) ($operation['responses'] ?? []) as $status => $response) {
            $response       = $this->document->resolve((array) $response);
            [$type, $media] = $this->content($response);
            $fields         = $media !== null ? $this->schemas->fields((array) ($media['schema'] ?? []), 'writeOnly') : [];
            $head           = '<span class="kx-api-status" data-status="'.e(substr((string) $status, 0, 1)).'">'.e((string) $status).'</span>'
                // Said by the document, else by the status itself ("OK").
                .$this->inlineText(trim((string) ($response['description'] ?? '')) ?: (Response::$statusTexts[(int) $status] ?? ''));
            $html .= $fields !== []
                ? '<details class="kx-api-response"><summary>'.$head.'</summary>'.$this->fields($fields).'</details>'
                : '<div class="kx-api-response">'.$head.'</div>';

            if ($media !== null && str_contains($type, 'json')) {
                $example = $this->schemas->mediaExample($media, 'writeOnly');
                $json    = (string) json_encode($example, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);

                // An object nobody described: `{}` would say it comes empty.
                if ($example !== null && $json !== '{}') {
                    $fences[] = [(string) $status, 'json', $json];
                }
            }
        }

        return [
            $html   === '' ? '' : $this->part($this->label('responses')).$html,
            $fences === [] ? '' : '<p class="kx-api-code-title">'.e($this->label('example_response')).'</p>'.$this->fences($fences),
        ];
    }

    /**
     * @param array<string, mixed>      $operation
     * @param array<string, mixed>|null $media
     */
    private function samples(array $operation, string $contentType, ?array $media): string
    {
        if ($this->samples === []) {
            return '';
        }

        $request = $this->request($operation, $contentType, $media);
        $fences  = array_map(static fn (RequestSample $sample): array => [$sample->label(), $sample->language(), $sample->code($request)], $this->samples);

        // The language chosen in one request is the one shown in all.
        return '<p class="kx-api-code-title">'.e($this->label('example_request')).'</p>'
            .str_replace('class="kx-code-group"', 'class="kx-code-group" data-kx-sync', $this->fences($fences));
    }

    /**
     * @param array<string, mixed>      $operation
     * @param array<string, mixed>|null $media
     */
    private function request(array $operation, string $contentType, ?array $media): SampleRequest
    {
        $url   = $this->document->baseUrl().$operation['path'];
        $query = [];

        foreach ($this->parameterList($operation) as $parameter) {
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
        $headers = ['Accept' => str_contains($contentType, 'json') ? $contentType : 'application/json'];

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

    /**
     * @param array<string, mixed> $scheme
     */
    private function scheme(array $scheme): string
    {
        $http = strtolower((string) ($scheme['scheme'] ?? ''));

        return match ($scheme['type'] ?? null) {
            'http'          => $http === 'bearer' ? e($this->label('auth_bearer')) : e($this->label('auth_http', ['scheme' => ucfirst($http)])),
            'apiKey'        => e($this->label('auth_key')).' <code>'.e((string) ($scheme['parameter'] ?? $scheme['name'] ?? '')).'</code>',
            'oauth2'        => 'OAuth 2',
            'openIdConnect' => 'OpenID Connect',
            default         => e((string) ($scheme['type'] ?? '')),
        };
    }

    /**
     * @param array<string, mixed> $schema
     */
    private function body(array $schema, string $omit): string
    {
        $fields = $this->schemas->fields($schema, $omit);

        return $fields !== [] ? $this->fields($fields) : '<p><code>'.e($this->schemas->type($schema)).'</code></p>';
    }

    /**
     * @param array<int, Field|array<string, mixed>> $fields
     */
    private function fields(array $fields): string
    {
        $html = '<ul class="kx-api-fields">';

        foreach ($fields as $field) {
            $html .= '<li><div class="kx-api-field"><code>'.e((string) $field['name']).'</code>'
                .'<span class="kx-api-type">'.e((string) $field['type']).'</span>'
                .($field['required'] ? '<span class="kx-api-required">'.e($this->label('required')).'</span>' : '').'</div>'
                .$this->text((string) $field['description']);

            if ($field['allowed'] !== []) {
                $html .= '<p class="kx-api-limits">'.e($this->label('allowed_values')).': '
                    .implode(' ', array_map(static fn (string $value): string => '<code>'.e($value).'</code>', $field['allowed'])).'</p>';
            }

            foreach ($field['limits'] as $limit => $value) {
                $html .= '<p class="kx-api-limits">'.e($this->label((string) preg_replace('/L/', '_l', $limit))).': <code>'.e($value).'</code></p>';
            }

            if ($field['children'] !== []) {
                $html .= '<details class="kx-api-children"><summary>'.e($this->label('child_attributes')).'<span class="kx-api-of"> '.e((string) $field['name']).'</span></summary>'
                    .$this->fields($field['children']).'</details>';
            }

            $html .= '</li>';
        }

        return $html.'</ul>';
    }

    private function columns(string $main, string $code, ?string $labelledBy = null): string
    {
        return '<section class="kx-api-op"'.($labelledBy !== null ? ' aria-labelledby="'.e($labelledBy).'"' : '').'>'
            .'<div class="kx-api-main">'.$main.'</div><div class="kx-api-code">'.$code.'</div></section>';
    }

    /**
     * @param array<string, true>                                     $taken
     * @param array<int, array{level: int, id: string, text: string}> $toc
     */
    private function heading(string $text, array &$taken, array &$toc): string
    {
        $id    = HeadingSlug::unique($text, $taken);
        $toc[] = ['level' => 2, 'id' => $id, 'text' => $text];

        return '<h2 id="'.e($id).'">'.e($text).$this->anchor($id, $text).'</h2>';
    }

    /**
     * A title inside an operation. Not an h3: "On this page" lists those,
     * and every operation has the same ones.
     */
    private function part(string $text, string $aside = ''): string
    {
        return '<p class="kx-api-title" role="heading" aria-level="3">'.e($text)
            .($aside !== '' ? ' <code>'.e($aside).'</code>' : '').'</p>';
    }

    private function anchor(string $id, string $text): string
    {
        return '<a class="kx-md-anchor" href="#'.e($id).'" aria-label="'.e(KinetixTrans::own('markdown_anchor', $this->locale).': '.$text).'">#</a>';
    }

    private function method(string $method): string
    {
        return '<span class="kx-api-method" data-method="'.e(strtolower($method)).'">'.e(strtoupper($method)).'</span>';
    }

    private function copyButton(string $text): string
    {
        $label = e($this->label('copy_url'));

        return '<button type="button" class="kx-code-copy" data-kx-copy="'.e($text).'" aria-label="'.$label.'" title="'.$label.'">'.self::COPY_ICON.'</button>';
    }

    private function code(string $code, string $language, string $title = ''): string
    {
        return $this->fences([[$title, $language, $code]]);
    }

    /**
     * Code blocks, tabbed when there are several.
     *
     * @param array<int, array{0: string, 1: string, 2: string}> $blocks title, language, code
     */
    private function fences(array $blocks): string
    {
        $markdown = '';

        foreach ($blocks as [$title, $language, $code]) {
            // Longer than any run of backticks inside, so the code can't end it.
            preg_match_all('/`+/', $code, $runs);
            $fence = str_repeat('`', max([2, ...array_map('strlen', $runs[0])]) + 1);
            $title = str_replace(['[', ']', '`', "\n"], '', $title);
            $markdown .= "{$fence}{$language}".($title !== '' ? " [{$title}]" : '')."\n{$code}\n{$fence}\n\n";
        }

        $html = $this->markdown->render(($this->prepare)($markdown), $this->locale)->html;
        $id   = ++$this->piece;

        // The same example in two operations gets the same id: tell them apart.
        return (string) preg_replace('/(\s(?:id|aria-controls|aria-labelledby)="kx-code-)/', '${1}'.$id.'-', $html);
    }

    /**
     * A description: markdown, its headings set as plain titles so they
     * don't mix with the page's own.
     */
    private function text(string $text): string
    {
        if (trim($text) === '') {
            return '';
        }

        $html = $this->markdown->render(($this->prepare)(($this->translate)($text)), $this->locale)->html;
        $html = (string) preg_replace(['/<h[1-6]\b[^>]*>/', '/<\/h[1-6]>/'], ['<p class="kx-api-subtitle"><strong>', '</strong></p>'], $html);
        $id   = ++$this->piece;

        return '<div class="kx-api-text">'
            .preg_replace('/(\s(?:id|aria-controls|aria-labelledby)="kx-code-)/', '${1}'.$id.'-', $html).'</div>';
    }

    /**
     * One line of markdown, without the paragraph around it.
     */
    private function inlineText(string $text): string
    {
        $text = $this->line(($this->translate)($text));

        if ($text === '') {
            return '';
        }

        $html = trim($this->markdown->render(($this->prepare)($text), $this->locale)->html);

        return '<span>'.(preg_match('/^<p>(.*)<\/p>$/s', $html, $matches) === 1 && ! str_contains($matches[1], '<p>') ? $matches[1] : e($text)).'</span>';
    }

    private function line(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * @param array<string, string> $replace
     */
    private function label(string $name, array $replace = []): string
    {
        return KinetixTrans::own("docs_api_{$name}", $this->locale, $replace);
    }

    /**
     * @param array<int, array{level: int, id: string, text: string, method?: string}> $toc
     */
    private function page(string $html, array $toc): RenderedMarkdown
    {
        return new RenderedMarkdown('<div class="kx-api">'.$html.'</div>', $toc, HtmlText::from($html));
    }
}
