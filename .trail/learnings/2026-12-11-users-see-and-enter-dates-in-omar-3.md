---
title: "Users see and enter dates in their own timezone: DateTimePicker->userTimezone() in Kinetix forms and repeater rows, useKinetixZonedTime() on custom pages; stor…"
author: Omar
date: 2026-12-11
branch: main
cost: { minutes: 15, tokens: 67588 }
id: l-e2b2f71a
scope: repo
status: active
replaces: l-deac05db
src: agent
touches:
  - CHANGELOG.md
  - docs/forms.md
  - docs/timezones.md
  - resources/boost/skills/kinetix-forms/SKILL.md
  - resources/boost/skills/kinetix-timezones/SKILL.md
  - src/Forms/Components/DateTimePicker.php
  - src/Forms/Form.php
  - src/Support/WallTime.php
  - tests/Feature/DisplayTimezoneTest.php
  - tests/Feature/RepeaterUserTimezoneTest.php
---

## Decided
- One way per value: `DateTimePicker->userTimezone()` converts on the server in Kinetix forms; `useKinetixZonedTime()` converts in the browser on custom pages.
- `userTimezone(true)` = team display zone; a name or a closure given the FORM's record (also inside rows) overrides.
- Fill converts stored values (model, or array values: settings, report params) to `Y-m-dTH:i` (seconds kept when nonzero); `getState()` converts back to `Y-m-d H:i:s` in `app.timezone`. A null submission falls back to `default()`, converted first.
- Repeater rows: `Repeater::hydrate/dehydrate` convert only the zoned DateTimePicker sub-fields (through layouts and nested repeaters), not the sub-fields' full hydrate/dehydrate, so hosts' sub-field callbacks keep not running. Locked rows stay consistent: keys and stored rows are built from the converted values. A relation Collection becomes arrays only when something converts.
- Autosave TableRepeater: the column zone is sealed in the descriptor (`zones`) and the endpoint converts; old tokens without it write as before.

## Tried and ruled out
- Running every field's `hydrate()` on an array fill: it would start running hosts' `afterStateHydrated()`.
- Changing `TableRepeaterController::values()`/`resolve()` signatures: overridable protected methods; zones go in a private property instead.

## Watch out
- Validation, `minValue()`/`maxValue()` and live `Get` values see the user's wall time.
- A throwing `display_timezone` callback is reported and shared as null (every page shares it).

In the code: `DateTimePicker` (`userTimezone`, `toUserTimezone`, `fromUserTimezone`), `Repeater::convertRowTimezones()`, `TableRepeater::columnZones()`, `TableRepeaterController::inStorageZone()`, `Support\WallTime`, `Form::fill()`/`getState()`.
