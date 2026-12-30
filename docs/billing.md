# Kinetix Billing (Cashier + Stripe)

An **optional** billing/pricing module that wraps [Laravel Cashier](https://laravel.com/docs/billing) behind Kinetix classes and Vue components. Drop a pricing table, payment-method manager, subscription status, and invoices list into any project by calling the components and classes — no bespoke billing code required.

> Billing is off by default and Cashier is a **suggested** dependency. Nothing here loads until you enable it.

---

## 1. Installation

```bash
# 1. Cashier (the billing engine)
composer require laravel/cashier

# 2. Publish Cashier's migrations (customize if needed before running)
php artisan vendor:publish --tag="cashier-migrations"
php artisan migrate

# 3. The Kinetix `plans` table
php artisan vendor:publish --tag=kinetix-billing-migrations
php artisan migrate

# 4. Scaffold the billing page (+ optional example plans)
php artisan kinetix:make-billing --seeder
```

Install `@stripe/stripe-js` on the frontend for secure card processing:
```bash
npm install @stripe/stripe-js
```
Make sure Stripe.js is available on the billing page (the module will automatically detect the npm package or a global script tag if loaded via `<script src="https://js.stripe.com/v3/"></script>`).

### Content Security Policy

If your app sends a `Content-Security-Policy` header, allow Stripe's origins on the billing page or the card field never loads:

```
script-src  https://js.stripe.com https://*.js.stripe.com
frame-src   https://js.stripe.com https://*.js.stripe.com https://hooks.stripe.com
connect-src https://api.stripe.com
```

Add them to the directives you already have; don't replace your list. When Stripe.js cannot load (blocked by the policy, a network failure, or neither the package nor the script tag present), the user sees the translated `kinetix.billing_payment_unavailable` message and the cause is logged to the browser console with the `[Kinetix] Stripe.js could not load` prefix.

---

## 2. Prepare the billable model

Add Cashier's `Billable` trait and Kinetix's `HasPlan` trait to whatever model owns the subscription (a `User`, `Team`, `Organization`, …):

```php
use Laravel\Cashier\Billable;
use Happones\Kinetix\Billing\Concerns\HasPlan;

class User extends Authenticatable
{
    use Billable;
    use HasPlan;
}
```

If the billable is **not** the authenticated user (e.g. the user's current team), point the resolver at it in `config/kinetix.php`. Use a callable array (or an invokable class-string), not a closure: a closure in a config file makes `php artisan config:cache` fail.

```php
'billing' => [
    'resolve_billable' => [\App\Billing\Billables::class, 'forUser'],
],
```

```php
namespace App\Billing;

use Illuminate\Database\Eloquent\Model;

class Billables
{
    public function forUser(?Model $user): ?Model
    {
        return $user?->currentTeam;
    }
}
```

### Team Billing Setup

If you want to bill **Teams** (or any model other than the default `User`), follow these additional steps:

::: tip The team in the URL must be the user's
With team billing on, the `{team}` (or `{current_team}`) segment is looked up **among the user's own teams** (`kinetix.team_switcher.teams_relation`), and someone else's team answers **404**. Changing the slug never opens or cancels another business's billing. The team model comes from that relation, so this holds even with `billing.billable` left at its default. Without a teams relation, membership is your middleware's to enforce (`kinetix.billing.middleware`).
:::

1. **Cashier Migrations**:
   In the Cashier migrations published during installation, change all foreign key references from `users` (or `user_id`) to `teams` (or `team_id`) to attach cashier tables to the Team model instead of Users.

2. **Register Customer Model**:
   Inside the `boot` method of your `AppServiceProvider`, register the `Team` model as Cashier's customer model:
   ```php
   use Laravel\Cashier\Cashier;
   use App\Models\Team;

   public function boot(): void
   {
       Cashier::useCustomerModel(Team::class);
   }
   ```

3. **Configure Kinetix Billing**:
   In your `.env` file, enable team-scoped billing and configure the billable model:
   ```env
   KINETIX_BILLING_TEAMS=true
   KINETIX_BILLING_BILLABLE="App\Models\Team"
   ```

   When `KINETIX_BILLING_TEAMS` (or `kinetix.billing.teams` config key) is `true`:
   * Billing routes are automatically prefixed with `{team}/billing` instead of `billing`.
   * `BillingManager::resolve()` will automatically extract the current team from the `{team}` route parameter (or fall back to the user's `currentTeam` relation).
    * Make sure to update the URLs in your client-side page (`Billing/Index.vue`) to prepend `/${currentTeam.id}` (or similar) to match these routes.

4. **Team-scoped frontend routing with `useKinetixTeam`**:
   Kinetix ships a `useKinetixTeam` composable that resolves the current team from Inertia page props and builds team-prefixed URLs:
   ```ts
   import { useKinetixTeam } from '@/composables/useKinetixTeam';

   const { currentTeam, teamUrl } = useKinetixTeam();

   const billing = useKinetixBilling({
       subscribe: teamUrl((team) => route('billing.subscribe', { team })).value,
       cancel: teamUrl((team) => route('billing.cancel', { team })).value,
       resume: teamUrl((team) => route('billing.resume', { team })).value,
       addPaymentMethod: teamUrl((team) => route('billing.payment-methods.add', { team })).value,
       removePaymentMethod: (id: string) =>
           teamUrl((team) => route('billing.payment-methods.remove', { team, id })).value,
       downloadInvoice: (id: string) =>
           teamUrl((team) => route('billing.invoices.download', { team, id })).value,
   });
   ```
   > Requires the `currentTeam` prop to be shared via `HandleInertiaRequests::share()`:
   > ```php
   > 'currentTeam' => fn () => $request->user()?->currentTeam,
   > ```

### Subdomain-based Tenancy

If you serve each team on its own subdomain (`acme.example.com/billing`), set the
column name used to match the tenant from the request host:

```env
KINETIX_TENANCY_SUBDOMAIN=subdomain
```

When set:
* Billing routes are registered **without** a `{team}` prefix — the team is already
  in the hostname.
* `BillingManager::resolve()` extracts the subdomain and queries the billable model
  where the configured column matches it (e.g. `Team::where('subdomain', 'acme')->first()`).
* If no team matches the subdomain, it falls back to the authenticated user
  (user-scoped billing).
* The frontend URLs stay the same as the non-team defaults (no `teamUrl` needed).

> `KINETIX_TENANCY_SUBDOMAIN` is a **global** Kinetix config. It affects all
> features that resolve the current team, not only billing.

### Trial Period Setup

Kinetix Billing supports two types of trial modes:

#### A. Subscription Trials (Card Upfront)
The user enters their credit card to start a subscription, but is not charged until the trial period expires.
1. **Configure Trial Days**: In your `plans` database table or seeder, set the `trial_days` column (e.g. `14` or `30`) for the corresponding plan.
2. Ensure `KINETIX_BILLING_TRIAL_GENERIC` (or `kinetix.billing.trial_generic` config key) is set to `false` (default).
3. When the user subscribes, Cashier creates the subscription in Stripe with the specified trial days.

#### B. Generic Trials (No Card Upfront)
Users get trial access immediately upon registration without providing their payment details. Once the trial expires, they are prompted to subscribe with a card.
1. **Add the `trial_plan` column**: Add a `trial_plan` (nullable string) column to your billable model's table (e.g. `users`, `teams`):
   ```php
   Schema::table('users', function (Blueprint $table) {
       $table->string('trial_plan')->nullable();
   });
   ```
       This column stores which plan the user is currently trialing during the generic trial period.
2. **Add the `trial_taken_at` column**: Add a `trial_taken_at` (nullable timestamp) column to prevent users from taking more than one trial:
    ```php
    Schema::table('users', function (Blueprint $table) {
        $table->timestamp('trial_taken_at')->nullable();
    });
    ```
    Once a user starts or is assigned a generic trial, `trial_taken_at` is set to the current timestamp. Future subscription attempts via the billing page will require a payment method — the user cannot take a second free trial.
3. **Configure Kinetix Billing**: In your `.env` file, enable generic trials:
    ```env
    KINETIX_BILLING_TRIAL_GENERIC=true
    ```
4. **Set `trial_days` on your plans**: In your `plans` table or seeder, add `trial_days` to the plans users can trial (e.g. `14` or `30`).
5. **Assign Trial on Registration**: In your registration controller, set the `trial_ends_at`, `trial_plan` and `trial_taken_at` columns on the user (or team) model:
    ```php
    $user = User::create([
        'name' => $data['name'],
        'email' => $data['email'],
        'password' => Hash::make($data['password']),
        'trial_ends_at' => now()->addDays(14),
        'trial_plan' => 'pro',
        'trial_taken_at' => now(),
    ]);
    ```
6. When `KINETIX_BILLING_TRIAL_GENERIC` is `true`:
    * Subscribing to a plan that has `trial_days` sets up a generic trial on the billable model (`trial_ends_at` + `trial_plan` + `trial_taken_at`) **without** creating a Stripe subscription — no payment method is required.
    * While the generic trial is active, `HasPlan::currentPlan()` returns the trial plan; once expired, it falls back to the Stripe subscription.
    * `BillingManager::subscriptionData()` includes the `trialPlan` key with the current trial plan slug (or `null`).
    * Plans without `trial_days` create normal Stripe subscriptions as usual (payment method required).
    * **Only without a subscription**: a billable that already pays changes plan as usual, even if it never took a trial. One with a payment overdue doesn't start a trial either.
    * **One trial per user**: Once `trial_taken_at` is set, the user cannot start another generic trial. Any subsequent subscription attempt will require a payment method and go directly to a paid subscription.
    * **Cancelling doesn't end it**: a generic trial has no Stripe subscription, so `cancel()` leaves it running and the status card offers no **Cancel** (ending it would close the trial for good, with no period paid).
    * **The page says so**: see [The billing page while a trial is on offer](#the-billing-page-while-a-trial-is-on-offer).
7. **Lock plans during the trial (optional)**: set `KINETIX_BILLING_LOCK_PLANS_DURING_TRIAL=true` to keep the team on its trial until it ends.
    * `subscribe()` refuses any plan with a `BillingActionException` the page shows as a message, so it holds on the server too, not only on screen.
    * The billing page gets `plansLocked: true`. The scaffolded page passes it to `<KinetixPricingTable :can-subscribe="…" :disabled-reason="…">`, which disables the buttons and says why.
    * A trial **of a plan** (`trial_plan` set) can still subscribe to that plan, since that's how it converts, and its card keeps the button. Leave the option off if your trials are meant to convert at any time.

#### The billing page while a trial is on offer

The page gets `trialAvailable`: generic trials are on, there is no subscription,
no trial was taken yet, and at least one **paid** plan has `trial_days`. While it
is true, the scaffolded page:

* Opens with `<KinetixTrialNotice>`, above the plans: how many days are free and that no card is required. The days come from the plans ("up to 30 days" when they differ).
* Shows **15 days free, no card** on each plan that starts a trial, and its button reads **Start free trial** instead of **Upgrade**.
* Leaves out the card form, the secure payments note and the empty invoice list, when **every** paid plan starts a trial. If one of them doesn't, the form stays, since that plan is paid for up front. A saved card always shows.

Choosing a plan then answers "Your free trial has started" (`kinetix.billing_trial_started`). During the trial:

* The card form is back, saying that the trial needs no card and one is only added to subscribe.
* The plan being tried says **Trial** and has a **Subscribe** button. It asks first, because the trial ends and the plan is charged from that day.

Once the trial is used, the plans stop advertising it.

Your own page can do the same:

```vue
<script setup lang="ts">
import { plansNeedPaymentMethod } from '@/composables/kinetixBillingTrial';

// False only while every paid plan starts a no-card trial.
const showPayments = computed(
    () =>
        props.paymentMethods.length > 0 ||
        plansNeedPaymentMethod(props.plans, props.trialAvailable),
);
</script>

<template>
    <KinetixTrialNotice v-if="trialAvailable && can.manage" :plans="plans" />

    <KinetixPricingTable
        :plans="plans"
        :trial-available="trialAvailable"
        :trial-plan-slug="subscription?.trialPlan ?? null"
        :show-plan-trials="!trialGeneric || trialAvailable"
        @subscribe="subscribe"
    />

    <KinetixPaymentMethods
        v-if="showPayments"
        :description="
            subscription?.onGenericTrial
                ? t('kinetix.billing_payment_method_trial_desc')
                : null
        "
    />
</template>
```

In PHP, `BillingManager::genericTrialAvailable()` answers for the billable and
`BillingManager::startsGenericTrial($slug)` for one plan. Hiding the form is
presentation: `subscribe()` decides on the server whether a card is needed.

#### Long feature lists

By default a plan card lists everything: `highlighted_features`, then the rows of `featureLabels`. To keep the page compact, say how many rows show at first:

```vue
<KinetixPricingTable :plans="plans" :visible-features="5" />
```

* The rest opens with **See all 12 features** and closes with **Show fewer**. The number counts the rows of the card, including the capabilities the plan doesn't have.
* Every plan opens at once, so they can be compared side by side. On a phone, where the cards are stacked, the one that was pressed stays in place.
* A plan whose rows fit has no button. A single row left over is shown instead of a button.

The first rows are the ones that show, so put what sells the plan first in `highlighted_features`. `<KinetixPlanCard :visible-features="5">` does the same for one card, and `v-model:expanded` opens or closes it from your code.

---

## 3. Configuration

`config/kinetix.php` → `billing`:

| Key | Default | Purpose |
|---|---|---|
| `enabled` | `false` | Master switch for the module |
| `teams` | `false` | Enable Team-scoped billing routes and automatic resolution |
| `trial_generic` | `false` | Enable generic trials (no card upfront) and skip Stripe trials |
| `lock_plans_during_trial` | `false` | During a generic trial, refuse other plans until it ends (the trial's own plan still converts) |
| `billable` | `App\Models\User` | Documented billable class |
| `plan_model` | `Happones\Kinetix\Billing\Plan` | Swap for your own Plan subclass |
| `subscription` | `default` | Cashier subscription "type" |
| `currency` / `currency_symbol` | `USD` / `$` | UI formatting |
| `product` | `Subscription` | Label on downloaded invoices |
| `view` | `Billing/Index` | Inertia page the controller renders |
| `resolve_billable` | `null` | Callable array (or invokable class) receiving `($user)` that returns a non-user billable |
| `authorize` | `null` | Callable array (or invokable class) receiving `($user, $billable, string $ability)` that decides `view` / `manage`; replaces the built-in rules ([Authorization](#authorization)) |
| `before_new_subscription` | `null` | Callable array (or invokable class) receiving `($billable, Plan $plan, string $priceId, string $type)` right before a new subscription is created; throw `BillingActionException` to refuse it ([One subscription per billable](#one-subscription-per-billable)) |
| `plan_available` | `null` | Callable array (or invokable class) receiving `($billable, Plan $plan)` that decides which plans the billable may pick; null = active plans ([Which plans a billable may pick](#which-plans-a-billable-may-pick)) |
| `auto_routes` | `false` | Auto-register the bundled routes |
| `route_prefix` / `route_name` | `billing` / `billing.` | Route group prefix + name |
| `middleware` | `['web', 'auth']` | Route group middleware |

---

## 4. Plans

`Happones\Kinetix\Billing\Plan` is a ready Eloquent model on the `plans` table. `features` is a nested JSON structure resolved by dot-path (usage limits + capability flags).

```php
use Happones\Kinetix\Billing\Plan;

Plan::create([
    'name'                    => 'Pro',
    'monthly_price'           => 29,
    'yearly_price'            => 290,
    'stripe_monthly_price_id' => 'price_...',
    'stripe_yearly_price_id'  => 'price_...',
    'is_free'                 => false,
    'trial_days'              => 14,
    'features' => [
        'usage'        => ['projects' => null], // null = unlimited
        'capabilities' => ['api' => true, 'sso' => false],
    ],
    'highlighted_features' => ['Unlimited projects', 'API access'],
    'is_featured' => true,
]);
```

The slug is generated from the name automatically. Feature-gating helpers:

| Method | Behaviour |
|---|---|
| `featureValue('usage.projects')` | Raw value at the dot-path |
| `canUseFeature('capabilities.api')` | `bool` as-is · array → non-empty · else truthy |
| `hasReachedLimit('usage.projects', $count)` | `null` limit = unlimited |
| `remainingLimit('usage.projects', $count)` | Units left (floored at 0); `null` = unlimited |
| `priceFor('monthly'\|'yearly')` | Float price for the cycle |
| `stripePriceId('monthly'\|'yearly')` | Stripe price id for the cycle |
| `otherPrices()` | The [other Stripe prices](#change-the-price-of-a-plan) that mean this plan |
| `rememberPrice($id, $cycle, $amount)` | Recognise one more; `save()` afterwards |
| `isFree()` | `true` when `is_free` column is `true` or `monthly_price <= 0` |

### Change the price of a plan

In Stripe a price can't be edited: charging more means creating another one.
Whoever is subscribed stays on the price they signed up at, and it keeps
charging even once archived. Give the plan its new price in one save:

```php
$plan->update([
    'monthly_price'           => 39,
    'stripe_monthly_price_id' => 'price_new',
]);
```

The plan remembers the replaced price in its `other_prices` column, so:

- **Subscribers keep the plan**, with its current features and limits.
- **They keep their price.** The billing page shows each customer what they
  pay, with a note. New customers see today's price.
- **Choosing the same plan and cycle again never moves them** to the new price.
  Switching between monthly and yearly, or to another plan, uses today's.

To move someone to the new price, do it yourself:
`$team->subscription()->swap($plan->stripePriceId('monthly'))`.

The old amount is remembered only when the amount and the Stripe id change in
the same save. Otherwise Kinetix can't tell what the old price charged, and the
page shows today's amount. Say it yourself, also for prices you replaced before
this existed, or for one the plan sells at in another currency (leave the
amount out, since the page shows a single currency):

```php
$plan->rememberPrice('price_old', 'monthly', 29)->save();
$plan->rememberPrice('price_eur', 'monthly')->save();
```

A price that a plan sells at now always wins over a remembered one.
`Plan::query()->update([...])` and `DB::table('plans')` fire no model events, so
with them the replaced price is not remembered. `kinetix:doctor` lists the
Stripe prices with live subscriptions that no plan recognises.

The column comes in a migration of its own. If you already had the `plans`
table, publish it: `php artisan vendor:publish --tag=kinetix-billing-migrations`
and `php artisan migrate`.

### Which plans a billable may pick

The billing page lists, and `POST billing/subscribe` accepts, only the plans
the billable may pick. By default those are the **active** ones
(`is_active = true`): a retired plan or an old price row stays in the table for
the customers already on it, but nobody can subscribe to it by sending its slug.

A plan the billable is **already on** stays reachable even when it is no longer
offered, so a customer on a retired price can still switch between monthly and
yearly billing.

To offer plans per billable, for example a price negotiated with one company,
keep that plan inactive (so it is not in the public catalog) and decide in
`billing.plan_available`:

```php
// config/kinetix.php
'billing' => [
    // ($billable, Plan $plan): bool
    'plan_available' => [App\Billing\CustomPlans::class, 'isAvailableTo'],
],
```

```php
namespace App\Billing;

use Happones\Kinetix\Billing\Plan;

class CustomPlans
{
    public static function isAvailableTo($billable, Plan $plan): bool
    {
        // With team billing the billable is the team. `custom_for` is a key
        // this app keeps in the plan's features: the team it was made for.
        return $plan->is_active
            || $plan->featureValue('custom_for') === $billable->getKey();
    }
}
```

The same answer drives both places: the page shows that team its own plan next
to the catalog, and every other team gets a validation error if it sends the
slug. An unknown slug and a plan the billable may not pick get the **same**
error, so a guessed slug never confirms that a plan exists.

The rule guards the HTTP endpoint. `BillingManager::subscribe()` called from
your own code (an admin assigning a plan, a seeder) does not ask it; check
`$manager->mayChoosePlan($slug)` there if you want the same rule.

### Feature gating from the billable

```php
$user->currentPlan();                             // ?Plan (from the active subscription's price)
$user->onPlan('pro');                              // bool
$user->canUseFeature('capabilities.api');          // bool
$user->planFeature('usage.projects', 0);           // raw value or default
$user->hasReachedPlanLimit('usage.projects', 5);   // bool
$user->remainingPlanLimit('usage.projects', 5);    // ?int — units left; null = unlimited
```

The namespaced sugar reads the same structure without spelling the prefixes
(`features: { capabilities: {...}, usage: {...} }` — the convention the usage
meters already read):

```php
$user->planAllows('api');                  // canUseFeature('capabilities.api')
$user->planLimit('projects');              // ?int — null = unlimited
$user->isWithinPlanLimit('projects', 5);   // !hasReachedPlanLimit('usage.projects', 5)
```

With no resolvable plan, **capabilities are denied** (fail closed) while
**limits stay unlimited** (fail open) — gating features is opt-in per plan;
blocking creation never is.

Only a subscription the billable really holds grants its plan — Cashier's
`valid()`: active, on trial or in its grace period. When Stripe wants the first
payment confirmed (3-D Secure), Cashier has already saved the subscription as
`incomplete` with the new price; it grants nothing until the payment is
confirmed, so a payer who leaves the confirmation page keeps the plan they had.
Subscribing again cancels that abandoned `incomplete` subscription first.

When a billable has more than one subscription of the type (a duplicate
created in the Stripe dashboard, or one from before
[One subscription per billable](#one-subscription-per-billable)), the plan,
the billing page, `cancel()`, `resume()` and plan changes all use the newest
one that is still valid, and the newest of all only when none is. A newer
duplicate that was canceled does not take away the plan the older one still
pays for.

A new subscription is created with Cashier's `allowPaymentFailures()`: Stripe
charges the card right away, off-session, so a card the billing page already
authenticated (3-D Secure on its SetupIntent) is not asked again, and the
subscription comes back `active` with its invoice paid. Only a charge Stripe
still wants confirmed goes to Cashier's confirmation page. Back on the billing
page, an `incomplete` subscription is read from Stripe
(`refreshIncompleteSubscription()`), so a payment confirmed there shows without
waiting for the `customer.subscription.updated` webhook — which you should still
configure, since it is what keeps every other status change in sync.

### One subscription per billable

A billable (a team, or the user with teams off) pays one plan, so `subscribe()`
never leaves it with two live subscriptions of the configured type:

- **The local row is checked against Stripe before a new subscription is
  created.** Cashier's local row is written by Stripe's webhooks. When one is
  lost (a renewal, the payment of an overdue invoice), the row stays `past_due`,
  `unpaid` or canceled while Stripe goes on charging, and the billable looks
  unsubscribed. So when the local row is not valid, Kinetix lists the
  customer's subscriptions in Stripe (one API call, made only on the way to
  creating a subscription, never on page loads or plan swaps) and:
  - **one live subscription** of the type is written back onto the local row
    (status, price, items, trial and end dates, as the
    `customer.subscription.updated` webhook would) and moved to the chosen price
    with `swap()`, after `resume()` when it was set to cancel. Nothing new is
    created.
  - **one that is not paid up** (`past_due`, `unpaid`) refuses the change with
    a `BillingActionException`: the customer pays the open invoice or updates the
    card. With `Cashier::keepPastDueSubscriptionsActive()` a `past_due` one counts
    as valid and is swapped.
  - **more than one** refuses any change with a `BillingActionException` and
    reports an exception naming the Stripe subscription ids, for someone to
    cancel the extra one in Stripe.
  - **none** goes on to create the subscription as before.
- **Which subscriptions are of the type.** New subscriptions carry
  `metadata.type` (and `name`) with the configured `billing.subscription`, as
  Cashier's Checkout does. One without that metadata (created before 0.296.0)
  counts when the local row with its id has the type or, with no local row, when
  one of its prices belongs to a plan of the catalog. Subscriptions of another
  type, or for prices outside the catalog, are left alone. Canceled,
  `incomplete` and `incomplete_expired` ones are not live.
- **Two clicks do not create two subscriptions.** A paid subscribe holds an
  atomic cache lock per billable and type (`kinetix:billing:subscribe:{morph}:{key}:{type}`,
  60 seconds); a second request meanwhile is refused with a
  `BillingActionException`, without waiting. Use a shared cache store (Redis,
  database) when several servers serve the app. A store without locks, or one
  that fails (a database store without the `cache_locks` table), runs unlocked
  and the failure is reported.
- **A failing Stripe read creates nothing.** The error is reported and the
  customer sees the generic billing error.

The webhook is still what keeps every status change in sync; this check only
keeps a lost one from charging twice. A Stripe secret and a Stripe customer are
needed for the check; without them nothing is read.

To check more before a new subscription is created, set
`billing.before_new_subscription`. It runs after the payment method is
validated and before anything is written (a running no-card trial is ended only
once the new subscription goes ahead), and never on swaps:

```php
// config/kinetix.php
'billing' => [
    'before_new_subscription' => [App\Billing\ConfirmNewSubscription::class, 'handle'],
],
```

```php
namespace App\Billing;

use Happones\Kinetix\Billing\Exceptions\BillingActionException;
use Happones\Kinetix\Billing\Plan;
use Illuminate\Database\Eloquent\Model;

class ConfirmNewSubscription
{
    public function handle(Model $billable, Plan $plan, string $priceId, string $type): void
    {
        if ($billable->suspended_at !== null) {
            throw new BillingActionException('This workspace is suspended.');
        }
    }
}
```

The message of a `BillingActionException` is shown to the customer as is;
any other exception is reported and answered with the generic billing error.

### The plan catalog

Every helper above funnels through `currentPlan()`, and `currentPlan()` is
resolved **once per billable per request** from an in-memory catalog of the
`plans` table. Gating a dozen things on a page — a toolbar of plan-locked
buttons, ten plan-gated [feature flags](/feature-flags), a page of
[entitlements](/entitlements) — costs **one** `plans` query, not a dozen.

```php
'billing' => [
    // The catalog is loaded at most once per request no matter what.
    // A ttl adds a persistent layer on top: zero queries across requests.
    'cache' => [
        'store' => env('KINETIX_BILLING_CACHE_STORE'),   // null = default store
        'ttl'   => env('KINETIX_BILLING_CACHE_TTL'),     // null = per-request only
    ],
],
```

What to get right:

- **The entry holds the plans' attributes, not the models**, hydrated as a
  fresh query would be. It works whatever your `cache.serializable_classes`
  allows (new Laravel 13 apps set it to `false`), and an entry in any other
  shape falls back to the query.
- **Writes through the model invalidate it automatically** — `$plan->save()`,
  `$plan->delete()` and bulk `Plan::query()->update([...])` all flush the
  catalog, so a price or feature edit applies immediately.
- **Raw `DB::table('plans')` writes do not.** They bypass Eloquent entirely.
  That is the reason to leave `ttl` null if something outside the model writes
  your plans — with no ttl the catalog is re-read once per request anyway.
- **Use a shared store on multi-server setups.** With a ttl set and a
  per-server store (`file`, `array`), a plan edited on one node stays stale on
  the others until it expires. Point it at Redis or Memcached.
- **Long-running processes.** Kinetix drops the request memo at the start of
  every request (Octane) and every queued job. A worker that changes a
  subscription mid-process and re-asks should call
  `$billable->forgetCurrentPlan()`.

### Gate routes on a capability

Two middleware, one per style:

```php
// Dot-path, 403 when denied (see below to tell it from a permission 403):
Route::post('/api/tokens', ...)->middleware('plan.feature:capabilities.api');

// Capability name, UPSELL-aware: a denied web request redirects to
// `kinetix.billing.upgrade_url` (e.g. '/billing') with a flash message;
// JSON requests (and a missing upgrade URL) get the 403.
Route::post('/api/tokens', ...)->middleware('kinetix.plan:api');
```

```dotenv
KINETIX_BILLING_UPGRADE_URL=/billing
```

#### Answer the denial per person

The upgrade page is the right answer for someone who can buy a plan. A member
who can't (billing is the owner's) needs another one: whom to ask. Set
`kinetix.billing.upsell` to a `[Class::class, 'method']` given the request
and the `PlanFeatureUnavailableException` (below). It returns the response,
or `null` for Kinetix's own answer (the upgrade page, or the 403). Kinetix
flashes nothing before it runs, so the person sees one message, yours.

```php
// config/kinetix.php
'billing' => [
    'upgrade_url' => '/billing',
    'upsell'      => [App\Billing\Upsell::class, 'respond'],
],
```

```php
namespace App\Billing;

use Happones\Kinetix\Billing\Exceptions\PlanFeatureUnavailableException;
use Happones\Kinetix\Flash\KinetixFlash;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Upsell
{
    public static function respond(Request $request, PlanFeatureUnavailableException $denial): ?Response
    {
        if ($request->user()?->can('billing.view')) {
            return null; // the upgrade page, with Kinetix's message
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => __('Ask an administrator of your company to enable it.')], 403);
        }

        KinetixFlash::info(__('Ask an administrator of your company to enable it.'));

        return redirect()->route('dashboard');
    }
}
```

It answers every plan denial that takes the upsell path: `kinetix.plan`, and a
plan or limit denial of [`kinetix.entitled`](/entitlements), on web and JSON
requests alike (check `$request->expectsJson()`). `plan.feature` throws its
403 without it. `$denial` says what was refused (`feature`, `entitlement`,
`label`, `limitReached`), and the team is the request's, as everywhere else.
Returning anything but a `Response`, a `Responsable` or `null` throws a
`LogicException`, and `kinetix:doctor` warns when the value isn't a callback.

#### Tell a plan denial from a permission denial

A route refused by a plan gate — `plan.feature`, `kinetix.plan` when it does
not redirect, and a plan or limit denial of [`kinetix.entitled`](/entitlements) —
throws `Happones\Kinetix\Billing\Exceptions\PlanFeatureUnavailableException`.
(Creating past a limit throws `PlanLimitExceededException` and consuming past an
allowance `UsageLimitExceededException`, both below; match them too if your
error page should sell an upgrade for those.) It
extends `HttpException` with status 403 and the same translated message, so an
app that ignores it sees no change. Your error page can recognize it and offer
an upgrade instead of "ask an admin for access" (the user may be the team's
owner):

```php
// bootstrap/app.php
use Happones\Kinetix\Billing\Exceptions\PlanFeatureUnavailableException;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

->withExceptions(function (Exceptions $exceptions) {
    $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
        if ($response->getStatusCode() === 403 && ! $request->expectsJson()) {
            return Inertia::render('Error', [
                'status'  => 403,
                'reason'  => $e instanceof PlanFeatureUnavailableException ? 'plan' : 'permission',
                'feature' => $e instanceof PlanFeatureUnavailableException ? $e->label ?? $e->feature : null,
            ])->toResponse($request)->setStatusCode(403);
        }

        return $response;
    });
})
```

| Property       | Holds                                                                                                                                                                                                                                                                 |
| -------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `feature`      | The plan feature dot-path that refused: `capabilities.cli` for `plan.feature:capabilities.cli`, `capabilities.api` for `kinetix.plan:api`, the entitlement's plan path or `usage.{key}` for `kinetix.entitled`. Null when thrown by `UpsellResponse::make($message)`. |
| `entitlement`  | The entitlement name, when `kinetix.entitled` refused; otherwise null.                                                                                                                                                                                                |
| `label`        | The entitlement's label (its name when none was declared), for upgrade copy; otherwise null. Map `feature` to your own labels for the two plan middleware.                                                                                                            |
| `limitReached` | True when the plan includes the feature but its usage limit is used up.                                                                                                                                                                                               |

The exception carries no team or plan data, only the names your routes and
entitlements already declare.

### Enforce usage limits on creation (`EnforcesPlanLimits`)

Add the trait to a model and creating past the plan's limit throws a
`PlanLimitExceededException` (renders as a 403 with a translated message):

```php
class Project extends Model
{
    use \Happones\Kinetix\Billing\Concerns\EnforcesPlanLimits;
}
```

- The `usage.*` key defaults to the plural snake-cased model name
  (`Project` → `usage.projects`); override `planLimitKey()`.
- The billable resolves exactly like every other billing surface
  (`kinetix.billing.billable` / `resolve_billable` / team context); override
  `planLimitBillable()`.
- The count defaults to this model narrowed by the billable's conventional
  foreign key (`team_id` / `user_id`) whenever the creating record carries
  it; override `planLimitQuery()` for custom ownership shapes.
- **Bulk inserts**: the plan itself is resolved once per request (see
  [The plan catalog](#the-plan-catalog)), but the `COUNT` runs per record. For
  a large import, check once up front with `hasReachedPlanLimit()` and insert
  with `Model::insert()` (which fires no `creating` events) instead.
- **Unlimited plans skip the COUNT entirely**, and a billing-less environment
  (no billable, no `HasPlan`) skips the check — the model keeps working.
- `$model->enforcePlanLimit()` runs the same check manually (e.g. before
  rendering a "new record" form), and the exception carries `limitKey` +
  `limit` for custom handling around bulk operations.

For checks the trait can't express (cross-model counts, monthly quotas),
`hasReachedPlanLimit()` + `abort_if` in the controller remains the manual
escape hatch.

### Gate the UI by plan (frontend)

When `kinetix.billing.enabled` is on, Kinetix shares the billable's **current
plan** (slug/name + the features JSON) as the `kinetix_billing` Inertia prop —
so menus, buttons and CTAs gate on the same dot-paths the server enforces, with
no controller wiring. The prop is sent on every visit and never kept by the
browser between visits (`kinetix.shared_props.once` ignores it, and
`kinetix_entitlements` likewise): the plan changes from provider webhooks,
outside the user's session. `useKinetixPlan()`
mirrors every backend helper:

```vue
<script setup lang="ts">
import { useKinetixPlan } from '@/composables/useKinetixPlan';

const { plan, onPlan, allows, canUseFeature, featureValue, hasReachedLimit, remaining, upgradeUrl } =
    useKinetixPlan();

allows('api');                               // sugar for canUseFeature('capabilities.api')
canUseFeature('capabilities.api');           // show the API menu item?
hasReachedLimit('usage.products', count);    // disable "Add product"?
remaining('usage.products', count);          // "3 left on your plan" (null = unlimited)
featureValue('usage.products');              // raw value
onPlan('pro');                               // plan check
upgradeUrl.value;                            // kinetix.billing.upgrade_url
</script>
```

Or declaratively with `<KinetixPlanFeature>` — the billing twin of
`<KinetixCan>`, with a capability mode and a usage-limit mode:

```vue
<!-- Capability: show a menu item only when the plan grants it -->
<KinetixPlanFeature feature="capabilities.api">
  <SidebarItem href="/api-tokens">API tokens</SidebarItem>
  <template #denied>
    <UpgradeBadge>Pro</UpgradeBadge>
  </template>
</KinetixPlanFeature>

<!-- Usage limit: CTA while under the limit, upgrade hint at the limit.
     `remaining` is exposed to both slots (null = unlimited). -->
<KinetixPlanFeature limit="usage.products" :count="products.length">
  <template #default="{ remaining }">
    <Button @click="createProduct">Add product</Button>
    <span v-if="remaining !== null" class="text-xs text-muted-foreground">
      {{ remaining }} left on your plan
    </span>
  </template>
  <template #denied>
    <Button as="a" href="/billing">Upgrade to add more products</Button>
  </template>
</KinetixPlanFeature>
```

For a whole locked MODULE (a page section the plan doesn't include),
`<KinetixPlanGate>` is `<KinetixPlanFeature>` with a built-in denied state — a
lock card with an **Upgrade CTA** pointing at `kinetix.billing.upgrade_url`:

```vue
<!-- Locked module: lock card + "Upgrade plan" CTA when denied -->
<KinetixPlanGate feature="capabilities.api">
  <ApiTokensPanel />
</KinetixPlanGate>

<!-- Same for usage limits; #locked replaces the card entirely -->
<KinetixPlanGate limit="usage.projects" :count="projects.length">
  <NewProjectForm />
  <template #locked><MyCustomUpsell /></template>
</KinetixPlanGate>
```

Use `<KinetixPlanFeature>` when the denied state should render nothing (menu
items, buttons); `<KinetixPlanGate>` when it should sell the upgrade.

### The padlock: `<KinetixPlanLock>`

`<KinetixPlanGate>` is one presentation of a locked feature. `<KinetixPlanLock>`
is the whole set — same gating props (`feature` / `limit` + `count`), four ways
to show the lock, chosen with `variant`:

| Variant | What it renders | Use it for |
|---|---|---|
| `card` (default) | Dashed lock card **replacing** the content | A whole locked module or page section |
| `overlay` | The content stays visible but blurred, dimmed and `inert`, under a centred lock | Panels/dashboards — "here's what you're missing" |
| `banner` | A row-shaped upsell strip (icon, title + plan pill, copy, CTA) | Above content the plan only partly unlocks |
| `badge` | The content dimmed with a padlock appended; any click opens the upgrade dialog | Sidebar items, tab triggers, menu entries |

<Screenshot name="plan-lock-card" alt="Plan lock — locked module card" />

<Screenshot name="plan-lock-overlay" alt="Plan lock — overlay over the locked panel" />

<Screenshot name="plan-lock-banner" alt="Plan lock — upsell banner" />

<Screenshot name="plan-lock-badge" alt="Plan lock — padlocked navigation item" />

```vue
<!-- Locked module (same as KinetixPlanGate, now with an upgrade dialog) -->
<KinetixPlanLock feature="capabilities.api">
  <ApiTokensPanel />
</KinetixPlanLock>

<!-- Locked panel: the settings stay visible behind the padlock -->
<KinetixPlanLock variant="overlay" feature="alerts.discord" feature-name="Discord alerts">
  <DiscordSettings />
</KinetixPlanLock>

<!-- Locked sidebar item: dimmed, padlocked, click sells the upgrade -->
<KinetixPlanLock variant="badge" feature="capabilities.api">
  <SidebarLink href="/api-tokens">API tokens</SidebarLink>
</KinetixPlanLock>

<!-- Standalone upsell: no feature/limit prop = always locked -->
<KinetixPlanLock variant="banner" feature-name="Real-time alerts" badge-label="Pro" />
```

Copy and behaviour are props, all optional:

| Prop | Default | Purpose |
|---|---|---|
| `featureName` | `null` | Human name woven into the default body copy and the dialog |
| `title` / `description` / `ctaLabel` | translated `kinetix.plan_*` keys | Override any string |
| `badgeLabel` | `kinetix.billing.lock.badge_label` | Plan pill next to the title (e.g. `Pro`) |
| `modal` | `kinetix.billing.lock.modal` (`true`) | CTA opens `<KinetixUpgradeModal>`; `false` links straight to the upgrade URL |
| `blur` | `kinetix.billing.lock.blur` (`true`) | `overlay`: blur the content behind the lock |
| `upgradeUrl` | `kinetix.billing.upgrade_url` | Per-instance CTA target |
| `variant` | `kinetix.billing.lock.variant` (`card`) | Presentation |

App-wide defaults live in config, so a single decision ("locks are overlays and
say Pro") applies everywhere and per-instance props still win:

```php
'lock' => [
    'variant'     => env('KINETIX_BILLING_LOCK_VARIANT', 'card'),
    'modal'       => env('KINETIX_BILLING_LOCK_MODAL', true),
    'blur'        => env('KINETIX_BILLING_LOCK_BLUR', true),
    'badge_label' => env('KINETIX_BILLING_LOCK_BADGE_LABEL'),
],
```

The `#locked` slot replaces the lock UI entirely and receives `remaining` plus
an `open()` callback for the upgrade dialog:

```vue
<KinetixPlanLock limit="usage.projects" :count="projects.length">
  <NewProjectForm />
  <template #locked="{ remaining, open }">
    <button type="button" @click="open">You've used every project on this plan</button>
  </template>
</KinetixPlanLock>
```

`<KinetixUpgradeModal>` is also usable on its own when the app wants the same
upsell dialog from its own code — `v-model:open` plus an optional
`feature-name`. Without an upgrade URL configured, neither the lock CTA nor the
dialog's CTA renders, so a lock never ships a dead-end button.

A lock with **no** `feature`/`limit` prop is an unconditional upsell (handy for
banners); with them it fails closed like every plan check — no plan, or billing
off, means locked.

### Hide it or padlock it — your call

Kinetix never decides how a plan-locked feature looks to the user. Both
behaviours are first-class, on the same dot-paths, and you pick per surface:

```vue
<!-- HIDE: the item simply isn't there for plans that don't include it -->
<KinetixPlanFeature feature="capabilities.discord">
  <SidebarLink href="/alerts/discord">Discord alerts</SidebarLink>
</KinetixPlanFeature>

<!-- PADLOCK: the item stays visible, dimmed, and sells the upgrade on click -->
<KinetixPlanLock variant="badge" feature="capabilities.discord">
  <SidebarLink href="/alerts/discord">Discord alerts</SidebarLink>
</KinetixPlanLock>
```

The same choice applies to pages and panels: render nothing (`<KinetixPlanFeature>`
with no `#denied` slot), replace the section with a lock card (`variant="card"`),
or leave it visible behind an overlay (`variant="overlay"`). Nothing here is
mandatory — an app that never wants padlocks simply never imports
`<KinetixPlanLock>`, and the backend enforcement is unchanged either way.

> Hiding is not protection. Whichever presentation you choose, the route and
> the write path must still be gated server-side (`kinetix.plan:` middleware,
> `HasPlan`, `EnforcesPlanLimits`) — a hidden link is still a reachable URL.

> **Display gating only.** The shared plan lets the SPA hide/disable UI, but the
> server must still enforce every feature and limit on the write path
> (`plan.feature` / `kinetix.plan:` middleware, `EnforcesPlanLimits`,
> `hasReachedPlanLimit()` checks) — page props are user-visible data, never
> authorization.

---

## 5. Metered usage

<Screenshot name="usage-meters" alt="Metered usage — progress meters" />

For **metered** dimensions (API calls, AI messages, storage, …) you usually
want a progress bar showing how much of the plan's included allowance has
been used — and a way to actually track and enforce that consumption.

### Tracking usage & credits (`HasMeteredUsage`)

Add the trait to the billable (next to `HasPlan`) and publish the tables
(`--tag=kinetix-billing-migrations`) to get a real consumption backend —
counters per metric key that **reset each calendar month**, plus **top-up
credits** that extend the plan's allowance:

```php
use Happones\Kinetix\Billing\Concerns\HasMeteredUsage;

class Team extends Model // + Billable, HasPlan
{
    use HasMeteredUsage;
}
```

```php
$team->consume('ai_messages');           // record 1 unit — throws (403) past allowance + credits
$team->consume('ai_messages', 5);        // record 5 units atomically
$team->canConsume('ai_messages', 5);     // graceful pre-check
$team->currentUsage('ai_messages');      // units consumed this month
$team->remainingUsage('ai_messages');    // allowance − used + credits (null = unlimited)
$team->addCredits('ai_messages', 1000);  // top-up after a one-off purchase
$team->creditsFor('ai_messages');        // remaining credit balance
```

- The **allowance** is the plan's `features.usage.{key}` (§4); no value =
  unlimited, and unlimited keys never block or touch credits.
- **Accounting**: the allowance is spent first; only the excess draws credits
  down. Everything runs in one transaction with row locks, so concurrent
  consumers can't double-spend. A failed `consume()`
  (`UsageLimitExceededException`, 403 — carries `key` and `remaining`)
  records nothing.
- **Credits persist across months**; the monthly counter resets by calendar
  month (`usagePeriodKey()` — override for lifetime counters or a
  billing-cycle anchor).
- The trait ships a default `meteredUsage()`, so `<KinetixUsageMeters>`
  renders one meter per plan `usage.*` key with the REAL tracked numbers —
  zero extra wiring. With credits on a key, the meter's limit becomes
  `allowance + credits` so the purchased headroom shows.

### Custom metrics (`meteredUsage()` by hand)

When a dimension isn't tracked through `consume()` (seats = a COUNT, storage
= a SUM), override `meteredUsage()` yourself — it's just a method on the
billable:

```php
use Happones\Kinetix\Billing\Plan;
use Happones\Kinetix\Billing\UsageMetric;

class Team extends Model // + Billable, HasPlan
{
    /** @return array<int, UsageMetric> */
    public function meteredUsage(?Plan $plan): array
    {
        return [
            UsageMetric::make('api_calls')
                ->label('API calls')
                ->used($this->apiCallsThisPeriod())
                ->unit('calls'),

            UsageMetric::make('seats')
                ->label('Seats')
                ->used($this->members()->count())
                ->limit(10), // explicit — skips the plan lookup below
        ];
    }
}
```

- Implementing `Happones\Kinetix\Billing\Contracts\ProvidesUsageMetrics` is
  **optional** (hybrid detection, like Kinetix's other contracts) — any
  billable exposing a `meteredUsage(?Plan $plan): array` method is picked up
  the same way.
- **The limit** comes from `UsageMetric::limit()` when set; otherwise it falls
  back to the current plan's `features.usage.{key}` (so `Team` and `Plan`
  stay the single source of truth for allowances — see §4). `null` on either
  side means unlimited.
- **The color** defaults to threshold-based (`primary` under 80%, `warning`
  80–99%, `danger` at/over the limit; `0 / 0`, a plan that includes none, stays
  `primary` until something is used) — fully overridable per metric:

  ```php
  UsageMetric::make('storage')->used($gb)->unit('GB')
      ->color(fn (float $percent, bool $overLimit) => $overLimit ? 'danger' : 'info');
  ```

`BillingManager::usage(): array<UsageMetricData>` resolves the metrics against
the billable's current plan, and `BillingController::index()` already passes
it as the `usage` prop — mount `<KinetixUsageMeters :metrics="usage" />`
(§8) to display it; it renders nothing when the array is empty, so it's safe
to always include even for apps with no metered pricing.

To actually bill for the usage, report it to Stripe (Cashier's
`SubscriptionItem::reportUsage()`) — typically from a scheduled command or
right after the unit of work happens:

```php
BillingManager::for($team)->reportUsage(1, $meteredPriceId);
```

---

## 6. Routes

While an admin is impersonating someone, the bundled billing routes stay
readable (plan, invoices) but every write — subscribe, cancel, resume,
payment methods — answers `403`. See [Impersonation](/impersonation).


Either flip `auto_routes` + `enabled` to `true`, or register explicitly in a routes file:

```php
\Happones\Kinetix\Billing\BillingRoutes::register();
```

Registers (under the configured prefix/name): `index`, `subscribe`, `payment-methods.add`, `payment-methods.remove`, `invoices.download`, `cancel`, `resume`, all backed by `BillingController` → `BillingManager`. With `kinetix.teams` on and spatie/laravel-permission installed, the group also gets the `kinetix.permissions.team` middleware, so roles answer in the URL's team.

### Authorization

Every billing endpoint asks `BillingManager::allows($ability, $user, $billable)` before it does anything, and a refusal is a **403**:

| Ability | Endpoints |
|---|---|
| `view` | `index` (the page), `invoices.download` |
| `manage` | `subscribe`, `payment-methods.add`, `payment-methods.remove`, `cancel`, `resume` |

The checks live on the HTTP boundary only: calling `BillingManager` from your own code is not checked, so your code decides.

The answer is decided in this order; the first rule that applies wins:

| # | Situation | `view` | `manage` |
|---|---|---|---|
| 1 | `billing.authorize` is set | what it returns (`true` only when it returns `true`) | same |
| 2 | The billable is the user (user-level billing) | allowed | allowed |
| 3 | The Permissions module is on, or you `Gate::define('billing.view' / 'billing.manage')` | the Gate, asked for `billing.view` in the **billed team's** permission context | the Gate, for `billing.manage` |
| 4 | Otherwise | allowed (the team is already one of the user's) | `$user->ownsTeam($billable)` |

With the Permissions module, `billing` is a built-in feature with two abilities, `billing.view` and `billing.manage` (run `kinetix:permissions:sync`). The seeded presets give `admin` and `editor` both and `viewer` only `billing.view`. The owner bypass (`permissions.owner_bypass`) grants them to team owners unless you scope them out. Under spatie teams the check pins the team id to the billed team for its duration, so a role held in team A never opens team B's billing.

To decide yourself, point `billing.authorize` at a callable array:

```php
'billing' => [
    'authorize' => [\App\Billing\BillingAccess::class, 'allows'],
],
```

```php
namespace App\Billing;

use Illuminate\Database\Eloquent\Model;

class BillingAccess
{
    public function allows(?Model $user, Model $billable, string $ability): bool
    {
        return $ability === 'view'
            ? $user?->belongsToTeam($billable) ?? false
            : $user?->ownsTeam($billable) ?? false;
    }
}
```

The page tells the UI what the viewer may do. `index` sends `can` (`BillingAbilitiesData`, `KinetixBillingAbilities` in TypeScript): `{ view: true, manage: boolean }`. Without `manage`, `intent` is `null`: no setup intent is created, so reading the page never makes the team a Stripe customer. The scaffolded `Billing/Index.vue` takes the `can` prop and passes `:can-subscribe="!plansLocked && can.manage"` to the pricing table (the disabled reason is `kinetix.billing_manage_forbidden`) and `:can-manage="can.manage"` to `KinetixPaymentMethods` and `KinetixSubscriptionStatus`.

`kinetix:doctor` warns when team billing is on and nobody can manage it: with permissions on, no role carries `billing.manage` and the owner bypass doesn't grant it; with permissions off, the user model has no `ownsTeam()`. Setting `billing.authorize` silences both.

::: warning Upgrading from 0.273 or earlier
Team billing used to let **any member** change the plan, the cards and the subscription, and download invoices. After the upgrade a member needs `billing.view` to read and `billing.manage` to change (or ownership without the Permissions module). Grant them, or set `billing.authorize`, re-publish the components (`php artisan vendor:publish --tag=kinetix-components --force`, for `canManage`), and re-run `kinetix:make-billing` (it overwrites `pages/Billing/Index.vue`) or add the `can` prop to your own page. User-level billing is unchanged.
:::

---

## 7. BillingManager

The controller is thin; all Cashier orchestration lives in `Happones\Kinetix\Billing\BillingManager`. Use it directly anywhere:

```php
use Happones\Kinetix\Billing\BillingManager;

$manager = BillingManager::for($user);          // or BillingManager::resolve()
$manager->plans();                               // Collection<PlanData>
$manager->subscribe('pro', $paymentMethod, 'monthly');
$manager->cancel();                              // the Stripe subscription; a no-card trial keeps running
$manager->resume();
$manager->plansLocked();                         // lock_plans_during_trial and a no-card trial running
$manager->paymentMethods();                      // camelCase arrays for the UI
$manager->invoices();
$manager->subscriptionData();
$manager->usage();                               // array<UsageMetricData> — see §5
$manager->reportUsage(1, $meteredPriceId);        // report to Stripe
```

`subscribe()` is smart: a **free** plan cancels the current subscription (downgrade); when `trial_generic` is enabled, the plan has `trial_days` and the billable has neither a subscription nor a used trial, it sets a generic trial on the billable without creating a Stripe subscription; otherwise a paid plan **swaps** an existing subscription (resuming first if on a grace period; one already on [an older price](#change-the-price-of-a-plan) of that plan and cycle keeps it) or **creates** a new one (requires a payment method).

### Full method reference

In addition to the methods above, `BillingManager` exposes:

| Method | Returns | Purpose |
|---|---|---|
| `billable()` | `Model` | The resolved billable model instance. |
| `planData(Plan $plan)` | `PlanData` | The plan as this billable sees it: the one it is on carries [the price it pays](#change-the-price-of-a-plan). |
| `hasStripeCustomer()` | `bool` | Whether the billable is a real Stripe customer — an **empty** `stripe_id` counts as none (see below). |
| `ensureStripeCustomer()` | `void` | Create the billable as a Stripe customer if it isn't one yet (called automatically before issuing intents/adding cards). |
| `setupIntent()` | `mixed` | Create a Stripe SetupIntent for collecting a card (ensures the customer first). |
| `defaultPaymentMethodId()` | `?string` | Id of the billable's default payment method, or `null`. |
| `addPaymentMethod(string $paymentMethod)` | `void` | Attach a payment method; sets it as default if none exists yet. |
| `removePaymentMethod(string $id)` | `void` | Detach the payment method with the given id. |
| `downloadInvoice(string $invoiceId)` | `mixed` | Streamed PDF download response for the invoice (vendor/product set from config). |
| `usage()` | `array<UsageMetricData>` | Metered usage metrics resolved against the current plan (empty unless the billable reports usage — see §5). |
| `reportUsage(int $quantity = 1, ?string $priceId = null)` | `void` | Report metered usage to Stripe via Cashier's `SubscriptionItem::reportUsage()`. No-op without an active subscription. |

### Empty strings are not ids

Everywhere Kinetix reads a Stripe identifier it treats **blank as absent**, not
as a value — `''` is what a form default, a CSV import or a `fill()` leaves in
a column, and passing it on produces an opaque Stripe API error far from the
cause:

- A blank `stripe_id` is **not a customer**: `ensureStripeCustomer()` creates
  one. It also clears the blank id first, because Cashier's own `hasStripeId()`
  is a plain null check, so `createAsStripeCustomer()` would otherwise throw
  `CustomerAlreadyCreated` and leave the billable permanently stuck.
- A blank `payment_method` means "none given" — `subscribe()` takes the no-card
  path (trial or default card) instead of sending `''` to Stripe;
  `addPaymentMethod('')` fails immediately with a clear message.
- A blank Stripe price on a plan means the plan has **no price for that cycle**
  (`stripePriceId()` returns `null`), so `subscribe()` reports exactly that.
- A blank subscription price never matches a plan. This one matters beyond
  ergonomics: plans whose price columns were seeded as `''` would all match a
  blank subscription price and silently grant the wrong plan's features.

---

## 8. Vue components

All components are token-only (shadcn semantic tokens) and take labels via props, so they theme and translate cleanly. Import from your published path (`@/components/kinetix/...`).

| Component | Purpose |
|---|---|
| `KinetixPricingTable` | Responsive grid of plan cards + optional monthly/yearly toggle. `visibleFeatures` keeps [long feature lists](#long-feature-lists) closed at first. `canSubscribe` (a boolean, or a function of the plan) disables the buttons; `disabledReason` says why, above the plans. `selectedSlug` rings a plan, `recommendedSlug` marks one **Recommended for you**, `trialAvailable` offers the no-card trial |
| `KinetixPlanCard` | Single plan: price, highlighted features, capability rows via `featureLabels`. `recommended` and `trialAvailable` as above |
| `KinetixPaymentMethods` | Saved cards + add-card via Stripe Elements. `canManage` (default `true`): when `false`, add/remove are hidden and `kinetix.billing_manage_forbidden` is shown as a note |
| `KinetixSubscriptionStatus` | Status badge + cancel/resume (only for a Stripe subscription; a no-card trial has none). `canManage` (default `true`): when `false`, cancel/resume are hidden |
| `KinetixInvoicesTable` | Invoice list with per-row download |
| `KinetixUsageMeters` | Metered-usage progress bars (renders nothing when there's nothing to show) |
| `KinetixPlanLock` | Plan-locked feature UI: card / overlay / banner / badge padlock + upgrade CTA |
| `KinetixUpgradeModal` | The upsell dialog the locks open (also usable standalone) |

<Screenshot name="pricing-table" alt="Pricing table — plan cards" />

### Recommend a plan and offer the trial

```vue
<KinetixPricingTable
    :plans="plans"
    :selected-slug="preselectedPlanSlug"
    :recommended-slug="recommendedPlan?.slug ?? null"
    :trial-available="trialAvailable"
    @subscribe="subscribe"
/>
```

- **`recommendedSlug`** (default `null`): the plan you suggest to this billable, from whatever your app knows (its size, its modules). That card says **Recommended for you** in place of **Popular** (`is_featured`), and gets a primary border. The current plan's **Current plan** badge always wins. Kinetix only shows the mark: it doesn't decide the recommendation, and choosing another plan works as usual.
- **`trialAvailable`** (default `false`): pass the billing page's `trialAvailable`. While it is `true`, a plan with `trial_days` (and not free) reads **Start a N-day free trial** (`kinetix.billing_start_trial`), since choosing it starts the no-card trial and charges nothing. Without it, or once the trial is taken, the buttons read **Upgrade** or **Switch plan** as before.
- `selectedSlug` (the `?plan=` the page was opened with) still only draws the ring; use both when the recommended plan arrives preselected.
- Both are presentation: `subscribe()` decides on the server whether a trial starts. Neither is scoped beyond the billable the page is for (the team, with team billing), and both work the same with teams off.

<Screenshot name="subscription-status" alt="Subscription status" />

<Screenshot name="invoices-table" alt="Invoices table" />

The `useKinetixBilling(endpoints)` composable centralises the Inertia visits (`subscribe`/`cancel`/`resume`/`addPaymentMethod`/`removePaymentMethod`) and exposes a shared `processing` flag. The scaffolded `Billing/Index.vue` wires it all together — start there.

### Stripe Elements theming (dark/light)

`KinetixPaymentMethods` mounts the Stripe card field through `useKinetixStripe`, which **reads your live shadcn tokens and resolves them to concrete `rgb()` colors** (the Stripe iframe can't inherit CSS). It also watches `<html>` for theme changes and restyles the field on the fly, so the card input matches both light and dark mode automatically. Stripe.js is loaded from the global script tag if present, else lazily from `@stripe/stripe-js`.

---

## 9. The `kinetix:make-billing` command

```bash
php artisan kinetix:make-billing            # scaffold resources/js/pages/Billing/Index.vue
php artisan kinetix:make-billing --seeder   # also scaffold database/seeders/PlanSeeder.php
```

The generated page is a complete, working example wiring every component — customise the `featureLabels` map and route URLs to taste.
