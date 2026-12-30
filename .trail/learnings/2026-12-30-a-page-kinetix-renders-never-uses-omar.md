---
title: "A page Kinetix renders never uses a prop name the app shares, and new texts sent to people fall back to the old ones"
author: Omar
date: 2026-12-30
branch: main
cost: { minutes: 7, tokens: 132670 }
id: l-8cfc49a7
scope: repo
status: active
src: agent
touches:
  - ".agents/skills/kinetix-development/SKILL.md"
  - CHANGELOG.md
  - docs/forms.md
  - docs/public/screenshots/choice-cards-dark.png
  - docs/public/screenshots/choice-cards.png
  - docs/public/screenshots/wizard-guided-dark.png
  - docs/public/screenshots/wizard-guided-full-dark.png
  - docs/public/screenshots/wizard-guided-full.png
  - docs/public/screenshots/wizard-guided-review-dark.png
  - docs/public/screenshots/wizard-guided-review.png
---

## Decided
The member activation page sent the invited person's name as `name`, the key Laravel's starter kits share the app's name under. A page prop wins over a shared one, so the app's layout lost its name. It is `memberName` now. The component decides by whether the page has that key, not by whether it has a value: with no name typed, falling back to `name` would fill the field with the app's name.
The activation message names the inviting team with new translation keys, used only when the app's language has them. An app that updates without re-publishing translations keeps the old text.
In the code: `MembershipController::showActivation`, `KinetixMemberActivation.vue`, `MemberActivationNotification::activationText()`, `Lang::hasForLocale`.

## Tried and ruled out
`memberName ?? name`, as the report suggested: wrong whenever nobody typed a name.
Changing the existing activation texts to include the team: they are also used without teams.

## Watch out
A missing Kinetix translation shows its raw key. On a screen that is ugly; in an email or SMS it reaches someone outside the app.
`MembershipExistingAccountsTeamsTest` can't run alone: its models live in `MembershipTest`.
