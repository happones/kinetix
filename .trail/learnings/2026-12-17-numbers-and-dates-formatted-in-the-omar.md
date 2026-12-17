---
title: "Numbers and dates formatted in the browser follow the app's region, except where the locale also decides how typed text is read"
author: Omar
date: 2026-12-17
branch: main
cost: { minutes: 26, tokens: 300854 }
id: l-423634be
scope: repo
status: active
src: agent
touches:
  - CHANGELOG.md
  - resources/js/components/Roles/KinetixRoleEditorModal.vue
  - tests/js/components/KinetixRoleEditorModal.spec.ts
---

## Decided
The server shares the language-to-region map and one composable turns the page's language into the tag every browser-side formatter uses, clock included (es-MX shows 3:05 p.m.). The user approved applying it to dates and times as well as numbers, so a page agrees with what the server formatted on it. Pickers and the event calendar mounted without a locale follow the app too, no longer the browser.

In the code: `KinetixLocale::regions()`, `kinetix_locale.regions`, `kinetixRegion.ts`, `useKinetixRegion()`; a scan in `tests/js/composables/useKinetixRegion.spec.ts` fails on a bare `toLocaleString()` or `Intl` with the vue-i18n locale.

## Tried and ruled out
Giving the hand-mounted number field the region: its locale also drives parsing, so "12.5" typed on plain `es` would be stored as 125 in inline table cells that get no locale from the server.

Sharing the region only when the language switcher is on: server formatting follows it either way, and the two would disagree.

## Watch out
The gallery's calendar specimens pin `en-US`, so a visual check of the region there shows nothing unless that is removed first: it passed while measuring nothing.

Four plans at 1280px leave a plan card 226px wide; the three-plan specimen hides badge overflow. Measure with four.
