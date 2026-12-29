---
name: kinetix-webhooks
description: "Outbound webhooks: customers subscribe endpoints to platform events; signed, queued, retried, SSRF-guarded delivery with a logged dashboard. Activates when declaring/firing webhook events, managing endpoints, or verifying signatures."
license: MIT
metadata:
  author: happones
---

# Kinetix Webhooks Development

## When to Apply

Activate this skill when:
- Declaring subscribable events (`KinetixWebhooks::events`) or firing them
  (`KinetixWebhooks::fire`).
- Mounting `<KinetixWebhookManager>` / using `useKinetixWebhooks`.
- Working on signing, SSRF validation, retries, or delivery logs.

## Integration logs viewer

`<KinetixIntegrationLogs>` (`only` or `feeds`: `webhooks`, `api`, `channels`) lists webhook deliveries (payload, response, endpoint, redeliver) and — when `kinetix.api_logs.enabled` — API requests logged by the `kinetix.api-log` middleware (attach it to the host's API group; row written in terminate(), bodies opt-in + redacted + capped). Feeds: `GET {prefix}/webhooks/logs` (`webhooks.manage`) and `GET {prefix}/api-logs` (`viewKinetixApiLogs`, local-only until the host sets `api_logs.authorize` or defines the gate). Webhook logging is automatic with the module (both drivers; table ships in kinetix-webhooks-migrations) — knobs: `webhooks.log_payloads` (default true) and `webhooks.response_limit` (default 1000). Kinetix schedules `kinetix:webhooks:prune` / `kinetix:api-logs:prune` daily while their module is on (`kinetix.schedule.enabled`; the host's cron runs `schedule:run`). Docs: `docs/integration-logs.md`.

`layout="split"` shows the open log beside the list; `?log=api-9` / `?log=webhooks-1` names it (`logParam`). Feed filters: `result`, `search`, `status` (`404`/`4xx`), `from`/`to` (ISO instants), `endpoint` (webhooks), `method`/`token` (API); a malformed one is a 422. One log: `GET {prefix}/webhooks/logs/{log}`, `GET {prefix}/api-logs/{log}`. Numbers: `GET {prefix}/webhooks/logs/metrics`, `GET {prefix}/api-logs/metrics` (`?range=hour|day|week|month`: total, failed, medianMs, p95Ms, points; same gate and team; 503 past 5 s). Redelivering a log without a stored payload is a 422.

For a whole developers page (overview of failures, tokens, webhooks, logs) mount `<KinetixDevelopers />`: tabs follow the enabled modules and the user's abilities (`GET {prefix}/developers`); props `sections`, `sectionParam`, `logParam`, `referenceUrl`. Docs: `docs/developers.md`.

## Documentation

