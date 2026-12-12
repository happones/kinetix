---
title: "A major of an optional integration can silently skip a Kinetix override: check that the overridden method is still called"
author: Omar
date: 2026-12-12
branch: main
cost: { minutes: 18, tokens: 106882 }
id: l-3d22e35c
scope: repo
status: active
src: agent
touches:
  - CHANGELOG.md
  - composer.json
  - composer.lock
  - docs/activity.md
  - docs/permissions.md
  - docs/webhooks.md
  - resources/boost/skills/kinetix-activity/SKILL.md
  - resources/boost/skills/kinetix-webhooks/SKILL.md
  - src/Data/ActivityData.php
  - src/Webhooks/KinetixCallWebhookJob.php
---

## Decided
Kinetix's require-dev now allows the new majors of its optional integrations (permission 6-8, activitylog 4-5, scout 10-11, webhook-server 3-4, typescript-transformer 2-3). CI's matrix covers them: PHP 8.3 prefer-lowest gets the old majors, PHP 8.3 stable a mix (activitylog 5 and webhook-server 4 need PHP 8.4), and 8.4+ stable the newest.

## Watch out
spatie/laravel-webhook-server 4 sends through Laravel's HTTP client and never calls `getClient()`. KinetixCallWebhookJob's SSRF guard lived there, so with v4 installed it was skipped without any error, and its own test still passed because it called `getClient()` directly. When a dependency major changes, check that every Kinetix override of its methods is still on the call path, and test through the package's entry point (the queued job's `handle()` with `Http::fake()`), not the overridden method alone.

activitylog 5 moves a LogsActivity model's diff to `attribute_changes`. Kinetix's own entries keep it in `properties` because Kinetix passes it through `withProperties()`. Read `attribute_changes` only when the row has it, since `Model::shouldBeStrict()` throws on a missing attribute.

In the code: src/Webhooks/KinetixCallWebhookJob.php (getClient for v3, requestOptions for v4, shared guardedOptions), src/Data/ActivityData.php (attributeChanges), tests/Feature/WebhooksSpatieDriverTest.php (queuedJob helper, v4 tests skip on v3).
