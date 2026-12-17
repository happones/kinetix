---
name: kinetix-timezones
description: "Store date-times in UTC and show or capture them in the user's or team's timezone with Kinetix: useKinetixZonedTime() (toLocal, toStorage, toUtc, format) in the browser, kinetix.formats.display_timezone for table columns and infolist entries on the server. Activates when a form captures a date-time, a page shows one, a user or team has a timezone, or values look shifted by hours or a day."
license: MIT
metadata:
  author: happones
---

# Kinetix Timezones

## When to Apply

Activate this skill when:
- A form captures a date-time (`KinetixDateTimePicker`, a `DateTimePicker` field) that users enter in their own zone.
- A page shows a stored date-time to users in another zone than the server's.
- Users or teams have a timezone setting.
- Dates appear shifted by hours, or by a day around midnight.

## The rule

Store in UTC (`app.timezone` = `UTC`), convert only at the edges: when showing a value and when reading what the user typed. Never store a user's wall time as if it were UTC.

## Browser: `useKinetixZonedTime()`

```ts
import { useKinetixZonedTime } from '@/composables/useKinetixZonedTime';

const zoned = useKinetixZonedTime();                      // or { timezone: () => user.timezone }

form.starts_at = zoned.toLocal(event.starts_at);          // stored → 'Y-m-dTH:i' in the user's zone (picker format)
zoned.toStorage(form.starts_at);                          // user's wall time → 'Y-m-d H:i:s' in app.timezone
zoned.toUtc(event.starts_at);                             // → '2026-12-11T19:00:00.000Z'
zoned.format(event.starts_at);                            // 'Dec 11, 2026, 1:00 PM' in the user's zone + Kinetix locale (its `kinetix.locale.regions` region)
zoned.format(event.starts_at, { timeStyle: 'short' });    // Intl.DateTimeFormat options
zoned.timezone.value;                                     // the zone in use
```

- Convert in `useForm().transform()` (or before `router.put`) with `toStorage`; load with `toLocal`.
- Pass `:timezone="zoned.timezone.value"` to `KinetixDateTimePicker` so its Now preset reads the same clock as the value.
- User zone order: `timezone` option → `kinetix_config.display_timezone` (server-resolved for the current team) → browser → `app.timezone`. Unknown zones are skipped.
- Accepts Laravel JSON instants (`…Z`, offsets), `Date`, epoch ms, naive `Y-m-d H:i[:s]` / `Y-m-dTH:i[:s]` (read in `app.timezone`, or in the user's zone for `toStorage`).
- `Y-m-d` dates and `H:i` times are returned unchanged (never shift a calendar date); empty or invalid → `null` (`''` from `format`).
- DST: a skipped wall time moves forward, a repeated one is its first occurrence (same as Carbon).
- "5 minutes ago" then the date: `useKinetixRelativeTime()` from `@/composables/useKinetixRelativeTime` (`ago(value)`, `daysAgo(value)`, `day(value)`; options `justNowKey`, `dateOptions`, plus the zoned options). Kinetix's own components (activity log, comments, sessions, notifications, tokens, members, subscriptions, announcements, docs, inbox) already show dates this way.
- Pure helpers without Vue: `@/composables/kinetixZonedTime` (`parseKinetixDateTime`, `wallTimeToInstant`, `instantToWallParts`, `formatWallTime`, `isValidTimezone`, `browserTimezone`).

## Kinetix forms: `->userTimezone()`

```php
DateTimePicker::make('starts_at')->userTimezone();                                   // team display zone
DateTimePicker::make('starts_at')->userTimezone('America/Mexico_City');
DateTimePicker::make('starts_at')->userTimezone(fn (?Model $record) => auth()->user()->timezone);
```

- Fill (model or array values = stored values) → user's wall time `Y-m-dTH:i` (`:s` kept when nonzero); `getState()` → `Y-m-d H:i:s` in `app.timezone`. Now preset and `default()` follow the user's zone; `default()` is written in `app.timezone`.
- `afterStateHydrated()` sees the user value, `dehydrateStateUsing()` the stored one. Validation, `minValue()`/`maxValue()` are in the user's zone.
- Works inside `Repeater`/`TableRepeater` rows (layouts and nested repeaters too); an autosave `TableRepeater` converts on its endpoint (zone sealed in the descriptor). The closure gets the form's record, not the row. `DatePicker`/`TimePicker` never convert. Unknown/empty zone → no conversion.
- Use it OR `useKinetixZonedTime()` for a value, never both.

## Server: displayed dates

```php
// config/kinetix.php
'formats' => [
    'display_timezone' => [App\Support\TeamClock::class, 'zone'],   // IANA name / +HH:MM offset, or callable array given ?Model $team
],
```

- Applies to `date()`, `dateTime()`, `isoDate()`, `isoDateTime()` columns and entries; `->timezone()` overrides one. Stored values stay in `app.timezone`.
- Table date filters (Date/DateRange/DateTime/Week/Month/Year) read the picked value in that zone for date-time-cast/timestamp columns (`->timezone(true)` any column, `->timezone(false)` off, a name/closure = that zone; `date` casts never). Exports: `ExportColumn::timezone(string|Closure($record))`, no display zone by itself (queued). Integration log viewer times: reader's zone via `useKinetixLogTime()`.
- Jobs and schedules (no request): `DisplayTimezone::forTeam($teamKey)`.
- Abbreviations (`CEST`, `PDT`) are not display zones (the browser's `Intl` rejects them) and count as none. A callback that throws is reported and counts as none, so dates show as stored.
- Converting on the server instead of the browser: `Carbon::parse($input, $zone)->utc()` after validating the zone with the `timezone` rule. Convert in one place only, never both.

## Teams

The display zone is resolved per request for the current team and shared to the browser; a team switch re-reads it. Teams off: the callback hears `null`. Nothing is cached client-side.

Docs: `docs/timezones.md`.
