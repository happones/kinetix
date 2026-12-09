---
title: "A wizard that saves on finish takes the save's state through a busy prop, not an awaited event"
author: Omar
date: 2026-12-09
branch: main
cost: { minutes: 5, tokens: 143751 }
id: l-24708033
scope: repo
status: active
src: agent
touches:
  - CHANGELOG.md
  - src/Support/KinetixSharedProps.php
  - tests/Feature/SharedPropsForeignTeamTest.php
  - docs/team-switcher.md
  - resources/boost/skills/kinetix-team-switcher/SKILL.md
  - src/KinetixServiceProvider.php
  - src/Support/KinetixTeams.php
  - config/kinetix.php
  - docs/billing.md
  - resources/boost/skills/kinetix-billing/SKILL.md
---

## Decided
The wizard emits `finish` and cannot know about the request its handler starts, so a host that saves there passes the request state back: `:busy="form.processing"`. While busy, Back, Finish, the step indicator and the actions slot's next/prev/finish are locked, and Finish shows the KinetixButton spinner. Without it, a second click on Finish sent the form twice (Checkify's setup wizard renamed the team, so the second post hit the old slug's URL).

## Tried and ruled out
- Awaiting a promise from the event: a Vue emit never returns the handler's value. It would need a separate callback prop, giving two ways to do the same thing.
- An internal latch from the emit until busy changes: not needed on Inertia v3, where `form.post()` sets `processing` synchronously (router.visit → Request.send → onStart with no await before it). Vue re-renders the disabled button before the next click event. A latch with no busy prop would lock wizards whose finish only navigates or validates on the client.

## Watch out
`finish()` itself must check busy, not just `next()`: the actions slot hands `finish` to custom buttons.

In the code: resources/js/components/KinetixWizard.vue (`busy` prop merged with the internal `working` ref), tests/js/components/KinetixWizard.spec.ts "busy (the host save state)", docs/wizard.md "Saving on finish".
