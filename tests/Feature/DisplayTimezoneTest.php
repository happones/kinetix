<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Infolists\Components\TextEntry;
use Happones\Kinetix\Support\DisplayTimezone;
use Happones\Kinetix\Support\KinetixTeams;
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
