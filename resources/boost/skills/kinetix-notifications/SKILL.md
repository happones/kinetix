---
name: kinetix-notifications
description: "Handles integration, generation, translations, and dispatch of Kinetix Notifications. Activates when sending notifications, configuring drivers, running translations compilation, or using the KinetixNotifications component."
license: MIT
metadata:
  author: happones
---

# Kinetix Notifications Development

## When to Apply

Activate this skill when:

- Customizing or creating notifications using `Happones\Kinetix\Notifications\Notification`.
- Routing notifications to specific users using `to($user)`.
- Configuring or publishing Kinetix configuration (`config/kinetix.php`).
- Synchronizing and compiling multilingual translations using the `php artisan vue-i18n:generate` command.
- Troubleshooting state management (e.g. database read/delete actions) or WebSockets real-time broadcasts (Echo).
- Placing and aligning the `<KinetixNotifications />` Vue component.

## Documentation

For full details, reference the [Kinetix Notifications Documentation](https://happones.github.io/kinetix/notifications).

## Basic Usage

### Dispatching Notifications

Configure the active driver inside `config/kinetix.php`.

#### 1. Local Driver (Session-based)

Ideal for standard redirects and instant single-session flash alerts:

```php
use Happones\Kinetix\Notifications\Notification;

Notification::make()
    ->title('Welcome Back!')
    ->description('You have successfully logged in.')
    ->success()
    ->send();
```

#### 2. Database and Broadcast Drivers

Persistent or real-time alerts. Requires a recipient user (defaults to `auth()->user()` if omitted):

```php
use Happones\Kinetix\Notifications\Notification;

$user = auth()->user();

Notification::make()
    ->to($user)
    ->title('New Assigned Ticket')
    ->description('Ticket #4928 was assigned to you.')
    ->info()
    ->send();
```

#### The bell's feed

- `GET {prefix}/notifications` (`kinetix.notifications.index`) returns
  `{ notifications: KinetixNotification[] }` — the same list as the
  `kinetix_notifications` prop (limit, team filter, newest first). The bell
  polls it, refreshes through it after a broadcast or a read/delete/clear, and
  never re-runs the open page's controller. `kinetix.module_middleware.notifications`
  applies to it; guests get 401.
- From host code, refresh the bell with `useNotificationsStore().refresh()`
  (`@/stores/kinetixNotifications`), never `router.reload({ only: ['kinetix_notifications'] })`.
- Database mode on a busy app: publish `--tag=kinetix-notifications-migrations`
  for the `(notifiable_type, notifiable_id, created_at)` index; `kinetix:doctor`
  warns while it's missing.

---

## Multilingual (i18n) Usage

Kinetix is fully internationalized. Never hardcode text inside components.

1.  Manage translation files in `lang/{locale}/kinetix.php`.
2.  Publish translations:
    ```bash
    php artisan vendor:publish --tag=kinetix-translations --force
    ```
3.  Compile to TypeScript:
    ```bash
    php artisan vue-i18n:generate
    ```
4.  Reference the keys in Vue components using `$t()` or `t()`:
    *   `t('kinetix.notifications')`
    *   `t('kinetix.new_notifications')`
    *   `t('kinetix.mark_all_as_read')`
    *   `t('kinetix.clear_all')`
    *   `t('kinetix.no_notifications')`
    *   `t('kinetix.minutes_ago', { minutes })`
    *   `t('kinetix.hours_ago', { hours })`

---

## Artisan Commands

### Custom Class Generation

```bash
php artisan kinetix:make-notification BackupSuccessNotification
```

### Testing UI Delivery

```bash
php artisan kinetix:send-notification "Alert Title" "Alert description message" --status=success --duration=4000
```

---

## Flash toasts (`KinetixFlash`, Inertia's flash channel)

For new code, flash toasts through `KinetixFlash`. It writes to Inertia's
page-level `flash.kinetix.toasts`, which is never stored in the browser
history (Back can't replay it). Several toasts in one request all show, and
each can take a description and a duration:

```php
use Happones\Kinetix\Flash\KinetixFlash;

KinetixFlash::success(__('invoices.sent'));
KinetixFlash::error(__('app.sync_failed'), __('app.sync_failed_hint'));
KinetixFlash::toast(__('imports.queued'), 'info', duration: 8000);
return back();
```

On the client, `useKinetixFlash().success(…)` does the same with no request
(`router.flash`). `<KinetixToaster />` reads both the flash the page arrived
with and every later `flash` event, and dedupes by id. For an in-page alert
instead of a toast, use `KinetixFlash::alert()` (kinetix-alerts skill).

## Server-flashed toasts (`kinetix_toast` protocol)

Any controller redirect can fire a themed toast with zero client wiring —
`<KinetixToaster />` watches the `kinetix_toast` shared prop. The watcher
accepts exactly two shapes:

```php
// 1. Short string → success toast (the common case):
return back()->with('kinetix_toast', __('kinetix.record_created'));

// 2. Structured array → explicit variant ('success'|'error'|'info'|'warning'):
return back()->with('kinetix_toast', ['type' => 'error', 'message' => __('app.sync_failed')]);
```

Rules that matter:

- **The server stamps a uuid per flash**, so the same message twice in a row
  still fires twice — never add your own dedupe. The prop lives in the
  browser history; the toaster remembers shown ids for the tab, so Back
  stays silent.
- An unknown `type` falls back to `success`; a payload without a string
  `message` is dropped silently.
- Kinetix's own endpoints flash through `KinetixFlash` (password change,
  forced-change redirect = warning, plan upsell = info). The record modals,
  relation-manager modal CRUD and the `kinetix:make-resource` controllers send
  the generic `kinetix.record_created` /
  `record_updated` / `record_deleted` / `record_restored` /
  `record_force_deleted` keys. Customize through `getCrudNotification()` /
  `getCrudNotificationDelivery()` on the resource (the scaffold calls
  `XResource::sendCrudNotification(CrudEvent::…, $record)`), never by
  adding a second toast mechanism. `kinetix_toast` stays supported for host
  code.
- **Two hard prerequisites** (each fails as "toasts don't show" / "toasts
  render as unstyled plain text"): `<KinetixToaster />` mounted exactly once
  in the layout, and `@import 'vue-sonner/style.css';` in
  `resources/css/app.css` **after** the Tailwind import (`kinetix:install`
  adds it; verify in older installs — without the stylesheet the toast is
  plain text with no container, animation, or colors).

## Layout Integration

Publish components:
```bash
php artisan vendor:publish --tag=kinetix-components --force
```

#### Option A: App Header Layout (`resources/js/components/AppHeader.vue`)

```vue
<template>
    <div class="ml-auto flex items-center space-x-2">
        <KinetixNotifications />
    </div>
</template>
```

#### Option B: App Sidebar Header Layout (`resources/js/components/AppSidebarHeader.vue`)

```vue
<template>
    <header class="flex h-16 shrink-0 items-center border-b px-6">
        <div class="flex items-center gap-2">
            <SidebarTrigger class="-ml-1" />
            <Breadcrumbs :breadcrumbs="breadcrumbs" />
        </div>
        
        <div class="ml-auto flex items-center gap-2">
            <KinetixNotifications />
        </div>
    </header>
</template>

---

## Best Practices

- A notification action that opens another page (internal `->url()` or `->inertiaVisit()`) closes the drawer once that page loads; one that ends back on the same page (a `post` redirecting back), opens a new tab or doesn't navigate keeps it open. `->close()` removes the notification, it doesn't close the drawer.

- **Translations & Documentation**: Do not hardcode strings; always define them in translations and keep documentation updated for any new components or options.
- **Polling fallback (database mode)**: without Echo the bell polls `kinetix_notifications` on `kinetix.notifications.poll` ms (default `30000`, `0` = off) through `useKinetixPolling` (no overlap, paused while the tab is hidden, refresh on return); a genuinely new unread item found by a poll toasts + plays the sound, the initial page load stays silent. Do not add ad-hoc `setInterval` reloads.
- **Toast limits**: at most `kinetix.notifications.max_toasts` bell toasts on screen (default `3`, `0` = off; shared as `kinetix_config.max_toasts`); the rest update one summary toast ("N more notifications" + View, which opens the drawer). Opening the drawer closes bell toasts; a burst plays the sound once. A team (or user) switch is silent: the new team's first list is a baseline, the old team's toasts close and its in-flight poll is dropped. Session-mode `localStorage` is keyed per user + team. Don't toast bell notifications yourself with `vue-sonner`; go through the store so the limit applies.
- **Echo is loaded on demand (REQUIRED)**: the bell imports `@laravel/echo-vue` dynamically after mount (`composables/kinetixEcho.ts`), and only when it listens in real time AND Echo is configured: the `realtime` prop, else the shared `kinetix_config.realtime` (server: `kinetix.notifications.broadcast` on, `kinetix.broadcasting.echo` filled, or `broadcasting.default` not `null`/`log`), else (older server) `kinetix_config.broadcasting != null`. Unconfigured Echo (`configureEcho()` never called) is a no-op and polling still starts; no reload at mount (`immediate: false`), paused while hidden, and it keeps polling even if a `before` listener cancels a reload. On unmount it calls `stopListeningForNotification` only, never `leave()`: the user channel is shared with host code. Never add a static value import of `@laravel/echo-vue` to a file a layout host reaches.
- **Team scoping**: `kinetix.notifications.teams` is tri-state (`null` inherits the global `kinetix.teams`). Stamp with `->team(KinetixTeams::keyFor('notifications'))` — captured at DISPATCH time for queued jobs (the worker has no request; import/export jobs do this automatically). Unstamped notifications are global and show in every team. The Echo channel stays per-user; other-team toasts are suppressed client-side via `kinetix_config.team_id`.
- **Mark all read / clear all** are team-scoped exactly like the bell
  (`Notifications\NotificationScope`): another team's notifications are left
  alone. "Mark all read" is ONE `UPDATE` — never loop `markAsRead()`.
- **Preferences**: `->type('orders')` checks the recipient's notification-preferences matrix. The database/broadcast deliveries skip the channels they turned off for that type (only while `notification_preferences.enabled` is on and the type is registered). Import/export/report/data-export notifications carry `KinetixNotificationPreferences::IMPORTS|EXPORTS|REPORTS|DATA_EXPORTS`.
```
