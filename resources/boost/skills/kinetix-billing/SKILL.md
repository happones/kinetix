---
name: kinetix-billing
description: "Optional Cashier + Stripe billing module for Kinetix: plans with dot-path feature gating, subscriptions, payment methods (Stripe Elements themed with shadcn tokens), invoices, and the pricing/subscription Vue components. Activates when building plans, pricing tables, the BillingManager/BillingController, plan-feature middleware, or the billing page."
license: MIT
metadata:
  author: happones
---

# Kinetix Billing Development

## When to Apply

Activate this skill when:
- Defining `Plan` records or feature-gating logic (dot-path `features`, `canUseFeature`, `hasReachedLimit`).
- Wiring subscriptions/payment-methods/invoices via `BillingManager` or `BillingController`.
- Building or customising the billing Vue surface (`KinetixPricingTable`, `KinetixPlanCard`, `KinetixPaymentMethods`, `KinetixSubscriptionStatus`, `KinetixInvoicesTable`, `KinetixUsageMeters`) or the `useKinetixBilling` / `useKinetixStripe` composables.
- Gating routes with `plan.feature` middleware, or scaffolding via `kinetix:make-billing`.
- Showing progress for **metered** Stripe prices (API calls, seats, storage, …) — `UsageMetric`, `BillingManager::usage()`/`reportUsage()`, `<KinetixUsageMeters>`.

## While impersonating

- Bundled billing routes carry `kinetix.impersonation.protect:writes`: while impersonating, reads work and every write answers 403. `kinetix.module_middleware.billing` is appended too.

## Documentation

