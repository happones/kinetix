---
title: "Someone with no team lands on a page that lists invitations only for a verified email, and revoking moves their current team"
author: Omar
date: 2026-12-14
branch: main
cost: { minutes: 18, tokens: 283202 }
id: l-c87eeeff
scope: repo
status: active
src: agent
touches:
  - CHANGELOG.md
  - config/kinetix.php
  - docs/membership.md
  - docs/team-switcher.md
  - gallery/specimens.ts
  - resources/boost/skills/kinetix-membership/SKILL.md
  - resources/boost/skills/kinetix-team-switcher/SKILL.md
  - resources/js/components/KinetixNoTeam.vue
  - resources/js/types/kinetix.ts
  - resources/lang/de/kinetix.php
---

## Decided
- `kinetix.team-required` (after `auth`) sends a signed-in user in no team to `no_team.redirect` (Kinetix's `{prefix}/no-team` by default); teams off = no route, middleware passes. The user asked for "a page for someone with no account/team, customizable", v0.319.0.
- The page lists pending invitations to the account's email ONLY when that email is verified (MustVerifyEmail::hasVerifiedEmail(), else email_verified_at). An app with open sign-up lets anyone register any address; listing by an unverified email would hand them invitations meant for that mailbox. The link still goes through the invitation page, which re-checks the signed-in account.
- Revoke moves current_team_id (the foreign key of team_switcher.current_relation) to the user's lowest-key team, or null, but only once detach_member removed them; while the app's pivot still has them, nothing changes. `membership.reset_current_team` false opts out.

## Watch out
- A route name in no_team.redirect is built with no parameters (no team to fill them); a mistyped name falls back to being a path. kinetix:doctor warns on both.
- Testbench: a route added inside a test needs `Route::getRoutes()->refreshNameLookups()` before `Route::has()` sees it.

In the code: src/Teams/NoTeamController.php, NoTeamDestination.php, Middleware/EnsureUserHasTeam.php; KinetixTeams::userHasAnyTeam/moveOffTeam; KinetixMembership::revoke; tests/Feature/NoTeamTest.php.
