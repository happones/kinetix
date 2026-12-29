# Webhooks

Kinetix Webhooks lets your customers subscribe their own endpoints to platform
events. You declare the subscribable events and `fire()` them; Kinetix delivers a
**signed** (HMAC), **queued**, **retried** and **logged** request to every active
subscriber — and validates customer URLs against **SSRF**.

---

## Installation

```bash
php artisan vendor:publish --tag=kinetix-webhooks-migrations
php artisan migrate
```

::: tip Upgrading: the listing index
The tag also ships an index on `kinetix_webhook_logs` `(webhook_endpoint_id, created_at)`, which an endpoint's delivery log reads newest-first on every
page. If you published the tag before 0.277, publish it again and migrate:
`kinetix:upgrade` lists the new file and `kinetix:doctor` warns while the
index is missing. The migration is idempotent, skips an equivalent index you
already have (same leading columns, in order), and is a plain `CREATE INDEX`:
on a very large table, run it in a maintenance window.
:::

```php
'webhooks' => [
    'enabled'        => env('KINETIX_WEBHOOKS_ENABLED', false),
    // auto = spatie/laravel-webhook-server when installed, else the native job.
    'driver'         => env('KINETIX_WEBHOOKS_DRIVER', 'auto'),
    'teams'          => env('KINETIX_WEBHOOKS_TEAMS'), // null = inherit kinetix.teams
    // With teams on, fire() with no resolvable team: 'skip' (log, deliver nothing) | 'platform'.
    'unresolved_team' => 'skip',
    // Permit private/loopback URLs — dev/testing only (SSRF risk in production).
    'allow_private'  => env('KINETIX_WEBHOOKS_ALLOW_PRIVATE', false),
    'timeout'        => env('KINETIX_WEBHOOKS_TIMEOUT', 10),
    'tries'          => env('KINETIX_WEBHOOKS_TRIES', 3),
    'retention_days' => env('KINETIX_WEBHOOKS_RETENTION_DAYS', 30),
    // Redirects a native delivery may follow (0 = none), each one re-checked.
    'follow_redirects' => 0,
    // Rate limit of "send test" and "redeliver", "attempts,minutes" per user.
    'test_throttle'    => '6,1',
    // Names the headers: X-Kinetix-Event, -Signature, -Delivery, -Test.
    'header_prefix'    => env('KINETIX_WEBHOOKS_HEADER_PREFIX', 'X-Kinetix'),
    // What "send test" sends. payload: array | callback (endpoint, event) | null.
    'test'             => ['event' => 'webhook.test', 'payload' => null],
    // The service the screen recommends to try webhooks with; null = none.
    'catcher_url'      => env('KINETIX_WEBHOOKS_CATCHER_URL', 'https://webhookcatcher.com'),
],
```

Deliveries run on the queue — make sure a worker is running.

---

## 1. Declaring & firing events

Declare the subscribable events in a service provider, then fire them from your
domain code:

```php
use Happones\Kinetix\Webhooks\KinetixWebhooks;
use Happones\Kinetix\Webhooks\WebhookEndpoint;

// Provider boot()
KinetixWebhooks::events([
    'order.created' => 'Order created',
    'order.shipped' => 'Order shipped',
]);

// Anywhere in your app
KinetixWebhooks::fire('order.created', ['id' => $order->id, 'total' => $order->total]);
```

Only **registered** events can be subscribed to or fired. Firing queues a signed
delivery to each active endpoint subscribed to that event (in the current team
scope).

### Examples for testing

Give an event an example and your customers can test it with realistic data: the
**Test** button becomes a menu with the examples of the events the endpoint
receives.

```php
KinetixWebhooks::events([
    'order.created' => [
        'label'   => 'Order created',
        'example' => ['id' => 1042, 'total' => 99.5],
    ],
    'order.shipped' => [
        'label'   => 'Order shipped',
        // Or built for the endpoint: $endpoint->team_id is its team.
        'example' => fn (WebhookEndpoint $endpoint) => ['id' => 1042, 'carrier' => 'DHL'],
    ],
    'order.paid' => 'Order paid', // no example
]);
```

The example is sent as `data`. It goes to the customer's system, so use made-up
values, never a real record.

