---
name: kinetix-tokens
description: "Self-service developer tokens: users mint/scope/revoke Sanctum personal access tokens from a drop-in dashboard; you declare the grantable scopes. Activates when declaring token scopes, mounting the token manager, or enforcing abilities on an API."
license: MIT
metadata:
  author: happones
---

# Kinetix Developer Tokens Development

## When to Apply

Activate this skill when:
- Declaring grantable scopes (`KinetixTokens::scopes`) or configuring `kinetix.tokens`.
- Mounting `<KinetixTokenManager>` / using `useKinetixTokens`.
- Enforcing token abilities on API routes (`auth:sanctum`, `ability:`).
- Logging/auditing token-authenticated API requests (`kinetix.api-log` middleware, `<KinetixIntegrationLogs>`).

## While impersonating

- While impersonating, token create/revoke answer 403 (`kinetix.impersonation.protect:writes` on the group); listing still works.

## Documentation

For full details, reference `docs/tokens.md` (published at https://happones.github.io/kinetix/tokens).

## Requirement

Requires `laravel/sanctum`, and the authenticatable model must use
`Laravel\Sanctum\HasApiTokens`. Without it, the endpoints abort 500.

```bash
composer require laravel/sanctum
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"
php artisan migrate
```

## Configuration

```php
'tokens' => [
    'enabled' => env('KINETIX_TOKENS_ENABLED', false),
    // key => label; empty = full-access ('*') tokens, no scope picker.
    'scopes'  => ['posts.read' => 'Read posts', 'posts.write' => 'Write posts'],
],
```

---

## Backend Usage

```php
use Happones\Kinetix\Tokens\KinetixTokens;

KinetixTokens::scopes(['posts.read' => 'Read posts']); // provider boot (merges with config)
```

- Scopes are Sanctum **token abilities**. When a catalog is declared, `store`
  requires ≥1 declared scope and rejects abilities outside it (422). Empty
  catalog → tokens default to `['*']`.
- **Self-service**: each user manages only their own tokens (no admin ability).
  `index`/`store`/`destroy` operate on `$request->user()->tokens()`.
- **Reveal once**: `store` returns `plainTextToken` exactly once; it is never
  persisted readable. `index` never includes it.
- **Expiration**: `store` accepts optional `expires_at` (future date, 422 otherwise) → `createToken($name, $abilities, $expiresAt)` persisted at END of the chosen day; Sanctum's guard rejects expired tokens automatically. The manager form has a `KinetixDatePicker` (min = tomorrow) and the list badges expiry (`token_expires`/`token_expired`).
- Endpoints (team-aware prefix): `GET/POST {prefix}/tokens`,
  `DELETE {prefix}/tokens/{token}`.
- **Per team** (`docs/tokens.md` "Tokens per team"): `tokens.team_column` (stamps/filters, doctor checks the column) and/or `tokens.team_ability` (`'team:'` seals `team:{key}`; list/revoke filtered in PHP; seal + `tokens.stamp_abilities` hidden from `TokenData`, never accepted from the form). `KinetixTokens::teamOf($token)` = column, then seal. `tokens.create_middleware` guards the store route ONLY (revoke survives a downgrade). `kinetix.token-team` (after `auth:sanctum`) pins the token's team for the request, 403 for a member who left, `tokens.require_team` rejects teamless tokens; `kinetix.api-log` attributes the row to the token's team. The middleware runs before `SubstituteBindings`, compares a URL team segment with the token's team (403), covers billing/streams, but NOT `afterResponse`/`terminate()`/jobs (pass the team explicitly); only for holders who are members. Teams off: nothing sealed or pinned.
- Enforce on your API with standard Sanctum:
  `Route::middleware(['auth:sanctum', 'ability:posts.write'])` or
  `$request->user()->tokenCan('posts.write')`.

## API request logging (audit what each token calls)

Compose the `kinetix.api-log` middleware into the same group to log every
request — method, path, status, duration (ms), ip, the client's `User-Agent` and the Sanctum **token
id/name** (`currentAccessToken()`), so you can answer "what is this
integration's token actually doing?":

```php
Route::middleware(['auth:sanctum', 'kinetix.api-log'])
    ->prefix('api/v1')
    ->group(function () { /* … */ });
```

- Opt-in via `kinetix.api_logs.enabled`; publish `--tag=kinetix-api-logs-migrations` and migrate.
- `user_agent` (512 chars, on by default; `api_logs.log_user_agent` = false stops it) needs the tag's newest migration: without the column rows are logged without it and `kinetix:doctor` warns. Client-supplied: use it for statistics (which CLI versions call), never for access.
- The row is written in `terminate()` (zero request latency) and logging never throws into the response path.
- Request/response bodies are opt-in (`log_request_body`/`log_response_body`), size-capped (`body_limit`) and sensitive keys (`redact`) become `[redacted]`.
- Request id: sent back in `X-Request-Id` (`api_logs.request_id_header`, null = off) and searchable in the feed; an id set by the app or a well-formed one from a proxy is kept. `api_logs.log_headers` lists the headers to keep (secret-looking ones are redacted anyway); `api_logs.log_query` (off) keeps the query string, redacted. All need the tag's newest migration.
- View per-token activity with `<KinetixIntegrationLogs only="api" />` (feed `GET {prefix}/api-logs`, gate `viewKinetixApiLogs` — local-only until the host sets `api_logs.authorize` (a permission or callback) or defines the gate). Retention: Kinetix schedules `kinetix:api-logs:prune` daily while the module is on (`kinetix.schedule.enabled`).
- Tokens, webhooks and logs on one page: `<KinetixDevelopers />` (`docs/developers.md`).
- Full guide: `docs/integration-logs.md`.

---

## Frontend Usage

```vue
<KinetixTokenManager />
```

Lists tokens (name, scopes, last-used), create form with a `KinetixCheckbox`
scope picker, copy-able reveal-once banner, revoke. `useKinetixTokens()` for a
custom UI. All strings localized (`token_*`, en/es/fr/pt).

## UUID / ULID Host Models

This feature's migration builds `user_id` and `team_id` (kinetix_api_logs) with
`Happones\Kinetix\Support\HostKeys`, which types each column after YOUR model
at migrate time from its primary key (`HasUlids` -> ulid, `HasUuids` -> uuid, string `$keyType` ->
string, else bigint). Pin `kinetix.key_types.user|team` when detection cannot
see the setup; morph ids follow `kinetix.key_types.morph` (default bigint) —
set it when the referenced models use UUIDs/ULIDs. Apps migrated on an older
Kinetix have bigint columns on disk and need their own ALTER migration. Full
recipe: the `kinetix-boost` skill, section "UUID / ULID Host Models".
