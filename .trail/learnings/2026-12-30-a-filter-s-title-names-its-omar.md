---
title: "A filter's title names its control together with what is chosen, and lists never hold an option with an empty value"
author: Omar
date: 2026-12-30
branch: main
cost: { minutes: 12, tokens: 238458 }
id: l-31fc92c4
scope: repo
status: active
src: agent
touches:
  - CHANGELOG.md
  - docs/billing.md
  - docs/locale.md
  - docs/membership.md
  - docs/public/screenshots/reports-center-schedules-dark.png
  - docs/public/screenshots/reports-center-schedules.png
  - gallery/messages.en.json
  - resources/boost/skills/kinetix-membership/SKILL.md
  - resources/js/components/KinetixMemberActivation.vue
  - resources/js/components/KinetixPdfTemplate.vue
---

## Decided
In the table filters panel each title points at its control. When the control is a button that shows the choice (calendar, searchable select), its name is the title followed by the button itself, not the title alone. Filters made of several controls are a group named by the title. Ids carry a per-table prefix, because two tables on a page can have the same filter.

The library behind the searchable list refuses an option whose value is an empty string and then the whole list fails to open. The list uses a stand-in value for it and hands the empty one back.

## Tried and ruled out
Only linking the label to the button, as the host's report suggested: measured in Chromium's accessibility tree, the button's name becomes "Due on" and the chosen date is no longer read. Before the change at least the date was read.

Stacking the two native dates on two lines: they fit side by side once they are allowed to shrink.

## Watch out
The searchable filter had been broken with nobody noticing because its specs replaced the select with a stub. Filter specs now open the panel with the real controls.

Form fields that are picker buttons still have only the linked label, so a screen reader hears the label and not the date. Not changed here.

A ":mm" inside a translation is turned into a variable on its way to the browser, so "hh:mm" lost its minutes.

In the code: `Table/filters/filterFieldNaming.ts`, `KinetixCombobox.vue` (`EMPTY_OPTION`), `KinetixDateTimePicker.vue` (`TIME_IN_PLACEHOLDER`), gallery specimen `table-filters`.
