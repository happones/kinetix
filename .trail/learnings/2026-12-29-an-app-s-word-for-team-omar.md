---
title: "An app's word for team is written into the published translations with its grammar, never swapped in while the page runs"
author: Omar
date: 2026-12-29
branch: main
cost: { minutes: 17, tokens: 360695 }
id: l-23bc0e94
scope: repo
status: active
src: agent
touches:
  - tests/js/components/KinetixCookieConsentCustom.spec.ts
  - tests/js/components/KinetixSpotlight.spec.ts
  - CHANGELOG.md
  - docs/channels.md
  - gallery/messages.en.json
  - resources/js/components/KinetixIntegrationLogs.vue
  - resources/js/composables/useKinetixIntegrationLogs.ts
  - resources/lang/de/kinetix.php
  - resources/lang/en/kinetix.php
  - resources/lang/es/kinetix.php
---

## Decided
- One word per app, chosen by the developer (the user ruled per-company words and an admin screen out for now). It is applied when the translations are published, because the browser's messages are compiled from those files: PHP and Vue read the same text and pages carry nothing extra.
- Each text that names the team has a template with the alternatives its language needs ("[este|esta] {one}"), since "este organización" is wrong. A test proves the default word gives back the shipped text, and fails when a new text names the team without a template.
- "Team" as the people who answer conversations is a separate word: "Pass to the business" makes no sense.
- An app's own texts go where Laravel already looks for a package's overrides, not in a new kind of file.

## Tried and ruled out
- Search and replace of the word: breaks gender, articles and cases.
- Wrapping Laravel's translation loader: covers PHP only and clashes with apps that replace the loader.

## Watch out
- A text read with the package namespace skips the published file, so it ignores the word. Texts that name the team must be read from the published copy; a test scans for it.
- German compounds ("Teammitglied") can't take another word: write "Mitglied des Teams".

In the code: `src/Support/KinetixWording.php`, `resources/wording/{locale}.php`, `kinetix.translations.terms`, `lang/vendor/kinetix/{locale}/kinetix.php`, `useKinetixText.ts`, `KinetixTrans::line()`.
