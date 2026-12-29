# Integration Logs

A SaaS back-office needs answers when an integration misbehaves: *what did we
send that webhook endpoint, what did it reply, and what is that API token
actually calling?* Kinetix ships both halves — an **API request logger**
(middleware + store) and a unified **viewer component** that also surfaces the
webhook delivery log.

<Screenshot name="integration-logs" alt="Integration logs — webhook deliveries tab" />

---

## 1. Webhook delivery logs

The [Webhooks module](/webhooks) already records every delivery attempt
(event, payload, response, status, attempt) in `kinetix_webhook_logs`. These
endpoints expose it, all gated by `webhooks.manage` and scoped to the active
team's endpoints:

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `{prefix}/webhooks/logs` | All endpoints — `?result=success\|failed`, `?search=` (event / endpoint name), `?endpoint=` (id), and the [filters](#filters). `?group=delivery` keeps the latest attempt of each delivery |
| `GET` | `{prefix}/webhooks/logs/{log}` | One attempt |
| `GET` | `{prefix}/webhooks/logs/{log}/attempts` | Every attempt of its delivery, oldest first (up to 50) |
| `GET` | `{prefix}/webhooks/{endpoint}/logs` | One endpoint's deliveries |
| `POST` | `{prefix}/webhooks/logs/{log}/redeliver` | Re-dispatch a delivery; 422 when its payload wasn't stored |

Each entry includes the **payload**, the **response body**, and the endpoint's
name/URL — everything the detail modal shows. Logging is automatic with the
module (no extra config); tune it with `kinetix.webhooks.log_payloads`
(default `true` — disable for sensitive payloads) and
`kinetix.webhooks.response_limit` (stored response cap, default 1000 chars).
Retention: `kinetix:webhooks:prune` (config `kinetix.webhooks.retention_days`).

### Deliveries and their retries

The log keeps one row per **attempt**. Attempts of one delivery share a
`delivery_id`, which the endpoint also gets in the `X-Kinetix-Delivery` header,
and each keeps how long the endpoint took to answer (`duration_ms`). The viewer
lists one row per delivery, its latest attempt, so a delivery that failed and
then arrived isn't counted as a failure; its detail lists every attempt.
Redelivering starts a new delivery, with an id of its own.

::: tip Upgrading: the delivery columns
Since 0.332 the `kinetix-webhooks-migrations` tag also ships these two columns.
Publish it again and migrate. Until then deliveries keep being sent and logged,
one row per attempt, and `kinetix:doctor` warns about it. Attempts logged before
the migration stay on rows of their own.
:::

---

## 2. API request logs

Opt-in module for logging requests to your token-authenticated API:

```php
// config/kinetix.php
'api_logs' => [
    'enabled'           => true,
    'log_user_agent'    => true,   // the client: an SDK, a CLI and its version
    'request_id_header' => 'X-Request-Id', // null = no id
    'log_headers'       => ['accept', 'content-type', 'origin'],
    'log_query'         => false,  // opt-in, redacted + size-capped
    'log_request_body'  => false,  // opt-in, redacted + size-capped
    'log_response_body' => false,
    'body_limit'        => 10240,  // bytes
    'retention_days'    => 30,
    'redact'            => ['password', 'secret', 'token', /* … */],
],
```

```bash
php artisan vendor:publish --tag=kinetix-api-logs-migrations
php artisan migrate
```

::: tip Upgrading: columns added later
The tag also ships the `user_agent` column (since 0.324) and the request's id,
query and headers (since 0.332). Publish it again and migrate. Until then
requests keep being logged without them, and `kinetix:doctor` warns about it.
:::

::: tip Upgrading: the listing index
The tag also ships an index on `kinetix_api_logs` `(team_id, created_at)`, which the logs viewer reads newest-first on every
page. If you published the tag before 0.277, publish it again and migrate:
`kinetix:upgrade` lists the new file and `kinetix:doctor` warns while the
index is missing. The migration is idempotent, skips an equivalent index you
already have (same leading columns, in order), and is a plain `CREATE INDEX`:
on a very large table, run it in a maintenance window.
:::

Attach the middleware to your API group — the row is written in `terminate()`
(after the response is sent), so logging adds **no request latency**:

```php
Route::middleware(['auth:sanctum', 'kinetix.api-log'])
    ->prefix('api/v1')
    ->group(function () { /* … */ });
```

Each row records the method, path, status, **duration (ms)**, ip, the client's
**`User-Agent`** (cut to 512 characters), the Sanctum **token id/name** (via
`currentAccessToken()`), and — only when enabled — the
request body (sensitive keys replaced with `[redacted]`, oversized payloads
stored as a truncation marker) and the response body (truncated at
`body_limit`).

The feed (`GET {prefix}/api-logs`, filters `?result=` / `?search=`, which looks
in the path, the token name, the client and the request id, `?method=` and `?token=` (its id),
and the [filters](#filters)) is gated by **`viewKinetixApiLogs`**, like
`GET {prefix}/api-logs/{log}`, which reads one request.

### Filters

Both feeds also take `?status=` (`404`, or a class such as `4xx`) and `?from=` /
`?to=` (ISO 8601 instants). A malformed filter is a 422. Every filter applies
inside the current team's logs.

### Request id, query and headers

- **Id:** every logged request gets one, sent back in the `X-Request-Id` header.
  Ask an integrator for it and search the log for that call. An id your app
  already put on the response is kept, else a well-formed one the request came
  with (a proxy's: up to 64 letters, digits, `.`, `_`, `:` or `-`), else Kinetix
  makes a UUID. A client can send its own, so an id isn't proof of anything and
  may repeat. Rename the header with `request_id_header`, or set it to `null`.
  A browser client on another origin reads it only if your CORS config exposes
  it (`exposed_headers`).
- **Headers:** only the ones listed in `log_headers`. One whose name looks like
  a secret (`Authorization`, `Cookie`, `X-Api-Key`…) is stored as `[redacted]`
  even when you list it.
- **Query string:** off by default, because it can hold personal data. Turn it on
  with `log_query` (`KINETIX_API_LOGS_QUERY=true`).

### Numbers over a period

`GET {prefix}/api-logs/metrics` and `GET {prefix}/webhooks/logs/metrics` measure
their feed, behind the same gate and for the current team, over
`?range=hour|day|week|month` ending now (default `day`):

```json
{
    "range": "day",
    "from": "2026-12-27T12:30:00+00:00",
    "to": "2026-12-28T12:30:00+00:00",
    "total": 4210,
    "failed": 37,
    "medianMs": 41,
    "p95Ms": 318,
    "points": [{ "at": "2026-12-27T12:30:00+00:00", "total": 160, "failed": 2 }]
}
```

A delivery is counted once, by its latest attempt. An API request failed when
its status is 400 or above. `points` holds 12, 24, 28 or 30 bars, empty ones
included. The durations are `null` when none was kept, as in webhooks before
their [delivery columns](#deliveries-and-their-retries) are migrated. Only what
`retention_days` still holds is counted.

The numbers are read from the log each time. The API log's newest migration adds
an index that holds all they need (it replaces the listing index of 0.277): run
it, since without it MySQL and MariaDB fetch every row of the period. With teams
off the index helps less: the period is found by date and its rows are fetched. On MySQL, MariaDB and PostgreSQL a
read that takes over 5 seconds is cancelled and the answer is a 503; the
developers screen then shows its list of failures without the numbers.

### Which clients call your API

Give your own clients a `User-Agent` with their version (`Acme-CLI/2.1.0`),
and the log tells them apart from a script or an automation tool. To see which
versions are still in use before you drop one:

```php
use Happones\Kinetix\Api\ApiLog;

ApiLog::query()
    ->where('user_agent', 'like', 'Acme-CLI/%')
    ->where('created_at', '>=', now()->subDays(30))
    ->selectRaw('user_agent, count(*) as calls, max(created_at) as last_call')
    ->groupBy('user_agent')
    ->orderByDesc('calls')
    ->get();
```

That counts every team's calls, for a platform screen. Add `->forCurrentTeam()`
on a screen a team sees. The window can't be longer than `retention_days`.

A client can send any `User-Agent` it likes, so use it for statistics, never to
decide what a request may do. Set `log_user_agent` to `false`
(`KINETIX_API_LOGS_USER_AGENT=false`) to stop storing it; rows already stored
keep it until they are pruned.

### Who may open it

`viewKinetixApiLogs` decides who may read the feed. Until your app decides, Kinetix
answers it **only in the `local` environment**: in production every request
gets a 403, and `kinetix:doctor` reports it (a warning in local, an error
anywhere else). Decide in one place, in config:

```php
// config/kinetix.php
'api_logs' => [
    // A permission, asked in the current team…
    'authorize' => 'api-logs.view',
    // …or a callback, ($user): bool.
    // 'authorize' => [App\Kinetix\Access::class, 'apiLogs'],
],
```

or define the ability yourself, which always wins over `authorize`:

```php
Gate::define('viewKinetixApiLogs', fn ($user) => $user->isAdmin());
```

Kinetix schedules `kinetix:api-logs:prune` daily while the module is on, which
keeps `retention_days` (see [Scheduled maintenance](/scheduling)).

### Multi-tenant

With `kinetix.teams` on, each row is attributed to the caller's team and the
feed is scoped **strictly** — logs carry paths, token names and optionally
bodies, so there is no shared pool here: unlike mail templates, a `NULL`
`team_id` means *unattributed*, not *visible to everyone*.

The tenant is resolved from a team segment when your API route has one
(`api/v1/{current_team}/…`), otherwise from the **token holder's**
`currentTeam` — which is what a typical token-authenticated route resolves to,
since it has no session and no segment.

```bash
php artisan vendor:publish --tag=kinetix-api-logs-migrations --force
php artisan migrate
```

Additive and idempotent. Rows written **before** the migration keep `team_id`
NULL and therefore stop appearing inside a team's viewer — deliberately, since
there is no way to know which tenant they belonged to. They age out with the
retention prune. Single-tenant apps are unaffected: Kinetix omits the column
entirely when the module isn't team-scoped, and the scope is a no-op.

---

## 3. The viewer component

```vue
<script setup lang="ts">
import KinetixIntegrationLogs from '@/components/kinetix/KinetixIntegrationLogs.vue';
</script>

<template>
    <!-- Both feeds, tabbed -->
    <KinetixIntegrationLogs />

    <!-- Or a single feed -->
    <KinetixIntegrationLogs only="api" />

    <!-- The list with the open log beside it -->
    <KinetixIntegrationLogs layout="split" />
</template>
```

<Screenshot name="integration-logs-split" alt="API requests with the open one beside the list" />

| Prop | Default | |
|---|---|---|
| `only` | `null` | `webhooks`, `api` or `channels`: a single feed |
| `feeds` | `['webhooks', 'api']` | The feeds to offer, in order. Add `channels` for the [calls providers make](/channels#a-log-of-what-providers-send) to messaging lines, once that log is on |
| `layout` | `modal` | `split` shows the open log beside the list from 1024px up, and in a modal below |
| `logParam` | `log` | The query param that names the open log (`?log=api-9`), so it can be shared; `false` turns it off |
| `initialLog` | `null` | A log (`api-9`) or a feed (`api`) to open first |

To put it next to the tokens and the webhooks, use the
[developers screen](/developers).

- **Tabs**: Webhook deliveries · API requests (hide one with `only`).
- **Filters**: success/failed band + debounced search; behind the *Filters*
  button, status, period, method and token (API) or endpoint (webhooks). Pick a
  token with *Only this token* in a request's detail. Paginated (15/page).
- **Detail modal**: pretty-printed payload/request body, the response, status,
  attempt/duration, the client of an API request — and one-click **redeliver** for webhook entries (off when
  `log_payloads` didn't store the payload). Bodies have a copy button.
- **Times** show with seconds in the reader's zone
  (`kinetix.formats.display_timezone`, shared as
  `kinetix_config.display_timezone`, else the browser's) and Kinetix's
  locale, like the rest of the page. `useKinetixLogTime()` from
  `@/composables/kinetixLogFormat` formats them the same way on your own
  pages.
- **Texts** can be [changed](/wording) with the `labels` prop or in the whole
  app.

Each feed enforces its own gate server-side (`webhooks.manage` /
`viewKinetixApiLogs`); mount the component behind the same check for a clean
denied state.

## Redaction

Request bodies and JSON response bodies are redacted at any depth (lists
too) BEFORE they are cut to `body_limit`: the value of every key that
contains `password`, `passwd`, `passphrase`, `secret`, `token`,
`authorization`, `cookie`, `credential`, `signature`, `private_key`,
`api_key`, `apikey` or `access_key`, or has a segment `key`, `keys`, `pin`,
`otp`, `ssn`, `cvv`, `cvc`, `pwd`, `bearer`, `jwt` or `auth` (`apiKey`,
`x-api-key`, `idempotency_key`, `x-auth`, `user_pwd` match; `keyword`,
`monkey`, `author`, `passport`, `compass` don't), becomes `[redacted]`. `api_logs.redact` adds substrings to that
rule. Some non-secret keys (`token_count`, `key_results`) are redacted too.

A JSON response over 1 MiB is stored as `[omitted: too large to redact]`;
a non-JSON response is stored as it is (truncated). The same rule covers the
query string and the headers in `log_headers`.
