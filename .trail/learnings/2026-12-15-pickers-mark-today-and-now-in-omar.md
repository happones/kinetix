---
title: "Pickers mark today and now in the app timezone, and the clock follows the locale unless the field sets it"
author: Omar
date: 2026-12-15
branch: main
cost: { minutes: 1, tokens: 2137 }
id: l-7a8976dd
scope: repo
status: active
src: agent
---

## Decided
- Every picker marks where "now" is (today, this month, this year, current hour/minute step/AM-PM), on by default, `->highlightCurrent(false)` / `:highlight-current="false"` to turn it off. One mark style (`pickerCurrentClass`: bold + inset primary ring) so it reads apart from the selection (fill) and from hover/range shading (accent), plus `aria-current` ("date" / "time").
- "Today" is computed in the picker's effective timezone (`useKinetixToday`), NOT taken from reka's `data-today`: reka reads the browser zone, which around midnight is another day than the app's, and the Today/Now presets use the app zone.
- TimePicker / DateTimePicker / DateTimeFilter follow the locale's clock when the field sets none (`hour12` null); `->twelveHour()` / `->twentyFourHour()` fix it.
- BusinessHours passes `:highlight-current="false"`: its times are a weekly template, the current hour means nothing there.

## Watch out
- `es-MX` writes a 12-hour clock in Intl, `es` a 24-hour one. Apps whose locale maps to `es-MX` (KinetixLocale::bcp47) get AM/PM.
- `Filter::toData()` reads extra keys with `?? false`, which turns a deliberate null into false; hour12 keeps null through `array_key_exists`.
- Timezone specs must use an app zone far from the dev machine's (America/Mexico_City) AND from UTC (CI); Pacific/Kiritimati (UTC+14) does both. With the machine's own zone a "browser vs app" test passes for the wrong reason.

## In the code
- resources/js/components/KinetixTimeColumns.vue (shared by TimePicker and DateTimePicker), useKinetixTimezone.ts `useKinetixToday`, kinetixZonedTime.ts `localeUsesTwelveHourClock` (the typed mask reuses it), src/Forms/Components/Concerns/CanHighlightCurrent.php.
- tests/js/components/KinetixPickerCurrent.spec.ts
