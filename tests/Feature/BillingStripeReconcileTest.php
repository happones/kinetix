<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Billing\BillingManager;
use Happones\Kinetix\Billing\Concerns\HasPlan;
use Happones\Kinetix\Billing\Exceptions\BillingActionException;
use Happones\Kinetix\Billing\Plan;
use Happones\Kinetix\Tests\TestCase;
use Illuminate\Cache\ArrayStore;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Laravel\Cashier\Billable;
use Laravel\Cashier\Cashier;
use Laravel\Cashier\Subscription;
use Laravel\Cashier\SubscriptionBuilder;
use RuntimeException;

class ReconcileStripeSubscriptions
{
    /** @var list<array<string, mixed>> */
    public array $calls = [];

    /** @param list<array<string, mixed>> $data */
    public function __construct(public array $data = []) {}

    public function all(array $params = []): object
    {
        $this->calls[] = $params;

        return (object) ['data' => $this->data];
    }
}

class ReconcileStripeClient
{
    public function __construct(public ReconcileStripeSubscriptions $subscriptions) {}
}

class ReconcileSubscription extends Subscription
{
    protected $table = 'subscriptions';

    /** @var list<string> */
    public static array $calls = [];

    public function getForeignKey()
    {
        return 'subscription_id';
    }

    public function swap($prices, array $options = [])
    {
        static::$calls[] = 'swap:'.$this->stripe_id.':'.implode(',', (array) $prices);

        return $this;
    }

    public function resume()
    {
        static::$calls[] = 'resume:'.$this->stripe_id;

        return $this;
    }

    public function cancel($options = [])
    {
        static::$calls[] = 'cancel:'.$this->stripe_id;

        return $this;
    }
}

class ReconcileSubscriptionBuilder extends SubscriptionBuilder
{
    public function create($paymentMethod = null, array $customerOptions = [], array $subscriptionOptions = []): Subscription
    {
        ReconcileTeam::$created[] = [
            'prices'   => array_keys($this->items),
            'metadata' => $this->metadata,
        ];

        return new ReconcileSubscription;
    }
}

class ReconcileTeam extends Model
{
    use Billable;

    protected $table = 'reconcile_teams';

    protected $guarded = [];

    protected $casts = ['trial_ends_at' => 'datetime', 'trial_taken_at' => 'datetime'];

    public $timestamps = false;

    public static ?ReconcileStripeClient $client = null;

    /** @var list<array{prices: list<string>, metadata: array<string, mixed>}> */
    public static array $created = [];

    public static function stripe(array $options = [])
    {
        return static::$client;
    }

    public function getForeignKey()
    {
        return 'user_id';
    }

    public function newSubscription($type, $prices = []): SubscriptionBuilder
    {
        return new ReconcileSubscriptionBuilder($this, $type, $prices);
    }
}

/** A team that reads its plan from its subscriptions. */
class ReconcilePlanTeam extends ReconcileTeam
{
    use HasPlan;
}

/**
 * A lost Stripe webhook left the local Cashier row stale while Stripe went on
 * charging; subscribing again created a second live subscription.
 */
class BillingStripeReconcileTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('reconcile_teams', function (Blueprint $table) {
            $table->id();
            $table->string('stripe_id')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->string('trial_plan')->nullable();
            $table->timestamp('trial_taken_at')->nullable();
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->string('type');
            $table->string('stripe_id')->unique();
            $table->string('stripe_status');
            $table->string('stripe_price')->nullable();
            $table->integer('quantity')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
        });

        Schema::create('subscription_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id');
            $table->string('stripe_id')->unique();
            $table->string('stripe_product');
            $table->string('stripe_price');
            $table->integer('quantity')->nullable();
            $table->timestamps();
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

        Plan::create(['name' => 'Free', 'slug' => 'free', 'monthly_price' => 0, 'is_free' => true]);
        Plan::create([
            'name'                    => 'Pro',
            'slug'                    => 'pro',
            'monthly_price'           => 29,
            'stripe_monthly_price_id' => 'price_pro_m',
            'stripe_yearly_price_id'  => 'price_pro_y',
        ]);
        Plan::create([
            'name'                    => 'Team',
            'slug'                    => 'team',
            'monthly_price'           => 99,
            'stripe_monthly_price_id' => 'price_team_m',
        ]);

        config(['cashier.secret' => 'sk_test_fake']);

        Cashier::useSubscriptionModel(ReconcileSubscription::class);
        ReconcileSubscription::$calls = [];
        ReconcileTeam::$created       = [];
        ReconcileTeam::$client        = new ReconcileStripeClient(new ReconcileStripeSubscriptions);
    }

    protected function tearDown(): void
    {
        Cashier::useSubscriptionModel(Subscription::class);
        ReconcileTeam::$client = null;

        parent::tearDown();
    }

    public function test_a_lost_webhook_swaps_the_live_subscription_instead_of_creating_a_second(): void
    {
        $team = $this->team();
        $this->localRow($team, 'sub_live', 'past_due');
        $this->stripeHolds([$this->stripeSubscription('sub_live', 'active')]);

        BillingManager::for($team)->subscribe('team', 'pm_1');

        $this->assertSame([], ReconcileTeam::$created);
        $this->assertSame(['swap:sub_live:price_team_m'], ReconcileSubscription::$calls);
        $this->assertSame('active', $team->subscription()->stripe_status);
        $this->assertTrue($team->subscribed());
        $this->assertSame([['customer' => 'cus_team', 'limit' => 100]], ReconcileTeam::$client->subscriptions->calls);
    }

    public function test_an_overdue_subscription_is_paid_up_or_refused_but_never_replaced_by_a_trial(): void
    {
        config(['kinetix.billing.trial_generic' => true]);
        Plan::query()->where('slug', 'team')->update(['trial_days' => 14]);

        $team = $this->team();
        $this->localRow($team, 'sub_live', 'past_due');
        $this->stripeHolds([$this->stripeSubscription('sub_live', 'past_due')]);

        try {
            BillingManager::for($team)->subscribe('team');
            $this->fail('An overdue subscription must be paid first.');
        } catch (BillingActionException $e) {
            $this->assertSame((string) __('kinetix.billing_subscription_needs_attention'), $e->getMessage());
        }

        $this->assertNull($team->fresh()->trial_ends_at);

        // Paid since, with the webhook lost: a change of plan.
        $this->stripeHolds([$this->stripeSubscription('sub_live', 'active')]);
        BillingManager::for($team->fresh())->subscribe('team');

        $this->assertSame(['swap:sub_live:price_team_m'], ReconcileSubscription::$calls);
        $this->assertNull($team->fresh()->trial_taken_at);
        $this->assertSame([], ReconcileTeam::$created);
    }

    public function test_a_subscription_canceled_locally_but_live_in_stripe_is_mirrored_back(): void
    {
        $team = $this->team();
        $this->localRow($team, 'sub_live', 'canceled', now()->subDay());
        $this->stripeHolds([$this->stripeSubscription('sub_live', 'active')]);

        BillingManager::for($team)->subscribe('pro', 'pm_1');

        $row = $team->subscription();
        $this->assertSame('active', $row->stripe_status);
        $this->assertNull($row->ends_at);
        $this->assertSame(['swap:sub_live:price_pro_m'], ReconcileSubscription::$calls);
        $this->assertSame([], ReconcileTeam::$created);
    }

    public function test_a_live_subscription_with_no_local_row_is_recorded_with_its_items(): void
    {
        $team = $this->team();
        $this->stripeHolds([$this->stripeSubscription('sub_orphan', 'active', ['metadata' => []])]);

        BillingManager::for($team)->subscribe('team', 'pm_1');

        $row = $team->subscription();
        $this->assertNotNull($row);
        $this->assertSame('sub_orphan', $row->stripe_id);
        $this->assertSame('default', $row->type);
        $this->assertSame('price_pro_m', $row->stripe_price);
        $this->assertSame(['price_pro_m'], $row->items()->pluck('stripe_price')->all());
        $this->assertSame(['swap:sub_orphan:price_team_m'], ReconcileSubscription::$calls);
        $this->assertSame([], ReconcileTeam::$created);
    }

    public function test_a_subscription_set_to_cancel_is_resumed_before_the_swap(): void
    {
        $team      = $this->team();
        $periodEnd = now()->addDays(10)->getTimestamp();
        $this->localRow($team, 'sub_live', 'past_due');
        $this->stripeHolds([$this->stripeSubscription('sub_live', 'active', [
            'cancel_at_period_end' => true,
            'cancel_at'            => $periodEnd,
            'items'                => ['data' => [$this->item('price_pro_m', ['current_period_end' => $periodEnd])]],
        ])]);

        BillingManager::for($team)->subscribe('pro', 'pm_1');

        $this->assertSame($periodEnd, $team->subscription()->ends_at->getTimestamp());
        $this->assertSame(['resume:sub_live', 'swap:sub_live:price_pro_m'], ReconcileSubscription::$calls);
        $this->assertSame([], ReconcileTeam::$created);
    }

    public function test_a_subscription_past_due_in_stripe_refuses_a_new_one(): void
    {
        $team = $this->team();
        $this->localRow($team, 'sub_live', 'active');
        $team->subscription()->forceFill(['stripe_status' => 'canceled', 'ends_at' => now()->subDay()])->save();
        $this->stripeHolds([$this->stripeSubscription('sub_live', 'past_due')]);

        try {
            BillingManager::for($team)->subscribe('pro', 'pm_1');
            $this->fail('A subscription past due in Stripe must refuse a new one.');
        } catch (BillingActionException $e) {
            $this->assertSame((string) __('kinetix.billing_subscription_needs_attention'), $e->getMessage());
        }

        $this->assertSame([], ReconcileTeam::$created);
        $this->assertSame([], ReconcileSubscription::$calls);
        $this->assertSame('past_due', $team->fresh()->subscription()->stripe_status);
    }

    public function test_two_live_subscriptions_refuse_any_change_and_are_reported(): void
    {
        $reported = null;
        $this->app->make(ExceptionHandler::class)->reportable(function (RuntimeException $e) use (&$reported): bool {
            $reported = $e->getMessage();

            return false;
        });

        $team = $this->team();
        $this->stripeHolds([
            $this->stripeSubscription('sub_a', 'active'),
            $this->stripeSubscription('sub_b', 'active'),
        ]);

        try {
            BillingManager::for($team)->subscribe('pro', 'pm_1');
            $this->fail('Two live subscriptions must refuse the change.');
        } catch (BillingActionException $e) {
            $this->assertSame((string) __('kinetix.billing_duplicate_subscriptions'), $e->getMessage());
        }

        $this->assertStringContainsString('sub_a, sub_b', (string) $reported);
        $this->assertSame([], ReconcileTeam::$created);
        $this->assertSame(0, $team->subscriptions()->count());
    }

    public function test_subscriptions_of_another_type_or_another_product_are_left_alone(): void
    {
        $team = $this->team();
        $this->stripeHolds([
            $this->stripeSubscription('sub_addon', 'active', ['metadata' => ['type' => 'addons']]),
            $this->stripeSubscription('sub_foreign', 'active', [
                'metadata' => [],
                'items'    => ['data' => [$this->item('price_not_a_plan')]],
            ]),
            $this->stripeSubscription('sub_old', 'canceled'),
            $this->stripeSubscription('sub_abandoned', 'incomplete_expired'),
        ]);

        BillingManager::for($team)->subscribe('pro', 'pm_1');

        $this->assertSame([[
            'prices'   => ['price_pro_m'],
            'metadata' => ['type' => 'default', 'name' => 'default'],
        ]], ReconcileTeam::$created);
        $this->assertSame([], ReconcileSubscription::$calls);
        $this->assertSame(0, $team->subscriptions()->count());
    }

    public function test_a_local_row_of_another_type_keeps_its_subscription_out(): void
    {
        $team = $this->team();
        $this->localRow($team, 'sub_seats', 'active', null, 'seats');
        $this->stripeHolds([$this->stripeSubscription('sub_seats', 'active', ['metadata' => []])]);

        BillingManager::for($team)->subscribe('pro', 'pm_1');

        $this->assertCount(1, ReconcileTeam::$created);
        $this->assertSame([], ReconcileSubscription::$calls);
    }

    public function test_the_configured_subscription_type_is_matched_and_written(): void
    {
        config(['kinetix.billing.subscription' => 'workspace']);

        $team = $this->team();
        $this->stripeHolds([$this->stripeSubscription('sub_default', 'active', ['metadata' => ['type' => 'default']])]);

        BillingManager::for($team)->subscribe('pro', 'pm_1');

        $this->assertSame(['type' => 'workspace', 'name' => 'workspace'], ReconcileTeam::$created[0]['metadata']);
    }

    public function test_stripe_is_not_asked_without_a_secret_or_a_customer(): void
    {
        $this->stripeHolds([$this->stripeSubscription('sub_live', 'active')]);

        config(['cashier.secret' => null, 'services.stripe.secret' => null]);
        BillingManager::for($this->team())->subscribe('pro', 'pm_1');

        config(['cashier.secret' => 'sk_test_fake']);
        BillingManager::for($this->team(null))->subscribe('pro', 'pm_1');

        $this->assertSame([], ReconcileTeam::$client->subscriptions->calls);
        $this->assertCount(2, ReconcileTeam::$created);
    }

    public function test_a_valid_local_subscription_swaps_without_asking_stripe(): void
    {
        $team = $this->team();
        $this->localRow($team, 'sub_live', 'active');

        BillingManager::for($team)->subscribe('team', 'pm_1');

        $this->assertSame([], ReconcileTeam::$client->subscriptions->calls);
        $this->assertSame(['swap:sub_live:price_team_m'], ReconcileSubscription::$calls);
    }

    public function test_one_team_never_reads_or_writes_another_teams_subscription(): void
    {
        $first  = $this->team('cus_first');
        $second = $this->team('cus_second');
        $this->localRow($first, 'sub_first', 'active');
        $this->stripeHolds([]);

        BillingManager::for($second)->subscribe('pro', 'pm_1');

        $this->assertSame([['customer' => 'cus_second', 'limit' => 100]], ReconcileTeam::$client->subscriptions->calls);
        $this->assertCount(1, ReconcileTeam::$created);
        $this->assertSame([], ReconcileSubscription::$calls);
        $this->assertSame(0, $second->subscriptions()->count());
        $this->assertSame('active', $first->subscription()->stripe_status);
    }

    public function test_a_subscribe_already_running_for_the_team_is_refused(): void
    {
        $team = $this->team();
        $lock = Cache::lock('kinetix:billing:subscribe:'.$team->getMorphClass().':'.$team->getKey().':default', 60);
        $this->assertTrue($lock->get());

        try {
            BillingManager::for($team)->subscribe('pro', 'pm_1');
            $this->fail('A second subscribe for the same team must be refused.');
        } catch (BillingActionException $e) {
            $this->assertSame((string) __('kinetix.billing_subscription_in_progress'), $e->getMessage());
        } finally {
            $lock->release();
        }

        $this->assertSame([], ReconcileTeam::$created);

        // Released after a run, and held per team: the next subscribe goes through.
        BillingManager::for($team)->subscribe('pro', 'pm_1');
        BillingManager::for($this->team('cus_other'))->subscribe('pro', 'pm_1');
        $this->assertCount(2, ReconcileTeam::$created);
    }

    public function test_the_before_new_subscription_callback_can_refuse_a_new_subscription(): void
    {
        config(['kinetix.billing.before_new_subscription' => [RefuseNewSubscriptions::class, 'handle']]);
        RefuseNewSubscriptions::$seen = [];

        $team = $this->team();

        try {
            BillingManager::for($team)->subscribe('pro', 'pm_1');
            $this->fail('The callback refused the subscription.');
        } catch (BillingActionException $e) {
            $this->assertSame('refused by the app', $e->getMessage());
        }

        $this->assertSame([[$team->getKey(), 'pro', 'price_pro_m', 'default']], RefuseNewSubscriptions::$seen);
        $this->assertSame([], ReconcileTeam::$created);

        // A swap is not a new subscription: the callback is not asked.
        $this->localRow($team, 'sub_live', 'active');
        BillingManager::for($team->fresh())->subscribe('team', 'pm_1');
        $this->assertCount(1, RefuseNewSubscriptions::$seen);
    }

    public function test_a_refused_new_subscription_leaves_a_running_no_card_trial_alone(): void
    {
        config([
            'kinetix.billing.trial_generic'           => true,
            'kinetix.billing.before_new_subscription' => [RefuseNewSubscriptions::class, 'handle'],
        ]);
        RefuseNewSubscriptions::$seen = [];

        $team = ReconcileTeam::create([
            'stripe_id'      => 'cus_team',
            'trial_ends_at'  => now()->addDays(5),
            'trial_plan'     => 'pro',
            'trial_taken_at' => now()->subDays(9),
        ]);

        try {
            BillingManager::for($team)->subscribe('team', 'pm_1');
            $this->fail('The callback refused the subscription.');
        } catch (BillingActionException) {
        }

        $fresh = $team->fresh();
        $this->assertNotNull($fresh->trial_ends_at);
        $this->assertSame('pro', $fresh->trial_plan);

        // Going ahead, the trial ends as before.
        config(['kinetix.billing.before_new_subscription' => null]);
        BillingManager::for($fresh)->subscribe('team', 'pm_1');
        $this->assertNull($fresh->fresh()->trial_ends_at);
        $this->assertCount(1, ReconcileTeam::$created);
    }

    public function test_a_cache_store_that_cannot_lock_does_not_stop_subscribing(): void
    {
        $reported = null;
        $this->app->make(ExceptionHandler::class)->reportable(function (RuntimeException $e) use (&$reported): bool {
            $reported = $e->getMessage();

            return false;
        });

        config(['cache.stores.broken' => ['driver' => 'broken'], 'cache.default' => 'broken']);
        Cache::extend('broken', fn () => Cache::repository(new BrokenLockStore));

        BillingManager::for($this->team())->subscribe('pro', 'pm_1');

        $this->assertSame('cache_locks is missing', $reported);
        $this->assertCount(1, ReconcileTeam::$created);
    }

    public function test_canceling_the_newer_duplicate_keeps_the_plan_the_older_one_still_pays(): void
    {
        $team = ReconcilePlanTeam::create(['stripe_id' => 'cus_team']);
        $this->datedRow($team, 'sub_old', 'active', 'price_team_m', now()->subDays(2));
        $this->datedRow($team, 'sub_new', 'canceled', 'price_pro_m', now()->subDay(), now()->subMinute());

        $other = ReconcilePlanTeam::create(['stripe_id' => 'cus_other']);

        $this->assertSame('team', $team->currentPlan()?->slug);
        $this->assertSame('free', $other->currentPlan()?->slug);

        $manager = BillingManager::for($team);
        $data    = $manager->subscriptionData();
        $this->assertTrue($data['active']);
        $this->assertSame('active', $data['status']);
        $this->assertSame('price_team_m', $data['stripePrice']);

        $manager->cancel();
        $manager->subscribe('pro', 'pm_1');

        $this->assertSame(['cancel:sub_old', 'swap:sub_old:price_pro_m'], ReconcileSubscription::$calls);
        $this->assertSame([], ReconcileTeam::$client->subscriptions->calls);
        $this->assertSame([], ReconcileTeam::$created);
    }

    public function test_with_no_valid_subscription_the_newest_is_shown(): void
    {
        $team = ReconcilePlanTeam::create(['stripe_id' => 'cus_team']);
        $this->datedRow($team, 'sub_old', 'canceled', 'price_team_m', now()->subDays(2), now()->subDay());
        $this->datedRow($team, 'sub_new', 'incomplete_expired', 'price_pro_m', now()->subDay());

        $this->assertSame('free', $team->currentPlan()?->slug);
        $this->assertSame('incomplete_expired', BillingManager::for($team)->subscriptionData()['status']);
    }

    public function test_a_valid_subscription_of_another_type_does_not_count(): void
    {
        $team = ReconcilePlanTeam::create(['stripe_id' => 'cus_team']);
        $this->datedRow($team, 'sub_seats', 'active', 'price_team_m', now()->subDays(2), null, 'seats');
        $this->datedRow($team, 'sub_new', 'canceled', 'price_pro_m', now()->subDay(), now()->subMinute());

        $this->assertSame('free', $team->currentPlan()?->slug);
        $this->assertFalse(BillingManager::for($team)->subscriptionData()['active']);
    }

    private function team(?string $stripeId = 'cus_team'): ReconcileTeam
    {
        return ReconcileTeam::create(['stripe_id' => $stripeId]);
    }

    private function localRow(ReconcileTeam $team, string $stripeId, string $status, $endsAt = null, string $type = 'default'): void
    {
        $team->subscriptions()->create([
            'type'          => $type,
            'stripe_id'     => $stripeId,
            'stripe_status' => $status,
            'stripe_price'  => 'price_pro_m',
            'quantity'      => 1,
            'ends_at'       => $endsAt,
        ]);

        $team->unsetRelation('subscriptions');
    }

    private function datedRow(ReconcileTeam $team, string $stripeId, string $status, string $price, mixed $createdAt, mixed $endsAt = null, string $type = 'default'): void
    {
        $row = $team->subscriptions()->create([
            'type'          => $type,
            'stripe_id'     => $stripeId,
            'stripe_status' => $status,
            'stripe_price'  => $price,
            'quantity'      => 1,
            'ends_at'       => $endsAt,
        ]);

        $row->forceFill(['created_at' => $createdAt])->save();
        $team->unsetRelation('subscriptions');
    }

    /** @param list<array<string, mixed>> $subscriptions */
    private function stripeHolds(array $subscriptions): void
    {
        ReconcileTeam::$client->subscriptions->data = $subscriptions;
    }

    /**
     * @param  array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function stripeSubscription(string $id, string $status, array $overrides = []): array
    {
        return array_replace([
            'id'                   => $id,
            'customer'             => 'cus_team',
            'status'               => $status,
            'metadata'             => ['type' => 'default', 'name' => 'default'],
            'cancel_at_period_end' => false,
            'cancel_at'            => null,
            'canceled_at'          => null,
            'trial_end'            => null,
            'items'                => ['data' => [$this->item('price_pro_m')]],
        ], $overrides);
    }

    /**
     * @param  array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function item(string $price, array $overrides = []): array
    {
        return array_replace([
            'id'       => 'si_'.$price,
            'quantity' => 1,
            'price'    => ['id' => $price, 'product' => 'prod_'.$price],
        ], $overrides);
    }
}

class RefuseNewSubscriptions
{
    /** @var list<array{0: mixed, 1: string, 2: string, 3: string}> */
    public static array $seen = [];

    public static function handle(Model $billable, Plan $plan, string $priceId, string $type): void
    {
        static::$seen[] = [$billable->getKey(), $plan->slug, $priceId, $type];

        throw new BillingActionException('refused by the app');
    }
}

class BrokenLockStore extends ArrayStore
{
    public function lock($name, $seconds = 0, $owner = null)
    {
        throw new RuntimeException('cache_locks is missing');
    }
}
