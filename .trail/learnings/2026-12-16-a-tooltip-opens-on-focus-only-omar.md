---
title: "A tooltip opens on focus only when the person moved it, and every icon-only button has one"
author: Omar
date: 2026-12-16
branch: main
cost: { minutes: 44, tokens: 335569 }
id: l-76e05457
scope: repo
status: active
src: agent
touches:
  - CHANGELOG.md
  - config/kinetix.php
  - database/migrations/2026_01_01_000057_add_user_agent_to_kinetix_api_logs_table.php
  - docs/integration-logs.md
  - gallery/messages.en.json
  - gallery/stubs/http.ts
  - resources/boost/skills/kinetix-tokens/SKILL.md
  - resources/js/components/IntegrationLogs/LogDetailModal.vue
  - resources/js/types/kinetix.ts
  - resources/lang/de/kinetix.php
---

## Decided
Every button that shows only an icon has a tooltip with its accessible name; the user asked for the remaining ~80 after the native titles were replaced. Focus opens it only after Tab, arrows, Home or End, because a dialog or date picker opened with Enter focuses its first button (Close, Previous month) and the hint popped up over every dialog.
In the code: `useKinetixFocusIntent`; rows use a bare `data-kinetix-tooltip` (shows the `aria-label`) under a `KinetixSharedTooltip`, one-offs use `KinetixTooltip label`. `tests/js/iconTooltips.spec.ts` lists the exceptions with their reason and which host serves each subcomponent.
## Tried and ruled out
- `:focus-visible` alone: browsers also match it on focus moved by script after a key press.
- A tooltip rendered in the body for the lightbox: nothing outside the fullscreen element shows, and it took the page's theme. Hence `inline`.
## Watch out
- Nested shared areas both answered for a control; the nearest one wins now.
- reka's calendar arrows carry a hard-coded English "Previous page"; pass an `aria-label`.
- With vitest fake timers Vue drops an event fired in the same millisecond its listener was added: advance 1 ms after mounting.
- A spec that clears `document.body` with components still mounted crashes once they hold a teleport: unmount them.
- A primitive is imported by relative path inside components; a spec enforces it.
