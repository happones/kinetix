<?php

declare(strict_types=1);

namespace Happones\Kinetix\Billing;

use Happones\Kinetix\Billing\Exceptions\BillingActionException;
use Happones\Kinetix\Data\PlanData;
use Happones\Kinetix\Data\UsageMetricData;
use Happones\Kinetix\Permissions\PermissionTeam;
use Happones\Kinetix\Support\ConfigCallback;
use Happones\Kinetix\Support\KinetixTeams;
use Happones\Kinetix\Support\Memo;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use RuntimeException;
use Throwable;

/**
 * Thin, framework-agnostic wrapper around Laravel Cashier for a configurable
 * billable model. Every Cashier call is guarded so a misconfigured billable
 * fails loudly rather than fatally, and all return shapes match the TypeScript
 * billing types consumed by the Vue components.
 */
class BillingManager
{
    public function __construct(protected Model $billable) {}

    // -------------------------------------------------------------------
    // Static factories
    // -------------------------------------------------------------------

    public static function for(Model $billable): self
    {
        return new self($billable);
    }

    public static function resolve(): self
    {
        $user     = auth()->user();
        $billable = static::resolveConfiguredBillable($user);

        if (! $billable instanceof Model) {
            throw new RuntimeException('Kinetix Billing could not resolve a billable model for the current request.');
        }

        return new self($billable);
    }

    /**
     * The billable for the current request, memoized per user for its
     * duration.
     *
     * In a teams app this resolution QUERIES — the `{team}` segment or the
     * subdomain is looked up as a model. `resolve()` is called from every
     * billing surface, and {@see Concerns\EnforcesPlanLimits} calls it on
     * every model `creating` event, so without the memo a bulk insert paid one
     * team query per row. The memo key carries the host and the team segment,
     * so a resolution never leaks across tenants.
     */
    protected static function resolveConfiguredBillable($user): mixed
    {
        // A host-supplied `resolve_billable` is the host's own code and its
        // cost is theirs to control (the common shape, `fn ($user) =>
        // $user->currentTeam`, is a cached relation read). Memoizing it would
        // mean guessing what it depends on, so it is always called live.
        if (! is_object($user) || config('kinetix.billing.resolve_billable')) {
            return static::lookupConfiguredBillable($user);
        }

        return Memo::remember(
            'billing.billable',
            $user,
            static::billableMemoKey(),
            static fn (): mixed => static::lookupConfiguredBillable($user),
        );
    }

    /**
     * Forget the memoized billable for a user (or for everyone). For workers
     * and tests that switch tenant within one process.
     */
    public static function forgetBillable(?object $user = null): void
    {
        Memo::flush('billing.billable', $user);
    }

    protected static function lookupConfiguredBillable($user): mixed
    {
        $resolver = config('kinetix.billing.resolve_billable');

        if ($resolver) {
            $callback = ConfigCallback::resolve($resolver) ?? (is_callable($resolver) ? $resolver : null);

            return $callback !== null ? $callback($user) : $user;
        }

        if (KinetixTeams::enabledFor('billing') || config('kinetix.tenancy.subdomain') !== null) {
            return static::resolveTeam($user) ?? $user;
        }

        return $user;
    }

    /**
     * The tenant context the billable was resolved in: the request host (for
     * subdomain tenancy), the `{team}` route segment, and the two config
     * switches the resolution branches on.
     *
     * Everything {@see lookupConfiguredBillable()} reads is in the key, so a
     * memoized billable can never be served for a different tenant — or for a
     * different tenancy MODE, which is how a test flipping
     * `kinetix.billing.teams` mid-process still gets the right answer.
     */
    protected static function billableMemoKey(): string
    {
        $request = request();
        $team    = KinetixTeams::routeSegmentFor('team', $request);

        if ($team instanceof Model) {
            $team = $team->getKey();
        }

        return implode('|', [
            'pin:'.(PermissionTeam::pinnedKey() ?? ''),
            $request->getHost(),
            is_scalar($team) ? (string) $team : '',
            KinetixTeams::enabledFor('billing') ? 'teams' : '',
            (string) config('kinetix.tenancy.subdomain'),
        ]);
    }

    protected static function resolveTeam($user): ?Model
    {
        // A pinned team (an API token's, a queued job's) outranks the route
        // and the holder's own current team.
        if (PermissionTeam::pinnedKey() !== null) {
            $pinned = KinetixTeams::currentTeam();

            if ($pinned !== null) {
                return $pinned;
            }
        }

        $subdomainColumn = config('kinetix.tenancy.subdomain');

        if ($subdomainColumn !== null) {
            return static::findTeamFromSubdomain($user, (string) $subdomainColumn) ?? ($user->currentTeam ?? null);
        }

        return static::findTeamFromRoute($user) ?? ($user->currentTeam ?? null);
    }

    protected static function findTeamFromSubdomain($user, string $column): ?Model
    {
        $parts = explode('.', request()->getHost());

        if (count($parts) < 2) {
            return null;
        }

        return static::memberTeam($user, $column, $parts[0]);
    }

