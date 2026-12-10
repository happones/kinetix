<?php

declare(strict_types=1);

namespace Happones\Kinetix\ReportsCenter;

use Happones\Kinetix\Actions\Action;
use Happones\Kinetix\Permissions\PermissionTeam;
use Happones\Kinetix\Support\KinetixTeams;
use Happones\Kinetix\Tables\Columns\ProgressColumn;
use Happones\Kinetix\Tables\Columns\TextColumn;
use Happones\Kinetix\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Lists report runs (status/progress/download/cancel/retry) and drives the
 * ad-hoc launch/cancel/retry/download actions.
 */
class ReportRunController
{
    public function __construct(protected ReportRunDispatcher $dispatcher) {}

    public function index(): JsonResponse
    {
        Gate::authorize('viewKinetixReportsCenter');

        $classes = $this->runnableClasses();
        $runs    = ReportRun::query()->forCurrentTeam()->whereIn('report_class', $classes);

        $table = Table::make($runs->clone()->latest())
            ->columns([
                TextColumn::make('report_class')
                    ->label((string) __('kinetix.report_runs_report_column'))
                    ->formatStateUsing(fn ($value) => (new $value)->label()),
                // Only when a listed report asks for parameters.
                ...($this->anyAsksParameters($classes) ? [
                    TextColumn::make('parameters')
                        ->label((string) __('kinetix.report_runs_parameters_column'))
                        ->state(fn (ReportRun $run): ?string => $this->describeParameters($run))
                        ->wrap(),
                ] : []),
                TextColumn::make('status')
                    ->label((string) __('kinetix.report_runs_status_column'))
                    ->badge(),
                TextColumn::make('processed_rows')
                    ->label((string) __('kinetix.report_runs_rows_column')),
                ProgressColumn::make('percent')
                    ->label((string) __('kinetix.report_runs_progress_column'))
                    ->formatStateUsing(fn ($value) => $value === null ? null : $value.'%')
                    ->color(fn ($value, $record) => $record->status->getColor()),
                TextColumn::make('format')
                    ->label((string) __('kinetix.report_runs_format_column'))
                    ->formatStateUsing(fn ($value) => strtoupper((string) $value)),
                TextColumn::make('created_at')
                    ->label((string) __('kinetix.report_runs_started_column'))
                    ->dateTime(),
            ])
            ->recordActions([
                Action::make('download')
                    ->label((string) __('kinetix.download_export'))
                    ->icon('download')
                    ->iconButton()
                    ->url(fn (ReportRun $run) => route('kinetix.report-runs.download', $run))
                    ->download()
                    ->visible(fn (ReportRun $run) => $run->isDownloadable()),
                Action::make('cancel')
                    ->label((string) __('kinetix.cancel_run'))
                    ->icon('x')
                    ->iconButton()
                    ->color('danger')
                    ->request(fn (ReportRun $run) => route('kinetix.report-runs.cancel', $run))
                    ->requiresConfirmation()
                    ->visible(fn (ReportRun $run) => $run->status->isCancellable()),
                Action::make('retry')
                    ->label((string) __('kinetix.retry_run'))
                    ->icon('rotate-ccw')
                    ->iconButton()
                    ->request(fn (ReportRun $run) => route('kinetix.report-runs.retry', $run))
                    // A run is about to be queued: the open list polls at full
                    // speed again (`kinetix:report-runs-changed`).
                    ->dispatch('report-runs-changed')
                    ->visible(fn (ReportRun $run) => $run->status->isRetryable()),
            ]);

        return response()->json([
            ...$table->toArray(),
            // Over the same rows the list shows: while nothing is queued or
            // running the client polls far less often.
            'hasActive' => $runs->whereIn('status', array_map(
                static fn (ReportRunStatus $status): string => $status->value,
                ReportRunStatus::active(),
            ))->exists(),
        ]);
    }

    /**
     * One report instance per class for the listed page: a schema whose
     * options come from a query is built once, not once per row.
     *
     * @var array<string, Report|null>
     */
    private array $listedReports = [];

    protected function describeParameters(ReportRun $run): ?string
    {
        return $this->listedReport($run->report_class)?->describeParameters($run->parameters ?? []);
    }

    /**
     * @param array<int, string> $classes
     */
    protected function anyAsksParameters(array $classes): bool
    {
        foreach ($classes as $class) {
            if (($this->listedReport($class)?->parameterSchema() ?? []) !== []) {
                return true;
            }
        }

        return false;
    }

    protected function listedReport(string $class): ?Report
    {
        return $this->listedReports[$class] ??= ReportAccess::instance($class);
    }

    public function launch(Request $request): JsonResponse
    {
        Gate::authorize('viewKinetixReportsCenter');

        try {
            $report = Report::fromToken((string) $request->input('report', ''));
        } catch (Throwable) {
            return response()->json(['message' => __('kinetix.report_invalid')], 422);
        }

        abort_unless($report->authorize($request->user()), 403);

        $run = $this->dispatcher->dispatch(
            report: $report,
            launchedBy: $request->user(),
            parameters: ReportParameters::validate($report, (array) $request->input('parameters', [])),
        );

        return response()->json(['status' => 'queued', 'run_id' => $run->id]);
    }

