<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Tests\Concerns\ResolvesTeamRoutes;
use Happones\Kinetix\Tests\TestCase;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Gate;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use Spatie\Permission\PermissionServiceProvider;

/**
 * The developers screen's endpoint: which sections the user may open.
 */
class DevelopersTest extends TestCase
{
    use ResolvesTeamRoutes;

    /**
     * @param  Application              $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), PermissionServiceProvider::class];
    }

    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('cache.default', 'array');
    }

    /**
     * @param Application $app
     */
    protected function withModules($app): void
    {
        foreach (['tokens', 'webhooks', 'api_logs', 'docs'] as $module) {
            $app['config']->set("kinetix.{$module}.enabled", true);
        }

        $app['config']->set('kinetix.docs.openapi', ['reference' => 'openapi.json']);
    }

    /**
     * @param Application $app
     */
    protected function withTokensOnly($app): void
    {
        $app['config']->set('kinetix.tokens.enabled', true);
    }

    /**
     * @param Application $app
     */
    protected function withTeams($app): void
    {
        $this->withModules($app);
        $app['config']->set('kinetix.teams', true);
    }

    #[DefineEnvironment('withModules')]
    public function test_each_section_follows_its_modules_ability(): void
    {
        Gate::define('webhooks.manage', fn ($user = null): bool => true);
        Gate::define('viewKinetixApiLogs', fn ($user = null): bool => false);

        $this->actingAs(new User)->getJson('/_kinetix/developers')->assertOk()->assertExactJson([
            'tokens'       => true,
            'webhooks'     => true,
            'apiLogs'      => false,
            'referenceUrl' => url('/docs/reference'),
            'channels'     => false,
        ]);
    }

    #[DefineEnvironment('withTokensOnly')]
    public function test_a_module_that_is_off_is_not_offered_whatever_the_gate_says(): void
    {
        Gate::define('webhooks.manage', fn ($user = null): bool => true);
        Gate::define('viewKinetixApiLogs', fn ($user = null): bool => true);

        $this->actingAs(new User)->getJson('/_kinetix/developers')->assertOk()->assertExactJson([
            'tokens'       => true,
            'webhooks'     => false,
            'apiLogs'      => false,
            'referenceUrl' => null,
            'channels'     => false,
        ]);
    }

    public function test_there_is_no_endpoint_while_every_module_is_off(): void
    {
        $this->actingAs(new User)->getJson('/_kinetix/developers')->assertNotFound();
    }

    #[DefineEnvironment('withTeams')]
    public function test_with_teams_the_endpoint_lives_under_the_team(): void
    {
        Gate::define('webhooks.manage', fn ($user = null): bool => false);
        Gate::define('viewKinetixApiLogs', fn ($user = null): bool => true);

        $this->actingAs(new User)->getJson('/7/_kinetix/developers')
            ->assertOk()
            ->assertJson(['webhooks' => false, 'apiLogs' => true]);
        $this->getJson('/_kinetix/developers')->assertNotFound();
    }

    #[DefineEnvironment('withChannelsOnly')]
    public function test_the_providers_calls_alone_bring_the_screen(): void
    {
        Gate::define('channels.manage', fn ($user = null): bool => true);
        $this->actingAs(new User)->getJson('/_kinetix/developers')->assertOk()->assertJson(['tokens' => false, 'channels' => true]);

        Gate::define('channels.manage', fn ($user = null): bool => false);
        $this->getJson('/_kinetix/developers')->assertOk()->assertJson(['channels' => false]);
    }

    /**
     * @param Application $app
     */
    protected function withChannelsOnly($app): void
    {
        $app['config']->set('kinetix.channels.enabled', true);
        $app['config']->set('kinetix.channels.webhook_log.enabled', true);
    }
}
