---
title: "Absolutely positioned helpers inside a ScrollArea escape its viewport; clip at the viewport, not the root"
author: Omar
date: 2026-12-05
branch: main
cost: { minutes: 33, tokens: 427350 }
id: l-19f0f8af
scope: repo
status: active
src: agent
touches:
  - CHANGELOG.md
  - docs/billing.md
  - docs/connected-accounts.md
  - gallery/messages.en.json
  - resources/boost/skills/kinetix-billing/SKILL.md
  - resources/boost/skills/kinetix-connected-accounts/SKILL.md
  - resources/js/composables/useKinetixStripe.ts
  - resources/lang/de/kinetix.php
  - resources/lang/en/kinetix.php
  - resources/lang/es/kinetix.php
---

## Decided
- The ScrollArea viewport is `relative`. An `sr-only` hint or a hidden native select inside a scroll area takes the nearest positioned ancestor as its containing block. With only the root `relative`, that was the root, so the helper escaped the viewport's `overflow: scroll`, overflowed the root at its static position (the bottom of a long form) and made the modal's fixed wrapper scrollable. Wheeling past the form's end then scrolled the whole panel off screen.
- A `scrollBody` panel in KinetixModal is also `overflow-hidden` (defense in depth).

## Tried and ruled out
- `overflow-hidden` on the ScrollArea root (what the host report proposed, older shadcn-vue style): the viewport is focusable (reka gives it tabindex=0), and its 3px focus ring sits outside its box, so clipping the root hides the keyboard focus indicator.
- `overflow-hidden` on a bare `fullscreen` panel: its body "decides what scrolls" and may have no scroller of its own; the wrapper is what keeps that content reachable.

## Watch out
- The gallery's plain long form did not reproduce it: the bug needs an absolutely positioned descendant, and real Kinetix forms have them (sr-only, reka bubble selects). The `modal-scroll` specimen now has a top-placed variant with sr-only hints for this.
- The report's 488 px panel was `placement="top"` (`sm:max-h-[calc(90dvh-1rem)]` at 560 px tall).

In the code: resources/js/components/primitives/ScrollArea.vue (viewport class), primitives/KinetixModal.vue (panel class list), gallery/ModalScrollPage.vue, scripts/e2e-modal-scroll.mjs (`npm run test:e2e:modals`), tests/js/components/KinetixModalShell.spec.ts.
