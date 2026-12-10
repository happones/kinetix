# Scheduled Reports

Email an [Exporter](/import-export)'s output **on a schedule**. Define reports in
code, run `kinetix:reports:send` from your scheduler, and each due report builds
its export file (CSV / XLSX / PDF) and mails it to the recipients as an
attachment.

---

## 1. Define reports

Register reports in a service provider's `boot()` (they reference an existing
Exporter class):

```php
use Happones\Kinetix\Reports\KinetixReports;
use Happones\Kinetix\Reports\ScheduledReport;
use App\Kinetix\Exporters\OrdersExporter;

KinetixReports::register(
    ScheduledReport::make('daily-orders')
        ->exporter(OrdersExporter::class)
        ->frequency('daily')                 // daily | weekly | monthly | any label
        ->to(['ops@acme.com', 'cfo@acme.com'])
        ->subject('Daily orders report')
        ->parameters(['status' => 'paid']),  // reach these in the Exporter via parameter()
);
```

| Method            | Effect |
| ----------------- | ------ |
| `exporter(class)` | The Exporter whose output is sent (its `format()` decides CSV/XLSX/PDF) |
| `frequency(str)`  | The cadence label this report fires on (default `daily`) |
| `to(array\|string)` | Recipient email(s) |
| `subject(str)`    | Email subject (defaults to the key's headline) |
| `parameters([])`  | Runtime parameters passed to the Exporter |
| `enabled(bool)`   | Toggle the report off without removing it |

---

## 2. Schedule the command

`kinetix:reports:send` runs the due reports, filtered by `--frequency`. While the
module is on, Kinetix puts one entry per built-in cadence on your scheduler (see
[Scheduled maintenance](/scheduling)), at `kinetix.schedule.reports_at`
(`KINETIX_SCHEDULE_REPORTS_AT`, default `06:00`, in the app's timezone):

| Entry | When |
|---|---|
| `kinetix:reports:send --frequency=daily` | every day |
| `kinetix:reports:send --frequency=weekly` | Mondays |
| `kinetix:reports:send --frequency=monthly` | the 1st of the month |

A report with a custom frequency label needs your own entry:

```php
// routes/console.php
use Illuminate\Support\Facades\Schedule;

Schedule::command('kinetix:reports:send --frequency=quarterly')->quarterlyOn(1, '06:00');
```

To send a built-in cadence at another time, schedule it yourself: Kinetix's entry
for the same `--frequency` then skips itself. An entry of yours without
`--frequency` sends every enabled report, so all three of Kinetix's skip.

Run one on demand (any frequency, ignores the enabled filter target by key):

```bash
php artisan kinetix:reports:send daily-orders
```

---

## How it works

For each due report the runner instantiates the Exporter (with the report's
parameters), streams its rows to a temp file via the same `FileWriter` used by
on-demand exports (headings + chunked records + an optional summary row), then
sends a `ScheduledReportMail` with the file attached to every recipient and
cleans up the temp file. Reports with no recipients are skipped.
The email's short note is sent inside your app's mail layout, like
[mail templates](/mail-templates#sending-from-your-app) (`kinetix.mail.layout`).

Enable the feature in config:

```php
'reports' => ['enabled' => env('KINETIX_REPORTS_ENABLED', false)],
```

::: tip Queue it
The mailable uses `Queueable`, so configuring a queue connection means the
generated reports are sent off the scheduler tick.
:::
