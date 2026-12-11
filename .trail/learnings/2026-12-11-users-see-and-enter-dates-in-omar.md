---
title: Users see and enter dates in their own timezone through a page-level composable; storage and the pickers stay in app.timezone
author: Omar
date: 2026-12-11
branch: main
cost: { minutes: 9, tokens: 110911 }
id: l-1de1ecaa
scope: repo
status: active
src: agent
touches:
  - CHANGELOG.md
  - docs/billing.md
  - docs/entitlements.md
  - resources/boost/skills/kinetix-billing/SKILL.md
  - resources/boost/skills/kinetix-entitlements/SKILL.md
  - src/Billing/Exceptions/PlanFeatureUnavailableException.php
  - src/Billing/Middleware/EnsurePlanCapability.php
  - src/Billing/Middleware/PlanFeatureMiddleware.php
  - src/Billing/UpsellResponse.php
  - src/Entitlements/Entitlement.php
---

## Decided
- Conversion happens at the page edge with `useKinetixZonedTime()`: `toLocal()` fills a picker with the user's wall time, `toStorage()` turns the input back into a naive value in `app.timezone` (UTC recommended) before submit, `format()` shows it. The pickers themselves stay naive in `app.timezone`, as before.
- `toStorage()` returns a naive `Y-m-d H:i:s` in `app.timezone`, not an ISO `Z` string: Eloquent writes a Carbon's wall time without converting its zone, so a `Z` value would be stored wrong whenever `app.timezone` is not UTC. `toUtc()` exists for APIs that take instants.
- The user's zone: option → `kinetix_config.display_timezone` (server-resolved per team, the same zone the tables use) → browser → `app.timezone`.
- Calendar dates and bare times pass through unconverted, matching the server rule for `date` casts.
- DST resolution copies Carbon (checked with `Carbon::parse(..., 'America/New_York')`): a skipped time moves forward, a repeated time is its first occurrence.

## Tried and ruled out
- A per-field server option on DateTimePicker that converts on fill and save: bigger change, left as a follow-up.

## Watch out
- `display_timezone` is now shared on every page, the error page included, so a host callback that throws is reported and shared as null instead of breaking every response.
- `catch (Throwable $e)` in `KinetixServiceProvider` needs `\Throwable`: the class is not imported there and the unqualified name silently catches nothing.

In the code: `resources/js/composables/useKinetixZonedTime.ts`, `resources/js/composables/kinetixZonedTime.ts`, `KinetixServiceProvider::sharedDisplayTimezone()`, `docs/timezones.md`, skill `kinetix-timezones`.
