<?php

declare(strict_types=1);

namespace Happones\Kinetix\Docs\OpenApi\Samples;

/**
 * Writes a request in one language for the API reference. Kinetix brings
 * `curl`, `php`, `javascript` and `python`; list a class of yours in
 * `kinetix.docs.reference.samples` to add another.
 */
interface RequestSample
{
    /** The tab's name: "Go". */
    public function label(): string;

    /** The language the code is highlighted as: `go`. */
    public function language(): string;

    public function code(SampleRequest $request): string;
}
