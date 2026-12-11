---
title: "Shared pieces for dates, cookies and stat cards; never cache a slot check in a computed"
author: Omar
date: 2026-12-11
branch: main
cost: { minutes: 1, tokens: 1761 }
id: l-1fb507e3
scope: repo
status: active
src: agent
touches:
  - src/Support/KinetixTimezone.php
---

## Decided
- The app zone has one reader, `KinetixTimezone::default()` (validated, `UTC` fallback). The pickers' `timezone()`/`locale()` live in the traits `HasPickerTimezone`/`HasDateLocale` with the same signatures, so no new method lands on a class hosts extend.
- A Kinetix component formats a date with `useKinetixZonedTime().format()`, or `useKinetixRelativeTime()` for "x ago", so the display timezone and Kinetix's locale apply. Day buckets (inbox Today/Yesterday) come from `time.day()`, the reader's calendar day, never `toDateString()` (the browser's zone).
- "x ago" truncates minutes and hours (floor), as notifications did. Comments and sessions rounded, so 90 min read "2 hours".
- Browser cookies go through `composables/kinetixCookies.ts`; the stat card body is `KinetixStatSummary.vue`, shared by the widget and the table stats, so their layout cannot drift apart again.

## Watch out
- Vue tracks `$slots` reads only in dev builds. A `computed` that reads `useSlots().icon` updates in vitest but goes stale in a production build when a slot appears later. Read slots in a plain function called from the template. A spec cannot catch the stale case: it runs in dev mode.
- A `truncate` span that is a flex item still truncates: `overflow:hidden` brings its automatic min-width to 0, so it needs no `min-w-0`.

In the code: src/Support/KinetixTimezone.php, src/Forms/Components/Concerns/, resources/js/composables/useKinetixRelativeTime.ts, resources/js/composables/kinetixCookies.ts, resources/js/components/KinetixStatSummary.vue