    public function cancel(Request $request): JsonResponse
    {
        Gate::authorize('viewKinetixReportsCenter');

        $run = $this->findRun($request);

        abort_unless(ReportAccess::allowsClass($run->report_class, $request->user()), 403);

        if (! $run->status->isCancellable()) {
            return response()->json(['message' => __('kinetix.report_run_not_cancellable')], 422);
        }

        $run->forceFill([
            'status'       => ReportRunStatus::Cancelled,
            'cancelled_at' => now(),
        ])->save();

        return response()->json(['status' => 'cancelled']);
    }

    public function retry(Request $request): JsonResponse
    {
        Gate::authorize('viewKinetixReportsCenter');

        $run = $this->findRun($request);

        if (! $run->status->isRetryable()) {
            return response()->json(['message' => __('kinetix.report_run_not_retryable')], 422);
        }

        $report = ReportAccess::instance($run->report_class);

        if ($report === null) {
            return response()->json(['message' => 'Unknown report class.'], 422);
        }

        // Both the requester and the user the run is launched as (and
        // delivered to) must still be allowed to run the report.
        abort_unless($report->authorize($request->user()), 403);
        abort_unless(ReportAccess::allowsInTeam($report, $run->launchedBy, $run->team_id), 403);

        $newRun = $this->dispatcher->dispatch(
            report: $report,
            launchedBy: $run->launchedBy,
            parameters: $run->parameters ?? [],
            reportScheduleId: $run->report_schedule_id,
            // The retry stays in the original run's tenant (already verified as
            // the caller's by findRun()).
            teamId: $run->team_id,
        );

        return response()->json(['status' => 'queued', 'run_id' => $newRun->id]);
    }

    public function download(Request $request): StreamedResponse
    {
        $run = $this->findDownloadableRun($request);

        // The link carries no team: the Reports Center is opened in the run's
        // own team, so a permission held there counts.
        abort_unless($this->opensInItsTeam($run, $request), 403);

        abort_unless($run->isDownloadable(), 404);
        abort_unless($this->mayRunInItsTeam($run, $request), 403);

        /** @var string $disk */
        $disk = $run->disk;
        /** @var string $path */
        $path = $run->path;

        return Storage::disk($disk)->download($path, (string) $run->file_name);
    }

    /**
     * The report classes among the current team's runs the viewer may run:
     * a report whose own `authorize()` refuses them is not listed, as its
     * download and cancel would 403.
     *
     * @return array<int, string>
     */
    protected function runnableClasses(): array
    {
        $user = request()->user();

        return ReportRun::query()->forCurrentTeam()->distinct()->pluck('report_class')
            ->filter(static fn (mixed $class): bool => is_string($class) && ReportAccess::allowsClass($class, $user))
            ->values()
            ->all();
    }

    /**
     * Whether `viewKinetixReportsCenter` lets the viewer in, asked inside the
     * run's team (whose membership findDownloadableRun() checked).
     */
    protected function opensInItsTeam(ReportRun $run, Request $request): bool
    {
        $user = $request->user();

        return (bool) PermissionTeam::run(
            $run->team_id,
            static fn (): bool => Gate::forUser($user)->allows('viewKinetixReportsCenter'),
            $user instanceof Model ? $user : null,
        );
    }

    /**
     * The download link carries no team, so the viewer is judged in the
     * run's own team (whose membership findDownloadableRun() checked).
     */
    protected function mayRunInItsTeam(ReportRun $run, Request $request): bool
    {
        if ($run->team_id === null) {
            return ReportAccess::allowsClass($run->report_class, $request->user());
        }

        $report = ReportAccess::instance($run->report_class);

        return $report !== null && ReportAccess::allowsInTeam($report, $request->user(), $run->team_id);
    }

    protected function findRun(Request $request): ReportRun
    {
        return ReportRun::query()->forCurrentTeam()->whereKey($request->route('run'))->firstOrFail();
    }

    /**
     * The run behind a download link.
     *
     * That link carries no `{current_team}` — it is what the "report ready"
     * notification sends, and the notification is read later, from anywhere —
     * so scoping it to the active team broke it as soon as the reader switched
     * teams. The run is found by id and held to its OWN team instead: the
     * caller must belong to it. Runs without a team, and apps whose reports
     * are not team-scoped, keep the active-team lookup.
     */
    protected function findDownloadableRun(Request $request): ReportRun
    {
        $run = ReportRun::query()->whereKey($request->route('run'))->first();

        if ($run === null || $run->team_id === null || ! KinetixTeams::enabledFor(ReportRun::kinetixTeamModule())) {
            return $this->findRun($request);
        }

        abort_unless(KinetixTeams::userBelongsTo($request->user(), $run->team_id), 404);

        return $run;
    }
}
