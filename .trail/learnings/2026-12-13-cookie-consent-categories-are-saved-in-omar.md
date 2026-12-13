---
title: "Cookie consent categories are saved in the same cookie, and Laravel must not encrypt it"
author: Omar
date: 2026-12-13
branch: main
cost: { minutes: 10, tokens: 314137 }
id: l-5b7237cc
scope: repo
status: active
src: agent
touches:
  - CHANGELOG.md
  - config/kinetix.php
  - docs/.vitepress/config.ts
  - docs/forms.md
  - docs/maps.md
  - resources/boost/skills/kinetix-forms/SKILL.md
  - resources/boost/skills/kinetix-maps/SKILL.md
  - resources/js/components/Form/KinetixFormField.vue
  - resources/js/components/Form/kinetixFormFieldLoaders.ts
  - resources/js/components/Form/kinetixFormFieldRegistry.ts
---

## Decided
- Per-category consent is optional (`cookie_consent.categories`). The choice stays in the one consent cookie: `accepted` (all), `declined` (required only), `custom:a|b` (those plus required). The values saved before keep their meaning, and nothing is switched on in advance.
- The bar's text comes from a prop, then `cookie_consent.message` (a translation key or text, translated on the server, so the once-prop's locale key keeps it in the right language), then Kinetix's own. The `message` and `actions` slots replace those parts. The shell forwards its slots to the lazy body.
- Scripts load after consent through `whenAllowed(category, cb)`. A `kinetix:cookie-consent` window event is for tag managers, and `CookieConsent::allows()` is for the server. While the bar is off, nothing is allowed.

## Watch out
- The browser writes the consent cookie unencrypted, so Laravel's EncryptCookies turned it into null on the server. The documented `request()->cookie(...) === 'accepted'` had never worked. Kinetix calls `EncryptCookies::except(cookieName)` at boot while the bar is enabled; a mutation check proved the test fails without it.
- A body with two roots (the bar plus a teleported dialog) drops the host's attributes: `inheritAttrs: false` and bind `$attrs` on the bar.

In the code: src/Support/CookieConsent.php, src/KinetixServiceProvider.php (EncryptCookies::except), resources/js/composables/useKinetixCookieConsent.ts, resources/js/components/CookieConsent/.
