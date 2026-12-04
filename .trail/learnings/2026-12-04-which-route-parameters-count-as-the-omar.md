---
title: "Which route parameters count as the team: current_team always, team configurable, routes may declare their own"
author: Omar
date: 2026-12-04
branch: main
cost: { minutes: 34, tokens: 291321 }
id: l-6b6473c1
scope: repo
status: active
src: agent
touches:
  - CHANGELOG.md
  - config/kinetix.php
  - docs/notifications.md
  - resources/boost/skills/kinetix-notifications/SKILL.md
  - resources/js/components/KinetixNotifications.vue
  - resources/js/components/KinetixToaster.vue
  - resources/js/composables/useKinetixFlash.ts
  - resources/js/stores/kinetixNotifications.ts
  - resources/js/types/kinetix.ts
  - resources/lang/de/kinetix.php
---

## Decided
- `{current_team}` is always the team. Other parameters count only when listed in `kinetix.tenancy.team_parameters` (default `['team']`, kept for compatibility) or declared by the route itself through the `kinetix_team_parameter` route action. Billing declares `team`, so it keeps working when a host sets `[]`.
- A host whose own `{team}` names a business on a public page (client links) sets `[]`. Before this, the permission team middleware on the whole `web` group 404'd signed-in non-members there.
- The membership 404 stays for every parameter that counts. Kinetix cannot tell a "panel" route from another one, so "return null instead of 404 on non-panel routes" was dropped.

## Tried and ruled out
- Changing the default to `[]`: hosts that use `{team}` as their panel segment would silently lose Kinetix's membership check.

## Watch out
- Never read `$request->route('team')` by hand. Go through `KinetixTeams::teamParameters()`, `routeSegment()` and `routeSegmentFor()`. Eight call sites used to duplicate `current_team ?? team`.
- A new Kinetix route group that uses `{team}` must declare it: `Route::group(['kinetix_team_parameter' => 'team'], ...)`. RouteRegistrar does not accept custom attributes, so nest a plain `Route::group`.

In the code: src/Support/KinetixTeams.php (teamParameters/routeSegment/routeSegmentFor), src/Billing/BillingRoutes.php, config/kinetix.php tenancy.team_parameters, tests/Feature/TeamResolutionTest.php, tests/Feature/BillingAuthorizationTest.php.
