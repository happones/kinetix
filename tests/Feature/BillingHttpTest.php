<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Billing\BillingRoutes;
use Happones\Kinetix\Billing\Plan;
use Happones\Kinetix\Flash\KinetixFlash;
use Happones\Kinetix\Tests\TestCase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Inertia\ServiceProvider as InertiaServiceProvider;
use Laravel\Cashier\Exceptions\IncompletePayment;
use Laravel\Cashier\Payment;
use Stripe\PaymentIntent;

class HttpBillableSubscription
{
    /** @var array<int, string> */
    public array $calls = [];

    public function __construct(public bool $grace = false) {}

    public string $stripe_status = 'active';

    public ?object $ends_at = null;

    public ?string $stripe_price = 'price_pro_m';

    public function onTrial(): bool
    {
        return false;
    }

    public function active(): bool
    {
        return true;
    }

    public function onGracePeriod(): bool
    {
        return $this->grace;
    }

    public function cancel(): void
    {
        $this->calls[] = 'cancel';
    }

    public function resume(): void
    {
        $this->calls[] = 'resume';
    }

    public function swap(string $price): void
    {
        $this->calls[] = "swap:{$price}";
    }

    public function incomplete(): bool
    {
        return $this->stripe_status === 'incomplete';
    }

    public function syncStripeStatus(): void
    {
        $this->calls[]       = 'syncStripeStatus';
        $this->stripe_status = 'active';
    }
}

class HttpSubscriptionBuilder
{
    public function __construct(public HttpBillable $billable, public string $price) {}

    public function trialDays(int $days): self
    {
        return $this;
    }

    public function create(?string $paymentMethod = null): void
    {
        // Stripe wanting the first charge confirmed (3-D Secure).
        if ($this->price === 'price_needs_action') {
            throw new IncompletePayment(
                new Payment(PaymentIntent::constructFrom(['id' => 'pi_needs_action', 'status' => 'requires_action'])),
                'The payment needs to be confirmed.',
            );
        }

        $this->billable->calls[] = "create:{$this->price}:{$paymentMethod}";
    }
}

class HttpBillable extends Authenticatable
{
    protected $table = 'http_billables';

    public $timestamps = false;

    protected $guarded = [];

    public ?string $stripe_id = 'cus_1';

    /** @var array<int, string> */
    public array $calls = [];

    public ?HttpBillableSubscription $sub = null;

    public bool $genericTrial = false;

    public function onGenericTrial(): bool
    {
        return $this->genericTrial;
    }

    public function subscribed(string $type = 'default'): bool
    {
        return $this->sub !== null;
    }

    public function subscription(string $type = 'default'): ?HttpBillableSubscription
    {
        return $this->sub;
    }

    public function newSubscription(string $type, string $price): HttpSubscriptionBuilder
    {
        return new HttpSubscriptionBuilder($this, $price);
    }

    public function paymentMethods(): Collection
    {
        return collect();
    }

    public function defaultPaymentMethod(): ?object
    {
        return null;
    }

    public function hasDefaultPaymentMethod(): bool
    {
        return false;
    }

    public function addPaymentMethod(string $paymentMethod): void
    {
        $this->calls[] = "addPaymentMethod:{$paymentMethod}";
    }

    public function findPaymentMethod(string $id): ?object
    {
        return $id === 'pm_known' ? (object) ['id' => $id] : null;
    }
}

/** A billable already subscribed to a given plan (Cashier's currentPlan()). */
class HttpBillableOnPlan extends HttpBillable
{
    public ?Plan $onPlan = null;

    public function currentPlan(): ?Plan
    {
        return $this->onPlan;
    }
}

/** The host's rule: a custom plan belongs to the billable whose id it names. */
class HttpCustomPlans
{
    /** @var array<int, array{0: mixed, 1: string}> */
    public static array $calls = [];

    public static function isAvailableTo(mixed $billable, Plan $plan): bool
    {
        self::$calls[] = [$billable?->getKey(), $plan->slug];

        return $plan->is_active || $plan->slug === 'custom-'.$billable?->getKey();
    }
}

