---
title: "Users see and enter dates in their own timezone: DateTimePicker->userTimezone() in Kinetix forms, useKinetixZonedTime() on custom pages; storage stays in app.t…"
author: Omar
date: 2026-12-11
branch: main
cost: { minutes: 14, tokens: 89604 }
id: l-deac05db
scope: repo
status: active
replaces: l-1de1ecaa
src: agent
touches:
  - CHANGELOG.md
  - docs/.vitepress/config.ts
  - docs/forms.md
  - docs/tables.md
  - docs/timezones.md
  - resources/boost/skills/kinetix-forms/SKILL.md
  - resources/boost/skills/kinetix-tables/SKILL.md
  - resources/boost/skills/kinetix-timezones/SKILL.md
  - resources/js/composables/kinetixZonedTime.ts
  - resources/js/composables/useKinetixZonedTime.ts
---

## Decided
- Two ways, one per surface, never both on one value: `DateTimePicker::make()->userTimezone()` converts on the server for Kinetix forms; `useKinetixZonedTime()` (`toLocal`/`toStorage`/`toUtc`/`format`) converts in the browser on custom Vue pages.
- `userTimezone(true)` follows `kinetix.formats.display_timezone` for the current team (the zone tables show); a zone name or a closure given `?Model $record` overrides. Unknown/empty zone = no conversion.
- Fill converts stored values to `Y-m-dTH:i` (`:s` kept when nonzero, so an untouched save keeps seconds). Values filled as an ARRAY count as stored values too (settings pages, report parameters, member fields all fill arrays with stored data), so `Form::fill()` converts them for a DateTimePicker. `getState()` converts back to `Y-m-d H:i:s` in `app.timezone`.
- A `default()` is written in `app.timezone` like a stored value: `toData()` shows it converted, and `getState()` converts it to the user's zone before dehydrating when the submitted value is null.
- Stored output is a naive string in `app.timezone`, never an ISO `Z` string: Eloquent writes a Carbon's wall time without converting its zone.
- Calendar dates and bare times never convert. DST follows Carbon (skipped time moves forward, repeated time = first occurrence).

## Tried and ruled out
- Calling `hydrate()` for every field on an array fill: it would run hosts' `afterStateHydrated()` on values that never ran it before. Only DateTimePicker converts there.
- Pointing the picker clock at the team zone without converting values (earlier learning): Now would write the team's wall time as if it were app time.

## Watch out
- Repeater rows are not hydrated/dehydrated per sub-field, so `userTimezone()` has no effect inside a Repeater (documented).
- Validation, `minValue()`/`maxValue()` and live `Get` values see the user's wall time.
- `display_timezone` is shared on every page, the error page included; a throwing host callback is reported and shared as null.
- `catch (Throwable)` in `KinetixServiceProvider` needs `\Throwable` (not imported).

In the code: `src/Forms/Components/DateTimePicker.php` (`userTimezone`, `getUserTimezone`, `toUserTimezone`, hydrate/dehydrate/toData), `src/Support/WallTime.php`, `Form::fill()` / `Form::getState()`, `resources/js/composables/useKinetixZonedTime.ts`, `docs/timezones.md`, skill `kinetix-timezones`.
