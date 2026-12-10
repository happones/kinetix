<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Carbon\CarbonImmutable;
use Happones\Kinetix\Data\ReportTypeData;
use Happones\Kinetix\Exports\ExportColumn;
use Happones\Kinetix\Forms\Components\Select;
use Happones\Kinetix\ReportsCenter\Report;
use Happones\Kinetix\ReportsCenter\ReportPeriod;
use Happones\Kinetix\ReportsCenter\ReportPeriodPreset;
use Happones\Kinetix\ReportsCenter\ReportRun;
use Happones\Kinetix\ReportsCenter\ReportRunDispatcher;
use Happones\Kinetix\ReportsCenter\ReportRunStatus;
use Happones\Kinetix\ReportsCenter\ReportSchedule;
use Happones\Kinetix\Tests\TestCase;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;

class ParamsTeam extends Model
{
    protected $table = 'teams';

    public $timestamps = false;

    protected $guarded = [];
}

class ParamsUser extends Authenticatable
{
    protected $table = 'users';

    public $timestamps = false;

    protected $guarded = [];

    /**
     * @return BelongsToMany<ParamsTeam, $this>
     */
    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(ParamsTeam::class, 'team_user', 'user_id', 'team_id');
    }
}

/** Sales for a period and, optionally, one branch. */
class ParamsSalesReport extends Report
{
    protected static ?string $model = Model::class;

    public static function getColumns(): array
    {
        return [ExportColumn::make('id')];
    }

    public function parameterSchema(): array
    {
        return [
            ReportPeriod::make('period')->default(ReportPeriodPreset::PreviousWeek)->required(),
            Select::make('branch')->options(['north' => 'North', 'south' => 'South']),
        ];
    }
}

/** A report that asks for nothing: client parameters pass as before. */
class ParamsPlainReport extends Report
{
    protected static ?string $model = Model::class;

    public static function getColumns(): array
    {
        return [ExportColumn::make('id')];
    }
}

/** The host's rule: each team keeps its own zone. */
class ParamsTeamClock
{
    public static function zone(?Model $team): ?string
    {
        return $team?->getAttribute('timezone');
    }
}

/**
 * A report could only be launched as is: no period, no filter. The schema
 * asks before a run, the server holds the answer to it, and a period preset
 * becomes the days it means when each run is created.
 */
