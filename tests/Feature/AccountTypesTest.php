<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Accessibility\AccessibilityManager;
use Happones\Kinetix\Accessibility\AccessibilityPreference;
use Happones\Kinetix\Announcements\AnnouncementDismissal;
use Happones\Kinetix\Announcements\AnnouncementManager;
use Happones\Kinetix\Announcements\KinetixAnnouncements;
use Happones\Kinetix\ConnectedAccounts\AccountAlreadyLinkedException;
use Happones\Kinetix\ConnectedAccounts\ConnectedAccount;
use Happones\Kinetix\ConnectedAccounts\ConnectedAccountManager;
use Happones\Kinetix\Dismissals\KinetixDismissals;
use Happones\Kinetix\NotificationPreferences\NotificationPreference;
use Happones\Kinetix\Onboarding\KinetixOnboarding;
use Happones\Kinetix\Onboarding\OnboardingManager;
use Happones\Kinetix\Onboarding\OnboardingProgress;
use Happones\Kinetix\SavedViews\SavedView;
use Happones\Kinetix\SavedViews\SavedViewManager;
use Happones\Kinetix\Support\OptionalColumns;
use Happones\Kinetix\Tests\Concerns\CountsKinetixQueries;
use Happones\Kinetix\Tests\TestCase;
use Happones\Kinetix\Tours\KinetixTours;
use Happones\Kinetix\Tours\TourState;
use Happones\Kinetix\Wizards\WizardManager;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AccountUser extends Authenticatable
{
    protected $table = 'account_users';

    public $timestamps = false;

    protected $guarded = [];
}

/** A second model that signs in, on its own guard, whose ids overlap. */
class AccountClient extends Authenticatable
{
    protected $table = 'account_clients';

    public $timestamps = false;

    protected $guarded = [];
}

/** What a provider says about the person: only what linking reads. */
class AccountIdentity
{
    public string $token = 'token';

    public function __construct(private readonly string $id, private readonly ?string $email = null) {}

    public function getId(): string
    {
        return $this->id;
    }

    public function getNickname(): ?string
    {
        return null;
    }

    public function getName(): ?string
    {
        return 'Ada';
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function getAvatar(): ?string
    {
        return null;
    }
}

/**
 * An app where two models sign in: a `Client` #1 and a `User` #1 are two
 * people, and nothing kept per person may cross from one to the other.
 */
class AccountTypesTest extends TestCase
{
    use CountsKinetixQueries;

    private const CREATE = [
        '000006_create_kinetix_onboarding_table',
        '000007_create_kinetix_wizard_completions_table',
        '000008_create_kinetix_accessibility_table',
        '000009_create_kinetix_connected_accounts_table',
        '000013_create_kinetix_saved_views_table',
        '000014_create_kinetix_announcements_table',
        '000025_add_team_id_to_kinetix_announcements_table',
        '000028_add_team_id_to_kinetix_announcement_views_table',
        '000029_create_kinetix_announcement_dismissals_table',
        '000031_add_expires_at_to_kinetix_announcements_table',
        '000023_create_kinetix_tour_state_table',
        '000036_create_kinetix_dismissals_table',
    ];

    private const TYPES = [
        '000062_add_user_type_to_kinetix_accessibility_table',
        '000063_add_user_type_to_kinetix_announcement_reads_tables',
        '000064_add_user_type_to_kinetix_tour_state_table',
        '000065_add_user_type_to_kinetix_onboarding_table',
        '000066_add_user_type_to_kinetix_dismissals_table',
        '000067_add_user_type_to_kinetix_wizard_completions_table',
        '000068_add_user_type_to_kinetix_saved_views_table',
        '000069_add_user_type_to_kinetix_connected_accounts_table',
    ];

