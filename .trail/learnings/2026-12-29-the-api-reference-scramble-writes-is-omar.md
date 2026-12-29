---
title: The API reference Scramble writes is only kept for good once the code has settled
author: Omar
date: 2026-12-29
branch: main
cost: { minutes: 44, tokens: 565321 }
id: l-f5ce7439
scope: repo
status: active
src: agent
touches:
  - CHANGELOG.md
  - resources/boost/skills/kinetix-tables/SKILL.md
  - resources/js/components/KinetixDataTable.vue
  - resources/js/composables/useKinetixColumnVisibility.ts
  - tests/js/components/KinetixTableLateColumn.spec.ts
  - tests/js/composables/useKinetixColumnVisibility.spec.ts
  - config/kinetix.php
  - docs/public/screenshots/webhook-manager-dark.png
  - docs/public/screenshots/webhook-manager.png
  - docs/webhooks.md
---

## Decided
- The API reference is server-rendered HTML inside the Docs module, not a separate component tree: search, table of contents, the docs check, page cache and written overrides work on it as they do on any page.
- A Scramble section publishes only the paths in its `include` list; with none it stays empty and the docs check says why. A new internal route must never appear in public docs by itself.
- The document is cached under a fingerprint of the watched files AND of the routes the process runs. If a watched file changed less than a minute ago, it's kept for a minute only. Rendered pages are keyed on a hash of the document, not on the fingerprint.
- Forms send nested fields as `contact[email]`, lists as `tags[0]`, booleans as 1/0.

## Tried and ruled out
- Fingerprint of files alone: right after an edit or a deploy, PHP can still run the old routes (opcache), so the old document was saved under the new fingerprint and stayed until the next change. Only a walk through a real app showed it; tests and the gallery were green.
- Opcache's start time in the fingerprint: it differs per server and per CLI, so they would regenerate forever.
- A nested form value as JSON text: Laravel's validation of `contact.email` answers 422.

## Watch out
- Scramble writes server URLs from the request's Host header: generate it with the URL generator set to `app.url`, or a forged Host lands in the shared cache.
- Scramble reads model columns from the database, so generating needs it migrated.
- Its own page is at `docs/api`, which collides with a section named `api`.
- Check examples by running them against a real endpoint, not by reading them.

In the code: src/Docs/OpenApi/ScrambleSource.php, src/Docs/OpenApi/Samples/SampleRequest.php, scripts/gen-gallery-api-reference.php.