    /**
     * The `{team}` (or `{current_team}`) segment as one of the user's teams.
     * Someone else's team answers 404, as {@see KinetixTeams::currentTeamKey()}
     * does: a slug in the URL never opens another business's billing.
     */
    protected static function findTeamFromRoute($user): ?Model
    {
        $request = request();
        $team    = KinetixTeams::routeSegmentFor('team', $request) ?? $request->route('current_team');

        if ($team === null) {
            return null;
        }

        if (static::readsTheSameTeamAsKinetixTeams($user)) {
            return KinetixTeams::currentTeam($request);
        }

        if ($team instanceof Model) {
            return static::memberTeam($user, $team->getKeyName(), $team->getKey());
        }

        return static::memberTeam($user, null, $team);
    }

    /**
     * Whether {@see KinetixTeams::currentTeam()} answers exactly what
     * {@see memberTeam()} would, so its per-request memo can be reused: the
     * user is the request's own, it has the teams relation, and the route
     * carries one team segment (or both with the same value) — Billing reads
     * `{team}` first, KinetixTeams `{current_team}`.
     */
    protected static function readsTheSameTeamAsKinetixTeams(mixed $user): bool
    {
        $request      = request();
        $relationName = (string) config('kinetix.team_switcher.teams_relation', 'teams');

        if (! $user instanceof Model || ! method_exists($user, $relationName)) {
            return false;
        }

        if (! $user->{$relationName}() instanceof Relation) {
            return false;
        }

        $requestUser = $request->user() ?? auth()->user();

        if (! $requestUser instanceof Model || $requestUser::class !== $user::class || (string) $requestUser->getKey() !== (string) $user->getKey()) {
            return false;
        }

        $team        = KinetixTeams::routeSegmentFor('team', $request);
        $currentTeam = $request->route('current_team');

        if ($team === null || $currentTeam === null) {
            return true;
        }

        return self::segmentValue($team) === self::segmentValue($currentTeam);
    }

    private static function segmentValue(mixed $segment): string
    {
        if ($segment instanceof Model) {
            return 'm:'.$segment::class.'#'.$segment->getKey();
        }

        return 's:'.(is_scalar($segment) ? (string) $segment : get_debug_type($segment));
    }

    /**
     * Find a team among the user's own (`team_switcher.teams_relation`) by a
     * column — the route key when none is given — or abort with 404. The team
     * model comes from that relation, not from `billing.billable`, which in a
     * user-billed app names the user.
     */
    protected static function memberTeam($user, ?string $column, mixed $value): ?Model
    {
        $relationName = (string) config('kinetix.team_switcher.teams_relation', 'teams');

        if (! $user instanceof Model || ! method_exists($user, $relationName)) {
            return static::legacyTeamLookup($column, $value);
        }

        $relation = $user->{$relationName}();

        if (! $relation instanceof Relation) {
            return static::legacyTeamLookup($column, $value);
        }

        $related = $relation->getRelated();
        $team    = $relation->where($related->qualifyColumn($column ?? $related->getRouteKeyName()), $value)->first();

        abort_if($team === null, 404);

        return $team;
    }

    /**
     * Without a teams relation there's nothing to check membership against:
     * the configured billable is looked up as before, and membership is the
     * host's middleware's to enforce.
     */
    protected static function legacyTeamLookup(?string $column, mixed $value): ?Model
    {
        /** @var class-string<Model> $modelClass */
        $modelClass = config('kinetix.billing.billable', 'App\\Models\\Team');

        if (! class_exists($modelClass)) {
            return null;
        }

        return $modelClass::query()->where($column ?? (new $modelClass)->getRouteKeyName(), $value)->first();
    }

    // -------------------------------------------------------------------
    // Authorization
    // -------------------------------------------------------------------

    /**
     * Whether `$user` may `view` (plans, invoices) or `manage` (subscribe,
     * payment methods, cancel, resume) the billing of `$billable`. Asked by
     * the billing endpoints only; the manager's own methods never check it.
     *
     * Decided in this order:
     *
     * 1. `kinetix.billing.authorize` — a callable array or invokable class,
     *    `($user, $billable, string $ability): bool` — rules alone when set;
     * 2. a user billed as themselves is allowed;
     * 3. with the Permissions module on, or a `billing.{ability}` Gate
     *    definition, the Gate decides, inside the billed team's permission
     *    context (a role held in another team never counts);
     * 4. otherwise `view` is allowed (the billable is already one of the
     *    user's teams) and `manage` needs `$user->ownsTeam($billable)`.
     */
    public static function allows(string $ability, ?Model $user, Model $billable): bool
    {
        $callback = ConfigCallback::resolve(config('kinetix.billing.authorize'));

        if ($callback !== null) {
            return $callback($user, $billable, $ability) === true;
        }

        if ($user === null) {
            return false;
        }

        if ($user::class === $billable::class && (string) $user->getKey() === (string) $billable->getKey()) {
            return true;
        }

        if (config('kinetix.permissions.enabled', false) || Gate::has("billing.{$ability}")) {
            // In the billed team's permission context: a role held in another
            // team never counts.
            return PermissionTeam::run(
                $billable->getKey(),
                static fn (): bool => Gate::forUser($user)->allows("billing.{$ability}"),
                $user,
            );
        }

        if ($ability === 'view') {
            return true;
        }

        return method_exists($user, 'ownsTeam') && (bool) $user->ownsTeam($billable);
    }

