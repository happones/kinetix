---
title: "Field help opens on hover and stays on click, and an open popover gets Escape and Tab before the dialog under it"
author: Omar
date: 2026-12-30
branch: main
cost: { minutes: 18, tokens: 305381 }
id: l-a84e4dae
scope: repo
status: active
src: agent
touches:
  - resources/js/composables/useKinetixFocusTrap.ts
---

## Decided
- `->help()` is a popover, not a hover card: hover never happens on a phone and a hover card can't be reached with a keyboard. The mouse opens it for a look; a click, a tap or Enter keeps it open.
- The two states read "When on / When off" with the current one marked, not "If you turn it on": that sentence is false while the toggle is already on.
- What deletes, charges or publishes stays in `helperText()`, always visible.
- KinetixModal and KinetixSheet leave Escape and Tab to a reka layer open over them. Before, Escape on an open calendar closed the whole form.

## Tried and ruled out
- Handling the click on the trigger itself to keep a hovered panel open: it depended on which listener ran first. A capture listener on a wrapper always runs before.
- Handling Escape inside the help only: every picker and select inside a modal had the same fault.

## Watch out
- reka drops the `ref` of the element under `as-child`: a template ref on that button stays null. Unit tests passed with it; only the browser showed focus falling to `<body>`.

In the code: `resources/js/components/KinetixFieldHelp.vue`, `hasOpenFloatingLayer()` in `resources/js/composables/useKinetixFocusTrap.ts`, `src/Forms/Components/Concerns/HasHelp.php`.
