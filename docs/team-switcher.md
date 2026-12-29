# Team Switcher

A header dropdown to **switch the active team**. The official Laravel starter kit
has no teams concept, so this is a complete Kinetix feature — but Kinetix does
**not own your `Team` model**. It resolves the user's teams _by convention_ and
shares them (each with a ready-made switch URL) via the `kinetix_teams` Inertia
prop; the component just visits that URL. So it works with whatever switch route
your app already has.

<Screenshot name="team-switcher" alt="Team switcher dropdown" />

---

## Installation

Enable it and point the config at the relations/routes your app uses:

```php
'team_switcher' => [
    'enabled' => env('KINETIX_TEAM_SWITCHER_ENABLED', false),

    // Relations on the user model.
    'teams_relation'   => 'teams',        // → the user's teams
    'current_relation' => 'currentTeam',  // → the active team

    // Team display label attribute.
    'name_attribute' => 'name',

    // Route to switch teams (receives the team's route key — slug when the
    // model defines getRouteKeyName()). The starter-kit convention is below.
    'switch_route' => env('KINETIX_TEAM_SWITCH_ROUTE', 'teams.switch'),

    // Optional "New team" route.
    'create_route' => env('KINETIX_TEAM_CREATE_ROUTE'),
],
```

Kinetix reads `auth()->user()->teams` and `->currentTeam`, builds a switch URL
per team with `route('teams.switch', $team->getRouteKey())`, and shares the lot.
You provide the switch route and the logic that sets the current team — Kinetix
never touches your team pivot or tenancy.

The switch route can take any verb: the switcher visits it with the one it
declares (the starter kit's `teams.switch` is a `POST`), shared as
`kinetix_teams.switchMethod`.

::: tip Already have a switch route?
If your app (or your template) defines `teams.switch` — e.g. a controller calling
`$user->switchTeam($team)` — you're done: set `switch_route` to its name and the
switcher visits it.
:::

---

## The component

```vue
<script setup lang="ts">
import KinetixTeamSwitcher from '@/components/kinetix/KinetixTeamSwitcher.vue';
</script>

<template>
    <KinetixTeamSwitcher />
</template>
```

It shows the current team with its mark — a logo, or its initials — and the
dropdown lists every team the same way (the active one checked), plus a **New
team** entry when `create_route` is set. Selecting a team visits its switch
URL; the already-active team is a no-op.

`variant` dresses the trigger for where it sits, so it replaces a starter kit's
own switcher without a wrapper:

```vue
<!-- In the sidebar: a full-width row; collapsed to icons, only the mark. -->
<KinetixTeamSwitcher variant="sidebar" keep-page side="right" />

<!-- In a header: a compact item. -->
<KinetixTeamSwitcher variant="header" keep-page align="end" />
```

`button` (the default) is an outlined header button.

<Screenshot name="team-switcher-sidebar" alt="Sidebar team switcher: each team with its logo or default icon and a dot in its type's color" />

`useKinetixTeams()` exposes `{ teams, current, createUrl, labels, switchTeam }`
for a custom UI; `<KinetixTeamAvatar :team="team" />` draws a team's mark and
`<KinetixTeamIndicator :team="team" />` its indicator on their own.

### A team's logo and color indicator

Telling teams apart by name alone gets hard past a few. Each row can show the
team's **logo** on the left and, on the right, an **indicator**: a small dot in
the color of the team's type — an industry, a plan, an environment. Both are
turned on in `config/kinetix.php`:

```php
'team_switcher' => [
    // …
    'logo' => [
        'enabled'   => true,
        'attribute' => 'logo_path',   // a URL, or a path on `disk`
        'disk'      => 'public',
        'resolver'  => null,          // or [TeamLogos::class, 'for'] → URL|null
        'default'   => 'building-2',  // no logo: a Lucide icon, or an image URL/path
    ],
    'indicator' => [
        'enabled'   => true,
        'attribute' => 'industry',    // an enum with getColor(), or a value…
        'colors'    => [              // …this map turns into a color
            'retail'     => '#16a34a',
            'healthcare' => 'info',   // a status name follows the theme
        ],
        'resolver'  => null,          // or [TeamColors::class, 'for'] → color|null
    ],
],
```

- **The logo:** a team without one shows `default` — a Lucide icon name, or an
  image (a URL, a root path, or a path with an image extension on `disk`) —
  and, with no default either, its initials. A logo that fails to load falls
  back the same way.
- **The indicator's color** is any CSS color (`#hex`, `oklch()`, `var(--x)`)
  or one of Kinetix's status names (`primary`, `success`, `warning`, `danger`,
  `info`, `gray`), which follow light and dark mode. Anything else is ignored.
  When the sidebar collapses to icons, the dot moves to the logo's corner.
