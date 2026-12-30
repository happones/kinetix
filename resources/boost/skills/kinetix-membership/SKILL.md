---
name: kinetix-membership
description: "Handles admin-provisioned membership — adding members by email + role, password activation via signed links, an assignable-role allow-list, and the members directory UI. An alternative to self-serve team invitations. Activates when provisioning members, wiring activation, gating member endpoints, or rendering the membership UI."
license: MIT
metadata:
  author: happones
---

# Kinetix Membership Development

## When to Apply

Activate this skill when:
- Enabling the admin-provisioned onboarding model instead of self-serve team invitations.
- Provisioning members (email + role) and wiring the password-activation flow.
- Gating the `members.*` endpoints/UI, or constraining which roles a provisioner may assign.
- Rendering the membership UI (`<KinetixMemberList>`, `<KinetixMemberProvisioner>`, `<KinetixMemberActivation>`) or using the `useKinetixMembers` composable.
- Attaching activated users to the host app's own team pivot via `attach_member` / `detach_member`.

## Provisioning modes (members with no email address) — REQUIRED reading

Two axes, BOTH defaulting to today's behavior:

```php
'provisioning' => 'activation',  // | 'direct'
'delivery'     => 'mail',        // | 'manual'
'identifier'   => 'email',       // | 'username' | 'phone'
```

- **`activation`** (default) — no `User` until the person sets their own
  password. The invariant: no password-less accounts pile up.
- **`direct`** — the `User` is created immediately with a temporary password.
  GIVES UP that invariant in exchange for working with NO delivery channel,
  which is the point when staff have no email address. Provision goes straight
  to `active`.
- **`manual`** delivery sends nothing and returns the credential ONCE.
- **`sms`** delivery texts the link to the member's phone over
  `membership.sms_channel`.

### Rules

- **The credential is shown exactly once.** It is hashed into the user record;
  there is no reading it back. `POST {prefix}/members/{provision}/credential`
  always REGENERATES (the old one stops working). Never add a "reveal" that
  retrieves.
- **`members.credentials` is a separate ability** from `members.provision` —
  handing over a credential means being able to become that person. A new
  password for an existing member also passes the impersonation escalation
  guard: 403 `members_credential_forbidden` for a
  super-admin target, a target in a team the actor isn't in, a target holding
  a `membership.protected_permissions` entry (default `roles.manage`) the
  actor lacks in any of their teams (via `team_switcher.teams_relation`, which
  must return EVERY team incl. owned ones), or a target owning a team the actor
  doesn't own. Blocked while impersonating.
- **`direct` requires `credentials.enabled`**, or the forced first-login change
  never happens and the admin-chosen password works forever. Boot warning +
  `kinetix:doctor`.
- **`membership.identifier` must be in `credentials.identity.fields`** or
  Kinetix falls back to `email` — provisioning someone under an identifier
  nobody can sign in with is a directory entry, not an account.
- **Identifiers are normalized** through the same resolver the login uses
  (`KinetixIdentity::normalize`), so one phone number cannot become two
  provisions.
- **Existing accounts (`membership.existing_users`, default `invite`).** An identifier that already has an account (looked up like sign-in) never gets a second account or a password. `invite`: the provision stays pending with no user, the notification's `$kind` is `MemberNotificationKind::Invitation`, and the activation page asks them to sign in, then accept (only the account owning the identifier can). `attach`: joined at once (`MemberActivated` with `direct: true`, an `Added` notice). `reject`: 422 `kinetix.members_existing_account`. Applies to `direct` provisioning too (a link, never a temporary password). Already in this team → 422 already member. Checked again at acceptance, so an account created after the invite never duplicates. `attach_member` runs for existing accounts too (`$user->wasRecentlyCreated` tells them apart).
- **Email verified on activation:** the link that went to the mailbox carries a signed `via=mail`. Activating or accepting through it calls `markEmailAsVerified()` (and fires `Verified`) on a `MustVerifyEmail` user whose email is the invited one. Handed or SMS links don't.
- **`store()` stays `updateOrCreate`** for pending/revoked rows. An existing
  Active row is a 422 `members_already_member` — never reset an active member
  to pending (it drops `user_id` and breaks revoke). A Revoked row keeps its
  old `user_id` but is not a member: re-inviting resets it to pending and the
  account goes through `existing_users` (still in the team → 422 already
  member).
- **Use `identifier` for display**, not `email` — it is whichever field carries
  it. `email`/`username`/`phone` travel alongside.

### SMS delivery