    /** The unique keys of each table, without the type and with it. */
    private const UNIQUES = [
        'kinetix_accessibility'           => [['user_id']],
        'kinetix_announcement_views'      => [['user_id', 'team_id']],
        'kinetix_announcement_dismissals' => [['user_id', 'announcement_id']],
        'kinetix_tour_state'              => [['user_id', 'tour_id']],
        'kinetix_onboarding'              => [['user_id', 'team_id']],
        'kinetix_dismissals'              => [['user_id', 'key']],
        'kinetix_wizard_completions'      => [['user_id', 'team_id', 'slug']],
        'kinetix_saved_views'             => [],
        'kinetix_connected_accounts'      => [['provider', 'provider_id'], ['user_id', 'provider']],
    ];

    private AccountUser $user;

    private AccountClient $client;

    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $config = $app['config'];
        $config->set('auth.providers.users.model', AccountUser::class);
        $config->set('auth.providers.clients', ['driver' => 'eloquent', 'model' => AccountClient::class]);
        $config->set('auth.guards.client', ['driver' => 'session', 'provider' => 'clients']);

        foreach (['accessibility', 'announcements', 'tours', 'onboarding', 'dismissals', 'wizards', 'saved_views', 'connected_accounts'] as $module) {
            $config->set("kinetix.{$module}.enabled", true);
        }

