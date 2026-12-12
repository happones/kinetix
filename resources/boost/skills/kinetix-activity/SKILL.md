---
name: kinetix-activity
description: "Native, team-scoped audit trail + event spine. Activates when auto-logging model changes (LogsKinetixActivity), recording activity via KinetixActivity, rendering an activity timeline (global or per-record), or pruning old entries."
license: MIT
metadata:
  author: happones
---

# Kinetix Activity Development

## When to Apply

Activate this skill when:
- Auto-logging a model's create/update/delete with the `LogsKinetixActivity` trait.
- Recording arbitrary activity via the `KinetixActivity` facade, or listening to
  the `ActivityLogged` event (the spine).
- Rendering an activity timeline — globally or scoped to one record (per feature)
  — with `<KinetixActivityLog>` / `useKinetixActivity`.
- Scoping by team, paginating the feed, or pruning old entries.

## Documentation

For full details, reference `docs/activity.md` (published at https://happones.github.io/kinetix/activity).

## Configuration

```bash
php artisan vendor:publish --tag=kinetix-activity-migrations
php artisan migrate
```

```php
'activity' => [
    'enabled'        => env('KINETIX_ACTIVITY_ENABLED', false),
    // auto = spatie/laravel-activitylog when installed, else native. spatie | native to force.
    'driver'         => env('KINETIX_ACTIVITY_DRIVER', 'auto'),
    'teams'          => env('KINETIX_ACTIVITY_TEAMS', false),
    'per_page'       => env('KINETIX_ACTIVITY_PER_PAGE', 15),
    'retention_days' => env('KINETIX_ACTIVITY_RETENTION_DAYS', 365),
    // event => translation key (or text): labels for the app's own events.
    'event_labels'   => [],
],
```

**Driver**: Kinetix prefers `spatie/laravel-activitylog` when installed (the
standard), falling back to the native `kinetix_activity` table. Both normalize to
the same `ActivityData` DTO, so the UI is identical. With spatie, team-scoping
lives in `properties.team_id` (no schema change) and `kinetix:activity:prune`
delegates to `activitylog:clean`. The `LogsKinetixActivity` trait computes the
`{old, attributes}` diff itself, so the diff is identical across drivers. Spatie v4 and v5 both work: v5 (PHP 8.4+) keeps a logged model's diff in `attribute_changes`, which `ActivityData::fromModel()` reads before `properties` (only when the row has the column: strict models throw on a missing attribute).

---

## Backend Usage

Auto-log a model (causer = `auth()->user()`, updates capture an old→new diff):

```php
use Happones\Kinetix\Activity\Concerns\LogsKinetixActivity;

class Product extends Model
{
    use LogsKinetixActivity;
    // protected function kinetixActivityIgnored(): array { return ['updated_at', ...]; }
}
```

Hidden (`$hidden`) and encrypted (`encrypted*`, `AsEncrypted*`, `ConfidentialCast`)
attributes are logged as `[redacted]` (key kept, both sides); old values come from
`getRawOriginal()` — never `getOriginal()`, which decrypts.

Log manually / read for one record:

```php
use Happones\Kinetix\Activity\KinetixActivity;

KinetixActivity::log('exported', $report, ['format' => 'csv']);
KinetixActivity::log('published', $post, causer: $admin, description: '...');
KinetixActivity::for($product);   // paginated entries for one subject
```

- Each record dispatches `ActivityLogged` (the event spine).
- Native, team-scoped store (`kinetix_activity`); when `activity.teams` is on,
  entries are recorded/read within `currentTeam` (null = global).
- Read endpoint `GET {prefix}/activity` (gated `activity.view`, auto-registers in
  the permission matrix) — filters `subject_type` / `subject_id` / `event` /
  `page`, always paginated, causer eager-loaded.
- Prune with `kinetix:activity:prune` (`--days` overrides `retention_days`).
  It deletes the audit trail, so Kinetix schedules it only with
  `kinetix.schedule.activity_prune` true; otherwise the host schedules it.

---

## Frontend Usage

Self-loading, paginated ("load more") timeline. Scope per record with
`subject-type` + `subject-id`, or omit for the global feed:

```vue
<!-- per feature: a product's history on its show page -->
<KinetixActivityLog subject-type="App\\Models\\Product" :subject-id="product.id" />

<!-- global audit page -->
<KinetixActivityLog />
```

Each line is composed from i18n (`activity_event_*`, `activity_by`,
`activity_system`) so "Created by Jane" / "Restaurado por Mo" translate into every
shipped locale. Kinetix labels `created`, `updated`, `deleted`, `restored` and
`force_deleted` (camelCase events read the snake_case key). Label the app's own
events with `activity.event_labels` (`'approved' => 'activity.approved'`): the server
translates it into the entry's `eventLabel`, which wins over Kinetix's label. Never
add keys to the published `lang/{locale}/kinetix.php`: `kinetix:upgrade` overwrites it.

The entry's `description` shows under its line (plain text), unless it only repeats
the event name. Record the reason for a change there:
`KinetixActivity::log('restored', $record, ['reason' => $reason], description: $reason)`.

For a custom UI use `useKinetixActivity().load(params)`.

## UUID / ULID Host Models

This feature's migration builds `team_id`, plus the `subject_id`/`causer_id` morph ids with
`Happones\Kinetix\Support\HostKeys`, which types each column after YOUR model
at migrate time from its primary key (`HasUlids` -> ulid, `HasUuids` -> uuid, string `$keyType` ->
string, else bigint). Pin `kinetix.key_types.user|team` when detection cannot
see the setup; morph ids follow `kinetix.key_types.morph` (default bigint) —
set it when the referenced models use UUIDs/ULIDs. Apps migrated on an older
Kinetix have bigint columns on disk and need their own ALTER migration. Full
recipe: the `kinetix-boost` skill, section "UUID / ULID Host Models".

## Redaction and page size

`ActivityRedactor` is the one rule (hidden, encrypted*, confidential,
`password`, `remember_token`), applied at write time and again at READ time
in `ActivityData`, so older rows never show a secret.
`php artisan kinetix:activity:redact [--dry-run]` rewrites them at rest. The
feed caps `per_page` at `activity.max_per_page` (100).