NEVER hardcode an SMS provider. Vonage/Twilio/local gateways each define their
own channel AND their own message object; the choice is a business decision
about coverage and price. Kinetix routes over `membership.sms_channel` and ships
the TEXT (`smsContent()`); the host subclasses the notification and points
`membership.activation_notification` at it:

```php
class SmsActivation extends MemberActivationNotification
{
    public function toVonage(object $notifiable): VonageMessage
    {
        return (new VonageMessage)->content($this->smsContent());
    }
}
```

A missing `to{Channel}()` would throw inside a QUEUED job at send time — nobody
sees it and the member never gets their link. Kinetix checks the method exists
first and falls back to handing the link over; `kinetix:doctor` errors on it.
Same fallback when the member has no phone on file. Keep `smsContent()` short:
a signed URL is long and every extra character risks a second billable segment.

## Custom member fields — REQUIRED reading

Extra data about a member (a flag, a few inputs, branches) comes from a host
class: `'fields' => \App\Kinetix\MemberBranches::class` in `membership`. It
extends `Happones\Kinetix\Membership\MemberFields` and has three methods:
`schema($context)` (Kinetix form components), `values($user, $context)` (read
back an ACTIVE member) and `apply($user, $provision, $values, $context)`
(write). Pending values are JSON on the provision; at activation (or direct
provisioning) `apply()` runs inside the transaction that creates the user, and
the JSON is cleared: the host is the source of truth from then on.

### Rules

- **A class-string, never a closure** (`config:cache`). `kinetix:doctor` flags a
  closure, a class that is not a `MemberFields`, and a missing column.
- **Run the migration**: `vendor:publish --tag=kinetix-membership-migrations`
  then `migrate` adds `kinetix_member_provisions.fields`. Only apps adopting
  fields need it.
- **Never trust option ids.** Member forms are strict: Select, Radio and
  CheckboxList only accept their own options (Select and Radio one key, never
  a list), so resolve option lists for
  `$context->teamId`. A remote `searchUsing()` select is NOT constrained: add a
  team-scoped `Rule::exists()`.
- **Re-scope ids in `apply()`** by `$provision->team_id` (`whereKey(...)` on a
  team-scoped query). Activation happens later than validation, and a stored id
  may have disappeared: drop it, do not fail. `$values` is the full state, and
  keys may be missing.
- **Only touch this team's rows** (detach the team's branches that are no longer
  chosen, `syncWithoutDetaching` the rest), never another team's.
- **Edits keep what the actor cannot see.** A `disabled()` field keeps its current
  value. A field that is hidden for the actor, or inside a hidden `Section`/`Grid`/
  `Fieldset`, takes no rules and no submitted value, is not sent to the browser, and
  keeps its previous value on edit (so `apply()` still gets the full state); so does
  a stored key the schema does not know. Only a `visibleWhen`-hidden field is
  cleared. Reordering a list (TagsInput) alone is not a change for `MemberUpdated`.
- **`relationship()`** needs the relationship defined on `membership.user_model`.
- **Events carry PII**: `MemberProvisioned` and `MemberActivated` hold the field
  values, so a queued listener puts them in the queue payload and `failed_jobs`.
- **No secrets** in member fields (no write-only support: edit forms return the
  stored values). No `FileUpload`, `MediaLibrary`, `Repeater`, `TableRepeater`,
  `RichEditor` and no `live()`. `CheckboxList` is the multi-choice field.
- **A field grants nothing by itself**: enforce access in your policy,
  middleware or `Resource::getEloquentQuery()`. Exporters, importers, Spotlight,
  `relationship()`/`searchUsing()` selects, Kanban, Calendar, widgets and your
  own routes do NOT inherit `getEloquentQuery()`: scope each one.
- **Gating** is `members.update` (the same trust level as a role change);
  per-field restrictions go through `schema($context)`, where the actor is
  known (`disabled()`/hidden are enforced server-side).
- **Endpoints**: `GET {prefix}/members/{provision}/fields` returns the edit
  form; `PUT {prefix}/members/{provision}` accepts `{ role, fields? }`. Errors
  come as `fields.<name>`. An unchanged role is a no-op, so saving details does
  not fail because the current role left the allow-list.

### Lifecycle events

`MemberProvisioned`, `MemberActivated` (`direct` flag), `MemberUpdated`
(`previousRole`, `role`, `previousFields`, `fields`, `roleChanged()`,
`fieldsChanged()`) and `MemberRevoked` (actor null from code), in
`Happones\Kinetix\Membership\Events`. They implement `ShouldDispatchAfterCommit`
and `SerializesModels`, so a listener never sees a rolled-back change and queued
listeners are safe. Clean up what `apply()` wrote in a `MemberRevoked` listener
(or `detach_member`). `KinetixMembership::revoke($provision, $actor = null)` is
one transaction.

