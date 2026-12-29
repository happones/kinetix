<?php

declare(strict_types=1);

namespace Happones\Kinetix\Docs\OpenApi\Samples;

final class JavaScriptSample implements RequestSample
{
    public function label(): string
    {
        return 'JavaScript';
    }

    public function language(): string
    {
        return 'js';
    }

    public function code(SampleRequest $request): string
    {
        $headers = [];
        $before  = '';

        if ($request->credentialHeader !== null) {
            $secret    = "process.env.{$request->credentialVariable}";
            $headers[] = '    '.$this->text($request->credentialHeader).': '
                .($request->credentialPrefix !== '' ? "`{$request->credentialPrefix}\${{$secret}}`" : $secret).',';
        }

        foreach ($request->headers as $name => $value) {
            $headers[] = '    '.$this->text($name).': '.$this->text($value).',';
        }

        $lines = ['  method: '.$this->text($request->method).','];

        if ($headers !== []) {
            $lines[] = "  headers: {\n".implode("\n", $headers)."\n  },";
        }

        if ($request->hasBody() && $request->isJson()) {
            $lines[] = '  body: JSON.stringify('.str_replace("\n", "\n  ", $request->json()).'),';
        } elseif ($request->hasBody()) {
            $type   = $request->bodyType === SampleRequest::MULTIPART ? 'FormData' : 'URLSearchParams';
            $before = "const body = new {$type}();\n";

            foreach ($request->fields() as $name => $value) {
                $before .= 'body.append('.$this->text($name).', '.$this->text($value).");\n";
            }

            foreach ($request->files as $name) {
                $before .= 'body.append('.$this->text($name).", file);\n";
            }

            $before .= "\n";
            $lines[] = '  body,';
        }

        return $before.'const response = await fetch('.$this->text($request->url).", {\n".implode("\n", $lines)."\n});";
    }

    private function text(string $text): string
    {
        return "'".str_replace(["\n", "\r"], ['\\n', '\\r'], addcslashes($text, "'\\"))."'";
    }
}