    // -------------------------------------------------------------------
    // Public accessors
    // -------------------------------------------------------------------

    public function billable(): Model
    {
        return $this->billable;
    }

    /**
     * The plans this billable may pick, ordered, as DTOs: the active ones, or
     * what the host's `billing.plan_available` callback allows.
     *
     * @return SupportCollection<int, PlanData>
     */
    public function plans(): SupportCollection
    {
        return PlanCatalog::all()
            ->filter(fn (Plan $plan): bool => $this->planAvailable($plan))
            ->sortBy(static fn (Plan $plan): array => [$plan->sort_order, (float) $plan->monthly_price])
            ->map(fn (Plan $plan): PlanData => $this->planData($plan))
            ->values();
    }

    /**
     * A plan as this billable sees it: the one it is subscribed to carries the
     * price it pays, which may be older than today's.
     */
    public function planData(Plan $plan): PlanData
    {
        $data = PlanData::fromPlan($plan);
        $kept = $this->keptPrice($plan);

        if ($kept === null || $kept['amount'] === null) {
            return $data;
        }

        if ($kept['cycle'] === 'yearly') {
            $data->yearlyPrice = $kept['amount'];
        } else {
            $data->monthlyPrice = $kept['amount'];
        }

        $data->keptPriceCycle = $kept['cycle'];

        return $data;
    }

    /**
     * Whether this billable may pick the plan: the host's
     * `billing.plan_available` callback, given ($billable, $plan), else
     * whether the plan is active. A plan negotiated for one team is an
     * inactive row the callback lets that team (and only it) see.
     */
    public function planAvailable(Plan $plan): bool
    {
        $callback = ConfigCallback::resolve(config('kinetix.billing.plan_available'));

        if ($callback !== null) {
            return (bool) $callback($this->billable, $plan);
        }

        return (bool) $plan->is_active;
    }

    /**
     * Whether a subscribe request may name this plan: one the billable may
     * pick, or the one it is already on (a retired price or a custom plan
     * stays reachable to change its cycle). An unknown slug is not.
     */
    public function mayChoosePlan(string $planSlug): bool
    {
        $plan = PlanCatalog::bySlug($planSlug);

        if ($plan === null) {
            return false;
        }

        if ($this->planAvailable($plan)) {
            return true;
        }

        $current = $this->billableCurrentPlan() ?? $this->genericTrialPlan();

        return $current !== null && $current->slug === $plan->slug;
    }

    public function currentPlan(): ?Plan
    {
        return $this->billableCurrentPlan()
            ?? $this->genericTrialPlan()
            ?? $this->resolveFreePlan();
    }

    // -------------------------------------------------------------------
    // Stripe helpers
    // -------------------------------------------------------------------

    /**
     * Whether the billable is a real Stripe customer.
     *
     * Deliberately stricter than Cashier's own `hasStripeId()` (`! is_null()`):
     * an EMPTY `stripe_id` is not a customer, it's an uninitialized column —
     * something a form default, a CSV import or a `->fill()` with `''` leaves
     * behind routinely. Treating it as a customer sends `''` to the Stripe API
     * and fails deep inside the call instead of here.
     */
    public function hasStripeCustomer(): bool
    {
        return filled($this->billable->stripe_id ?? null);
    }

    public function ensureStripeCustomer(): void
    {
        if ($this->hasStripeCustomer()) {
            return;
        }

        if (! method_exists($this->billable, 'createAsStripeCustomer')) {
            return;
        }

        // A blank-but-not-null id makes Cashier's `hasStripeId()` true, so
        // `createAsStripeCustomer()` would throw CustomerAlreadyCreated and the
        // billable would stay stuck forever. Clear it first, then create.
        if (($this->billable->stripe_id ?? null) !== null) {
            $this->billable->stripe_id = null;
            $this->billable->save();
        }

        $this->billable->createAsStripeCustomer();
    }

    /**
     * The SetupIntent the billing page's card form confirms, for the billable's
     * Stripe customer — made here when it has none yet.
     *
     * The customer is what lets a card authenticated once (3-D Secure) be
     * charged later without asking again. Confirmed on a customerless intent,
     * the card was authenticated for nobody: the subscription's first charge
     * asked for confirmation again and sent the payer off to Stripe. Null
     * without a Stripe secret, where creating either threw "api_key cannot be
     * the empty string" and the page answered a 500.
     */
    public function setupIntent(): mixed
    {
        $billable = $this->billable;

        if (! method_exists($billable, 'createSetupIntent') || ! $this->stripeConfigured()) {
            return null;
        }

        $this->ensureStripeCustomer();

        return $billable->createSetupIntent();
    }

    /**
     * Whether the billable can still start a generic (card-less) trial: the
     * mode is on, some paid plan offers trial days, the trial is unused and
     * there is no subscription, not even one with a payment overdue. A free
     * plan never starts one, whatever its trial days. What the billing page's
     * "no payment method required" notice needs; the mode flag alone showed it to every team,
     * including ones with no plan to trial.
     */
    public function genericTrialAvailable(): bool
    {
        if (! $this->isTrialGenericEnabled() || $this->holdsSubscription() || $this->hasAlreadyUsedTrial()) {
            return false;
        }

        return $this->plans()->contains(static fn (PlanData $plan): bool => ! $plan->isFree && ($plan->trialDays ?? 0) > 0);
    }

