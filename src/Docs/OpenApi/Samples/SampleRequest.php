<?php

declare(strict_types=1);

namespace Happones\Kinetix\Docs\OpenApi\Samples;

/**
 * An example request to an operation, for a {@see RequestSample} to write.
 */
final readonly class SampleRequest
{
    public const JSON = 'json';

    public const MULTIPART = 'multipart';

    public const FORM = 'form';

    /**
     * @param string                $method             upper case: `POST`
     * @param array<string, string> $headers            without the credential
     * @param mixed                 $body               arrays and scalars; null: no body
     * @param array<int, string>    $files              the form's fields that are files (`photo`, `photos[0]`)
     * @param string|null           $credentialHeader   the header that carries it (`Authorization`)
     * @param string                $credentialPrefix   what goes before it (`Bearer `)
     * @param string                $credentialVariable the environment variable to read it from
     */
    public function __construct(
        public string $method,
        public string $url,
        public array $headers = [],
        public mixed $body = null,
        public string $bodyType = self::JSON,
        public array $files = [],
        public ?string $credentialHeader = null,
        public string $credentialPrefix = '',
        public string $credentialVariable = 'API_TOKEN',
    ) {}

    public function hasBody(): bool
    {
        return $this->body !== null || $this->files !== [];
    }

    public function isJson(): bool
    {
        return $this->bodyType === self::JSON;
    }

    /**
     * A form's fields that aren't files, as a form sends them: a nested value
     * under its own name (`contact[email]`), a boolean as 1 or 0.
     *
     * @return array<string, string>
     */
    public function fields(): array
    {
        return array_diff_key($this->flat(is_array($this->body) ? $this->body : []), array_flip($this->files));
    }

    /**
     * @param  array<array-key, mixed> $values
     * @return array<string, string>
     */
    private function flat(array $values, string $parent = ''): array
    {
        $fields = [];

        foreach ($values as $key => $value) {
            $name = $parent === '' ? (string) $key : "{$parent}[{$key}]";

            $fields += match (true) {
                is_array($value) => $this->flat($value, $name),
                is_bool($value)  => [$name => $value ? '1' : '0'],
                default          => [$name => is_string($value) ? $value : ($value === null ? '' : (string) json_encode($value))],
            };
        }

        return $fields;
    }

    public function json(): string
    {
        return (string) json_encode($this->body, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
    }
}