Activation, direct provisioning, edits and revokes are transactional now: a
throwing `attach_member`, `assign_role` or `detach_member` rolls back instead of
leaving an orphan user.

## Documentation

For full details, reference `docs/membership.md` (published at https://happones.github.io/kinetix/membership).

## Common integration mistakes

> **Diagnose first.** `php artisan kinetix:doctor` reports every silent
> misconfiguration in one shot (prefix, team scoping, teamless roles,
> `attach_member`, config closures, published-file drift, duplicated i18n
> bundles) and exits non-zero on errors.

Check these **first** — they are what actually breaks integrations, and each one
fails silently:

1. **Writing your own controller under the wrong prefix.** The module's endpoints
   live at `{current_team}/{kinetix.route_prefix}/members/…` (e.g.
   `/acme/_kinetix/members`) and `<KinetixMemberList>` calls them itself. A
   controller of yours at `{current_team}/members` is never invoked — the app
   registers only the *Inertia page* route. Verify with
   `php artisan kinetix:routes members` before writing any endpoint.
2. **Leaving `attach_member` at `null` in a teams app.** Kinetix assigns the role
   and never touches the host's team pivot, so activation succeeds and the member
   belongs to **no team** — in a team-routed app they can't reach any page. Kinetix
   logs a boot warning for exactly this combination.
3. **Redefining a `kinetix_*` Inertia prop.** `HandleInertiaRequests::share()` is
   merged **over** the package's shared props, so your own `kinetix_permissions`
   key silently replaces Kinetix's and the `members.*` gating in the UI collapses.
   Share your data under your own key.
4. **Seeding the assignable roles without team context.** Under team scoping a
   role created with no team id is global (visible in every team, super-admin
   editable only), so it won't behave like the team role you expected.
   `kinetix:permissions:sync` lists teamless roles.

5. **Writing a config callback as a closure.** `assignable_roles`,
   `attach_member`, `detach_member` and `assign_role` as `fn (...) => ...` make
   `php artisan config:cache` abort ("value at … is non-serializable"), i.e. the
   app can't deploy. Always use the serializable forms:
   `[SyncProvisionedMember::class, 'attach']` or an invokable class-string.
6. **A fixed `assignable_roles` list in a published config.** Configs published
   before v0.262 carry `['editor', 'viewer']`, which does NOT follow the Roles
   screen: roles created there never reach the member picker. Set it to `null`
   (the default) to link them; `kinetix:doctor` reports which one is in use.
7. **Trying to make a member super-admin.** The protected roles
   (`permissions.protected_roles`, `super-admin` by default) belong to the team
   owner and are stripped from the allow-list whatever it says — provisioning or
   changing a member to them is a 422. Don't work around it.
8. **Expecting an owner to hand out a platform role.** A role holding a
   platform-level ability (`users.impersonate`) is assignable only by a
   super-admin: for anyone else (owners included) it is dropped from the picker
   and the provision / role-change endpoints answer 422.

## Configuration

Enable the module in `config/kinetix.php` (opt-in, default off) and publish + run the migration:

```bash
php artisan vendor:publish --tag=kinetix-membership-migrations
php artisan migrate
```

```php
'membership' => [
    'enabled'           => env('KINETIX_MEMBERSHIP_ENABLED', false),
    'teams'             => env('KINETIX_MEMBERSHIP_TEAMS', false),
    'user_model'        => env('KINETIX_MEMBERSHIP_USER_MODEL', 'App\\Models\\User'),
    // The ONLY roles a provisioner may assign — the guard that keeps added
    // members from ever becoming admin. null (default) = the Roles screen's
    // roles for the team (team + global), else a fixed array or an invokable
    // class-string (config:cache-safe). Entries may be names or
    // ['name' => …, 'label' => …, 'description' => …]. Protected roles
    // (super-admin) are always removed.
    'assignable_roles'  => null,
    'activation_expiry' => env('KINETIX_MEMBERSHIP_ACTIVATION_HOURS', 72),
    'activation_view'   => env('KINETIX_MEMBERSHIP_ACTIVATION_VIEW', 'Kinetix/MemberActivation'),
    'redirect_after'    => env('KINETIX_MEMBERSHIP_REDIRECT', '/'),
    // Optional callables: fn ($user, MemberProvision $provision) => void
    'attach_member'     => null,
    'detach_member'     => null,
    // Roles from the app's own logic, not spatie: [Class, 'method'] receiving
    // ($user, ?string $to, ?string $from, MemberProvision $provision).
    // null $to removes, null $from grants. null (default) = spatie roles.
    'assign_role'       => null,
],
```

### Roles that don't come from Roles & Permissions

The member picker does NOT require the Roles screen. When the app already
decides what a member is (a pivot `role` column, a flag, another package),
point `assignable_roles` at an invokable returning
`[['name' => 'cashier', 'label' => __('Cashier'), 'description' => __('…')], …]`
and `assign_role` at the method that writes it. Kinetix then never calls
spatie for members (activation, direct provisioning, role change, revoke all
go through the callback), still enforces the allow-list server-side, and
still strips the protected roles.

---

Role labels in the picker: the catalog label, else `permissions.role_label`
(`[Class::class, 'method']`, `fn (string $name, $teamId): ?string`), else the
translated admin/editor/viewer presets (`RoleLabels::label()`), else the
humanized name.

## Invitation vs Provisioning

This module is an **alternative** to the starter-kit's self-serve team invitations,
not an extension of them. Use provisioning when admins should add people who never
own anything and never create a personal team — they only activate by setting a
password. Registration stays closed; the only way in is provisioning.

---

## Backend Usage

The module registers a `members` feature with the permission registry, so its
abilities appear in the permission matrix and `kinetix:permissions:sync`:
`members.viewAny`, `members.provision`, `members.update`, `members.revoke`.

Management endpoints, gated through Laravel's Gate like `roles.manage`. `{prefix}`
is `{current_team}/_kinetix` with teams on, `_kinetix` without — **never a path of
your own** (`php artisan kinetix:routes members` prints the resolved URIs):

| Method | Endpoint | Ability |
|---|---|---|
| `GET` | `{prefix}/members` | `members.viewAny` |
| `POST` | `{prefix}/members` | `members.provision` |
| `POST` | `{prefix}/members/{provision}/resend` | `members.provision` |
| `PUT` | `{prefix}/members/{provision}` | `members.update` |
| `DELETE` | `{prefix}/members/{provision}` | `members.revoke` |

Outside the members screen (admin panel, console, job), revoke with
`KinetixMembership::revoke($provision)`: role removed in the provision's team,
`detach_member` runs, provision kept as `revoked`. It checks no ability. A row
without `user_id` (a pending invite) is only marked revoked — NEVER look a user
up by its email (an invite to an existing user's address would strip their
role). `kinetix:doctor` warns about pending rows naming an existing team member
(pre-0.275 corruption) for the operator to review.

Activation endpoints are public but protected by a temporary signed URL (GET shows
the page, POST completes it — both share the same path so one signature covers both):

| Method | Endpoint |
|---|---|
| `GET` | `/members/activate/{provision}` (signed) |
| `POST` | `/members/activate/{provision}` (signed) |

**The allow-list is the security boundary.** A user who can `members.provision`
still cannot assign a role outside `membership.assignable_roles` — it is enforced
at provision **and** activation time (at activation against the *provision's*
team, since the signed URL carries no `{current_team}` segment). Kinetix assigns
the dynamic Kinetix role; it never touches the host's team pivot, so wire
`attach_member` — **required** once team scoping is on:

Teams that create their own roles in the Roles UI also need a **dynamic**
allow-list — a callback receiving the provision's team key instead of a static
array. **Write both as callable arrays, never closures**: a closure in a config
file makes `php artisan config:cache` fail, so a closure-based config is not
deployable.

```php
// config/kinetix.php → membership
'attach_member'    => [\App\Kinetix\SyncProvisionedMember::class, 'attach'],
'detach_member'    => [\App\Kinetix\SyncProvisionedMember::class, 'detach'],
'assignable_roles' => [\App\Kinetix\AssignableRoles::class, 'forTeam'],
```

```php
class SyncProvisionedMember
{
    public function attach(Model $user, MemberProvision $provision): void
    {
        if ($provision->team_id !== null) {
            Team::find($provision->team_id)?->users()->attach($user->getKey());
        }
    }
}

// Prefer the built-in resolver — it matches the Roles UI's visibility rule
// (the team's roles PLUS global team-NULL ones, minus protected roles):
//   'assignable_roles' => \Happones\Kinetix\Permissions\AssignableRoles::class,
// To withhold extra names, wrap it:
class AssignableRoles
{
    public function __invoke(int|string|null $teamId): array
    {
        return \Happones\Kinetix\Permissions\AssignableRoles::names($teamId, except: ['admin']);
    }
}
```

NEVER hand-write `where('team_id', $teamId)` here: it drops global (team-NULL)
roles — exactly where `KinetixRolesSeeder`'s presets live — leaving the invite
picker empty. The correct scope is `whereNull('team_id')->orWhere('team_id', $teamId)`
(what `AssignableRoles::query()` returns). An array is read as a callback only
when it is a `[class-string, method]` pair, so `['editor', 'viewer']` still
means a list of role names.

State machine: `update`/`resend` on a REVOKED provision and `resend` on an
ACTIVE one are 422s — re-provision deliberately. The activation mail is
`ShouldQueue`: without a running worker (or `QUEUE_CONNECTION=sync`) no invite
email is ever sent while the UI reports success.

---

## Frontend Usage

Components publish with `--tag=kinetix-components` and read the reactive
`kinetix_permissions` prop, so gate them with the same `{feature}.{ability}` keys.

### 1. Members directory (drop-in)

`<KinetixMemberList>` embeds the provisioning form (identifier field from
`membership.identifier`, optional name, role picker showing what the role
grants and that super-admin is the owner's) and lists members with joined /
invited / expiry dates, status filters with counts, role change (a role that
is no longer assignable stays listed, locked), resend, new link / new password
(the credential shown once, to copy) and revoke. Every action shows only when
the viewer holds its `members.*` ability:

```vue
<script setup lang="ts">
import { useKinetixCan } from '@/composables/useKinetixCan'
import KinetixMemberList from '@/components/kinetix/KinetixMemberList.vue'

const { can } = useKinetixCan()
</script>

<template>
  <KinetixMemberList v-if="can('members.provision')" />
</template>
```

For a custom layout, compose the presentational
`<KinetixMemberProvisioner :assignable-roles :roles :reserved-roles :identifier-type @submit>`
(`submit(identifier, role, name?)`) with the `useKinetixMembers()` composable
(`load`, `provision(identifier, role, name?)` → the provision with its one-time
`credential`, `issueCredential`, `resend`, `updateRole`, `revoke`, plus reactive
`provisions`, `assignableRoles`, `roles`, `reservedRoles`, `identifierField`,
`can`).

### 2. Activation page

Render `<KinetixMemberActivation>` from the page named by
`membership.activation_view` (default `Kinetix/MemberActivation`), forwarding the
`identifier`, `email`, `team`, `memberName` and `action` props the controller
passes (`memberName`, not `name`: apps share their own name under `name`).
The identifier is fixed (from the provision); the name field starts with the name
given at invitation (editable, required); the form posts back to the signed
`action` URL.

After activating, the member lands on the intended URL, else
`membership.redirect_after`: a path (default `/`), a route name (its
`{current_team}` / `tenancy.team_parameters` parameter filled with the
invitation's team route key), or `[Class::class, 'method']` given
`($user, MemberProvision $provision)` returning a URL. The team comes from the
invitation, never the session; an unbuildable route lands on `/` (reported).

---

## Composing with Permissions

Membership and [Permissions](https://happones.github.io/kinetix/permissions) are
independent but complementary: **teams = where**, **roles/permissions = what**,
**provisioning = the intersection** (adds a user to a team AND assigns a role).
With Permissions enabled, grant the `members.*` abilities to a role; without it,
define those gates in your app.

## UUID / ULID Host Models

This feature's migration builds `user_id`, `team_id` and `invited_by` with
`Happones\Kinetix\Support\HostKeys`, which types each column after YOUR model
at migrate time from its primary key (`HasUlids` -> ulid, `HasUuids` -> uuid, string `$keyType` ->
string, else bigint). Pin `kinetix.key_types.user|team` when detection cannot
see the setup; morph ids follow `kinetix.key_types.morph` (default bigint) —
set it when the referenced models use UUIDs/ULIDs. Apps migrated on an older
Kinetix have bigint columns on disk and need their own ALTER migration. Full
recipe: the `kinetix-boost` skill, section "UUID / ULID Host Models".

## Rate limit

`membership.invite_throttle` (default `'10,1'`) limits inviting members and `membership.resend_throttle` (default `'6,1'`) re-sending an activation link, per user (`false` = off). Over
it: `429` `{message, code: "throttled", retry_after}` + `Retry-After`.

Activation passwords follow `Password::defaults()`.

- Revoke + `membership.reset_current_team` (default true): a member whose current
  team was the revoked one moves to another of theirs, or to none, after
  `detach_member` removed them. No team left → `kinetix.team-required` sends them
  to the no-team page (see kinetix-team-switcher).
