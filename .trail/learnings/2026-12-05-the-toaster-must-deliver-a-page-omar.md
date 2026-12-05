---
title: "The toaster must deliver a page's initial toasts after it mounts, not in setup"
author: Omar
date: 2026-12-05
branch: main
cost: { minutes: 3, tokens: 32154 }
id: l-109bc33d
scope: repo
status: active
src: agent
touches:
  - CHANGELOG.md
  - config/kinetix.php
  - docs/connected-accounts.md
  - resources/boost/skills/kinetix-connected-accounts/SKILL.md
  - src/ConnectedAccounts/ConnectedAccountController.php
  - tests/Feature/ConnectedAccountsTest.php
  - tests/js/components/KinetixToasterInitialFlash.spec.ts
  - resources/js/components/KinetixToaster.vue
---

## Decided
- `<KinetixToaster>` delivers the toasts a page arrives with (Inertia flash channel, `kinetix_toast` prop) in `onMounted`. vue-sonner 2.x's `<Toaster>` subscribes to `ToastState` in a `watchEffect` of its own setup, which runs after its parent's setup, and `ToastState.publish()` only reaches current subscribers: nothing published earlier is replayed. A child is mounted before its parent, so in the parent's `onMounted` it is listening.

## Tried and ruled out
- Trusting KinetixToasterFlash.spec: it mocks vue-sonner (`toast.*` spies), so "shown at mount time" passed while nothing reached the screen. KinetixToasterInitialFlash.spec mounts the real library and asserts `[data-sonner-toast]` in the DOM.

## Watch out
- Inertia visits never showed the bug (their `flash` event arrives with the toaster mounted); only full page loads with a flash did, e.g. the OAuth return after linking an account.
- The gallery root also mounts a bare vue-sonner `<Toaster>`: a toast can render twice there, so the e2e looks for at least one toast with the text.

In the code: resources/js/components/KinetixToaster.vue (onMounted), tests/js/components/KinetixToasterInitialFlash.spec.ts, gallery/ToasterFlashPage.vue (specimen toaster-initial-flash), scripts/e2e-toaster-flash.mjs (`npm run test:e2e:toaster`).
