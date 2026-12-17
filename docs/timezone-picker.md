# Timezone Picker

A searchable, richly-configurable timezone combobox — built on the same Reka
Combobox primitives as [`KinetixCombobox`](/tables), over **every IANA zone
the runtime supports** (`Intl.supportedValuesOf('timeZone')`), with no
bundled zone list to maintain.

<Screenshot name="timezone-picker" alt="Timezone picker — default and offset-only variants" />

```vue
<script setup lang="ts">
import { ref } from 'vue';
import KinetixTimezonePicker from '@/components/kinetix/KinetixTimezonePicker.vue';

const timezone = ref<string | null>('America/Mexico_City');
</script>

<template>
    <KinetixTimezonePicker v-model="timezone" clearable show-current-time />
</template>
```

---

## Props

| Prop              | Type                             | Default   | Notes |
| ------------------ | --------------------------------- | --------- | ----- |
| `modelValue`       | `string \| null`                   | `null`    | The selected IANA zone (`v-model`), e.g. `America/Mexico_City` |
| `regions`          | `string[] \| null`                 | `null`    | Restrict the list to these IANA region prefixes (`Africa`, `America`, `Antarctica`, `Arctic`, `Asia`, `Atlantic`, `Australia`, `Europe`, `Indian`, `Pacific`). `null` = every region |
| `display`          | `'name' \| 'offset' \| 'both'`     | `'both'`  | What each option (and the trigger) shows — see [§ Display modes](#display-modes) |
| `groupByRegion`    | `boolean`                         | `true`    | Group options under a region heading in the dropdown |
| `showCurrentTime`  | `boolean`                         | `false`   | Show a live-updating current time next to the selected zone |
| `locale`           | `string \| null`                   | `null`    | BCP-47 locale for the current time and the place names. Defaults to the app's language in its [region](/locale#formatting-region-es-vs-es-mx) |
| `placeholder`      | `string \| null`                   | `null`    | Overrides the default "Select a timezone…" |
| `disabled`         | `boolean`                         | `false`   | |
| `clearable`        | `boolean`                         | `false`   | Show a clear (×) affordance once a zone is selected |

Emits `update:modelValue`.

---

## Display modes

`display` controls what each option — and the trigger once a zone is
selected — shows:

- **`both`** *(default)* — `Mexico City (UTC-06:00)`.
- **`name`** — just the city/region name: `Mexico City`.
- **`offset`** — just the UTC offset, no name at all: `UTC-06:00`. Handy when
  you want a compact picker that doesn't leak (or need) a location name.

<Screenshot name="timezone-picker-open" alt="Timezone picker — searchable dropdown open" />

```vue
<!-- Offset only, restricted to the Americas and Europe -->
<KinetixTimezonePicker
    v-model="timezone"
    display="offset"
    :regions="['America', 'Europe']"
/>
```

---

## Region grouping & filtering

By default the dropdown groups options under a localized region heading
(*Africa, America, Asia, …*). Pass `regions` to restrict which regions appear
at all (e.g. a US-only app might pass `:regions="['America']'"`), or
`:group-by-region="false"` for a flat, ungrouped list — options are always
sorted by UTC offset, then name, within (or across) groups.

---

## Current-time preview

`show-current-time` appends a live clock next to the selected zone's label
(refreshed every 30s), so users can sanity-check they picked the right zone
before confirming — e.g. `Mexico City (UTC-06:00) · 12:34 AM`.

---

## Cost on the page

Formatting ~420 zones with their offsets is the expensive part, so it happens
when a picker first opens and is cached for an hour: every picker on the page
shares that list. A selected alias zone such as `US/Eastern` shows its label
too. A closed picker only works out
its own selected zone's offset, so a form with several pickers mounts as fast as
one with none. See [Performance](/performance#timezone-picker).

---

## Localization

The search input, empty state, and region headings are localized
(`timezone_*`, in every Kinetix locale). The city comes from the IANA
identifier (`Mexico City`, `Buenos Aires`): browsers have no translation for
it. Under it, each option shows the zone's **country and generic name in the
app's language** (`México · hora estándar central`), from the browser's
`Intl.DisplayNames` and `Intl.DateTimeFormat`, and the search matches them, so
typing "México" finds Mexico City. They follow the app's vue-i18n locale in
its region, or the `locale` prop when set. The zone → country table ships with the picker
(tzdata `zone.tab`, about 4.4 KB gzipped); regenerate it with
`node scripts/gen-timezone-countries.mjs` after a tzdata release.
