# Reports Center

Queued, **DB-tracked** CSV/XLSX report generation for large datasets: live
progress, cancellation, retry, and disk-agnostic downloads (local/S3/etc.) —
plus optional one-off scheduling and daily/weekly/monthly recurrence. Three
frontend views ship with it: a launcher (pick a report type and run it), a
runs table ("failed jobs"-style — status/progress/download/cancel/retry), and
a scheduled-reports list.

::: tip Reports Center vs. Scheduled Reports
Kinetix also ships a lighter [Scheduled Reports](/reports) feature: it emails
an Exporter's output on a cadence, with no DB row, no progress, no
cancellation, and no download UI — good for "just email me a CSV every
Monday." **Reports Center** is the productized version: every run is tracked,
cancellable, retryable, and downloadable from a UI. The two are independent —
pick whichever fits, or use both.
:::

<Screenshot name="reports-center-runs" alt="Reports Center — runs table with status, progress, and download/cancel/retry actions" />

<Screenshot name="reports-center-launcher" alt="Reports Center — launcher listing available report types" />

<Screenshot name="reports-center-schedules" alt="Reports Center — scheduled/recurring report definitions" />

---

## Installation

Publish and run the two migrations (`kinetix_report_schedules`,
`kinetix_report_runs`), then enable the feature in config:

```bash
php artisan vendor:publish --tag=kinetix-reports-center-migrations
php artisan migrate
```

::: tip Upgrading: the listing index
The tag also ships an index on `kinetix_report_runs` `(team_id, created_at)`, which the runs list reads newest-first on every
page. If you published the tag before 0.277, publish it again and migrate:
`kinetix:upgrade` lists the new file and `kinetix:doctor` warns while the
index is missing. The migration is idempotent, skips an equivalent index you
already have (same leading columns, in order), and is a plain `CREATE INDEX`:
on a very large table, run it in a maintenance window.
:::

```php
'reports_center' => [
    'enabled' => env('KINETIX_REPORTS_CENTER_ENABLED', false),

    // Directory (+ namespace) auto-scanned for `Report` subclasses.
    'discover_path'      => app_path('Kinetix/Reports'),
    'discover_namespace' => 'App\\Kinetix\\Reports',

    // Frontend poll interval (ms) for the runs/schedules widgets. The runs
    // list drops to every 60 s while nothing is pending or running.
    'poll' => env('KINETIX_REPORTS_CENTER_POLL', 5000),

    // Days a completed run's row + generated file are kept before
    // `kinetix:report-runs:prune` removes them.
    'retention_days' => env('KINETIX_REPORTS_CENTER_RETENTION_DAYS', 7),
],
```

Reports are stored on the same disk as everything else in Kinetix
(`config('kinetix.filesystem.disk')`, default `public`) — there's no separate
disk setting to configure. Queue placement follows the same per-class
`->queue()` override `Exporter` already has (see below) — there's no separate
global queue connection setting either.

### Who may open it

`viewKinetixReportsCenter` decides who may open the Reports Center (its report types, runs and schedules endpoints). Until your app decides, Kinetix
answers it **only in the `local` environment**: in production every request
gets a 403, and `kinetix:doctor` reports it (a warning in local, an error
anywhere else). Decide in one place, in config:

```php
// config/kinetix.php
'reports_center' => [
    // A permission, asked in the current team…
    'authorize' => 'reports.view',
    // …or a callback, ($user): bool.
    // 'authorize' => [App\Kinetix\Access::class, 'reports'],
],
```

or define the ability yourself, which always wins over `authorize`:

```php
Gate::define('viewKinetixReportsCenter', fn ($user) => $user->isAdmin());
```

---

## 1. Define a report type

Generate one with the Artisan command — it lands exactly where auto-discovery
looks, so no extra registration is needed:

```bash
php artisan kinetix:make-report MonthlyInvoicesReport
```

