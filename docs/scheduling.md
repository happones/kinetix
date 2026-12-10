# Scheduled maintenance

Several modules need a command to run on a timer: report schedules fire from
one, and logs, report runs and export files are kept bounded by others.
Kinetix puts them on your app's scheduler, each only while its module is on.
They run as long as your server runs Laravel's scheduler:

```bash
* * * * * cd /path-to-your-app && php artisan schedule:run >> /dev/null 2>&1
```

`php artisan schedule:list` shows them; `kinetix:doctor` can't see whether the
cron entry exists, so check it on the server.

## What runs

| Command | When | Registered while |
|---|---|---|
| `kinetix:report-schedules:dispatch-due` | every minute | `reports_center.enabled` |
| `kinetix:report-runs:prune` | daily | `reports_center.enabled` (keeps `reports_center.retention_days`) |
| `kinetix:api-logs:prune` | daily | `api_logs.enabled` (keeps `api_logs.retention_days`) |
| `kinetix:webhooks:prune` | daily | `webhooks.enabled` (keeps `webhooks.retention_days`) |
| `kinetix:exports:prune` | daily | `exports.auto_prune` (see [export file cleanup](/import-export#cleaning-up-export-files)) |
| `kinetix:activity:prune` | daily | `activity.enabled` **and** `schedule.activity_prune` |

Each entry runs `withoutOverlapping()` and `onOneServer()`, so it needs a cache
store with locks (database, redis, memcached, dynamodb, file or array), as
Laravel's own scheduling of those options does.

The activity prune deletes your audit trail past `activity.retention_days`
(365 by default), which can't be undone, so it waits until you switch it on:

```dotenv
KINETIX_SCHEDULE_ACTIVITY_PRUNE=true
```

## Configuration

```php
'schedule' => [
    'enabled'        => env('KINETIX_SCHEDULE', true),
    'activity_prune' => env('KINETIX_SCHEDULE_ACTIVITY_PRUNE', false),
],
```

Set `enabled` to `false` to schedule everything yourself in `routes/console.php`
(with your own times, `environments()`, and so on).

## Scheduling a command yourself

If you already schedule one of these commands, Kinetix's entry for it skips
itself when the scheduler runs, so it never runs twice:

```php
// routes/console.php
use Illuminate\Support\Facades\Schedule;

Schedule::command('kinetix:api-logs:prune --days=90')->dailyAt('03:00');
```

`schedule:list` still lists both entries; only yours runs.

## Report schedules fire once

`kinetix:report-schedules:dispatch-due` claims each due schedule (moves its
next run forward only if no other run did first) before dispatching it. Two
servers, or two scheduler entries, never send the same firing twice.

## Teams

The prunes work by age across every team. `dispatch-due` runs each report in
the team of its schedule, and judges its creator's access in that team.

## kinetix:doctor

The doctor warns when an enabled module's command isn't on the scheduler
(neither Kinetix's entry nor yours), and notes when the activity log is never
pruned.