    /**
     * Whether {@see subscribe()} to this plan starts its no-card trial instead
     * of a subscription.
     */
    public function startsGenericTrial(string $planSlug): bool
    {
        $plan = PlanCatalog::bySlug($planSlug);

        return $plan !== null && ! $plan->isFree() && $this->shouldUseGenericTrial($plan);
    }

    /**
     * Whether a Stripe secret is configured, the one call to Stripe needs.
     */
    public function stripeConfigured(): bool
    {
        return filled(config('cashier.secret') ?? config('services.stripe.secret'));
    }

    /**
     * What the billing page reads from Stripe — the cards, the default one,
     * the invoices — read only for a real customer with a Stripe secret, and
     * never at the cost of the page: without the secret every read threw
     * "api_key cannot be the empty string", and a Stripe outage answered a
     * 500 where the plans could still be shown. A failure is reported and the
     * fallback is what the page shows.
     *
     * @template TValue
     *
     * @param  callable(): TValue $read
     * @param  TValue             $fallback
     * @return TValue
     */
    protected function readFromStripe(callable $read, mixed $fallback): mixed
    {
        if (! $this->stripeConfigured() || ! $this->hasStripeCustomer()) {
            return $fallback;
        }

        try {
            return $read();
        } catch (Throwable $e) {
            report($e);

            return $fallback;
        }
    }

    /**
     * @return array<int, array{id: string, brand: string, last4: string, expMonth: int, expYear: int}>
     */
    public function paymentMethods(): array
    {
        $billable = $this->billable;

        if (! method_exists($billable, 'paymentMethods')) {
            return [];
        }

        return $this->readFromStripe(static fn (): array => $billable->paymentMethods()
            ->map(static fn ($pm): array => [
                'id'       => $pm->id,
                'brand'    => $pm->card->brand,
                'last4'    => $pm->card->last4,
                'expMonth' => $pm->card->exp_month,
                'expYear'  => $pm->card->exp_year,
            ])
            ->values()
            ->all(), []);
    }

    public function defaultPaymentMethodId(): ?string
    {
        $billable = $this->billable;

        if (! method_exists($billable, 'defaultPaymentMethod')) {
            return null;
        }

        return $this->readFromStripe(static fn (): ?string => $billable->defaultPaymentMethod()?->id, null);
    }

    /**
     * @return array<int, array{id: string, date: string, total: string, status: string, url: string}>
     */
    public function invoices(): array
    {
        $billable = $this->billable;

        if (! method_exists($billable, 'invoices')) {
            return [];
        }

        return $this->readFromStripe(static fn (): array => $billable->invoices()
            ->map(static fn ($invoice): array => [
                'id'     => $invoice->id,
                'date'   => $invoice->date()->toFormattedDateString(),
                'total'  => (string) $invoice->total(),
                'status' => (string) $invoice->status,
                'url'    => (string) $invoice->invoice_pdf,
            ])
            ->values()
            ->all(), []);
    }

    // -------------------------------------------------------------------
    // Subscription data
    // -------------------------------------------------------------------

    /**
     * @return array{active: bool, onGracePeriod: bool, status: ?string, endsAt: ?string, stripePrice: ?string, onTrial: bool, trialEndsAt: ?string, onGenericTrial: bool, trialPlan: ?string, trialPlanName: ?string}
     */
    public function subscriptionData(): array
    {
        $subscription = $this->subscription();

        return [
            'active'        => $subscription !== null && (bool) ($subscription->active() ?? false),
            'onGracePeriod' => $subscription !== null && (bool) ($subscription->onGracePeriod() ?? false),
            'status'        => $subscription !== null ? (string) ($subscription->stripe_status ?? '') : null,
            'endsAt'        => $subscription !== null ? $subscription->ends_at?->toIso8601String() : null,
            'stripePrice'   => $subscription !== null && filled($subscription->stripe_price ?? null)
                ? (string) $subscription->stripe_price
                : null,
            ...$this->resolveTrialData($subscription),
        ];
    }

    /**
     * Metered usage for the current billing period, for the
     * `<KinetixUsageMeters>` progress display. Empty unless the billable
     * implements {@see Contracts\ProvidesUsageMetrics} (or just exposes a
     * `meteredUsage(?Plan $plan): array` method — hybrid detection) — that
     * app-specific logic is the only piece Kinetix can't know on its own
     * (how many API calls, seats, GB were actually consumed).
     *
     * @return array<int, UsageMetricData>
     */
    public function usage(): array
    {
        if (! method_exists($this->billable, 'meteredUsage')) {
            return [];
        }

        $plan = $this->currentPlan();

        /** @var array<int, UsageMetric> $metrics */
        $metrics = (array) $this->billable->meteredUsage($plan);

        return array_map(
            static fn (UsageMetric $metric): UsageMetricData => UsageMetricData::fromMetric($metric, $plan),
            $metrics,
        );
    }

    // -------------------------------------------------------------------
    // Subscription lifecycle
    // -------------------------------------------------------------------

