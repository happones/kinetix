<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\ConnectedAccounts\ConnectedAccount;
use Happones\Kinetix\ConnectedAccounts\KinetixConnectedAccounts;
use Happones\Kinetix\Flash\KinetixFlash;
use Happones\Kinetix\Tests\TestCase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\SocialiteServiceProvider;
use Mockery;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use Spatie\Permission\PermissionServiceProvider;

class SocialUser extends Authenticatable
{
    protected $table = 'users';

    public $timestamps = false;

    protected $guarded = [];

    protected $hidden = ['password'];
}

/**
 * A minimal Socialite user stub.
 */
class FakeSocialUser implements SocialiteUser
{
    public ?string $token = 'access-token';

    public ?string $refreshToken = 'refresh-token';

    public ?int $expiresIn = 3600;

    /**
     * The raw provider payload, like Socialite's AbstractUser::$user.
     *
     * @var array<string, mixed>
     */
    public array $user = [];

    public function __construct(
        private string $id = 'gh-1',
        private ?string $email = 'ada@example.com',
        private ?string $name = 'Ada Lovelace',
        private ?string $nickname = 'ada',
    ) {}

    public function getId()
    {
        return $this->id;
    }

    public function getNickname()
    {
        return $this->nickname;
    }

    public function getName()
    {
        return $this->name;
    }

    public function getEmail()
    {
        return $this->email;
    }

    public function getAvatar()
    {
        return 'https://example.com/avatar.png';
    }
}

class ConnectedAccountsTest extends TestCase
{
    /**
     * @param  Application              $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return array_merge(parent::getPackageProviders($app), [
            SocialiteServiceProvider::class,
            PermissionServiceProvider::class,
        ]);
    }

    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('kinetix.connected_accounts.enabled', true);
        $app['config']->set('kinetix.connected_accounts.login_enabled', true);
        $app['config']->set('kinetix.connected_accounts.providers', [
            'github'  => ['label' => 'GitHub', 'icon' => 'github', 'color' => '#181717'],
            'google'  => ['label' => 'Google', 'icon' => 'google', 'color' => '#4285F4'],
            'discord' => ['label' => 'Discord', 'icon' => 'discord', 'color' => '#5865F2'],
        ]);
        $app['config']->set('auth.providers.users.model', SocialUser::class);
        // A real session, as in an app's `web` group: the start of a link
        // keeps the page to return to, and the outcome is a flashed toast.
        $app['config']->set('kinetix.middleware', ['web']);
        $app['config']->set('session.driver', 'array');
    }

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->text('two_factor_secret')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->rememberToken();
        });

        Schema::create('kinetix_connected_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('provider');
            $table->string('provider_id');
            $table->string('nickname')->nullable();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->text('avatar')->nullable();
            $table->text('token')->nullable();
            $table->text('refresh_token')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->unique(['provider', 'provider_id']);
            $table->unique(['user_id', 'provider']);
        });
    }

    protected function tearDown(): void
    {
        KinetixConnectedAccounts::flush();
        SocialLoginCallbacks::$verifiedCalls  = [];
        SocialLoginCallbacks::$challengeCalls = [];
        Mockery::close();

        parent::tearDown();
    }

    private function fakeProvider(FakeSocialUser $user): void
    {
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('redirectUrl')->andReturnSelf();
        $provider->shouldReceive('user')->andReturn($user);

        Socialite::shouldReceive('driver')->andReturn($provider);
    }

    public function test_link_callback_attaches_the_provider_to_the_user(): void
    {
        $user = SocialUser::create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => Hash::make('secret')]);
        $this->fakeProvider(new FakeSocialUser);

        $this->actingAs($user)
            ->get('/_kinetix/connected-accounts/callback/github')
            ->assertRedirect();

        $this->assertDatabaseHas('kinetix_connected_accounts', [
            'user_id'     => $user->id,
            'provider'    => 'github',
            'provider_id' => 'gh-1',
            'email'       => 'ada@example.com',
        ]);
    }

    /**
     * A provider round-trip: the start hands out a redirect, the callback a user.
     */
    private function fakeRoundTrip(?FakeSocialUser $user = null): void
    {
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('redirectUrl')->andReturnSelf();
        $provider->shouldReceive('redirect')->andReturn(new RedirectResponse('https://accounts.example/o/oauth'));
        $provider->shouldReceive('user')->andReturn($user ?? new FakeSocialUser);

        Socialite::shouldReceive('driver')->andReturn($provider);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function linkToast(): ?array
    {
        return KinetixFlash::flashed()['toasts'][0] ?? null;
    }

    public function test_a_link_tells_the_user_it_worked_in_a_kinetix_toast(): void
    {
        $user = SocialUser::create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => Hash::make('secret')]);
        $this->fakeProvider(new FakeSocialUser);

