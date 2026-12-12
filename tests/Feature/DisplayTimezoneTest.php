<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use DateTimeZone;
use Happones\Kinetix\Forms\Components\DatePicker;
use Happones\Kinetix\Forms\Components\DateTimePicker;
use Happones\Kinetix\Forms\Form;
use Happones\Kinetix\Infolists\Components\TextEntry;
use Happones\Kinetix\Support\DisplayTimezone;
use Happones\Kinetix\Support\KinetixTeams;
use Happones\Kinetix\Support\KinetixTimezone;
use Happones\Kinetix\Tables\Columns\TextColumn;
use Happones\Kinetix\Tests\Concerns\ResolvesTeamRoutes;
use Happones\Kinetix\Tests\TestCase;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

class TzTeam extends Model
{
    protected $table = 'teams';

    public $timestamps = false;

    protected $guarded = [];
}

class TzUser extends Authenticatable
{
    protected $table = 'users';

    public $timestamps = false;

    protected $guarded = [];

    /**
     * @return BelongsToMany<TzTeam, $this>
     */
    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(TzTeam::class, 'team_user', 'user_id', 'team_id');
    }
}

class TzVisit extends Model
{
    protected $table = 'visits';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'checked_in_at' => 'datetime',
        'visit_day'     => 'date',
        'due_on'        => 'immutable_date:Y-m-d',
    ];

    /**
     * @return BelongsTo<TzVisit, $this>
     */
    public function previous(): BelongsTo
    {
        return $this->belongsTo(self::class, 'previous_id');
    }
}

/** The host's rule: each team keeps its own zone. */
class TzTeamClock
{
    public static int $calls = 0;

    public static function zone(?Model $team): ?string
    {
        self::$calls++;

        return $team?->getAttribute('timezone');
    }
}

/** An invokable rule, the other config:cache-safe callback form. */
class TzInvokableClock
{
    /** @var list<Model|null> */
    public static array $teams = [];

    public function __invoke(?Model $team): string
    {
        self::$teams[] = $team;

        return 'America/Mexico_City';
    }
}

/**
 * Dates were shown in the zone they came in (app.timezone, UTC on most
 * servers), so anything after 18:00 in Mexico City read as the next day.
 * `formats.display_timezone` and `->timezone()` show them in the reader's zone.
 */
