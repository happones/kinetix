<?php

declare(strict_types=1);

namespace Happones\Kinetix\Webhooks;

/**
 * The headers Kinetix adds to a delivery, named after
 * `kinetix.webhooks.header_prefix` (`X-Kinetix-Event`).
 *
 * @internal
 */
final class WebhookHeaders
{
    public const string DEFAULT_PREFIX = 'X-Kinetix';

    /**
     * The configured prefix; the default when it can't name a header.
     */
    public static function prefix(): string
    {
        $prefix = self::configured();

        return self::isValid($prefix) ? $prefix : self::DEFAULT_PREFIX;
    }

    public static function configured(): string
    {
        $prefix = config('kinetix.webhooks.header_prefix');

        return is_string($prefix) && trim($prefix) !== '' ? rtrim(trim($prefix), '-') : self::DEFAULT_PREFIX;
    }

    public static function isValid(string $prefix): bool
    {
        return preg_match('/\A[A-Za-z][A-Za-z0-9-]*\z/', $prefix) === 1;
    }

    /**
     * @return array<string, string>
     */
    public static function for(string $event, ?string $deliveryId, ?string $signature = null): array
    {
        $prefix = self::prefix();

        return array_filter([
            "{$prefix}-Event"     => $event,
            "{$prefix}-Signature" => $signature,
            "{$prefix}-Delivery"  => $deliveryId,
            "{$prefix}-Test"      => WebhookTest::isTest($deliveryId) ? '1' : null,
        ], static fn (?string $value): bool => $value !== null);
    }
}
