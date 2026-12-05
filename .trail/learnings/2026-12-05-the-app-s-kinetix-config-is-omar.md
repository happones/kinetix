---
title: "The app's Kinetix config is merged over the package defaults key by key"
author: Omar
date: 2026-12-05
branch: main
cost: { minutes: 22, tokens: 359408 }
id: l-6017cf8f
scope: repo
status: active
src: agent
touches:
  - CHANGELOG.md
  - config/kinetix.php
  - docs/calendar.md
  - docs/forms.md
  - docs/team-switcher.md
  - docs/timezone-picker.md
  - docs/wizard.md
  - resources/boost/skills/kinetix-calendar/SKILL.md
  - resources/boost/skills/kinetix-forms/SKILL.md
  - resources/boost/skills/kinetix-team-switcher/SKILL.md
---

## Decided
Kinetix replaces Laravel's mergeConfigFrom (whole top-level sections only) with its own deep merge, so a host's published config/kinetix.php never misses keys added inside a section, and hosts keep only the values they change. `--tag=kinetix-config` now publishes a short stub; `--tag=kinetix-config-full` the full reference. The reference file's comments stay short (≤4 prose lines per key, guarded by a test); the long explanation lives in the docs page each section header names. Measured before deciding: comments cost nothing with config:cache (file never read) and ~8 µs with opcache, so the trim was for reading, not speed.

## Tried and ruled out
- Laravel's replaceConfigRecursivelyFrom / array_replace_recursive: merges lists by index, so a host's shorter list (blocked extensions, team_parameters) would get the default's extra items back.
- The old doctor heuristic "a map of scalars the app set is a choice": too broad for a merge (forms.query_string, team_switcher.labels are settings). Entry sets are an explicit list instead.

## Watch out
- Lists, [], null and false from the app win whole; an app list where the package ships a map (legacy owner_bypass callable) wins too.
- Entry sets (the host's keys decide which entries exist, each kept entry still merged): locale.locales, channels.providers (both providers default to enabled, so a removed one must stay removed), locations.providers, announcements.levels, notification_preferences.channels. A new map of that kind must be added there.
- Column mappings must be replaced whole (locations.providers.*.*): merging adds a default `active => 'status'` to a host's own table mapping and the query hits a missing column.
- Stale published configs: a missing nested key now gets the config default instead of the code's fallback; where they differ is listed in the 0.295.0 upgrade notes.

In the code: src/Support/KinetixConfig.php (ENTRY_SETS, WHOLE_MAPS), KinetixServiceProvider::mergeKinetixConfig(), config/stubs/kinetix.php, tests/Unit/KinetixConfigTest.php. Verify a comment-only rewrite with php_strip_whitespace(old) === php_strip_whitespace(new).
