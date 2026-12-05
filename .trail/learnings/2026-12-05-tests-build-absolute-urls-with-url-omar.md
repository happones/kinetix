---
title: "Tests build absolute URLs with url(), never a hardcoded http://localhost"
author: Omar
date: 2026-12-05
branch: main
cost: { minutes: 6, tokens: 114075 }
id: l-6cc09218
scope: repo
status: active
src: agent
touches:
  - tests/Feature/ConnectedAccountsTest.php
  - CHANGELOG.md
  - gallery/ToasterFlashPage.vue
  - gallery/specimens.ts
  - package.json
  - resources/js/components/KinetixToaster.vue
  - scripts/e2e-toaster-flash.mjs
  - tests/js/components/KinetixToasterInitialFlash.spec.ts
  - tests/TestCase.php
---

## Decided
Feature tests that compare absolute URLs (redirects, Referer headers, OAuth redirect URIs) build them with `url('/path')`, so they follow whatever APP_URL the test app runs on.

## Tried and ruled out
Pinning `app.url` to `http://localhost` in the base `TestCase::defineEnvironment()`: in testbench a per-test `#[DefineEnvironment('method')]` runs BEFORE `defineEnvironment()`, so the pin overwrote the `app.url` that subdomain-tenancy tests set themselves (4 failures instead of 3).

## Watch out
CI prefer-stable broke while local and prefer-lowest were green: testbench-core 11.6 changed the skeleton `.env.example` to `APP_URL=http://localhost:8000`, and `testbench package:test` copies it to `.env`. Test requests then run on `localhost:8000`, a hardcoded `http://localhost` Referer looks cross-origin, and same-origin checks correctly reject it. Local vendor (older testbench-core) hides this; reproduce with `composer update --prefer-stable` in the `kinetix-ci-php83` docker worktree. GitHub job logs need admin rights; the check-run annotations API is public but only says "exit code 1".

In the code: tests/Feature/ConnectedAccountsTest.php (return-URL and one-callback-URL tests), vendor/orchestra/testbench-core/src/Foundation/Console/Concerns/CopyTestbenchFiles.php.
