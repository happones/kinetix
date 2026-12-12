---
title: "Apps label their own activity events in config, translated on the server, because the published Kinetix lang file is overwritten on upgrade"
author: Omar
date: 2026-12-12
branch: main
cost: { minutes: 21, tokens: 212799 }
id: l-e2c3c399
scope: repo
status: active
src: agent
touches:
  - src/Data/ActivityData.php
  - resources/js/components/KinetixActivityLog.vue
  - config/kinetix.php
---

## Decided
- Labels for an app's own activity events come from `kinetix.activity.event_labels` (event => translation key or text). The server translates them in the reader's locale and sends them as `ActivityData::$eventLabel`. The feed shows that label first, then Kinetix's `activity_event_<snake_case>` key, then the raw event name.
- The feed shows an entry's `description` under its line, unless it only repeats the event name. The spatie driver stores `description ?? event`, so without that check every entry would read "Updated · updated".

## Tried and ruled out
- Telling apps to add `activity_event_<event>` keys to `lang/{locale}/kinetix.php`: `kinetix:upgrade` force-publishes `kinetix-translations` and would wipe them.
- Making `LogsKinetixActivity` log `restored`: a soft-delete restore already fires `updated`, with the `deleted_at` diff, so it would log twice. It also changes behaviour, so it stays out of scope until someone asks for it.

## Watch out
- Read the map as an array, not `config("…event_labels.{$event}")`: an event name with a dot would walk into nested keys.

In the code: src/Data/ActivityData.php eventLabel(), resources/js/components/KinetixActivityLog.vue eventLabel()/description(), config/kinetix.php activity.event_labels.
