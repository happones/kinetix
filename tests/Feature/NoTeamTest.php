<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Membership\KinetixMembership;
use Happones\Kinetix\Membership\MemberProvision;
use Happones\Kinetix\Membership\MemberProvisionStatus;
use Happones\Kinetix\Tests\Concerns\CreatesMembershipTables;
use Happones\Kinetix\Tests\TestCase;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionServiceProvider;

class NoTeamUser extends MemberTeamUser implements MustVerifyEmail
{
    public function currentTeam(): BelongsTo
    {
        return $this->belongsTo(MemberTeam::class, 'current_team_id');
    }
}

/**
 * The host's team pivot, as a `detach_member` callback would leave it.
 */
class NoTeamDetach
{
    public static function detach(?Model $user, MemberProvision $provision): void
    {
        if ($user instanceof MemberTeamUser) {
            $user->teams()->detach($provision->team_id);
        }
    }

    public static function destination(Model $user): string
    {
        return '/welcome-back/'.$user->getKey();
    }
}

/**
 * Someone signed in who belongs to no team is sent to a page that offers
 * their invitations, a team of their own and sign out; revoking someone's
 * current team moves them off it.
 */
class NoTeamTest extends TestCase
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
        $app['config']->set('session.driver', 'array');
        $app['config']->set('kinetix.teams', true);
        $app['config']->set('kinetix.membership.enabled', true);
        $app['config']->set('kinetix.membership.teams', true);
        $app['config']->set('kinetix.permissions.teams', false);
        $app['config']->set('kinetix.membership.user_model', NoTeamUser::class);
        $app['config']->set('auth.providers.users.model', NoTeamUser::class);
        $app['config']->set('kinetix.membership.detach_member', [NoTeamDetach::class, 'detach']);
    }

    /**
     * @param Router $router
     */
    protected function defineRoutes($router): void
    {
        $router->middleware(['web', 'auth', 'kinetix.team-required'])->group(function () use ($router): void {
            $router->get('/home', fn () => 'home');
            $router->get('/welcome-back/{id}', fn () => 'welcome back');
        });
        $router->get('/teams/create', fn () => 'create')->name('teams.create');
        $router->post('/logout', fn () => 'bye')->name('logout');
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->createMembershipTables();

        Schema::table('users', function (Blueprint $table): void {
            $table->unsignedInteger('current_team_id')->nullable();
            $table->timestamp('email_verified_at')->nullable();
        });
        Schema::create('member_teams', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
        });
        Schema::create('member_team_user', function (Blueprint $table): void {
            $table->unsignedInteger('team_id');
            $table->unsignedInteger('user_id');
        });

        Role::findOrCreate('editor', 'web');
    }

    private function user(string $email = 'jane@example.com', bool $verified = true): NoTeamUser
    {
        return NoTeamUser::create([
            'name'              => 'Jane',
            'email'             => $email,
            'email_verified_at' => $verified ? now() : null,
        ]);
    }

    private function invite(MemberTeam $team, string $email, array $attributes = []): MemberProvision
    {
        return MemberProvision::create([
            'team_id'    => $team->id,
            'email'      => $email,
            'role'       => 'editor',
            'status'     => MemberProvisionStatus::Pending,
            'expires_at' => now()->addDay(),
            ...$attributes,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function page(): array
    {
        return (array) $this->withHeader('X-Inertia', 'true')
            ->withHeader('X-Inertia-Version', '1')
            ->get(route('kinetix.teams.none'))
            ->assertOk()
            ->json('props');
    }

    public function test_someone_without_a_team_is_sent_to_the_no_team_page(): void
    {
        $this->actingAs($this->user())
            ->get('/home')
            ->assertRedirect(route('kinetix.teams.none'));
    }

    public function test_a_json_request_without_a_team_gets_a_409_with_the_page(): void
    {
        $this->actingAs($this->user())
            ->getJson('/home')
            ->assertStatus(409)
            ->assertJsonPath('url', route('kinetix.teams.none'));
    }

    public function test_someone_in_a_team_passes(): void
    {
        $user = $this->user();
        $user->teams()->attach(MemberTeam::create(['name' => 'Acme'])->id);

        $this->actingAs($user)->get('/home')->assertOk()->assertSee('home');
    }

    public function test_the_app_can_send_them_to_its_own_route_path_or_callback(): void
    {
        $user = $this->user();

        config(['kinetix.no_team.redirect' => 'teams.create']);
        $this->actingAs($user)->get('/home')->assertRedirect(route('teams.create'));

        config(['kinetix.no_team.redirect' => '/somewhere']);
        $this->actingAs($user)->get('/home')->assertRedirect(url('/somewhere'));

        config(['kinetix.no_team.redirect' => [NoTeamDetach::class, 'destination']]);
        $this->actingAs($user)->get('/home')->assertRedirect("/welcome-back/{$user->id}");

        // The destination itself is never redirected (no loop).
        $this->actingAs($user)->get("/welcome-back/{$user->id}")->assertOk();
    }

    public function test_the_page_lists_the_users_own_pending_invitations_with_working_links(): void
    {
        $acme     = MemberTeam::create(['name' => 'Acme']);
        $globex   = MemberTeam::create(['name' => 'Globex']);
        $initech  = MemberTeam::create(['name' => 'Initech']);
        $umbrella = MemberTeam::create(['name' => 'Umbrella']);

        $this->invite($acme, 'jane@example.com');
        $this->invite($globex, 'jane@example.com', ['role' => 'viewer']);
        $this->invite($initech, 'jane@example.com', ['expires_at' => now()->subMinute()]);
        $this->invite($initech, 'someone@example.com');
        MemberProvision::create(['team_id' => $umbrella->id, 'email' => 'jane@example.com', 'role' => 'editor', 'status' => MemberProvisionStatus::Revoked]);

        $this->actingAs($this->user());
        $props = $this->page();

        $this->assertSame('jane@example.com', $props['account']);
        $this->assertSame(['Globex', 'Acme'], array_column($props['invitations'], 'team'));
        $this->assertSame(['viewer', 'editor'], array_column($props['invitations'], 'role'));
        $this->assertSame(route('logout'), $props['logoutUrl']);

        // The link opens that invitation's page, where this account accepts.
        $this->get($props['invitations'][0]['url'])->assertOk();
    }

    public function test_an_unverified_email_sees_no_invitations(): void
    {
        $this->invite(MemberTeam::create(['name' => 'Acme']), 'jane@example.com');

        $this->actingAs($this->user(verified: false));

        $this->assertSame([], $this->page()['invitations']);
    }

    public function test_create_shows_only_with_the_switchers_create_route(): void
    {
        $this->actingAs($this->user());
        $this->assertNull($this->page()['createUrl']);

        config(['kinetix.team_switcher.create_route' => 'teams.create']);
        $this->assertSame(route('teams.create'), $this->page()['createUrl']);

        config(['kinetix.no_team.create' => false]);
        $this->assertNull($this->page()['createUrl']);
    }

    public function test_someone_with_a_team_is_sent_home_from_the_page(): void
    {
        $user = $this->user();
        $user->teams()->attach(MemberTeam::create(['name' => 'Acme'])->id);

        $this->actingAs($user)->get(route('kinetix.teams.none'))->assertRedirect('/');
    }

    private function activeMember(NoTeamUser $user, MemberTeam $team): MemberProvision
    {
        $user->teams()->attach($team->id);

        return MemberProvision::create([
            'team_id'      => $team->id,
            'email'        => $user->email,
            'role'         => 'editor',
            'status'       => MemberProvisionStatus::Active,
            'user_id'      => $user->id,
            'activated_at' => now(),
        ]);
    }

    public function test_revoking_the_current_team_moves_the_member_to_another_then_to_none(): void
    {
        $acme   = MemberTeam::create(['name' => 'Acme']);
        $globex = MemberTeam::create(['name' => 'Globex']);
        $user   = $this->user();

        $inAcme   = $this->activeMember($user, $acme);
        $inGlobex = $this->activeMember($user, $globex);
        $user->forceFill(['current_team_id' => $acme->id])->save();

        KinetixMembership::revoke($inAcme);
        $this->assertSame($globex->id, $user->fresh()->current_team_id);

        KinetixMembership::revoke($inGlobex);
        $this->assertNull($user->fresh()->current_team_id);

        $this->actingAs($user->fresh())->get('/home')->assertRedirect(route('kinetix.teams.none'));
    }

    public function test_revoking_another_team_keeps_the_current_one(): void
    {
        $acme   = MemberTeam::create(['name' => 'Acme']);
        $globex = MemberTeam::create(['name' => 'Globex']);
        $user   = $this->user();

        $this->activeMember($user, $acme);
        $inGlobex = $this->activeMember($user, $globex);
        $user->forceFill(['current_team_id' => $acme->id])->save();

        KinetixMembership::revoke($inGlobex);

        $this->assertSame($acme->id, $user->fresh()->current_team_id);
    }

    public function test_the_current_team_stays_while_still_a_member_or_when_turned_off(): void
    {
        $acme   = MemberTeam::create(['name' => 'Acme']);
        $globex = MemberTeam::create(['name' => 'Globex']);
        $user   = $this->user();

        $inAcme = $this->activeMember($user, $acme);
        $this->activeMember($user, $globex);
        $user->forceFill(['current_team_id' => $acme->id])->save();

        // No detach callback: the app's pivot still has them in Acme.
        config(['kinetix.membership.detach_member' => null]);
        KinetixMembership::revoke($inAcme);
        $this->assertSame($acme->id, $user->fresh()->current_team_id);

        $other = $this->user('other@example.com');
        $first = $this->activeMember($other, $acme);
        $other->forceFill(['current_team_id' => $acme->id])->save();

        config(['kinetix.membership.detach_member' => [NoTeamDetach::class, 'detach'], 'kinetix.membership.reset_current_team' => false]);
        KinetixMembership::revoke($first);
        $this->assertSame($acme->id, $other->fresh()->current_team_id);
    }

    public function test_the_doctor_flags_a_redirect_route_that_needs_parameters(): void
    {
        Route::get('/{current_team}/start', fn () => 'start')->name('team.start');
        Route::getRoutes()->refreshNameLookups();

        config(['kinetix.no_team.redirect' => 'team.start']);

        $this->artisan('kinetix:doctor', ['--json' => true])->expectsOutputToContain('no_team.redirect names [team.start]');
    }

    public function test_the_doctor_flags_a_redirect_that_is_no_route_and_no_path(): void
    {
        config(['kinetix.no_team.redirect' => 'teams.craete']);

        $this->artisan('kinetix:doctor', ['--json' => true])->expectsOutputToContain('no_team.redirect [teams.craete] is not a route name');
    }
}
