# Mail Templates

Editable email templates — a subject + **Markdown or HTML** body with
<code v-pre>{{ variable }}</code> placeholders — managed from a UI and stored in the database.
Your application supplies the variable values and triggers the sends; Kinetix
handles storage, rendering and a test-send. Non-developers can edit the copy
without touching code.

<Screenshot name="mail-templates" alt="Mail templates manager" />

---

## Installation

```bash
php artisan vendor:publish --tag=kinetix-mail-templates-migrations
php artisan migrate
```

```php
'mail_templates' => ['enabled' => env('KINETIX_MAIL_TEMPLATES_ENABLED', true)],
```

### Who may open it

`viewKinetixMail` decides who may use the manager and test endpoints. Until your app decides, Kinetix
answers it **only in the `local` environment**: in production every request
gets a 403, and `kinetix:doctor` reports it (a warning in local, an error
anywhere else). Decide in one place, in config:

```php
// config/kinetix.php
'mail_templates' => [
    // A permission, asked in the current team…
    'authorize' => 'mail-templates.manage',
    // …or a callback, ($user): bool.
    // 'authorize' => [App\Kinetix\Access::class, 'mailTemplates'],
],
```

or define the ability yourself, which always wins over `authorize`:

```php
Gate::define('viewKinetixMail', fn ($user) => $user->isAdmin());
```

---

## Multi-tenant: global defaults with per-team overrides

With `kinetix.teams` on (or `mail_templates.teams` set explicitly), templates
follow the same hybrid shape as roles:

| `team_id` | Meaning |
|---|---|
| `NULL` | A **global default** — every tenant resolves it unless they override it |
| set | That team's own template; invisible to every other team |

Uniqueness is `(team_id, key)`, so a team's override reuses the global key on
purpose. `KinetixMail` prefers the override:

```php
KinetixMail::send($user->email, 'welcome', [...]);   // team's override, else the global default
```

**Editing a global template from inside a team forks it** rather than rewriting
the platform default for every tenant (copy-on-write): the response comes back
`201` with `forked: true` and the team now owns its copy. Deleting that copy
reverts the team to the default; deleting the default itself is refused inside a
team scope (`403`) — do it as a platform admin, outside a team.

A team that **disables** its override has turned that mail off for itself; it
does not silently fall back to the global one.

::: warning Queued mail has no team context
`KinetixMail::send()` inside a job resolves the **global** template, because
there is no request to read the team from. Name the tenant when a job or a
console command must send a specific team's override:

```php
KinetixMail::sendFor($order->team_id, $customer->email, 'receipt', [...]);
```
:::

### Upgrading an existing install

```bash
php artisan vendor:publish --tag=kinetix-mail-templates-migrations --force
php artisan migrate
```

