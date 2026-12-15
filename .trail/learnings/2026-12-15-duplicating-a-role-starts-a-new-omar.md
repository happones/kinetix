---
title: "Duplicating a role starts a new role with only what the viewer may grant, told by the server's catalog"
author: Omar
date: 2026-12-15
branch: main
cost: { minutes: 12, tokens: 267299 }
id: l-c4d5656e
scope: repo
status: active
src: agent
touches:
  - CHANGELOG.md
  - config/kinetix.php
  - docs/billing.md
  - docs/entitlements.md
  - resources/boost/skills/kinetix-billing/SKILL.md
  - resources/boost/skills/kinetix-entitlements/SKILL.md
  - src/Billing/UpsellResponse.php
  - src/Commands/DoctorCommand.php
  - tests/Feature/UpsellCallbackTest.php
  - resources/js/components/KinetixMapPicker.vue
---

## Decided
- Duplicate is client-side: it opens the create editor prefilled ("X (copy)", numbered when taken) and saves through the normal create endpoint. No duplicate endpoint: store() already enforces roles.manage, the grant guard, name scope and team stamping, so the copy cannot do anything a hand-made role couldn't.
- Global roles are duplicable from inside a team (that is the point: teams can't edit catalog roles, but can start from them). The super-admin role is not: it holds no rows.
- The catalog (`GET …/permissions/features`) says per ability whether the viewer may grant it (`grantable`), computed by the same closure the grant guard uses. The copy drops the rest and the editor says how many were left out.
- An off switch is a component prop (`duplicable`), not a config key: the host owns the roles page.

## Tried and ruled out
- Mirroring the grant rule on the client from `kinetix_permissions`: it can't know platform abilities, and two copies of the rule drift. The server flag is the single rule.
- Copying everything and letting the save 403: the editor's generic "couldn't save" hid the reason. Save failures with 403/422 now toast the server's message.

## Watch out
- The gallery's i18n is a hand-kept `gallery/messages.en.json`: new keys show as raw `kinetix.*` there until added.

In the code: PermissionController::grantable(), PermissionFeatureData::fromFeature($feature, $grantable), resources/js/composables/kinetixRoleCopy.ts, Roles/KinetixRoleCardActions.vue.
