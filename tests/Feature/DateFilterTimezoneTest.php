<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Support\KinetixTeams;
use Happones\Kinetix\Support\WallTime;
use Happones\Kinetix\Tables\Filters\DateFilter;
use Happones\Kinetix\Tables\Filters\DateRangeFilter;
use Happones\Kinetix\Tables\Filters\DateTimeFilter;
use Happones\Kinetix\Tables\Filters\Filter;
use Happones\Kinetix\Tables\Filters\MonthFilter;
use Happones\Kinetix\Tables\Filters\WeekFilter;
use Happones\Kinetix\Tables\Filters\YearFilter;
use Happones\Kinetix\Tests\Concerns\ResolvesTeamRoutes;
use Happones\Kinetix\Tests\TestCase;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DftRequest extends Model
{
    protected $table = 'dft_requests';

    protected $guarded = [];

    protected $casts = [
        'received_at' => 'immutable_datetime',
        'due_on'      => 'date',
    ];
}

class DftTeam extends Model
{
    protected $table = 'teams';

    public $timestamps = false;

    protected $guarded = [];
}

class DftUser extends Authenticatable
{
    protected $table = 'users';

    public $timestamps = false;

    protected $guarded = [];

    /**
     * @return BelongsToMany<DftTeam, $this>
     */
    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(DftTeam::class, 'team_user', 'user_id', 'team_id');
    }
}

/** Each team keeps its own zone. */
class DftTeamClock
{
    public static function zone(?Model $team): ?string
    {
        return $team?->getAttribute('timezone');
    }
}

/**
 * Date filters read the picked day, week, month or year in the zone the
 * table shows its dates in, and query the matching range of stored UTC
 * values; calendar dates and unknown columns keep the stored comparison.
 */
class DateFilterTimezoneTest extends TestCase
{
    use ResolvesTeamRoutes;

    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('app.timezone', 'UTC');
        $app['config']->set('kinetix.formats.display_timezone', 'America/Mexico_City');
        $app['config']->set('auth.providers.users.model', DftUser::class);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('dft_requests', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name');
            $table->timestamp('received_at')->nullable();
            $table->date('due_on')->nullable();
            $table->string('raw_at')->nullable();
            $table->timestamps();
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

        // 19:30 on Dec 11 in Mexico City is 01:30 on Dec 12 in UTC.
        $this->row('evening', '2026-12-12 01:30:00', '2026-12-12');
        // 21:00 on Nov 30 in Mexico City; 18:00 on Dec 31 there.
        $this->row('month-end', '2026-12-01 03:00:00', '2026-12-01');
        $this->row('year-end', '2027-01-01 00:00:00', '2027-01-01');
    }

    private function row(string $name, string $at, string $dueOn): void
    {
        DftRequest::query()->forceCreate([
            'name'        => $name,
            'received_at' => $at,
            'created_at'  => $at,
            'updated_at'  => $at,
            'due_on'      => $dueOn,
            'raw_at'      => $at,
        ]);
    }

    /**
     * @return list<string>
     */
    private function names(Filter $filter, mixed $value): array
    {
        $query = DftRequest::query();
        $filter->apply($query, $value);

        return $query->orderBy('id')->pluck('name')->all();
    }

    public function test_the_picked_day_is_the_readers_day(): void
    {
        $this->assertSame(['evening'], $this->names(DateFilter::make('created_at'), '2026-12-11'));
        $this->assertSame([], $this->names(DateFilter::make('created_at'), '2026-12-12'));
        $this->assertSame(['evening'], $this->names(DateFilter::make('received_at'), '2026-12-11'));
    }

    public function test_operators_compare_against_the_readers_day(): void
    {
        $filter = fn (string $operator): DateFilter => DateFilter::make('created_at')->operator($operator);

        $this->assertSame(['evening', 'year-end'], $this->names($filter('>='), '2026-12-11'));
        $this->assertSame(['year-end'], $this->names($filter('>'), '2026-12-11'));
        $this->assertSame(['evening', 'month-end'], $this->names($filter('<='), '2026-12-11'));
        $this->assertSame(['month-end'], $this->names($filter('<'), '2026-12-11'));
    }

    public function test_a_range_holds_whole_days_in_the_readers_zone(): void
    {
        $range = DateRangeFilter::make('created_at');

        $this->assertSame(['evening'], $this->names($range, ['from' => '2026-12-11', 'to' => '2026-12-11']));
        $this->assertSame(['month-end'], $this->names($range, ['from' => null, 'to' => '2026-11-30']));
        $this->assertSame(['evening', 'year-end'], $this->names($range, ['from' => '2026-12-01', 'to' => '']));
    }

    public function test_week_month_and_year_follow_the_readers_calendar(): void
    {
        // ISO week 50 of 2026 runs Mon Dec 7 to Sun Dec 13.
        $this->assertSame(['evening'], $this->names(WeekFilter::make('created_at'), '2026-W50'));
        $this->assertSame(['month-end'], $this->names(MonthFilter::make('created_at'), '2026-11'));
        $this->assertSame(['evening', 'year-end'], $this->names(MonthFilter::make('created_at'), '2026-12'));
        $this->assertSame(['evening', 'month-end', 'year-end'], $this->names(YearFilter::make('created_at'), '2026'));
        $this->assertSame([], $this->names(YearFilter::make('created_at'), '2027'));
    }