### Firing outside a team's request

`fire()` reads the team from the routed request (the `{current_team}` segment,
or the user's team on that route). Inside a team's request, a model event
resolves it too. With teams on, a `fire()` that resolves no team (a queued job,
a console command, the scheduler) **fails closed**: a user a queue worker still
has authenticated is not taken as evidence of the team: nothing is delivered and a warning with the event name (never
the payload) is logged. Name the team with `fireFor()`: a team model or key, or
`null` for the platform's endpoints:

```php
// From a job or command: the order's team, guarded against a missing one.
if ($order->team_id !== null) {
    KinetixWebhooks::fireFor($order->team_id, 'order.created', ['id' => $order->id]);
}
```

From a job, the scheduler or a console command, fire with `fireFor($team, ...)`
(the team model or its key, guarded against a null key). A single `fire()` there
is skipped and logged once per call, so a job that fires per row should use
`fireFor()`.

- `fireFor(null, ...)` is the explicit path to the platform's endpoints (those
  with no team): a tenant's event never reaches them unless you ask for it.
- A `Model` passed to `fireFor()` is taken as the team. Passing
  `$record->team_id` on a nullable column hands over `null` for a record with no
  team, and that record's payload reaches the platform's endpoints: check the
  value first.
- `webhooks.unresolved_team` (`'skip'` by default) set to `'platform'` restores
  the behaviour before 0.288, where an unresolved `fire()` reached the platform's
  endpoints.

With webhooks not team-scoped, every endpoint belongs to the platform and the
team is ignored.

---

## 2. The customer dashboard

Mount `<KinetixWebhookManager>` behind the `webhooks.manage` ability — customers
register endpoints, pick events, rotate the secret, send a test event and inspect
delivery logs:

```vue
<script setup lang="ts">
import KinetixCan from '@/components/kinetix/KinetixCan.vue'
import KinetixWebhookManager from '@/components/kinetix/KinetixWebhookManager.vue'
</script>

<template>
  <KinetixCan permission="webhooks.manage">
    <KinetixWebhookManager />
  </KinetixCan>
</template>
```

<Screenshot name="webhook-manager" alt="Webhook management dashboard" />

The **signing secret is shown exactly once** (on create and rotate) and never
returned again.

Its texts can be [changed](/wording) with the `labels` prop or in the whole app.

---

## 3. Verifying signatures (customer side)

