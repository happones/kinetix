---
title: "Inside a team, role counts leave out teamless assignments and the super-admin role is not listed"
author: Omar
date: 2026-12-10
branch: main
cost: { minutes: 13, tokens: 249765 }
id: l-ad37e0ef
scope: repo
status: active
src: agent
touches:
  - CHANGELOG.md
  - docs/permissions.md
  - resources/js/composables/useKinetixMembers.ts
  - tests/js/composables/useKinetixMembers.spec.ts
  - config/kinetix.php
  - docs/membership.md
  - resources/boost/skills/kinetix-membership/SKILL.md
  - resources/js/components/KinetixMemberActivation.vue
  - src/Membership/MembershipController.php
  - src/Support/KinetixTeams.php
---

## Decided
- The Roles screen's `usersCount` counts only the current team's assignments. Spatie's `HasRoles::roles()` filters the pivot by the current team id strictly (`wherePivot(team, getPermissionsTeamId())`), so an assignment made without a team grants nothing inside a team: counting it told every company how many platform staff hold a global role.
- Inside a team, protected roles (`permissions.protected_roles`, super-admin by default) are hidden from `GET permissions/roles` unless the viewer is a super-admin. Without teams, or outside any team, they are listed as before.
- The in-use check before deleting a role still counts teamless holders too, since the delete would strip them.
- `billing/subscribe` accepts only plans the billable may pick (`billing.plan_available`, default `is_active`) plus the plan it is already on; unknown and refused slugs get the same `validation.exists` error. `BillingManager::subscribe()` from code does not apply the rule (admins, seeders).

## Tried and ruled out
- Adding a parameter to `scopeAssignmentsToTeam()` or a `Request` to `roles()`: a host subclass overriding them with the old signature would fatal. A separate `scopeMembersToTeam()` and `request()->user()` keep both signatures.

## Watch out
- Hiding protected roles applies to the Roles management listing only. Notification routing audiences still offer them on purpose ("all admins" is a valid audience).

In the code: `src/Permissions/PermissionController.php` (`roles()`, `hidesProtectedRoles()`, `scopeMembersToTeam()`, `constrainAssignments()`), `src/Billing/BillingManager.php` (`planAvailable()`, `mayChoosePlan()`), `src/Billing/BillingController.php` (`subscribe`).
