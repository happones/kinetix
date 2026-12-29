---
title: A webhook test goes out through the same sender as the real events and is always marked as a test
author: Omar
date: 2026-12-29
branch: main
cost: { minutes: 10, tokens: 227455 }
id: l-62626744
scope: repo
status: active
src: agent
---

## Decided
- "Send test" and "redeliver" use the driver that delivers the real events. They used to go straight to Kinetix's own job, so with the other webhook package installed a receiver could accept the test and refuse every real event.
- Tests carry a Test header, because an event's example has the same name and shape as a real one and a receiver could create a real order from it.
- The mark lives in the delivery id (it starts with `test_`), so sending the test again from the log keeps it without a new column.
- The header prefix belongs to the app, not to each company, and its default stays: receivers read the headers by name.

## Tried and ruled out
- Adding a parameter to the dispatcher's protected `deliver()`: a host class that overrides it would stop loading.

## Watch out
- The other package's path skips a blocked URL in silence; for a test or a redelivery it has to be logged, someone is waiting for the outcome.

In the code: `WebhookDispatcher::send()`, `WebhookHeaders`, `WebhookTest`, `kinetix.webhooks.test`, `kinetix.webhooks.header_prefix`.
