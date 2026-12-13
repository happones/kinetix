---
name: kinetix-cookie-consent
description: "A shadcn-styled, config-driven cookie consent bar: accept/decline, custom text (config, props, slots), optional cookie categories with a Preferences dialog, and loading third-party scripts only after consent. Mount <KinetixCookieConsent /> once in your layout. Activates when adding a cookie/consent banner, a GDPR cookie notice, or gating analytics/marketing scripts on consent."
license: MIT
metadata:
  author: happones
---

# Kinetix Cookie Consent Development

## When to Apply

Activate this skill when:
- Adding a cookie consent / cookie notice banner.
- Mounting `<KinetixCookieConsent>`.

## Documentation

For full details, reference `docs/cookie-consent.md` (published at https://happones.github.io/kinetix/cookie-consent).

## Installation & Configuration

No migration, route, or controller — entirely config + a client-side cookie.

```php
'cookie_consent' => [
    'enabled'     => env('KINETIX_COOKIE_CONSENT_ENABLED', false),
    'cookie_name' => env('KINETIX_COOKIE_CONSENT_COOKIE_NAME', 'kinetix_cookie_consent'),
    'expiry_days' => env('KINETIX_COOKIE_CONSENT_EXPIRY_DAYS', 365),
    'domain'      => env('KINETIX_COOKIE_CONSENT_DOMAIN'), // null = this host only
    'position'    => env('KINETIX_COOKIE_CONSENT_POSITION', 'bottom'), // 'bottom' | 'top'
    'policy_url'  => env('KINETIX_COOKIE_CONSENT_POLICY_URL'),
    'message'     => null, // a translation key or text; null = Kinetix's
    'categories'  => [],   // optional, see below
],
```

**Scope**: accept/decline by default. Optional per-category consent: list
`categories` (key `[a-z0-9_-]{1,40}` => `label`, `description`, `required`,
`services[]`, `cookies[]`; texts go through `__()`) and the bar gets a
**Preferences** dialog (lazy chunk) with one switch per category; required
ones are "Always on"; nothing pre-ticked. Cookie value: `accepted` (all),
`declined` (required only), `custom:a|b` (those + required). To re-ask after
changing categories, change `cookie_name`. Invalid keys are dropped and named
by `kinetix:doctor`.

## Frontend

```vue
<KinetixCookieConsent />
<!-- or override the text for this mount -->
<KinetixCookieConsent :message="t('cookies.banner')" policy-url="/privacy" :accept-label="t('ok')" />
```

Props (override config, then Kinetix's default): `message`, `policyUrl`
(`null` hides the link), `policyLabel`, `acceptLabel`, `declineLabel`,
`preferencesLabel`. Slots: `#message="{ policyUrl, policyLabel }"` and
`#actions="{ accept, decline, openPreferences, hasCategories }"` (keep both an
accept and a decline path).

`useKinetixCookieConsent()` → `{ config, categories, visible, choice,
preferencesOpen, checkConsent, accept, decline, save(keys), allows(key),
whenAllowed(key, cb), openPreferences() }`. Load third-party scripts with
`whenAllowed('analytics', () => …)` (runs once, now or when allowed). Each
saved choice dispatches `window` event `kinetix:cookie-consent`
(`detail: { status, allowed }`). Server: `Happones\Kinetix\Support\CookieConsent::allows('analytics')`
(the cookie is excluded from `EncryptCookies` while the bar is enabled). While
`enabled` is false nothing is allowed; without categories only Accept allows.

- **Visibility is resolved entirely client-side**: on mount, `checkConsent()`
  reads the configured cookie (`cookie_name`); the bar shows only if it's
  absent. `accept()`/`decline()` write `accepted`/`declined` for `expiry_days`
  days — no server round-trip, no page reload.
- `<KinetixCookieConsent>` is a lazy shell: the bar's body loads only while the
  banner is enabled and the consent cookie is absent, or once
  `useKinetixCookieConsent().visible.value = true` (a "Cookie settings" link).
- **Subdomains** (one per team, say): set `domain` (`example.com`, or a
  callable array returning one, e.g. `config('session.domain')`) so one choice
  covers every subdomain. Ignored on a host outside that domain (localhost),
  where the cookie stays host-only; never a public suffix (`com`, `github.io`).
- Own cookies in the browser: `readCookie`, `writeCookie(name, value, { days, domain })`,
  `forgetCookie` from `@/composables/kinetixCookies` (the bar uses the same).
- To read consent server-side (e.g. to conditionally render a script tag):
  `request()->cookie(config('kinetix.cookie_consent.cookie_name')) === 'accepted'`.
- i18n `cookie_consent_message`/`cookie_consent_policy_link`/
  `cookie_consent_accept`/`cookie_consent_decline`.
