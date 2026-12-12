---
title: "The plan and the billing page use the newest valid subscription, not Cashier's newest row"
author: Omar
date: 2026-12-12
branch: main
cost: { minutes: 20, tokens: 228340 }
id: l-4d356831
scope: repo
status: active
src: agent
touches:
  - CHANGELOG.md
  - docs/tables.md
  - resources/boost/skills/kinetix-timezones/SKILL.md
  - src/Calendar/CalendarMoveController.php
  - src/Forms/Form.php
  - src/Support/DisplayTimezone.php
  - src/Support/KinetixTimezone.php
  - src/Support/WallTime.php
  - src/Tables/Filters/Concerns/InterpretsInTimezone.php
  - src/Tables/Filters/DateTimeFilter.php
---

## Decided
Cashier's `subscription($type)` returns the newest row of the type whatever its state. With a canceled newer duplicate next to an active older one, the team fell to the free plan and cancel/swap acted on the dead row (a host hit it in production). Kinetix now asks the billable's `subscription($type)` first, keeps it when it is valid, and otherwise takes the newest valid row of the type from Cashier's `subscriptions` relation (already loaded, ordered by created_at desc). Only when none is valid does the newest row stay. `BillingManager::subscribed()` also counts that valid older row, because Cashier's `subscribed()` reads only the newest.

## Tried and ruled out
A trait that overrides `subscription()` on the host's billable (the host's proposal): it adds a method to host models, so it can collide, and every host would have to add it. The resolution lives in an internal class (`CurrentSubscription::of`), and the host's own override is still asked first.

## Watch out
Rows created in the same second tie on created_at: tests must set `created_at` explicitly, or SQLite returns them oldest first. Any new code that reads the plan's subscription must go through `CurrentSubscription::of`, not `$billable->subscription()`.

In the code: src/Billing/CurrentSubscription.php, HasPlan::resolveCurrentPlan, BillingManager::subscription()/subscribed(), tests/Feature/BillingStripeReconcileTest.php (datedRow).
