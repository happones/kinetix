<?php

declare(strict_types=1);

namespace Happones\Kinetix\Exports;

use Happones\Kinetix\Actions\Action;
use Happones\Kinetix\Permissions\PermissionTeam;
use Happones\Kinetix\ReportsCenter\ReportRunStatus;
use Happones\Kinetix\Support\KinetixTeams;
use Happones\Kinetix\Tables\Columns\TextColumn;
use Happones\Kinetix\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The export history: each member's exports in the current team (the whole
 * team's with `viewAnyKinetixExportRuns`), with download, cancel and retry.
 *
 * An export's file holds the rows the user who started it could see, so a run
 * is the launcher's: download and cancel are theirs (or a viewAny holder's),
 * retry is theirs alone, since the new run would export as them. Download and
 * retry ask the exporter's own `authorize()` again, inside the run's team.
 */
class ExportRunController
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $runs = ExportRun::query()->forCurrentTeam()->visibleTo($user, $this->mayViewAny($user));

        $table = Table::make($runs->clone()->latest()->latest('id'))
            ->emptyStateHeading((string) __('kinetix.export_runs_empty'))
            ->columns([
                TextColumn::make('exporter_class')
                    ->label((string) __('kinetix.export_runs_export_column'))
                    ->formatStateUsing(static fn ($value, ExportRun $run): string => $run->exporter()?->exportLabel() ?? class_basename((string) $value)),
                TextColumn::make('status')
                    ->label((string) __('kinetix.report_runs_status_column'))
                    ->badge(),
                TextColumn::make('exported_rows')
                    ->label((string) __('kinetix.report_runs_rows_column')),
                TextColumn::make('failed_rows')
                    ->label((string) __('kinetix.export_runs_failed_column')),
                TextColumn::make('format')
                    ->label((string) __('kinetix.report_runs_format_column'))
                    ->formatStateUsing(static fn ($value): string => strtoupper((string) $value)),
                TextColumn::make('created_at')
                    ->label((string) __('kinetix.report_runs_started_column'))
                    ->dateTime(),
            ])
            ->recordActions([
                Action::make('download')
                    ->label((string) __('kinetix.download_export'))
                    ->icon('download')
                    ->iconButton()
                    ->url(static fn (ExportRun $run): string => route('kinetix.export-runs.download', ['run' => $run->getKey()]))
                    ->download()
                    ->visible(static fn (ExportRun $run): bool => $run->isDownloadable()),
                Action::make('cancel')
                    ->label((string) __('kinetix.cancel_run'))
                    ->icon('x')
                    ->iconButton()
                    ->color('danger')
                    ->request(static fn (ExportRun $run): string => route('kinetix.export-runs.cancel', ['run' => $run->getKey()]))
                    ->requiresConfirmation()
                    ->dispatch('export-runs-changed')
                    ->visible(static fn (ExportRun $run): bool => $run->status->isCancellable()),
                Action::make('retry')
                    ->label((string) __('kinetix.retry_run'))
                    ->icon('rotate-ccw')
                    ->iconButton()
                    ->request(static fn (ExportRun $run): string => route('kinetix.export-runs.retry', ['run' => $run->getKey()]))
                    ->dispatch('export-runs-changed')
                    ->visible(static fn (ExportRun $run): bool => $run->status->isRetryable() && $run->isLaunchedBy($user)),
            ]);

        return response()->json([
            ...$table->toArray(),
            // While nothing is queued or running the client polls far less often.
            'hasActive' => $runs->whereIn('status', array_map(
                static fn (ReportRunStatus $status): string => $status->value,
                ReportRunStatus::active(),
            ))->exists(),
        ]);
    }

    public function cancel(Request $request): JsonResponse
    {
        $run = $this->findRun($request);

        if (! $run->status->isCancellable()) {
            return response()->json(['message' => __('kinetix.export_run_not_cancellable')], 422);
        }

        $run->forceFill([
            'status'       => ReportRunStatus::Cancelled,
            'cancelled_at' => now(),
        ])->save();

        return response()->json(['status' => 'cancelled']);
    }

    public function retry(Request $request): JsonResponse
    {
        $user = $request->user();
        $run  = $this->findRun($request);

        // The new run exports as its launcher, with the launcher's rows.
        abort_unless($run->isLaunchedBy($user), 403);

        if (! $run->status->isRetryable()) {
            return response()->json(['message' => __('kinetix.export_run_not_retryable')], 422);
        }

        $exporter = $run->exporter();

        abort_if($exporter === null, 422);
        abort_unless($exporter->authorize($user), 403);
        abort_unless($this->relationStillReadable($exporter, $run, $user), 403);

        /** @var Model $user */
        $exporter->withContext($run->context ?? [])->export($user, $run->parameters ?? []);

        return response()->json(['status' => 'queued']);
    }

    public function download(Request $request): StreamedResponse
    {
        $user = $request->user();
        $run  = $this->findDownloadableRun($request);

        abort_unless($run->isDownloadable(), 404);

        $exporter = $run->exporter();

        abort_if($exporter === null, 404);
        abort_unless($this->allowedInItsTeam($exporter, $run, $user), 403);

        /** @var string $disk */
        $disk = $run->disk;
        /** @var string $path */
        $path = $run->path;

        abort_unless(str_starts_with($path, 'kinetix-exports/') && ! str_contains($path, '..'), 404);
        abort_unless(Storage::disk($disk)->exists($path), 404);

        return Storage::disk($disk)->download($path, (string) $run->file_name);
    }

    /**
     * Whether the user may see every member's exports in the team.
     */
    protected function mayViewAny(mixed $user): bool
    {
        return Gate::forUser($user)->allows('viewAnyKinetixExportRuns');
    }

    /**
     * A run of the current team the user may act on, or a 404: someone
     * else's run is not acknowledged to exist.
     */
    protected function findRun(Request $request): ExportRun
    {
        $user = $request->user();

        return ExportRun::query()
            ->forCurrentTeam()
            ->visibleTo($user, $this->mayViewAny($user))
            ->whereKey($request->route('run'))
            ->firstOrFail();
    }

    /**
     * The run behind a download link. The link carries no team (it is what
     * the notification sends, read later from any team), so the run is found
     * by id and held to its own team, which the user must belong to.
     */
    protected function findDownloadableRun(Request $request): ExportRun
    {
        $run = ExportRun::query()->whereKey($request->route('run'))->first();

        if ($run === null || $run->team_id === null || ! KinetixTeams::enabledFor(ExportRun::kinetixTeamModule())) {
            return $this->findRun($request);
        }

        $user = $request->user();

        abort_unless($user instanceof Model && KinetixTeams::userBelongsTo($user, $run->team_id), 404);

        $visible = PermissionTeam::run(
            $run->team_id,
            fn (): bool => $run->isLaunchedBy($user) || $this->mayViewAny($user),
            $user,
        );

        abort_unless($visible, 404);

        return $run;
    }

    /**
     * The exporter's own `authorize()`, asked inside the run's team so a role
     * the user holds there counts.
     */
    protected function allowedInItsTeam(Exporter $exporter, ExportRun $run, mixed $user): bool
    {
        return (bool) PermissionTeam::run(
            $run->team_id,
            static fn (): bool => $exporter->authorize($user),
            $user instanceof Model ? $user : null,
        );
    }

    /**
     * A relation manager's export reads its parent: the parent must still
     * exist and still be viewable, as when the export was first started.
     */
    protected function relationStillReadable(Exporter $exporter, ExportRun $run, mixed $user): bool
    {
        $sealed = ($run->parameters ?? [])['relation'] ?? null;

        if ($sealed === null) {
            return true;
        }

        $scope = RelationScope::open($sealed, $exporter::class);

        if ($scope === null) {
            return false;
        }

        $parent = $scope['parent']::query()->whereKey($scope['key'])->first();

        if ($parent === null) {
            return false;
        }

        return Gate::getPolicyFor($scope['parent']) === null
            || Gate::forUser($user)->allows('view', $parent);
    }
}
