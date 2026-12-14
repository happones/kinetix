<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Membership\MemberProvision;
use Happones\Kinetix\Permissions\KinetixPermissions;
use Happones\Kinetix\Tests\Concerns\CreatesMembershipTables;
use Happones\Kinetix\Tests\TestCase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionServiceProvider;

/**
 * Attaches the member to the invitation's team, as a host's pivot would.
 */
class ExistingAccountTeamAttach
{
    public static function attach(MemberTeamUser $user, MemberProvision $provision): void
    {
        $user->teams()->syncWithoutDetaching([$provision->team_id]);
    }
}

/**
 * With teams on, someone who already has an account (in another team, an
 * "empresa") is invited into this one only.
 */
class MembershipExistingAccountsTeamsTest extends TestCase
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
        $app['config']->set('kinetix.membership.enabled', true);
        $app['config']->set('kinetix.teams', true);
        $app['config']->set('kinetix.membership.teams', true);
        // Role rows stay teamless here: these tests are about who joins which team.
        $app['config']->set('kinetix.permissions.teams', false);
        $app['config']->set('kinetix.membership.user_model', MemberTeamUser::class);
        $app['config']->set('auth.providers.users.model', MemberTeamUser::class);
        $app['config']->set('kinetix.membership.assignable_roles', ['editor', 'viewer']);
        $app['config']->set('kinetix.membership.attach_member', [ExistingAccountTeamAttach::class, 'attach']);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->createMembershipTables();

        Schema::create('member_teams', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
        });
        Schema::create('member_team_user', function (Blueprint $table): void {
            $table->unsignedInteger('team_id');
            $table->unsignedInteger('user_id');
        });

        foreach (KinetixPermissions::all() as $name) {
            Permission::findOrCreate($name, 'web');
        }

        foreach (['editor', 'viewer'] as $role) {
            Role::findOrCreate($role, 'web');
        }
    }

    private function managerOf(MemberTeam $team): MemberTeamUser
    {
        $user = MemberTeamUser::create(['name' => 'Manager', 'email' => "manager{$team->id}@example.com"]);
        $user->givePermissionTo(['members.provision', 'members.viewAny']);
        $user->teams()->attach($team->id);

        return $user;
    }

    public function test_an_account_from_another_team_joins_only_the_inviting_team(): void
    {
        Notification::fake();

        $acme   = MemberTeam::create(['name' => 'Acme']);
        $globex = MemberTeam::create(['name' => 'Globex']);

        $consultant = MemberTeamUser::create(['name' => 'Consultant', 'email' => 'consultant@example.com']);
        $consultant->teams()->attach($globex->id);

        $this->actingAs($this->managerOf($acme))
            ->postJson("/{$acme->id}/_kinetix/members", ['email' => 'consultant@example.com', 'role' => 'editor'])
            ->assertCreated()
            ->assertJsonPath('status', 'pending');

        $provision = MemberProvision::query()->where('team_id', $acme->id)->firstOrFail();

        $this->actingAs($consultant)
            ->post(URL::temporarySignedRoute('kinetix.membership.activate.show', now()->addDay(), ['provision' => $provision->id]))
            ->assertRedirect();

        $this->assertEqualsCanonicalizing([$acme->id, $globex->id], $consultant->fresh()->teams()->pluck('member_teams.id')->all());
        $this->assertSame($consultant->id, $provision->fresh()->user_id);
        $this->assertSame(0, MemberProvision::query()->where('team_id', $globex->id)->count());
    }

    public function test_someone_already_in_the_team_is_refused(): void
    {
        $acme = MemberTeam::create(['name' => 'Acme']);

        MemberTeamUser::create(['name' => 'Insider', 'email' => 'insider@example.com'])->teams()->attach($acme->id);

        $this->actingAs($this->managerOf($acme))
            ->postJson("/{$acme->id}/_kinetix/members", ['email' => 'insider@example.com', 'role' => 'editor'])
            ->assertStatus(422)
            ->assertJsonPath('message', __('kinetix.members_already_member'));

        $this->assertSame(0, MemberProvision::query()->count());
    }
}
