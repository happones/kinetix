<?php

declare(strict_types=1);

namespace Happones\Kinetix\Support;

/**
 * The cookie consent bar's configuration as the browser receives it, in the
 * `kinetix_cookie_consent` shared prop. Whether the visitor has already
 * chosen is resolved client-side from the cookie; this only ships the
 * configurable bits.
 *
 * @internal
 */
final class CookieConsent
{
    /**
     * @return array{enabled: false}|array{enabled: true, cookieName: string, expiryDays: int, domain: ?string, position: string, policyUrl: mixed}
     */
    public static function shared(): array
    {
        if (! config('kinetix.cookie_consent.enabled', false)) {
            return ['enabled' => false];
        }

        return [
            'enabled'    => true,
            'cookieName' => (string) config('kinetix.cookie_consent.cookie_name', 'kinetix_cookie_consent'),
            'expiryDays' => (int) config('kinetix.cookie_consent.expiry_days', 365),
            'domain'     => self::domain(),
            'position'   => (string) config('kinetix.cookie_consent.position', 'bottom'),
            'policyUrl'  => config('kinetix.cookie_consent.policy_url'),
        ];
    }

    /**
     * The domain the choice is saved for: the configured name, or what a
     * `[Class::class, 'method']` callback returns, without a leading dot.
     * Null (the current host only) when empty or not a host name: the value
     * becomes a cookie attribute.
     */
    public static function domain(): ?string
    {
        $domain = config('kinetix.cookie_consent.domain');

        // A domain name has no backslash: a string with one is an invokable
        // class, never looked up through the autoloader for a plain name.
        if (is_array($domain) || (is_string($domain) && str_contains($domain, '\\'))) {
            $callback = ConfigCallback::resolve($domain);
            $domain   = $callback === null ? null : $callback();
        }

        if (! is_string($domain)) {
            return null;
        }

        $domain = strtolower(ltrim(trim($domain), '.'));

        return preg_match('/^[a-z0-9-]+(\.[a-z0-9-]+)*$/', $domain) === 1 ? $domain : null;
    }
}
