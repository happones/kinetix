---
title: "An export run belongs to the user who started it, and the export cleanup keys on the download link's life"
author: Omar
date: 2026-12-10
branch: main
cost: { minutes: 26, tokens: 378107 }
id: l-58eae14e
scope: repo
status: active
src: agent
touches:
  - CHANGELOG.md
  - docs/notifications.md
  - resources/boost/skills/kinetix-notifications/SKILL.md
  - resources/js/stores/kinetixNotifications.ts
  - tests/js/stores/kinetixNotifications.spec.ts
  - docs/billing.md
  - docs/help-center.md
  - gallery/messages.en.json
  - resources/boost/skills/kinetix-billing/SKILL.md
  - resources/boost/skills/kinetix-help/SKILL.md
---

## Decided
- Export history is opt-in (`kinetix.exports.history.enabled`), cleanup of `kinetix-exports/` is on by default (`kinetix.exports.auto_prune`). The user approved this split: history needs a migration, cleanup only removes files whose links already expired.
- `ExportRun` is a sibling of `ReportRun` (own table, reuses `ReportRunStatus`). Unlike a report run, which the whole team sees, an export file holds the rows its launcher could see, so list/download/cancel are the launcher's (or a holder of the `viewAnyKinetixExportRuns` gate, false by default) and retry is the launcher's alone (it exports as them). Others get 404, not 403.
- Download and retry re-ask the exporter's `authorize()` inside the run's team (PermissionTeam::run); the download link has no team segment (built in the job) so the run is found by id and held to its own team with a membership check.
- A cancel always wins: `updateRun()` never writes over a cancelled row, and a run cancelled after its last chunk drops the file and sends no notification.
- First Kinetix task auto-scheduled from the package: `callAfterResolving(Schedule::class)` in console only, behind `exports.auto_prune`.

## Tried and ruled out
- Storing the failure message on the run: it can carry row data or SQL and is shown back in the UI. Only the exception class is stored.

## Watch out
- Every writer to `kinetix-exports/` (ExportProcessor, ImportProcessor failed rows, GdprExportJob) mints its link with `DownloadToken` and `exports.download_ttl` on `KinetixDisk::privateName()`. The prune deletes loose files older than that TTL. A new writer with a longer-lived link, another disk or a different TTL would have its files deleted under a live link: keep it on the same TTL or teach the prune about it.
- PHPUnit loads only the class named like the file: a second test class in the same file never runs. Split it out (ExportHistoryTeamTest requires the fixtures file).

In the code: src/Exports/ExportRun.php, ExportRunController.php, Jobs/ExportProcessor.php (runStatus/updateRun), src/Commands/ExportsPruneCommand.php, KinetixServiceProvider::registerExportHistory/scheduleExportPrune, migration 000056, tests/Feature/ExportHistoryTest.php + ExportHistoryTeamTest.php.
