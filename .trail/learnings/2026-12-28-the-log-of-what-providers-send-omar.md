---
title: "The log of what providers send to a messaging line keeps the outcome, and the content only when asked"
author: Omar
date: 2026-12-28
branch: main
cost: { minutes: 17, tokens: 297292 }
id: l-5bba47d9
scope: repo
status: active
src: agent
touches:
  - ".agents/skills/kinetix-development/SKILL.md"
  - CHANGELOG.md
  - database/migrations/2026_01_01_000060_cover_metrics_in_kinetix_api_logs_index.php
  - docs/developers.md
  - docs/integration-logs.md
  - docs/public/screenshots/developers-dark.png
  - docs/public/screenshots/developers.png
  - gallery/messages.en.json
  - gallery/stubs/http.ts
  - resources/boost/skills/kinetix-webhooks/SKILL.md
---

## Decided
The log of what providers send to a messaging line is off by default, and when on it keeps the outcome of each call (event, result, duration, message count), not its content. The content is the customers' names, numbers and messages, so a second switch turns it on for debugging.
A call without the line's secret is logged too, since a provider left with an old secret is what people look for. Anyone can send those, so only ten a minute per line are kept and never what they carried.
The team of a logged call is its line's, read through the line, never stored from the request.

## Tried and ruled out
Storing the exception's message when a listener fails: it can quote the customer's message. Only the class is kept.
Naming the event as part of the driver contract: it would break every custom driver. It is an optional interface, and a driver that throws there never stops the call.

## Watch out
Without the log's routes, the feed's address answers 405, not 404: `PUT|DELETE channels/{channel}` still matches the path.

In the code: `ChannelWebhookLog`, `ChannelWebhookController`, `NamesWebhookEvents`, `channels.webhook_log.*`, migration 000061. A new feed in the viewer is an entry in `INTEGRATION_LOG_FEEDS`, a table and a detail block.
