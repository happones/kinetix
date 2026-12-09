---
title: "Kinetix's shared props resolve the team without aborting, because the error page renders them for the URL that failed"
author: Omar
date: 2026-12-09
branch: main
id: l-1bda334d
scope: repo
status: active
src: agent
touches:
  - AGENTS.md
  - CHANGELOG.md
  - docs/team-switcher.md
  - resources/boost/skills/kinetix-team-switcher/SKILL.md
  - src/KinetixServiceProvider.php
  - src/Support/KinetixTeams.php
---

## Decided
Every `kinetix_*` shared prop runs inside `KinetixTeams::withoutAborting()`. On a URL naming a team that isn't the user's (another team, a removed membership, the old slug of a renamed team), they get no team instead of a 404. The error page (Inertia v3 `withSharedData()`, or any handler that renders an Inertia page) evaluates the shared props for the very URL that failed. A 404 thrown there escapes the exception handler, and PHP ends the request with a fatal error and an empty 500.

## Tried and ruled out
- Making only `kinetix_config.team_id` lenient. The other team-reading props (notifications, presence, announcements, onboarding, team switcher, features) would throw next.
- Detecting "we are rendering an exception". Laravel exposes no such flag, and a page whose shared props abort always ends up rendering them again in the handler anyway.

## Watch out
- Nothing is memoized for a refused team, so the strict `currentTeamKey()` / `keyFor()` still answers 404 on the same request. Don't store `[null, null]` in the memo.
- Only `NotFoundHttpException` is caught. Membership is enforced by route middleware (`SetPermissionsTeam`) and by data reads, never by the shared props.
- Host shared props should use `currentTeamKeyOrNull()` / `currentTeamOrNull()`.

In the code: src/Support/KinetixTeams.php (withoutAborting, resolveSegmentLeniently), src/KinetixServiceProvider.php (end of shareInertiaData), tests/Feature/SharedPropsForeignTeamTest.php.
