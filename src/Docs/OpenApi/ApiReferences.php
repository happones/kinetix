<?php

declare(strict_types=1);

namespace Happones\Kinetix\Docs\OpenApi;

use Closure;
use Happones\Kinetix\Docs\OpenApi\Samples\CurlSample;
use Happones\Kinetix\Docs\OpenApi\Samples\JavaScriptSample;
use Happones\Kinetix\Docs\OpenApi\Samples\PhpSample;
use Happones\Kinetix\Docs\OpenApi\Samples\PythonSample;
use Happones\Kinetix\Docs\OpenApi\Samples\RequestSample;
use Illuminate\Contracts\Cache\Repository;
use RuntimeException;

/**
 * The docs sections written from an API document (`kinetix.docs.openapi`),
 * each document read once per request.
 *
 * @internal
 */
final class ApiReferences
{
    private const SAMPLES = [
        'curl'       => CurlSample::class,
        'php'        => PhpSample::class,
        'javascript' => JavaScriptSample::class,
        'python'     => PythonSample::class,
    ];

    /** @var array<string, OpenApiDocument|string> the document, or why there is none */
    private array $documents = [];

    /**
     * @param Closure(): (Repository|null) $cache
     */
    public function __construct(private readonly ScrambleSource $scramble, private readonly Closure $cache) {}

    /**
     * Where what's written from a document is kept; null when the docs' cache
     * is off.
     */
    public function cache(): ?Repository
    {
        return ($this->cache)();
    }

    /**
     * @return array<string, ApiReference>
     */
    public function all(): array
    {
        $references = [];

        foreach ((array) config('kinetix.docs.openapi', []) as $section => $entry) {
            $reference = is_string($section) ? ApiReference::fromConfig($section, $entry) : null;

            if ($reference !== null) {
                $references[$section] = $reference;
            }
        }

        return $references;
    }

    public function get(string $section): ?ApiReference
    {
        return $this->all()[$section] ?? null;
    }

    /**
     * What the section publishes, or null when it can't be read (see problem()).
     */
    public function document(ApiReference $reference): ?OpenApiDocument
    {
        $document = $this->load($reference);

        return $document instanceof OpenApiDocument ? $document : null;
    }

    /**
     * Why a section has no pages, for `kinetix:docs-check` and the doctor.
     */
    public function problem(ApiReference $reference): ?string
    {
        if ($reference->scramble !== null && $reference->include === []) {
            return "List the paths to publish in kinetix.docs.openapi.{$reference->section}.include (['v1/*'], or ['*'] for all): nothing Scramble reads is published until you do.";
        }

        $document = $this->load($reference);

        if (is_string($document)) {
            return $document;
        }

        return $document->tags() === [] ? 'The document has no operations'.($reference->include !== [] ? ' that match its include list.' : '.') : null;
    }

    /**
     * Changes when anything a section's pages are written from does.
     */
    public function version(ApiReference $reference, string $translations): string
    {
        // Read first: the hash is the one of the document in use.
        $scramble = $reference->scramble !== null && $reference->include !== [] && $this->document($reference) !== null
            ? $this->scramble->hash($reference->scramble)
            : null;

        return md5((string) json_encode([
            $reference,
            $reference->file !== null ? @filemtime($reference->file) : $scramble,
            @filemtime($translations),
            config('app.url'),
            config('kinetix.docs.reference.samples'),
            $this->console($reference),
        ]));
    }

    /**
     * Whether its endpoints can be tried from their page.
     */
    public function console(ApiReference $reference): bool
    {
        return $reference->console ?? (bool) config('kinetix.docs.reference.console', false);
    }

    /**
     * @return array<int, RequestSample>
     */
    public function samples(ApiReference $reference): array
    {
        $samples = [];

        foreach ($reference->samples ?? (array) config('kinetix.docs.reference.samples', ['curl', 'php', 'javascript']) as $name) {
            $class = self::SAMPLES[$name] ?? $name;

            if (is_string($class) && is_a($class, RequestSample::class, true)) {
                $samples[] = app($class);
            }
        }

        return $samples;
    }

    private function load(ApiReference $reference): OpenApiDocument|string
    {
        return $this->documents[md5((string) json_encode($reference))] ??= $this->read($reference);
    }

    private function read(ApiReference $reference): OpenApiDocument|string
    {
        if ($reference->scramble !== null && $reference->include === []) {
            return (string) $this->problem($reference);
        }

        try {
            return $reference->filter($reference->file !== null
                ? OpenApiDocument::fromFile($reference->file)
                : $this->scramble->document((string) $reference->scramble, ($this->cache)()));
        } catch (RuntimeException $exception) {
            return $exception->getMessage();
        }
    }
}
