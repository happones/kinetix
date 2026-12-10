---
title: "Modules guarded by one ability open only in local until the app decides, and the doctor tells them apart from the app's own gate"
author: Omar
date: 2026-12-10
branch: main
cost: { minutes: 14, tokens: 91486 }
id: l-7fa8bd5e
scope: repo
status: active
src: agent
touches:
  - CHANGELOG.md
  - config/kinetix.php
  - database/migrations/2026_01_01_000056_create_kinetix_export_runs_table.php
  - docs/import-export.md
  - gallery/messages.en.json
  - resources/boost/skills/kinetix-import-export/SKILL.md
  - resources/js/components/KinetixExportRunsTable.vue
  - resources/js/composables/useKinetixExportRuns.ts
  - resources/js/composables/useKinetixReportRuns.ts
  - resources/js/composables/useKinetixRunsTable.ts
---

## Decided
- Eight modules (reports_center, pdf, api_logs, announcements, queue, mail_templates, health, confidential) keep the secure default: with no app gate, their ability answers only in `local`. The user approved keeping that default and adding `{module}.authorize` (null default): a permission name asked with `can()` in the current team, or a callable array / invokable class. An app `Gate::define()` still wins.
- `kinetix:doctor` tells Kinetix's fallback from the app's gate by closure identity (`ModuleAccess` keeps the closures it defined and compares with `Gate::abilities()`); `Gate::has()` is always true once Kinetix defines it. Warning in local, error elsewhere: devs run the doctor locally, where the module still works.
- A permission name nothing answers (no Gate definition, no spatie) is a doctor error too: same trap as the old Gate-only billing check that denied everyone without spatie.

## Watch out
- Any endpoint without a `{current_team}` segment (the report run download, built in a job) must ask the module ability inside the record's team with `PermissionTeam::run()`, after the membership check. Asked before, outside any team, a per-team permission never counts and the link 403s.
- In tests, a user instance reused across two team requests keeps the first team's spatie roles loaded: use `$user->fresh()` for the second.

In the code: src/Support/ModuleAccess.php, DoctorCommand::checkModuleAccess, ReportRunController::opensInItsTeam, tests/Feature/ModuleAccessTest.php + ModuleAccessTeamTest.php.
