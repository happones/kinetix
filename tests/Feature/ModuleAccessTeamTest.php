<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Exports\ExportColumn;
use Happones\Kinetix\ReportsCenter\Report;
use Happones\Kinetix\ReportsCenter\ReportRun;
use Happones\Kinetix\ReportsCenter\ReportRunStatus;
use Happones\Kinetix\Tests\Concerns\CreatesPermissionTables;
use Happones\Kinetix\Tests\TestCase;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Spatie\Permission\PermissionServiceProvider;

require_once __DIR__.'/ExportStartTeamTest.php';

/** A report anyone may run: its model has no policy. */
class MatReport extends Report
{
    protected static ?string $model = EstTeam::class;

    public static function getColumns(): array
    {
        return [ExportColumn::make('id')];
    }
}

/**
 * A module's `authorize` permission is asked in the team of the request: a
 * role held in another team never opens it.
 */
class ModuleAccessTeamTest extends TestCase
{
    use CreatesPermissionTables;

    /**
     * @param  Application        $app
     * @return list<class-string>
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
        $app['config']->set('kinetix.teams', true);
        $app['config']->set('permission.teams', true);
        $app['config']->set('kinetix.reports_center.enabled', true);
        $app['config']->set('kinetix.reports_center.authorize', 'reports.view');
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->createPermissionTables();
        (require __DIR__.'/../../database/migrations/2026_01_01_000017_add_kinetix_team_fields_to_permission_tables.php')->up();

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('current_team_id')->nullable();
        });

        Schema::create('est_teams', function (Blueprint $table) {
            $table->increments('id');
            $table->string('slug')->unique();
        });

        Schema::create('est_team_user', function (Blueprint $table) {
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('team_id');
        });

        (new \ReflectionProperty(Model::class, 'guardableColumns'))->setValue(null, []);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        app(PermissionRegistrar::class)->setPermissionsTeamId(null);
    }

    public function test_the_permission_counts_only_in_the_team_that_grants_it(): void
    {
        [$user] = $this->analystInTeamA();

        $this->actingAs($user)
            ->getJson(route('kinetix.report-types.index', ['current_team' => 'a']))
            ->assertOk();

        // A fresh instance: the first request loaded team a's roles onto it.
        $this->actingAs($user->fresh())
            ->getJson(route('kinetix.report-types.index', ['current_team' => 'b']))
            ->assertForbidden();
    }

    /**
     * The download link the notification sends has no team segment: the
     * permission is asked in the run's own team, not in no team at all.
     */
    public function test_a_report_download_asks_the_permission_in_the_runs_team(): void
    {
        [$user, $teamA, $teamB] = $this->analystInTeamA();

        foreach (['2026_01_01_000020_create_kinetix_report_schedules_table', '2026_01_01_000021_create_kinetix_report_runs_table'] as $migration) {
            (require __DIR__."/../../database/migrations/{$migration}.php")->up();
        }

        Storage::fake('local');
        Storage::disk('local')->put('kinetix-report-runs/file.csv', "id\n1");

        $run = fn (EstTeam $team): ReportRun => ReportRun::query()->forceCreate([
            'team_id'      => $team->getKey(),
            'report_class' => MatReport::class,
            'status'       => ReportRunStatus::Completed,
            'format'       => 'csv',
            'disk'         => 'local',
            'path'         => 'kinetix-report-runs/file.csv',
            'file_name'    => 'report.csv',
            'expires_at'   => now()->addDay(),
        ]);

        $inA = $run($teamA);
        $inB = $run($teamB);

        $this->actingAs($user->fresh())->get(route('kinetix.report-runs.download', $inA))->assertOk();
        $this->actingAs($user->fresh())->get(route('kinetix.report-runs.download', $inB))->assertForbidden();
    }

    /**
     * A member of teams a and b who holds `reports.view` in team a only.
     *
     * @return array{0: EstUser, 1: EstTeam, 2: EstTeam}
     */
    private function analystInTeamA(): array
    {
        $teamA = EstTeam::create(['slug' => 'a']);
        $teamB = EstTeam::create(['slug' => 'b']);
        $user  = EstUser::create(['name' => 'Member', 'current_team_id' => $teamA->getKey()]);
        $user->teams()->attach([$teamA->getKey(), $teamB->getKey()]);

        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($teamA->getKey());
        Permission::findOrCreate('reports.view', 'web');
        Role::findOrCreate('analyst', 'web')->givePermissionTo('reports.view');
        $user->assignRole('analyst');
        $user->unsetRelation('roles');
        $registrar->setPermissionsTeamId(null);

        return [$user, $teamA, $teamB];
    }
}