/**
 * The billing routes are the package's money path — subscribe, payment methods,
 * invoices, cancel/resume — and were previously only exercised through the
 * manager, never over HTTP. These cover the endpoint contract: validation,
 * authentication, and that each route reaches the billable it should.
 */
class BillingHttpTest extends TestCase
{
    /**
     * Inertia's provider too, as every host has it: it registers the
     * `Request::inertia()` macro that tells an Inertia visit from a plain one.
     *
     * @param  Application        $app
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), InertiaServiceProvider::class];
    }

    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        // The real middleware stack, unlike the rest of the suite: these routes
        // must not be reachable by a guest.
        $app['config']->set('kinetix.billing.middleware', ['web', 'auth']);
        $app['config']->set('kinetix.billing.enabled', true);
        $app['config']->set('kinetix.billing.view', 'Billing/Index');
    }

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('http_billables', function (Blueprint $table) {
            $table->increments('id');
        });

        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->decimal('monthly_price', 8, 2)->default(0);
            $table->decimal('yearly_price', 8, 2)->nullable();
            $table->string('stripe_monthly_price_id')->nullable();
            $table->string('stripe_yearly_price_id')->nullable();
            $table->json('features')->nullable();
            $table->json('highlighted_features')->nullable();
            $table->unsignedInteger('trial_days')->nullable();
            $table->boolean('is_free')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Plan::create([
            'name'                    => 'Pro',
            'slug'                    => 'pro',
            'monthly_price'           => 29,
            'stripe_monthly_price_id' => 'price_pro_m',
            'stripe_yearly_price_id'  => 'price_pro_y',
        ]);

        Route::get('login', fn () => 'login')->name('login');

        BillingRoutes::register();
    }

    private function billable(): HttpBillable
    {
        $billable = HttpBillable::create([]);

        // The host names its own billable; the resolver is the documented hook.
        config()->set('kinetix.billing.resolve_billable', fn () => $billable);

        return $billable;
    }

    public function test_a_guest_cannot_reach_any_billing_route(): void
    {
        $this->billable();

        $this->get(route('billing.index'))->assertRedirect();
        $this->post(route('billing.subscribe'), ['plan_slug' => 'pro'])->assertRedirect();
        $this->post(route('billing.payment-methods.add'), ['payment_method' => 'pm_1'])->assertRedirect();
        $this->delete(route('billing.payment-methods.remove', ['id' => 'pm_1']))->assertRedirect();
        $this->post(route('billing.cancel'))->assertRedirect();
        $this->post(route('billing.resume'))->assertRedirect();
    }

    public function test_the_index_renders_the_billing_page(): void
    {
        $billable = $this->billable();

        $response = $this->actingAs($billable)
            ->withHeader('X-Inertia', 'true')
            ->withHeader('X-Inertia-Version', '1')
            ->get(route('billing.index'));

        $response->assertOk();
        $response->assertJsonPath('component', 'Billing/Index');
        $response->assertJsonPath('props.plans.0.slug', 'pro');
    }

    public function test_subscribing_requires_a_plan_that_exists(): void
    {
        $billable = $this->billable();

        $this->actingAs($billable)
            ->post(route('billing.subscribe'), ['plan_slug' => 'does-not-exist'])
            ->assertSessionHasErrors('plan_slug');

        $this->assertSame([], $billable->calls);
    }

    public function test_an_inactive_plan_is_refused_like_an_unknown_one_and_not_listed(): void
    {
        Plan::create(['name' => 'Retired', 'slug' => 'retired', 'monthly_price' => 19, 'stripe_monthly_price_id' => 'price_old', 'is_active' => false]);
        $billable = $this->billable();

        $unknown = $this->actingAs($billable)
            ->post(route('billing.subscribe'), ['plan_slug' => 'does-not-exist'])
            ->assertSessionHasErrors('plan_slug')
            ->getSession()->get('errors')->get('plan_slug');

        $inactive = $this->actingAs($billable)
            ->post(route('billing.subscribe'), ['plan_slug' => 'retired', 'payment_method' => 'pm_1'])
            ->assertSessionHasErrors('plan_slug')
            ->getSession()->get('errors')->get('plan_slug');

        // A guessed slug learns nothing: the same words as a plan that never was.
        $this->assertSame($unknown, $inactive);
        $this->assertSame([], $billable->calls);

        $this->actingAs($billable)
            ->withHeader('X-Inertia', 'true')
            ->withHeader('X-Inertia-Version', '1')
            ->get(route('billing.index'))
            ->assertJsonCount(1, 'props.plans')
            ->assertJsonPath('props.plans.0.slug', 'pro');
    }

    public function test_the_hosts_rule_offers_a_custom_plan_to_its_billable_only(): void
    {
        HttpCustomPlans::$calls = [];
        config()->set('kinetix.billing.plan_available', [HttpCustomPlans::class, 'isAvailableTo']);

        $owner = HttpBillable::create([]);
        $other = HttpBillable::create([]);
        Plan::create(['name' => 'Negotiated', 'slug' => 'custom-'.$owner->getKey(), 'monthly_price' => 99, 'stripe_monthly_price_id' => 'price_custom', 'is_active' => false]);

        config()->set('kinetix.billing.resolve_billable', fn () => $owner);

        $this->actingAs($owner)
            ->withHeader('X-Inertia', 'true')
            ->withHeader('X-Inertia-Version', '1')
            ->get(route('billing.index'))
            ->assertJsonCount(2, 'props.plans');

        $this->actingAs($owner)
            ->post(route('billing.subscribe'), ['plan_slug' => 'custom-'.$owner->getKey(), 'payment_method' => 'pm_1'])
            ->assertSessionHasNoErrors();

        $this->assertSame(['create:price_custom:pm_1'], $owner->calls);
        $this->assertContains([$owner->getKey(), 'custom-'.$owner->getKey()], HttpCustomPlans::$calls);

        config()->set('kinetix.billing.resolve_billable', fn () => $other);

        $this->actingAs($other)
            ->withHeader('X-Inertia', 'true')
            ->withHeader('X-Inertia-Version', '1')
            ->get(route('billing.index'))
            ->assertJsonCount(1, 'props.plans');

        $this->actingAs($other)
            ->post(route('billing.subscribe'), ['plan_slug' => 'custom-'.$owner->getKey(), 'payment_method' => 'pm_1'])
            ->assertSessionHasErrors('plan_slug');

        $this->assertSame([], $other->calls);
    }

    public function test_the_plan_a_billable_is_on_stays_reachable_after_it_is_retired(): void
    {
        $legacy = Plan::create(['name' => 'Pro 2025', 'slug' => 'pro--2025', 'monthly_price' => 25, 'stripe_monthly_price_id' => 'price_pro_2025_m', 'stripe_yearly_price_id' => 'price_pro_2025_y', 'is_active' => false]);

        $billable         = HttpBillableOnPlan::create([]);
        $billable->onPlan = $legacy;
        config()->set('kinetix.billing.resolve_billable', fn () => $billable);

        $this->actingAs($billable)
            ->post(route('billing.subscribe'), ['plan_slug' => 'pro--2025', 'payment_method' => 'pm_1', 'cycle' => 'yearly'])
            ->assertSessionHasNoErrors();

        $this->assertSame(['create:price_pro_2025_y:pm_1'], $billable->calls);
    }

    public function test_subscribing_rejects_an_unknown_billing_cycle(): void
    {
        $billable = $this->billable();

        $this->actingAs($billable)
            ->post(route('billing.subscribe'), ['plan_slug' => 'pro', 'cycle' => 'fortnightly'])
            ->assertSessionHasErrors('cycle');

        $this->assertSame([], $billable->calls);
    }

    public function test_subscribing_reaches_the_billable_with_the_plans_price(): void
    {
        $billable = $this->billable();

        $this->actingAs($billable)
            ->post(route('billing.subscribe'), [
                'plan_slug'      => 'pro',
                'payment_method' => 'pm_1',
                'cycle'          => 'yearly',
            ])
            ->assertRedirect();

        $this->assertSame(['create:price_pro_y:pm_1'], $billable->calls);
    }

    public function test_adding_a_payment_method_requires_one(): void
    {
        $billable = $this->billable();

        $this->actingAs($billable)
            ->post(route('billing.payment-methods.add'), [])
            ->assertSessionHasErrors('payment_method');

        $this->assertSame([], $billable->calls);
    }

    public function test_adding_a_payment_method_reaches_the_billable(): void
    {
        $billable = $this->billable();

        $this->actingAs($billable)
            ->post(route('billing.payment-methods.add'), ['payment_method' => 'pm_9'])
            ->assertRedirect();

        $this->assertSame(['addPaymentMethod:pm_9'], $billable->calls);
    }

    public function test_removing_an_unknown_payment_method_is_a_no_op(): void
    {
        $billable = $this->billable();

        // findPaymentMethod() returns null for an id the billable doesn't own, so
        // the delete is skipped: one user can't remove another's card by guessing.
        $this->actingAs($billable)
            ->delete(route('billing.payment-methods.remove', ['id' => 'pm_missing']))
            ->assertRedirect()
            ->assertSessionHasNoErrors();
    }

    public function test_cancelling_and_resuming_reach_the_subscription(): void
    {
        $billable      = $this->billable();
        $billable->sub = new HttpBillableSubscription(grace: true);

        $this->actingAs($billable)->post(route('billing.cancel'))->assertRedirect();
        $this->assertContains('cancel', $billable->sub->calls);

        // resume() only applies inside the grace period.
        $this->actingAs($billable)->post(route('billing.resume'))->assertRedirect();
        $this->assertContains('resume', $billable->sub->calls);
    }

    public function test_a_billing_action_answers_with_a_toast(): void
    {
        $billable = $this->billable();

        $this->actingAs($billable)
            ->delete(route('billing.payment-methods.remove', ['id' => 'pm_missing']))
            ->assertRedirect();

        $this->assertSame(['type' => 'success', 'message' => (string) __('kinetix.billing_payment_method_removed')], $this->flashedToast());
    }

    public function test_a_refused_action_says_why(): void
    {
        $billable = $this->billable();

        // No card and no default payment method: the customer can fix this.
        $this->actingAs($billable)
            ->post(route('billing.subscribe'), ['plan_slug' => 'pro'])
            ->assertRedirect();

        $this->assertSame(['type' => 'error', 'message' => (string) __('kinetix.billing_payment_required')], $this->flashedToast());
    }

    public function test_starting_the_no_card_trial_says_so(): void
    {
        config(['kinetix.billing.trial_generic' => true]);
        Schema::table('http_billables', function (Blueprint $table): void {
            $table->timestamp('trial_ends_at')->nullable();
            $table->string('trial_plan')->nullable();
            $table->timestamp('trial_taken_at')->nullable();
        });
        Plan::query()->where('slug', 'pro')->firstOrFail()->update(['trial_days' => 15]);
        $billable = $this->billable();

        $this->actingAs($billable)
            ->post(route('billing.subscribe'), ['plan_slug' => 'pro'])
            ->assertRedirect();

        $this->assertSame(['type' => 'success', 'message' => (string) __('kinetix.billing_trial_started')], $this->flashedToast());
        $this->assertSame('pro', $billable->fresh()?->getAttribute('trial_plan'));
        $this->assertSame([], $billable->calls);
    }

    public function test_plans_locked_during_a_trial_are_said_on_the_page_and_refused(): void
    {
        config(['kinetix.billing.trial_generic' => true, 'kinetix.billing.lock_plans_during_trial' => true]);
        $billable               = $this->billable();
        $billable->genericTrial = true;

        $this->actingAs($billable)
            ->withHeader('X-Inertia', 'true')
            ->withHeader('X-Inertia-Version', '1')
            ->get(route('billing.index'))
            ->assertJsonPath('props.plansLocked', true);

        $this->actingAs($billable)->post(route('billing.subscribe'), ['plan_slug' => 'pro'])->assertRedirect();

        $this->assertSame(['type' => 'error', 'message' => (string) __('kinetix.billing_plans_locked_during_trial')], $this->flashedToast());
        $this->assertSame([], $billable->calls);
    }

    public function test_a_failed_action_hides_its_internals(): void
    {
        $billable = $this->billable();

        Plan::create(['name' => 'Unpriced', 'slug' => 'unpriced', 'monthly_price' => 9]);

        $this->actingAs($billable)
            ->post(route('billing.subscribe'), ['plan_slug' => 'unpriced', 'payment_method' => 'pm_1'])
            ->assertRedirect();

        $this->assertSame(['type' => 'error', 'message' => (string) __('kinetix.billing_action_failed')], $this->flashedToast());
    }

    /**
     * Cashier's confirmation page is not an Inertia page: redirected to from an
     * Inertia visit, it ended up in Inertia's error dialog, where Stripe.js
     * cannot run. The browser has to load it as a page instead.
     */
    public function test_a_payment_to_confirm_is_opened_as_a_full_page_from_an_inertia_visit(): void
    {
        $billable = $this->billable();
        $this->needsConfirmation();

        $response = $this->actingAs($billable)
            ->from(route('billing.index'))
            ->withHeader('X-Inertia', 'true')
            ->post(route('billing.subscribe'), ['plan_slug' => 'secure', 'payment_method' => 'pm_1']);

        $response->assertStatus(409);
        $this->assertSame(
            route('cashier.payment', ['pi_needs_action', 'redirect' => route('billing.index')]),
            $response->headers->get('X-Inertia-Location'),
        );
    }

