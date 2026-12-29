<?php

declare(strict_types=1);

namespace Happones\Kinetix\Docs\OpenApi\Samples;

/**
 * The requests library.
 */
final class PythonSample implements RequestSample
{
    public function label(): string
    {
        return 'Python';
    }

    public function language(): string
    {
        return 'python';
    }

    public function code(SampleRequest $request): string
    {
        $headers = [];
        $lines   = ['    '.$this->value($request->url).','];

        if ($request->credentialHeader !== null) {
            $secret    = "os.environ['{$request->credentialVariable}']";
            $headers[] = '        '.$this->value($request->credentialHeader).': '
                .($request->credentialPrefix !== '' ? "f\"{$request->credentialPrefix}{{$secret}}\"" : $secret).',';
        }

        foreach ($request->headers as $name => $value) {
            $headers[] = '        '.$this->value($name).': '.$this->value($value).',';
        }

        if ($headers !== []) {
            $lines[] = "    headers={\n".implode("\n", $headers)."\n    },";
        }

        if ($request->hasBody() && $request->isJson()) {
            $lines[] = '    json='.$this->value($request->body, 1).',';
        } elseif ($request->fields() !== []) {
            $lines[] = '    data='.$this->value($request->fields(), 1).',';
        }

        if ($request->files !== []) {
            $lines[] = '    files={'.implode(', ', array_map(fn (string $name): string => $this->value($name).': open("file", "rb")', $request->files)).'},';
        }

        return ($request->credentialHeader !== null ? "import os\n" : '')."import requests\n\n"
            .'response = requests.'.strtolower($request->method)."(\n".implode("\n", $lines)."\n)";
    }

    private function value(mixed $value, int $indent = 0): string
    {
        if (! is_array($value)) {
            return match (true) {
                $value === null => 'None',
                is_bool($value) => $value ? 'True' : 'False',
                default         => (string) json_encode($value, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE),
            };
        }

        $list = array_is_list($value);

        if ($value === []) {
            return '[]';
        }

        $pad   = str_repeat('    ', $indent + 1);
        $items = array_map(
            fn ($key, $item): string => $pad.($list ? '' : $this->value((string) $key).': ').$this->value($item, $indent + 1),
            array_keys($value),
            $value,
        );

        return ($list ? '[' : '{')."\n".implode(",\n", $items).",\n".str_repeat('    ', $indent).($list ? ']' : '}');
    }
}
