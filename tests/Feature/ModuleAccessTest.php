<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Support\ModuleAccess;
use Happones\Kinetix\Tests\TestCase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

class MaUser extends Authenticatable
{
    protected $table = 'users';

    public $timestamps = false;

    protected $guarded = [];
}

/** Lets in user 1 only, and records what it was asked with. */
class MaAccessRule
{
    /** @var array<int, mixed> */
    public static array $calls = [];

    public static function allow(mixed $user, mixed ...$arguments): bool
    {
        self::$calls[] = [$user?->getKey(), $arguments];

        return $user?->getKey() === 1;
    }
}

class MaInvokableRule
{
    public function __invoke(mixed $user): bool
    {
        return $user?->getKey() === 2;
    }
}

/**
 * The modules guarded by one ability (Reports Center, PDF templates, API
 * logs…) opened only in `local` when the app defined nothing, and nothing
 * said so: a module that worked on a laptop answered 403 in production.
 */
class ModuleAccessTest extends TestCase
{
    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        foreach (ModuleAccess::ABILITIES as $module) {
            $app['config']->set("kinetix.{$module}.enabled", true);
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->nullable();
        });

        MaAccessRule::$calls = [];
    }

    public function test_without_a_rule_every_ability_opens_only_in_local(): void
    {
        $user = MaUser::create(['name' => 'Ada']);

        foreach (array_keys(ModuleAccess::ABILITIES) as $ability) {
            $this->assertFalse(Gate::forUser($user)->allows($ability), $ability);
            $this->assertTrue(ModuleAccess::decide($ability, $user, [], local: true), $ability);
        }
    }

    public function test_a_permission_name_asks_the_users_can(): void
    {
        config()->set('kinetix.reports_center.authorize', 'reports.view');
        Gate::define('reports.view', fn (MaUser $user): bool => $user->getKey() === 1);

        $ada = MaUser::create(['name' => 'Ada']);
        $bob = MaUser::create(['name' => 'Bob']);

        $this->assertTrue(Gate::forUser($ada)->allows('viewKinetixReportsCenter'));
        $this->assertFalse(Gate::forUser($bob)->allows('viewKinetixReportsCenter'));
        $this->assertFalse(Gate::forUser(null)->allows('viewKinetixReportsCenter'));

        // The rule belongs to its module only.
        $this->assertFalse(Gate::forUser($ada)->allows('viewKinetixPdf'));
    }

    public function test_a_callable_array_decides_with_the_gates_arguments(): void
    {
        config()->set('kinetix.confidential.authorize', [MaAccessRule::class, 'allow']);

        $ada = MaUser::create(['name' => 'Ada']);
        $bob = MaUser::create(['name' => 'Bob']);

        $this->assertTrue(Gate::forUser($ada)->allows('revealKinetixConfidential', ['ssn']));
        $this->assertFalse(Gate::forUser($bob)->allows('revealKinetixConfidential', ['ssn']));
        $this->assertSame([[1, ['ssn']], [2, ['ssn']]], MaAccessRule::$calls);
    }

    public function test_an_invokable_class_decides(): void
    {
        config()->set('kinetix.queue.authorize', MaInvokableRule::class);

        $ada = MaUser::create(['name' => 'Ada']);
        $bob = MaUser::create(['name' => 'Bob']);

        $this->assertFalse(Gate::forUser($ada)->allows('viewKinetixQueue'));
        $this->assertTrue(Gate::forUser($bob)->allows('viewKinetixQueue'));
    }

    public function test_a_rule_naming_the_ability_itself_denies_instead_of_looping(): void
    {
        config()->set('kinetix.health.authorize', 'viewKinetixHealth');

        $this->assertFalse(Gate::forUser(MaUser::create(['name' => 'Ada']))->allows('viewKinetixHealth'));
    }

    public function test_the_apps_own_gate_wins(): void
    {
        config()->set('kinetix.reports_center.authorize', 'reports.view');
        Gate::define('viewKinetixReportsCenter', fn (): bool => true);

        $this->assertTrue(Gate::forUser(MaUser::create(['name' => 'Ada']))->allows('viewKinetixReportsCenter'));
        $this->assertFalse(ModuleAccess::isLocalOnly('viewKinetixReportsCenter'));
    }

    public function test_the_reports_center_endpoints_follow_the_rule(): void
    {
        $ada = MaUser::create(['name' => 'Ada']);
        $bob = MaUser::create(['name' => 'Bob']);

        $this->actingAs($ada)->getJson(route('kinetix.report-types.index'))->assertForbidden();

        config()->set('kinetix.reports_center.authorize', [MaAccessRule::class, 'allow']);

        $this->actingAs($ada)->getJson(route('kinetix.report-types.index'))->assertOk();
        $this->actingAs($bob)->getJson(route('kinetix.report-types.index'))->assertForbidden();
    }

    public function test_the_doctor_fails_on_a_module_closed_outside_local(): void
    {
        foreach (array_keys(ModuleAccess::ABILITIES) as $ability) {
            if ($ability !== 'viewKinetixReportsCenter') {
                Gate::define($ability, fn (): bool => true);
            }
        }

        $this->artisan('kinetix:doctor')
            ->expectsOutputToContain('1 module(s) answer 403 to everyone outside local')
            ->assertFailed();

        config()->set('kinetix.reports_center.authorize', 'reports.view');

        $this->artisan('kinetix:doctor')
            ->doesntExpectOutputToContain('answer 403 to everyone outside local');
    }

    public function test_the_doctor_warns_in_local(): void
    {
        $this->app['env'] = 'local';

        $this->artisan('kinetix:doctor')
            ->expectsOutputToContain('8 module(s) open only because this environment is local')
            ->doesntExpectOutputToContain('answer 403 to everyone outside local');
    }

    public function test_the_doctor_checks_that_a_permission_name_is_answered(): void
    {
        config()->set('kinetix.queue.authorize', 'queue.view');

        // spatie/laravel-permission is installed here, so its roles answer.
        $this->artisan('kinetix:doctor')->doesntExpectOutputToContain('that nothing answers');

        $this->assertTrue(ModuleAccess::ruleIsAnswered('viewKinetixQueue'));

        Gate::define('queue.view', fn (): bool => true);
        $this->assertTrue(ModuleAccess::ruleIsAnswered('viewKinetixQueue'));
    }

    public function test_the_doctor_fails_on_a_rule_nobody_can_pass(): void
    {
        config()->set('kinetix.pdf.authorize', 42);
        config()->set('kinetix.health.authorize', 'viewKinetixHealth');

        $this->artisan('kinetix:doctor')
            ->expectsOutputToContain('2 authorize option(s) hold neither a permission name nor a callback')
            ->assertFailed();
    }
}