The migration is additive and idempotent: existing rows keep `team_id` NULL, so
they become the **global defaults** and stay visible everywhere — nothing
disappears from the UI. Until you run it, single-tenant apps are unaffected
(Kinetix omits the column when the module isn't team-scoped) and
`kinetix:doctor` reports the missing column for team-scoped ones.

---

## The manager

```vue
<script setup lang="ts">
import KinetixMailTemplates from '@/components/kinetix/KinetixMailTemplates.vue';
</script>

<template>
    <KinetixMailTemplates />
</template>
```

Pick a template (or **New template**), edit its name/key/subject, choose
**Markdown** or **HTML**, write the body with <code v-pre>{{ variable }}</code> placeholders,
declare the variables (with sample values), and watch the **live preview** render
with the samples. **Send test** delivers it to any address. Strings are localized
(`mail_*`, en/es/fr/pt).

---

## Sending from your app

The actual sends live in your app's logic — call `KinetixMail::send()` with the
template key and the data:

```php
use Happones\Kinetix\Mail\KinetixMail;

KinetixMail::send($user->email, 'welcome', [
    'name'       => $user->name,
    'trial_ends' => $user->trial_ends_at->toFormattedDateString(),
]);
```

- `KinetixMail::send($to, string $key, array $data = []): bool` — renders and
  mails the template (returns `false` if it's missing or disabled, so you can
  fall back).
- `KinetixMail::render(string $key, array $data = []): array|null` — `{ subject,
  html }` without sending.
- `KinetixMail::sendFor($team, $to, string $key, array $data = []): bool` — the
  same as `send()` for a named team (a model or key; `null` for the global
  default), whatever team the request serves.
- `KinetixMail::mailableFor($team, string $key, array $data = []): TemplatedMail|null`
  — the rendered template as a Mailable, without sending. A notification's
  `toMail()` can return it, so the mail keeps honoring the user's channel
  preferences while its text stays editable:

  ```php
  public function toMail(object $notifiable): Mailable|MailMessage
  {
      // Null when the template is missing or the team turned it off.
      return KinetixMail::mailableFor($this->team, 'low-stock-digest', [...])
          ?->to($notifiable->email)
          ?? (new MailMessage)->line('...');
  }
  ```
- `KinetixMail::test(string $key, string $to, array $data = []): bool` — sends a
  `[TEST]` email using the template's sample data.

Variable values are **escaped for the body's format**, in both formats:

- in an **HTML** template, <code v-pre>{{ name }}</code> is HTML-escaped, so a
  value like `<script>` shows as text;
- in a **Markdown** template, every punctuation character of the value is
  backslash-escaped, so a value can't add a link, emphasis or raw HTML: it
  always reads as the text it is. A variable still works as a link target,
  e.g. <code v-pre>[Activate]({{ url }})</code>;
- <code v-pre>{!! name !!}</code> inserts the value **as-is**, for markup your own
  code builds (never for user input).

Markdown bodies may carry raw HTML you write in the template, but links with an
unsafe scheme (`javascript:`, `vbscript:`, `file:`, non-image `data:`) are
dropped. The subject is always plain text (tags stripped).

::: warning Upgrading from before 0.275
HTML templates used to insert variables unescaped. A host that passed markup in
a variable must switch that placeholder to <code v-pre>{!! name !!}</code>.
:::

The editor's live preview renders in a sandboxed `<iframe>` with no script and
its own content security policy, so a template body can't run code in the page
of whoever opens it. Remote images in the body still load.

The email goes out inside your app's markdown mail layout (`<x-mail::message>`),
so it carries the same header, footer and theme as the rest of your mail —
publish and brand them with `php artisan vendor:publish --tag=laravel-mail`.
Set `kinetix.mail.layout` (`KINETIX_MAIL_LAYOUT`) to `false` to send the bare
HTML instead. `KinetixMail::render()` always returns the bare body.

---

## Endpoints

Registered under your Kinetix prefix (`{current_team}/_kinetix/mail-templates` with teams on),
all gated by `viewKinetixMail`. Another team's template is a `404`:

| Method   | Route                              | Purpose |
| -------- | ---------------------------------- | ------- |
| `GET`    | `{prefix}/mail-templates`          | List |
| `POST`   | `{prefix}/mail-templates`          | Create |
| `PUT`    | `{prefix}/mail-templates/{id}`     | Update |
| `DELETE` | `{prefix}/mail-templates/{id}`     | Delete |
| `POST`   | `{prefix}/mail-templates/preview`  | Render unsaved content (live preview) |
| `POST`   | `{prefix}/mail-templates/{id}/test`| Send a test |

## Test emails

By default a test email only goes to the acting user's own address
(`getEmailForPasswordReset()`, else `email`): the `email` field may be left
out, and another address answers `422` with `kinetix.mail_test_self_only`
and sends nothing, so the endpoint can't be used to mail strangers. Allow
any address with:

```php
'mail_templates' => [
    'test_recipients' => 'any', // 'self' (default) | 'any'
    'test_throttle'   => '5,1', // "attempts,minutes"; false turns it off
],
```

The index carries where test emails go, next to the templates:

```json
{"templates": [...], "test": {"recipients": "self", "email": "ada@example.com"}}
```

In `self` mode the component prefills the address from `test.email`, shows
it read-only with the `kinetix.mail_test_self_hint` line, and confirms a
send with `kinetix.mail_test_sent`.

## Rate limit

`mail_templates.test_throttle` limits sending test emails per user, as `"attempts,minutes"` (default
`'5,1'`); `false` turns it off. Over the limit the endpoint answers
`429` with `{"message": "<translated>", "code": "throttled", "retry_after": N}`
and the `Retry-After` header. The limit is read on every request, so it
also applies to cached routes.
