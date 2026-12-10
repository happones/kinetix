<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Exports\ExportColumn;
use Happones\Kinetix\Exports\Exporter;
use Happones\Kinetix\Exports\ExportRun;
use Happones\Kinetix\Exports\Jobs\ExportProcessor;
use Happones\Kinetix\Exports\RelationScope;
use Happones\Kinetix\ReportsCenter\ReportRunStatus;
use Happones\Kinetix\Tests\TestCase;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use RuntimeException;

class EhTeam extends Model
{
    protected $table = 'teams';

    public $timestamps = false;

    protected $guarded = [];
}

class EhUser extends Authenticatable
{
    use Notifiable;

    protected $table = 'users';

    public $timestamps = false;

    protected $guarded = [];

    /**
     * @return BelongsToMany<EhTeam, $this>
     */
    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(EhTeam::class, 'team_user', 'user_id', 'team_id');
    }
}

class EhWidget extends Model
{
    protected $table = 'eh_widgets';

    public $timestamps = false;

    protected $guarded = [];
}

/** Exporting takes the `exportEhWidgets` ability. */
class EhWidgetExporter extends Exporter
{
    protected static ?string $model = EhWidget::class;

    public static function getColumns(): array
    {
        return [ExportColumn::make('name')];
    }

    public function ability(): ?string
    {
        return 'exportEhWidgets';
    }
}

/**
 * The opt-in export history: one run per export, listed, re-downloaded,
 * retried and cancelled by the member who started it, held to its team.
 */
