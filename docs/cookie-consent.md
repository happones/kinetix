# Cookie Consent

A shadcn-styled cookie consent bar. Mount it once in your layout — it shows
until the visitor accepts or declines, then remembers the choice via a plain
browser cookie (no server round-trip) and stays hidden.

This is a **simple accept/decline bar** (comparable in scope to
`spatie/laravel-cookie-consent`), not a granular per-category consent
manager — there are no separate necessary/analytics/marketing toggles.

<Screenshot name="cookie-consent" alt="Cookie consent bar" />

---

## Installation

No migration, route, or controller — it's entirely config + a client-side cookie.

```php
'cookie_consent' => [
    'enabled' => env('KINETIX_COOKIE_CONSENT_ENABLED', false),

    // Name of the browser cookie recording the visitor's choice.
    'cookie_name' => env('KINETIX_COOKIE_CONSENT_COOKIE_NAME', 'kinetix_cookie_consent'),

    // How long the choice is remembered before the bar reappears.
    'expiry_days' => env('KINETIX_COOKIE_CONSENT_EXPIRY_DAYS', 365),

    // Domain the choice is saved for; null = the current host only.
    'domain' => env('KINETIX_COOKIE_CONSENT_DOMAIN'),

    // 'bottom' | 'top'.
    'position' => env('KINETIX_COOKIE_CONSENT_POSITION', 'bottom'),

    // Optional link to your cookie/privacy policy page, shown in the bar.
    'policy_url' => env('KINETIX_COOKIE_CONSENT_POLICY_URL'),
],
```

---

## The component

Mount it once, anywhere in your root layout — it renders nothing until the
config is enabled:

```vue
<script setup lang="ts">
import KinetixCookieConsent from '@/components/kinetix/KinetixCookieConsent.vue';
</script>

<template>
    <KinetixCookieConsent />
</template>
```

It takes no props — everything is driven by the `cookie_consent` config block,
shared to the frontend via the `kinetix_cookie_consent` Inertia prop.

### How visibility is resolved

Whether the visitor has already responded is resolved **entirely
client-side**: on mount, the component checks for the configured cookie
(`cookie_name`) and shows the bar only if it's absent. Clicking **Accept** or
**Decline** writes that cookie (`accepted` or `declined`) for `expiry_days`
days and hides the bar — no request to the server, no page reload.

The component is a light shell: the bar's code downloads only while the banner
is enabled and the visitor hasn't chosen yet. Visitors who already chose, and
apps with the banner off, never load it. To show the bar again (a "Cookie
settings" link, for example), set it visible:

```ts
import { useKinetixCookieConsent } from '@/composables/useKinetixCookieConsent';

useKinetixCookieConsent().visible.value = true;
```

### One choice for every subdomain

By default the cookie belongs to the host the visitor chose on, so an app that
gives each team its own subdomain (`acme.example.com`, `globex.example.com`)
asks again on every one. Set `domain` to save the choice for the whole domain:

```dotenv
KINETIX_COOKIE_CONSENT_DOMAIN=example.com
```

Or reuse the session cookie's domain with a callback (a callable array, so the
config stays cacheable):

```php
'domain' => [App\Support\CookieDomain::class, 'consent'],
```

```php
class CookieDomain
{
    public static function consent(): ?string
    {
        return config('session.domain'); // '.example.com'
    }
}
```

- A leading dot is optional; an empty value keeps the host-only cookie. A
  value that is not a host name (letters, digits, dashes and dots) is ignored
  the same way: it becomes a cookie attribute.
- On a host outside the domain (`localhost`, a preview URL) the choice is saved
  for that host, as without `domain`: browsers drop a cookie whose domain the
  host is not under.
- A choice already saved on the host is replaced by the domain-wide one the
  next time the visitor picks. Until then they keep the host's choice there.
- Use a registrable domain (`example.com`), never a public suffix such as
  `com` or `github.io`: the browser rejects it and the bar keeps coming back.

In your own pages, `@/composables/kinetixCookies` reads and writes cookies the
same way the bar does: `readCookie(name)`, `writeCookie(name, value, { days,
domain })` and `forgetCookie(name, domain?)` (site-wide path, `SameSite=Lax`,
safe during server-side rendering).

If you need to know server-side whether a visitor has consented (e.g. to
conditionally render a script tag), read the same cookie from the incoming
request:

```php
$hasAccepted = request()->cookie(config('kinetix.cookie_consent.cookie_name')) === 'accepted';
```

---

## Localization

The bar's message, "Learn more" policy link text, and the two button labels
are all translatable (`cookie_consent_*`), localized across all supported
locales (en/es/fr/pt/zh/ja/ru).
