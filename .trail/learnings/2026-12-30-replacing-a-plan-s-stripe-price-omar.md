---
title: "Replacing a plan's Stripe price keeps its subscribers on the plan and at the price they signed up at"
author: Omar
date: 2026-12-30
branch: main
cost: { minutes: 1, tokens: 3929 }
id: l-854ad578
scope: repo
status: active
src: agent
---

## Decided
A plan remembers every Stripe price it was sold at. Its subscribers keep the plan, see what they pay, and choosing the same plan and cycle again never moves them to a dearer price. It happens by itself when the price id changes on a save, so an app that re-runs its plan seeder doesn't cut anyone off.
A price a plan sells at wins over a remembered one, so apps that keep old prices as hidden copies of the plan go on working.
The width of help articles and docs pages is one CSS variable for both, not one per component.

In the code: `plans.other_prices`, `Plan::rememberPrice()`, `PlanCatalog::byPriceId()`, `BillingManager::keptPrice()`, `--kinetix-content-width`.

## Tried and ruled out
- Only a list of old ids, as the host proposed: a subscriber who pays less would read the new price, and re-choosing the plan would raise what they pay.
- A table of prices: one more query and cache to look after for a short list.
- Taking the old amount from the plan whenever the id changes: apps often save the amount first and the id later, and the page would state a price nobody charged. It is kept only when both change in one save.

## Watch out
- Bulk updates (`Plan::query()->update()`) fire no events, so nothing is remembered. The doctor lists paid prices no plan recognises.
- A subscription with several items has no single price in Cashier, so its plan is not found by price.
