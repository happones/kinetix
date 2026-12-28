---
title: "A log column added in a later release is only named once the host has migrated, and an attempt belongs to a delivery"
author: Omar
date: 2026-12-28
branch: main
cost: { minutes: 1, tokens: 0 }
id: l-79113cae
scope: repo
status: active
src: agent
---

## Decided
- A new column on a log table is written and searched only after checking that it exists: an app upgrades before it migrates, and naming a missing column silently stops the API log or makes the queue send a webhook again.
- Only a "yes" is remembered, and the per-request state reset forgets it, so a rollback in a running worker is seen too.
- The webhook feed is grouped by delivery only when asked, so other readers of that endpoint keep one row per attempt.
- The query string is not logged by default (personal data); headers are an allow-list and secret-looking names are redacted even when listed.

## Tried and ruled out
- An index on the request id: the log search is a contains match, so nothing would use it and every insert would pay for it.

## Watch out
- One byte that isn't UTF-8 makes the JSON cast throw and the logger swallows it, so the request is missing from the log: scrub client data first.
- PHPUnit's TestCase has a final `attempt()`: a test helper with that name is a fatal error that prints no failed test.

In the code: `Support\OptionalColumns`, `KinetixStateReset`, `WebhookLog::scopeLatestAttempts()`, `LogApiRequest::storable()`, migrations 000058 and 000059.
