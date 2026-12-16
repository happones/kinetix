---
title: "Icon buttons hint with the Kinetix tooltip, never the browser's title, and tables share a single one"
author: Omar
date: 2026-12-16
branch: main
cost: { minutes: 19, tokens: 595391 }
id: l-6af72da0
scope: repo
status: active
src: agent
touches:
  - CHANGELOG.md
  - docs/permissions.md
  - gallery/messages.en.json
  - gallery/stubs/http.ts
  - resources/boost/skills/kinetix-permissions/SKILL.md
  - resources/js/components/KinetixRoleMatrix.vue
  - resources/js/components/KinetixRolesOverview.vue
  - resources/js/components/Roles/KinetixRoleCardActions.vue
  - resources/js/components/Roles/KinetixRoleEditorModal.vue
  - resources/js/composables/kinetixRoleCopy.ts
---

## Decided
Buttons that show only an icon keep an accessible name and show it in a tooltip on hover and keyboard focus. The user asked for this because the browser's own title is poor UX. Tables use one tooltip for all their row buttons, because one per button made a large table measurably slower to show (about 70 ms for 300 buttons, against under 1 ms).
In the code: `<KinetixTooltip label :text>`; `data-kinetix-tooltip` plus `KinetixSharedTooltip` in `KinetixTable`. `tests/js/iconTooltips.spec.ts` fails on a native title or a nameless icon button.
## Tried and ruled out
Leaving the tooltip as the button's description too: a screen reader would say "Edit, Edit". With `label`, the description is blank.
## Watch out
- A disabled button gets no pointer or focus, so its reason goes on a focusable wrapper or plain text.
- Tooltip outside, popover trigger inside: the other way round the tooltip's `data-state` replaces the popover's.
- Host browser tests that select `button[title="Edit"]` break: use the accessible name.
