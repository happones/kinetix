<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Membership\Events\MemberActivated;
use Happones\Kinetix\Membership\MemberActivationNotification;
use Happones\Kinetix\Membership\MemberNotificationKind;
use Happones\Kinetix\Membership\MemberProvision;
use Happones\Kinetix\Membership\MemberProvisionStatus;
use Happones\Kinetix\Permissions\KinetixPermissions;
use Happones\Kinetix\Tests\Concerns\CreatesMembershipTables;
use Happones\Kinetix\Tests\TestCase;
use Illuminate\Auth\Events\Verified;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionServiceProvider;

class MembershipExistingAccountsTest extends TestCase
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
        $app['config']->set('kinetix.membership.user_model', MemberUser::class);
        $app['config']->set('auth.providers.users.model', MemberUser::class);
        $app['config']->set('kinetix.membership.assignable_roles', ['editor', 'viewer']);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->createMembershipTables();

        // As in a real users table: one account per email.
        Schema::table('users', function (Blueprint $table): void {
            $table->unique('email');
            $table->timestamp('email_verified_at')->nullable();
        });

        foreach (KinetixPermissions::all() as $name) {
            Permission::findOrCreate($name, 'web');
        }

        foreach (['editor', 'viewer', 'admin'] as $role) {
            Role::findOrCreate($role, 'web');
        }
    }

    private function manager(): MemberUser
    {
        $user = MemberUser::create(['name' => 'Manager', 'email' => 'manager@example.com']);
        $user->givePermissionTo(['members.provision', 'members.viewAny', 'members.update', 'members.revoke', 'members.credentials']);

        return $user;
    }

    /**
     * @param array<string, string> $extra
     */
    private function link(MemberProvision $provision, array $extra = []): string
    {
        return URL::temporarySignedRoute('kinetix.membership.activate.show', now()->addDay(), ['provision' => $provision->id, ...$extra]);
    }

    public function test_an_invited_existing_account_accepts_by_signing_in(): void
    {
        Notification::fake();

        $person = MemberUser::create(['name' => 'Persona', 'email' => 'persona@example.com', 'password' => Hash::make('their-own-password')]);
        $hash   = $person->password;

        $this->actingAs($this->manager())
            ->postJson('/_kinetix/members', ['email' => 'Persona@Example.com', 'role' => 'editor'])
            ->assertCreated()
            ->assertJsonPath('status', 'pending')
            ->assertJsonMissingPath('credential');

        $provision = MemberProvision::query()->where('email', 'persona@example.com')->firstOrFail();
        $this->assertNull($provision->user_id, 'a pending invitation holds no user: a credential for it would be a takeover');

        Notification::assertSentOnDemand(MemberActivationNotification::class, function (MemberActivationNotification $notification): bool {
            return $notification->kind === MemberNotificationKind::Invitation
                && str_contains($notification->activationUrl, 'via=mail')
                && $notification->toMail(new \stdClass)->subject === __('kinetix.member_invitation_subject', ['team' => config('app.name')]);
        });

        $this->actingAs($person)
            ->post($this->link($provision))
            ->assertRedirect('/');

        $this->assertSame(1, MemberUser::query()->where('email', 'persona@example.com')->count());
        $this->assertTrue($person->fresh()->hasRole('editor'));
        $this->assertSame($hash, $person->fresh()->password);
        $this->assertSame(MemberProvisionStatus::Active, $provision->fresh()->status);
        $this->assertSame($person->id, $provision->fresh()->user_id);
        $this->assertSame('Persona', $provision->fresh()->name);
    }

    public function test_the_set_password_form_never_makes_a_second_account(): void
    {
        $provision = $this->pending('persona@example.com');

        // The account appears after the invitation was sent.
        MemberUser::create(['name' => 'Persona', 'email' => 'persona@example.com']);

        $link = $this->link($provision);

        $this->post($link, ['name' => 'Persona', 'password' => 'Secret-password-1', 'password_confirmation' => 'Secret-password-1'])
            ->assertRedirect($link);

        $this->assertGuest();
        $this->assertSame(1, MemberUser::query()->where('email', 'persona@example.com')->count());
        $this->assertTrue($provision->fresh()->isPending());
    }

    public function test_only_the_invited_account_can_accept(): void
    {
        $provision = $this->pending('persona@example.com');
        MemberUser::create(['name' => 'Persona', 'email' => 'persona@example.com']);
        $intruder = MemberUser::create(['name' => 'Other', 'email' => 'other@example.com']);

        $link = $this->link($provision);

        $this->actingAs($intruder)->post($link)->assertRedirect($link);

        $this->assertFalse($intruder->fresh()->hasRole('editor'));
        $this->assertTrue($provision->fresh()->isPending());
    }

    public function test_the_page_asks_an_existing_account_to_sign_in_and_comes_back(): void
    {
        Route::get('login', fn () => 'login')->name('login');
        Route::post('logout', fn () => 'logout')->name('logout');

        $provision = $this->pending('persona@example.com');
        $person    = MemberUser::create(['name' => 'Persona', 'email' => 'persona@example.com']);
        $link      = $this->link($provision);

        $guest = $this->page($link);
        $this->assertTrue($guest['existingAccount']);
        $this->assertFalse($guest['signedIn']);
        $this->assertNull($guest['signedInAs']);
        $this->assertSame(route('login'), $guest['loginUrl']);
        $this->assertSame($link, session('url.intended'));

        $other = MemberUser::create(['name' => 'Other', 'email' => 'other@example.com']);
        $this->assertSame('other@example.com', $this->actingAs($other)->page($link)['signedInAs']);

        $own = $this->actingAs($person)->page($link);
        $this->assertTrue($own['signedIn']);
        $this->assertNull($own['signedInAs']);

        // A brand-new member sees the set-password form as before.
        $fresh = $this->page($this->link($this->pending('new@example.com')));
        $this->assertFalse($fresh['existingAccount']);
        $this->assertNull($fresh['loginUrl']);
    }

    public function test_accepting_does_not_land_back_on_the_used_link(): void
    {
        $provision = $this->pending('persona@example.com');
        $person    = MemberUser::create(['name' => 'Persona', 'email' => 'persona@example.com']);
        $link      = $this->link($provision);

        $this->actingAs($person)
            ->withSession(['url.intended' => $link])
            ->post($link)
            ->assertRedirect('/');
    }

    public function test_attach_adds_an_existing_account_at_once_and_tells_them(): void
    {
        Notification::fake();
        Event::fake([MemberActivated::class]);
        config()->set('kinetix.membership.existing_users', 'attach');

        $person = MemberUser::create(['name' => 'Persona', 'email' => 'persona@example.com']);

        $this->actingAs($this->manager())
            ->postJson('/_kinetix/members', ['email' => 'persona@example.com', 'role' => 'viewer'])
            ->assertCreated()
            ->assertJsonPath('status', 'active')
            ->assertJsonMissingPath('credential');

        $this->assertTrue($person->fresh()->hasRole('viewer'));
        $this->assertSame($person->id, MemberProvision::query()->firstOrFail()->user_id);

        Notification::assertSentOnDemand(
            MemberActivationNotification::class,
            fn (MemberActivationNotification $notification): bool => $notification->kind === MemberNotificationKind::Added,
        );
        Event::assertDispatched(MemberActivated::class, fn (MemberActivated $event): bool => $event->user->is($person) && $event->direct);
    }

    public function test_reject_refuses_an_existing_account(): void
    {
        Notification::fake();
        config()->set('kinetix.membership.existing_users', 'reject');
        MemberUser::create(['name' => 'Persona', 'email' => 'persona@example.com']);

        $manager = $this->manager();

        $this->actingAs($manager)
            ->postJson('/_kinetix/members', ['email' => 'persona@example.com', 'role' => 'editor'])
            ->assertStatus(422)
            ->assertJsonPath('message', __('kinetix.members_existing_account'));

        $this->assertSame(0, MemberProvision::query()->count());

        // Someone without an account is invited as before.
        $this->actingAs($manager)
            ->postJson('/_kinetix/members', ['email' => 'new@example.com', 'role' => 'editor'])
            ->assertCreated();
    }

    public function test_direct_provisioning_never_gives_an_existing_account_a_password(): void
    {
        Notification::fake();
        config()->set('kinetix.credentials.enabled', true);
        config()->set('kinetix.membership.provisioning', 'direct');
        config()->set('kinetix.membership.delivery', 'manual');

        $person = MemberUser::create(['name' => 'Persona', 'email' => 'persona@example.com', 'password' => Hash::make('their-own-password')]);
        $hash   = $person->password;

        $this->actingAs($this->manager())
            ->postJson('/_kinetix/members', ['email' => 'persona@example.com', 'role' => 'editor'])
            ->assertCreated()
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('credential.type', 'link');

        $this->assertSame($hash, $person->fresh()->password);
        $this->assertFalse($person->fresh()->hasRole('editor'));
        $this->assertNull(MemberProvision::query()->firstOrFail()->user_id);
    }

    public function test_a_link_opened_from_the_mailbox_verifies_the_email(): void
    {
        config()->set('kinetix.membership.user_model', VerifyingMemberUser::class);
        config()->set('auth.providers.users.model', VerifyingMemberUser::class);
        Event::fake([Verified::class]);

        $mailed = $this->pending('mailed@example.com');
        $this->post($this->link($mailed, ['via' => 'mail']), $this->password())->assertRedirect();

        $this->assertNotNull(VerifyingMemberUser::query()->where('email', 'mailed@example.com')->value('email_verified_at'));
        Event::assertDispatched(Verified::class);

        auth()->logout();

        // A link handed to an admin proves nothing about the mailbox.
        $handed = $this->pending('handed@example.com');
        $this->post($this->link($handed), $this->password())->assertRedirect();

        $this->assertNull(VerifyingMemberUser::query()->where('email', 'handed@example.com')->value('email_verified_at'));
    }

    public function test_the_mailbox_mark_cannot_be_added_to_a_handed_link(): void
    {
        $provision = $this->pending('handed@example.com');

        $this->post($this->link($provision).'&via=mail', $this->password())->assertForbidden();

        $this->assertSame(0, MemberUser::query()->where('email', 'handed@example.com')->count());
    }

    public function test_an_existing_account_accepting_from_its_mailbox_is_verified(): void
    {
        config()->set('kinetix.membership.user_model', VerifyingMemberUser::class);
        config()->set('auth.providers.users.model', VerifyingMemberUser::class);

        $provision = $this->pending('persona@example.com');
        $person    = VerifyingMemberUser::create(['name' => 'Persona', 'email' => 'persona@example.com']);

        $this->actingAs($person)->post($this->link($provision, ['via' => 'mail']))->assertRedirect();

        $this->assertNotNull($person->fresh()->email_verified_at);
    }

    private function pending(string $email): MemberProvision
    {
        return MemberProvision::create([
            'email'      => $email,
            'role'       => 'editor',
            'status'     => MemberProvisionStatus::Pending,
            'expires_at' => now()->addDay(),
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function password(): array
    {
        return ['name' => 'Someone', 'password' => 'Secret-password-1', 'password_confirmation' => 'Secret-password-1'];
    }

    /**
     * @return array<string, mixed>
     */
    private function page(string $link): array
    {
        return (array) $this->withHeader('X-Inertia', 'true')
            ->withHeader('X-Inertia-Version', '1')
            ->get($link)
            ->assertOk()
            ->json('props');
    }

    public function test_a_removed_member_can_be_invited_again_without_teams(): void
    {
        Notification::fake();

        $person = MemberUser::create(['name' => 'Persona', 'email' => 'persona@example.com']);
        $person->assignRole('editor');

        $provision = MemberProvision::create([
            'email'        => 'persona@example.com',
            'role'         => 'editor',
            'status'       => MemberProvisionStatus::Active,
            'user_id'      => $person->id,
            'activated_at' => now(),
        ]);

        $manager = $this->manager();

        $this->actingAs($manager)
            ->deleteJson("/_kinetix/members/{$provision->id}")
            ->assertOk();

        $this->assertFalse($person->fresh()->hasRole('editor'));

        $this->actingAs($manager)
            ->postJson('/_kinetix/members', ['email' => 'persona@example.com', 'role' => 'viewer'])
            ->assertCreated()
            ->assertJsonPath('status', 'pending');

        $this->assertSame(1, MemberProvision::query()->count());
        $this->assertNull($provision->fresh()->user_id);

        $this->actingAs($person)
            ->post($this->link($provision))
            ->assertRedirect('/');

        $this->assertTrue($person->fresh()->hasRole('viewer'));
        $this->assertSame(MemberProvisionStatus::Active, $provision->fresh()->status);
        $this->assertSame(1, MemberUser::query()->where('email', 'persona@example.com')->count());
    }
}

class VerifyingMemberUser extends MemberUser implements MustVerifyEmail {}