    public function subscribe(string $planSlug, ?string $paymentMethod = null, string $cycle = 'monthly'): void
    {
        // A blank payment method means "none given" — forms and JSON payloads
        // send `''` for an untouched field, and passing it on would reach
        // Stripe as an invalid id instead of taking the no-card path here.
        $paymentMethod = filled($paymentMethod) ? $paymentMethod : null;

        $plan = $this->resolvePlan($planSlug);

        if ($this->plansLocked() && $planSlug !== ($this->billable->trial_plan ?? null)) {
            throw BillingActionException::plansLockedDuringTrial();
        }

        if ($plan->isFree()) {
            $this->cancelActiveSubscription();
            $this->clearGenericTrialIfActive();

            return;
        }

        if ($this->shouldUseGenericTrial($plan)) {
            $this->startGenericTrial($planSlug, $plan);

            return;
        }

        $this->whileHoldingSubscribeLock(
            fn () => $this->handlePaidSubscription($plan, $planSlug, $paymentMethod, $cycle),
        );
    }

    public function addPaymentMethod(string $paymentMethod): void
    {
        if (blank($paymentMethod)) {
            throw new RuntimeException('A payment method id is required to add a payment method.');
        }

        $this->ensureStripeCustomer();
        $this->billable->addPaymentMethod($paymentMethod);

        if ($this->billable->hasDefaultPaymentMethod()) {
            return;
        }

        $this->billable->updateDefaultPaymentMethod($paymentMethod);
    }

    public function removePaymentMethod(string $id): void
    {
        if (blank($id)) {
            return;
        }

        $paymentMethod = $this->billable->findPaymentMethod($id);

        $paymentMethod?->delete();
    }

    public function downloadInvoice(string $invoiceId): mixed
    {
        return $this->billable->downloadInvoice($invoiceId, [
            'vendor'  => (string) config('app.name'),
            'product' => (string) config('kinetix.billing.product', 'Subscription'),
        ]);
    }

    /**
     * Report metered usage to Stripe for the active subscription (Cashier's
     * `SubscriptionItem::reportUsage()`) — the write-side companion to
     * {@see usage()}'s read-only progress display. A no-op when there is no
     * active subscription or the price id doesn't match a subscription item.
     *
     * @param string|null $priceId the metered price's Stripe id; null uses the
     *                             subscription's single item (a plan with more
     *                             than one price must pass it explicitly)
     */
    public function reportUsage(int $quantity = 1, ?string $priceId = null): void
    {
        $subscription = $this->subscription();

        if ($subscription === null) {
            return;
        }

        if ($priceId !== null && method_exists($subscription, 'reportUsageFor')) {
            $subscription->reportUsageFor($priceId, $quantity);

            return;
        }

        if (method_exists($subscription, 'reportUsage')) {
            $subscription->reportUsage($quantity);
        }
    }

    /**
     * Cancel the Stripe subscription at the end of its paid period. A no-card
     * trial has nothing to cancel and is left running: ending it would close
     * the trial for good (`trial_taken_at` stays), with no period paid.
     */
    public function cancel(): void
    {
        if ($this->subscribed()) {
            $this->subscription()->cancel();
        }
    }

    /**
     * Whether plans are locked while the no-card trial runs
     * (`billing.lock_plans_during_trial`). The trial's own plan, when it has
     * one, still takes a subscription.
     */
    public function plansLocked(): bool
    {
        return (bool) config('kinetix.billing.lock_plans_during_trial', false) && $this->isOnGenericTrial();
    }

    public function resume(): void
    {
        $subscription = $this->subscription();

        if ($subscription === null) {
            return;
        }

        if (! $subscription->onGracePeriod()) {
            return;
        }

        $subscription->resume();
    }

    // -------------------------------------------------------------------
    // Config helpers
    // -------------------------------------------------------------------

    /**
     * @return class-string<Plan>
     */
    protected function planModel(): string
    {
        return config('kinetix.billing.plan_model', Plan::class);
    }

    protected function isTrialGenericEnabled(): bool
    {
        return (bool) config('kinetix.billing.trial_generic', false);
    }

    protected function subscriptionType(): string
    {
        return (string) config('kinetix.billing.subscription', 'default');
    }

    // -------------------------------------------------------------------
    // Cashier guards
    // -------------------------------------------------------------------

    /**
     * The subscription the page shows and cancel, resume and swap act on: the
     * newest one of the type that is still valid, else the newest.
     */
    protected function subscription(): mixed
    {
        return CurrentSubscription::of($this->billable, $this->subscriptionType());
    }

    /**
     * Whether the billable holds a subscription of the type. Cashier's
     * `subscribed()` reads only the newest row, so an older one still valid
     * next to a newer one that ended counts too.
     */
    protected function subscribed(): bool
    {
        if (! method_exists($this->billable, 'subscribed')) {
            return false;
        }

        if ($this->billable->subscribed($this->subscriptionType())) {
            return true;
        }

        $subscription = $this->subscription();

        return is_object($subscription) && method_exists($subscription, 'valid') && $subscription->valid();
    }

