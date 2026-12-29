# Your Own Words

Kinetix's texts can speak your app's language: what you call a team, any label
or placeholder in the whole app, or the texts of one component where you use it.

| To change | Use |
|---|---|
| What a team is called (business, organization, branch…) | [`terms` in the config](#what-you-call-a-team) |
| Any text, everywhere | [A file with your texts](#any-text-in-the-whole-app) |
| The texts of one use of a component | [The `labels` prop](#one-use-of-a-component) |

The first two are written into `lang/{locale}/kinetix.php` each time the
translations are published, so `kinetix:upgrade` and `--force` keep them. Never
edit that file: the next publish overwrites it.

---

## What you call a team

Name one of the four words Kinetix knows in every language it ships:

```php
// config/kinetix.php
'translations' => [
    'terms' => [
        'team' => 'organization', // or 'company', 'business', 'workspace'
    ],
],
```

Or give your own word, per locale. A locale you leave out keeps "team":

```php
'terms' => [
    'team' => [
        'en' => ['one' => 'branch', 'many' => 'branches'],
        'es' => ['one' => 'sucursal', 'many' => 'sucursales', 'gender' => 'f'],
        'fr' => 'company', // a word Kinetix knows works here too
    ],
],
```

Then publish and compile the messages:

```bash
php artisan kinetix:upgrade
```

It publishes the translations and runs `vue-i18n:generate`. Rebuild your
frontend after. With cached config, run `config:clear` first.

The text around the word agrees with it: with the example above, "Nuevo equipo"
becomes "Nueva sucursal", and "todos los equipos" "todas las sucursales". That
is why a word needs more than its translation in some languages:

| Locale | Needs |
|---|---|
| `en` | `one`, `many`. "a" or "an" follows the first letter; set `vowel` to `true` or `false` when the sound differs ("hour") |
| `es`, `pt` | `one`, `many`, `gender` (`m`, `f`) |
| `fr` | `one`, `many`, `gender` (`m`, `f`). "le" or "l'" follows the first letter; set `vowel` to `false` for an aspirated h |
| `de` | `one`, `many`, `gender` (`m`, `f`, `n`), `genitive` |
| `ru` | `one`, `many`, `gender` (`m`, `f`, `n`), `genitive`, `dative`, `accusative`, `prepositional`, `many_genitive`, `many_prepositional` |
| `ja`, `zh` | `one` |

Write the words in lowercase, except where the language wants a capital
(German nouns). A word that lacks something is left out, the publish says what
is missing and so does `kinetix:doctor`.

### The people who answer

In the inbox and the flows, "team" means the people who take the conversations
("Hand to the team"), not the tenant. It keeps saying so when you rename the
tenant; `terms.staff` renames it, with the same options:

```php
'terms' => [
    'team'  => 'business',
    'staff' => ['es' => ['one' => 'personal', 'many' => 'personales', 'gender' => 'm']],
],
```

Only texts change. Routes, config keys, props and the `team_id` columns keep
their names.

---

## Any text in the whole app

Put the texts you want to change in `lang/vendor/kinetix/{locale}/kinetix.php`,
with the keys they have in `lang/{locale}/kinetix.php`:

```php
// lang/vendor/kinetix/es/kinetix.php
return [
    'token_name_placeholder' => 'p. ej. Integración con el ERP',
    'webhooks_title'         => 'Avisos a tus sistemas',
];
```

Run `php artisan kinetix:upgrade`, as above. Your texts win over the ones a
term gives. Keep the placeholders (`:count`, `{name}`) and the plural bars of
the original. A key Kinetix doesn't have is reported, not added.

To go back to a shipped text, remove its line and run the command again.

---

## One use of a component

The developers screen and its parts take their texts as a prop, for a screen
that needs other words than the rest of the app:

```vue
<KinetixDevelopers
    :labels="{
        tokens_title: t('integrations.keys'),
        token_name_placeholder: t('integrations.key_example'),
        logs_api_tab: t('integrations.calls'),
    }"
/>
```

The keys are the same as above, without `kinetix.`. The labels reach the
components inside: these also word the token manager and the logs of that
screen. When both have the same label, the nearest component's wins. A label
that is `null` or missing keeps the usual text, and `{named}` placeholders are
filled in as in the original.

| Component | Its keys start with |
|---|---|
| `KinetixDevelopers` | `developers_`, and all of the below |
| `KinetixTokenManager` | `token_`, `tokens_` |
| `KinetixWebhookManager` | `webhook_`, `webhooks_` |
| `KinetixIntegrationLogs` | `logs_` |

Shared words they use, such as `cancel` or `filters`, can be changed too.

Shared controls inside them (the date picker's own buttons, say) keep the
app-wide texts. A wrapper of yours can take part with `useKinetixText()`:

```ts
import { useKinetixText } from '@/composables/useKinetixText';

const props = defineProps<{ labels?: KinetixLabels | null }>();
const { t } = useKinetixText(() => props.labels);
```