class ReportParametersTest extends TestCase
{
    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('app.timezone', 'UTC');
        $app['config']->set('kinetix.reports_center.enabled', true);
        $app['config']->set('auth.providers.users.model', ParamsUser::class);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Gate::define('viewKinetixReportsCenter', fn () => true);
        Queue::fake();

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
        Schema::create('kinetix_report_runs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('team_id')->nullable();
            $table->unsignedBigInteger('report_schedule_id')->nullable();
            $table->string('report_class');
            $table->string('status')->default('pending');
            $table->string('format');
            $table->unsignedBigInteger('processed_rows')->default(0);
            $table->unsignedBigInteger('total_rows')->nullable();
            $table->unsignedTinyInteger('percent')->nullable();
            $table->json('parameters')->nullable();
            $table->string('disk')->nullable();
            $table->string('path')->nullable();
            $table->string('file_name')->nullable();
            $table->text('error_message')->nullable();
            $table->unsignedBigInteger('launched_by_id')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
        });
        Schema::create('kinetix_report_schedules', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('team_id')->nullable();
            $table->string('report_class');
            $table->string('frequency');
            $table->json('parameters')->nullable();
            $table->boolean('enabled')->default(true);
            $table->timestamp('next_run_at')->nullable();
            $table->timestamp('last_run_at')->nullable();
            $table->unsignedBigInteger('created_by_id')->nullable();
            $table->boolean('notify_on_completion')->default(false);
            $table->timestamps();
        });

        // Wednesday, December 9 2026, mid-morning in UTC.
        $this->travelTo(CarbonImmutable::parse('2026-12-09 10:00:00', 'UTC'));
        $this->actingAs(ParamsUser::create([]));
    }

    public function test_presets_read_the_days_around_now(): void
    {
        $now   = CarbonImmutable::parse('2026-12-09 10:00:00', 'UTC');
        $range = static fn (ReportPeriodPreset $preset): array => array_map(
            static fn (CarbonImmutable $day): string => $day->toDateString(),
            $preset->range($now),
        );

        $this->assertSame(['2026-11-30', '2026-12-06'], $range(ReportPeriodPreset::PreviousWeek));
        $this->assertSame(['2026-12-07', '2026-12-09'], $range(ReportPeriodPreset::ThisWeek));
        $this->assertSame(['2026-11-01', '2026-11-30'], $range(ReportPeriodPreset::PreviousMonth));
        $this->assertSame(['2026-12-03', '2026-12-09'], $range(ReportPeriodPreset::Last7Days));
        $this->assertSame(['2026-12-08', '2026-12-08'], $range(ReportPeriodPreset::Yesterday));
        $this->assertSame(['2025-01-01', '2025-12-31'], $range(ReportPeriodPreset::PreviousYear));

        // March 31: the previous month is February, not a month that overflows.
        $this->assertSame(
            ['2026-02-01', '2026-02-28'],
            array_map(static fn (CarbonImmutable $day): string => $day->toDateString(), ReportPeriodPreset::PreviousMonth->range(CarbonImmutable::parse('2026-03-31'))),
        );
    }

    public function test_the_type_list_carries_the_form_with_its_defaults(): void
    {
        $type = ReportTypeData::fromClass(ParamsSalesReport::class)->toArray();

        $this->assertSame('previous_week', $type['parameters']['data']['period']);
        $names = array_column($type['parameters']['schema'], 'name');
        $this->assertSame(['period', 'branch'], $names);
        $this->assertSame('Previous week', $type['parameters']['schema'][0]['options']['previous_week']);

        $this->assertNull(ReportTypeData::fromClass(ParamsPlainReport::class)->toArray()['parameters']);
    }

    public function test_a_launch_stores_the_days_the_period_means_now(): void
    {
        $this->postJson(route('kinetix.report-runs.launch'), [
            'report'     => ParamsSalesReport::token(),
            'parameters' => ['period' => 'previous_week', 'branch' => 'north', 'stray' => 'x', 'ids' => [1, 2]],
        ])->assertOk();

        $this->assertSame([
            'period' => ['preset' => 'previous_week', 'from' => '2026-11-30', 'to' => '2026-12-06', 'timezone' => 'UTC'],
            'branch' => 'north',
        ], ReportRun::query()->sole()->parameters);
    }

    public function test_a_launch_answers_a_bad_value_under_its_field(): void
    {
        $this->postJson(route('kinetix.report-runs.launch'), [
            'report'     => ParamsSalesReport::token(),
            'parameters' => ['period' => '', 'branch' => 'east'],
        ])->assertStatus(422)->assertJsonValidationErrors(['parameters.period', 'parameters.branch']);

        $this->postJson(route('kinetix.report-runs.launch'), [
            'report'     => ParamsSalesReport::token(),
            'parameters' => ['period' => 'last_decade'],
        ])->assertStatus(422)->assertJsonValidationErrors(['parameters.period']);

        $this->assertSame(0, ReportRun::query()->count());

        // Left out, a parameter takes its field's default.
        $this->postJson(route('kinetix.report-runs.launch'), ['report' => ParamsSalesReport::token()])->assertOk();
        $this->assertSame('previous_week', ReportRun::query()->sole()->parameters['period']['preset']);
    }

    public function test_a_client_cannot_send_days_of_its_own_for_a_period(): void
    {
        $this->postJson(route('kinetix.report-runs.launch'), [
            'report'     => ParamsSalesReport::token(),
            'parameters' => ['period' => ['preset' => 'previous_week', 'from' => '2000-01-01', 'to' => '2099-12-31', 'timezone' => 'UTC']],
        ])->assertStatus(422)->assertJsonValidationErrors(['parameters.period']);

        $this->postJson(route('kinetix.report-schedules.store'), [
            'report'     => ParamsSalesReport::token(),
            'frequency'  => 'weekly',
            'parameters' => ['period' => ['previous_week']],
        ])->assertStatus(422)->assertJsonValidationErrors(['parameters.period']);

        $this->assertSame(0, ReportRun::query()->count());
        $this->assertSame(0, ReportSchedule::query()->count());
    }

    public function test_a_report_without_a_schema_keeps_the_old_pass_through(): void
    {
        $this->postJson(route('kinetix.report-runs.launch'), [
            'report'     => ParamsPlainReport::token(),
            'parameters' => ['foo' => 'bar', 'relation' => 'x'],
        ])->assertOk();

        $this->assertSame(['foo' => 'bar'], ReportRun::query()->sole()->parameters);
    }

    public function test_the_query_reads_the_period_as_instants_in_the_app_zone(): void
    {
        $report = (new ParamsSalesReport)->withParameters([
            'period' => ['preset' => 'yesterday', 'from' => '2026-12-08', 'to' => '2026-12-08', 'timezone' => 'America/Mexico_City'],
        ]);

        [$from, $to] = $report->period('period');

        // Mexico City's Dec 8 runs from 06:00 UTC to 05:59:59 UTC on Dec 9.
        $this->assertSame('2026-12-08 06:00:00', $from->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-09 05:59:59', $to->format('Y-m-d H:i:s'));
        $this->assertSame('UTC', $from->getTimezone()->getName());
        $this->assertNull((new ParamsSalesReport)->period('period'));
    }

    public function test_a_schedule_keeps_the_preset_and_each_firing_gets_a_fresh_period(): void
    {
        $this->postJson(route('kinetix.report-schedules.store'), [
            'report'     => ParamsSalesReport::token(),
            'frequency'  => 'weekly',
            'parameters' => ['period' => 'previous_week'],
        ])->assertOk();

        $schedule = ReportSchedule::query()->sole();
        $this->assertSame(['period' => 'previous_week', 'branch' => null], $schedule->parameters);
        $this->assertSame('Period: Previous week', $this->getJson(route('kinetix.report-schedules.index'))->assertOk()->json('records.0.values.parameters'));

        $this->artisan('kinetix:report-schedules:dispatch-due')->assertSuccessful();
        $this->assertSame('2026-11-30', ReportRun::query()->latest('id')->first()->parameters['period']['from']);

        $this->travel(7)->days();
        $schedule->forceFill(['next_run_at' => now()->subMinute()])->save();
        $this->artisan('kinetix:report-schedules:dispatch-due')->assertSuccessful();

        $this->assertSame('2026-12-07', ReportRun::query()->latest('id')->first()->parameters['period']['from']);
    }

    public function test_a_schedule_refuses_a_bad_value_on_create_and_update(): void
    {
        $this->postJson(route('kinetix.report-schedules.store'), [
            'report'     => ParamsSalesReport::token(),
            'frequency'  => 'weekly',
            'parameters' => ['period' => 'whenever'],
        ])->assertStatus(422)->assertJsonValidationErrors(['parameters.period']);

        $schedule = ReportSchedule::create([
            'report_class' => ParamsSalesReport::class,
            'frequency'    => 'weekly',
            'parameters'   => ['period' => 'previous_week'],
        ]);

        $this->putJson(route('kinetix.report-schedules.update', $schedule), [
            'frequency'  => 'weekly',
            'parameters' => ['period' => 'previous_week', 'branch' => 'east'],
        ])->assertStatus(422)->assertJsonValidationErrors(['parameters.branch']);

        $this->assertSame(['period' => 'previous_week'], $schedule->fresh()->parameters);
    }

    public function test_a_retry_exports_the_same_days_again(): void
    {
        $period = ['preset' => 'previous_week', 'from' => '2026-11-23', 'to' => '2026-11-29', 'timezone' => 'UTC'];
        $run    = ReportRun::create([
            'report_class' => ParamsSalesReport::class,
            'status'       => ReportRunStatus::Failed,
            'format'       => 'csv',
            'parameters'   => ['period' => $period],
        ]);

        $this->postJson(route('kinetix.report-runs.retry', $run))->assertOk();

        $this->assertSame($period, ReportRun::query()->latest('id')->first()->parameters['period']);
    }

    public function test_the_runs_list_says_what_each_run_covered(): void
    {
        ReportRun::create([
            'report_class' => ParamsSalesReport::class,
            'status'       => ReportRunStatus::Completed,
            'format'       => 'csv',
            'parameters'   => [
                'period' => ['preset' => 'previous_week', 'from' => '2026-11-30', 'to' => '2026-12-06', 'timezone' => 'UTC'],
                'branch' => 'north',
            ],
        ]);

        $row = $this->getJson(route('kinetix.report-runs.index'))->assertOk()->json('records.0.values');

        $this->assertSame('Period: Previous week (2026-11-30 – 2026-12-06) · Branch: North', $row['parameters']);
    }

    public function test_each_team_reads_its_period_in_its_own_zone(): void
    {
        config()->set('kinetix.teams', true);
        config()->set('kinetix.formats.display_timezone', [ParamsTeamClock::class, 'zone']);

        // 01:00 UTC on Monday Dec 14 is still Sunday Dec 13 in Mexico City.
        $this->travelTo(CarbonImmutable::parse('2026-12-14 01:00:00', 'UTC'));
        $mexico = ParamsTeam::create(['timezone' => 'America/Mexico_City']);
        $madrid = ParamsTeam::create(['timezone' => 'Europe/Madrid']);

        $dispatcher = app(ReportRunDispatcher::class);
        $inMexico   = $dispatcher->dispatch(new ParamsSalesReport, parameters: ['period' => 'previous_week'], teamId: $mexico->getKey());
        $inMadrid   = $dispatcher->dispatch(new ParamsSalesReport, parameters: ['period' => 'previous_week'], teamId: $madrid->getKey());

        $this->assertSame(['2026-11-30', '2026-12-06', 'America/Mexico_City'], [$inMexico->parameters['period']['from'], $inMexico->parameters['period']['to'], $inMexico->parameters['period']['timezone']]);
        $this->assertSame(['2026-12-07', '2026-12-13', 'Europe/Madrid'], [$inMadrid->parameters['period']['from'], $inMadrid->parameters['period']['to'], $inMadrid->parameters['period']['timezone']]);
        $this->assertSame($mexico->getKey(), $inMexico->team_id);
    }

    public function test_with_teams_off_the_period_uses_the_apps_zone(): void
    {
        config()->set('kinetix.teams', false);
        config()->set('kinetix.formats.display_timezone', [ParamsTeamClock::class, 'zone']);

        $run = app(ReportRunDispatcher::class)->dispatch(new ParamsSalesReport, parameters: ['period' => 'today']);

        $this->assertSame(['preset' => 'today', 'from' => '2026-12-09', 'to' => '2026-12-09', 'timezone' => 'UTC'], $run->parameters['period']);
    }
}
