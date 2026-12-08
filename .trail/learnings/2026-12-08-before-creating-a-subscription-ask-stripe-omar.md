---
title: "Before creating a subscription, ask Stripe for a live one; match by catalog price because Kinetix subscriptions carry no type metadata"
author: Omar
date: 2026-12-08
branch: main
cost: { minutes: 18, tokens: 255311 }
id: l-740a1f21
scope: repo
status: active
src: agent
touches:
  - src/Billing/StripeSubscriptionReconciler.php
  - tests/Feature/BillingStripeReconcileTest.php
---

## Decided
- `subscribe()` lists the customer's Stripe subscriptions (one call) only when the local Cashier row is not valid and a new subscription would be created. One live match is mirrored onto the local row (the fields Cashier's `customer.subscription.updated` webhook writes) and swapped; `past_due`/`unpaid` refuses with a BillingActionException; more than one refuses and reports the ids. A failing Stripe read creates nothing.
- A live subscription belongs to the type by `metadata.type`; without it, by the local row with its id; with no local row, by a price in the plan catalog.
- Double clicks: an atomic cache lock per billable + type, non-blocking. A store without locks or one that throws runs unlocked and reports.
- Every refusal (payment method, `before_new_subscription` hook) comes before anything is written: the no-card trial used to be cleared before the payment-method check.

## Tried and ruled out
- Filtering Stripe subscriptions by `metadata.type` alone (the host's proposal): Cashier writes `type`/`name` metadata only in Checkout sessions; `newSubscription()->create()` sends only `withMetadata()`, which Kinetix never set before 0.296.0, so it matched nothing, including the production duplicate.
- An idempotency key per (billable, type, price): `create()`'s third argument merges into the request params, not request options, so it needs bypassing Cashier's builder; and Stripe keeps the key 24 h, so cancel + resubscribe the same day would replay the canceled subscription.
- Copying Cashier's webhook ends_at code: Cashier 16 reads the period end from items via `currentPeriodEnd()`, 15 from the subscription. The mirror reads `current_period_end` from the subscription, then the first item.

## Watch out
- Test overrides of Cashier methods must keep untyped parameters: Cashier 15.6 (`prefer-lowest`) declares `swap($prices, ...)` and `newSubscription($type, $prices = [])` without types, 16 with; a typed override is a fatal on 15.
- Cashier's `active()` counts `paused` as active, so a paused subscription is swapped, not resumed.

In the code: src/Billing/StripeSubscriptionReconciler.php, BillingManager::reconcileWithStripe / whileHoldingSubscribeLock / runBeforeNewSubscription, config kinetix.billing.before_new_subscription, tests/Feature/BillingStripeReconcileTest.php.
