---
title: "Log numbers are read from a covering index and counted per duration, with plain bars instead of the charts package"
author: Omar
date: 2026-12-28
branch: main
cost: { minutes: 1, tokens: 0 }
id: l-94bfde16
scope: repo
status: active
src: agent
---

## Decided
- The API log's metrics index starts with the listing index's columns and takes its place, so an insert pays for the same number of indexes.
- Percentiles come from calls counted per distinct duration, not from sorting every row.
- The developers overview draws its own bars: the charts dependency is optional at install, and importing the chart widget would break the build of an app without it.
- Periods are rolling (they end now), so the failures list and the numbers cover the same instants.

## Tried and ruled out
- ORDER BY duration with an OFFSET over 1M rows: over 5 s on MySQL 8.4 and 13 s on MariaDB 11 for a month; 2.6 s and 1.0 s after the change (PostgreSQL 0.1 s).

## Watch out
- With teams off the team-first index is not used for the period; MySQL with a cold cache can pass the 5 s budget and answers 503.
- PostgreSQL in docker needs --shm-size for parallel queries over a big table.

In the code: `Support\LogMetrics`, migration 000060, `IntegrationLogs/LogMetrics.vue`.
