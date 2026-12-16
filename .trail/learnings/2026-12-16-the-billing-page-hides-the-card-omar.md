---
title: The billing page hides the card form only while every paid plan starts a no-card trial
author: Omar
date: 2026-12-16
branch: main
cost: { minutes: 8, tokens: 304283 }
id: l-f474cb9b
scope: repo
status: active
src: agent
touches:
  - resources/js/composables/kinetixBillingTrial.ts
  - resources/js/components/KinetixTrialNotice.vue
  - resources/js/components/KinetixPlanCard.vue
  - resources/js/components/KinetixPricingTable.vue
  - resources/js/components/KinetixPaymentMethods.vue
  - src/Billing/BillingManager.php
  - src/Billing/BillingController.php
  - src/Commands/MakeBillingCommand.php
  - docs/billing.md
---

## Decided
While every paid plan starts a no-card trial, the billing page shows the free days and "no card required" above the plans and leaves the card form out. If any paid plan has no trial, or a card is already saved, the form stays. One rule decides it for the card, the notice and the page; the server has the same rule for the success message.
Once the trial is used, the plans stop advertising it: trial days on a plan do not mean this team can still have them.

## Tried and ruled out
Skipping the Stripe setup intent while the form is hidden: billing pages generated before this release still show the form, and without the intent it says card payments are not set up.
Days inside the button text: "start your free trial of N days" gets long in narrow four-column cards, so the days live in the badge and the notice and the button stays short.

## Watch out
A generated billing page belongs to the host and does not change on upgrade; what must reach everybody goes in the components.
Percentages from prices need a small margin before rounding down, or an exact 20% reads 19.
A team with a paid subscription that never took a trial still starts the no-card trial (and cancels the subscription) when it picks a plan with trial days. The page offers it as an upgrade. Open since 0.317.

In the code: resources/js/composables/kinetixBillingTrial.ts, BillingManager::startsGenericTrial(), MakeBillingCommand page template.