```php
namespace App\Kinetix\Reports;

use Happones\Kinetix\Exports\ExportColumn;
use Happones\Kinetix\ReportsCenter\Report;
use App\Models\Invoice;

class MonthlyInvoicesReport extends Report
{
    protected static ?string $model = Invoice::class;

    public function label(): string
    {
        return 'Monthly Invoices';
    }

    public function description(): ?string
    {
        return 'Every invoice issued, with line-item totals.';
    }

    public function format(): string
    {
        return 'xlsx';
    }

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('id'),
            ExportColumn::make('customer.name')->label('Customer'),
            ExportColumn::make('total')->summarize(new \Happones\Kinetix\Tables\Columns\Summarizers\Sum),
        ];
    }
}
```

`Report` extends [`Exporter`](/import-export) unchanged — `query()`,
`getColumns()`, `chunkSize()` (default 1000), and `format()` all work exactly
the same way, so a large dataset is always processed and written in chunks,
never loaded into memory all at once. `Report` adds:

| Method                 | Effect |
| ---------------------- | ------ |
| `label()`               | Display name in the launcher list (defaults to the class name, headlined) |
| `description()`        | Supporting text in the launcher list |
| `estimatesTotal()`     | Whether to run a one-off `COUNT(*)` for a real progress percentage (default `true`) — return `false` if counting itself is too expensive for your table; the run still shows a live row count, just no percentage |
| `queue()`              | Same per-class queue *name* override as `Exporter` |
| `parameterSchema()`    | Form fields asked before a run, validated on the server (see [Ask for parameters](#ask-for-parameters-before-a-run)) |
| `period()`             | The days a `ReportPeriod` parameter resolved to, as `[from, to]` instants |
| `periodTimezone()`     | The zone a period's "today" is read in for a team |
| `describeParameters()` | How a run's parameters read in the runs and schedules lists |

Classes placed anywhere under `discover_path` are picked up automatically —
no manual registration. To register a `Report` living elsewhere:

```php
use Happones\Kinetix\ReportsCenter\KinetixReportsCenter;

KinetixReportsCenter::register(\App\Reports\SomeOtherReport::class);
```

### Who may run a report

The `viewKinetixReportsCenter` ability opens the Reports Center (see
[Who may open it](#who-may-open-it)). Each report then
answers for itself through the `authorize()` it inherits from `Exporter`: the
`viewAny` policy of its model when the model has one, the ability `ability()`
names, or your own override.

```php
use Illuminate\Contracts\Auth\Authenticatable;

public function authorize(?Authenticatable $user): bool
{
    return $user?->can('invoices.export') ?? false;
}
```

It is checked server-side on every path that starts a run:

| Path | Who is checked | When refused |
| ---- | -------------- | ------------ |
| Launch (`report-runs/launch`) | the requester | 403 |
| Retry (`report-runs/{run}/retry`) | the requester **and** the run's original launcher | 403 |
| Schedule create (`report-schedules`) | the requester | 403 |
| Run now (`report-schedules/{schedule}/run-now`) | the requester **and** the schedule's creator | 403 |
| `kinetix:report-schedules:dispatch-due` | the schedule's creator | skipped and logged; the schedule still advances |
| Download / cancel a run | the requester | 403 |

A run is launched as (and its "report ready" notification sent to) the
launcher or the schedule's creator, so that user must still be allowed too: a
colleague can't deliver a report to someone who lost access to it. That user
is judged inside the run's or the schedule's team, with spatie's team id
pinned to it, so a role they hold in that team counts. The scheduler does the
same: the console has no request team.

The launcher's type list (`report-types`) only lists the reports the viewer
may run, and the runs list only shows runs of those reports. A run whose
report class no longer exists can't be downloaded or cancelled.

### Ask for parameters before a run

A report that needs a period, a branch or any other choice declares
`parameterSchema()` with Kinetix [form fields](/forms). The launcher opens a
dialog with that form before queueing, the schedule editor shows it under the
report and frequency, and the server holds every launch and schedule save to
the fields' rules: a bad value answers 422 under `parameters.<name>`, and only
the schema's fields are stored. A field left out takes its default.

```php
use Happones\Kinetix\Forms\Components\Select;
use Happones\Kinetix\ReportsCenter\ReportPeriod;
use Happones\Kinetix\ReportsCenter\ReportPeriodPreset;
use Illuminate\Database\Eloquent\Builder;

public function parameterSchema(): array
{
    return [
        ReportPeriod::make('period')
            ->default(ReportPeriodPreset::PreviousWeek)
            ->required(),
        Select::make('branch')->options(['north' => 'North', 'south' => 'South']),
    ];
}

public function query(): Builder
{
    [$from, $to] = $this->period('period');

    return Invoice::query()
        ->whereBetween('issued_at', [$from, $to])
        ->when($this->parameter('branch'), fn (Builder $query, string $branch) => $query->where('branch', $branch));
}
```

`ReportPeriod` is a select of periods relative to when a run is created:
today, yesterday, last 7 or 30 days, this or previous week (weeks start on
Monday), month or year. Offer fewer with
`->presets([ReportPeriodPreset::PreviousWeek, ReportPeriodPreset::PreviousMonth])`.

A schedule keeps the preset; each run stores the days it resolved to
(`{preset, from, to, timezone}`). So a weekly schedule with *Previous week*
exports the week that just ended at every firing, and a retry exports the
same days as the run it retries. `period('period')` returns the first day's
start and the last day's end as `CarbonImmutable` in `app.timezone`, ready
for a `whereBetween`; null when the parameter is missing.

"Today" is read in the run's team timezone: by default
`kinetix.formats.display_timezone` (see
[Timezone of displayed dates](/tables#timezone-of-displayed-dates)), whose
callback hears the team's model even for a scheduled run, else
`app.timezone`. Override `periodTimezone(int|string|null $teamId): ?string`
to read it elsewhere.

The runs table and the schedules list show a **Parameters** column ("Period:
Previous week (2026-11-30 – 2026-12-06) · Branch: North") once a listed report
has a schema. Override `describeParameters(array $parameters): ?string` to
word it yourself.

A report without `parameterSchema()` works as before: the `parameters` a
client sends reach `parameter()` unchecked, minus the reserved keys below.

::: warning Method names a report shares with Kinetix
`parameterSchema()`, `period()`, `periodTimezone()` and
`describeParameters()` are methods of `Report`. A subclass that already has a
method by one of these names (a `protected function period()` holding its
date range, say) fails to load with _Declaration … must be compatible_, or,
with a compatible signature, is called by Kinetix for something else. Rename
yours, for example to `reportPeriod()`.
:::

### Reserved parameter keys

`ids` (a bulk selection) and `relation` (a relation scope) narrow what an
export reads, so only the server sets them. The launcher and the schedule
editor drop both from the `parameters` a client sends
(`Report::RESERVED_PARAMETERS`, applied by `Report::clientParameters()`);
every other key reaches your report through `parameter()` as before.

A relation scope only counts when it is a seal the server made
(`Happones\Kinetix\Exports\RelationScope`, see
[Import / Export](/import-export#relation-scoped-exports)). A plain array, a
forged string or another exporter's seal exports zero rows, so a run or a
schedule stored with a client-made `relation` before 0.274 is inert.

---

## 2. Mount the components

Use the all-in-one tabbed view:

```vue
<script setup lang="ts">
import KinetixReportsCenter from '@/components/kinetix/KinetixReportsCenter.vue';
</script>

<template>
    <KinetixReportsCenter />
</template>
```

...or mount the three views independently, wherever suits your layout — both
are equally valid:

```vue
<KinetixReportLauncher />     <!-- pick a report type, "Run now" -->
<KinetixReportRunsTable />    <!-- status/progress/download/cancel/retry -->
<KinetixReportSchedules />    <!-- recurring/scheduled definitions -->
```

All three take **zero props** — they self-fetch from the gated endpoints and
poll on `kinetix.reports_center.poll`.

Polling never overlaps a slow request and pauses while the tab is hidden (it
refreshes as soon as the tab is visible again). The runs list also slows down
when it has nothing to watch: `GET {prefix}/report-runs` returns the table plus
`hasActive`, whether any listed run is still `pending` or `running` (over the
same team-scoped, authorized rows the list shows). While it's `false` the list
polls every 60 seconds instead. Launching a report, or retrying a run, fires a
`kinetix:report-runs-changed` window event that puts it back to full speed
straight away. Dispatch the same event if you queue runs from your own UI
(the name is exported as `KINETIX_REPORT_RUNS_CHANGED`):

```ts
import { KINETIX_REPORT_RUNS_CHANGED } from '@/composables/useKinetixReportRuns';

window.dispatchEvent(new CustomEvent(KINETIX_REPORT_RUNS_CHANGED));
```

---

## 3. Progress, cancellation, and retry

Every launch — from the launcher, or a fired schedule — creates a
`kinetix_report_runs` row and dispatches a queued job. While it runs:

- **Progress** updates once per chunk (default every 1,000 rows), not every
  row — `processed_rows` always increments; the percentage is only shown when
  `estimatesTotal()` was able to count the query upfront.
- **Cancel** marks the row cancelled; the job notices on its *next* chunk
  boundary and stops cleanly there — it does not, and cannot, kill the queue
  worker process itself (which keeps processing other jobs). This works the
  same way regardless of your queue driver (database, Redis, SQS, Horizon).
- **Retry** (only available once a run has `failed` or been `cancelled`)
  dispatches a **fresh** run with the same report/parameters — it does not
  reuse Laravel's own automatic job retries, which are reserved for the job's
  own transient-failure handling.
- **Download** is only available while `status === 'completed'` and before
  `expires_at` — a real, row-backed expiry (not just "does the file still
  exist").

---

## 4. Scheduling & recurrence

A `ReportSchedule` is a recurring **definition** — `once`, `daily`, `weekly`,
or `monthly` — distinct from any individual run it produces. Create one from
`<KinetixReportSchedules>`'s built-in form, or programmatically:

```php
use Happones\Kinetix\ReportsCenter\ReportSchedule;

ReportSchedule::create([
    'report_class' => \App\Kinetix\Reports\MonthlyInvoicesReport::class,
    'frequency'    => 'monthly',
    'enabled'      => true,
    'next_run_at'  => now(),
]);
```

Kinetix puts `kinetix:report-schedules:dispatch-due` (every minute) and
`kinetix:report-runs:prune` (daily) on your app's scheduler while the module is
on; your server only needs to run `schedule:run` (see
[Scheduled maintenance](/scheduling)).

Each due schedule is claimed first, so two servers never send the same firing
twice. It then creates a new `ReportRun`, advances `next_run_at` per its
frequency, and (for `once`) disables itself after firing. A schedule whose
creator may no longer run the report (its `authorize()` says no) is skipped
with a warning in the log, and still advances.

---

## 5. Pruning old runs

```bash
php artisan kinetix:report-runs:prune {--days=}
```

Deletes the generated file + row for completed runs past `expires_at`, and
the row alone for failed/cancelled runs older than `retention_days`. Add it to
your scheduler alongside the dispatch command.

## Rate limit

`reports_center.launch_throttle` limits launching, retrying and "run now" (one shared counter) per user, as `"attempts,minutes"` (default
`'10,1'`); `false` turns it off. Over the limit the endpoint answers
`429` with `{"message": "<translated>", "code": "throttled", "retry_after": N}`
and the `Retry-After` header. The limit is read on every request, so it
also applies to cached routes.
