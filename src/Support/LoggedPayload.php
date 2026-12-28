<?php

declare(strict_types=1);

namespace Happones\Kinetix\Support;

/**
 * Data from outside, made ready for the JSON column of a log: secret-looking
 * keys redacted, bytes that aren't UTF-8 replaced, a size limit.
 *
 * @internal
 */
final class LoggedPayload
{
    /**
     * Null when empty; a marker when it is longer than `$limit` bytes.
     *
     * @param  array<array-key, mixed>      $data
     * @param  list<string>                 $redact more key fragments to redact
     * @return array<array-key, mixed>|null
     */
    public static function from(array $data, int $limit, array $redact = []): ?array
    {
        if ($data === []) {
            return null;
        }

        $data = self::scrub(SensitiveKeys::redact($data, $redact));

        return strlen((string) json_encode($data)) > $limit ? ['_truncated' => true] : $data;
    }

    /**
     * Without this, one such byte makes the whole row fail, and a caller could
     * keep its requests out of the log that way.
     *
     * @param  array<array-key, mixed> $data
     * @return array<array-key, mixed>
     */
    private static function scrub(array $data): array
    {
        $clean = [];

        foreach ($data as $key => $value) {
            $clean[is_string($key) ? mb_scrub($key, 'UTF-8') : $key] = match (true) {
                is_string($value) => mb_scrub($value, 'UTF-8'),
                is_array($value)  => self::scrub($value),
                default           => $value,
            };
        }

        return $clean;
    }
}
