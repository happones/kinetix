# Settings

Kinetix Settings is a database-backed, class-based settings panel. You describe a
page's fields with the **Kinetix Forms** engine, and Kinetix handles validation,
defaults, persistence and serialization — so a typed settings screen is a few
lines of PHP. Values are read anywhere through the `KinetixSettings` facade.

---

## Installation

Publish the migration and run it:

```bash
php artisan vendor:publish --tag=kinetix-settings-migrations
php artisan migrate
```

Enable the module in `config/kinetix.php` (opt-in, default off):

```php
'settings' => [
    'enabled'   => env('KINETIX_SETTINGS_ENABLED', false),
    // Scope settings per team. Null inherits the global `kinetix.teams` flag.
    'teams'     => env('KINETIX_SETTINGS_TEAMS'),
    // Cache each scope's values; invalidated automatically on write.
    'cache'     => env('KINETIX_SETTINGS_CACHE', true),
    'cache_key' => 'kinetix.settings',
    // Inertia page the bundled controller renders.
    'view'      => env('KINETIX_SETTINGS_VIEW', 'Kinetix/Settings'),
    // Registered SettingsPage classes (or call KinetixSettings::pages()).
    'pages'     => [],
],
```

---

## 1. Defining a settings page

Extend `SettingsPage` and return Kinetix Form components from `schema()`. Every
field is persisted under `{group}.{field}`, so it's addressable later via the
facade. The `group` defaults to the kebab-cased class name (minus `SettingsPage`).

```php
namespace App\Kinetix\Settings;

use Happones\Kinetix\Forms\Components\TextInput;
use Happones\Kinetix\Forms\Components\Toggle;
use Happones\Kinetix\Settings\SettingsPage;

class GeneralSettingsPage extends SettingsPage
{
    public function schema(): array
    {
        return [
            TextInput::make('site_name')->required(),
            Toggle::make('maintenance_mode'),
        ];
    }
}
```

This page stores `general.site_name` and `general.maintenance_mode`.

Override any of these to customize:

| Method | Default | Purpose |
|---|---|---|
| `group()` | kebab class name | Key prefix for every field |
| `key()` | the group | Route slug for the page |
| `title()` | humanized class name | Display title |
| `navigationIcon()` | `settings` | Lucide icon name |
| `encrypted()` | `[]` | Field names to store **encrypted** (API keys, secrets) |

> Scaffold one with `php artisan kinetix:make-settings-page GeneralSettingsPage`.

---

## 2. Registering pages

Register your pages in a service provider (or list them under
`config('kinetix.settings.pages')`):

```php
use Happones\Kinetix\Settings\KinetixSettings;

public function boot(): void
{
    KinetixSettings::pages([
        \App\Kinetix\Settings\GeneralSettingsPage::class,
    ]);
}
```

---

## 3. Reading & writing settings

The `KinetixSettings` facade is the single entry point. It is team-scoped (when
`settings.teams` is on) and cached, with the cache invalidated on every write:

```php
use Happones\Kinetix\Settings\KinetixSettings;

KinetixSettings::get('general.site_name', 'Acme');   // value or default
KinetixSettings::set('general.maintenance_mode', true);
KinetixSettings::set('mail.api_key', $secret, encrypted: true);
KinetixSettings::forget('general.site_name');
KinetixSettings::all();                               // key => value for the scope
```

Reads cost almost nothing after the first: each scope's values are loaded
once per request (from the cache, else the table) and kept in a request memo,
and the request's team is resolved once. Ten reads in a team are three queries
without the cache: the team and the two scopes. Under Octane and in queue
workers the memo is dropped at the start of every request and job (never the
cache), so a value another process saved is read again.

### Global values and team values

With teams on, every team **inherits** the global values (those stored with no
team): `get()` returns the team's own value for a key, else the global one, else
the default. A platform admin sets the defaults once; a team overrides only what
it needs, and `forget()` in a team brings the global value back.

Name the scope when the request doesn't carry the one you want — an admin
panel outside any team, a queued job, the console:

```php
KinetixSettings::global()->set('general.site_name', 'Acme');   // every team inherits it
KinetixSettings::forTeam($team)->get('general.site_name');      // that team's value, else the global one
KinetixSettings::forTeam($team)->own();                         // only what the team stored itself
```