class ExportHistoryTest extends TestCase
{
    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('queue.default', 'sync');
        $app['config']->set('kinetix.exports.history.enabled', true);
    }

    protected function setUp(): void
    {
        parent::setUp();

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
    }

    public function test_with_the_history_off_an_export_leaves_no_run_and_links_a_token(): void
    {
        config()->set('kinetix.exports.history.enabled', false);
        $user = EhUser::create(['name' => 'Ada']);
        EhWidget::create(['name' => 'A']);

        (new EhWidgetExporter)->export($user);

        $this->assertSame(0, ExportRun::query()->count());
        $this->assertStringContainsString('/exports/download', $this->notificationActions($user));
    }

    public function test_an_export_is_recorded_from_start_to_finish(): void
    {
        $user = EhUser::create(['name' => 'Ada']);
        EhWidget::create(['name' => 'A']);
        EhWidget::create(['name' => 'B']);

        (new EhWidgetExporter)->export($user, ['ids' => [1, 2]]);

        $run = ExportRun::query()->sole();

        $this->assertSame(ReportRunStatus::Completed, $run->status);
        $this->assertSame(2, $run->exported_rows);
        $this->assertSame(0, $run->failed_rows);
        $this->assertSame((string) $user->id, (string) $run->launched_by_id);
        $this->assertSame(['ids' => [1, 2]], $run->parameters);
        $this->assertNull($run->team_id);
        $this->assertSame('local', $run->disk);
        $this->assertTrue(Storage::disk('local')->exists((string) $run->path));
        $this->assertTrue($run->expires_at?->between(now()->addDays(6), now()->addDays(8)));
        $this->assertTrue($run->isDownloadable());

        // The notification opens the run, which lives as long as its file.
        $this->assertStringContainsString("/export-runs/{$run->id}/download", $this->notificationActions($user));
    }

    public function test_a_failed_export_marks_its_run_failed_without_the_exception_message(): void
    {
        $user = EhUser::create(['name' => 'Ada']);
        $run  = $this->makeRun($user, ['status' => ReportRunStatus::Running]);

        (new ExportProcessor(EhWidgetExporter::class, EhUser::class, $user->id, [], null, [], $run->id))
            ->failed(new RuntimeException('SELECT secret FROM customers'));

        $run->refresh();

        $this->assertSame(ReportRunStatus::Failed, $run->status);
        $this->assertSame(RuntimeException::class, $run->error_message);
    }

    public function test_a_run_cancelled_before_the_worker_starts_is_skipped(): void
    {
        $user = EhUser::create(['name' => 'Ada']);
        EhWidget::create(['name' => 'A']);
        $run = $this->makeRun($user, ['status' => ReportRunStatus::Cancelled]);

        (new ExportProcessor(EhWidgetExporter::class, EhUser::class, $user->id, [], null, [], $run->id))->handle();

        $this->assertSame(ReportRunStatus::Cancelled, $run->refresh()->status);
        $this->assertNull($run->path);
        $this->assertSame(0, $user->notifications()->count());
    }

    public function test_the_list_shows_a_member_only_their_own_exports(): void
    {
        $ada = EhUser::create(['name' => 'Ada']);
        $bob = EhUser::create(['name' => 'Bob']);
        $this->makeRun($ada, ['status' => ReportRunStatus::Completed]);
        $this->makeRun($bob, ['status' => ReportRunStatus::Pending]);

        $this->actingAs($ada)
            ->getJson(route('kinetix.export-runs.index'))
            ->assertOk()
            ->assertJsonCount(1, 'records')
            ->assertJsonPath('hasActive', false);

        Gate::define('viewAnyKinetixExportRuns', fn () => true);

        $this->actingAs($ada)
            ->getJson(route('kinetix.export-runs.index'))
            ->assertOk()
            ->assertJsonCount(2, 'records')
            ->assertJsonPath('hasActive', true);
    }

    public function test_only_the_launcher_downloads_an_export(): void
    {
        $ada = EhUser::create(['name' => 'Ada']);
        $bob = EhUser::create(['name' => 'Bob']);
        $run = $this->completedRun($ada);

        $this->actingAs($bob)->get(route('kinetix.export-runs.download', $run))->assertNotFound();
        $this->actingAs($ada)->get(route('kinetix.export-runs.download', $run))->assertOk()->assertDownload('widgets.csv');

        Gate::define('viewAnyKinetixExportRuns', fn () => true);

        $this->actingAs($bob)->get(route('kinetix.export-runs.download', $run))->assertOk();
    }

    public function test_a_download_asks_the_exporter_again(): void
    {
        $ada = EhUser::create(['name' => 'Ada']);
        $run = $this->completedRun($ada);

        Gate::define('exportEhWidgets', fn () => false);

        $this->actingAs($ada)->get(route('kinetix.export-runs.download', $run))->assertForbidden();
    }

    public function test_an_expired_or_missing_file_is_not_served(): void
    {
        $ada     = EhUser::create(['name' => 'Ada']);
        $expired = $this->completedRun($ada, ['expires_at' => now()->subMinute()]);
        $missing = $this->completedRun($ada, ['path' => 'kinetix-exports/gone.csv']);
        $outside = $this->completedRun($ada, ['path' => 'secrets/file.csv']);
        Storage::disk('local')->put('secrets/file.csv', 'x');

        $this->actingAs($ada)->get(route('kinetix.export-runs.download', $expired))->assertNotFound();
        $this->actingAs($ada)->get(route('kinetix.export-runs.download', $missing))->assertNotFound();
        $this->actingAs($ada)->get(route('kinetix.export-runs.download', $outside))->assertNotFound();
    }

    public function test_a_run_is_cancelled_while_it_is_active(): void
    {
        $ada     = EhUser::create(['name' => 'Ada']);
        $bob     = EhUser::create(['name' => 'Bob']);
        $pending = $this->makeRun($ada, ['status' => ReportRunStatus::Pending]);
        $done    = $this->completedRun($ada);

        $this->actingAs($bob)->postJson(route('kinetix.export-runs.cancel', $pending))->assertNotFound();
        $this->actingAs($ada)->postJson(route('kinetix.export-runs.cancel', $done))->assertStatus(422);
        $this->actingAs($ada)->postJson(route('kinetix.export-runs.cancel', $pending))->assertOk();

        $this->assertSame(ReportRunStatus::Cancelled, $pending->refresh()->status);
        $this->assertNotNull($pending->cancelled_at);
    }

    public function test_a_cancel_stops_a_running_export_at_the_next_chunk(): void
    {
        $user = EhUser::create(['name' => 'Ada']);
        EhWidget::create(['name' => 'A']);
        $run = $this->makeRun($user, ['status' => ReportRunStatus::Pending]);

        // Cancelled as the worker marks it running, before the first chunk.
        $job = new class(EhWidgetExporter::class, EhUser::class, $user->id, [], null, [], $run->id) extends ExportProcessor
        {
            protected function updateRun(array $attributes): void
            {
                parent::updateRun($attributes);

                if (($attributes['status'] ?? null) === ReportRunStatus::Running->value) {
                    parent::updateRun(['status' => ReportRunStatus::Cancelled->value]);
                }
            }
        };

        $job->handle();

        $run->refresh();
        $this->assertSame(ReportRunStatus::Cancelled, $run->status);
        $this->assertNull($run->path);
        $this->assertSame([], Storage::disk('local')->files('kinetix-exports'));
        $this->assertSame(0, $user->notifications()->count());
    }

    public function test_a_failed_export_is_retried_by_its_launcher_only(): void
    {
        Queue::fake();
        Gate::define('viewAnyKinetixExportRuns', fn () => true);
        $ada    = EhUser::create(['name' => 'Ada']);
        $bob    = EhUser::create(['name' => 'Bob']);
        $failed = $this->makeRun($ada, ['status' => ReportRunStatus::Failed, 'parameters' => ['ids' => [3]]]);
        $done   = $this->completedRun($ada);

        $this->actingAs($bob)->postJson(route('kinetix.export-runs.retry', $failed))->assertForbidden();
        $this->actingAs($ada)->postJson(route('kinetix.export-runs.retry', $done))->assertStatus(422);

        Gate::define('exportEhWidgets', fn () => false);
        $this->actingAs($ada)->postJson(route('kinetix.export-runs.retry', $failed))->assertForbidden();

        Gate::define('exportEhWidgets', fn () => true);
        $this->actingAs($ada)->postJson(route('kinetix.export-runs.retry', $failed))->assertOk();

        $retry = ExportRun::query()->latest('id')->first();
        $this->assertNotSame($failed->id, $retry?->id);
        $this->assertSame(['ids' => [3]], $retry?->parameters);
        $this->assertSame((string) $ada->id, (string) $retry?->launched_by_id);
        Queue::assertPushed(ExportProcessor::class);
    }

    public function test_a_cancel_after_the_last_chunk_wins_over_completion(): void
    {
        $user = EhUser::create(['name' => 'Ada']);
        EhWidget::create(['name' => 'A']);
        $run = $this->makeRun($user, ['status' => ReportRunStatus::Pending]);

        $job = new class(EhWidgetExporter::class, EhUser::class, $user->id, [], null, [], $run->id) extends ExportProcessor
        {
            protected function updateRun(array $attributes): void
            {
                if (($attributes['status'] ?? null) === ReportRunStatus::Completed->value) {
                    parent::updateRun(['status' => ReportRunStatus::Cancelled->value]);
                }

                parent::updateRun($attributes);
            }
        };

        $job->handle();

        $this->assertSame(ReportRunStatus::Cancelled, $run->refresh()->status);
        $this->assertSame([], Storage::disk('local')->files('kinetix-exports'));
        $this->assertSame(0, $user->notifications()->count());
    }

    public function test_a_relation_export_is_not_retried_once_its_parent_is_gone(): void
    {
        Queue::fake();
        $ada    = EhUser::create(['name' => 'Ada']);
        $parent = EhTeam::query()->create(['name' => 'Gone']);
        $sealed = RelationScope::seal($parent, 'widgets', EhWidgetExporter::class);
        $failed = $this->makeRun($ada, ['status' => ReportRunStatus::Failed, 'parameters' => ['relation' => $sealed]]);

        $parent->delete();

        $this->actingAs($ada)->postJson(route('kinetix.export-runs.retry', $failed))->assertForbidden();
        Queue::assertNothingPushed();
    }

    public function test_the_export_label_defaults_to_the_models_plural(): void
    {
        $this->assertSame('Eh Widgets', (new EhWidgetExporter)->exportLabel());
    }

    public function test_the_doctor_flags_the_history_without_its_table(): void
    {
        Schema::drop('kinetix_export_runs');

        $this->artisan('kinetix:doctor')
            ->expectsOutputToContain('kinetix_export_runs table is missing')
            ->assertFailed();
    }

    public function test_the_cleanup_is_scheduled_daily(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn ($event) => str_contains((string) $event->command, 'kinetix:exports:prune'));

        $this->assertCount(1, $events);
        $this->assertSame('0 0 * * *', $events->first()->expression);
    }

    #[DefineEnvironment('withoutAutoPrune')]
    public function test_the_cleanup_is_not_scheduled_when_switched_off(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn ($event) => str_contains((string) $event->command, 'kinetix:exports:prune'));

        $this->assertCount(0, $events);
    }

    /**
     * @param Application $app
     */
    protected function withoutAutoPrune($app): void
    {
        $app['config']->set('kinetix.exports.auto_prune', false);
    }

    public function test_the_cleanup_drops_expired_runs_and_files_no_link_opens(): void
    {
        config()->set('kinetix.exports.download_ttl', 60);
        $ada  = EhUser::create(['name' => 'Ada']);
        $disk = Storage::disk('local');

        $expired = $this->completedRun($ada, ['path' => 'kinetix-exports/expired.csv', 'expires_at' => now()->subMinute()]);
        $kept    = $this->completedRun($ada, ['path' => 'kinetix-exports/kept.csv']);
        $oldFail = $this->makeRun($ada, ['status' => ReportRunStatus::Failed, 'created_at' => now()->subDays(8)]);
        $newFail = $this->makeRun($ada, ['status' => ReportRunStatus::Failed]);

        foreach (['expired', 'kept', 'loose-old', 'loose-new'] as $name) {
            $disk->put("kinetix-exports/{$name}.csv", 'x');
        }

        foreach (['kept', 'loose-old'] as $name) {
            touch($disk->path("kinetix-exports/{$name}.csv"), now()->subHours(2)->getTimestamp());
        }

        $this->artisan('kinetix:exports:prune')->assertSuccessful();

        $this->assertNull(ExportRun::query()->find($expired->id));
        $this->assertNull(ExportRun::query()->find($oldFail->id));
        $this->assertNotNull(ExportRun::query()->find($kept->id));
        $this->assertNotNull(ExportRun::query()->find($newFail->id));
        $this->assertFalse($disk->exists('kinetix-exports/expired.csv'));
        $this->assertFalse($disk->exists('kinetix-exports/loose-old.csv'));
        $this->assertTrue($disk->exists('kinetix-exports/kept.csv'));
        $this->assertTrue($disk->exists('kinetix-exports/loose-new.csv'));
    }

    public function test_links_that_never_expire_keep_every_loose_file(): void
    {
        config()->set('kinetix.exports.download_ttl', null);
        config()->set('kinetix.exports.history.enabled', false);
        $disk = Storage::disk('local');
        $disk->put('kinetix-exports/old.csv', 'x');
        touch($disk->path('kinetix-exports/old.csv'), now()->subYear()->getTimestamp());

        $this->artisan('kinetix:exports:prune')->assertSuccessful();

        $this->assertTrue($disk->exists('kinetix-exports/old.csv'));
    }

    public function test_the_cleanup_runs_without_the_history_table(): void
    {
        config()->set('kinetix.exports.download_ttl', 60);
        Schema::drop('kinetix_export_runs');
        $disk = Storage::disk('local');
        $disk->put('kinetix-exports/old.csv', 'x');
        touch($disk->path('kinetix-exports/old.csv'), now()->subHours(2)->getTimestamp());

        $this->artisan('kinetix:exports:prune')->assertSuccessful();

        $this->assertFalse($disk->exists('kinetix-exports/old.csv'));
    }

    /**
     * @return string the notification's actions, as JSON
     */
    private function notificationActions(EhUser $user): string
    {
        $notification = $user->fresh()?->notifications()->first();

        $this->assertNotNull($notification);

        return (string) json_encode($notification->data['actions'] ?? [], JSON_UNESCAPED_SLASHES);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    private function makeRun(EhUser $user, array $attributes = []): ExportRun
    {
        return ExportRun::query()->forceCreate([
            'exporter_class' => EhWidgetExporter::class,
            'status'         => ReportRunStatus::Pending,
            'launched_by_id' => $user->id,
            ...$attributes,
        ]);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    private function completedRun(EhUser $user, array $attributes = []): ExportRun
    {
        $path = $attributes['path'] ?? 'kinetix-exports/'.uniqid().'.csv';

        if (str_starts_with((string) $path, 'kinetix-exports/') && ! str_contains((string) $path, 'gone')) {
            Storage::disk('local')->put((string) $path, "name\nA");
        }

        return $this->makeRun($user, [
            'status'     => ReportRunStatus::Completed,
            'format'     => 'csv',
            'disk'       => 'local',
            'path'       => $path,
            'file_name'  => 'widgets.csv',
            'expires_at' => now()->addDays(7),
            ...$attributes,
        ]);
    }
}
