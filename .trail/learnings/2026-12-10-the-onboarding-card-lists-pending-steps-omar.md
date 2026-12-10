---
title: "The onboarding card lists pending steps one line each, folds completed ones, and picks a colored accent even on a neutral theme"
author: Omar
date: 2026-12-10
branch: main
cost: { minutes: 22, tokens: 320377 }
id: l-f63774c5
scope: repo
status: active
src: agent
touches:
  - ".github/workflows/ci.yml"
  - ".github/workflows/docs.yml"
  - CHANGELOG.md
  - docs/membership.md
  - resources/boost/skills/kinetix-membership/SKILL.md
  - resources/js/components/KinetixReportSchedules.vue
  - src/Forms/Components/CheckboxList.php
  - src/Forms/Components/Select.php
  - src/Forms/Rules/InOptions.php
  - tests/Feature/FormStrictOptionsTest.php
---

## Decided
- Card variant: every pending step stays visible as one numbered line (a new user must see everything left), but only one is open (the next by default; ticking a step reopens the new next). Completed steps fold into "Completed (n)". Minimize folds to header + progress + next step, kept in localStorage keyed by user id AND team (`kinetix.onboarding.minimized:<user>:<team>`), with a watch that resets the in-memory override when that key changes.
- Color is the default (`appearance="colorful"`), `plain` opts out. The tint is one pair of CSS variables (`--kinetix-onboarding-accent` + `-foreground`) set on the card, with Tailwind opacity modifiers for the tints, so light and dark share one value.
- `accent="auto"` measures the theme's `--primary` on a 1px canvas after mount: the starter kit's primary is near-black/near-white, so "use primary" looked grey; with no hue it falls back to blue.

## Watch out
- Kinetix's `cn()` has no tailwind-merge: adding `bg-…` on top of `buttonVariants()` fights the variant's own `bg-primary`. Use `buttonShape(size)` (shape without colors) and paint the color yourself.
- DOM ids from step keys break `aria-controls` when a key has spaces or quotes; ids are built from the step's position.
- Minimized + complete has no next step: render no body (and no aria-controls), pad the progress bar instead.

In the code: resources/js/components/Onboarding/OnboardingChecklistCard.vue, Onboarding/onboardingAccent.ts, composables/useKinetixOnboarding.ts (minimized/setMinimized), useKinetixShadcnVariants.ts (buttonShape).
