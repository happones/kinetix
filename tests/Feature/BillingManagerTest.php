<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Billing\BillingManager;
use Happones\Kinetix\Billing\Exceptions\BillingActionException;
use Happones\Kinetix\Billing\Plan;
use Happones\Kinetix\Billing\PlanCatalog;
use Happones\Kinetix\Data\PlanData;
use Happones\Kinetix\Tests\TestCase;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class FakeStripeSubscription
{
    public string $stripe_status = 'active';

    public ?object $ends_at = null;

    public ?string $stripe_price = 'price_pro_m';

    public ?Carbon $trial_ends_at = null;

    public bool $isOnTrial = false;

    public array $calls = [];

    public function __construct(public bool $grace = false) {}

    public function onTrial(): bool
    {
        return $this->isOnTrial;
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

    public function cancelNow(): void
    {
        $this->calls[] = 'cancelNow';
    }

    /** What Stripe holds for this subscription, read by syncStripeStatus(). */
    public string $stripeSideStatus = 'active';

    public function syncStripeStatus(): void
    {
        $this->calls[]       = 'syncStripeStatus';
        $this->stripe_status = $this->stripeSideStatus;
    }
}

class FakeSubscriptionBuilder
{
    public ?int $trialDays = null;

    public function __construct(public FakeBillable $billable, public string $price) {}

    public function trialDays(int $days): self
    {
        $this->trialDays = $days;

        return $this;
    }

    public function allowPaymentFailures(): self
    {
        $this->billable->allowedPaymentFailures = true;

        return $this;
    }

    public function create(?string $paymentMethod = null): void
    {
        $trialString             = $this->trialDays !== null ? ":trial-{$this->trialDays}" : '';
        $this->billable->calls[] = "create:{$this->price}:{$paymentMethod}{$trialString}";
    }
}

class FakeBillable extends Model
{
    protected $table = 'fake_billables';

    public $timestamps = false;

    protected $guarded = [];

    public ?string $stripe_id = 'cus_123';

    public ?FakeStripeSubscription $sub = null;

    public bool $isSubscribed = false;

    public bool $allowedPaymentFailures = false;

    public bool $isGenericTrial = false;

    public ?Carbon $trial_ends_at = null;

    public array $calls = [];

    public function onGenericTrial(): bool
    {
        if ($this->isGenericTrial) {
            return true;
        }

        return $this->trial_ends_at instanceof Carbon && $this->trial_ends_at->isFuture();
    }

    public function trialEndsIn(int $days, string $plan = 'pro'): void
    {
        $this->isGenericTrial = true;
        $this->forceFill(['trial_plan' => $plan, 'trial_ends_at' => now()->addDays($days), 'trial_taken_at' => now()->subDay()])->save();
    }

    public function trialEndsAt(string $type = 'default'): ?Carbon
    {
        return $this->trial_ends_at ?? $this->getAttribute('trial_ends_at');
    }

    public function subscribed(string $type = 'default'): bool
    {
        return $this->isSubscribed;
    }

    public function subscription(string $type = 'default'): ?FakeStripeSubscription
    {
        return $this->sub;
    }

    public function newSubscription(string $type, string $price): FakeSubscriptionBuilder
    {
        return new FakeSubscriptionBuilder($this, $price);
    }

    public function paymentMethods(): Collection
    {
        return collect([
            (object) [
                'id'   => 'pm_1',
                'card' => (object) ['brand' => 'visa', 'last4' => '4242', 'exp_month' => 12, 'exp_year' => 2030],
            ],
        ]);
    }

    public function defaultPaymentMethod(): ?object
    {
        return (object) ['id' => 'pm_1'];
    }

    public function hasDefaultPaymentMethod(): bool
    {
        return $this->defaultPaymentMethod() !== null;
    }
}

class BillingManagerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('fake_billables', function (Blueprint $table) {
            $table->increments('id');
            $table->timestamp('trial_ends_at')->nullable();
            $table->string('trial_plan')->nullable();
            $table->timestamp('trial_taken_at')->nullable();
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

        Plan::create(['name' => 'Free', 'slug' => 'free', 'monthly_price' => 0, 'sort_order' => 0]);
        Plan::create([
            'name'                    => 'Pro',
            'slug'                    => 'pro',
            'monthly_price'           => 29,
            'stripe_monthly_price_id' => 'price_pro_m',
            'stripe_yearly_price_id'  => 'price_pro_y',
            'sort_order'              => 1,
        ]);
    }

    public function test_plans_returns_ordered_dtos(): void
    {
        $plans = BillingManager::for(new FakeBillable)->plans();

        $this->assertCount(2, $plans);
        $this->assertInstanceOf(PlanData::class, $plans->first());
        $this->assertSame(['free', 'pro'], $plans->pluck('slug')->all());
    }

    public function test_subscribe_to_free_plan_cancels_active_subscription(): void
    {
        $billable               = new FakeBillable;
        $billable->isSubscribed = true;
        $billable->sub          = new FakeStripeSubscription;

        BillingManager::for($billable)->subscribe('free');

        $this->assertContains('cancel', $billable->sub->calls);
    }

    public function test_subscribe_to_paid_plan_when_not_subscribed_creates(): void
    {
        $billable               = new FakeBillable;
        $billable->isSubscribed = false;

        BillingManager::for($billable)->subscribe('pro', 'pm_card', 'monthly');

        $this->assertContains('create:price_pro_m:pm_card', $billable->calls);
    }

    public function test_subscribe_paid_yearly_uses_yearly_price(): void
    {
        $billable = new FakeBillable;

        BillingManager::for($billable)->subscribe('pro', 'pm_card', 'yearly');

        $this->assertContains('create:price_pro_y:pm_card', $billable->calls);
    }

    public function test_subscribe_when_subscribed_swaps(): void
    {
        $billable               = new FakeBillable;
        $billable->isSubscribed = true;
        $billable->sub          = new FakeStripeSubscription;

        BillingManager::for($billable)->subscribe('pro');

        $this->assertContains('swap:price_pro_m', $billable->sub->calls);
    }

    public function test_subscribe_resumes_grace_period_before_swap(): void
    {
        $billable               = new FakeBillable;
        $billable->isSubscribed = true;
        $billable->sub          = new FakeStripeSubscription(grace: true);

        BillingManager::for($billable)->subscribe('pro');

        $this->assertSame(['resume', 'swap:price_pro_m'], $billable->sub->calls);
    }

    public function test_new_paid_subscription_requires_payment_method(): void
    {
        $billable = new class extends FakeBillable
        {
            public function defaultPaymentMethod(): ?object
            {
                return null;
            }

            public function hasDefaultPaymentMethod(): bool
            {
                return false;
            }
        };

        $this->expectException(BillingActionException::class);
        $this->expectExceptionMessage((string) __('kinetix.billing_payment_required'));

        BillingManager::for($billable)->subscribe('pro');
    }

    public function test_payment_methods_are_mapped_to_camel_case(): void
    {
        config(['cashier.secret' => 'sk_test_fake']);

        $methods = BillingManager::for(new FakeBillable)->paymentMethods();

        $this->assertSame([
            'id'       => 'pm_1',
            'brand'    => 'visa',
            'last4'    => '4242',
            'expMonth' => 12,
            'expYear'  => 2030,
        ], $methods[0]);
    }

    /**
     * Without a Stripe secret every read threw "api_key cannot be the empty
     * string" and the billing page answered a 500 — for a team that already
     * has a Stripe id, as a seeded or imported one does.
     */
    public function test_nothing_is_read_from_stripe_without_a_secret(): void
    {
        config(['cashier.secret' => null, 'services.stripe.secret' => null]);

        $manager = BillingManager::for(new class extends FakeBillable
        {
            public function paymentMethods(): Collection
            {
                throw new RuntimeException('api_key cannot be the empty string');
            }

            public function defaultPaymentMethod(): ?object
            {
                throw new RuntimeException('api_key cannot be the empty string');
            }

            public function invoices(): Collection
            {
                throw new RuntimeException('api_key cannot be the empty string');
            }
        });

        $this->assertSame([], $manager->paymentMethods());
        $this->assertNull($manager->defaultPaymentMethodId());
        $this->assertSame([], $manager->invoices());
    }

    public function test_nothing_is_read_from_stripe_for_a_billable_that_is_not_a_customer(): void
    {
        config(['cashier.secret' => 'sk_test_fake']);

        $billable            = new FakeBillable;
        $billable->stripe_id = null;

        $this->assertSame([], BillingManager::for($billable)->paymentMethods());
        $this->assertNull(BillingManager::for($billable)->defaultPaymentMethodId());
    }

    /**
     * A Stripe outage costs the page its cards and invoices, not the page.
     */
    public function test_a_failing_stripe_read_is_reported_and_the_page_keeps_going(): void
    {
        config(['cashier.secret' => 'sk_test_fake']);
        $reported = [];
        $this->app->make(ExceptionHandler::class)->reportable(function (RuntimeException $e) use (&$reported): bool {
            $reported[] = $e->getMessage();

            return false;
        });

        $manager = BillingManager::for(new class extends FakeBillable
        {
            public function invoices(): Collection
            {
                throw new RuntimeException('Stripe is down');
            }
        });

        $this->assertSame([], $manager->invoices());
        $this->assertSame('pm_1', $manager->defaultPaymentMethodId());
        $this->assertSame(['Stripe is down'], $reported);
    }

    public function test_subscription_data_shape(): void
    {
        $billable      = new FakeBillable;
        $billable->sub = new FakeStripeSubscription;

        $data = BillingManager::for($billable)->subscriptionData();

        $this->assertTrue($data['active']);
        $this->assertFalse($data['onGracePeriod']);
        $this->assertSame('active', $data['status']);
        $this->assertSame('price_pro_m', $data['stripePrice']);
    }

    public function test_cancel_and_resume_delegate_to_subscription(): void
    {
        $billable               = new FakeBillable;
        $billable->isSubscribed = true;
        $billable->sub          = new FakeStripeSubscription(grace: true);

        $manager = BillingManager::for($billable);
        $manager->cancel();
        $manager->resume();

        $this->assertContains('cancel', $billable->sub->calls);
        $this->assertContains('resume', $billable->sub->calls);
    }

    public function test_cancel_leaves_a_no_card_trial_running(): void
    {
        config(['kinetix.billing.trial_generic' => true]);

        $billable                 = FakeBillable::create();
        $billable->isGenericTrial = true;
        $billable->trial_ends_at  = now()->addDays(10);
        $billable->forceFill(['trial_plan' => 'pro', 'trial_ends_at' => now()->addDays(10), 'trial_taken_at' => now()->subDay()])->save();

        // No Stripe subscription: nothing to cancel, and the trial (which
        // can't be reopened once taken) isn't thrown away.
        BillingManager::for($billable)->cancel();

        $billable->refresh();
        $this->assertSame('pro', $billable->getAttribute('trial_plan'));
        $this->assertNotNull($billable->getAttribute('trial_ends_at'));
    }

    public function test_trial_taken_at_not_cleared_on_cancel(): void
    {
        config(['kinetix.billing.trial_generic' => true]);

        $billable                 = FakeBillable::create();
        $billable->isGenericTrial = true;
        $billable->trial_ends_at  = now()->addDays(10);
        $billable->forceFill([
            'trial_plan'     => 'pro',
            'trial_ends_at'  => now()->addDays(10),
            'trial_taken_at' => now()->subDays(5),
        ])->save();

        BillingManager::for($billable)->cancel();

        $billable->refresh();

        $this->assertNotNull($billable->getAttribute('trial_taken_at'));
        $this->assertSame('pro', $billable->getAttribute('trial_plan'));
        $this->assertNotNull($billable->getAttribute('trial_ends_at'));
    }

    public function test_plans_can_be_locked_while_a_no_card_trial_runs(): void
    {
        config(['kinetix.billing.trial_generic' => true]);

        $billable                 = FakeBillable::create();
        $billable->isGenericTrial = true;
        $billable->trial_ends_at  = now()->addDays(10);
        $billable->forceFill(['trial_ends_at' => now()->addDays(10), 'trial_taken_at' => now()->subDay()])->save();

        // Off by default.
        $this->assertFalse(BillingManager::for($billable)->plansLocked());

        config(['kinetix.billing.lock_plans_during_trial' => true]);
        $manager = BillingManager::for($billable);
        $this->assertTrue($manager->plansLocked());

        foreach (['free', 'pro'] as $slug) {
            try {
                $manager->subscribe($slug, 'pm_card');
                $this->fail("Subscribing to [{$slug}] during the trial should be refused.");
            } catch (BillingActionException $exception) {
                $this->assertSame(__('kinetix.billing_plans_locked_during_trial'), $exception->getMessage());
            }
        }

        // The trial stays as it was.
        $this->assertNotNull($billable->fresh()?->getAttribute('trial_ends_at'));
        $this->assertSame([], $billable->calls);
    }

    public function test_a_trial_of_a_plan_still_converts_to_that_plan_when_plans_are_locked(): void
    {
        config(['kinetix.billing.trial_generic' => true, 'kinetix.billing.lock_plans_during_trial' => true]);

        $billable                 = FakeBillable::create();
        $billable->isGenericTrial = true;
        $billable->trial_ends_at  = now()->addDays(10);
        $billable->forceFill(['trial_plan' => 'pro', 'trial_taken_at' => now()->subDay()])->save();

        BillingManager::for($billable)->subscribe('pro', 'pm_card');

        $this->assertContains('create:price_pro_m:pm_card', $billable->calls);

        $this->expectException(BillingActionException::class);
        BillingManager::for($billable)->subscribe('free');
    }

    public function test_subscribe_to_free_plan_clears_generic_trial(): void
    {
        config(['kinetix.billing.trial_generic' => true]);

        $billable                 = FakeBillable::create();
        $billable->isGenericTrial = true;
        $billable->trial_ends_at  = now()->addDays(10);
        $billable->forceFill(['trial_plan' => 'pro']);

        BillingManager::for($billable)->subscribe('free');

        $billable->refresh();

        $this->assertNull($billable->getAttribute('trial_plan'));
        $this->assertNull($billable->getAttribute('trial_ends_at'));
    }

    public function test_resolve_supports_team_billing_option(): void
    {
        $team = new FakeBillable;

        $user = new class extends User
        {
            public $currentTeam;
        };
        $user->currentTeam = $team;

        $this->actingAs($user);

        // Without team config, it resolves user
        config(['kinetix.billing.teams' => false]);
        $manager = BillingManager::resolve();
        $this->assertSame($user, $manager->billable());

        // With team config, it resolves the current team
        config(['kinetix.billing.teams' => true]);
        $manager2 = BillingManager::resolve();
        $this->assertSame($team, $manager2->billable());
    }

    public function test_resolve_handles_string_team_route_parameter(): void
    {
        $team = FakeBillable::create();

        $request = request();
        $request->setRouteResolver(function () use ($team) {
            return new class($team->id)
            {
                public function __construct(protected $id) {}

                public function parameter(string $name, $default = null)
                {
                    return $name === 'team' ? (string) $this->id : null;
                }
            };
        });

        config([
            'kinetix.billing.teams'    => true,
            'kinetix.billing.billable' => FakeBillable::class,
        ]);

        $manager = BillingManager::resolve();
        $this->assertInstanceOf(FakeBillable::class, $manager->billable());
        $this->assertEquals($team->id, $manager->billable()->id);
    }

    public function test_the_team_in_the_url_must_be_one_of_the_users_teams(): void
    {
        Schema::create('billing_members', function (Blueprint $table) {
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('fake_billable_id');
        });

        $mine   = FakeBillable::create();
        $theirs = FakeBillable::create();
        DB::table('billing_members')->insert(['user_id' => 7, 'fake_billable_id' => $mine->id]);

        $user     = new BillingMemberUser;
        $user->id = 7;
        $this->actingAs($user);

        // The default billable (a user) doesn't stop the team being found:
        // the team model comes from the user's teams relation.
        config(['kinetix.billing.teams' => true, 'kinetix.billing.billable' => 'App\\Models\\User']);

        $this->routeTeam((string) $mine->id);
        $this->assertSame($mine->id, BillingManager::resolve()->billable()->getKey());

        // Someone else's business: 404, never its billing.
        BillingManager::forgetBillable();
        $this->routeTeam((string) $theirs->id);

        try {
            BillingManager::resolve();
            $this->fail('Another team\'s billing must not resolve.');
        } catch (HttpException $exception) {
            $this->assertSame(404, $exception->getStatusCode());
        }
    }

    private function routeTeam(string $team): void
    {
        request()->setRouteResolver(static fn () => new class($team)
        {
            public function __construct(protected string $team) {}

            public function parameter(string $name, $default = null)
            {
                return $name === 'team' ? $this->team : null;
            }
        });
    }

    public function test_subscription_data_includes_trial_information(): void
    {
        config(['kinetix.billing.trial_generic' => true]);

        $billable                 = new FakeBillable;
        $billable->isGenericTrial = true;
        $billable->trial_ends_at  = now()->addDays(10);

        $data = BillingManager::for($billable)->subscriptionData();
        $this->assertTrue($data['onTrial']);
        $this->assertTrue($data['onGenericTrial']);
        $this->assertEquals($billable->trial_ends_at->toIso8601String(), $data['trialEndsAt']);

        config(['kinetix.billing.trial_generic' => false]);

        $billable2                     = new FakeBillable;
        $billable2->sub                = new FakeStripeSubscription;
        $billable2->sub->isOnTrial     = true;
        $billable2->sub->trial_ends_at = now()->addDays(5);

        $data2 = BillingManager::for($billable2)->subscriptionData();
        $this->assertTrue($data2['onTrial']);
        $this->assertFalse($data2['onGenericTrial']);
        $this->assertEquals($billable2->sub->trial_ends_at->toIso8601String(), $data2['trialEndsAt']);
    }

    public function test_subscribe_passes_trial_days_from_plan(): void
    {
        config(['kinetix.billing.trial_generic' => false]);

        $billable = new FakeBillable;
        $plan     = Plan::create([
            'name'                    => 'Trial Plan',
            'slug'                    => 'trial-plan',
            'monthly_price'           => 19,
            'stripe_monthly_price_id' => 'price_trial_m',
            'trial_days'              => 14,
        ]);

        BillingManager::for($billable)->subscribe('trial-plan', 'pm_card');

        $this->assertContains('create:price_trial_m:pm_card:trial-14', $billable->calls);
    }

    public function test_a_free_plan_never_offers_the_generic_trial(): void
    {
        config(['kinetix.billing.trial_generic' => true]);
        Plan::query()->update(['trial_days' => null]);
        Plan::query()->where('slug', 'free')->update(['trial_days' => 15]);
        PlanCatalog::flush();

        $manager = BillingManager::for(FakeBillable::create());

        $this->assertFalse($manager->genericTrialAvailable());
        $this->assertFalse($manager->startsGenericTrial('free'));

        Plan::query()->where('slug', 'pro')->update(['trial_days' => 15]);
        PlanCatalog::flush();

        $this->assertTrue($manager->genericTrialAvailable());
        $this->assertTrue($manager->startsGenericTrial('pro'));
        $this->assertFalse($manager->startsGenericTrial('unknown'));

        config(['kinetix.billing.trial_generic' => false]);
        $this->assertFalse($manager->startsGenericTrial('pro'));
    }

    public function test_subscribe_with_generic_trial_sets_trial_plan_on_billable(): void
    {
        config(['kinetix.billing.trial_generic' => true]);

        $billable = FakeBillable::create();
        $plan     = Plan::create([
            'name'                    => 'Trial Plan 2',
            'slug'                    => 'trial-plan-2',
            'monthly_price'           => 19,
            'stripe_monthly_price_id' => 'price_trial_m2',
            'trial_days'              => 14,
        ]);

        BillingManager::for($billable)->subscribe('trial-plan-2');

        $this->assertSame('trial-plan-2', $billable->getAttribute('trial_plan'));
        $this->assertNotNull($billable->getAttribute('trial_ends_at'));
        $this->assertTrue($billable->getAttribute('trial_ends_at')->isFuture());
        $this->assertEmpty($billable->calls);

        $billable->refresh();

        $this->assertSame('trial-plan-2', $billable->getAttribute('trial_plan'));
        $this->assertNotNull($billable->getAttribute('trial_ends_at'));
        $this->assertNotNull($billable->getAttribute('trial_taken_at'));
    }

    public function test_subscribe_to_free_plan_without_payment_method_does_not_throw(): void
    {
        $billable = new FakeBillable;
        $plan     = Plan::create([
            'name'                    => 'Free Plan',
            'slug'                    => 'free-plan',
            'monthly_price'           => 0,
            'stripe_monthly_price_id' => 'price_free_m',
        ]);

        // Should not throw even with null payment method
        BillingManager::for($billable)->subscribe('free-plan', null);
        $this->assertEmpty($billable->calls);
    }

    public function test_subscribe_to_paid_plan_with_stripe_trial_without_payment_method_does_not_throw(): void
    {
        config(['kinetix.billing.trial_generic' => false]);

        $billable = new FakeBillable;
        $plan     = Plan::create([
            'name'                    => 'Trial Plan 3',
            'slug'                    => 'trial-plan-3',
            'monthly_price'           => 19,
            'stripe_monthly_price_id' => 'price_trial_m3',
            'trial_days'              => 14,
        ]);

        // Should not throw because has Stripe trial
        BillingManager::for($billable)->subscribe('trial-plan-3', null);
        $this->assertContains('create:price_trial_m3::trial-14', $billable->calls);
    }

    public function test_subscribe_to_paid_plan_with_default_payment_method_on_file_without_payment_method_does_not_throw(): void
    {
        config(['kinetix.billing.trial_generic' => true]);

        $billable = new class extends FakeBillable
        {
            public function hasDefaultPaymentMethod(): bool
            {
                return true;
            }
        };

        $plan = Plan::create([
            'name'                    => 'Paid Plan',
            'slug'                    => 'paid-plan',
            'monthly_price'           => 29,
            'stripe_monthly_price_id' => 'price_paid_m',
        ]);

        // Should not throw because default payment method exists on file
        BillingManager::for($billable)->subscribe('paid-plan', null);
        $this->assertContains('create:price_paid_m:', $billable->calls);
    }

    public function test_subscribe_throws_if_paid_plan_and_no_trial_and_no_payment_method_on_file_or_passed(): void
    {
        config(['kinetix.billing.trial_generic' => true]);

        $billable = new class extends FakeBillable
        {
            public function hasDefaultPaymentMethod(): bool
            {
                return false;
            }
        };

        $plan = Plan::create([
            'name'                    => 'Paid Plan 2',
            'slug'                    => 'paid-plan-2',
            'monthly_price'           => 29,
            'stripe_monthly_price_id' => 'price_paid_m2',
        ]);

        $this->expectException(BillingActionException::class);
        $this->expectExceptionMessage((string) __('kinetix.billing_payment_required'));

        BillingManager::for($billable)->subscribe('paid-plan-2', null);
    }

    public function test_a_paying_billable_changes_plan_instead_of_starting_a_trial(): void
    {
        config(['kinetix.billing.trial_generic' => true]);

        $billable               = FakeBillable::create();
        $billable->isSubscribed = true;
        $billable->sub          = new FakeStripeSubscription;
        $this->trialPlan();

        $manager = BillingManager::for($billable);
        $this->assertFalse($manager->startsGenericTrial('pro-trial'));
        $this->assertFalse($manager->genericTrialAvailable());

        $manager->subscribe('pro-trial');

        // Not cancelled, and the trial stays unused.
        $this->assertSame(['swap:price_pro_trial'], $billable->sub->calls);
        $this->assertNull($billable->getAttribute('trial_ends_at'));
        $this->assertNull($billable->getAttribute('trial_taken_at'));
    }

    public function test_an_overdue_subscription_does_not_start_a_trial(): void
    {
        config(['kinetix.billing.trial_generic' => true]);
        $this->trialPlan();

        foreach (['past_due' => false, 'unpaid' => false, 'paused' => false, 'canceled' => true, 'incomplete' => true] as $status => $trial) {
            $billable                     = new FakeBillable;
            $billable->sub                = new FakeStripeSubscription;
            $billable->sub->stripe_status = $status;

            $manager = BillingManager::for($billable);
            $this->assertSame($trial, $manager->startsGenericTrial('pro-trial'), $status);
            $this->assertSame($trial, $manager->genericTrialAvailable(), $status);
        }
    }

    public function test_paying_for_a_plan_ends_a_trial_running_next_to_a_subscription(): void
    {
        config(['kinetix.billing.trial_generic' => true]);

        // What starting a trial used to leave: the subscription cancelled at
        // the end of its period, and the trial running.
        $billable               = FakeBillable::create();
        $billable->isSubscribed = true;
        $billable->sub          = new FakeStripeSubscription(grace: true);
        $billable->trialEndsIn(10);

        BillingManager::for($billable)->subscribe('pro');

        $this->assertSame(['resume', 'swap:price_pro_m'], $billable->sub->calls);
        $this->assertNull($billable->getAttribute('trial_ends_at'));
        $this->assertNull($billable->getAttribute('trial_plan'));
        $this->assertNotNull($billable->getAttribute('trial_taken_at'));
    }

    public function test_changing_plan_leaves_the_trial_columns_alone_without_no_card_trials(): void
    {
        $billable               = FakeBillable::create();
        $billable->isSubscribed = true;
        $billable->sub          = new FakeStripeSubscription;
        $billable->trialEndsIn(10);

        BillingManager::for($billable)->subscribe('pro');

        $this->assertSame(['swap:price_pro_m'], $billable->sub->calls);
        $this->assertNotNull($billable->fresh()?->getAttribute('trial_ends_at'));
    }

    public function test_subscribing_without_a_card_during_the_trial_asks_for_one(): void
    {
        config(['kinetix.billing.trial_generic' => true]);

        $billable = new class extends FakeBillable
        {
            public function hasDefaultPaymentMethod(): bool
            {
                return false;
            }
        };
        $billable->trialEndsIn(10);

        try {
            BillingManager::for($billable)->subscribe('pro');
            $this->fail('A card is needed to subscribe.');
        } catch (BillingActionException $e) {
            $this->assertSame((string) __('kinetix.billing_payment_required'), $e->getMessage());
        }

        $this->assertNotNull($billable->getAttribute('trial_ends_at'));
        $this->assertSame([], $billable->calls);
    }

    private function trialPlan(): Plan
    {
        return Plan::create([
            'name'                    => 'Pro Trial',
            'slug'                    => 'pro-trial',
            'monthly_price'           => 29,
            'stripe_monthly_price_id' => 'price_pro_trial',
            'trial_days'              => 14,
        ]);
    }

    public function test_subscription_data_includes_trial_plan(): void
    {
        config(['kinetix.billing.trial_generic' => true]);

        $billable                 = new FakeBillable;
        $billable->isGenericTrial = true;
        $billable->trial_ends_at  = now()->addDays(10);
        $billable->forceFill(['trial_plan' => 'pro']);

        $data = BillingManager::for($billable)->subscriptionData();
        $this->assertTrue($data['onTrial']);
        $this->assertTrue($data['onGenericTrial']);
        $this->assertSame('pro', $data['trialPlan']);
        // The page says the plan's name, not its slug.
        $this->assertSame('Pro', $data['trialPlanName']);
    }

    public function test_subscription_data_trial_plan_is_null_when_not_on_generic_trial(): void
    {
        config(['kinetix.billing.trial_generic' => true]);

        $billable = new FakeBillable;

        $data = BillingManager::for($billable)->subscriptionData();
        $this->assertNull($data['trialPlan']);
        $this->assertNull($data['trialPlanName']);
    }

    public function test_is_free_column_on_plan(): void
    {
        $freePlan = Plan::create([
            'name'          => 'Free Plan',
            'slug'          => 'free-plan-explicit',
            'monthly_price' => 0,
            'is_free'       => true,
        ]);

        $paidPlan = Plan::create([
            'name'          => 'Paid Plan',
            'slug'          => 'paid-plan-explicit',
            'monthly_price' => 29,
            'is_free'       => false,
        ]);

        $this->assertTrue($freePlan->fresh()->isFree());
        $this->assertFalse($paidPlan->fresh()->isFree());
    }

    public function test_cannot_start_second_generic_trial(): void
    {
        config(['kinetix.billing.trial_generic' => true]);

        $billable = FakeBillable::create();
        $billable->forceFill(['trial_taken_at' => now()->subDays(10)])->save();

        $plan = Plan::create([
            'name'                    => 'Second Trial',
            'slug'                    => 'second-trial',
            'monthly_price'           => 19,
            'stripe_monthly_price_id' => 'price_second',
            'trial_days'              => 14,
        ]);

        $billableWithoutPm = new class extends FakeBillable
        {
            public function hasDefaultPaymentMethod(): bool
            {
                return false;
            }
        };
        $billableWithoutPm->id = $billable->id;
        $billableWithoutPm->forceFill([
            'trial_taken_at' => $billable->trial_taken_at,
        ]);

        $this->expectException(BillingActionException::class);
        $this->expectExceptionMessage((string) __('kinetix.billing_trial_already_used'));

        BillingManager::for($billableWithoutPm)->subscribe('second-trial', null);
    }

    public function test_can_subscribe_with_payment_after_trial_used(): void
    {
        config(['kinetix.billing.trial_generic' => true]);

        $billable = FakeBillable::create();
        $billable->forceFill(['trial_taken_at' => now()->subDays(10)])->save();

        $plan = Plan::create([
            'name'                    => 'Paid After Trial',
            'slug'                    => 'paid-after-trial',
            'monthly_price'           => 29,
            'stripe_monthly_price_id' => 'price_paid_after',
        ]);

        BillingManager::for($billable)->subscribe('paid-after-trial', 'pm_card');

        $this->assertContains('create:price_paid_after:pm_card', $billable->calls);
    }

    // -------------------------------------------------------------------
    // Blank-string guards: `''` is not an id
    // -------------------------------------------------------------------

    public function test_a_blank_stripe_id_is_not_a_customer_and_is_healed(): void
    {
        $billable = new class extends FakeBillable
        {
            protected $table = 'fake_billables';

            public int $created = 0;

            public function createAsStripeCustomer(array $options = []): void
            {
                // Mirrors Cashier: creating with an id already set throws.
                if ($this->stripe_id !== null) {
                    throw new RuntimeException('CustomerAlreadyCreated');
                }

                $this->created++;
                $this->stripe_id = 'cus_new';
            }
        };

        $billable->stripe_id = '';
        $billable->save();

        $manager = BillingManager::for($billable);

        $this->assertFalse($manager->hasStripeCustomer());

        $manager->ensureStripeCustomer();

        $this->assertSame(1, $billable->created);
        $this->assertSame('cus_new', $billable->stripe_id);
    }

    public function test_a_real_stripe_id_is_left_alone(): void
    {
        $billable = new class extends FakeBillable
        {
            protected $table = 'fake_billables';

            public int $created = 0;

            public function createAsStripeCustomer(array $options = []): void
            {
                $this->created++;
            }
        };

        $billable->stripe_id = 'cus_existing';
        $billable->save();

        $manager = BillingManager::for($billable);

        $this->assertTrue($manager->hasStripeCustomer());

        $manager->ensureStripeCustomer();

        $this->assertSame(0, $billable->created);
        $this->assertSame('cus_existing', $billable->stripe_id);
    }

    /**
     * A billable that records the Stripe calls the setup intent makes.
     */
    private function intentBillable(?string $stripeId): FakeBillable
    {
        $billable = new class extends FakeBillable
        {
            protected $table = 'fake_billables';

            public int $created = 0;

            public ?string $intentCustomer = 'unset';

            public function createAsStripeCustomer(array $options = []): void
            {
                $this->created++;
                $this->stripe_id = 'cus_new';
            }

            public function createSetupIntent(array $options = []): object
            {
                $this->intentCustomer = $this->stripe_id;

                return (object) ['client_secret' => 'seti_secret'];
            }
        };

        $billable->stripe_id = $stripeId;
        $billable->save();

        return $billable;
    }

    /**
     * The card is authenticated (3-D Secure) on this intent; made for the
     * customer, the authentication covers that customer's later charges. A
     * customerless intent left the subscription's first charge asking again.
     */
    public function test_the_setup_intent_is_made_for_the_billable_stripe_customer(): void
    {
        config(['cashier.secret' => 'sk_test_fake']);

        // A blank id is no customer: one is made, not '' sent to Stripe.
        $billable = $this->intentBillable('');

        $intent = BillingManager::for($billable)->setupIntent();

        $this->assertSame('seti_secret', $intent->client_secret);
        $this->assertSame(1, $billable->created);
        $this->assertSame('cus_new', $billable->intentCustomer);
    }

    public function test_the_setup_intent_reuses_an_existing_stripe_customer(): void
    {
        config(['cashier.secret' => 'sk_test_fake']);

        $billable = $this->intentBillable('cus_existing');

        BillingManager::for($billable)->setupIntent();

        $this->assertSame(0, $billable->created);
        $this->assertSame('cus_existing', $billable->intentCustomer);
    }

    public function test_no_setup_intent_or_customer_is_made_without_a_stripe_secret(): void
    {
        config(['cashier.secret' => null, 'services.stripe.secret' => null]);

        $billable = $this->intentBillable(null);

        $this->assertNull(BillingManager::for($billable)->setupIntent());
        $this->assertSame(0, $billable->created);
        $this->assertSame('unset', $billable->intentCustomer);
    }

    /**
     * Back from Stripe without confirming, the billable holds no subscription,
     * so trying again creates one — after cancelling the abandoned one.
     */
    public function test_subscribing_again_cancels_the_subscription_left_incomplete(): void
    {
        $billable                     = new FakeBillable;
        $billable->sub                = new FakeStripeSubscription;
        $billable->sub->stripe_status = 'incomplete';
        $billable->save();

        BillingManager::for($billable)->subscribe('pro', 'pm_1');

        $this->assertSame(['cancelNow'], $billable->sub->calls);
        $this->assertSame(['create:price_pro_m:pm_1'], $billable->calls);
    }

    /**
     * Charged right away with the card the page authenticated: Cashier's
     * default left the first payment for the customer to confirm, and Stripe
     * asked for 3-D Secure again on a card it had just authenticated.
     */
    public function test_a_new_subscription_is_charged_right_away(): void
    {
        $billable = new FakeBillable;
        $billable->save();

        BillingManager::for($billable)->subscribe('pro', 'pm_1');

        $this->assertTrue($billable->allowedPaymentFailures);
        $this->assertSame(['create:price_pro_m:pm_1'], $billable->calls);
    }

    /**
     * Confirmed on Cashier's page, a payment reaches the app through Stripe's
     * webhook; until then the team that paid kept its old plan.
     */
    public function test_an_incomplete_subscription_is_brought_up_to_date_with_stripe(): void
    {
        config(['cashier.secret' => 'sk_test_fake']);

        $billable                     = new FakeBillable;
        $billable->sub                = new FakeStripeSubscription;
        $billable->sub->stripe_status = 'incomplete';
        $billable->save();

        BillingManager::for($billable)->refreshIncompleteSubscription();

        $this->assertSame(['syncStripeStatus'], $billable->sub->calls);
        $this->assertSame('active', $billable->sub->stripe_status);
    }

    public function test_only_an_incomplete_subscription_is_read_from_stripe(): void
    {
        config(['cashier.secret' => 'sk_test_fake']);

        $billable      = new FakeBillable;
        $billable->sub = new FakeStripeSubscription;
        $billable->save();

        BillingManager::for($billable)->refreshIncompleteSubscription();

        $this->assertSame([], $billable->sub->calls);
    }

    public function test_an_incomplete_subscription_is_not_read_without_a_stripe_secret(): void
    {
        config(['cashier.secret' => null, 'services.stripe.secret' => null]);

        $billable                     = new FakeBillable;
        $billable->sub                = new FakeStripeSubscription;
        $billable->sub->stripe_status = 'incomplete';
        $billable->save();

        BillingManager::for($billable)->refreshIncompleteSubscription();

        $this->assertSame([], $billable->sub->calls);
        $this->assertSame('incomplete', $billable->sub->stripe_status);
    }

    public function test_subscribing_keeps_a_subscription_that_is_not_incomplete(): void
    {
        $billable                     = new FakeBillable;
        $billable->sub                = new FakeStripeSubscription;
        $billable->sub->stripe_status = 'canceled';
        $billable->save();

        BillingManager::for($billable)->subscribe('pro', 'pm_1');

        $this->assertSame([], $billable->sub->calls);
        $this->assertSame(['create:price_pro_m:pm_1'], $billable->calls);
    }

    public function test_add_payment_method_rejects_a_blank_id(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('A payment method id is required');

        BillingManager::for(FakeBillable::create())->addPaymentMethod('');
    }

    public function test_subscribe_treats_a_blank_payment_method_as_none(): void
    {
        $billable = new class extends FakeBillable
        {
            protected $table = 'fake_billables';

            public function hasDefaultPaymentMethod(): bool
            {
                return false;
            }

            public function defaultPaymentMethod(): ?object
            {
                return null;
            }
        };

        $billable->save();

        $this->expectException(BillingActionException::class);
        $this->expectExceptionMessage((string) __('kinetix.billing_payment_required'));

        BillingManager::for($billable)->subscribe('pro', '');
    }

    public function test_subscribe_rejects_a_plan_whose_price_id_is_blank(): void
    {
        Plan::create([
            'name'                    => 'Blank',
            'slug'                    => 'blank',
            'monthly_price'           => 19,
            'stripe_monthly_price_id' => '',
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('has no Stripe price id');

        BillingManager::for(FakeBillable::create())->subscribe('blank', 'pm_1');
    }

    public function test_a_blank_subscription_price_is_reported_as_none(): void
    {
        $billable                    = FakeBillable::create();
        $billable->sub               = new FakeStripeSubscription;
        $billable->sub->stripe_price = '';

        $this->assertNull(BillingManager::for($billable)->subscriptionData()['stripePrice']);
    }
}

class BillingMemberUser extends User
{
    protected $table = 'billing_member_users';

    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(FakeBillable::class, 'billing_members', 'user_id', 'fake_billable_id');
    }
}