class DisplayTimezoneTest extends TestCase
{
    use ResolvesTeamRoutes;

    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('app.timezone', 'UTC');
        $app['config']->set('kinetix.teams', true);
        $app['config']->set('auth.providers.users.model', TzUser::class);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('visits', function (Blueprint $table): void {
            $table->increments('id');
            $table->timestamp('checked_in_at')->nullable();
            $table->date('visit_day')->nullable();
            $table->date('due_on')->nullable();
            $table->unsignedInteger('previous_id')->nullable();
        });
        Schema::create('users', function (Blueprint $table): void {
            $table->increments('id');
        });
        Schema::create('teams', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('timezone')->nullable();
        });
        Schema::create('team_user', function (Blueprint $table): void {
            $table->unsignedInteger('team_id');
            $table->unsignedInteger('user_id');
        });

        TzTeamClock::$calls      = 0;
        TzInvokableClock::$teams = [];
    }

    private function eveningVisit(): TzVisit
    {
        // 19:48 on Dec 9 in Mexico City is 01:48 on Dec 10 in UTC.
        return TzVisit::create([
            'checked_in_at' => '2026-12-10 01:48:00',
            'visit_day'     => '2026-12-10',
            'due_on'        => '2026-12-10',
        ]);
    }

    public function test_without_a_zone_dates_show_as_they_come(): void
    {
        $visit = $this->eveningVisit();

        $this->assertSame('2026-12-10 01:48', TextColumn::make('checked_in_at')->dateTime('Y-m-d H:i')->getState($visit));
    }

    public function test_the_apps_zone_shows_the_readers_day_and_hour(): void
    {
        config()->set('kinetix.formats.display_timezone', 'America/Mexico_City');
        $visit = $this->eveningVisit();

        $this->assertSame('2026-12-09 19:48', TextColumn::make('checked_in_at')->dateTime('Y-m-d H:i')->getState($visit));
        $this->assertSame('2026-12-09', TextColumn::make('checked_in_at')->date('Y-m-d')->getState($visit));
        $this->assertSame('2026-12-09 19:48', TextEntry::make('checked_in_at')->dateTime('Y-m-d H:i')->getState($visit));

        // The model keeps its own value: only the copy shown moves.
        $this->assertSame('UTC', $visit->checked_in_at->getTimezone()->getName());
    }

    public function test_a_calendar_date_never_moves_to_another_day(): void
    {
        config()->set('kinetix.formats.display_timezone', 'America/Mexico_City');
        $visit = $this->eveningVisit();

        $this->assertSame('2026-12-10', TextColumn::make('visit_day')->date('Y-m-d')->getState($visit));
        $this->assertSame('2026-12-10', TextColumn::make('due_on')->date('Y-m-d')->getState($visit));
        $this->assertSame('2026-12-10', TextColumn::make('day')->date('Y-m-d')->getStateUsing('2026-12-10')->getState($visit));

        $visit->update(['previous_id' => TzVisit::create(['visit_day' => '2026-12-10'])->getKey()]);
        $this->assertSame('2026-12-10', TextColumn::make('previous.visit_day')->date('Y-m-d')->getState($visit->fresh()));
    }

    public function test_a_column_zone_wins_and_may_read_the_record(): void
    {
        config()->set('kinetix.formats.display_timezone', 'America/Mexico_City');
        $visit = $this->eveningVisit();

        $this->assertSame('2026-12-09 18:48', TextColumn::make('checked_in_at')->dateTime('Y-m-d H:i')->timezone('America/Mazatlan')->getState($visit));
        $this->assertSame(
            '2026-12-10 02:48',
            TextColumn::make('checked_in_at')->dateTime('Y-m-d H:i')->timezone(static fn (TzVisit $record): string => 'Europe/Madrid')->getState($visit),
        );
    }

    public function test_an_unknown_zone_counts_as_none(): void
    {
        config()->set('kinetix.formats.display_timezone', 'Mars/Olympus');

        $this->assertSame('2026-12-10 01:48', TextColumn::make('checked_in_at')->dateTime('Y-m-d H:i')->getState($this->eveningVisit()));
        $this->assertNull(DisplayTimezone::current());
    }

    public function test_a_callback_gives_each_team_its_zone_once_per_request(): void
    {
        config()->set('kinetix.formats.display_timezone', [TzTeamClock::class, 'zone']);

        $mexico = TzTeam::create(['timezone' => 'America/Mexico_City']);
        $madrid = TzTeam::create(['timezone' => 'Europe/Madrid']);
        $user   = TzUser::create([]);
        DB::table('team_user')->insert([
            ['team_id' => $mexico->getKey(), 'user_id' => $user->getKey()],
            ['team_id' => $madrid->getKey(), 'user_id' => $user->getKey()],
        ]);
        $this->actingAs($user);
        $visit = $this->eveningVisit();

        $this->withTeamSegment((string) $mexico->getKey());
        $column = TextColumn::make('checked_in_at')->dateTime('Y-m-d H:i');

        $this->assertSame('2026-12-09 19:48', $column->getState($visit));
        $this->assertSame('2026-12-09 19:48', $column->getState($visit));
        $this->assertSame(1, TzTeamClock::$calls);

        KinetixTeams::forgetCurrentTeam();
        $this->withTeamSegment((string) $madrid->getKey());

        $this->assertSame('2026-12-10 02:48', $column->getState($visit));
    }

    public function test_with_teams_off_the_callback_hears_no_team(): void
    {
        config()->set('kinetix.teams', false);
        config()->set('kinetix.formats.display_timezone', TzInvokableClock::class);

        $this->assertSame('2026-12-09 19:48', TextColumn::make('checked_in_at')->dateTime('Y-m-d H:i')->getState($this->eveningVisit()));
        $this->assertSame([null], TzInvokableClock::$teams);
    }

    public function test_the_callback_hears_no_team_outside_one(): void
    {
        config()->set('kinetix.formats.display_timezone', [TzTeamClock::class, 'zone']);
        $this->withoutTeamSegment();

        $this->assertSame('2026-12-10 01:48', TextColumn::make('checked_in_at')->dateTime('Y-m-d H:i')->getState($this->eveningVisit()));
        $this->assertSame(1, TzTeamClock::$calls);
    }

    public function test_the_frontend_hears_the_display_zone_for_the_current_team(): void
    {
        $this->assertNull($this->sharedDisplayTimezone());

        config()->set('kinetix.formats.display_timezone', 'Europe/Madrid');
        $this->assertSame('Europe/Madrid', $this->sharedDisplayTimezone());

        config()->set('kinetix.formats.display_timezone', 'Mars/Olympus');
        $this->assertNull($this->sharedDisplayTimezone());

        config()->set('kinetix.formats.display_timezone', [TzTeamClock::class, 'zone']);
        $mexico = TzTeam::create(['timezone' => 'America/Mexico_City']);
        $madrid = TzTeam::create(['timezone' => 'Europe/Madrid']);
        $user   = TzUser::create([]);
        DB::table('team_user')->insert([
            ['team_id' => $mexico->getKey(), 'user_id' => $user->getKey()],
            ['team_id' => $madrid->getKey(), 'user_id' => $user->getKey()],
        ]);
        $this->actingAs($user);

        $this->withTeamSegment((string) $mexico->getKey());
        $this->assertSame('America/Mexico_City', $this->sharedDisplayTimezone());

        KinetixTeams::forgetCurrentTeam();
        $this->withTeamSegment((string) $madrid->getKey());
        $this->assertSame('Europe/Madrid', $this->sharedDisplayTimezone());
    }

    public function test_a_throwing_callback_shares_no_zone_instead_of_breaking_the_page(): void
    {
        config()->set('kinetix.formats.display_timezone', [TzBrokenClock::class, 'zone']);
        $this->withoutTeamSegment();

        $this->assertNull($this->sharedDisplayTimezone());
    }

    public function test_a_failing_callback_is_reported_and_dates_show_as_stored(): void
    {
        Exceptions::fake();
        config()->set('kinetix.formats.display_timezone', [TzBrokenClock::class, 'zone']);

        // Read for every date filter and column: it must not throw.
        $this->assertNull(DisplayTimezone::current());
        $this->assertNull(DisplayTimezone::forTeam(1));

        Exceptions::assertReported(\RuntimeException::class);
    }

    public function test_a_closure_in_the_config_still_gives_its_zone(): void
    {
        // A closure breaks config:cache, but must not break every page.
        config()->set('kinetix.formats.display_timezone', static fn (?Model $team): string => 'Asia/Tokyo');

        $this->assertSame('Asia/Tokyo', DisplayTimezone::current());
        $this->assertSame('Asia/Tokyo', DisplayTimezone::forTeam(null));
    }

    public function test_only_zones_a_browser_also_knows_are_valid(): void
    {
        $this->assertSame('America/Mexico_City', DisplayTimezone::valid('America/Mexico_City'));
        $this->assertSame('America/Mexico_City', DisplayTimezone::valid('america/mexico_city'));
        $this->assertSame('UTC', DisplayTimezone::valid('UTC'));
        // Old IANA aliases, unlike CEST. Some systems leave them out of the
        // zone data PHP reads (Ubuntu since 24.04 ships them apart, in
        // tzdata-legacy): there PHP cannot use them, so they are not valid.
        foreach (['US/Eastern', 'EST'] as $alias) {
            $known = in_array($alias, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true);

            $this->assertSame($known ? $alias : null, DisplayTimezone::valid($alias), $alias);
        }

        $this->assertSame('+05:30', DisplayTimezone::valid('+05:30'));
        $this->assertSame('-03:00', DisplayTimezone::valid('-03:00'));

        // PHP takes these; the browser's Intl does not.
        foreach (['CEST', 'PDT', '+0530', '+15:00', 'Mars/Olympus', '', null, 3] as $zone) {
            $this->assertNull(DisplayTimezone::valid($zone), var_export($zone, true));
        }
    }

    public function test_the_app_zone_is_kept_as_php_runs_it(): void
    {
        // Not a display zone: PHP already stores dates in it, so it stays.
        config()->set('app.timezone', 'CEST');

        $this->assertSame('CEST', KinetixTimezone::default());
    }

    // -- DateTimePicker::userTimezone() --------------------------------------

    public function test_a_picker_in_the_users_zone_shows_and_stores_utc(): void
    {
        $visit = $this->eveningVisit();
        $form  = Form::make($visit)
            ->schema([DateTimePicker::make('checked_in_at')->userTimezone('America/Mexico_City')])
            ->fill($visit);

        // 01:48 UTC on Dec 10 is 19:48 on Dec 9 in Mexico City.
        $this->assertSame('2026-12-09T19:48', $form->toArray()['data']['checked_in_at']);

        // The user picks 20:15 their time: stored as 02:15 UTC.
        $state = $form->getState(['checked_in_at' => '2026-12-09T20:15']);
        $this->assertSame('2026-12-10 02:15:00', $state['checked_in_at']);

        $visit->update($state);
        $this->assertSame('2026-12-10 02:15:00', $visit->fresh()->checked_in_at->format('Y-m-d H:i:s'));
    }

    public function test_the_picker_reads_the_users_clock_and_shows_its_default_in_that_zone(): void
    {
        $field = DateTimePicker::make('checked_in_at')
            ->userTimezone('Asia/Tokyo')
            ->default('2026-12-10 01:48:00');

        $data = $field->toData('create');

        $this->assertSame('Asia/Tokyo', $data->timezone);
        $this->assertSame('2026-12-10T10:48', $data->defaultValue);

        // An explicit picker clock still wins.
        $this->assertSame('UTC', $field->timezone('UTC')->toData('create')->timezone);
    }

    public function test_values_filled_as_an_array_are_read_as_stored_ones(): void
    {
        $form = Form::make()
            ->schema([DateTimePicker::make('starts_at')->userTimezone('America/Mexico_City')])
            ->fill(['starts_at' => '2026-12-10 01:48:00']);

        $this->assertSame('2026-12-09T19:48', $form->toArray()['data']['starts_at']);
        $this->assertSame('2026-12-10 01:48:00', $form->getState()['starts_at']);
    }

    public function test_a_cleared_field_falls_back_to_its_default_unshifted(): void
    {
        $form = Form::make()
            ->schema([DateTimePicker::make('starts_at')->userTimezone('America/Mexico_City')->default('2026-12-10 01:48:00')])
            ->fill(['starts_at' => '2026-12-11 08:00:00']);

        $this->assertSame('2026-12-10 01:48:00', $form->getState(['starts_at' => null])['starts_at']);
    }

    public function test_a_disabled_picker_saves_its_default_unshifted(): void
    {
        $form = Form::make()
            ->schema([
                DateTimePicker::make('starts_at')
                    ->userTimezone('America/Mexico_City')
                    ->default('2026-12-10 01:48:00')
                    ->disabled(),
            ]);

        // The default is stored-zone, as on an enabled field: never read as
        // a Mexico City wall time (which would save 07:48).
        $this->assertSame('2026-12-10 01:48:00', $form->getState(['starts_at' => '2030-01-01T00:00'])['starts_at']);
    }

    public function test_true_follows_the_display_zone_of_the_current_team(): void
    {
        config()->set('kinetix.formats.display_timezone', [TzTeamClock::class, 'zone']);
        $mexico = TzTeam::create(['timezone' => 'America/Mexico_City']);
        $madrid = TzTeam::create(['timezone' => 'Europe/Madrid']);
        $user   = TzUser::create([]);
        DB::table('team_user')->insert([
            ['team_id' => $mexico->getKey(), 'user_id' => $user->getKey()],
            ['team_id' => $madrid->getKey(), 'user_id' => $user->getKey()],
        ]);
        $this->actingAs($user);
        $field = DateTimePicker::make('checked_in_at')->userTimezone();

        $this->withTeamSegment((string) $mexico->getKey());
        $this->assertSame('2026-12-09T19:48', $field->hydrate('2026-12-10 01:48:00'));
        $this->assertSame('2026-12-10 01:48:00', $field->dehydrate('2026-12-09T19:48'));

        KinetixTeams::forgetCurrentTeam();
        $this->withTeamSegment((string) $madrid->getKey());
        $this->assertSame('2026-12-10T02:48', $field->hydrate('2026-12-10 01:48:00'));
        $this->assertSame('2026-12-10 01:48:00', $field->dehydrate('2026-12-10T02:48'));
    }

    public function test_a_closure_picks_the_zone_from_the_record(): void
    {
        $visit = $this->eveningVisit();
        $field = DateTimePicker::make('checked_in_at')
            ->userTimezone(fn (?Model $record): ?string => $record === null ? null : 'Europe/Madrid');

        $this->assertSame('2026-12-10T02:48', $field->hydrate($visit->checked_in_at, $visit));
        // On create there is no record: nothing converts.
        $this->assertSame('2026-12-10T02:48', $field->dehydrate('2026-12-10T02:48'));
    }

    public function test_without_a_usable_zone_or_a_time_nothing_converts(): void
    {
        $plain = DateTimePicker::make('checked_in_at');
        $this->assertSame('2026-12-10 01:48:00', $plain->hydrate('2026-12-10 01:48:00'));
        $this->assertSame('2026-12-10T02:48', $plain->dehydrate('2026-12-10T02:48'));
        $this->assertSame('UTC', $plain->toData('create')->timezone);

        // No display zone configured, or an unknown name.
        $this->assertSame('2026-12-10T02:48', DateTimePicker::make('a')->userTimezone()->dehydrate('2026-12-10T02:48'));
        $this->assertSame('2026-12-10T02:48', DateTimePicker::make('a')->userTimezone('Mars/Olympus')->dehydrate('2026-12-10T02:48'));

        $zoned = DateTimePicker::make('a')->userTimezone('Pacific/Kiritimati');
        $this->assertSame('2026-12-10', $zoned->dehydrate('2026-12-10'));
        $this->assertNull($zoned->dehydrate(null));
        $this->assertSame('', $zoned->hydrate(''));
        $this->assertSame('not a date', $zoned->dehydrate('not a date'));

        // A date-only picker never converts.
        $this->assertSame('2026-12-10', DatePicker::make('visit_day')->hydrate('2026-12-10'));
    }

    public function test_a_store_in_another_app_timezone_converts_to_it(): void
    {
        config()->set('app.timezone', 'Europe/Madrid');
        $field = DateTimePicker::make('a')->userTimezone('America/Mexico_City');

        // 13:00 in Mexico City is 20:00 in Madrid in December.
        $this->assertSame('2026-12-11 20:00:00', $field->dehydrate('2026-12-11T13:00'));
        $this->assertSame('2026-12-11T13:00', $field->hydrate('2026-12-11 20:00:00'));
        // An ISO instant carries its own zone.
        $this->assertSame('2026-12-11T13:00', $field->hydrate('2026-12-11T19:00:00.000000Z'));

        // Seconds survive a save of an untouched form.
        $this->assertSame('2026-12-11T13:00:30', $field->hydrate('2026-12-11 20:00:30'));
        $this->assertSame('2026-12-11 20:00:30', $field->dehydrate($field->hydrate('2026-12-11 20:00:30')));
    }

    public function test_the_hosts_hydrate_and_dehydrate_callbacks_see_the_converted_values(): void
    {
        $field = DateTimePicker::make('a')
            ->userTimezone('America/Mexico_City')
            ->afterStateHydrated(fn (mixed $value): string => "local:{$value}")
            ->dehydrateStateUsing(fn (mixed $value): string => "stored:{$value}");

        $this->assertSame('local:2026-12-09T19:48', $field->hydrate('2026-12-10 01:48:00'));
        $this->assertSame('stored:2026-12-10 01:48:00', $field->dehydrate('2026-12-09T19:48'));
    }

    private function sharedDisplayTimezone(): ?string
    {
        $shared = Inertia::getShared('kinetix_config');
        $config = is_callable($shared) ? $shared() : $shared;

        return $config['display_timezone'];
    }
}

class TzBrokenClock
{
    public static function zone(?Model $team): ?string
    {
        throw new \RuntimeException('The team has no settings row.');
    }
}