- **An icon instead of the dot**, in the same color:

    ```php
    'indicator' => [
        // …
        'icon'          => 'sparkles',                // for every team
        'icons'         => ['retail' => 'store'],     // per type, winning over `icon`
        'enum_icons'    => true,                      // the enum's own getIcon()
        'icon_resolver' => [TeamIcons::class, 'for'], // wins over all of them
    ],
    ```

  Icons are names from Kinetix's icon set; register any other once with
  `registerIcons()` (see [Icons](icons.md)).
- **A resolver** is a callable array (`[Class::class, 'method']`) receiving
  the team; it wins over the attribute. Closures in config break
  `config:cache`.

### Your app's words

A "team" may be an account, a store, a workspace. Name it in `labels` —
translation keys or plain strings:

```php
'labels' => [
    'switch' => 'Switch account',
    'select' => 'Choose an account',
    'create' => 'New account',
],
```

That names the switcher only. To rename "team" in every Kinetix text, set
[`kinetix.translations.terms`](/wording#what-you-call-a-team); the switcher
follows it while `labels` keeps its defaults.

The `#create` slot receives it as `label`, so your own create item says the
same.

### Where creating a team lands

Kinetix doesn't own your create action, but it can decide where it lands.
Set `redirect_after_create` to a route name (given the team's route key) or a
callable array receiving the team and returning a URL, and read it in your
action:

```php
use Happones\Kinetix\Support\KinetixTeams;

$team = $createTeam->handle($request->user(), $request->validated('name'));

return redirect(KinetixTeams::redirectAfterCreate($team, route('teams.edit', $team)));
```

Unset, your own default (the second argument) applies.

---

### Staying on the page, your trigger, your "New team"

```vue
<KinetixTeamSwitcher keep-page side="right">
    <!-- Your own trigger, e.g. a sidebar menu button. -->
    <template #trigger="{ current }">
        <SidebarMenuButton>{{ current?.name }}</SidebarMenuButton>
    </template>

    <!-- Your own "New team" item, e.g. one that opens your modal. -->
    <template #create>
        <CreateTeamModal>
            <DropdownMenuItem @select.prevent>New team</DropdownMenuItem>
        </CreateTeamModal>
    </template>
</KinetixTeamSwitcher>
```

| Prop / slot              | What it does                                                                                                                                                            |
| ------------------------ | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `keep-page`              | After switching, reopen the current page for the new team: `/acme/products/7` becomes `/beta/products/7`. A page outside the team segment is left to your switch route. |
| `variant`                | `button` (default), `sidebar` or `header` — the trigger for where it sits                                                                                               |
| `side` / `align`         | Where the menu opens (`bottom` / `start` by default)                                                                                                                    |
| `#trigger="{ current }"` | Replaces the button; it becomes the menu's trigger                                                                                                                      |
| `#create="{ label }"`    | Replaces the "New team" item, which otherwise visits `create_route`; `label` is your `labels.create`                                                                    |

Each team in `kinetix_teams` carries its `key` (its route key, as it appears in
URLs), and `useKinetixTeams().switchTeam(team, { keepPage: true })` does the
same from your own component. An app served from a folder keeps it:
`/portal/acme/products` becomes `/portal/beta/products`.

## Someone with no team {#no-team}

A signed-in user can belong to no team at all: their access was revoked
everywhere, or they signed up and never created or joined one. Instead of a 403
or a 404, send them to a page that says so and offers what they can do.

Add the `kinetix.team-required` middleware to the routes a signed-in user
reaches first, after `auth`: your dashboard redirect, your `{current_team}`
group.

```php
Route::prefix('{current_team}')
    ->middleware(['auth', 'verified', 'kinetix.team-required', EnsureTeamMembership::class])
    ->group(function () {
        // ...
    });
```

It costs one `exists` query per request. Someone in at least one team
passes. Someone in none is redirected; a JSON
request gets a `409` with `{ message, url }`. Guests pass (leave them to
`auth`), and with `kinetix.teams` off the middleware does nothing and the page
isn't registered: without teams nobody is "in no team".

"In a team" means a row in the `team_switcher.teams_relation` relation or,
without that relation, a `current_team_id`.

### The page

By default they land on Kinetix's page, `GET {prefix}/no-team` (route
`kinetix.teams.none`), which renders the Inertia page named by
`no_team.view`. Create that page file at
**`resources/js/pages/Kinetix/NoTeam.vue`**. The component reads its props
from the page, so it can be this short:

```vue
<script setup lang="ts">
import KinetixNoTeam from "@/components/kinetix/KinetixNoTeam.vue";
</script>

<template>
  <div class="min-h-svh flex items-center justify-center p-6">
    <KinetixNoTeam>
      <template #actions>
        <a href="mailto:support@example.com">Contact support</a>
      </template>
    </KinetixNoTeam>
  </div>
</template>
```

It shows, from the props the controller passes:

| Prop          | What it is                                                                                                                                   |
| ------------- | -------------------------------------------------------------------------------------------------------------------------------------------- |
| `account`     | The signed-in account (email, else username, phone or name), so the page says which account has no team                                       |
| `invitations` | Their pending invitations (`KinetixNoTeamInvitation`: `id`, `team`, `role`, `url`), each with a link to its invitation page, where they accept |
| `createUrl`   | **Create my team**: your `team_switcher.create_route`. `null` (no button) without one, or with `no_team.create` false                       |
| `logoutUrl`   | **Sign out**, posting to your `logout` route when it exists                                                                                  |

The `actions` slot adds your own buttons below Kinetix's. Someone who does have
a team and opens the page is sent to `/`.

Invitations are listed only when the Membership module is on, and only for a
**verified** email: a `MustVerifyEmail` user with `hasVerifiedEmail()`, or
otherwise a filled `email_verified_at`. An account that merely typed an address
never sees what was sent to that mailbox. They match the account's email
exactly (normalized), skip expired and revoked ones, and are capped at 20.
Opening one leads to the invitation page, which still checks that the
signed-in account is the invited one before accepting. Set
`no_team.invitations` to false to hide them.

### Your own destination

```php
// config/kinetix.php
'no_team' => [
    // null = Kinetix's page; or a route name, a path, or [Class::class, 'method'] given ($user).
    'redirect'    => env('KINETIX_NO_TEAM_REDIRECT'),
    'view'        => env('KINETIX_NO_TEAM_VIEW', 'Kinetix/NoTeam'),
    'invitations' => true,
    'create'      => true,
],
```

A route name is built without parameters: there is no team to fill one with.
`kinetix:doctor` warns when the route needs some, and when the value is
neither a route name nor a path (a path starts with `/`). A callback receives the user
and returns a URL, for example to send a new sign-up to your onboarding wizard
and a revoked member to a "contact your administrator" page. The destination
itself is never redirected, so it can sit behind the middleware too.

### When access is revoked

Revoking a member with Kinetix's Membership module (the members screen or
`KinetixMembership::revoke()`) removes their role and runs your
`detach_member` callback. If the team they lose was their current team, Kinetix
then moves them to another of their teams (the lowest key), or to none, so
your dashboard redirect doesn't send them back to a team they've left. With no
team left, `kinetix.team-required` sends them to this page. See
[Revoking from code](./membership.md#revoking-from-code).

---

## Building team-aware links

The same composable is how you link between **your own** pages in a multitenant
app — `teamUrl()` prefixes a path with the active team's segment:

```vue
<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useKinetixTeams } from '@/composables/useKinetixTeams';

const { teamUrl, currentTeamKey } = useKinetixTeams();
</script>

<template>
    <Link :href="teamUrl('/projects')">Projects</Link>
    <!-- /acme/projects -->
</template>
```

|                  |                                                                                                         |
| ---------------- | ------------------------------------------------------------------------------------------------------- |
| `teamUrl(path)`  | The path prefixed with the active team segment; unchanged when teams are off, and never double-prefixed |
| `currentTeamKey` | The raw segment (`'acme'`), or `null` when teams are off                                                |

Two reasons to prefer it over hand-built strings:

- The segment is the team's **route key** (`getRouteKey()` — a slug or uuid when
  the model defines one), **not** the `id` you get from `current`. Interpolating
  `current.id` produces URLs that 404 as soon as teams are slug-routed.
