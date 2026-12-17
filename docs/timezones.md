# Timezones

Store every date-time in UTC and convert only at the edges: when a value is
shown to someone, and when someone types one in. Kinetix gives you both edges:

- **On the server,** `kinetix.formats.display_timezone` shows the dates of
  table columns and infolist entries in the team's zone (see
  [Tables](/tables#timezone-of-displayed-dates)), and the table's date
  filters read the picked day in it (see
  [Date filters](/tables#date-filters-in-the-reader-s-timezone)).
- **In the browser,** `useKinetixZonedTime()` converts a stored value to the
  user's wall time for a picker or a label, and the user's input back to the
  value to store.

## Store in UTC

Keep Laravel's `app.timezone` at `UTC` (the default in `config/app.php`).
Eloquent then writes `datetime` columns as UTC wall times, and serializes them
to the frontend as ISO instants (`2026-12-11T19:00:00.000000Z`).

Kinetix's date pickers produce naive values (`2026-12-11T13:00`) that the
server reads in `app.timezone`. Without a conversion, a user in Mexico City who
picks 13:00 stores 13:00 UTC, which is 07:00 for them. Convert with the
composable before you submit.

## `useKinetixZonedTime()`

```vue
<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import KinetixDateTimePicker from '@/components/kinetix/KinetixDateTimePicker.vue';
import { useKinetixZonedTime } from '@/composables/useKinetixZonedTime';

const props = defineProps<{
    event: { id: number; starts_at: string | null };
}>();

const zoned = useKinetixZonedTime();

const form = useForm({
    // Stored UTC → the user's wall time, the picker's `Y-m-dTH:i`.
    starts_at: zoned.toLocal(props.event.starts_at),
});

function submit(): void {
    form
        // The user's wall time → `Y-m-d H:i:s` in app.timezone (UTC).
        .transform((data) => ({
            ...data,
            starts_at: zoned.toStorage(data.starts_at),
        }))
        .put(`/events/${props.event.id}`);
}
</script>

<template>
    <p>Starts {{ zoned.format(event.starts_at) }}</p>

    <!-- The Now preset reads the clock in the same zone the value is in. -->
    <KinetixDateTimePicker
        v-model:value="form.starts_at"
        :timezone="zoned.timezone.value"
    />
</template>
```

### Which zone is "the user's"

The first valid IANA zone of:

1. the `timezone` option: `useKinetixZonedTime({ timezone: () => user.timezone })`,
   for apps that let each user pick one (pair it with the
   [Timezone Picker](/timezone-picker));
2. `kinetix.formats.display_timezone`, resolved on the server for the
   **current team** and shared as `kinetix_config.display_timezone`, so the
   browser and the server-rendered tables agree;
3. the browser's own zone;
4. `app.timezone`.

An empty or unknown zone is skipped. Values are re-read from the page props, so
a team switch (an Inertia visit) converts with the new team's zone; the
composable keeps no state of its own.

### What it returns

| Member                         | Type                  | What it does                                                                                                                                                                        |
| ------------------------------ | --------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `timezone`                     | `ComputedRef<string>` | The zone values are shown and captured in (resolved as above).                                                                                                                      |
| `storageTimezone`              | `ComputedRef<string>` | `app.timezone` (`kinetix_config.timezone`), `UTC` when absent.                                                                                                                      |
| `toLocal(value, { seconds? })` | `string \| null`      | A stored value as the user's wall time, `Y-m-dTH:i` (`Y-m-dTH:i:s` with `seconds: true`), the date-time pickers' format.                                                            |
| `toStorage(value)`             | `string \| null`      | The user's wall time (or a `Date`) as `Y-m-d H:i:s` in `app.timezone`, ready for an Eloquent `datetime` column.                                                                     |
| `toUtc(value)`                 | `string \| null`      | Any value as an ISO 8601 UTC string (`2026-12-11T19:00:00.000Z`), for an API that takes instants.                                                                                   |
| `format(value, options?)`      | `string`              | A stored value for reading, in the user's zone and Kinetix's current locale, in its [region](/locale#formatting-region-es-vs-es-mx). `options` are `Intl.DateTimeFormat` options; the default is `dateStyle: 'medium', timeStyle: 'short'`. |

Options: `timezone` and `locale` take a value, a ref or a getter.

### Values it accepts

| Value                                     | Read as                                                                                                 |
| ----------------------------------------- | ------------------------------------------------------------------------------------------------------- |
| `2026-12-11T19:00:00.000000Z`, `…-06:00`  | An instant (Laravel's JSON dates).                                                                      |
| `Date`, epoch milliseconds                | An instant.                                                                                             |
| `2026-12-11 19:00:00`, `2026-12-11T19:00` | A wall time: in `app.timezone` for `toLocal`, `toUtc` and `format`; in the user's zone for `toStorage`. |
| `2026-12-11`                              | A calendar date: returned unchanged.                                                                    |
| `09:30`                                   | A bare time: returned unchanged.                                                                        |
| `null`, `''`, anything else               | `null` (`''` from `format`).                                                                            |

- **Calendar dates and bare times are never converted.** A birthday or a due
  date has no instant; shifting it by an offset would show the day before west
  of UTC. A time of day with no date (opening hours) cannot be converted either:
  its offset depends on the date (DST). Store a full date-time when the moment
  matters.
- **DST:** a wall time the clock skips (02:30 on a spring-forward night) moves
  forward by the gap (03:30), and one that happens twice (01:30 on a fall-back
  night) is its first occurrence: the same choices PHP's Carbon makes.
- No date library is loaded: the conversions use the browser's `Intl` time
  zone data.

### Without a component

The arithmetic is exported on its own from
`@/composables/kinetixZonedTime`: `parseKinetixDateTime(value)`,
`wallTimeToInstant(parts, zone)`, `instantToWallParts(date, zone)`,
`formatWallTime(parts, { seconds?, separator? })`, `isValidTimezone(zone)` and
`browserTimezone()`.

### How long ago: `useKinetixRelativeTime()`

For activity feeds, comments and notifications: "Just now", "5 minutes ago",
"3 hours ago", then the date, with days counted in the same zone and locale as
`format()`.

```ts
import { useKinetixRelativeTime } from '@/composables/useKinetixRelativeTime';

const time = useKinetixRelativeTime();

time.ago(comment.created_at); // '5 minutes ago' · 'Dec 9, 2026'
time.daysAgo(message.sent_at); // 0 today, 1 yesterday…
time.day(message.sent_at); // '2026-12-09', the user's calendar day
```

It takes `useKinetixZonedTime()`'s options plus `justNowKey` (the translation
key for under a minute, default `kinetix.just_now`) and `dateOptions` (how a
value a day old or more reads, default `{ dateStyle: 'medium' }`).

### Kinetix's own components

Every date Kinetix shows reads this way: the activity log, comments, sessions,
notifications, API tokens, members, subscriptions, announcements, docs pages
and the inbox (its "Today" and "Yesterday" dividers included) use the display
timezone and Kinetix's locale in its region, not the browser's guesses. Without a display
timezone they use the browser's zone, as before.

## Kinetix forms: `->userTimezone()`

A `DateTimePicker` in a Kinetix form (resources, settings pages, modals,
report parameters) converts on the server with one call, with nothing to do on
the page:

```php
DateTimePicker::make('starts_at')->userTimezone();
```

It fills the picker with the user's wall time and saves `Y-m-d H:i:s` in
`app.timezone`. See [Forms](/forms#in-the-user-s-timezone-usertimezone).

## Converting on the server instead

When the browser sends the user's wall time and the zone with it, convert in
the controller rather than in the page:

```php
$startsAt = Carbon::parse($request->string('starts_at'), $request->string('timezone'))->utc();
```

Validate the zone with the `timezone` rule first. Do one or the other, never
both: converting twice shifts the value by the offset again.

## Teams

The display zone is per team when `display_timezone` is a callback: the server
resolves it for the team of the current request and shares the result, never
another team's. With teams off, the callback hears `null`. Nothing is cached in
the browser.