    /**
     * Whether there is a subscription a trial must not replace: one the
     * billable is on, or one Stripe still holds with a payment overdue.
     */
    protected function holdsSubscription(): bool
    {
        if ($this->subscribed()) {
            return true;
        }

        $subscription = $this->subscription();

        return is_object($subscription) && CurrentSubscription::open($subscription);
    }

    protected function hasDefaultPaymentMethod(): bool
    {
        return method_exists($this->billable, 'hasDefaultPaymentMethod')
            && $this->billable->hasDefaultPaymentMethod();
    }

    protected function isOnGenericTrial(): bool
    {
        if (! $this->isTrialGenericEnabled()) {
            return false;
        }

        return method_exists($this->billable, 'onGenericTrial')
            && $this->billable->onGenericTrial();
    }

    protected function hasAlreadyUsedTrial(): bool
    {
        return $this->billable->getAttribute('trial_taken_at') !== null;
    }

    // -------------------------------------------------------------------
    // Current plan resolution
    // -------------------------------------------------------------------

    protected function billableCurrentPlan(): ?Plan
    {
        if (! method_exists($this->billable, 'currentPlan')) {
            return null;
        }

        return $this->billable->currentPlan() ?: null;
    }

    protected function genericTrialPlan(): ?Plan
    {
        if (! $this->isOnGenericTrial()) {
            return null;
        }

        // A blank slug is no slug: matching it would look up `slug === ''`.
        return PlanCatalog::bySlug($this->billable->trial_plan ?? null);
    }

    protected function resolveFreePlan(): ?Plan
    {
        return PlanCatalog::free();
    }

    // -------------------------------------------------------------------
    // Trial resolution
    // -------------------------------------------------------------------

    /**
     * @param  object|null                                                                                                  $subscription
     *                                                                                                                                    `trialPlan` is the plan's slug; `trialPlanName` the name a reader knows
     *                                                                                                                                    it by, the one the page says ("You're trying Pro").
     * @return array{onTrial: bool, trialEndsAt: ?string, onGenericTrial: bool, trialPlan: ?string, trialPlanName: ?string}
     */
    protected function resolveTrialData($subscription): array
    {
        if ($this->isOnGenericTrial()) {
            return [
                'onTrial'        => true,
                'trialEndsAt'    => $this->genericTrialEndsAt(),
                'onGenericTrial' => true,
                'trialPlan'      => $this->billable->trial_plan     ?? null,
                'trialPlanName'  => $this->genericTrialPlan()->name ?? ($this->billable->trial_plan ?? null),
            ];
        }

        $stripeTrial = $this->isOnStripeTrial($subscription);

        return [
            'onTrial'        => $stripeTrial,
            'trialEndsAt'    => $stripeTrial ? $subscription->trial_ends_at?->toIso8601String() : null,
            'onGenericTrial' => false,
            'trialPlan'      => null,
            'trialPlanName'  => null,
        ];
    }

    protected function isOnStripeTrial($subscription): bool
    {
        if ($this->isTrialGenericEnabled()) {
            return false;
        }

        if ($subscription === null) {
            return false;
        }

        return method_exists($subscription, 'onTrial') && $subscription->onTrial();
    }

    protected function genericTrialEndsAt(): ?string
    {
        if (! method_exists($this->billable, 'trialEndsAt')) {
            return null;
        }

        return $this->billable->trialEndsAt($this->subscriptionType())?->toIso8601String();
    }

    // -------------------------------------------------------------------
    // Subscribe subroutines
    // -------------------------------------------------------------------

    protected function resolvePlan(string $planSlug): Plan
    {
        /** @var Plan $plan */
        $plan = $this->planModel()::query()->where('slug', $planSlug)->firstOrFail();

        return $plan;
    }

    /**
     * A trial is for a billable with no subscription. One that pays and never
     * took a trial changes plan like any other: starting the trial cancelled
     * the subscription it was paying for.
     */
    protected function shouldUseGenericTrial(Plan $plan): bool
    {
        if (! $this->isTrialGenericEnabled()) {
            return false;
        }

        if ($plan->trial_days === null || $plan->trial_days <= 0) {
            return false;
        }

        return ! $this->hasAlreadyUsedTrial() && ! $this->holdsSubscription();
    }

    protected function cancelActiveSubscription(): void
    {
        if (! $this->subscribed()) {
            return;
        }

        $this->subscription()->cancel();
    }

    protected function startGenericTrial(string $planSlug, Plan $plan): void
    {
        $this->setGenericTrialData($plan->trial_days, $planSlug);
    }

    protected function handlePaidSubscription(Plan $plan, string $planSlug, ?string $paymentMethod, string $cycle): void
    {
        $priceId = $plan->stripePriceId($cycle);

        if (blank($priceId)) {
            throw new RuntimeException("Plan [{$planSlug}] has no Stripe price id for the [{$cycle}] cycle.");
        }

        if ($this->subscribed()) {
            if (($this->keptPrice($plan)['cycle'] ?? null) === $cycle) {
                $this->keepSubscription($this->subscription());
            } else {
                $this->swapExistingSubscription($priceId);
            }

            // In this mode the plan is read from a running trial first, so one
            // left on would hide the plan just paid for.
            if ($this->isTrialGenericEnabled()) {
                $this->clearGenericTrialIfActive();
            }

            return;
        }

        $live = $this->reconcileWithStripe();

        if ($live !== null) {
            $this->clearGenericTrialIfActive();

            if (($this->keptPrice($plan, $live)['cycle'] ?? null) === $cycle) {
                $this->keepSubscription($live);
            } else {
                $this->swapSubscription($live, $priceId);
            }

            return;
        }

        // Every refusal comes before anything is written: a running no-card
        // trial is ended, and an abandoned subscription cancelled, only once
        // the new subscription is going ahead.
        $this->validatePaymentMethod($paymentMethod, $plan);
        $this->runBeforeNewSubscription($plan, $priceId);
        $this->clearGenericTrialIfActive();
        $this->cancelIncompleteSubscription();
        $this->createNewSubscription($priceId, $paymentMethod, $plan);
    }

