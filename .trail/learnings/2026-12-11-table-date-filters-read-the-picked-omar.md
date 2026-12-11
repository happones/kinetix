---
title: "Table date filters read the picked day in the reader's timezone only for columns the model casts as date-times"
author: Omar
date: 2026-12-11
branch: main
cost: { minutes: 1, tokens: 1280 }
id: l-e4423d25
scope: repo
status: active
src: agent
---

## Decided
- Auto mode (the default) converts only when the model says the column holds date-times: a datetime/immutable_datetime/timestamp/custom datetime cast, or one of its timestamp columns. `true` forces any column, a name/closure picks a zone, `false` keeps the stored comparison.
- With no display zone, a zone equal to app.timezone, `false`, a `date` cast, or an uncast column in auto mode, the filters build exactly the old SQL (whereDate/whereMonth/whereYear), so hosts without display_timezone see no change.
- Converting path: `col >= start AND col < next`, bounds made with the model's `fromDateTime()` in app.timezone (respects a custom `$dateFormat`), so the column's index is usable.
- Exports get `ExportColumn::timezone()` only (no auto display zone): they run in a queued job with no request to resolve the team.

## Tried and ruled out
- Converting every column when a display zone is set: an uncast string column holding `Y-m-d` would be compared against `Y-m-d H:i:s` bounds and break on SQLite string comparison.
- Formatting bounds as a fixed `Y-m-d H:i:s`: wrong for models with `$dateFormat = 'U'`.

## Watch out
- A filter with its own `query()` callback still receives the raw picked value.
- An uncast column in auto mode is compared as stored while the pickers' presets read the reader's clock: use `->timezone(true)` when it holds UTC date-times.

In the code: `Tables\Filters\Concerns\InterpretsInTimezone`, `ExportColumn::timezone()`, `WallTime::inZone()`, `kinetixLogFormat.useKinetixLogTime()`.
