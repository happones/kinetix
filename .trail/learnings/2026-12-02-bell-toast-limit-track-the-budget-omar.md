---
title: "Bell toast limit: track the budget and the dismissals apart; a team switch is a silent baseline"
author: Omar
date: 2026-12-02
branch: main
cost: { minutes: 36, tokens: 290047 }
id: l-ff45fdfb
scope: repo
status: active
src: agent
touches:
  - tests/Feature/NotificationTeamScopeTest.php
  - resources/js/stores/kinetixNotifications.ts
  - resources/js/components/KinetixToaster.vue
  - resources/js/composables/useKinetixFlash.ts
---

## Decided
- The bell caps its toasts (`kinetix.notifications.max_toasts`, default 3, 0 = off); overflow updates ONE summary toast in place (fixed id) with a View button that opens the drawer. Opening the drawer closes every bell toast.
- The first list for a new user+team scope (`auth.user.id` + `kinetix_config.team_id ?? team`) is a baseline: no toasts, no sound; previous scope's toasts dismissed; a poll that resolves after the scope changed is dropped.
- Session-mode localStorage is keyed per user+team; legacy unscoped keys are removed.

## Tried and ruled out
- Freeing a slot after the toast's duration (+1 s): vue-sonner pauses timers while the stack is hovered or the tab is hidden, so slots freed while toasts stayed up; worse, dismissal only covered tracked ids, so opening the drawer left them covering its rows (seen in the browser, not in specs).
- Asking vue-sonner what is on screen: `toast.getToasts()` never prunes auto-closed toasts.

## Watch out
- vue-sonner fires NO close callback when its action button closes a toast, nor when the Toaster unmounts (layouts that re-create it per page). The store frees the slot inside the action wrapper and listens to `KINETIX_TOASTER_UNMOUNTED_EVENT`, which KinetixToaster dispatches on unmount; a duration + 60 s expiry is only a safety net.
- Budget (`activeToasts`) and dismissal (`shownToastIds`, bounded) must stay separate sets.

In the code: resources/js/stores/kinetixNotifications.ts (triggerToast, enterScope, dismissToasts), resources/js/components/KinetixToaster.vue, resources/js/composables/useKinetixFlash.ts. Repro: laravel-template, two teams, 15 unread in team 2, switch team.