With the native driver, each delivery carries `X-Kinetix-Event` and an
`X-Kinetix-Signature` — `hash_hmac('sha256', rawBody, secret)`. The receiver
verifies it ([with the spatie driver](#_7-delivery-driver) the signature header
is another one):

```php
$expected = hash_hmac('sha256', $request->getContent(), $endpointSecret);

abort_unless(hash_equals($expected, $request->header('X-Kinetix-Signature')), 403);
```

The body is `{"event": "...", "data": { ... }}`.

### Your own header names

`header_prefix` names the headers after your app: with `X-Acme` they are
`X-Acme-Event`, `X-Acme-Signature`, `X-Acme-Delivery` and `X-Acme-Test`. It is
one prefix for the whole app, of letters, digits and hyphens; `kinetix:doctor`
warns about one that can't name a header, and `X-Kinetix` is used.

::: warning
Your customers' code reads these headers by name. Once webhooks are in use, a
new prefix breaks their signature check until they change it: tell them first.
:::

---

## 4. Security & reliability

- **SSRF protection**: customer URLs are validated (`WebhookUrlGuard`) at save time
  **and** again before each delivery — non-HTTP(S) schemes and hosts with any
  address (every A **and** AAAA record) in a private, loopback, link-local,
  carrier-grade NAT (`100.64.0.0/10`), documentation, benchmarking, multicast
  or reserved range are rejected, IPv4-mapped IPv6 (`::ffff:127.0.0.1`)
  included. That covers cloud metadata endpoints (`169.254.169.254`,
  `100.100.100.200`). Set `allow_private = true` only locally.
- **No DNS rebinding**: the connection is pinned to the address that was
  validated (curl's `CURLOPT_RESOLVE`), so the name can't resolve elsewhere
  between the check and the request. A host name can't be pinned without
  ext-curl, so without it such deliveries are refused.
- **Redirects are not followed** (a `302` is logged as the answer). Set
  `follow_redirects` above 0 to follow up to that many: each `Location` is
  validated and pinned again; `307`/`308` keep the method and body,
  `301`/`302`/`303` continue as a `GET`. A refused hop is logged as blocked and
  not retried.
- **On-demand deliveries are throttled**: "send test" and "redeliver" share
  `test_throttle` (6 a minute per user by default; `false` turns it off). Beyond
  it they answer a translated `429` (`{message, code: "throttled",
  retry_after}` and `Retry-After`).
- **Behind an HTTP(S) proxy** (`HTTP_PROXY`/`HTTPS_PROXY`) the proxy makes the
  connection, so the pin doesn't apply: filtering egress is the proxy's job.
- **Delivery id**: every attempt carries the same `X-Kinetix-Delivery` header with
  both drivers, so a receiver can ignore a retry of an event it already
  processed. A redelivery has a new one.
- **Retries**: failed deliveries (non-2xx or transport error) retry on the queue
  with backoff (`tries`, default 3). Every attempt is logged.
- **Retention**: Kinetix schedules `kinetix:webhooks:prune` daily while the
  module is on, so `kinetix_webhook_logs` keeps `retention_days` (see
  [Scheduled maintenance](/scheduling)).

### The delivery log

**No extra setup**: logging is always on with the module, for both delivery
drivers (native job and spatie's webhook-server, which is bridged per attempt).
The `kinetix_webhook_logs` table ships inside the same
`kinetix-webhooks-migrations` publish tag. Each entry records the event, the
sent payload, the response body, status code, success flag and attempt number —
browse them per endpoint in the dashboard or across endpoints with
[`<KinetixIntegrationLogs>`](/integration-logs).

Two knobs (both optional):

```php
'webhooks' => [
    'log_payloads'   => true,   // store the sent payload with each entry
    'response_limit' => 1000,   // max stored response-body characters
],
```

Set `log_payloads = false` when your events carry sensitive data — entries then
keep everything except the payload (redelivery from old entries won't be
possible without it).

---

## 5. Testing your webhooks

Point an endpoint at a request-catching service to watch deliveries land in real
time — [**webhookcatcher.com**](https://webhookcatcher.com) gives you a throwaway
URL and shows the headers, signature and payload of every request, which is ideal
for verifying your signature check. ([webhook.site](https://webhook.site) is a
common alternative.)

Create an endpoint with that URL, hit **Test** in the dashboard (or call
`KinetixWebhooks::fire(...)`), and inspect the captured request. For a **local**
catcher, set `KINETIX_WEBHOOKS_ALLOW_PRIVATE=true` so the SSRF guard permits it.

The webhooks screen (also inside [`<KinetixDevelopers>`](/developers)) recommends
webhookcatcher.com to your customers, with a reminder to send it test data only:
it is an external service. Set `catcher_url` to recommend another one, or to
`null` (`KINETIX_WEBHOOKS_CATCHER_URL=` in `.env`) to remove the note. Its texts are
`webhook_catcher_title`, `webhook_catcher_link` and `webhook_catcher_text`.

### What a test sends

`{"event": "webhook.test", "data": {"message": "This is a test event from <app.name>."}}`,
or what you set in `webhooks.test`:

```php
'webhooks' => [
    'test' => [
        'event'   => 'acme.ping',
        'payload' => ['hello' => 'world'],
        // Or built for the endpoint and its team ($endpoint->team_id):
        // 'payload' => [App\Webhooks\TestPayload::class, 'build'], // (endpoint, event)
    ],
],
```

To test with the data of a real event, give the event
[an example](#examples-for-testing).

Every test carries `X-Kinetix-Test: 1`, also when it is redelivered from the log,
so a receiver can tell the example of an order from an order. (A test logged
before you ran the migration that adds `delivery_id` loses the mark when it is
redelivered.) A test is signed like a real event, and an inactive endpoint gets
none.

---

## 6. Endpoints

Team-aware, under the Kinetix route prefix, gated by `webhooks.manage`:

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `{prefix}/webhooks` | List endpoints, available events and the events with an example |
| `POST` | `{prefix}/webhooks` | Create (returns the secret once) |
| `PUT` | `{prefix}/webhooks/{endpoint}` | Update |
| `DELETE` | `{prefix}/webhooks/{endpoint}` | Delete |
| `POST` | `{prefix}/webhooks/{endpoint}/rotate` | New signing secret |
| `POST` | `{prefix}/webhooks/{endpoint}/test` | Queue a test delivery (`event`: the example of that event) |
| `GET` | `{prefix}/webhooks/logs` | Delivery logs across all endpoints (`?result=`, `?search=`) |
| `GET` | `{prefix}/webhooks/{endpoint}/logs` | Delivery logs |
| `POST` | `{prefix}/webhooks/logs/{log}/redeliver` | Re-queue a delivery |

---

## 7. Delivery driver

With `driver = auto` (default), Kinetix delivers through
[`spatie/laravel-webhook-server`](https://github.com/spatie/laravel-webhook-server)
when it's installed — inheriting its tuned retries/backoff — and falls back to the
native queued job otherwise. Force either with `driver = 'spatie'` / `'native'`.

Either way the **dashboard delivery logs are populated** and the **SSRF guard runs
before every delivery**. Two driver-specific differences to know:

- **Signature header**: the native driver sends `X-Kinetix-Signature`; the spatie
  driver uses spatie's `Signature` header (configurable via
  `config('webhook-server.signature_header_name')`). Both are HMAC-SHA256 of the
  raw body — verify against whichever your driver sends. "Send test" and
  "redeliver" use the same driver, so they carry the same signature.
- **Retries/timeout**: with the spatie driver these come from spatie's own config
  (`webhook-server.tries` / `timeout_in_seconds`), not `kinetix.webhooks.*`.
- **Redirects**: the spatie driver never follows them (`follow_redirects` only
  applies to the native job). Kinetix dispatches its own job class,
  `Happones\Kinetix\Webhooks\KinetixCallWebhookJob` (a `CallWebhookJob`),
  which validates the URL again when the job runs and pins the connection to
  the validated address. To customise spatie deliveries, set
  `webhook-server.webhook_job` to a subclass of `KinetixCallWebhookJob` — it is
  kept; any other job class is replaced by Kinetix's. Both majors of the
  package are guarded: v3 builds its client in `getClient()`, v4 sends through
  Laravel's HTTP client with the options of `requestOptions()`. If you override
  either, call the parent's (or keep `allow_redirects => false` and the
  `CURLOPT_RESOLVE` pin), or the SSRF protection is gone.

Kinetix logs spatie's per-attempt outcomes by listening to its
`WebhookCallSucceeded`/`WebhookCallFailed` events (correlated by a `meta` tag), so
your dashboard stays consistent across drivers.

## Secrets at rest

Endpoint signing secrets are encrypted with the app key
(`WebhookEndpoint::$secret` reads the plaintext; it is `$hidden`). Existing
installs upgrade without breaking:

1. Without migrating, plaintext secrets keep reading and signing, and new
   ones stay plaintext (the original `varchar(255)` can't hold a
   ciphertext). `kinetix:doctor` says what to do.
2. Publish and run the migration that widens the column:
   `php artisan vendor:publish --tag=kinetix-webhooks-migrations && php artisan migrate`.
   New and rotated secrets are then encrypted. Kinetix re-checks the column
   at the start of every queued job and Octane request; restart your
   long-lived workers after migrating anyway (`php artisan queue:restart`,
   `php artisan octane:reload`), so no process keeps an older answer.
3. Encrypt the existing ones once: `php artisan kinetix:webhooks:encrypt-secrets`
   (idempotent; it also encrypts channel lines' webhook secrets, see
   [Channels](/channels#webhook-secrets-at-rest)).

Signatures are identical throughout. Code that reads the column raw (SQL,
`getRawOriginal()`) sees the ciphertext afterwards. A secret encrypted under
another `APP_KEY` fails to decrypt: keep the old key in `APP_PREVIOUS_KEYS`
when rotating, or rotate those endpoints' secrets; the doctor lists them.
