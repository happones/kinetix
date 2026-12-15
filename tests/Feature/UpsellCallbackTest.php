<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Billing\Concerns\HasPlan;
use Happones\Kinetix\Billing\Exceptions\PlanFeatureUnavailableException;
use Happones\Kinetix\Billing\Plan;
use Happones\Kinetix\Billing\PlanCatalog;
use Happones\Kinetix\Entitlements\EntitlementRegistry;
use Happones\Kinetix\Entitlements\KinetixEntitlements;
use Happones\Kinetix\Flash\KinetixFlash;
use Happones\Kinetix\Support\Memo;
use Happones\Kinetix\Tests\TestCase;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Symfony\Component\HttpFoundation\Response;

class UpUser extends Authenticatable
{
    use HasPlan;

    protected $table = 'up_users';

    public $timestamps = false;

    protected $guarded = [];

    public function subscription(string $type = 'default'): mixed
    {
        return null; // falls back to the free plan
    }

    public function onGenericTrial(): bool
    {
        return false;
    }
}

/**
 * An app's upsell: whoever can't buy a plan is sent to ask an admin, with
 * its own single message; the buyer keeps Kinetix's answer.
 */
class AppUpsell
{
    /** @var list<array{feature: ?string, entitlement: ?string, json: bool}> */
    public static array $calls = [];

    public static function respond(Request $request, PlanFeatureUnavailableException $denial): ?Response
    {
        self::$calls[] = ['feature' => $denial->feature, 'entitlement' => $denial->entitlement, 'json' => $request->expectsJson()];

        if ($request->user()?->getAttribute('role') === 'owner') {
            return null;
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Ask an admin to enable it.'], 403);
        }

        KinetixFlash::warning('Ask an admin to enable it.');

        return redirect('/dashboard');
    }

    public static function responsable(Request $request, PlanFeatureUnavailableException $denial): Responsable
    {
        return new class implements Responsable
        {
            public function toResponse($request): Response
            {
                return redirect('/ask');
            }
        };
    }

    public static function wrong(Request $request, PlanFeatureUnavailableException $denial): string
    {
        return '/dashboard';
    }
}

/**
 * `kinetix.billing.upsell`: the app answers a plan denial per person, for
 * `kinetix.plan` and `kinetix.entitled` alike, with nothing flashed first.
 */
class UpsellCallbackTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('up_users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->string('role')->nullable();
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

        config()->set('kinetix.billing.enabled', true);
        config()->set('kinetix.billing.billable', UpUser::class);
        config()->set('kinetix.billing.upgrade_url', '/billing');
        config()->set('kinetix.billing.upsell', [AppUpsell::class, 'respond']);

        Plan::create(['name' => 'Free', 'is_free' => true, 'features' => ['capabilities' => ['api' => false]]]);

        Route::middleware(['web', 'kinetix.plan:api'])->get('/up-api', fn () => 'never');

        AppUpsell::$calls = [];
    }

    protected function tearDown(): void
    {
        app(EntitlementRegistry::class)->reset();
        PlanCatalog::flush();
        Memo::flush();

        parent::tearDown();
    }

    public function test_someone_who_cannot_buy_gets_the_apps_single_message(): void
    {
        $member = UpUser::create(['name' => 'Member', 'role' => 'member']);

        $this->actingAs($member)->get('/up-api')->assertRedirect('/dashboard');

        $toasts = KinetixFlash::flashed()['toasts'] ?? [];

        $this->assertCount(1, $toasts, 'Kinetix flashes nothing before the app answers');
        $this->assertSame('Ask an admin to enable it.', $toasts[0]['message'] ?? null);
        $this->assertSame([['feature' => 'capabilities.api', 'entitlement' => null, 'json' => false]], AppUpsell::$calls);
    }

    public function test_null_keeps_kinetixs_upsell_for_whoever_can_buy(): void
    {
        $owner = UpUser::create(['name' => 'Owner', 'role' => 'owner']);

        $this->actingAs($owner)->get('/up-api')->assertRedirect('/billing');

        $toasts = KinetixFlash::flashed()['toasts'] ?? [];

        $this->assertCount(1, $toasts);
        $this->assertSame('info', $toasts[0]['type'] ?? null);
        $this->assertSame(__('kinetix.billing_feature_unavailable'), $toasts[0]['message'] ?? null);
    }

    public function test_json_requests_are_the_apps_to_answer_too(): void
    {
        $member = UpUser::create(['name' => 'Member', 'role' => 'member']);
        $owner  = UpUser::create(['name' => 'Owner', 'role' => 'owner']);

        $this->actingAs($member)->getJson('/up-api')
            ->assertForbidden()
            ->assertJsonPath('message', 'Ask an admin to enable it.');

        // null: Kinetix's 403 with its own message, as before.
        $this->actingAs($owner)->getJson('/up-api')
            ->assertForbidden()
            ->assertJsonPath('message', __('kinetix.billing_feature_unavailable'));
    }

    public function test_an_entitlement_denial_goes_through_the_same_callback(): void
    {
        KinetixEntitlements::define('api.use')->plan('api');
        Route::middleware(['web', 'kinetix.entitled:api.use'])->get('/up-entitled', fn () => 'never');

        $member = UpUser::create(['name' => 'Member', 'role' => 'member']);

        $this->actingAs($member)->get('/up-entitled')->assertRedirect('/dashboard');

        $this->assertSame('api.use', AppUpsell::$calls[0]['entitlement'] ?? null);
    }

    public function test_a_responsable_is_turned_into_its_response(): void
    {
        config()->set('kinetix.billing.upsell', [AppUpsell::class, 'responsable']);

        $this->actingAs(UpUser::create(['name' => 'Member']))->get('/up-api')->assertRedirect('/ask');
    }

    public function test_anything_else_is_refused_loudly(): void
    {
        config()->set('kinetix.billing.upsell', [AppUpsell::class, 'wrong']);

        $this->withoutExceptionHandling();
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('kinetix.billing.upsell must return a Response, a Responsable or null; it returned string.');

        $this->actingAs(UpUser::create(['name' => 'Member']))->get('/up-api');
    }

    public function test_the_doctor_flags_an_upsell_that_is_not_a_callback(): void
    {
        config()->set('kinetix.billing.upsell', 'App\\Billing\\Missing');

        Artisan::call('kinetix:doctor');

        $this->assertStringContainsString('billing.upsell is not a callback, so it is ignored', Artisan::output());

        config()->set('kinetix.billing.upsell', [AppUpsell::class, 'respond']);

        Artisan::call('kinetix:doctor');

        $this->assertStringNotContainsString('billing.upsell is not a callback', Artisan::output());
    }
}