        $this->actingAs($user)
            ->get('/_kinetix/connected-accounts/callback/github')
            // Kept for apps that already read it.
            ->assertSessionHas('status', __('kinetix.connected_account_linked'));

        $this->assertSame('success', $this->linkToast()['type'] ?? null);
        $this->assertSame(__('kinetix.connected_account_linked'), $this->linkToast()['message'] ?? null);
    }

    public function test_an_identity_of_another_user_is_reported_in_an_error_toast(): void
    {
        $other = SocialUser::create(['name' => 'Bob', 'email' => 'bob@example.com', 'password' => Hash::make('secret')]);
        ConnectedAccount::create(['user_id' => $other->id, 'provider' => 'github', 'provider_id' => 'gh-1']);
        $user = SocialUser::create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => Hash::make('secret')]);
        $this->fakeProvider(new FakeSocialUser);

        $this->actingAs($user)
            ->get('/_kinetix/connected-accounts/callback/github')
            ->assertSessionHas('error', __('kinetix.connected_account_taken'));

        $this->assertSame('error', $this->linkToast()['type'] ?? null);
        $this->assertSame(__('kinetix.connected_account_taken'), $this->linkToast()['message'] ?? null);
    }

    public function test_a_failed_provider_round_trip_is_reported_in_an_error_toast(): void
    {
        $user     = SocialUser::create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => Hash::make('secret')]);
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('redirectUrl')->andReturnSelf();
        $provider->shouldReceive('user')->andThrow(new \RuntimeException('invalid state'));
        Socialite::shouldReceive('driver')->andReturn($provider);

        $this->actingAs($user)->get('/_kinetix/connected-accounts/callback/github')->assertRedirect('/');

        $this->assertSame('error', $this->linkToast()['type'] ?? null);
        $this->assertSame(__('kinetix.connected_account_failed'), $this->linkToast()['message'] ?? null);
        $this->assertDatabaseCount('kinetix_connected_accounts', 0);
    }

    public function test_the_callback_returns_to_the_page_the_link_started_from(): void
    {
        $user = SocialUser::create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => Hash::make('secret')]);
        $this->fakeRoundTrip();

        $this->actingAs($user)
            ->get('/_kinetix/connected-accounts/redirect/github', ['Referer' => 'http://localhost/settings/connections?tab=accounts'])
            ->assertRedirect('https://accounts.example/o/oauth');

        $this->get('/_kinetix/connected-accounts/callback/github')
            ->assertRedirect('http://localhost/settings/connections?tab=accounts');

        // Read once: a later callback without a start falls back to the config.
        $this->get('/_kinetix/connected-accounts/callback/github')->assertRedirect('/');
    }

    public function test_a_referer_from_another_site_is_never_a_return_url(): void
    {
        $user = SocialUser::create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => Hash::make('secret')]);
        $this->fakeRoundTrip();

        $this->actingAs($user)
            ->get('/_kinetix/connected-accounts/redirect/github', ['Referer' => 'https://evil.example/phish'])
            ->assertRedirect('https://accounts.example/o/oauth');

        $this->get('/_kinetix/connected-accounts/callback/github')->assertRedirect('/');
    }

    public function test_a_start_without_a_usable_referer_forgets_an_older_return_url(): void
    {
        $user = SocialUser::create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => Hash::make('secret')]);
        $this->fakeRoundTrip();

        $this->actingAs($user)->get('/_kinetix/connected-accounts/redirect/github', ['Referer' => 'http://localhost/settings']);
        $this->get('/_kinetix/connected-accounts/redirect/github', ['Referer' => 'https://evil.example/phish']);

        $this->get('/_kinetix/connected-accounts/callback/github')->assertRedirect('/');
    }

    public function test_without_a_start_page_a_callable_redirect_decides_per_user(): void
    {
        config()->set('kinetix.connected_accounts.redirect', [SocialLoginCallbacks::class, 'returnUrl']);
        $user = SocialUser::create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => Hash::make('secret')]);
        $this->fakeProvider(new FakeSocialUser);

        $this->actingAs($user)
            ->get('/_kinetix/connected-accounts/callback/github')
            ->assertRedirect("http://localhost/users/{$user->id}/accounts/github");
    }

    public function test_link_rejects_an_identity_owned_by_another_user(): void
    {
        $other = SocialUser::create(['name' => 'Bob', 'email' => 'bob@example.com', 'password' => Hash::make('secret')]);
        ConnectedAccount::create(['user_id' => $other->id, 'provider' => 'github', 'provider_id' => 'gh-1']);

        $user = SocialUser::create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => Hash::make('secret')]);
        $this->fakeProvider(new FakeSocialUser);

        $this->actingAs($user)->get('/_kinetix/connected-accounts/callback/github');

        // The identity stays with the original owner.
        $this->assertDatabaseMissing('kinetix_connected_accounts', [
            'user_id'  => $user->id,
            'provider' => 'github',
        ]);
    }

    public function test_index_returns_accounts_providers_and_password_state(): void
    {
        $user = SocialUser::create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => Hash::make('secret')]);
        ConnectedAccount::create(['user_id' => $user->id, 'provider' => 'github', 'provider_id' => 'gh-1', 'email' => 'ada@example.com']);

        $response = $this->actingAs($user)->getJson('/_kinetix/connected-accounts');

        $response->assertOk()
            ->assertJsonPath('hasPassword', true)
            ->assertJsonPath('providers.0.key', 'github')
            ->assertJsonPath('providers.0.linked', true)
            ->assertJsonPath('accounts.0.provider', 'github');
    }

    public function test_unlink_removes_the_account(): void
    {
        $user    = SocialUser::create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => Hash::make('secret')]);
        $account = ConnectedAccount::create(['user_id' => $user->id, 'provider' => 'github', 'provider_id' => 'gh-1']);

        $this->actingAs($user)
            ->deleteJson("/_kinetix/connected-accounts/{$account->id}")
            ->assertOk();

        $this->assertDatabaseMissing('kinetix_connected_accounts', ['id' => $account->id]);
    }

    public function test_unlink_is_blocked_for_the_last_method_without_a_password(): void
    {
        $user    = SocialUser::create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => null]);
        $account = ConnectedAccount::create(['user_id' => $user->id, 'provider' => 'github', 'provider_id' => 'gh-1']);

        $this->actingAs($user)
            ->deleteJson("/_kinetix/connected-accounts/{$account->id}")
            ->assertStatus(422);

        $this->assertDatabaseHas('kinetix_connected_accounts', ['id' => $account->id]);
    }

    public function test_social_only_user_can_set_a_password_without_the_current_one(): void
    {
        $user = SocialUser::create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => null]);

        $this->actingAs($user)
            ->postJson('/_kinetix/connected-accounts/password', [
                'password'              => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])
            ->assertOk()
            ->assertJsonPath('hasPassword', true);

        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
    }

    public function test_unknown_provider_is_rejected(): void
    {
        $user = SocialUser::create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => Hash::make('secret')]);

        $this->actingAs($user)
            ->get('/_kinetix/connected-accounts/callback/gitlab')
            ->assertNotFound();
    }

    public function test_guest_login_flow_creates_links_and_authenticates(): void
    {
        $this->fakeProvider(new FakeSocialUser(id: 'gh-9', email: 'grace@example.com', name: 'Grace Hopper'));

        $this->get('/_kinetix/connected-accounts/login/callback/github')->assertRedirect();

        $this->assertDatabaseHas('users', ['email' => 'grace@example.com']);
        $this->assertDatabaseHas('kinetix_connected_accounts', ['provider' => 'github', 'provider_id' => 'gh-9']);
        $this->assertAuthenticated();

        // The social-created user has no usable password yet.
        $created = SocialUser::where('email', 'grace@example.com')->first();
        $this->assertNull($created->password);
    }

    public function test_login_by_an_unverified_email_does_not_take_over_the_existing_account(): void
    {
        $victim = SocialUser::create(['name' => 'Victim', 'email' => 'victim@example.com', 'password' => Hash::make('secret')]);
        $this->fakeProvider(new FakeSocialUser(id: 'dc-1', email: 'victim@example.com'));

        $this->get('/_kinetix/connected-accounts/login/callback/discord')
            ->assertRedirect('/login')
            ->assertSessionHas('error', __('kinetix.connected_account_sign_in_to_link', ['provider' => 'Discord']));

        $this->assertGuest();
        $this->assertDatabaseMissing('kinetix_connected_accounts', ['user_id' => $victim->id]);
    }

    public function test_link_by_email_never_refuses_even_a_trusted_provider(): void
    {
        config()->set('kinetix.connected_accounts.link_by_email', 'never');
        SocialUser::create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => Hash::make('secret')]);
        $this->fakeProvider(new FakeSocialUser);

        $this->get('/_kinetix/connected-accounts/login/callback/github')->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_login_by_a_verified_email_claim_links_and_signs_in(): void
    {
        $user             = SocialUser::create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => Hash::make('secret')]);
        $socialUser       = new FakeSocialUser(id: 'go-1');
        $socialUser->user = ['email_verified' => true];
        $this->fakeProvider($socialUser);

        $this->get('/_kinetix/connected-accounts/login/callback/google')->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('kinetix_connected_accounts', ['user_id' => $user->id, 'provider' => 'google', 'provider_id' => 'go-1']);
    }

    public function test_a_trusted_email_provider_links_by_email(): void
    {
        $user = SocialUser::create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => Hash::make('secret')]);
        $this->fakeProvider(new FakeSocialUser);

        $this->get('/_kinetix/connected-accounts/login/callback/github')->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
    }

    public function test_the_email_verified_callback_can_vouch_for_an_email(): void
    {
        config()->set('kinetix.connected_accounts.email_verified', [SocialLoginCallbacks::class, 'verified']);
        $user = SocialUser::create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => Hash::make('secret')]);
        $this->fakeProvider(new FakeSocialUser(id: 'dc-1'));

        $this->get('/_kinetix/connected-accounts/login/callback/discord')->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
        $this->assertSame([['dc-1', 'discord']], SocialLoginCallbacks::$verifiedCalls);
    }

    public function test_the_email_verified_callback_overrides_the_trusted_providers(): void
    {
        config()->set('kinetix.connected_accounts.email_verified', [SocialLoginCallbacks::class, 'distrust']);
        SocialUser::create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => Hash::make('secret')]);
        $socialUser       = new FakeSocialUser;
        $socialUser->user = ['email_verified' => true];
        $this->fakeProvider($socialUser);

        $this->get('/_kinetix/connected-accounts/login/callback/github')->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_an_unverified_email_never_creates_an_account(): void
    {
        $this->fakeProvider(new FakeSocialUser(id: 'dc-2', email: 'future-victim@example.com'));

        $this->get('/_kinetix/connected-accounts/login/callback/discord')
            ->assertRedirect('/login')
            ->assertSessionHas('error', __('kinetix.connected_account_email_unverified', ['provider' => 'Discord']));

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'future-victim@example.com']);
        $this->assertDatabaseCount('kinetix_connected_accounts', 0);
    }

    public function test_a_verified_email_creates_the_account(): void
    {
        $socialUser       = new FakeSocialUser(id: 'go-2', email: 'grace@example.com');
        $socialUser->user = ['email_verified' => true];
        $this->fakeProvider($socialUser);

        $this->get('/_kinetix/connected-accounts/login/callback/google')->assertRedirect('/');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'grace@example.com']);
    }

    public function test_link_by_email_always_still_creates_from_an_unverified_email(): void
    {
        config()->set('kinetix.connected_accounts.link_by_email', 'always');
        $this->fakeProvider(new FakeSocialUser(id: 'dc-3', email: 'new@example.com'));

        $this->get('/_kinetix/connected-accounts/login/callback/discord')->assertRedirect('/');

        $this->assertDatabaseHas('users', ['email' => 'new@example.com']);
    }

    public function test_an_existing_link_signs_in_its_owner_even_when_the_email_differs(): void
    {
        $owner = SocialUser::create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => Hash::make('secret')]);
        ConnectedAccount::create(['user_id' => $owner->id, 'provider' => 'discord', 'provider_id' => 'dc-7']);
        $this->fakeProvider(new FakeSocialUser(id: 'dc-7', email: 'changed@example.com'));

        $this->get('/_kinetix/connected-accounts/login/callback/discord')->assertRedirect('/');

        $this->assertAuthenticatedAs($owner);
        $this->assertDatabaseMissing('users', ['email' => 'changed@example.com']);
    }

    public function test_link_by_email_always_keeps_the_legacy_behaviour(): void
    {
        config()->set('kinetix.connected_accounts.link_by_email', 'always');
        $user = SocialUser::create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => Hash::make('secret')]);
        $this->fakeProvider(new FakeSocialUser(id: 'dc-1'));

        $this->get('/_kinetix/connected-accounts/login/callback/discord')->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('kinetix_connected_accounts', ['user_id' => $user->id, 'provider' => 'discord']);
    }

    public function test_a_two_factor_user_is_sent_to_the_challenge_instead_of_being_signed_in(): void
    {
        Route::get('/two-factor-challenge', static fn (): string => 'challenge')->name('two-factor.login');
        app('router')->getRoutes()->refreshNameLookups();

        $user = SocialUser::create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => Hash::make('secret'), 'two_factor_secret' => 'encrypted-secret']);
        ConnectedAccount::create(['user_id' => $user->id, 'provider' => 'github', 'provider_id' => 'gh-1']);
        $this->fakeProvider(new FakeSocialUser);

        $this->get('/_kinetix/connected-accounts/login/callback/github')
            ->assertRedirect('/two-factor-challenge')
            ->assertSessionHas('login.id', $user->id)
            ->assertSessionHas('login.remember', true)
            ->assertSessionHas('url.intended', url('/'));

        $this->assertGuest();
    }

    public function test_a_two_factor_user_is_refused_when_no_challenge_route_exists(): void
    {
        $user = SocialUser::create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => Hash::make('secret'), 'two_factor_secret' => 'encrypted-secret']);
        ConnectedAccount::create(['user_id' => $user->id, 'provider' => 'github', 'provider_id' => 'gh-1']);
        $this->fakeProvider(new FakeSocialUser);

        $this->get('/_kinetix/connected-accounts/login/callback/github')
            ->assertRedirect('/login')
            ->assertSessionHas('error', __('kinetix.connected_account_two_factor_required'));

        $this->assertGuest();
    }

    public function test_the_two_factor_challenge_callback_takes_over_the_hand_off(): void
    {
        config()->set('kinetix.connected_accounts.two_factor_challenge', [SocialLoginCallbacks::class, 'challenge']);

        $user = SocialUser::create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => Hash::make('secret')]);
        ConnectedAccount::create(['user_id' => $user->id, 'provider' => 'github', 'provider_id' => 'gh-1']);
        $this->fakeProvider(new FakeSocialUser);

        $this->get('/_kinetix/connected-accounts/login/callback/github')->assertRedirect('/custom-2fa');

        $this->assertGuest();
        $this->assertSame([[$user->id, true]], SocialLoginCallbacks::$challengeCalls);
    }

    /**
     * @param Application $app
     */
    protected function withTeams($app): void
    {
        $app['config']->set('kinetix.teams', true);
    }

    /**
     * @param Application $app
     */
    protected function withTeamsOnSubdomains($app): void
    {
        $app['config']->set('kinetix.teams', true);
        $app['config']->set('kinetix.tenancy.domain', 'example.test');
        $app['config']->set('app.url', 'https://app.example.test');
    }

    /**
     * The URL handed to Socialite while starting a link from `$url`.
     */
    private function linkRedirectUriFrom(string $url): string
    {
        $handed   = null;
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('redirectUrl')->andReturnUsing(function (string $uri) use (&$handed, $provider) {
            $handed = $uri;

            return $provider;
        });
        $provider->shouldReceive('redirect')->andReturn(new RedirectResponse('https://accounts.example/o/oauth'));
        Socialite::shouldReceive('driver')->once()->andReturn($provider);

        $user = SocialUser::create(['name' => 'Ada', 'email' => 'ada'.uniqid().'@example.com', 'password' => Hash::make('secret')]);
        $this->actingAs($user)->get($url)->assertRedirect('https://accounts.example/o/oauth');

        return (string) $handed;
    }

    #[DefineEnvironment('withTeams')]
    public function test_the_link_callback_is_one_url_for_every_team(): void
    {
        $route = Route::getRoutes()->getByName('kinetix.connected-accounts.callback');
        $this->assertNotNull($route);
        $this->assertSame('_kinetix/connected-accounts/callback/{provider}', $route->uri());

        // Starting the link from two teams hands the provider the same URI.
        $this->assertSame(
            'http://localhost/_kinetix/connected-accounts/callback/google',
            $this->linkRedirectUriFrom('/team-a/_kinetix/connected-accounts/redirect/google'),
        );
        $this->assertSame(
            'http://localhost/_kinetix/connected-accounts/callback/google',
            $this->linkRedirectUriFrom('/team-b/_kinetix/connected-accounts/redirect/google'),
        );

        // The rest of the module stays under the team prefix.
        $this->assertSame(
            '{current_team}/_kinetix/connected-accounts/redirect/{provider}',
            Route::getRoutes()->getByName('kinetix.connected-accounts.redirect')?->uri(),
        );
    }

    #[DefineEnvironment('withTeams')]
    public function test_the_team_less_callback_links_the_signed_in_user(): void
    {
        $user = SocialUser::create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => Hash::make('secret')]);
        $this->fakeProvider(new FakeSocialUser);

        $this->actingAs($user)->get('/_kinetix/connected-accounts/callback/github')->assertRedirect('/');

        $this->assertDatabaseHas('kinetix_connected_accounts', ['user_id' => $user->id, 'provider' => 'github']);
    }

    #[DefineEnvironment('withTeams')]
    public function test_the_team_less_callback_still_needs_a_signed_in_user(): void
    {
        $this->fakeProvider(new FakeSocialUser);

        $this->get('/_kinetix/connected-accounts/callback/github');

        $this->assertDatabaseCount('kinetix_connected_accounts', 0);
    }

    #[DefineEnvironment('withTeamsOnSubdomains')]
    public function test_with_teams_on_subdomains_the_callback_returns_to_the_teams_host(): void
    {
        $user = SocialUser::create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => Hash::make('secret')]);
        $this->fakeRoundTrip();

        $this->actingAs($user)
            ->get('http://acme.example.test/_kinetix/connected-accounts/redirect/github', ['Referer' => 'http://acme.example.test/settings/connections'])
            ->assertRedirect('https://accounts.example/o/oauth');

        // The callback runs on the app URL, not on the team's host.
        $this->get('https://app.example.test/_kinetix/connected-accounts/callback/github')
            ->assertRedirect('http://acme.example.test/settings/connections');
        $this->assertSame('success', $this->linkToast()['type'] ?? null);
    }

    #[DefineEnvironment('withTeamsOnSubdomains')]
    public function test_with_teams_on_subdomains_another_teams_host_is_not_a_return_url(): void
    {
        $user = SocialUser::create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => Hash::make('secret')]);
        $this->fakeRoundTrip();

        $this->actingAs($user)
            ->get('http://acme.example.test/_kinetix/connected-accounts/redirect/github', ['Referer' => 'http://globex.example.test/settings/connections'])
            ->assertRedirect('https://accounts.example/o/oauth');

        $this->get('https://app.example.test/_kinetix/connected-accounts/callback/github')
            ->assertRedirect('https://app.example.test');
    }

    #[DefineEnvironment('withTeamsOnSubdomains')]
    public function test_with_teams_on_subdomains_the_link_callback_lives_on_the_app_url(): void
    {
        $this->assertSame(
            'https://app.example.test/_kinetix/connected-accounts/callback/google',
            $this->linkRedirectUriFrom('http://acme.example.test/_kinetix/connected-accounts/redirect/google'),
        );
        $this->assertSame(
            'https://app.example.test/_kinetix/connected-accounts/callback/google',
            $this->linkRedirectUriFrom('http://globex.example.test/_kinetix/connected-accounts/redirect/google'),
        );
    }
}

/**
 * Callable-array config callbacks for the social login tests.
 */
class SocialLoginCallbacks
{
    /**
     * @var list<array{0: string, 1: string}>
     */
    public static array $verifiedCalls = [];

    /**
     * @var list<array{0: int|string, 1: bool}>
     */
    public static array $challengeCalls = [];

    public static function verified(object $socialUser, string $provider): bool
    {
        static::$verifiedCalls[] = [(string) $socialUser->getId(), $provider];

        return true;
    }

    public static function distrust(object $socialUser, string $provider): bool
    {
        return false;
    }

    public static function returnUrl(Authenticatable $user, string $provider): string
    {
        return "/users/{$user->getAuthIdentifier()}/accounts/{$provider}";
    }

    public static function challenge(Authenticatable $user, Request $request, bool $remember): ?RedirectResponse
    {
        static::$challengeCalls[] = [$user->getAuthIdentifier(), $remember];

        return redirect('/custom-2fa');
    }
}
