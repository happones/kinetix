---
title: "A newly activated member lands in the team of their invitation, through a route name or a callback, never the session's team"
author: Omar
date: 2026-12-10
branch: main
cost: { minutes: 8, tokens: 57534 }
id: l-538159b7
scope: repo
status: active
src: agent
touches:
  - CHANGELOG.md
  - config/kinetix.php
  - docs/channels.md
  - docs/flows.md
  - docs/reports.md
  - docs/scheduling.md
  - resources/boost/skills/kinetix-channels/SKILL.md
  - resources/boost/skills/kinetix-flows/SKILL.md
  - resources/boost/skills/kinetix-reports/SKILL.md
  - src/Support/KinetixSchedule.php
---

## Decided
- `membership.redirect_after` follows the team switcher's `redirect_after_create` pattern: a path (unchanged default `/`), a route name, or a callable array given ($user, MemberProvision). One key, not the `redirect_after_route` Checkify proposed. User approved.
- For a route name, only the team parameters the target route actually has are filled (`KinetixTeams::teamParametersOf($route)` ∩ `$route->parameterNames()`), with the provision team's route key. Passing a parameter the route lacks would turn into `?abarrotes` on the URL.
- The team comes from the provision, never the session or the user's current team: right after login there is no reliable current team, and the person must land where they were invited.
- `intended()` still wins, as before.
- The name typed at invitation pre-fills the activation field (always on); it stays editable and required server-side.

## Watch out
- A route that can't be built with the team alone (other required parameters, or teams off) catches UrlGenerationException, reports it and lands on `/`: the member is already signed in, a 500 there would strand them.
- A `redirect_after` string that is also a route name now resolves as the route.

In the code: MembershipController::redirectAfterActivation / teamRouteParameters / provisionTeam, KinetixTeams::teamParametersOf, KinetixMemberActivation.vue `name` prop, tests/Feature/MembershipActivationLandingTest.php.