Saving a [settings page](#_1-defining-a-settings-page) in a team stores only the
fields that differ from the global values, and forgets a field set back to its
global value — so the team keeps following the platform's changes until it
really changes a field. `SettingsPage::save()` and `currentValues()` take the
scope as an optional second argument:

```php
GeneralSettingsPage::make()->save($input, KinetixSettings::global());
```

Values keep their type (stored as JSON) — booleans, arrays and scalars round-trip
faithfully. Encrypted values are transparently decrypted on read and never stored
in clear — not in the table, and not in the cache either: the cache
(`{cache_key}:v2:{scope}`) holds the rows as stored, and values are decrypted
into a per-process memo.

### Encrypted fields on a page

A page's `encrypted()` fields are **write-only**
([write-only fields](./forms.md#write-only-fields)):

- Their value is never sent to the browser. The field renders empty; when a
  value is saved it is flagged `isWithheld`, so it shows "Saved — leave blank
  to keep" and a hint line.
- Submitting it blank (or unchanged) keeps the saved value; a new value
  replaces it.
- On a team page the field reads only the **team's own** value, never the
  global one it inherits: a team admin never receives (or learns whether a
  value exists for) the platform's secret. A submitted secret is always stored
  as the team's own, even when it equals the global one — it is never compared
  with the inherited value, so the save can't be used to guess it.
- The update endpoint's response leaves encrypted fields out.

Runtime reads are unchanged: `KinetixSettings::get('mail.password')` in a team
still falls back to the global value.

---

## 4. Authorization & teams

- Management endpoints are gated by the **`settings.manage`** ability. With the
  [Roles & Permissions](/permissions) module enabled, grant it to a role; the
  `settings` feature auto-registers in the permission matrix when this module is on.
- **A page can name its own ability.** A page meant for someone other than the
  platform's settings admins — a team owner's own configuration — returns it
  from `ability()` (several = any of them), or overrides `authorize()` for a rule
  an ability can't express. Each user is only listed, shown and allowed to save
  the pages they may open; the index opens the first of them, and answers 403
  when there is none.

```php
class PayrollSettingsPage extends SettingsPage
{
    public function ability(): string|array
    {
        return ['settings.manage', 'payroll.configure'];
    }

    // Or any rule:
    // public function authorize(?Authenticatable $user): bool
    // {
    //     return $user?->ownsTeam($user->currentTeam) ?? false;
    // }
}
```
- When `settings.teams` is `true`, values are scoped to the user's `currentTeam`
  (null team = global) — the same bridge the Permissions module uses — and a
  team inherits the global values it doesn't set itself (see
  [Global values and team values](#global-values-and-team-values)).

---

## 5. Endpoints

Team-aware, mounted under the Kinetix route prefix, gated per page (`settings.manage` unless the page says otherwise):

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `{prefix}/settings` | Render the first page |
| `GET` | `{prefix}/settings/{page}` | Render a specific page |
| `PUT` | `{prefix}/settings/{page}` | Validate + persist the page's form (JSON) |

---

## 6. Frontend (Vue / Inertia)

The controller renders the page named by `settings.view` (default
`Kinetix/Settings`) with `{ pages, active }`. Mount `<KinetixSettingsForm>` with
the `active` page — it reuses `<KinetixForm>` and posts to the settings endpoint:

```vue
<script setup lang="ts">
import KinetixSettingsForm from '@/components/kinetix/KinetixSettingsForm.vue'
import type { KinetixSettingsPageData } from '@/types/kinetix'

defineProps<{
  pages: { key: string; title: string; icon: string }[]
  active: KinetixSettingsPageData
}>()
</script>

<template>
  <KinetixSettingsForm :page="active" />
</template>
```

Need a custom flow? Use the `useKinetixSettings()` composable directly —
`load(pageKey)`, `save(pageKey, values)`, plus reactive `loading` / `saving` flags.

---

## 7. Account settings vs. application settings

This module manages **application settings** — admin-owned configuration that
changes how the app behaves (site name, maintenance mode, API keys), stored
globally or per team and gated by `settings.manage`.

That's a different concern from the starter kit's **account settings** section
(Profile, Security, Teams, Appearance), which is each user managing *their own*
account. The two are complementary, not overlapping — and the starter kit already
hosts a Kinetix module inside that section: **Roles & Permissions** is just a tab
rendering `<KinetixRoleManager>`.

### Adding application settings as a settings tab

Drop it in exactly like Roles & Permissions — a self-loading component, no host
controller. Because `<KinetixSettingsForm page-key="…">` fetches its own DTO from
the (already-registered) settings endpoint, the host only adds a page and a nav
entry:

```php
// routes/settings.php — a plain Inertia tab page
Route::inertia('settings/application', 'settings/ApplicationSettings')
    ->name('settings.application');
```

```vue
<!-- resources/js/pages/settings/ApplicationSettings.vue -->
<script setup lang="ts">
import KinetixCan from '@/components/kinetix/KinetixCan.vue'
import KinetixSettingsForm from '@/components/kinetix/KinetixSettingsForm.vue'
</script>

<template>
  <KinetixCan permission="settings.manage">
    <KinetixSettingsForm page-key="general" />
    <template #denied>…</template>
  </KinetixCan>
</template>
```

Then add a nav item to the settings layout (your own, or
[`<KinetixSettingsLayout>`](settings-layout.md)), shown only to admins (mirroring how
the Roles tab is gated by `can('roles.manage')`):

```ts
...(can('settings.manage')
  ? [{ title: 'Application', href: '/settings/application' }]
  : []),
```

> Prefer a standalone, Kinetix-owned settings section instead? Skip the host page
> and point users at `GET {prefix}/settings` — the bundled controller renders the
> `settings.view` page with the full page list. Both paths use the same JSON
> `update` endpoint.

## Removing a secret

An encrypted field the scope sets itself (not inherited) and that isn't
required shows a "Remove saved value" control (only when the field is
`isWithheld && isClearable`). Typing cancels it, Undo goes back to blank
(= keep), and the control never shows the sentinel. On save the scope
forgets the key; on a team page the team then inherits the global value
again. A required secret, or one the team inherits, can't be removed this
way.
