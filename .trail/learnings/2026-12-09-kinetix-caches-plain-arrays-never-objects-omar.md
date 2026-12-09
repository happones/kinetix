---
title: "Kinetix caches plain arrays, never objects, because Laravel 13 apps turn cached objects into incomplete classes"
author: Omar
date: 2026-12-09
branch: main
cost: { minutes: 8, tokens: 257224 }
id: l-c76bcc56
scope: repo
status: active
src: agent
touches:
  - CHANGELOG.md
  - docs/wizard.md
  - resources/boost/skills/kinetix-wizard/SKILL.md
  - resources/js/components/KinetixWizard.vue
  - tests/js/components/KinetixWizard.spec.ts
  - src/Help/HelpManager.php
  - src/Help/HelpArticle.php
  - src/Billing/PlanCatalog.php
---

## Decided
Anything Kinetix puts in the host's cache store is arrays and scalars only. New Laravel 13 apps ship `config/cache.php` with `'serializable_classes' => false`, and every store that serializes (redis, file, database, array with serialize) then unserializes with `allowed_classes => false`: an object comes back as `__PHP_Incomplete_Class` on the next request, never on the one that wrote it. The help index (HelpArticle objects) and the plan catalog (Plan models) broke this way. They now store `toArray()` / raw attributes, read through a validating thaw that rebuilds or re-queries on any other shape, under bumped keys (`kinetix.help.index.v3`, `kinetix.billing.plans.v2`) so old object entries are never read.

## Tried and ruled out
- Telling hosts to allow the classes in `serializable_classes` (what Checkify did locally): every app would need it, and a forgotten entry fails silently in production only (local runs with the cache off).
- A `kinetix:doctor` check for object caches vs `serializable_classes`: once no Kinetix cache holds objects, no value of the setting is dangerous, so it would never fire.
- Trusting `try { remember() } catch`: the incomplete class does not throw on read. It fails later, at a typed property or a typed closure parameter, outside the catch.

## Watch out
Tests need a real serializing store to see it: the `array` driver without `serialize` keeps live objects. Use the file store with `cache.serializable_classes => false` and `Cache::forgetDriver('file')` after changing the config.

In the code: src/Help/HelpManager.php cachedIndex/freezeIndex/thawIndex, src/Help/HelpArticle.php toArray/fromArray, src/Billing/PlanCatalog.php freeze/thaw (Model::hydrate), tests in HelpTest and PlanCatalogTest ("rebuilds no classes").
