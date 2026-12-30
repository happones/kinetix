<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Membership\MemberActivationNotification;
use Happones\Kinetix\Membership\MemberNotificationKind;
use Happones\Kinetix\Membership\MemberProvision;
use Happones\Kinetix\Membership\MemberProvisionStatus;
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

    public static function detach(?MemberTeamUser $user, MemberProvision $provision): void
    {
        $user?->teams()->detach($provision->team_id);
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
        $user->givePermissionTo(['members.provision', 'members.viewAny', 'members.revoke']);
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

    public function test_a_new_person_is_told_which_team_invites_them(): void
    {
        Notification::fake();
        $acme = MemberTeam::create(['name' => 'Acme']);

        $this->actingAs($this->managerOf($acme))
            ->postJson("/{$acme->id}/_kinetix/members", ['email' => 'new@example.com', 'role' => 'editor'])
            ->assertCreated();

        Notification::assertSentOnDemand(MemberActivationNotification::class, function (MemberActivationNotification $sent): bool {
            return $sent->kind === MemberNotificationKind::Activation && $sent->teamName === 'Acme';
        });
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

    /**
     * Someone who joined, was removed and is invited again: the revoked row
     * still holds their user, which must not read as "already a member".
     *
     * @return array{0: MemberTeam, 1: MemberTeamUser, 2: MemberTeamUser, 3: MemberProvision}
     */
    private function removedMember(): array
    {
        Notification::fake();
        config()->set('kinetix.membership.detach_member', [ExistingAccountTeamAttach::class, 'detach']);

        $acme    = MemberTeam::create(['name' => 'Acme']);
        $manager = $this->managerOf($acme);

        $member = MemberTeamUser::create(['name' => 'Former', 'email' => 'former@example.com']);
        $member->teams()->attach($acme->id);
        $member->assignRole('editor');

        $provision = MemberProvision::create([
            'team_id'      => $acme->id,
            'email'        => 'former@example.com',
            'role'         => 'editor',
            'status'       => MemberProvisionStatus::Active,
            'user_id'      => $member->id,
            'activated_at' => now(),
        ]);

        $this->actingAs($manager)
            ->deleteJson("/{$acme->id}/_kinetix/members/{$provision->id}")
            ->assertOk();

        $this->assertSame(MemberProvisionStatus::Revoked, $provision->fresh()->status);
        $this->assertSame($member->id, $provision->fresh()->user_id);
        $this->assertSame([], $member->fresh()->teams()->pluck('member_teams.id')->all());

        return [$acme, $manager, $member, $provision];
    }

    public function test_a_removed_member_can_be_invited_again_and_accepts_by_signing_in(): void
    {
        [$acme, $manager, $member, $provision] = $this->removedMember();

        $this->actingAs($manager)
            ->postJson("/{$acme->id}/_kinetix/members", ['email' => 'former@example.com', 'role' => 'viewer'])
            ->assertCreated()
            ->assertJsonPath('status', 'pending');

        $this->assertSame(1, MemberProvision::query()->count(), 'the revoked row is reused, not duplicated');
        $this->assertSame(MemberProvisionStatus::Pending, $provision->fresh()->status);
        $this->assertNull($provision->fresh()->user_id, 'a pending invitation holds no user');

        $this->actingAs($member)
            ->post(URL::temporarySignedRoute('kinetix.membership.activate.show', now()->addDay(), ['provision' => $provision->id]))
            ->assertRedirect();

        $this->assertSame([$acme->id], $member->fresh()->teams()->pluck('member_teams.id')->all());
        $this->assertTrue($member->fresh()->hasRole('viewer'));
        $this->assertSame(MemberProvisionStatus::Active, $provision->fresh()->status);
        $this->assertSame($member->id, $provision->fresh()->user_id);
        $this->assertSame(1, MemberTeamUser::query()->where('email', 'former@example.com')->count());
    }

    public function test_a_removed_member_is_added_back_at_once_under_attach(): void
    {
        [$acme, $manager, $member, $provision] = $this->removedMember();
        config()->set('kinetix.membership.existing_users', 'attach');

        $this->actingAs($manager)
            ->postJson("/{$acme->id}/_kinetix/members", ['email' => 'former@example.com', 'role' => 'editor'])
            ->assertCreated()
            ->assertJsonPath('status', 'active');

        $this->assertSame([$acme->id], $member->fresh()->teams()->pluck('member_teams.id')->all());
        $this->assertTrue($member->fresh()->hasRole('editor'));
        $this->assertSame($member->id, $provision->fresh()->user_id);
    }

    public function test_a_removed_member_is_refused_under_reject_like_any_existing_account(): void
    {
        [$acme, $manager, , $provision] = $this->removedMember();
        config()->set('kinetix.membership.existing_users', 'reject');

        $this->actingAs($manager)
            ->postJson("/{$acme->id}/_kinetix/members", ['email' => 'former@example.com', 'role' => 'editor'])
            ->assertStatus(422)
            ->assertJsonPath('message', __('kinetix.members_existing_account'));

        $this->assertSame(MemberProvisionStatus::Revoked, $provision->fresh()->status);
    }

    public function test_a_revoked_row_whose_person_is_still_in_the_team_is_refused(): void
    {
        $acme = MemberTeam::create(['name' => 'Acme']);

        // No detach_member: the host kept them in the team.
        $member = MemberTeamUser::create(['name' => 'Kept', 'email' => 'kept@example.com']);
        $member->teams()->attach($acme->id);

        MemberProvision::create([
            'team_id' => $acme->id,
            'email'   => 'kept@example.com',
            'role'    => 'editor',
            'status'  => MemberProvisionStatus::Revoked,
            'user_id' => $member->id,
        ]);

        $this->actingAs($this->managerOf($acme))
            ->postJson("/{$acme->id}/_kinetix/members", ['email' => 'kept@example.com', 'role' => 'editor'])
            ->assertStatus(422)
            ->assertJsonPath('message', __('kinetix.members_already_member'));
    }

    public function test_a_member_removed_from_another_team_does_not_block_this_one(): void
    {
        [, , $member] = $this->removedMember();

        $globex = MemberTeam::create(['name' => 'Globex']);

        $this->actingAs($this->managerOf($globex))
            ->postJson("/{$globex->id}/_kinetix/members", ['email' => 'former@example.com', 'role' => 'editor'])
            ->assertCreated()
            ->assertJsonPath('status', 'pending');

        $this->assertSame(2, MemberProvision::query()->where('email', 'former@example.com')->count());
        $this->assertSame([], $member->fresh()->teams()->pluck('member_teams.id')->all());
    }
}