- It is driven by the **server's** resolution of the current request, so a link
  rendered on `/beta/...` points at `beta` even when the user's stored
  `currentTeam` is something else.

Unlike the switcher, linking only needs `kinetix.teams` — `team_switcher.enabled`
is not required.

## The team in the URL must be the user's

Every team-scoped Kinetix endpoint resolves the `{current_team}` segment
through the user's teams relation (`team_switcher.teams_relation`), and a team
the user doesn't belong to answers **404**. That holds when your app binds the
segment to its team model itself, too:

```php
Route::bind('current_team', fn (string $slug) => Team::where('slug', $slug)->firstOrFail());
```

The bound model is checked against the same relation before its key is used,
so binding the segment never opens another team's data. Without a user or a
teams relation, the key is used as is (membership is then your middleware's
job), the same as for an unbound segment.

::: warning Upgrading from 0.273 or earlier
A bound `{current_team}` model used to skip the membership check, so a user
could read another team's data by changing the URL. If your users reach teams
they are not members of on purpose (support staff, say), they now get a 404
there; add them to the relation, or handle those routes outside Kinetix.
:::

### Your own `{team}` routes

Besides `{current_team}`, Kinetix reads a `{team}` parameter as the team (the
Billing routes use that name, and so do apps that predate the rename), with the
same membership check. If `{team}` on your own routes names something else,
such as the business behind a public client link (`/c/{team}`), a signed-in
user who is not a member of that business gets the 404 wherever Kinetix
resolves the team: the permission team middleware on the whole `web` group,
the team switcher, a Kinetix component on the page. Tell Kinetix which
parameters carry the team:

```php
// config/kinetix.php
'tenancy' => [
    // Read besides {current_team}. Default ['team']; [] = only {current_team}.
    'team_parameters' => [],
],
```

With `[]`, `{team}` is never read as the panel team: on that page the team is
the user's current team, as on a route without a team segment. `{current_team}`
keeps its 404, and the Billing routes keep their `{team}` (they declare it
themselves). A host that names its team parameter differently lists it here
(`['business']`). `KinetixTeams::teamParameters()` returns the parameters read
on the current request, and `KinetixTeams::routeSegment()` the segment found.

## Resolving the team in PHP

Scope data with `KinetixTeams::keyFor($module)`; when you need the team model
itself, use `KinetixTeams::currentTeam()`. Both go through the same
resolution and membership check, never `auth()->user()->currentTeam` by hand
(that ignores the URL's team):

```php
use Happones\Kinetix\Support\KinetixTeams;

$teamId = KinetixTeams::keyFor('settings');   // null when the module isn't team-scoped
$team   = KinetixTeams::currentTeam();        // the URL's team (or the user's current one)
```

The answer is memoized per request: the first call looks the team up, every
later one (every scoped query, settings read and shared prop of the request)
reuses it. The memo is kept per user and per segment, so another user or
another team on the same request resolves again, and a 404 is never stored.
It is dropped between queued jobs and Octane requests.

If your code changes the user's team membership and checks it again within
the same request, forget the memo first:

```php
$team->users()->detach($user);
KinetixTeams::forgetCurrentTeam();
```

Kinetix does this itself after the membership module's `attach_member` and
`detach_member` callbacks. Switching teams needs nothing: the memo follows the
URL's segment.

### Display code: no team instead of a 404

An error page renders your layout and the shared props for the very URL that
failed. When that URL names a team that isn't the user's (another team, or an
old slug after the team was renamed), a 404 thrown while rendering the 404 is
not caught, and PHP ends the request with a fatal error. So every `kinetix_*`
shared prop resolves the team without aborting: on such a URL they get no team
(`kinetix_config.team_id` is `null`, team-scoped feeds are empty), the same as
for a user without a team. The membership check stays where it answers the
request: route middleware and every data read through `keyFor()` /
`currentTeam()`.

Do the same in your own shared props and layout code:

```php
// HandleInertiaRequests::share()
'teamId' => fn () => KinetixTeams::currentTeamKeyOrNull(),
'team'   => fn () => KinetixTeams::currentTeamOrNull()?->only(['id', 'name']),

// or around code that reads the team several times
KinetixTeams::withoutAborting(fn () => $this->sidebar());
```

Nothing is remembered for the refused team, so a later `currentTeamKey()` on
the same request still answers 404. A page whose route has no membership
middleware is no longer 404'd by the shared props alone: give team routes a
middleware that resolves the team (`SetPermissionsTeam` does), or read the
team through `keyFor()` / `currentTeam()` in the controller.

## Teams on subdomains

By default the team rides in the path (`/acme/projects`). To serve each team on
its own subdomain (`acme.example.com/projects`), set the apex domain:

```php
// config/kinetix.php
'tenancy' => [
    'domain' => env('KINETIX_TENANCY_DOMAIN'), // 'example.com'
],
```

With teams on, every team-scoped Kinetix route then registers on
`{current_team}.{domain}` (the billing routes on `{team}.{domain}`) instead of
under a `{current_team}/` prefix. The parameter keeps its name, so `route()`,
`KinetixTeams::currentRouteKey()` and the permission team middleware work the
same in both modes. Register your own team routes the same way —
`KinetixTeams::routes($middleware)` returns a group bound to the team's host
in this mode and a plain one otherwise, and `KinetixTeams::routePrefix()` drops
the team segment from the prefix.

On the client, `kinetix_config.route_prefix` loses its team segment (the
endpoints are called on the team's own host), `kinetix_config.team_in_host` is
`true`, and `teamUrl()` returns paths unchanged. Switching to a team on another
host loads it outright: an Inertia visit is an XHR and cannot follow a
redirect to another origin.

The session has to be shared across the subdomains: set `SESSION_DOMAIN` to
`.example.com`. Leave the domain null locally to keep `/acme/...` paths, where
there is no wildcard DNS.

---

## Shared prop

`kinetix_teams` is shared on every Inertia response:

```ts
{
  enabled: boolean,
  teams: { id, name, url: string | null, current: boolean }[],
  current: { id, name } | null,
  createUrl: string | null,
  total?: number,            // how many teams the user belongs to
  truncated?: boolean,       // `teams` holds fewer than `total`
  searchUrl?: string | null, // set only when truncated
}
```

`url` is `null` when the configured switch route doesn't exist, so the switcher
degrades gracefully. The payload is empty (`enabled: false`) for guests or when
the feature is off.

### Long team lists

An agency or support user can belong to hundreds of teams. Shipping all of
them on every navigation costs about 190 bytes per team, so the shared list is
capped:

```php
'team_switcher' => [
    // How many teams the prop carries. null = all of them.
    'max_teams' => 20,

    // The column the search matches. null = `name_attribute`, which then
    // has to be a real column (not an accessor).
    'search_column' => null,

    // Searches per user: 'attempts,minutes'. false turns the limit off.
    'search_throttle' => '60,1',
],
```

- The current team is always in the list, even when it falls beyond the cut.
- When the list is cut, `truncated` is `true`, `total` says how many teams the
  user has, and `searchUrl` points at the search endpoint.
- Set `max_teams` to `null` to share every team, as before.

When the list is truncated, `<KinetixTeamSwitcher>` opens on a search box:

- Typing searches the user's **own** teams (`GET {prefix}/team-switcher/teams?q=…`,
  route `kinetix.team-switcher.search`). Requests are debounced, and a newer
  query cancels the one in flight.
- The results replace the list; clearing the box brings the shared list back.
- The number of results is announced to screen readers, and the menu says
  "Showing 20 of 48 teams" under the list.
- Arrow Down moves from the box into the list, and Arrow Up on the first team
  goes back to the box. Typed keys never trigger the menu's type-ahead.

Without truncation the menu is exactly the plain list.

The endpoint answers `{ teams: KinetixTeamOption[], truncated: boolean }` with
the same team shape as the prop (`current` is always `false`: compare ids with
`kinetix_teams.current.id`). It never returns a team the user isn't a member
of, sends `Cache-Control: no-store`, and answers 429 when the user searches too
fast. A custom switcher can call it through `useKinetixTeamSearch()`:

```ts
import { useKinetixTeams, useKinetixTeamSearch } from '@/composables/useKinetixTeams'

const { current, searchUrl } = useKinetixTeams()
const { query, results, moreResults, error } = useKinetixTeamSearch({
    url: () => searchUrl.value,
    currentId: () => current.value?.id,
})
// Bind `query` to an input; `results` is null while the box is empty.
```

### Keeping the list between visits

The team list goes out on every visit by default. With inertia-laravel 3 you
can let the browser keep it, which saves the teams query and about 190 bytes
per team on every navigation:

```php
// config/kinetix.php
'shared_props' => [
    'once' => [/* the default set, */ 'kinetix_teams'],
],
```

The kept list is sent again when the user switches team (the team's route key
is part of the prop's key), on a full page load, after `once_ttl` seconds and
when you call `KinetixSharedProps::refresh()`. A team created, renamed or
joined in another tab or by someone else shows up after one of those. After
your own team writes, call `\Happones\Kinetix\Support\KinetixSharedProps::refresh()`.