For full details, reference `docs/webhooks.md` (published at https://happones.github.io/kinetix/webhooks).

## Configuration

```bash
php artisan vendor:publish --tag=kinetix-webhooks-migrations
php artisan migrate
```

```php
'webhooks' => [
    'enabled'        => env('KINETIX_WEBHOOKS_ENABLED', false),
    'driver'         => env('KINETIX_WEBHOOKS_DRIVER', 'auto'), // auto | spatie | native
    'teams'          => env('KINETIX_WEBHOOKS_TEAMS'), // null = inherit kinetix.teams
    'unresolved_team' => 'skip', // 'skip' | 'platform': fire() with no team (teams on)
    'allow_private'  => env('KINETIX_WEBHOOKS_ALLOW_PRIVATE', false), // dev/testing only
    'timeout'        => env('KINETIX_WEBHOOKS_TIMEOUT', 10),
    'tries'          => env('KINETIX_WEBHOOKS_TRIES', 3),
    'retention_days' => env('KINETIX_WEBHOOKS_RETENTION_DAYS', 30),
    'header_prefix'  => env('KINETIX_WEBHOOKS_HEADER_PREFIX', 'X-Kinetix'), // -Event, -Signature, -Delivery, -Test
    'catcher_url'    => env('KINETIX_WEBHOOKS_CATCHER_URL', 'https://webhookcatcher.com'), // recommended on the screen; null hides it
    'test'           => ['event' => 'webhook.test', 'payload' => null], // array | callback (endpoint, event) | null
],
```

Deliveries are queued — run a worker.

---

## Backend Usage

```php
use Happones\Kinetix\Webhooks\KinetixWebhooks;

KinetixWebhooks::events(['order.created' => 'Order created']); // provider boot
KinetixWebhooks::fire('order.created', ['id' => $order->id]);  // domain code
if ($order->team_id !== null) {                                  // jobs, console
    KinetixWebhooks::fireFor($order->team_id, 'order.created', [...]);
}
```

- Only **registered** events fire; firing queues a signed delivery to each active,
  subscribed endpoint in the current team scope. With teams on, `fire()` with no
  resolvable team (queued job, console, scheduler) FAILS CLOSED: nothing is
  delivered and `Log::warning` records the event name only
  (`webhooks.unresolved_team` = `'skip'` default | `'platform'`, the old
  behaviour). Use `fireFor($team, ...)` there; the auth user's `currentTeam` outside a routed request is NOT used; `fireFor(null, ...)` is the
  explicit platform path. A Model passed to `fireFor` is the team; beware
  `fireFor($record->team_id, ...)` on a nullable column (null = platform).
- **Test data**: `events(['order.created' => ['label' => '...', 'example' => [...]]])` (array or closure given the endpoint) lets customers send that event as a test (`POST {endpoint}/test` with `event`; 422 without an example). Made-up values only. Tests carry `X-Kinetix-Test: 1` (kept on redelivery). To send to one endpoint use `WebhookDispatcher::send()`, never `DispatchWebhookJob` directly: it picks the driver, so the signature matches the real events.
- **Header names** follow `webhooks.header_prefix`; changing it breaks receivers already checking signatures.
- **Signing**: `X-Kinetix-Signature: hmac_sha256(rawBody, secret)`, `X-Kinetix-Event`.
- **Deliveries**: every attempt carries the same `X-Kinetix-Delivery` id (both drivers); `kinetix_webhook_logs` keeps it with `duration_ms` once the tag's newest migration ran (`kinetix:doctor` warns until then). `logs?group=delivery` = latest attempt per delivery; `logs/{log}/attempts` = all of them. A redelivery is a new delivery.
  Body = `{"event": "...", "data": {...}}`. Secret shown once (create/rotate).
- **SSRF** (`WebhookUrlGuard::target()`): rejects non-HTTP(S) + any A/AAAA
  address in a special-use range (private, loopback, link-local, CGNAT
  `100.64/10`, IPv4-mapped IPv6, ULA, documentation…), at save time and before
  each delivery. Names resolve through the container-bound `HostResolver`
  (swap it in tests). Deliveries go through `Support\OutboundHttp`: pinned to the
  validated IP (CURLOPT_RESOLVE), no redirects unless `follow_redirects` > 0
  (each hop re-validated). The spatie driver dispatches `KinetixCallWebhookJob`
  (re-validates when it runs, pins, never redirects) — the extension point:
  a host `webhook-server.webhook_job` must EXTEND it (other classes are
  replaced) and keep `parent::getClient()` (v3) / `parent::requestOptions()`
  (v4: it sends through Laravel's HTTP client, never `getClient()`). `test` + `redeliver` are
  throttled (`test_throttle`, `6,1`). Never call `Http::post($customerUrl)`
  directly — use `OutboundHttp::send()`. `allow_private=true` permits local hosts.
- **Driver** (`WebhookDispatcher::usesWebhookServer()`): `auto` uses
  `spatie/laravel-webhook-server` when installed (its retries/backoff), else the
  native job. With spatie, deliveries are logged via a listener on its
  `WebhookCallSucceeded/Failed` events (correlated by `meta`), the signature uses
  spatie's `Signature` header, and retries/timeout come from spatie's config.
- **Retries** (native driver) via the queue (`tries`/backoff); every attempt
  logged. Prune with `kinetix:webhooks:prune`.
- Endpoints (gated `webhooks.manage`): `GET/POST {prefix}/webhooks`,
  `PUT/DELETE {prefix}/webhooks/{endpoint}`, `{endpoint}/rotate`, `{endpoint}/test`,
  `{endpoint}/logs`, `logs/{log}/redeliver`.

---

## Frontend Usage

```vue
<KinetixCan permission="webhooks.manage">
  <KinetixWebhookManager />
</KinetixCan>
```

Register/edit endpoints (events picked via `KinetixCheckbox`), rotate secret, send
a test, inspect logs. `useKinetixWebhooks()` for a custom UI.

## Testing tip

Point an endpoint at a request catcher like **webhookcatcher.com** (or
webhook.site) to inspect headers/signature/payload; for a local catcher set
`KINETIX_WEBHOOKS_ALLOW_PRIVATE=true`.

## UUID / ULID Host Models

This feature's migration builds `team_id` with
`Happones\Kinetix\Support\HostKeys`, which types each column after YOUR model
at migrate time from its primary key (`HasUlids` -> ulid, `HasUuids` -> uuid, string `$keyType` ->
string, else bigint). Pin `kinetix.key_types.user|team` when detection cannot
see the setup; morph ids follow `kinetix.key_types.morph` (default bigint) —
set it when the referenced models use UUIDs/ULIDs. Apps migrated on an older
Kinetix have bigint columns on disk and need their own ALTER migration. Full
recipe: the `kinetix-boost` skill, section "UUID / ULID Host Models".

## Secrets at rest

`WebhookEndpoint::$secret` is encrypted (`EncryptedWithPlaintextFallback`;
plaintext rows still read). Upgrade: publish `kinetix-webhooks-migrations`,
migrate (000051 widens the column), then
`php artisan kinetix:webhooks:encrypt-secrets`. `kinetix:doctor` reports
plaintext, narrow-column and undecryptable secrets.
