---
title: "Kinetix schedules its modules' maintenance commands itself, but never twice and never the audit-trail prune by default"
author: Omar
date: 2026-12-10
branch: main
cost: { minutes: 11, tokens: 73700 }
id: l-f0ac158e
scope: repo
status: active
src: agent
touches:
  - CHANGELOG.md
  - config/kinetix.php
  - docs/announcements.md
  - docs/confidential.md
  - docs/health.md
  - docs/integration-logs.md
  - docs/mail-templates.md
  - docs/pdf-templates.md
  - docs/queue.md
  - docs/reports-center.md
---

## Decided
- While a module is on, Kinetix registers its commands on the app's scheduler from `callAfterResolving(Schedule::class)` (console only): dispatch-due every minute; report-runs, api-logs, webhooks and exports prunes daily. `kinetix.schedule.enabled` false hands all back to the app. User approved.
- The activity prune is opt-in (`schedule.activity_prune`): it deletes an audit trail past 365 days on the first run after an upgrade, which can't be undone. Log/run prunes are on by default (short, documented retention).
- Kinetix's entry skips itself at run time (`->when()`) when another scheduler entry runs the same command. At resolve time the app's routes/console.php entries don't exist yet, so the check can't happen at registration.
- `dispatch-due` claims each schedule with a conditional update on the `next_run_at` it read before dispatching (at-most-once). Two servers or two entries never fire twice; if the dispatch throws, that firing is lost instead of repeated.

## Watch out
- testbench `#[DefineEnvironment]` methods run BEFORE the class's `defineEnvironment()`, so a class-level default overwrites the attribute's value for the same key.
- flows:resume, channels:sync and reports:send are still host-scheduled (not part of this change).

In the code: src/Support/KinetixSchedule.php, KinetixServiceProvider::scheduleTasks, DispatchDueReportSchedulesCommand::claim, DoctorCommand::checkSchedule, docs/scheduling.md, tests/Feature/KinetixScheduleTest.php.
