---
name: kinetix-mail-templates
description: "Editable email templates (subject + Markdown/HTML body with {{ variable }} placeholders), managed in a UI and stored in DB. Your app sends via KinetixMail::send(). Activates when building manageable/configurable email templates."
license: MIT
metadata:
  author: happones
---

# Kinetix Mail Templates

## When to Apply

Activate this skill when:
- Building editable/configurable email templates (admins edit copy without code).
- Rendering or sending templated emails with variable placeholders.

## Access (REQUIRED)

The host must decide who passes `viewKinetixMail`: until it does, Kinetix answers it **only in `local`**, so the module works on a laptop and answers 403 to everyone in production (`kinetix:doctor`: warning in local, error elsewhere). Decide in one place — `'mail_templates' => ['authorize' => 'mail-templates.manage']` (a permission, asked in the current team) or `[Class::class, 'method']` / an invokable class, `($user): bool` — or `Gate::define('viewKinetixMail', …)`, which always wins. A test that defines the gate itself hides a missing one: run `kinetix:doctor` in CI.

## Documentation

For full details, reference `docs/mail-templates.md` (published at https://happones.github.io/kinetix/mail-templates).

## Installation

```bash
php artisan vendor:publish --tag=kinetix-mail-templates-migrations
php artisan migrate
```

```php
'mail_templates' => ['enabled' => env('KINETIX_MAIL_TEMPLATES_ENABLED', false)],
Gate::define('viewKinetixMail', fn ($user) => $user->isAdmin()); // prod
```

## Manager

```vue
<KinetixMailTemplates />
```

List + editor (subject + Markdown/HTML body with `{{ variable }}`), live preview
with sample values, and send-test. Gated by `viewKinetixMail`.

## Sending from your app

```php
use Happones\Kinetix\Mail\KinetixMail;

KinetixMail::send($user->email, 'welcome', ['name' => $user->name]);
KinetixMail::render('welcome', [...]); // {subject, html} without sending
KinetixMail::sendFor($order->team_id, $to, 'receipt', [...]); // jobs, console
KinetixMail::mailableFor($team, 'digest', [...]); // a Mailable, e.g. for toMail()
```

`send()` returns false if the template is missing/disabled. It reads the team
from the request: outside one (a queued job, a console command) use
`sendFor($team, ...)`, or the global default goes out instead of the team's
override. `{{ var }}` values are escaped in BOTH formats (`e()` for HTML;
every ASCII punctuation backslash-escaped for Markdown, so values can't inject
links/emphasis/HTML); `{!! var !!}` inserts raw (trusted markup only). Markdown
bodies render with `allow_unsafe_links => false` (raw HTML in the template
itself stays). The subject is plain text. The editor preview is a script-less
sandboxed iframe (`srcdoc`), never `v-html`.

> i18n note: never put literal `{{ }}` or `@` in vue-i18n translation strings —
> both are reserved (nested placeholder / linked message) and crash compilation.

## UUID / ULID Host Models

This feature's migration builds `team_id` with
`Happones\Kinetix\Support\HostKeys`, which types each column after YOUR model
at migrate time from its primary key (`HasUlids` -> ulid, `HasUuids` -> uuid, string `$keyType` ->
string, else bigint). Pin `kinetix.key_types.user|team` when detection cannot
see the setup; morph ids follow `kinetix.key_types.morph` (default bigint) —
set it when the referenced models use UUIDs/ULIDs. Apps migrated on an older
Kinetix have bigint columns on disk and need their own ALTER migration. Full
recipe: the `kinetix-boost` skill, section "UUID / ULID Host Models".

## Test emails

`mail_templates.test_recipients` = `'self'` (default: only the acting user's
own address; another one is a 422 `mail_test_self_only`) or `'any'`. The
index returns `test: {recipients, email}` (TS `KinetixMailTestMeta`).

## Rate limit

`mail_templates.test_throttle` (default `'5,1'`, `false` = off) limits test emails per user. Over
it: `429` `{message, code: "throttled", retry_after}` + `Retry-After`.
