---
title: "The API log stores each caller's User-Agent, and never stops logging because of it"
author: Omar
date: 2026-12-16
branch: main
cost: { minutes: 7, tokens: 87972 }
id: l-2f4e14fd
scope: repo
status: active
src: agent
touches:
  - CHANGELOG.md
  - docs/permissions.md
  - gallery/messages.en.json
  - gallery/specimens.ts
  - resources/boost/skills/kinetix-permissions/SKILL.md
  - resources/js/CLAUDE.md
  - resources/js/components/Calendar/CalendarEventDetails.vue
  - resources/js/components/IntegrationLogs/IntegrationLogsToolbar.vue
  - resources/js/components/KinetixAnnouncementManager.vue
  - resources/js/components/KinetixCopyableInput.vue
---

## Decided
Every logged API request keeps the client's User-Agent, on by default, so an app can see which versions of its CLI or SDK are still in use before dropping one. An app that upgrades before migrating keeps logging without it and is warned by the doctor command.
In the code: `ApiLog::storesUserAgent()`, `LogApiRequest::userAgentAttributes()`, migration 000057, `api_logs.log_user_agent`.
## Tried and ruled out
Writing the column unconditionally, as the report proposed: the logger swallows its errors by design, so an unmigrated app would stop logging in silence.
`Str::limit()` to cut it: it counts display width, not characters.
## Watch out
- The header can carry bytes that aren't valid text. A strict database refuses the row, which would let a caller keep its requests out of the log, so they are replaced first.
- Apps with strict models throw when reading a column that isn't there yet: read it from the raw attributes.
- The "column exists" answer is remembered only when it is yes, so a running worker picks up the migration.