    /**
     * The live Stripe subscription the local row lost track of, mirrored back
     * onto it, or null when Stripe holds none and a new one may be created.
     *
     * The local row is written by Stripe's webhooks; when one is lost it stays
     * `past_due` or canceled while Stripe goes on charging, and creating a new
     * subscription made the team pay two plans. Asked only on the way to
     * creating one, so it costs one Stripe call per new subscription and none
     * on page loads. A failing read throws, and nothing is created.
     *
     * @throws BillingActionException When Stripe holds a subscription that
     *                                needs a payment, or more than one.
     */
    protected function reconcileWithStripe(): ?Model
    {
        if (! $this->canReadStripeSubscriptions()) {
            return null;
        }

        $reconciler = new StripeSubscriptionReconciler($this->billable, $this->subscriptionType());
        $live       = $reconciler->liveSubscriptions();

        if ($live === []) {
            return null;
        }

        if (count($live) > 1) {
            report(new RuntimeException(sprintf(
                'Billable [%s:%s] holds %d live Stripe subscriptions of type [%s] (%s); a new one was refused.',
                $this->billable->getMorphClass(),
                (string) $this->billable->getKey(),
                count($live),
                $this->subscriptionType(),
                implode(', ', array_map(static fn (array $data): string => (string) ($data['id'] ?? '?'), $live)),
            )));

            throw BillingActionException::duplicateSubscriptions();
        }

        $subscription = $reconciler->mirror($live[0]);

        if (method_exists($this->billable, 'forgetCurrentPlan')) {
            $this->billable->forgetCurrentPlan();
        }

        if (method_exists($subscription, 'valid') && $subscription->valid()) {
            return $subscription;
        }

        throw BillingActionException::subscriptionNeedsAttention();
    }

    /**
     * A Stripe secret, a real customer and a Cashier billable: without any of
     * them there is no Stripe subscription to find.
     */
    protected function canReadStripeSubscriptions(): bool
    {
        if (! $this->stripeConfigured() || ! $this->hasStripeCustomer()) {
            return false;
        }

        return method_exists($this->billable, 'stripe') && method_exists($this->billable, 'subscriptions');
    }

    /**
     * Calls the `billing.before_new_subscription` callback, given the
     * billable, the plan, the price and the subscription type. It may check
     * anything of its own and throw a BillingActionException to refuse.
     */
    protected function runBeforeNewSubscription(Plan $plan, string $priceId): void
    {
        $callback = ConfigCallback::resolve(config('kinetix.billing.before_new_subscription'));

        if ($callback === null) {
            return;
        }

        $callback($this->billable, $plan, $priceId, $this->subscriptionType());
    }

    /**
     * Runs a subscription change while holding a lock for the billable, so
     * two clicks (or two tabs) cannot both create a subscription. The second
     * is refused; it does not wait.
     *
     * A cache store without locks, or one that fails (a database store with no
     * `cache_locks` table, Redis down), runs the change unlocked, the failure
     * reported: the lock guards against a double click and must not take
     * subscribing down with it.
     */
    protected function whileHoldingSubscribeLock(callable $callback): void
    {
        $lock     = null;
        $acquired = false;

        try {
            $store = Cache::store()->getStore();

            if ($store instanceof LockProvider) {
                $lock     = $store->lock($this->subscribeLockKey(), 60);
                $acquired = $lock->get();
            }
        } catch (Throwable $e) {
            report($e);
            $lock = null;
        }

        if ($lock === null) {
            $callback();

            return;
        }

        if (! $acquired) {
            throw BillingActionException::subscriptionInProgress();
        }

        try {
            $callback();
        } finally {
            try {
                $lock->release();
            } catch (Throwable $e) {
                report($e);
            }
        }
    }

    protected function subscribeLockKey(): string
    {
        return implode(':', [
            'kinetix',
            'billing',
            'subscribe',
            $this->billable->getMorphClass(),
            (string) $this->billable->getKey(),
            $this->subscriptionType(),
        ]);
    }

