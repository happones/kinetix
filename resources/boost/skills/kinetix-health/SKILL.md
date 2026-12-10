---
name: kinetix-health
description: "A lightweight, embeddable application-health widget powered by spatie/laravel-health. Reads the latest stored check results into an overall status + per-check list. Activates when adding a health/status widget."
license: MIT
metadata:
  author: happones
---

# Kinetix System Health Widget

## When to Apply

Activate this skill when:
- Adding an application-health / status widget to a Kinetix dashboard.
- Surfacing spatie/laravel-health check results in the SPA.

It complements a full health page rather than reproducing it.

## Access (REQUIRED)

The host must decide who passes `viewKinetixHealth`: until it does, Kinetix answers it **only in `local`**, so the module works on a laptop and answers 403 to everyone in production (`kinetix:doctor`: warning in local, error elsewhere). Decide in one place — `'health' => ['authorize' => 'health.view']` (a permission, asked in the current team) or `[Class::class, 'method']` / an invokable class, `($user): bool` — or `Gate::define('viewKinetixHealth', …)`, which always wins. A test that defines the gate itself hides a missing one: run `kinetix:doctor` in CI.

## Documentation

For full details, reference `docs/health.md` (published at https://happones.github.io/kinetix/health).

## Requirements

Install spatie/laravel-health, register checks, and schedule `health:check` so
results are stored:

```bash
composer require spatie/laravel-health
```

## Configuration

```php
'health' => [
    'enabled' => env('KINETIX_HEALTH_ENABLED', false),
    'poll'    => env('KINETIX_HEALTH_POLL', 30000),
],
```

### Authorization

Gated by the `viewKinetixHealth` ability (defaults to allow in `local` only):

```php
Gate::define('viewKinetixHealth', fn ($user) => $user->isAdmin());
```

## Backend

- `HealthMetrics::snapshot()` → `{ available, status, checkedAt,
  checks:[{name,label,status,message}] }`. Reads the latest stored results from
  spatie/laravel-health; derives a worst-of overall status. Reports
  `available: false` (never throws) without the package.
- `GET {prefix}/health` returns the snapshot (gated, team-aware).

## Frontend

```vue
<KinetixHealthStatus />
```

Overall status badge + per-check rows (status icon + summary); polls on the
shared interval via `useKinetixPolling` (no overlap, paused while the tab is
hidden), stops on unmount. `useKinetixHealth()` →
`{ snapshot, loading, failed, load, start, stop }`. i18n `health_*`.