        $config->set('kinetix.tours.driver', 'database');
    }

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['account_users', 'account_clients'] as $table) {
            Schema::create($table, function (Blueprint $blueprint): void {
                $blueprint->increments('id');
                $blueprint->string('email')->nullable();
                $blueprint->string('password')->nullable();
            });
        }

        $this->migrate(self::CREATE);

        $this->user   = AccountUser::create(['email' => 'ada@example.com', 'password' => 'x']);
        $this->client = AccountClient::create(['email' => 'grace@example.com', 'password' => 'x']);

        $this->assertSame($this->user->getKey(), $this->client->getKey());
    }

    /**
     * @param list<string> $names
     */
    private function migrate(array $names, string $direction = 'up'): void
    {
        foreach ($names as $name) {
            (require __DIR__."/../../database/migrations/2026_01_01_{$name}.php")->{$direction}();
        }

        OptionalColumns::flush();
    }

    /**
     * Sign the client in on its guard, as `auth:client` does: from there on
     * it is the request's default guard.
     */
    private function onClientGuard(): void
    {
        $this->actingAs($this->client, 'client');

        $this->assertSame('client', config('auth.defaults.guard'));
    }

    public function test_accessibility_preferences_are_not_shared(): void
    {
        $this->migrate(self::TYPES);
        $manager = app(AccessibilityManager::class);

        $manager->update($this->user, ['textSize' => 'x-large']);
        $this->assertSame('normal', $manager->for($this->client)->textSize);

        $manager->update($this->client, ['textSize' => 'large']);
        $this->assertSame('x-large', $manager->for($this->user)->textSize);
        $this->assertSame('large', $manager->for($this->client)->textSize);

        $manager->update($this->client, ['textSize' => 'normal']);
        $this->assertSame(2, AccessibilityPreference::query()->count());
    }

    public function test_announcements_read_or_closed_by_one_stay_new_for_the_other(): void
    {
        $this->migrate(self::TYPES);
        $manager = app(AnnouncementManager::class);
        $entry   = KinetixAnnouncements::publish('Maintenance', 'Tonight.');
        $this->travel(1)->minutes();

        // Asked first, so a memo keyed by the id alone would answer for both.
        $this->assertSame(1, $manager->unreadCount($this->client));

        $manager->markSeen($this->user);
        $manager->dismiss($this->user, $entry);

        $this->assertSame(0, $manager->unreadCount($this->user));
        $this->assertSame([], $manager->banner($this->user));
        $this->assertSame(1, $manager->unreadCount($this->client));
        $this->assertCount(1, $manager->banner($this->client));

        $manager->dismiss($this->client, $entry);
        $manager->dismiss($this->client, $entry);
        $this->assertSame([], $manager->banner($this->client));
        $this->assertSame(2, AnnouncementDismissal::query()->count());
    }

    public function test_a_tour_seen_by_one_still_starts_for_the_other(): void
    {
        $this->migrate(self::TYPES);
        KinetixTours::tour('welcome');

        $this->actingAs($this->user)->postJson('/_kinetix/tours/welcome/seen')->assertOk();
        $this->assertSame(['welcome'], TourState::seenBy($this->user));
        $this->assertSame([], TourState::seenBy($this->client));

        $this->onClientGuard();
        $this->postJson('/_kinetix/tours/welcome/seen')->assertOk();
        $this->deleteJson('/_kinetix/tours/welcome/seen')->assertOk();

        $this->assertSame(['welcome'], TourState::seenBy($this->user));
        $this->assertSame([], TourState::seenBy($this->client));
    }

    public function test_onboarding_progress_is_not_shared(): void
    {
        $this->migrate(self::TYPES);
        KinetixOnboarding::step('profile', 'Profile');
        $manager = app(OnboardingManager::class);

        $manager->complete($this->user, 'profile');
        $manager->dismiss($this->user);

        $this->assertTrue($manager->for($this->user)->complete);
        $this->assertFalse($manager->for($this->client)->complete);
        $this->assertFalse($manager->for($this->client)->dismissed);

        $manager->complete($this->client, 'profile');
        $manager->uncomplete($this->client, 'profile');
        $this->assertTrue($manager->for($this->user)->complete);
        $this->assertSame(2, OnboardingProgress::query()->count());
    }

    public function test_closed_alerts_are_not_shared(): void
    {
        $this->migrate(self::TYPES);

        KinetixDismissals::dismiss($this->user, 'beta');

        $this->assertTrue(KinetixDismissals::has($this->user, 'beta'));
        $this->assertFalse(KinetixDismissals::has($this->client, 'beta'));
        $this->assertSame([], KinetixDismissals::keysFor($this->client));

        KinetixDismissals::dismiss($this->client, 'beta');
        KinetixDismissals::restore($this->client, 'beta');
        $this->assertSame(['beta'], KinetixDismissals::keysFor($this->user));
    }

    public function test_a_wizard_completed_by_one_still_gates_the_other(): void
    {
        $this->migrate(self::TYPES);
        $manager = app(WizardManager::class);

        $manager->complete($this->user, 'setup');
        $this->assertTrue($manager->hasCompleted($this->user, 'setup'));
        $this->assertFalse($manager->hasCompleted($this->client, 'setup'));

        $manager->complete($this->client, 'setup');
        $manager->reset($this->client, 'setup');
        $this->assertFalse($manager->hasCompleted($this->client, 'setup'));
        $this->assertTrue($manager->hasCompleted($this->user, 'setup'));
    }

    public function test_saved_views_are_not_listed_changed_or_unset_by_the_other(): void
    {
        $this->migrate(self::TYPES);
        $manager = app(SavedViewManager::class);

        $view = $manager->create($this->user, 'orders', 'Mine', [], isDefault: true);

        $this->assertSame([], $manager->for($this->client, 'orders'));
        $this->assertNull($manager->ownedBy($this->client, $view->getKey()));

        $manager->create($this->client, 'orders', 'Theirs', [], isDefault: true);
        $this->assertTrue($view->refresh()->is_default);
        $this->assertCount(1, $manager->for($this->user, 'orders'));

        $this->onClientGuard();
        $this->deleteJson("/_kinetix/saved-views/{$view->getKey()}")->assertNotFound();
        $this->assertNotNull(SavedView::query()->find($view->getKey()));
    }

    /**
     * The client's link was keyed by its id alone, and signing in looked that
     * id up among the users: whoever owned the client's Google account
     * entered as the user with the same number.
     */
    public function test_an_identity_linked_by_a_client_never_signs_in_as_a_user(): void
    {
        $this->migrate(self::TYPES);
        $manager  = app(ConnectedAccountManager::class);
        $identity = new AccountIdentity('g-1');

        $manager->link($this->client, 'google', $identity);

        $this->assertNull($manager->linkedUser('google', $identity));
        $this->assertNull($manager->resolveLoginUser('google', $identity));
        $this->assertSame([], $manager->for($this->user));

        $this->onClientGuard();
        $this->assertTrue($this->client->is($manager->linkedUser('google', $identity)));
    }

    public function test_one_identity_links_once_per_account_model(): void
    {
        $this->migrate(self::TYPES);
        $manager  = app(ConnectedAccountManager::class);
        $identity = new AccountIdentity('g-1');

        $manager->link($this->client, 'google', $identity);
        $manager->link($this->user, 'google', $identity);
        $manager->link($this->user, 'google', $identity);

        $this->assertSame(2, ConnectedAccount::query()->count());
        $this->assertTrue($this->user->is($manager->linkedUser('google', $identity)));

        $mine = ConnectedAccount::ownedBy($this->user)->sole();
        $manager->unlink($this->client, $mine->getKey());
        $this->assertModelExists($mine);

        $this->expectException(AccountAlreadyLinkedException::class);
        $manager->link(AccountUser::create(['password' => 'x']), 'google', $identity);
    }

    /**
     * On `auth:client` the client is the default guard's model. It used to
     * pass for the app's default user model there, and took the rows of the
     * user with its id.
     */
    public function test_rows_from_before_stay_with_the_user_on_the_clients_guard_too(): void
    {
        KinetixDismissals::dismiss($this->user, 'beta');
        app(AccessibilityManager::class)->update($this->user, ['textSize' => 'large']);
        app(ConnectedAccountManager::class)->link($this->user, 'google', new AccountIdentity('g-1'));
        $this->migrate(self::TYPES);
        $this->onClientGuard();

        $this->assertSame([], KinetixDismissals::keysFor($this->client));
        $this->assertSame('normal', app(AccessibilityManager::class)->for($this->client)->textSize);
        $this->assertSame(0, ConnectedAccount::ownedBy($this->client)->count());
        $this->assertNull(app(ConnectedAccountManager::class)->linkedUser('google', new AccountIdentity('g-1')));

        $this->assertSame(['beta'], KinetixDismissals::keysFor($this->user));
        $this->assertSame(1, ConnectedAccount::ownedBy($this->user)->count());

        // The user's next change claims the row instead of adding one.
        app(AccessibilityManager::class)->update($this->user, ['textSize' => 'x-large']);
        $this->assertSame($this->user->getMorphClass(), AccessibilityPreference::query()->sole()->user_type);
    }

    public function test_notification_choices_from_before_stay_with_the_user_on_the_clients_guard(): void
    {
        $this->migrate([
            '000012_create_kinetix_notification_preferences_table',
            '000039_add_notifiable_type_to_kinetix_notification_preferences_table',
        ]);
        DB::table('kinetix_notification_preferences')->insert(['user_id' => $this->user->getKey(), 'preferences' => '{}']);
        $this->onClientGuard();

        $this->assertSame(0, NotificationPreference::ownedBy($this->client)->count());
        $this->assertSame(1, NotificationPreference::ownedBy($this->user)->count());
    }

    /**
     * An app that updates and hasn't migrated keeps working as it did.
     */
    public function test_without_the_column_rows_are_matched_by_key(): void
    {
        KinetixOnboarding::step('profile', 'Profile');
        KinetixTours::tour('welcome');
        $entry = KinetixAnnouncements::publish('Maintenance', 'Tonight.');
        $this->travel(1)->minutes();

        app(AnnouncementManager::class)->markSeen($this->user);
        app(AnnouncementManager::class)->dismiss($this->user, $entry);
        app(OnboardingManager::class)->complete($this->user, 'profile');
        app(WizardManager::class)->complete($this->user, 'setup');
        app(SavedViewManager::class)->create($this->user, 'orders', 'Mine', []);
        app(ConnectedAccountManager::class)->link($this->user, 'google', new AccountIdentity('g-1'));
        TourState::markSeen($this->user, 'welcome');
        KinetixDismissals::dismiss($this->user, 'beta');

        $this->assertSame(0, app(AnnouncementManager::class)->unreadCount($this->user));
        $this->assertSame([], app(AnnouncementManager::class)->banner($this->user));
        $this->assertTrue(app(OnboardingManager::class)->for($this->user)->complete);
        $this->assertTrue(app(WizardManager::class)->hasCompleted($this->user, 'setup'));
        $this->assertCount(1, app(SavedViewManager::class)->for($this->user, 'orders'));
        $this->assertTrue($this->user->is(app(ConnectedAccountManager::class)->linkedUser('google', new AccountIdentity('g-1'))));
        $this->assertSame(['welcome'], TourState::seenBy($this->user));
        $this->assertSame(['beta'], KinetixDismissals::keysFor($this->user));
    }

    /**
     * These are read on every page: the type is told apart on the rows, not
     * with a look at the schema first.
     */
    public function test_what_every_page_reads_costs_one_query_each(): void
    {
        $this->migrate(self::TYPES);
        KinetixDismissals::dismiss($this->user, 'beta');
        OptionalColumns::flush();

        $queries = $this->kinetixQueriesDuring(function (): void {
            KinetixDismissals::keysFor($this->user);
            app(AccessibilityManager::class)->for($this->user);
            app(OnboardingManager::class)->for($this->user);
            app(WizardManager::class)->hasCompleted($this->user, 'setup');
            TourState::seenBy($this->user);
        });

        $this->assertCount(5, $queries, $this->describeQueries($queries));
    }

    public function test_the_migrations_move_the_unique_keys_and_can_be_undone_and_repeated(): void
    {
        $this->migrate(self::TYPES);
        $this->migrate(self::TYPES); // idempotent

        foreach (self::UNIQUES as $table => $keys) {
            $this->assertSame(
                array_map(static fn (array $columns): array => [...$columns, 'user_type'], $keys),
                $this->uniquesOf($table),
                $table,
            );
        }

        $this->migrate(self::TYPES, 'down');

        foreach (self::UNIQUES as $table => $keys) {
            $this->assertFalse(Schema::hasColumn($table, 'user_type'), $table);
            $this->assertSame($keys, $this->uniquesOf($table), $table);
        }
    }

    public function test_a_migration_that_stopped_halfway_is_finished_by_the_next_run(): void
    {
        Schema::table('kinetix_dismissals', function (Blueprint $table): void {
            $table->string('user_type', 191)->nullable();
        });

        $this->migrate(self::TYPES);

        $this->assertSame([['user_id', 'key', 'user_type']], $this->uniquesOf('kinetix_dismissals'));
    }

    public function test_doctor_names_the_tables_only_where_two_models_sign_in(): void
    {
        $this->artisan('kinetix:doctor')
            ->expectsOutputToContain("9 table(s) can't tell your account models apart")
            ->expectsOutputToContain('kinetix_connected_accounts (vendor:publish --tag=kinetix-connected-accounts-migrations)')
            ->run();

        $this->migrate(self::TYPES);
        $this->artisan('kinetix:doctor')->doesntExpectOutputToContain('account models apart')->run();
    }

    /**
     * A link the client made before the column still signs in as the user:
     * nothing in the row says otherwise, so the app has to be told.
     */
    public function test_doctor_counts_the_identities_that_say_no_model(): void
    {
        app(ConnectedAccountManager::class)->link($this->client, 'google', new AccountIdentity('g-1'));
        $this->migrate(self::TYPES);

        $this->artisan('kinetix:doctor')->expectsOutputToContain("1 linked account(s) don't say which model linked them")->run();

        ConnectedAccount::query()->update(['user_type' => $this->client->getMorphClass()]);

        $this->assertNull(app(ConnectedAccountManager::class)->linkedUser('google', new AccountIdentity('g-1')));
        $this->artisan('kinetix:doctor')->doesntExpectOutputToContain('which model linked them')->run();
    }

    public function test_doctor_says_nothing_with_one_account_model(): void
    {
        config()->set('auth.providers.clients', null);

        $this->artisan('kinetix:doctor')->doesntExpectOutputToContain('account models apart')->run();
    }

    /**
     * @return list<list<string>>
     */
    private function uniquesOf(string $table): array
    {
        $keys = array_values(array_map(
            static fn (array $index): array => $index['columns'],
            array_filter(Schema::getIndexes($table), static fn (array $index): bool => $index['unique'] && ! $index['primary']),
        ));
        usort($keys, static fn (array $a, array $b): int => $a[0] <=> $b[0]);

        return $keys;
    }
}
