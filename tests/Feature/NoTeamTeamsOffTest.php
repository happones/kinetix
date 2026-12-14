<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Tests\Concerns\CreatesMembershipTables;
use Happones\Kinetix\Tests\TestCase;
use Illuminate\Foundation\Application;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route;

/**
 * Without teams nobody is "in no team": no page, and the middleware passes.
 */
class NoTeamTeamsOffTest extends TestCase
{
    use CreatesMembershipTables;

    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('session.driver', 'array');
        $app['config']->set('kinetix.teams', false);
        $app['config']->set('auth.providers.users.model', MemberUser::class);
    }

    /**
     * @param Router $router
     */
    protected function defineRoutes($router): void
    {
        $router->middleware(['web', 'auth', 'kinetix.team-required'])->get('/home', fn () => 'home');
    }

    public function test_there_is_no_page_and_the_middleware_passes(): void
    {
        $this->createMembershipTables();

        $this->assertFalse(Route::has('kinetix.teams.none'));

        $this->actingAs(MemberUser::create(['name' => 'Jane', 'email' => 'jane@example.com']))
            ->get('/home')
            ->assertOk()
            ->assertSee('home');
    }
}
