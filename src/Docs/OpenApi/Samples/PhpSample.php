<?php

declare(strict_types=1);

namespace Happones\Kinetix\Docs\OpenApi\Samples;

/**
 * Laravel's HTTP client.
 */
final class PhpSample implements RequestSample
{
    public function label(): string
    {
        return 'PHP';
    }

    public function language(): string
    {
        return 'php';
    }

    public function code(SampleRequest $request): string
    {
        $calls   = [];
        $headers = [];
        $secret  = "env('{$request->credentialVariable}')";

        if ($request->credentialHeader === 'Authorization' && $request->credentialPrefix === 'Bearer ') {
            $calls[] = "withToken({$secret})";
        } elseif ($request->credentialHeader !== null) {
            $headers[] = $this->value($request->credentialHeader).' => '
                .($request->credentialPrefix !== '' ? $this->value($request->credentialPrefix).'.' : '').$secret;
        }

        foreach ($request->headers as $name => $value) {
            // The client sets it from the body it sends.
            if (strtolower($name) !== 'content-type') {
                $headers[] = $this->value($name).' => '.$this->value($value);
            }
        }

        if ($headers !== []) {
            $calls[] = 'withHeaders(['.implode(', ', $headers).'])';
        }

        foreach ($request->files as $file) {
            $calls[] = 'attach('.$this->value($file).", fopen('file', 'r'), 'file')";
        }

        if ($request->bodyType === SampleRequest::FORM) {
            $calls[] = 'asForm()';
        } elseif ($request->bodyType === SampleRequest::MULTIPART && $request->files === []) {
            $calls[] = 'asMultipart()';
        }

        $body    = $request->isJson() ? $request->body : ($request->fields() ?: null);
        $calls[] = strtolower($request->method).'('.$this->value($request->url).($body !== null ? ', '.$this->value($body) : '').')';

        return '$response = Http::'.implode("\n    ->", $calls).';';
    }

    /**
     * A value as PHP source: short arrays, single-quoted strings.
     */
    private function value(mixed $value, int $indent = 0): string
    {
        if (! is_array($value)) {
            return match (true) {
                $value === null                  => 'null',
                is_bool($value)                  => $value ? 'true' : 'false',
                is_int($value), is_float($value) => (string) json_encode($value),
                default                          => "'".addcslashes((string) $value, "'\\")."'",
            };
        }

        if ($value === []) {
            return '[]';
        }

        $pad   = str_repeat('    ', $indent + 1);
        $list  = array_is_list($value);
        $items = array_map(
            fn ($key, $item): string => $pad.($list ? '' : $this->value($key).' => ').$this->value($item, $indent + 1),
            array_keys($value),
            $value,
        );

        return "[\n".implode(",\n", $items).",\n".str_repeat('    ', $indent).']';
    }
}
