---
title: "A no-card trial never replaces a subscription, and paying for the plan being tried is confirmed first"
author: Omar
date: 2026-12-16
branch: main
cost: { minutes: 7, tokens: 232410 }
id: l-6bf0da3d
scope: repo
status: active
src: agent
touches:
  - CHANGELOG.md
  - docs/billing.md
  - gallery/messages.en.json
  - gallery/specimens.ts
  - resources/boost/skills/kinetix-billing/SKILL.md
  - resources/js/components/KinetixPlanCard.vue
  - resources/js/components/KinetixPricingTable.vue
  - resources/lang/de/kinetix.php
  - resources/lang/en/kinetix.php
  - resources/lang/es/kinetix.php
---

## Decided
- A billable that holds a subscription never starts a no-card trial, even if it never took one: choosing a plan with trial days changes its plan. Starting the trial used to cancel the subscription it was paying for. An overdue subscription (past_due, unpaid, paused) counts as held too, so the customer is asked to pay it instead of getting free days.
- One rule answers for the page, the toast and subscribe, so they can't disagree.
- Changing plan on a subscription ends a running no-card trial, because the plan is read from the trial first. This also repairs teams left with a canceled subscription in grace plus a running trial.
- The plan being tried gets a Subscribe button that asks first: the trial ends and the charge starts that day.

In the code: `BillingManager::holdsSubscription()`, `CurrentSubscription::open()`, `trialPlanSlug` on the pricing table.

## Tried and ruled out
- Ending the trial on every swap: apps without no-card trials may not have the `trial_plan` column, so it only happens with `billing.trial_generic` on.

## Watch out
- An old test asserted that starting a trial cancels the subscription. It was the bug, not a requirement.
- The generated billing page belongs to the host: the Subscribe button needs `trial-plan-slug` added there.
