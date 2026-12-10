---
title: "Dates are shown in the team's timezone for display only; calendar dates and the pickers stay in the app timezone"
author: Omar
date: 2026-12-10
branch: main
cost: { minutes: 1, tokens: 1571 }
id: l-04b72ce7
scope: repo
status: active
src: agent
touches:
  - src/Support/DisplayTimezone.php
  - src/Support/Concerns/FormatsDates.php
---

## Decided
- `kinetix.formats.display_timezone` (zone name or callback given the current team) and `->timezone()` per column/entry convert only what `TextColumn`/`TextEntry` show. Null keeps the old output.
- A value with no time of day is never converted: a `date`/`immutable_date` cast (any format, read from the owning model's casts, dotted relation paths included) or a `Y-m-d` string. Converting a midnight Carbon from a `date` cast would show the previous day west of UTC.
- The callback runs once per request and team (Memo on the request, keyed by setting + team key). Zone names are checked once per process: the lookup runs for every date cell.

## Tried and ruled out
- Pointing the pickers' clock at the team zone: the pickers store naive values meant as `app.timezone`, so their Today/Now presets would write the team's wall-clock time as if it were UTC, unless form values were converted on load and save as well.
- Calling `ConfigCallback::resolve()` / `class_exists` on the setting per cell: it hits the autoloader for every cell when the setting is a zone name.

## Watch out
- `formatDateValue()` takes an optional `?Model $record`; subclasses overriding it must accept it.

In the code: `src/Support/DisplayTimezone.php`, `src/Support/Concerns/FormatsDates.php` (`resolveDisplayTimezone()`, `isDateOnly()`).