    public function test_a_payment_to_confirm_is_a_redirect_outside_inertia(): void
    {
        $billable = $this->billable();
        $this->needsConfirmation();

        $this->actingAs($billable)
            ->from(route('billing.index'))
            ->post(route('billing.subscribe'), ['plan_slug' => 'secure', 'payment_method' => 'pm_1'])
            ->assertRedirect(route('cashier.payment', ['pi_needs_action', 'redirect' => route('billing.index')]));
    }

    /**
     * A plan whose first charge Stripe wants confirmed, and Cashier's
     * confirmation route (its provider is not loaded in this suite).
     */
    private function needsConfirmation(): void
    {
        Plan::create(['name' => 'Secure', 'slug' => 'secure', 'monthly_price' => 49, 'stripe_monthly_price_id' => 'price_needs_action']);

        Route::get('stripe/payment/{id}', fn () => 'confirm')->name('cashier.payment');
        Route::getRoutes()->refreshNameLookups();
    }

    /**
     * Back on the billing page from confirming the payment, the subscription
     * is read from Stripe instead of waiting for its webhook.
     */
    public function test_the_page_brings_an_incomplete_subscription_up_to_date(): void
    {
        config(['cashier.secret' => 'sk_test_fake']);

        $billable                     = $this->billable();
        $billable->sub                = new HttpBillableSubscription;
        $billable->sub->stripe_status = 'incomplete';

        $this->actingAs($billable)
            ->withHeader('X-Inertia', 'true')
            ->withHeader('X-Inertia-Version', '1')
            ->get(route('billing.index'))
            ->assertOk()
            ->assertJsonPath('props.subscription.status', 'active');

        $this->assertSame(['syncStripeStatus'], $billable->sub->calls);
        $this->assertSame('active', $billable->sub->stripe_status);
    }

    public function test_the_page_has_no_subscription_record_without_one(): void
    {
        $billable = $this->billable();

        $this->actingAs($billable)
            ->withHeader('X-Inertia', 'true')
            ->withHeader('X-Inertia-Version', '1')
            ->get(route('billing.index'))
            ->assertJsonPath('props.subscription', null)
            ->assertJsonPath('props.trialAvailable', false);
    }

    /**
     * The `toast` flash, from wherever the installed inertia-laravel keeps it:
     * its flash store on 2.0.16+, the plain session before.
     */
    private function flashedToast(): mixed
    {
        return KinetixFlash::inertiaHasFlash()
            ? (session()->get(KinetixFlash::inertiaFlashKey(), [])['toast'] ?? null)
            : session()->get('toast');
    }
}