    public function test_a_date_time_is_read_as_the_readers_wall_time(): void
    {
        $since = DateTimeFilter::make('created_at')->operator('>=');

        $this->assertSame(['evening', 'year-end'], $this->names($since, '2026-12-11T19:30'));
        $this->assertSame(['year-end'], $this->names($since, '2026-12-11T19:31'));
    }

    public function test_a_year_that_cannot_be_stored_once_shifted_is_compared_as_typed(): void
    {
        // East of UTC, 0000-01-01 starts on -0001-12-31: no database takes it.
        foreach ([DateFilter::make('created_at')->timezone('Asia/Tokyo'), DateTimeFilter::make('created_at')->operator('<')->timezone('Asia/Tokyo')] as $filter) {
            $query = DftRequest::query();
            $filter->apply($query, $filter instanceof DateTimeFilter ? '0000-01-01T09:00' : '0000-01-01');

            foreach ($query->getBindings() as $binding) {
                $this->assertStringNotContainsString('-0001', (string) $binding);
            }

            $this->assertSame([], $query->pluck('name')->all());
        }

        $this->assertSame('0000-01-01T09:00', WallTime::fromZone('0000-01-01T09:00', 'Asia/Tokyo'));
        $this->assertSame('9999-12-31 23:00', WallTime::fromZone('9999-12-31 23:00', 'America/Mexico_City'));
        // The first year that may move: converted (Tokyo kept local mean time then).
        $this->assertStringStartsWith('1001-01-01 14:41', (string) WallTime::fromZone('1001-01-02 00:00', 'Asia/Tokyo'));
    }

    public function test_calendar_dates_are_never_shifted(): void
    {
        $this->assertSame(['evening'], $this->names(DateFilter::make('due_on'), '2026-12-12'));
        $this->assertSame(['evening'], $this->names(DateFilter::make('due_on')->timezone(true), '2026-12-12'));
        $this->assertSame(['year-end'], $this->names(YearFilter::make('due_on'), '2027'));
    }

    public function test_an_uncast_column_converts_only_when_asked(): void
    {
        $this->assertSame(['evening'], $this->names(DateFilter::make('raw_at'), '2026-12-12'));
        $this->assertSame(['evening'], $this->names(DateFilter::make('raw_at')->timezone(true), '2026-12-11'));
    }

    public function test_a_filter_can_pick_its_zone_or_opt_out(): void
    {
        // 01:30 UTC on Dec 12 is 10:30 the same day in Tokyo.
        $this->assertSame(['evening'], $this->names(DateFilter::make('created_at')->timezone('Asia/Tokyo'), '2026-12-12'));
        $this->assertSame(['evening'], $this->names(DateFilter::make('created_at')->timezone(fn (): string => 'Asia/Tokyo'), '2026-12-12'));
        $this->assertSame(['evening'], $this->names(DateFilter::make('created_at')->timezone(false), '2026-12-12'));
        $this->assertSame(['evening'], $this->names(DateFilter::make('created_at')->timezone('Mars/Olympus'), '2026-12-12'));
    }

    public function test_without_a_display_zone_dates_compare_as_stored(): void
    {
        config()->set('kinetix.formats.display_timezone', null);

        $this->assertSame(['evening'], $this->names(DateFilter::make('created_at'), '2026-12-12'));
        $this->assertSame(['evening', 'month-end'], $this->names(MonthFilter::make('created_at'), '2026-12'));
        $this->assertNull(DateFilter::make('created_at')->toData()->timezone);
    }

    public function test_the_pickers_presets_read_the_readers_clock(): void
    {
        $this->assertSame('America/Mexico_City', DateFilter::make('created_at')->toData()->timezone);
        $this->assertSame('America/Mexico_City', DateRangeFilter::make('created_at')->toData()->timezone);
        $this->assertSame('America/Mexico_City', WeekFilter::make('created_at')->toData()->timezone);
        $this->assertSame('Asia/Tokyo', DateTimeFilter::make('created_at')->timezone('Asia/Tokyo')->toData()->timezone);
        $this->assertNull(DateFilter::make('created_at')->timezone(false)->toData()->timezone);
        $this->assertArrayHasKey('timezone', DateFilter::make('created_at')->toArray());
    }

    public function test_each_team_reads_dates_in_its_own_zone(): void
    {
        config()->set('kinetix.teams', true);
        config()->set('kinetix.formats.display_timezone', [DftTeamClock::class, 'zone']);

        $mexico = DftTeam::create(['timezone' => 'America/Mexico_City']);
        $tokyo  = DftTeam::create(['timezone' => 'Asia/Tokyo']);
        $user   = DftUser::create([]);
        DB::table('team_user')->insert([
            ['team_id' => $mexico->getKey(), 'user_id' => $user->getKey()],
            ['team_id' => $tokyo->getKey(), 'user_id' => $user->getKey()],
        ]);
        $this->actingAs($user);

        $this->withTeamSegment((string) $mexico->getKey());
        $this->assertSame(['evening'], $this->names(DateFilter::make('created_at'), '2026-12-11'));

        KinetixTeams::forgetCurrentTeam();
        $this->withTeamSegment((string) $tokyo->getKey());
        $this->assertSame([], $this->names(DateFilter::make('created_at'), '2026-12-11'));
        $this->assertSame(['evening'], $this->names(DateFilter::make('created_at'), '2026-12-12'));
    }
}
