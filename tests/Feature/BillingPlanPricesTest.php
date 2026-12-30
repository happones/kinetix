<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Billing\BillingManager;
use Happones\Kinetix\Billing\Concerns\HasPlan;
use Happones\Kinetix\Billing\Plan;
use Happones\Kinetix\Billing\PlanCatalog;
use Happones\Kinetix\Support\OptionalColumns;
use Happones\Kinetix\Tests\TestCase;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Laravel\Cashier\Billable;
use Laravel\Cashier\Cashier;
use Laravel\Cashier\Subscription;
use PHPUnit\Framework\Attributes\DataProvider;

class PlanPricesSubscription extends Subscription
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
        static::$calls[] = 'swap:'.implode(',', (array) $prices);

        return $this;
    }

    public function resume()
    {
        static::$calls[] = 'resume';

        return $this;
    }
}

class PlanPricesTeam extends Model
{
    use Billable;
    use HasPlan;

    protected $table = 'plan_prices_teams';

    protected $guarded = [];

    public $timestamps = false;

    public function getForeignKey()
    {
        return 'user_id';
    }
}

/**
 * A plan sold at more than one Stripe price: whoever signed up at an older one
 * keeps the plan and the price.
 */
class BillingPlanPricesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        (require __DIR__.'/../../database/migrations/2026_01_01_000000_create_kinetix_plans_table.php')->up();
        $this->migration()->up();

        Schema::create('plan_prices_teams', function (Blueprint $table) {
            $table->id();
            $table->string('stripe_id')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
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

        Cashier::useSubscriptionModel(PlanPricesSubscription::class);
        PlanPricesSubscription::$calls = [];
        OptionalColumns::flush();
        PlanCatalog::flush();

        Plan::create(['name' => 'Free', 'slug' => 'free', 'monthly_price' => 0, 'is_free' => true]);
    }

    protected function tearDown(): void
    {
        Cashier::useSubscriptionModel(Subscription::class);
        Model::shouldBeStrict(false);
        OptionalColumns::flush();
        PlanCatalog::flush();

        parent::tearDown();
    }

    public function test_a_subscriber_keeps_the_plan_when_its_price_is_replaced(): void
    {
        $pro  = $this->pro();
        $team = $this->teamOn('price_a_m');

        $pro->update(['monthly_price' => 39, 'stripe_monthly_price_id' => 'price_b_m']);

        $this->assertSame('pro', $team->currentPlan()?->slug);
        $this->assertTrue($team->planAllows('api'));
        $this->assertSame([['id' => 'price_a_m', 'cycle' => 'monthly', 'amount' => 29.0]], $pro->fresh()->otherPrices());
        $this->assertSame('pro', $this->teamOn('price_b_m')->currentPlan()?->slug);
    }

    public function test_every_price_a_plan_had_stays_recognised(): void
    {
        $pro = $this->pro();

        $pro->update(['monthly_price' => 39, 'stripe_monthly_price_id' => 'price_b_m']);
        $pro->update(['monthly_price' => 49, 'stripe_monthly_price_id' => 'price_c_m']);
        $pro->update(['yearly_price' => 490, 'stripe_yearly_price_id' => 'price_c_y']);

        foreach (['price_a_m', 'price_b_m', 'price_c_m', 'price_a_y', 'price_c_y'] as $price) {
            $this->assertSame('pro', PlanCatalog::byPriceId($price)?->slug, $price);
        }

        $this->assertNull(PlanCatalog::byPriceId('price_unknown'));
        $this->assertNull(PlanCatalog::byPriceId(''));
        $this->assertContains(['id' => 'price_a_y', 'cycle' => 'yearly', 'amount' => 290.0], $pro->otherPrices());
    }

    public function test_a_plan_loaded_with_some_columns_keeps_the_prices_it_had(): void
    {
        $this->pro()->update(['monthly_price' => 39, 'stripe_monthly_price_id' => 'price_b_m']);

        Plan::query()->select(['id', 'slug', 'name', 'stripe_monthly_price_id'])->firstWhere('slug', 'pro')
            ->update(['stripe_monthly_price_id' => 'price_c_m']);

        $this->assertSame(['price_a_m', 'price_b_m'], array_column(Plan::firstWhere('slug', 'pro')->otherPrices(), 'id'));
    }

    public function test_an_amount_is_kept_only_when_it_is_known_to_be_the_old_price(): void
    {
        $pro = $this->pro();

        // The amount first, the Stripe id in a later save: by then the plan
        // already says 39, which is not what the old price charges.
        $pro->update(['monthly_price' => 39]);
        $pro->update(['stripe_monthly_price_id' => 'price_b_m']);

        $this->assertSame([['id' => 'price_a_m', 'cycle' => 'monthly', 'amount' => null]], $pro->otherPrices());

        $page = $this->pageOf($this->teamOn('price_a_m'));
        $this->assertSame(39.0, $page->monthlyPrice);
        $this->assertNull($page->keptPriceCycle);

        // The app says it, and a later replacement does not lose it.
        $pro->rememberPrice('price_a_m', 'monthly', 29)->save();
        $pro->rememberPrice('price_a_m', 'monthly')->save();

        $page = $this->pageOf($this->teamOn('price_a_m'));
        $this->assertSame(29.0, $page->monthlyPrice);
        $this->assertSame('monthly', $page->keptPriceCycle);
    }

    public function test_the_page_shows_each_team_the_price_it_pays(): void
    {
        $pro = $this->pro();
        $old = $this->teamOn('price_a_m');

        $pro->update(['monthly_price' => 39, 'stripe_monthly_price_id' => 'price_b_m']);

        $kept = $this->pageOf($old);
        $this->assertSame([29.0, 290.0, 'monthly'], [$kept->monthlyPrice, $kept->yearlyPrice, $kept->keptPriceCycle]);

        foreach ([$this->teamOn('price_b_m'), $this->teamOn(null), $this->teamOn('price_a_m', ['ends_at' => now()->subDay(), 'stripe_status' => 'canceled'])] as $team) {
            $page = $this->pageOf($team);
            $this->assertSame([39.0, null], [$page->monthlyPrice, $page->keptPriceCycle]);
        }
    }

    public function test_asking_again_for_the_same_plan_and_cycle_never_raises_the_price(): void
    {
        $pro = $this->pro();
        $old = $this->teamOn('price_a_m');
        $pro->update(['monthly_price' => 39, 'stripe_monthly_price_id' => 'price_b_m']);

        BillingManager::for($old)->subscribe('pro', null, 'monthly');
        $this->assertSame([], PlanPricesSubscription::$calls);

        BillingManager::for($old)->subscribe('pro', null, 'yearly');
        $this->assertSame(['swap:price_a_y'], PlanPricesSubscription::$calls);
    }

    public function test_a_subscription_set_to_cancel_resumes_at_its_price(): void
    {
        $pro = $this->pro();
        $old = $this->teamOn('price_a_m', ['ends_at' => now()->addWeek()]);
        $pro->update(['monthly_price' => 39, 'stripe_monthly_price_id' => 'price_b_m']);

        BillingManager::for($old)->subscribe('pro', null, 'monthly');

        $this->assertSame(['resume'], PlanPricesSubscription::$calls);
    }

    public function test_changing_to_another_plan_still_swaps(): void
    {
        $pro = $this->pro();
        Plan::create(['name' => 'Team', 'slug' => 'team', 'monthly_price' => 99, 'stripe_monthly_price_id' => 'price_team_m']);
        $old = $this->teamOn('price_a_m');
        $pro->update(['monthly_price' => 39, 'stripe_monthly_price_id' => 'price_b_m']);

        BillingManager::for($old)->subscribe('team', null, 'monthly');

        $this->assertSame(['swap:price_team_m'], PlanPricesSubscription::$calls);
    }

    public function test_a_price_sold_by_a_plan_now_wins_over_one_remembered(): void
    {
        $pro = $this->pro();
        Plan::create(['name' => 'Pro 2025', 'slug' => 'pro-2025', 'monthly_price' => 29, 'stripe_monthly_price_id' => 'price_old', 'is_active' => false]);
        $pro->rememberPrice('price_old', 'monthly', 29)->save();

        $this->assertSame('pro-2025', PlanCatalog::byPriceId('price_old')?->slug);
    }

    public function test_going_back_to_an_older_price_makes_it_todays(): void
    {
        $pro = $this->pro();
        $pro->update(['monthly_price' => 39, 'stripe_monthly_price_id' => 'price_b_m']);
        $pro->update(['monthly_price' => 29, 'stripe_monthly_price_id' => 'price_a_m']);

        $page = $this->pageOf($this->teamOn('price_a_m'));

        $this->assertSame([29.0, null], [$page->monthlyPrice, $page->keptPriceCycle]);
        $this->assertSame(39.0, $this->pageOf($this->teamOn('price_b_m'))->monthlyPrice);
    }

    public function test_another_currency_of_the_same_plan_is_recognised(): void
    {
        $pro = $this->pro();
        $pro->rememberPrice('price_eur_y', 'yearly')->save();

        $team = $this->teamOn('price_eur_y');

        $this->assertSame('pro', $team->currentPlan()?->slug);
        $this->assertNull($this->pageOf($team)->keptPriceCycle);
    }

    public function test_the_catalog_kept_in_the_cache_knows_the_other_prices(): void
    {
        config(['kinetix.billing.cache.ttl' => 600, 'kinetix.billing.cache.store' => 'array']);

        $pro = $this->pro();
        $pro->update(['monthly_price' => 39, 'stripe_monthly_price_id' => 'price_b_m']);
        PlanCatalog::all();
        PlanCatalog::flushMemo();

        $this->assertSame('pro', PlanCatalog::byPriceId('price_a_m')?->slug);
    }

    public function test_an_app_that_has_not_migrated_works_as_before(): void
    {
        $this->migration()->down();
        OptionalColumns::flush();
        Model::shouldBeStrict();

        $pro = $this->pro();
        $pro->update(['monthly_price' => 39, 'stripe_monthly_price_id' => 'price_b_m']);

        $team = $this->teamOn('price_b_m');

        $this->assertSame('pro', $team->currentPlan()?->slug);
        $this->assertSame(39.0, $this->pageOf($team)->monthlyPrice);
        $this->assertNull(PlanCatalog::byPriceId('price_a_m'));
        $this->assertSame([], Plan::firstWhere('slug', 'pro')->otherPrices());
    }

    public function test_what_is_not_a_price_is_ignored(): void
    {
        $pro = $this->pro();
        $pro->forceFill(['other_prices' => ['price_text', ['cycle' => 'monthly'], ['id' => ''], ['id' => 'price_x', 'cycle' => 'weekly', 'amount' => 'a lot']]])->save();

        $this->assertSame([['id' => 'price_x', 'cycle' => 'monthly', 'amount' => null]], $pro->otherPrices());
        $this->assertNull(PlanCatalog::byPriceId(''));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function badPrices(): array
    {
        return ['no id' => ['', 'monthly'], 'unknown cycle' => ['price_x', 'weekly']];
    }

    #[DataProvider('badPrices')]
    public function test_remembering_something_else_is_refused(string $id, string $cycle): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->pro()->rememberPrice($id, $cycle);
    }

    public function test_the_doctor_names_the_prices_paid_that_no_plan_recognises(): void
    {
        config(['kinetix.billing.enabled' => true]);

        $this->pro();
        $this->teamOn('price_a_m');
        $this->teamOn('price_lost');
        $this->teamOn('price_lost');
        $this->teamOn('price_ended', ['stripe_status' => 'canceled', 'ends_at' => now()->subDay()]);
        $this->teamOn('price_other_type', ['type' => 'addon']);

        $output = $this->doctor();
        $this->assertStringContainsString('price_lost (2)', $output);
        $this->assertStringNotContainsString('price_a_m', $output);
        $this->assertStringNotContainsString('price_ended', $output);
        $this->assertStringNotContainsString('price_other_type', $output);

        Plan::firstWhere('slug', 'pro')->rememberPrice('price_lost')->save();

        $this->assertStringNotContainsString('price_lost', $this->doctor());
    }

    private function doctor(): string
    {
        Artisan::call('kinetix:doctor');

        return Artisan::output();
    }

    private function migration(): object
    {
        return require __DIR__.'/../../database/migrations/2026_01_01_000070_add_other_prices_to_kinetix_plans_table.php';
    }

    private function pro(): Plan
    {
        return Plan::create([
            'name'                    => 'Pro',
            'slug'                    => 'pro',
            'monthly_price'           => 29,
            'yearly_price'            => 290,
            'stripe_monthly_price_id' => 'price_a_m',
            'stripe_yearly_price_id'  => 'price_a_y',
            'features'                => ['capabilities' => ['api' => true]],
        ]);
    }

    /** @param array<string, mixed> $attributes */
    private function teamOn(?string $price, array $attributes = []): PlanPricesTeam
    {
        $team = PlanPricesTeam::create(['stripe_id' => null, 'trial_ends_at' => null]);

        if ($price !== null) {
            $team->subscriptions()->create([
                'type'          => 'default',
                'stripe_id'     => 'sub_'.$team->getKey(),
                'stripe_status' => 'active',
                'stripe_price'  => $price,
                'quantity'      => 1,
                'trial_ends_at' => null,
                'ends_at'       => null,
                ...$attributes,
            ]);
        }

        return $team->unsetRelation('subscriptions');
    }

    private function pageOf(PlanPricesTeam $team): object
    {
        $manager = BillingManager::for(PlanPricesTeam::findOrFail($team->getKey()));
        $listed  = $manager->plans()->firstWhere('slug', 'pro');

        $this->assertEquals($listed, $manager->planData(PlanCatalog::bySlug('pro')));

        return $listed;
    }
}
