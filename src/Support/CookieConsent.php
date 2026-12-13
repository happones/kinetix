<?php

declare(strict_types=1);

namespace Happones\Kinetix\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * The visitor's cookie choice, and the bar's configuration as the browser
 * receives it (the `kinetix_cookie_consent` shared prop). The choice lives
 * in a plain browser cookie the bar writes:
 *
 * - `accepted`: every category;
 * - `declined`: only the required ones;
 * - `custom:analytics|marketing`: those, plus the required ones.
 */
final class CookieConsent
{
    /**
     * A category key: it is written into the cookie's value.
     */
    public const CATEGORY_KEY = '/^[a-z0-9_-]{1,40}$/i';

    /**
     * Whether the visitor allowed a category of cookies (`analytics`,
     * `marketing`…). A required category is always allowed; anything else
     * needs a choice that includes it. Without categories configured, only
     * "Accept" allows.
     */
    public static function allows(string $category, ?Request $request = null): bool
    {
        if (! config('kinetix.cookie_consent.enabled', false)) {
            return false;
        }

        if (in_array($category, self::required(), true)) {
            return true;
        }

        $request ??= request();
        $value = $request->cookies->get(self::cookieName());

        if ($value === 'accepted') {
            return true;
        }

        if (! is_string($value) || ! str_starts_with($value, 'custom:')) {
            return false;
        }

        return in_array($category, explode('|', substr($value, 7)), true);
    }

    /**
     * The name of the cookie that holds the choice.
     */
    public static function cookieName(): string
    {
        $name = config('kinetix.cookie_consent.cookie_name');

        return is_string($name) && $name !== '' ? $name : 'kinetix_cookie_consent';
    }

    /**
     * @internal The shared prop.
     *
     * @return array<string, mixed>
     */
    public static function shared(): array
    {
        if (! config('kinetix.cookie_consent.enabled', false)) {
            return ['enabled' => false];
        }

        return [
            'enabled'    => true,
            'cookieName' => self::cookieName(),
            'expiryDays' => (int) config('kinetix.cookie_consent.expiry_days', 365),
            'domain'     => self::domain(),
            'position'   => (string) config('kinetix.cookie_consent.position', 'bottom'),
            'policyUrl'  => config('kinetix.cookie_consent.policy_url'),
            'message'    => self::text(config('kinetix.cookie_consent.message')),
            'categories' => self::categories(),
        ];
    }

    /**
     * The configured categories as the bar shows them, labels translated.
     * An entry whose key can't be written into the cookie is left out
     * (`kinetix:doctor` names it).
     *
     * @return list<array{key: string, label: string, description: ?string, required: bool, services: list<string>, cookies: list<string>}>
     */
    public static function categories(): array
    {
        $configured = config('kinetix.cookie_consent.categories', []);

        if (! is_array($configured)) {
            return [];
        }

        $categories = [];

        foreach ($configured as $key => $entry) {
            if (! is_string($key) || preg_match(self::CATEGORY_KEY, $key) !== 1) {
                continue;
            }

            $entry = is_array($entry) ? $entry : [];

            $categories[] = [
                'key'         => $key,
                'label'       => self::text($entry['label'] ?? null) ?? Str::headline($key),
                'description' => self::text($entry['description'] ?? null),
                'required'    => (bool) ($entry['required'] ?? false),
                'services'    => self::texts($entry['services'] ?? []),
                'cookies'     => self::texts($entry['cookies'] ?? []),
            ];
        }

        return $categories;
    }

    /**
     * The configured keys a cookie can't carry.
     *
     * @internal Diagnostics (`kinetix:doctor`).
     *
     * @return list<string>
     */
    public static function invalidCategoryKeys(): array
    {
        $configured = config('kinetix.cookie_consent.categories', []);

        if (! is_array($configured)) {
            return [];
        }

        return array_values(array_map(
            static fn (int|string $key): string => (string) $key,
            array_filter(array_keys($configured), static fn (int|string $key): bool => ! is_string($key) || preg_match(self::CATEGORY_KEY, $key) !== 1),
        ));
    }

    /**
     * @return list<string>
     */
    private static function required(): array
    {
        return array_values(array_map(
            static fn (array $category): string => $category['key'],
            array_filter(self::categories(), static fn (array $category): bool => $category['required']),
        ));
    }

    /**
     * A translation key or plain text, translated; null when empty.
     */
    private static function text(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $translated = __($value);

        return is_string($translated) ? $translated : $value;
    }

    /**
     * @return list<string>
     */
    private static function texts(mixed $values): array
    {
        if (! is_array($values)) {
            return [];
        }

        return array_values(array_filter(array_map(self::text(...), $values), static fn (?string $text): bool => $text !== null));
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
