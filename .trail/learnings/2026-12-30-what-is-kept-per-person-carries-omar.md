---
title: "What is kept per person carries the account model's type, and old rows belong to the model of the guard the app booted with"
author: Omar
date: 2026-12-30
branch: main
cost: { minutes: 25, tokens: 379708 }
id: l-7f7448c5
scope: repo
status: active
src: agent
touches:
  - CHANGELOG.md
  - docs/public/screenshots/table-filters-dark.png
  - docs/public/screenshots/table-filters.png
  - docs/tables.md
  - gallery/messages.en.json
  - gallery/specimens.ts
  - resources/boost/skills/kinetix-tables/SKILL.md
  - resources/js/components/KinetixCombobox.vue
  - resources/js/components/KinetixDateTimePicker.vue
  - resources/js/components/KinetixWeekPicker.vue
---

## Decided
Everything kept per person (accessibility, announcements, tours, onboarding, closed alerts, wizards, saved views, linked accounts) stores the model's type beside the id, like notification preferences and password history already did. The host reported four modules; the other four had the same defect, and in linked accounts it signed a client in as the user with the same id.
Old rows have no type and stay with the default user model. That model comes from the guard the app booted with, not the current one.
On what every page reads, rows are told apart after reading them, not in SQL, so there is no look at the schema per visit.

In the code: `OwnedByModelType` (`ownedRows`, `updateOrCreateOwned`, `ofOwnerType`), `OwnerTypeColumn::add/drop` for the migrations, `HostKeys::defaultUserModelClass()` and `accountModels()`.

## Tried and ruled out
- Copying the earlier fix as it was, which the report asked for: `auth:client` and `Auth::shouldUse()` rewrite `auth.defaults.guard`, so on the client's guard the client passed for the default model and took the user's old rows.
- Checking for the column on each page: it broke the shared-props query budget test. The announcements banner filters in SQL, so it asks for the type only when the user's model isn't the only one that signs in.
- Refusing to link accounts for a second model until the app migrates: it would break apps on `composer update`. The doctor reports it as an error instead.

## Watch out
- Old linked accounts made by a second model can't be recognised: they still sign in as the default model's user until the app sets their type or deletes them. The doctor counts them.
- Comments, export and report runs and the inbox still take their author to be the app's user model.
- Undoing the migration over rows of two models fails on purpose, before anything is lost.
