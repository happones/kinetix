# Activity Log

Kinetix Activity is a native, team-scoped **audit trail** plus a lightweight
**event spine**. Add a trait to a model to auto-record create/update/delete (with
an old→new diff), or log anything via the `KinetixActivity` facade. Read it back
with `<KinetixActivityLog>` — globally, or scoped to a single record so an admin
can see the change history of, say, one product.

---

## Installation

```bash
php artisan vendor:publish --tag=kinetix-activity-migrations
php artisan migrate
```

::: tip Upgrading: the listing index
The tag also ships an index on `kinetix_activity` `(team_id, created_at)`, which the activity feed reads newest-first on every
page. If you published the tag before 0.277, publish it again and migrate:
`kinetix:upgrade` lists the new file and `kinetix:doctor` warns while the
index is missing. The migration is idempotent, skips an equivalent index you
already have (same leading columns, in order), and is a plain `CREATE INDEX`:
on a very large table, run it in a maintenance window.
:::

Enable it in `config/kinetix.php` (opt-in, default off):

```php
'activity' => [
    'enabled'        => env('KINETIX_ACTIVITY_ENABLED', false),
    // Storage driver: 'auto' uses spatie/laravel-activitylog when installed,
    // otherwise the native kinetix_activity table. Force with 'spatie' / 'native'.
    'driver'         => env('KINETIX_ACTIVITY_DRIVER', 'auto'),
    // Scope entries per team (null team = global).
    'teams'          => env('KINETIX_ACTIVITY_TEAMS', false),
    // Page size for the paginated feed.
    'per_page'       => env('KINETIX_ACTIVITY_PER_PAGE', 15),
    // Window kept by kinetix:activity:prune.
    'retention_days' => env('KINETIX_ACTIVITY_RETENTION_DAYS', 365),
    // Labels for your own events (see "Labels for your own events").
    'event_labels'   => [],
],
```

---

## 1. Recording activity

### Auto-log a model

Add the `LogsKinetixActivity` trait — it records `created` / `updated` /
`deleted` with the causer (`auth()->user()`) and, for updates, the changed
attributes as an old→new diff:

```php
use Happones\Kinetix\Activity\Concerns\LogsKinetixActivity;

class Product extends Model
{
    use LogsKinetixActivity;

    // Optional: keep extra attributes out of the diff
    // protected function kinetixActivityIgnored(): array
    // {
    //     return ['created_at', 'updated_at', 'password', 'remember_token', 'internal_notes'];
    // }
}
```

### Log anything manually

```php
use Happones\Kinetix\Activity\KinetixActivity;

KinetixActivity::log('exported', $report, ['format' => 'csv']);
KinetixActivity::log('published', $post, causer: $admin, description: 'Scheduled publish');
```

::: tip Secrets never reach the log
The diff keeps the key of every changed attribute, but the value of a hidden
attribute (`$hidden`, e.g. `api_token`) or an encrypted one (the `encrypted*`
casts, `AsEncryptedArrayObject` / `AsEncryptedCollection`, `ConfidentialCast`)
is recorded as `[redacted]`, on both sides. Old values are the stored (raw)
ones, never cast ones, because a cast would decrypt them. Rows logged before
0.275 are not rewritten.
:::

Every record dispatches the `ActivityLogged` event (the spine) — listen to it to
react to domain changes (the Webhooks module will fan these out).

---

## 2. Reading activity

`<KinetixActivityLog>` is self-loading and paginated ("load more"). Scope it with
`subject-type` + `subject-id`, or omit them for the global, team-scoped feed.

### Per-feature: one record's history

Drop it onto a Resource's [View / Show page](/resources#_7-view-show-page-read-only-detail),
so an admin sees that record's changes:

```vue
<script setup lang="ts">
import KinetixActivityLog from '@/components/kinetix/KinetixActivityLog.vue'

defineProps<{ product: { id: number } }>()
</script>

<template>
  <KinetixActivityLog subject-type="App\\Models\\Product" :subject-id="product.id" />
</template>
```

### Global feed (an audit page)

```vue
<KinetixActivityLog />
```

<Screenshot name="activity-log" alt="Activity log feed" />

Entries render a localized line — **`Created by Jane`**, **`Restored by Mo`** — and
updates list the changed fields. The line is composed from i18n keys
(`activity_event_*`, `activity_by`, `activity_system`), so it translates into every
shipped locale. Kinetix labels `created`, `updated`, `deleted`, `restored` and
`force_deleted` (an event named in camelCase, such as `forceDeleted`, reads the
snake_case key). Any other event shows its raw name unless you label it (below).

An entry's `description` shows under its line, so a reason recorded with the change
reaches whoever reads the feed:

```php
KinetixActivity::log('restored', $department, ['reason' => 'Ticket 42'], description: 'Support fix: Ticket 42');
// Restored by Support
// Support fix: Ticket 42
```

A description that only repeats the event name is not shown: the
spatie/laravel-activitylog driver stores the event there when none was given.
The description is shown as plain text, never as HTML.

### Labels for your own events

Give your events a label in `config/kinetix.php`: a translation key, translated in
the reader's locale, or the text itself. Your label wins over Kinetix's, so it can
also rename a built-in event.

```php
'activity' => [
    // …
    'event_labels' => [
        'approved' => 'activity.approved', // lang/{locale}/activity.php → 'approved' => 'Aprobado'
        'synced'   => 'Synced from the ERP',
    ],
],
```

The label is resolved on the server and sent as the entry's `eventLabel` (null when
the event has none). Labels are global, not per team: they name events, they hold
no team's data.

Need a custom UI? Use the `useKinetixActivity()` composable — `load(params)`
returns `{ data, pagination }` (filters: `subject_type`, `subject_id`, `event`,
`page`).

---

## 3. Authorization, teams & best practices

- The read endpoint is gated by the **`activity.view`** ability (auto-registers
  with the permission matrix when the Permissions module is on).
- With `activity.teams` on, entries are recorded and read within the user's
  `currentTeam` (null = global) — same bridge as Permissions/Settings.
- The feed is **always paginated** (`per_page`) and **eager-loads the causer** (no
  N+1). The table is indexed on `(subject_type, subject_id)`, `(causer_type,
  causer_id)`, `team_id` and `created_at`.
- **Retention**: `kinetix:activity:prune` keeps the table bounded. It deletes
  the audit trail past `retention_days`, so Kinetix schedules it only when you
  set `KINETIX_SCHEDULE_ACTIVITY_PRUNE=true` (see
  [Scheduled maintenance](/scheduling)), or schedule it yourself:

  ```php
  // routes/console.php
  Schedule::command('kinetix:activity:prune')->daily();
  ```

---

## 4. Endpoint

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `{prefix}/activity` | Paginated feed; filters `subject_type` / `subject_id` / `event` / `page` (gated `activity.view`) |

---

## 5. Storage driver — spatie/laravel-activitylog

`spatie/laravel-activitylog` is the de-facto standard, so Kinetix **prefers it
when installed** rather than reimplementing audit logging:

```bash
composer require spatie/laravel-activitylog
php artisan vendor:publish --provider="Spatie\Activitylog\ActivitylogServiceProvider" --tag="activitylog-migrations"
php artisan migrate
```

With `driver = auto` (the default), Kinetix detects spatie and logs through it;
otherwise it falls back to the native `kinetix_activity` table (so the feature
works with zero extra dependencies). Force either with `driver = 'spatie'` /
`'native'`. **Both drivers normalize to the same `ActivityData` DTO** — the
`<KinetixActivityLog>` component and the endpoint don't change.

- **Versions 4 and 5** both work. Version 5 (PHP 8.4+) keeps a logged model's
  diff in its own `attribute_changes` column; Kinetix reads it from there, and
  from `properties` for version 4 and for the entries Kinetix logs itself.
- **Team-scoping** with the spatie driver is carried inside `properties.team_id`,
  so **no change to spatie's schema** is required; the native driver uses a
  `team_id` column.
- **Retention**: with the spatie driver, `kinetix:activity:prune` delegates to
  spatie's own `activitylog:clean` (one source of truth); the native driver
  deletes from `kinetix_activity` directly.
- **The diff format is identical** across drivers because the
  `LogsKinetixActivity` trait computes `{ old, attributes }` itself before
  handing off to the driver.

## Page size

The feed endpoint caps `per_page` at `activity.max_per_page` (default
`100`); `0` or a negative value uses `activity.per_page`. PHP callers of
`KinetixActivity::logger()->query()` choose their own size.

## Redaction of older rows

Hidden, encrypted (`encrypted*`, the encrypted ArrayObject / Collection
casts) and confidential attributes, `password` and `remember_token` are
recorded as `[redacted]`. Rows written before that redaction existed are
redacted when they are READ: `ActivityData` (the feed, the PHP query and
every `ActivityLogged` consumer) applies the same rule, resolving the
subject class (a morph alias too) once per class. A subject type that no
longer resolves falls back to secret-looking keys (`*token*`, `*secret*`,
`*password*`, `api_key`…). Resolving a class instantiates it once, so a
model's constructor must not have side effects.

To rewrite the stored history too (backups, other readers of the table):

```bash
php artisan kinetix:activity:redact --dry-run   # count
php artisan kinetix:activity:redact             # rewrite (idempotent)
```