    /**
     * Bring a subscription left `incomplete` up to date with Stripe.
     *
     * Its first payment is confirmed on Cashier's page, and Stripe tells the
     * app through a webhook. Until that arrives — late, or never where the
     * webhook is not set up — the team that just paid kept its old plan. Read
     * once per page load and only for an `incomplete` subscription; a failure
     * is reported and the page renders with what it has.
     */
    public function refreshIncompleteSubscription(): void
    {
        $subscription = $this->subscription();

        if (! is_object($subscription)
            || ! method_exists($subscription, 'incomplete')
            || ! method_exists($subscription, 'syncStripeStatus')
            || ! $subscription->incomplete()
            || ! $this->stripeConfigured()) {
            return;
        }

        try {
            $subscription->syncStripeStatus();
        } catch (Throwable $e) {
            report($e);

            return;
        }

        if (method_exists($this->billable, 'forgetCurrentPlan')) {
            $this->billable->forgetCurrentPlan();
        }
    }

    /**
     * A subscription whose first payment was never confirmed is not one the
     * billable holds (`subscribed()` is false for it), so trying again creates
     * a new one. The abandoned one is cancelled first rather than left open
     * next to it, waiting for a payment nobody will make.
     */
    protected function cancelIncompleteSubscription(): void
    {
        $subscription = $this->subscription();

        if (! is_object($subscription) || ! method_exists($subscription, 'incomplete') || ! method_exists($subscription, 'cancelNow')) {
            return;
        }

        if ($subscription->incomplete()) {
            $subscription->cancelNow();
        }
    }

    protected function swapExistingSubscription(string $priceId): void
    {
        $this->swapSubscription($this->subscription(), $priceId);
    }

    /**
     * Resume a subscription set to cancel, then move it to the price.
     */
    protected function swapSubscription(object $subscription, string $priceId): void
    {
        if ($subscription->onGracePeriod()) {
            $subscription->resume();
        }

        $subscription->swap($priceId);
    }

    /**
     * Go on with the subscription as it is, resumed if it was set to cancel.
     */
    protected function keepSubscription(object $subscription): void
    {
        if ($subscription->onGracePeriod()) {
            $subscription->resume();
        }
    }

    /**
     * The price of this plan the billable is subscribed at, when it is not the
     * one the plan sells at now. Asking again for the plan and cycle it has
     * then changes nothing: moving it to today's price would raise what it
     * pays without a word. An app that means to do that swaps the
     * subscription itself.
     *
     * @return array{id: string, cycle: 'monthly'|'yearly', amount: float|null}|null
     */
    protected function keptPrice(Plan $plan, ?object $subscription = null): ?array
    {
        $prices = $plan->otherPrices();

        if ($prices === []) {
            return null;
        }

        $subscription ??= $this->subscription();

        if (! is_object($subscription) || ! CurrentSubscription::valid($subscription)) {
            return null;
        }

        $priceId = (string) ($subscription->stripe_price ?? '');

        // Sold by a plan now, this one or another: not a kept price.
        if (PlanCatalog::byPriceId($priceId)?->getKey() !== $plan->getKey()) {
            return null;
        }

        if (in_array($priceId, [$plan->stripePriceId('monthly'), $plan->stripePriceId('yearly')], true)) {
            return null;
        }

        foreach ($prices as $price) {
            if ($price['id'] === $priceId) {
                return $price;
            }
        }

        return null;
    }

    protected function clearGenericTrialIfActive(): void
    {
        if (! $this->isOnGenericTrial()) {
            return;
        }

        $this->setGenericTrialData(null, null);
    }

    protected function setGenericTrialData(?int $trialDays, ?string $planSlug): void
    {
        $data = [
            'trial_ends_at' => $trialDays !== null ? now()->addDays($trialDays) : null,
            'trial_plan'    => $planSlug,
        ];

        if ($trialDays !== null) {
            $data['trial_taken_at'] = now();
        }

        $this->billable->forceFill($data)->save();
    }

    protected function validatePaymentMethod(?string $paymentMethod, Plan $plan): void
    {
        if ($paymentMethod !== null) {
            return;
        }

        if (! $this->isTrialGenericEnabled() && $plan->trial_days !== null && $plan->trial_days > 0) {
            return;
        }

        if ($this->hasDefaultPaymentMethod()) {
            return;
        }

        if ($this->hasAlreadyUsedTrial() && ! $this->isOnGenericTrial()) {
            throw BillingActionException::trialAlreadyUsed();
        }

        throw BillingActionException::paymentMethodRequired();
    }

    protected function createNewSubscription(string $priceId, ?string $paymentMethod, Plan $plan): void
    {
        $builder = $this->billable->newSubscription($this->subscriptionType(), $priceId);

        // Charged right away, off-session, with the card the billing page
        // authenticated. Cashier's default (`default_incomplete`) leaves the
        // first payment for the customer to confirm, so Stripe asked for 3-D
        // Secure again on a card it had just authenticated. A charge that still
        // needs confirming throws IncompletePayment as before.
        if (method_exists($builder, 'allowPaymentFailures')) {
            $builder->allowPaymentFailures();
        }

        // The type travels in the metadata, as Cashier's Checkout does, so a
        // webhook that creates the local row types it right and the Stripe
        // subscription can be told apart from others of the customer.
        if (method_exists($builder, 'withMetadata')) {
            $builder->withMetadata(['type' => $this->subscriptionType(), 'name' => $this->subscriptionType()]);
        }

        if (! $this->isTrialGenericEnabled() && $plan->trial_days !== null && $plan->trial_days > 0) {
            $builder->trialDays($plan->trial_days);
        }

        $builder->create($paymentMethod);
    }
}
