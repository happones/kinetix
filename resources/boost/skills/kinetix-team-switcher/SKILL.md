---
name: kinetix-team-switcher
description: "A header dropdown to switch the active team. Convention-based and model-agnostic — resolves the user's teams + a switch URL each and shares them via kinetix_teams. Activates when adding a team/tenant switcher or multi-team UI."
license: MIT
metadata:
  author: happones
---

# Kinetix Team Switcher Development

## When to Apply

Activate this skill when:
- Adding a team / tenant / workspace switcher to the header.
- Surfacing the user's teams and an active-team indicator in the SPA.

## Documentation

For full details, reference `docs/team-switcher.md` (published at https://happones.github.io/kinetix/team-switcher).

## Key idea

Kinetix does **not** own your `Team` model. It reads the user's teams by the
convention you configure and builds a switch URL per team from your route; the
component just visits it. Switching itself stays in your app.

## Configuration

```php
'team_switcher' => [
    'enabled' => env('KINETIX_TEAM_SWITCHER_ENABLED', false),
    'teams_relation'   => 'teams',        // user → teams
    'current_relation' => 'currentTeam',  // user → active team
    'name_attribute'   => 'name',
    'switch_route'     => env('KINETIX_TEAM_SWITCH_ROUTE', 'teams.switch'), // route(name, $team->getRouteKey())
    'create_route'     => env('KINETIX_TEAM_CREATE_ROUTE'),                 // optional "New team"
    'labels'           => ['switch' => …, 'select' => …, 'create' => 'New account'], // keys or strings
    'redirect_after_create' => null, // route name | [Class::class, 'method'](team) → URL
    'logo'      => ['enabled' => false, 'attribute' => 'logo', 'disk' => null, 'resolver' => null, 'default' => null],
    'indicator' => ['enabled' => false, 'attribute' => null, 'colors' => [], 'resolver' => null,
                    'icon' => null, 'icons' => [], 'enum_icons' => false, 'icon_resolver' => null],
    'max_teams'       => 20,     // teams in the prop; null = all
    'search_column'   => null,   // null = name_attribute (must be a real column)
    'search_throttle' => '60,1', // 'attempts,minutes'; false = off
],
```

- **Left — the logo**: `logo` (URL or a path on `disk`); without one, `default`
  (a Lucide icon name, or an image URL/path), then the initials. A broken
  image falls back the same way.
- **Right — the indicator**: a dot in the color of the team's type —
  `indicator.attribute` as an enum's `getColor()`, a value `colors` maps, a CSS
  color, or a status name → theme token. An icon replaces the dot via `icon`
  (every team), `icons` (per type), `enum_icons` (the enum's `getIcon()`) or
  `icon_resolver`. Collapsed sidebar: the dot rides on the logo's corner.
- `resolver`s are callable arrays receiving the team and win over the
  attribute. Never closures in config.
- **After create**: in your create action,
  `redirect(KinetixTeams::redirectAfterCreate($team, route('teams.edit', $team)))`.

You provide `teams.switch` (e.g. a controller calling `$user->switchTeam($team)`).

## Backend

- `TeamSwitcherManager::payload()` → `{ enabled, teams:[{id,key,name,url,current,
  initials,logo,logoIcon,accent,icon}], current:{id,name,initials,logo,logoIcon,accent,icon}|null,
  createUrl, switchMethod, labels }`. `url` is `null` when the switch route is
  missing (graceful). Empty for guests / when disabled.
- Shared on every Inertia response as `kinetix_teams`.
- **Membership (REQUIRED).** `KinetixTeams::currentTeamKey()` resolves the
  `{current_team}` (or `{team}`) segment through `teams_relation` and aborts
  404 for a team the user isn't in. A host `Route::bind` / `Route::model`
  that binds the segment to a model goes through the SAME check
  (`$relation->getQuery()->where(qualified key, $team->getKey())->exists()`);
  no user or no relation → the key is trusted, like the scalar path. Never
  return a bound model's key without it, and never use the `current_team_id`
  fallback of `userBelongsTo()` for a URL segment.
- **Display code never aborts.** Every `kinetix_*` shared prop runs inside
  `KinetixTeams::withoutAborting()`: a URL naming a team that isn't the
  user's gives it no team (`kinetix_config.team_id` null) instead of a 404,
  because an error page renders the shared props for the URL that failed and
  a 404 thrown there is uncaught (fatal). Host shared props and layouts use
  `currentTeamKeyOrNull()` / `currentTeamOrNull()`. Nothing is memoized for
  the refused team, so the strict read still aborts. Data and authorization
  keep `keyFor()` / `currentTeam()` (strict).
- **Which route parameters are the team.** `{current_team}` always, plus
  `kinetix.tenancy.team_parameters` (default `['team']`), plus a parameter a
  route declares with the `kinetix_team_parameter` action key (the Billing
  routes declare `team`). Read them through `KinetixTeams::teamParameters()`,
  `routeSegment()` and `routeSegmentFor($name)`, never
  `$request->route('team')` by hand. A host whose `{team}` names a public
  business page sets `team_parameters` to `[]`, so non-members are not 404'd.
- **Resolve the team with `KinetixTeams::keyFor($module)` /
  `KinetixTeams::currentTeam()` (REQUIRED), never by hand.** The resolution is
  memoized per request, user and segment, so asking again is free; a 404 is
  never stored. After changing a user's membership and re-checking in the same
  request, call `KinetixTeams::forgetCurrentTeam()`.
- **Cap.** The prop carries at most `max_teams` teams (the current team always
  included) plus `total`, `truncated` and `searchUrl` (set only when
  truncated). `GET {prefix}/team-switcher/teams?q=` (`kinetix.team-switcher.search`)
  searches the user's OWN teams relation only → `{ teams, truncated }`;
  `current` is always false there (compare ids). Never widen it to all teams.
- `kinetix_teams` can be kept by the browser between visits (inertia-laravel 3):
  add it to `kinetix.shared_props.once`. It refreshes on a team switch, a full
  load, `once_ttl` and `KinetixSharedProps::refresh()` — call that after your
  own team writes.

## Frontend

```vue
<KinetixTeamSwitcher />                                          <!-- header button -->
<KinetixTeamSwitcher variant="sidebar" keep-page side="right" /> <!-- replaces the starter kit's -->
<KinetixTeamSwitcher variant="header" keep-page align="end" />
```

`<KinetixTeamAvatar :team>` draws a team's mark alone; `#create="{ label }"`
gets the configured create label.

`Users` + current-team-name trigger → dropdown of teams (active marked) + an
optional "New team". `useKinetixTeams()` → `{ teams, current, createUrl,
switchTeam }`; `switchTeam(team)` visits `team.url` (no-op for the current team).
i18n `teams_switch/select/new`.

- `keep-page` (or `switchTeam(team, { keepPage: true })`): after switching, reopen
  the same page for the new team (`/acme/x` → `/beta/x`); each team carries its
  route `key`. An app served from a folder keeps it (`/portal/acme/x` →
  `/portal/beta/x`, from `kinetix_config.base_path`).
- Truncated list → the menu opens on a labelled search box (debounced, aborts
  the previous request, announces the result count, ArrowDown into the list,
  typed keys never reach the menu's type-ahead). Not truncated → the plain
  list, unchanged. `useKinetixTeamSearch({ url, currentId })` → `{ query,
  results, moreResults, searching, error, reset }` for a custom switcher.
  i18n `teams_search`, `teams_search_empty`, `teams_search_results`,
  `teams_showing`.
- `#trigger="{ current }"` replaces the button (e.g. a sidebar menu button);
  `#create` replaces "New team" (e.g. an item opening your modal);
  `side` / `align` place the menu.

## No team (`kinetix.team-required`)

- Middleware alias `kinetix.team-required`, after `auth`: a signed-in user in no
  team (teams relation empty, or no `current_team_id` without one) is
  redirected to `no_team.redirect` (null = Kinetix's page `kinetix.teams.none`,
  `GET {prefix}/no-team`; or a route name without parameters, a path, or
  `[Class::class, 'method']` given `$user`). JSON → 409 `{message, url}`. Guests,
  teams off and the destination itself pass. Teams off: no route.
- Page `no_team.view` (default `Kinetix/NoTeam`) → `<KinetixNoTeam />` (props
  from the page: `account`, `invitations: KinetixNoTeamInvitation[]`,
  `createUrl`, `logoutUrl`; `#actions` slot). Invitations: Membership on,
  pending, not expired, same normalized email, VERIFIED email only, max 20;
  `no_team.invitations` false hides them. `createUrl` = `team_switcher.create_route`
  unless `no_team.create` false.
- Revoke moves a member off their current team (to their lowest-key team, or
  null) once `detach_member` removed them; `membership.reset_current_team`
  false turns it off.
- i18n `no_team_*`.
