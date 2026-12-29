<?php

declare(strict_types=1);

namespace Happones\Kinetix\Docs\OpenApi\Samples;

final class CurlSample implements RequestSample
{
    public function label(): string
    {
        return 'curl';
    }

    public function language(): string
    {
        return 'bash';
    }

    public function code(SampleRequest $request): string
    {
        $lines = ['curl'.($request->method !== 'GET' ? " -X {$request->method}" : '').' '.$this->quoted($request->url)];

        if ($request->credentialHeader !== null) {
            $lines[] = "  -H \"{$request->credentialHeader}: {$request->credentialPrefix}\${$request->credentialVariable}\"";
        }

        foreach ($request->headers as $name => $value) {
            $lines[] = '  -H '.$this->quoted("{$name}: {$value}");
        }

        if ($request->hasBody() && $request->isJson()) {
            $lines[] = '  -d '.$this->single($request->json());
        }

        if (! $request->isJson()) {
            $flag = $request->bodyType === SampleRequest::MULTIPART ? '-F' : '--data-urlencode';

            foreach ($request->fields() as $name => $value) {
                $lines[] = "  {$flag} ".$this->single("{$name}={$value}");
            }

            foreach ($request->files as $name) {
                $lines[] = '  -F '.$this->single("{$name}=@file");
            }
        }

        return implode(" \\\n", $lines);
    }

    /** Double-quoted, with nothing the shell would expand. */
    private function quoted(string $text): string
    {
        return '"'.addcslashes($text, '"\\$`').'"';
    }

    private function single(string $text): string
    {
        return "'".str_replace("'", "'\\''", $text)."'";
    }
}
