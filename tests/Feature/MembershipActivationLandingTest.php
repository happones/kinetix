<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Membership\MemberProvision;
use Happones\Kinetix\Membership\MemberProvisionStatus;
use Happones\Kinetix\Tests\Concerns\CreatesMembershipTables;
use Happones\Kinetix\Tests\TestCase;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionServiceProvider;

require_once __DIR__.'/MembershipTest.php';

/** A team the app routes by slug (`/abarrotes/dashboard`). */
class MalSlugTeam extends MemberTeam
{
    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}

class MalSlugTeamUser extends MemberUser
{
    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(MalSlugTeam::class, 'member_team_user', 'user_id', 'team_id');
    }
}

/** Where an app sends a newly activated member; records what it was given. */
class MalLanding
{
    /** @var list<array{0: mixed, 1: mixed}> */
    public static array $calls = [];

    public static function url(mixed $user, MemberProvision $provision): string
    {
        self::$calls[] = [$user?->getAttribute('email'), $provision->getKey()];

        return '/welcome/'.$provision->getKey();
    }

    public static function nothing(): string
    {
        return '';
    }
}

/**
 * The activation page made the invited person type their name again, though
 * the inviter had given it, and every activation landed on one fixed path: an
 * app with the team in its URLs (`/{team}/dashboard`) had nowhere to send
 * them but its public home.
 */
class MembershipActivationLandingTest extends TestCase
{
    use CreatesMembershipTables;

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
        $app['config']->set('kinetix.membership.enabled', true);
        $app['config']->set('kinetix.membership.user_model', MemberUser::class);
        $app['config']->set('kinetix.membership.assignable_roles', ['editor', 'viewer']);
        $app['config']->set('auth.providers.users.model', MemberTeamUser::class);
    }

    /**
     * @param Router $router
     */
    protected function defineRoutes($router): void
    {
        $router->get('{current_team}/dashboard', fn () => 'panel')->name('mal.panel');
        $router->get('home', fn () => 'home')->name('mal.home');
        $router->get('{current_team}/projects/{project}', fn () => 'project')->name('mal.project');
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->createMembershipTables();

        Schema::create('member_teams', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('slug')->nullable();
        });

        Role::findOrCreate('editor', 'web');
        MalLanding::$calls = [];
    }

    public function test_the_page_starts_with_the_name_given_at_invitation(): void
    {
        $named   = $this->provision('jane@example.com', name: 'Jane Doe');
        $unnamed = $this->provision('solo@example.com');

        $page = fn (MemberProvision $provision): array => $this->withHeader('X-Inertia', 'true')
            ->withHeader('X-Inertia-Version', '1')
            ->get($this->activationUrl($provision))
            ->assertOk()
            ->json('props');

        $this->assertSame('Jane Doe', $page($named)['memberName']);
        $this->assertNull($page($unnamed)['memberName']);
    }

    public function test_a_path_is_used_as_it_is(): void
    {
        $this->activate($this->provision('jane@example.com'))->assertRedirect('/');

        config(['kinetix.membership.redirect_after' => '/start']);

        $this->activate($this->provision('ada@example.com'))->assertRedirect('/start');
    }

    /**
     * Two teams: the member lands in the team of their invitation.
     */
    public function test_a_route_name_gets_the_team_of_the_invitation(): void
    {
        MemberTeam::create(['name' => 'Other']);
        $team = MemberTeam::create(['name' => 'Abarrotes']);

        config(['kinetix.membership.redirect_after' => 'mal.panel']);

        $this->activate($this->provision('jane@example.com', team: $team->id))
            ->assertRedirect(url("{$team->id}/dashboard"));
    }

    public function test_the_team_goes_in_by_its_route_key(): void
    {
        config(['auth.providers.users.model' => MalSlugTeamUser::class]);
        $team = MalSlugTeam::create(['name' => 'Abarrotes QA', 'slug' => 'abarrotes-qa']);

        config(['kinetix.membership.redirect_after' => 'mal.panel']);

        $this->activate($this->provision('jane@example.com', team: $team->id))
            ->assertRedirect(url('abarrotes-qa/dashboard'));
    }

    public function test_a_route_without_a_team_parameter_gets_no_query_string(): void
    {
        $team = MemberTeam::create(['name' => 'Abarrotes']);

        config(['kinetix.membership.redirect_after' => 'mal.home']);

        $this->activate($this->provision('jane@example.com', team: $team->id))
            ->assertRedirect(url('home'));
    }

    public function test_a_route_that_cannot_be_built_lands_home(): void
    {
        $team = MemberTeam::create(['name' => 'Abarrotes']);

        config(['kinetix.membership.redirect_after' => 'mal.project']);

        $this->activate($this->provision('jane@example.com', team: $team->id))->assertRedirect('/');

        // Teams off: no team to fill `{current_team}` with.
        config(['kinetix.membership.redirect_after' => 'mal.panel']);

        $this->activate($this->provision('ada@example.com'))->assertRedirect('/');
    }

    public function test_a_callback_decides_with_the_user_and_the_invitation(): void
    {
        config(['kinetix.membership.redirect_after' => [MalLanding::class, 'url']]);

        $provision = $this->provision('jane@example.com');

        $this->activate($provision)->assertRedirect('/welcome/'.$provision->id);
        $this->assertSame([['jane@example.com', $provision->id]], MalLanding::$calls);

        config(['kinetix.membership.redirect_after' => [MalLanding::class, 'nothing']]);

        $this->activate($this->provision('ada@example.com'))->assertRedirect('/');
    }

    private function provision(string $email, ?string $name = null, ?int $team = null): MemberProvision
    {
        return MemberProvision::create([
            'email'      => $email,
            'name'       => $name,
            'role'       => 'editor',
            'team_id'    => $team,
            'status'     => MemberProvisionStatus::Pending,
            'expires_at' => now()->addDay(),
        ]);
    }

    private function activationUrl(MemberProvision $provision): string
    {
        return URL::temporarySignedRoute('kinetix.membership.activate.show', now()->addDay(), ['provision' => $provision->id]);
    }

    private function activate(MemberProvision $provision): TestResponse
    {
        auth()->logout();

        return $this->post($this->activationUrl($provision), [
            'name'                  => 'Jane Doe',
            'password'              => 'secret-password',
            'password_confirmation' => 'secret-password',
        ]);
    }
}
