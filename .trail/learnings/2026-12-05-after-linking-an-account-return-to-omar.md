---
title: "After linking an account, return to the page the link started from, taken from a same-origin Referer"
author: Omar
date: 2026-12-05
branch: main
cost: { minutes: 5, tokens: 66229 }
id: l-6beea7b9
scope: repo
status: active
src: agent
touches:
  - CHANGELOG.md
  - gallery/ModalScrollPage.vue
  - resources/js/components/primitives/KinetixModal.vue
  - resources/js/components/primitives/ScrollArea.vue
  - scripts/e2e-modal-scroll.mjs
  - tests/js/components/KinetixModalShell.spec.ts
  - src/ConnectedAccounts/ConnectedAccountController.php
  - tests/Feature/ConnectedAccountsTest.php
  - docs/connected-accounts.md
---

## Decided
- The connected-accounts link callback runs on APP_URL (one redirect URI for every team), so a fixed `connected_accounts.redirect` lands a subdomain team on the apex. `redirect/{provider}` keeps the page the link started from in the session (from its `Referer`, only when the Referer has the same origin as that request: the team's host or the app host), and the callback pulls it once. `connected_accounts.redirect` is the fallback, and it can be a callable array (user, provider).
- The outcome goes through `KinetixFlash` (what `<KinetixToaster>` shows); the old `status` / `error` flashes stay for host apps that read them.

## Tried and ruled out
- `url()->previous()`: it reads the Referer header first, unvalidated (an attacker page linking to the start would make the callback an open redirect), and its session fallback is not stored for Inertia XHR visits, so it points at the last full page load.
- A `?return=` query parameter from the frontend: needs the same origin check anyway, and changes the published JS for no gain.

## Watch out
- The base TestCase sets `kinetix.middleware` to `[]`, so Kinetix routes have no session in tests. ConnectedAccountsTest sets `['web']` + `session.driver=array` to test the remembered page and the toasts.
- With subdomain tenancy the session cookie must be shared (`SESSION_DOMAIN`), or the callback on APP_URL can't read what the team host stored.

In the code: src/ConnectedAccounts/ConnectedAccountController.php (rememberReturnUrl, linkReturnUrl, isSameOrigin, linkOutcome), tests/Feature/ConnectedAccountsTest.php, docs/connected-accounts.md ("After linking").
