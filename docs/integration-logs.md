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
| `GET` | `{prefix}/webhooks/logs` | All endpoints — `?result=success\|failed`, `?search=` (event / endpoint name), `?endpoint=` (id), and the [filters](#filters) |
| `GET` | `{prefix}/webhooks/logs/{log}` | One delivery |
| `GET` | `{prefix}/webhooks/{endpoint}/logs` | One endpoint's deliveries |
| `POST` | `{prefix}/webhooks/logs/{log}/redeliver` | Re-dispatch a delivery; 422 when its payload wasn't stored |

Each entry includes the **payload**, the **response body**, and the endpoint's
name/URL — everything the detail modal shows. Logging is automatic with the
module (no extra config); tune it with `kinetix.webhooks.log_payloads`
(default `true` — disable for sensitive payloads) and
`kinetix.webhooks.response_limit` (stored response cap, default 1000 chars).
Retention: `kinetix:webhooks:prune` (config `kinetix.webhooks.retention_days`).

---

## 2. API request logs

Opt-in module for logging requests to your token-authenticated API:

```php
// config/kinetix.php
'api_logs' => [
    'enabled'           => true,
    'log_user_agent'    => true,   // the client: an SDK, a CLI and its version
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

::: tip Upgrading: the client column
Since 0.324 the tag also ships the `user_agent` column. Publish it again and
migrate. Until then requests keep being logged without their client, and
`kinetix:doctor` warns about it.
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
in the path, the token name and the client, `?method=` and `?token=` (its id),
and the [filters](#filters)) is gated by **`viewKinetixApiLogs`**, like
`GET {prefix}/api-logs/{log}`, which reads one request.

### Filters

Both feeds also take `?status=` (`404`, or a class such as `4xx`) and `?from=` /
`?to=` (ISO 8601 instants). A malformed filter is a 422. Every filter applies
inside the current team's logs.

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
| `only` | `null` | `webhooks` or `api`: a single feed |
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
a non-JSON response is stored as it is (truncated). The only header logged is
`User-Agent`.
