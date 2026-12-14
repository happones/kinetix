---
title: "An invitation to someone who already has an account is accepted by signing in as that account, never by a second account or a password"
author: Omar
date: 2026-12-14
branch: main
cost: { minutes: 19, tokens: 398523 }
id: l-145038aa
scope: repo
status: active
src: agent
touches:
  - CHANGELOG.md
  - docs/billing.md
  - gallery/specimens.ts
  - resources/boost/skills/kinetix-billing/SKILL.md
  - resources/js/components/KinetixPlanCard.vue
  - resources/js/components/KinetixPricingTable.vue
  - resources/lang/de/kinetix.php
  - resources/lang/en/kinetix.php
  - resources/lang/es/kinetix.php
  - resources/lang/fr/kinetix.php
---

## Decided
- `membership.existing_users` = invite (default) | attach | reject. The account is looked up the way sign-in finds it, at invite time AND again when the link is opened (an account can appear after the invite).
- A pending invitation to an existing account keeps `user_id` null. With a user on it, the credential endpoint would mint a temporary password for an account outside the team: a takeover.
- Acceptance requires being signed in as an account whose identifier normalizes to the provision's. The page stores itself as url.intended so login comes back; acceptance drops that intended URL so it doesn't land on the used link.
- The policy governs `direct` provisioning too: invite there means a link (sent or handed), never a temporary password, never a silent attach.
- The mailed link carries a signed `via=mail`; only that link marks the email verified (MustVerifyEmail). The copy handed to an admin proves nothing about the mailbox.
- Doctor without teams: a pending provision is suspect only if the user already holds the role, since invitations to existing accounts are normal now.

## Tried and ruled out
- Storing the existing user's id on the pending provision (the reporter's proposal): it turns `credential()` into a password reset for an outside account.

## Watch out
- `invite` doesn't reveal account existence on the members screen, but the activation page does to whoever opens the link (the admin with manual delivery). attach/reject reveal it outright.
- Old host activation pages don't forward the new props; the component falls back to usePage() props, otherwise the password form shows and submitting it just bounces.

In the code: src/Membership/MembershipController.php (store, showActivation, activate → acceptWithAccount/activateNewAccount, joinTeam, existingAccount*, openedFromMailbox), MemberNotificationKind, KinetixMemberActivation.vue, tests/Feature/MembershipExistingAccounts*Test.php.
