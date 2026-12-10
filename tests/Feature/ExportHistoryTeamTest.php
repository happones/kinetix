<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Exports\ExportRun;
use Happones\Kinetix\ReportsCenter\ReportRunStatus;
use Happones\Kinetix\Tests\TestCase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

require_once __DIR__.'/ExportHistoryTest.php';

/**
 * With teams on, a run belongs to the team it was started in: listed and
 * acted on there only, and its download link held to that team's members.
 */
class ExportHistoryTeamTest extends TestCase
{
    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('queue.default', 'sync');
        $app['config']->set('kinetix.teams', true);
        $app['config']->set('kinetix.exports.history.enabled', true);
    }

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('permission', require __DIR__.'/../../vendor/spatie/laravel-permission/config/permission.php');

        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->nullable();
        });

        Schema::create('teams', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->nullable();
        });

        Schema::create('team_user', function (Blueprint $table) {
            $table->unsignedInteger('team_id');
            $table->unsignedInteger('user_id');
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('eh_widgets', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
        });

        (require __DIR__.'/../../database/migrations/2026_01_01_000056_create_kinetix_export_runs_table.php')->up();

        Storage::fake('local');
        Gate::define('exportEhWidgets', fn () => true);

        foreach ([1, 2, 3] as $id) {
            EhTeam::query()->create(['id' => $id, 'name' => "Team {$id}"]);
        }
    }

    public function test_an_export_is_recorded_in_the_team_it_was_started_from(): void
    {
        $ada = $this->member([1, 2]);
        EhWidget::create(['name' => 'A']);

        $this->actingAs($ada);
        $this->onTeam(2);

        (new EhWidgetExporter)->export($ada);

        $this->assertSame('2', (string) ExportRun::query()->sole()->team_id);
    }

    public function test_the_list_and_actions_stay_in_their_team(): void
    {
        $ada   = $this->member([1, 2]);
        $inOne = $this->makeRun($ada, 1, ReportRunStatus::Pending);
        $this->makeRun($ada, 2, ReportRunStatus::Completed);

        $this->actingAs($ada)
            ->getJson(route('kinetix.export-runs.index', ['current_team' => 1]))
            ->assertOk()
            ->assertJsonCount(1, 'records')
            ->assertJsonPath('hasActive', true);

        $this->actingAs($ada)
            ->getJson(route('kinetix.export-runs.index', ['current_team' => 2]))
            ->assertOk()
            ->assertJsonCount(1, 'records')
            ->assertJsonPath('hasActive', false);

        $this->actingAs($ada)
            ->postJson(route('kinetix.export-runs.cancel', ['current_team' => 2, 'run' => $inOne]))
            ->assertNotFound();
    }

    public function test_the_download_link_is_held_to_the_runs_team(): void
    {
        $ada     = $this->member([1, 2]);
        $inTwo   = $this->completedRun($ada, 2);
        $inThree = $this->completedRun($ada, 3);

        // No team in the link: it is opened from a notification, maybe while
        // working in another of the user's teams.
        $this->actingAs($ada)->get(route('kinetix.export-runs.download', $inTwo))->assertOk();

        // Started in a team the user has since left.
        $this->actingAs($ada)->get(route('kinetix.export-runs.download', $inThree))->assertNotFound();
    }

    public function test_a_team_the_user_does_not_belong_to_lists_nothing(): void
    {
        $ada = $this->member([1]);
        $this->makeRun($ada, 3, ReportRunStatus::Pending);

        $response = $this->actingAs($ada)->getJson(route('kinetix.export-runs.index', ['current_team' => 3]));

        $this->assertContains($response->status(), [403, 404]);
    }

    /**
     * @param list<int> $teams
     */
    private function member(array $teams): EhUser
    {
        $user = EhUser::create(['name' => 'Member']);
        $user->teams()->attach($teams);

        return $user;
    }

    private function onTeam(int $teamId): void
    {
        request()->setRouteResolver(fn () => tap(
            new Route('GET', '{current_team}/anything', []),
            fn (Route $route) => $route->bind(request())->setParameter('current_team', (string) $teamId),
        ));
    }

    private function makeRun(EhUser $user, int $teamId, ReportRunStatus $status): ExportRun
    {
        return ExportRun::query()->forceCreate([
            'team_id'        => $teamId,
            'exporter_class' => EhWidgetExporter::class,
            'status'         => $status,
            'launched_by_id' => $user->id,
        ]);
    }

    private function completedRun(EhUser $user, int $teamId): ExportRun
    {
        $path = 'kinetix-exports/'.uniqid().'.csv';
        Storage::disk('local')->put($path, "name\nA");

        $run = $this->makeRun($user, $teamId, ReportRunStatus::Completed);
        $run->forceFill([
            'format'     => 'csv',
            'disk'       => 'local',
            'path'       => $path,
            'file_name'  => 'widgets.csv',
            'expires_at' => now()->addDays(7),
        ])->save();

        return $run;
    }
}
