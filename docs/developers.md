# Developers Screen

One screen for the people who integrate with your app: their API tokens, the
team's webhooks, and the log of what each request and delivery sent and got
back. `<KinetixDevelopers>` puts together three modules you can also mount on
their own: [Developer Tokens](/tokens), [Webhooks](/webhooks) and
[Integration Logs](/integration-logs).

<Screenshot name="developers" alt="Developers screen: recent failures of webhooks and API requests" />

## Set it up

1. Turn on the modules you want. The screen shows only those.

   ```ini
   KINETIX_TOKENS_ENABLED=true
   KINETIX_WEBHOOKS_ENABLED=true
   KINETIX_API_LOGS_ENABLED=true
   # Optional: keep the bodies of API requests too (redacted, off by default)
   KINETIX_API_LOGS_REQUEST_BODY=true
   KINETIX_API_LOGS_RESPONSE_BODY=true
   ```

2. Publish and run their migrations. Tokens also need
   [Laravel Sanctum](/tokens#installation).

   ```bash
   php artisan vendor:publish --tag=kinetix-webhooks-migrations
   php artisan vendor:publish --tag=kinetix-api-logs-migrations
   php artisan migrate
   ```

3. Log your API: add `kinetix.api-log` to its routes.

   ```php
   Route::middleware(['auth:sanctum', 'kinetix.api-log'])
       ->prefix('api/v1')
       ->group(function () { /* … */ });
   ```

4. Decide who sees what (below), and mount the component on a page of yours:

   ```vue
   <script setup lang="ts">
   import KinetixDevelopers from '@/components/kinetix/KinetixDevelopers.vue';
   </script>

   <template>
       <KinetixDevelopers />
   </template>
   ```

## Who sees each tab

| Tab | Shown when |
|---|---|
| Overview | the user may open any log: calls, failures, median and 95th percentile duration, and what failed, over the last hour, 24 hours, 7 or 30 days |
| API tokens | `kinetix.tokens.enabled`; each user sees only their own |
| Webhooks | `kinetix.webhooks.enabled` and the user has `webhooks.manage` |
| Logs | any log is open to the user: `webhooks.manage` for deliveries, `viewKinetixApiLogs` for API requests ([local only until you decide](/integration-logs#who-may-open-it)), `channels.manage` for the [calls providers make](/channels#a-log-of-what-providers-send) to messaging lines, when that log is on |

The component asks `GET {prefix}/developers`, which answers with those checks
for the current team. That only decides what is drawn: every module authorizes
its own requests again.

A check you add with `kinetix.module_middleware` (a plan, say) isn't read by
that endpoint. Leave the tab out with `sections`, or close the whole screen's
endpoint with `kinetix.module_middleware.developers`.

## Props

| Prop | Default | |
|---|---|---|
| `sections` | `['overview', 'tokens', 'webhooks', 'logs']` | Which tabs may show, in this order |
| `sectionParam` | `section` | The query param naming the open tab; `false` turns it off |
| `logParam` | `log` | The query param naming the open log; `false` turns it off |
| `referenceUrl` | `null` | A link to your API reference. Unset, it is the first [OpenAPI section](/docs) of the Docs module; `false` hides it |
| `labels` | `null` | [Texts of this screen](/wording#one-use-of-a-component) in place of Kinetix's, by key. They reach every tab |

With both params on, `?section=logs&log=api-9` opens that request: a link you
can send to someone in the same team.

## Teams

With `kinetix.teams` on, webhooks and the logs are the current team's; a link
to another team's log says it isn't available. Tokens belong to the user, and
to a team too when you [seal them to one](/tokens). With teams off, there is
one set for the whole app.