Full reference: [Kinetix Billing Documentation](https://happones.github.io/kinetix/billing).

## Key Rules

- **Optional by design.** Billing is off unless `kinetix.billing.enabled`. Cashier is a *suggested* dep — guard every Cashier call (the `Billable`/`HasPlan` traits live on the host's configurable billable, not in the package). Never `use Laravel\Cashier\...` at module load time without a `method_exists`/class guard.
- **Generic, not app-specific.** Plan capabilities are a nested JSON `features` map resolved by dot-path. Render capability rows from a `featureLabels` (dot-path → label) prop — never hardcode app-specific feature keys in components.
- **Free = downgrade.** `BillingManager::subscribe()` treats `$plan->isFree()` (`is_free` column or `monthly_price <= 0`) as the cancel/downgrade path; paid plans swap (resume-if-grace) or create (requires a payment method). No hardcoded plan slugs.
- **Generic trial.** When `trial_generic` is enabled and the plan has `trial_days`, `subscribe()` sets `trial_ends_at` and `trial_plan` on the billable model instead of creating a Stripe subscription. The consumer must add a `trial_plan` (nullable string) column to the billable's table. `HasPlan::currentPlan()` returns the trial plan while the trial is active, then falls back to Stripe.
- **Stripe Elements + shadcn.** The card field is a cross-origin iframe and cannot inherit CSS. `useKinetixStripe` resolves shadcn tokens to `rgb()` via a probe element and re-applies them on `<html>` theme toggles (MutationObserver). It tears the Element + observer down on unmount — keep it leak-safe. Always verify both light and dark mode.
- **When Stripe.js can't load** (CSP, network, no package and no script tag) the user gets the translated `kinetix.billing_payment_unavailable` and the cause goes to `console.error` (`[Kinetix] Stripe.js could not load`). A host with a CSP must allow `script-src` and `frame-src` `https://js.stripe.com https://*.js.stripe.com` (plus `https://hooks.stripe.com` in `frame-src`) and `connect-src https://api.stripe.com`; never show a developer message to the user.
- **Decouple the routes.** Components emit events; `useKinetixBilling(endpoints)` performs the Inertia visits with URL strings the host resolves (Ziggy/Wayfinder/plain).
- **i18n + tokens.** Components are token-only and take labels via props (English defaults). Keep the `trans('kinetix.billing_*')` keys in sync across en/es/fr/pt/zh/ja/ru.
- **Plans are read from a catalog, never re-queried.** `currentPlan()` is memoized per billable per request and answered from `PlanCatalog` (the whole `plans` table, loaded at most once). Gating a dozen things costs ONE query. Model writes and bulk `Plan::query()->update()` flush it automatically; raw `DB::table('plans')` writes do NOT — that's why `billing.cache.ttl` (the opt-in cross-request layer) defaults to null. That layer caches the rows' attributes, not models, so it works under `cache.serializable_classes => false`. Never add a plan query to a hot path: ask `HasPlan`. In a worker that changed a subscription mid-process, call `$billable->forgetCurrentPlan()`.
- **Metered usage is customizable by design.** Kinetix cannot know how your app measures "used" — the billable defines `meteredUsage(?Plan $plan): array<UsageMetric>` (hybrid-detected via `method_exists`; implementing `Contracts\ProvidesUsageMetrics` is optional). The **limit** and **color** are each independently overridable per metric (`->limit()`, `->color(string|Closure)`) or left to fall back to the plan's `features.usage.{key}` and the default thresholds, respectively — don't hardcode either in the component.

- **Authorize at the HTTP boundary (REQUIRED).** Every `BillingController` endpoint asks `BillingManager::allows($ability, $user, $billable)` first and answers 403: `view` for `index` + `invoices.download`, `manage` for `subscribe`, payment methods, `cancel`, `resume`. Order: `billing.authorize` callable array `($user, $billable, string $ability): bool` (rules alone; never a closure) → the user IS the billable → allow → Permissions on or `Gate::has("billing.$ability")` → the Gate in the BILLED team's spatie context (team id pinned to the billable key, `roles`/`permissions` relations dropped both ways, restored after) → else `view` allowed and `manage` = `ownsTeam($billable)`. Never put these checks inside `BillingManager`'s own methods. The `billing` feature (`view`, `manage`) is registered when billing is enabled; seeded admin/editor get both, viewer gets view.
- **The page contract.** `index` sends `can: BillingAbilitiesData` (`KinetixBillingAbilities` `{ view, manage }`) and `intent: null` without manage (no `setupIntent()`, so no Stripe customer is created for a reader). `KinetixPaymentMethods` / `KinetixSubscriptionStatus` take `canManage` (default true); the scaffold passes `:can-subscribe="!plansLocked && can.manage"` (reason `kinetix.billing_manage_forbidden`) and `:can-manage="can.manage"`. `kinetix:doctor` warns when team billing has nobody who can manage.

## Usage Guide

### 1. Plan + feature gating

```php
use Happones\Kinetix\Billing\Plan;

$plan = Plan::create([
    'name' => 'Pro', 'monthly_price' => 29, 'yearly_price' => 290,
    'stripe_monthly_price_id' => 'price_...',
    'features' => ['usage' => ['projects' => null], 'capabilities' => ['api' => true]],
    'highlighted_features' => ['Unlimited projects', 'API access'],
]);

$user->canUseFeature('capabilities.api');         // via HasPlan on the billable
$user->hasReachedPlanLimit('usage.projects', 10); // null limit = unlimited

// Namespaced sugar (features: { capabilities: {...}, usage: {...} }):
$user->planAllows('api');                // capabilities are DENIED without a plan (fail closed)
$user->planLimit('projects');            // ?int — null = unlimited (fail open)
$user->isWithinPlanLimit('projects', 5);
```

**Creation limits**: `use EnforcesPlanLimits` on a model → creating past the plan's
`usage.{plural_snake_model}` limit throws `PlanLimitExceededException` (403, translated).
Overridables: `planLimitKey()`, `planLimitBillable()` (defaults to the standard billable
resolution), `planLimitQuery($billable)` (defaults to narrowing by the billable's conventional
FK when the creating record carries it). Unlimited plans skip the COUNT; billing-less
environments skip the check entirely. `$model->enforcePlanLimit()` runs it manually.

> **Gated by MORE than the plan?** A feature behind a plan capability AND a
> feature flag AND a role belongs in an **entitlement**, not a hand-written
> `&&` chain — see the `kinetix-entitlements` skill. It short-circuits (the
> per-user check never runs once the plan refused) and reports WHICH layer
> denied, so the UI can padlock instead of just greying out.

### 2. Orchestration

```php
use Happones\Kinetix\Billing\BillingManager;

BillingManager::for($billable)->subscribe('pro', $paymentMethod, 'monthly');
```

### 3. Route gating

```php
Route::post('/export', ...)->middleware('plan.feature:capabilities.api'); // dot-path, 403
Route::post('/export', ...)->middleware('kinetix.plan:api');              // capability, upsell-aware
```

`kinetix.plan:` redirects denied WEB requests to `kinetix.billing.upgrade_url`
(`KINETIX_BILLING_UPGRADE_URL`, e.g. `/billing`) with a flash toast; JSON (or no URL) → 403.
`kinetix.billing.upsell` = `[Class::class, 'method']` given `($request, PlanFeatureUnavailableException $denial)`
answers that denial per person (e.g. members who can't buy → "ask an admin", one message): return a
Response/Responsable, or null for the default; nothing is flashed before it runs; web and JSON both; it
covers `kinetix.plan` and `kinetix.entitled` plan/limit denials, not `plan.feature`.
Every route plan-gate 403 (`plan.feature`, `kinetix.plan` without a redirect, a plan/limit denial of
`kinetix.entitled`) is `Billing\Exceptions\PlanFeatureUnavailableException` (extends
`HttpException`, 403, same message) with `feature` (dot-path, e.g. `capabilities.api`),
`entitlement`, `label` and `limitReached`. In the app's exception handler, check
`$e instanceof PlanFeatureUnavailableException` to show an upgrade CTA instead of the
permission copy on direct URLs. `PlanLimitExceededException` / `UsageLimitExceededException` stay separate.
Frontend: `<KinetixPlanGate feature="capabilities.api">` = `<KinetixPlanFeature>` with a built-in
lock-card + Upgrade CTA denied state (`#locked` slot overrides); `useKinetixPlan()` adds
`allows('api')` + `upgradeUrl`.

`<KinetixPlanLock>` is the full padlock: same gating props (`feature`/`limit`+`count`), four
presentations via `variant` — `card` (dashed lock card replacing the content), `overlay`
(content stays visible, blurred + `inert`, under the lock), `banner` (row-shaped upsell strip),
`badge` (content dimmed with a padlock appended; clicking it opens the upgrade dialog instead of
navigating). Copy props: `featureName` (woven into the default body copy), `title`,
`description`, `ctaLabel`, `badgeLabel` ('Pro' pill); behaviour props: `modal` (CTA opens
`<KinetixUpgradeModal>` vs linking out), `blur` (overlay), `upgradeUrl`. App-wide defaults live
in `kinetix.billing.lock` (`variant`/`modal`/`blur`/`badge_label`) — per-instance props win. A
lock with NO `feature`/`limit` is an unconditional upsell (standalone banners). `#locked`
replaces the lock UI and receives `{ remaining, open }`. No upgrade URL = no CTA rendered.

```vue
<KinetixPlanLock variant="overlay" feature="alerts.discord" feature-name="Discord alerts">
    <DiscordSettings />
</KinetixPlanLock>

<KinetixPlanLock variant="badge" feature="capabilities.api">
    <SidebarLink href="/api-tokens">API tokens</SidebarLink>
</KinetixPlanLock>
```

### 3b. Blank is not an id (REQUIRED when touching Stripe identifiers)

**Changing a price.** A Stripe price can't be edited, so a new amount is a new price and subscribers
stay on the old one. Change the amount and the Stripe id in ONE save
(`$plan->update(['monthly_price' => 39, 'stripe_monthly_price_id' => 'price_new'])`): the plan
remembers the replaced price in `other_prices`, its subscribers keep the plan and what they pay, the
page shows them their own price (`PlanData::$keptPriceCycle`) and asking for the same plan and cycle
never moves them. In two saves the old amount is unknown: say it with
`$plan->rememberPrice('price_old', 'monthly', 29)->save()`, also for prices replaced before this
column existed or for another currency (no amount). Bulk `Plan::query()->update()` fires no events
and remembers nothing. Never keep an old price as a hidden copy of the plan. `kinetix:doctor` lists
paid prices no plan recognises. The column needs `kinetix-billing-migrations`.

Kinetix treats `''` as absent everywhere a Stripe id is read — `''` is what a form default or an
import leaves in a column, and forwarding it produces an opaque Stripe error far from the cause.
`BillingManager::hasStripeCustomer()` is stricter than Cashier's `hasStripeId()` (a plain null
check): a blank `stripe_id` is NOT a customer, and `ensureStripeCustomer()` clears it before
creating one (otherwise Cashier throws `CustomerAlreadyCreated` and the billable stays stuck
forever). A blank `payment_method` means "none given" (`subscribe()` takes the no-card path;
`addPaymentMethod('')` throws); a blank plan price means no price for that cycle
(`Plan::stripePriceId()` returns null); a blank subscription price never matches a plan — plans
seeded with `''` price columns would otherwise all match it and grant the wrong features. Use
`filled()`/`blank()`, never `!== null`, for these.

### 4. Metered usage tracking + credits

`use HasMeteredUsage` on the billable (tables via `--tag=kinetix-billing-migrations`):
`consume($key, $n)` (atomic, throws `UsageLimitExceededException` 403 past allowance+credits,
allowance spent before credits), `canConsume`, `currentUsage` (resets per calendar month —
override `usagePeriodKey()`), `remainingUsage` (null = unlimited; unlimited never blocks),
`addCredits`/`creditsFor` (credits persist across months). Ships a default `meteredUsage()` so
`<KinetixUsageMeters>` shows real tracked numbers per plan `usage.*` key (limit becomes
allowance+credits when credits exist). Override `meteredUsage()` for COUNT/SUM-style metrics.

### 5. Metered usage progress

```php
use Happones\Kinetix\Billing\UsageMetric;

// On the billable (Team/User + Billable + HasPlan):
public function meteredUsage(?\Happones\Kinetix\Billing\Plan $plan): array
{
    return [
        UsageMetric::make('api_calls')->label('API calls')->used($this->apiCallsThisPeriod()),
    ];
}
```

```vue
<KinetixUsageMeters :metrics="usage" />  <!-- usage prop from BillingController::index() -->
```

Report the usage back to Stripe (write side): `BillingManager::for($billable)->reportUsage($quantity, $meteredPriceId)`.

### 6. Scaffold

```bash
php artisan kinetix:make-billing --seeder
```

## Files

- `src/Billing/Plan.php` · `Concerns/HasPlan.php` · `BillingManager.php` · `BillingController.php` · `BillingRoutes.php` · `Middleware/PlanFeatureMiddleware.php`
- `src/Billing/UsageMetric.php` · `Contracts/ProvidesUsageMetrics.php`
- `src/Data/PlanData.php` · `UsageMetricData.php` · `BillingAbilitiesData.php`
- `resources/js/components/KinetixPricingTable|KinetixPlanCard|KinetixPaymentMethods|KinetixSubscriptionStatus|KinetixInvoicesTable|KinetixUsageMeters|KinetixTrialNotice.vue`
- `resources/js/components/KinetixPlanFeature|KinetixPlanGate|KinetixPlanLock|KinetixUpgradeModal.vue` · `components/Billing/PlanLockPanel|PlanLockCta.vue`
- `resources/js/composables/useKinetixBilling.ts` · `useKinetixStripe.ts` · `useKinetixPlan.ts` · `kinetixBillingTrial.ts`
- `database/migrations/*_create_kinetix_plans_table.php`
- `src/Commands/MakeBillingCommand.php`

## Trials: cancel and plan locking

- `cancel()` only cancels the Stripe subscription. A no-card (generic) trial keeps running, and `KinetixSubscriptionStatus` shows no Cancel/Resume without a Stripe `status`. Never clear `trial_ends_at` to "cancel": `trial_taken_at` stays, so the trial can't be reopened.
- `billing.lock_plans_during_trial` (env `KINETIX_BILLING_LOCK_PLANS_DURING_TRIAL`, default false): while a generic trial runs, `subscribe()` throws `BillingActionException::plansLockedDuringTrial()` for any plan except the trial's own `trial_plan`. The page gets `plansLocked`.
- `<KinetixPricingTable :can-subscribe="bool | (plan) => bool" :disabled-reason="string|null">`: the buttons are disabled (with `aria-describedby` pointing at the reason) and the reason shows above the plans.
- `<KinetixPricingTable :trial-available="trialAvailable">` (the page prop; the scaffold passes it): plans with `trial_days` show "N days free, no card" and their button reads "Start free trial" (`kinetix.billing_start_trial`) instead of "Upgrade" while the no-card trial can be started. Default `false`. Pass `:show-plan-trials="!trialGeneric || trialAvailable"` too, or a used-up trial is still advertised.
- `<KinetixPricingTable :trial-plan-slug="subscription?.trialPlan ?? null">`: the plan being tried says "Trial" and gets a Subscribe button with a confirmation; without it the card only says "Current plan" and can't convert. With plans locked: `:can-subscribe="(plan) => can.manage && (!plansLocked || plan.slug === subscription?.trialPlan)"`.
- A generic trial never starts over a subscription (active, in grace, `past_due`, `unpaid`, `paused`): `subscribe()` swaps or asks for the payment, and `trialAvailable` is false. A swap ends a running trial.
- `<KinetixTrialNotice :plans="plans">` goes ABOVE the plans with `v-if="trialAvailable && can.manage"`: days (from the plans) + "No card required".
- Don't ask for a card while every paid plan starts a no-card trial: `v-if="paymentMethods.length > 0 || plansNeedPaymentMethod(plans, trialAvailable)"` on `KinetixPaymentMethods` (from `@/composables/kinetixBillingTrial`, which owns the rule: also `startsNoCardTrial(plan, trialAvailable)` and `noCardTrialOffer(plans, trialAvailable)`). Server side: `BillingManager::startsGenericTrial($slug)`.
- `<KinetixPricingTable :visible-features="5">`: compact cards. Each plan shows its first N rows (highlighted features, then `featureLabels` rows) and a button opens the rest in every plan at once. Unset (default) shows all. `KinetixPlanCard` takes it too, with `v-model:expanded`. Don't truncate `highlighted_features` by hand for this.
- `KinetixPricingTable` highlights one plan (recommended, else selected, else featured) with the solid button; the others are outlined.
- `<KinetixPricingTable :recommended-slug="slug|null">`: that card says "Recommended for you" (`kinetix.billing_recommended`) instead of the featured badge; "Current plan" still wins. The app decides the recommendation; `selectedSlug` only draws the ring.

## One subscription per billable

- `subscribe()` never creates a second live subscription of the `billing.subscription` type. When the local Cashier row is not valid, it lists the customer's Stripe subscriptions first: one live → mirrored onto the local row and swapped (resumed if set to cancel); `past_due`/`unpaid` → `BillingActionException::subscriptionNeedsAttention()`; more than one → `BillingActionException::duplicateSubscriptions()` plus a reported exception with the ids; none → created as before. A Stripe read failure throws, so nothing is created.
- New subscriptions carry `metadata.type`/`name`. Older ones without it match by the local row's type or by a catalog price.
- A paid subscribe holds a cache lock per billable and type (`kinetix:billing:subscribe:{morph}:{key}:{type}`); a concurrent one gets `BillingActionException::subscriptionInProgress()`.
- `billing.plan_available` (callable array, `($billable, Plan $plan): bool`, default: `is_active`) decides which plans the billing page lists and `billing/subscribe` accepts; the plan the billable is already on always stays reachable. Keep a per-customer plan inactive and allow it here. `BillingManager::subscribe()` from code does not ask it (`mayChoosePlan($slug)` does).
- `billing.before_new_subscription` (callable array, `($billable, Plan $plan, string $priceId, string $type)`) runs right before a new subscription is created, never on swaps; throw `BillingActionException` to refuse with a message the customer sees.
- With several subscriptions of the type, `currentPlan()` and `BillingManager` (status, cancel, resume, swap, `subscribed`) use the newest VALID one (active, trial, grace), else the newest. Cashier's own `subscription($type)` still answers the newest row whatever its state: don't read the plan or act on a subscription through it directly. A host that overrode `subscription()` on its billable for this can drop the override.
- Create paid subscriptions through `BillingManager::subscribe()`, not a bare `newSubscription()->create()`, so the Stripe check and the lock run.
