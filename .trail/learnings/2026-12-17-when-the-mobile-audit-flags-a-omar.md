---
title: "When the mobile audit flags a checkbox in a scrolling grid, look for what covers it before making it bigger"
author: Omar
date: 2026-12-17
branch: main
cost: { minutes: 4, tokens: 201562 }
id: l-bae6c9a8
scope: repo
status: active
src: agent
touches:
  - CHANGELOG.md
  - resources/js/components/KinetixConfirmModal.vue
  - resources/js/components/KinetixNotificationItem.vue
  - resources/js/components/KinetixUpgradeModal.vue
  - resources/js/components/primitives/KinetixModal.vue
  - tests/js/components/KinetixConfirmModal.spec.ts
  - tests/js/components/KinetixModalShell.spec.ts
  - docs/billing.md
  - gallery/messages.en.json
  - gallery/specimens.ts
---

## Decided
The role editor's checkboxes failed the touch-target audit while their touch area was already 26px. The pinned module column covered them. The matrix now keeps the size of its pinned row and column free when the browser brings a focused checkbox into view, and on a phone the pinned column is capped so a long module name wraps.

In the code: `Roles/KinetixRoleEditorModal.vue` measures the corner cell with a ResizeObserver and sets `scroll-padding`; the column's inner span has `max-w-40 sm:max-w-none`.

## Tried and ruled out
- Making the checkbox bigger: `KinetixCheckbox` already extends its touch area with an `after:` layer, and the audit counts it. It would change every checkbox and leave these covered.
- A fixed scroll padding: the column is as wide as the longest module name and the header as tall as its wrapped labels, so any number is wrong for some app.

## Watch out
- The audit prints the painted size (16x16) even when the failure is about being covered. Check with `elementFromPoint` what sits on top.
- The audit scrolls each control to the center; only tabbing forward and back shows what a keyboard user gets. Before the fix, 78 of 98 checkboxes were covered going backwards at 375px, and some on a computer too.
- A max width on a table cell is ignored by automatic table layout; it has to go on an element inside the cell.
