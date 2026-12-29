<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Fakes;

use Happones\Kinetix\Docs\OpenApi\Samples\RequestSample;
use Happones\Kinetix\Docs\OpenApi\Samples\SampleRequest;

class ShoutSample implements RequestSample
{
    public function label(): string
    {
        return 'Shout [loud]';
    }

    public function language(): string
    {
        return 'text';
    }

    public function code(SampleRequest $request): string
    {
        return strtoupper("{$request->method} {$request->url}");
    }
}
