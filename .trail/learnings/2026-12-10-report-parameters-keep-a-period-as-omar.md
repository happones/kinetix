---
title: Report parameters keep a period as a preset on schedules and resolve the days when each run is created
author: Omar
date: 2026-12-10
branch: main
cost: { minutes: 12, tokens: 251926 }
id: l-403718bc
scope: repo
status: active
src: agent
touches:
  - src/ReportsCenter/ReportParameters.php
  - tests/Feature/ReportParametersTest.php
  - resources/js/components/KinetixReportLauncher.vue
---

## Decided
- A report asks for parameters with `parameterSchema()` (Kinetix form fields); launch and schedule create/update validate against them and keep only their state; an omitted field takes its default (the forms engine merges defaults). No schema = the old pass-through.
- `ReportPeriod` stores a preset key. The run dispatcher swaps it for `{preset, from, to, timezone}` when a run is created, so a schedule gets a fresh period at every firing and a retry (whose stored value is already an array) keeps its days.
- "Today" is read in the run's team zone: `DisplayTimezone::forTeam($teamKey)` loads the team model by key for the display_timezone callback, because the scheduler has no request team.
- The runs and schedules lists add a Parameters column only when a listed report has a schema.

## Watch out
- A Select's strict-options rule (`InOptions`) treats an array as a multi-select and accepts a list of valid options even for a single select. `ReportPeriod` adds a `string` rule, otherwise `period: ['previous_week']` validated and was stored as an array that the dispatcher keeps as "already resolved". A global `string` rule on Select would break numeric JSON values, so the engine-wide gap is still open.
- The forms engine (KinetixFormSchema) must stay out of the launcher and schedules chunks: the bundle guard covers both, and the fields load through `defineAsyncComponent`.

In the code: `src/ReportsCenter/ReportParameters.php`, `ReportPeriod.php`, `ReportPeriodPreset.php`, `ReportRunDispatcher::dispatch()`, `resources/js/components/Form/KinetixSchemaFields.vue`.
