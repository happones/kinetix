# Scheduled maintenance

Several modules need a command to run on a timer: report schedules, scheduled
report emails and paused bot flows fire from them, lines catch up with their
provider, and logs, report runs and export files are kept bounded.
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
| `kinetix:reports:send --frequency=daily` | daily at `schedule.reports_at` | `reports.enabled` |
| `kinetix:reports:send --frequency=weekly` | Mondays at `schedule.reports_at` | `reports.enabled` |
| `kinetix:reports:send --frequency=monthly` | the 1st at `schedule.reports_at` | `reports.enabled` |
| `kinetix:flows:resume` | every minute | `flows.enabled` |
| `kinetix:channels:sync` | every five minutes | `channels.enabled` (asks each linked line's provider) |
| `kinetix:channel-webhooks:prune` | daily | `channels.webhook_log.enabled` (keeps `channels.webhook_log.retention_days`) |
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
    // When the daily, weekly and monthly reports go out ("HH:MM", app timezone).
    'reports_at'     => env('KINETIX_SCHEDULE_REPORTS_AT', '06:00'),
],
```

A `reports_at` that isn't a valid `HH:MM` falls back to `06:00`.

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

For `kinetix:reports:send` the match goes by `--frequency`: your
`--frequency=daily` entry skips only Kinetix's daily one, and an entry of yours
without `--frequency` (it sends every enabled report) skips all three. A report
with a custom frequency label always needs your own entry.

## Report schedules fire once

`kinetix:report-schedules:dispatch-due` claims each due schedule (moves its
next run forward only if no other run did first) before dispatching it. Two
servers, or two scheduler entries, never send the same firing twice.

## Teams

The prunes work by age across every team. `dispatch-due` runs each report in
the team of its schedule, and judges its creator's access in that team.
`flows:resume` and `channels:sync` go through every team's paused runs and
lines, each with its own record (its conversation, its line's credentials);
neither depends on a current team.

## kinetix:doctor

The doctor warns when an enabled module's command isn't on the scheduler
(neither Kinetix's entry nor yours), and notes when the activity log is never
pruned.
