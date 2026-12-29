<?php

declare(strict_types=1);

/*
 * What an API reference page looks like, for the gallery: renders
 * gallery/fixtures/openapi.json with the real renderer into
 * gallery/fixtures/api-reference.json. Run it when the markup changes:
 *
 *   php scripts/gen-gallery-api-reference.php
 */

use Happones\Kinetix\Docs\OpenApi\OpenApiDocument;
use Happones\Kinetix\Docs\OpenApi\ReferenceRenderer;
use Happones\Kinetix\Docs\OpenApi\Samples\CurlSample;
use Happones\Kinetix\Docs\OpenApi\Samples\JavaScriptSample;
use Happones\Kinetix\Docs\OpenApi\Samples\PhpSample;
use Happones\Kinetix\Docs\OpenApi\Samples\PythonSample;
use Happones\Kinetix\KinetixServiceProvider;
use Happones\Kinetix\Markdown\MarkdownRenderer;
use Orchestra\Testbench\Foundation\Application;

require __DIR__.'/../vendor/autoload.php';

Application::create(options: ['extra' => ['providers' => [KinetixServiceProvider::class]]]);

$document = OpenApiDocument::fromFile(__DIR__.'/../gallery/fixtures/openapi.json');
$same     = static fn (string $text): string => $text;
$renderer = new ReferenceRenderer(
    $document,
    app(MarkdownRenderer::class),
    'en',
    [new CurlSample, new PhpSample, new JavaScriptSample, new PythonSample],
    $same,
    $same,
);

$pages = [
    'landing'  => $renderer->landing(static fn (string $slug): string => "/docs/api/{$slug}")->toArray(),
    'products' => $renderer->tag($document->tags()['Products'])->toArray(),
];

file_put_contents(
    __DIR__.'/../gallery/fixtures/api-reference.json',
    json_encode(array_map(static fn (array $page): array => ['html' => $page['html'], 'toc' => $page['toc']], $pages), JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE)."\n",
);
