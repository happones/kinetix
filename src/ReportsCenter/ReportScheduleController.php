<?php

declare(strict_types=1);

namespace Happones\Kinetix\ReportsCenter;

use Happones\Kinetix\Actions\Action;
use Happones\Kinetix\Data\ReportScheduleData;
use Happones\Kinetix\Tables\Columns\TextColumn;
use Happones\Kinetix\Tables\Columns\ToggleColumn;
use Happones\Kinetix\Tables\Table;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Throwable;

/**
 * CRUD + listing for recurring/scheduled report definitions.
 */
class ReportScheduleController
{
    public function __construct(protected ReportRunDispatcher $dispatcher) {}

    public function index(): JsonResponse
    {
        Gate::authorize('viewKinetixReportsCenter');

        /** @var array<string, Report|null> $reports One instance per report class for the page. */
        $reports = [];
        $asks    = false;

        foreach (ReportSchedule::query()->forCurrentTeam()->distinct()->pluck('report_class') as $class) {
            $reports[$class] = ReportAccess::instance((string) $class);
            $asks            = $asks || ($reports[$class]?->parameterSchema() ?? []) !== [];
        }

        $table = Table::make(ReportSchedule::query()->forCurrentTeam()->latest())
            ->columns([
                TextColumn::make('report_class')
                    ->label((string) __('kinetix.report_runs_report_column'))
                    ->formatStateUsing(fn ($value) => (new $value)->label()),
                TextColumn::make('frequency')
                    ->label((string) __('kinetix.report_schedule_frequency'))
                    ->formatStateUsing(fn ($value) => $value instanceof ReportFrequency
                        ? $value->getLabel()
                        : (ReportFrequency::tryFrom((string) $value)?->getLabel() ?? (string) $value)),
                // Only when a listed report asks for parameters.
                ...($asks ? [
                    TextColumn::make('parameters')
                        ->label((string) __('kinetix.report_runs_parameters_column'))
                        ->state(fn (ReportSchedule $schedule): ?string => ($reports[$schedule->report_class] ?? null)?->describeParameters($schedule->parameters ?? []))
                        ->wrap(),
                ] : []),
                ToggleColumn::make('enabled')
                    ->label((string) __('kinetix.report_schedule_enabled_column')),
                TextColumn::make('next_run_at')
                    ->label((string) __('kinetix.report_schedule_next_run_column'))
                    ->dateTime(),
                TextColumn::make('last_run_at')
                    ->label((string) __('kinetix.report_schedule_last_run_column'))
                    ->dateTime(),
            ])
            ->recordActions([
                Action::make('run-now')
                    ->label((string) __('kinetix.run_now'))
                    ->icon('play')
                    ->iconButton()
                    ->request(fn (ReportSchedule $schedule) => route('kinetix.report-schedules.run-now', $schedule)),
                Action::make('delete')
                    ->label((string) __('kinetix.delete'))
                    ->icon('trash')
                    ->iconButton()
                    ->color('danger')
                    ->request(fn (ReportSchedule $schedule) => route('kinetix.report-schedules.destroy', $schedule), ['method' => 'delete'])
                    ->requiresConfirmation(),
            ]);

        return response()->json($table->toArray());
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('viewKinetixReportsCenter');

        $data = $this->validated($request);

        try {
            $report = Report::fromToken($data['report']);
        } catch (Throwable) {
            return response()->json(['message' => __('kinetix.report_invalid')], 422);
        }

        abort_unless($report->authorize($request->user()), 403);

        $reportClass = $report::class;

        $schedule = ReportSchedule::create([
            ...ReportSchedule::teamAttributes(),
            'report_class'         => $reportClass,
            'frequency'            => $data['frequency'],
            'parameters'           => ReportParameters::validate($report, $data['parameters'] ?? []),
            'enabled'              => $data['enabled']              ?? true,
            'notify_on_completion' => $data['notify_on_completion'] ?? false,
            'next_run_at'          => now(),
            'created_by_id'        => $request->user()?->getKey(),
        ]);

        return response()->json(ReportScheduleData::fromModel($schedule));
    }

    public function update(Request $request): JsonResponse
    {
        Gate::authorize('viewKinetixReportsCenter');

        $schedule = $this->findSchedule($request);

        $data = $request->validate([
            'frequency'            => ['required', 'string'],
            'parameters'           => ['nullable', 'array'],
            'enabled'              => ['boolean'],
            'notify_on_completion' => ['boolean'],
        ]);

        if (isset($data['parameters'])) {
            $report             = ReportAccess::instance($schedule->report_class);
            $data['parameters'] = $report === null
                ? Report::clientParameters($data['parameters'])
                : ReportParameters::validate($report, $data['parameters']);
        }

        $schedule->update($data);

        return response()->json(ReportScheduleData::fromModel($schedule->fresh()));
    }

    public function destroy(Request $request): JsonResponse
    {
        Gate::authorize('viewKinetixReportsCenter');

        $this->findSchedule($request)->delete();

        return response()->json(['status' => 'deleted']);
    }

    public function runNow(Request $request): JsonResponse
    {
        Gate::authorize('viewKinetixReportsCenter');

        $schedule = $this->findSchedule($request);
        $report   = ReportAccess::instance($schedule->report_class);

        // Both the requester and the creator the run is launched as (and
        // delivered to) must still be allowed to run the report.
        abort_unless($report !== null && $report->authorize($request->user()), 403);
        abort_unless(ReportAccess::allowsInTeam($report, $schedule->createdBy, $schedule->team_id), 403);

        $run = $this->dispatcher->dispatch(
            report: $report,
            launchedBy: $schedule->createdBy,
            parameters: $schedule->parameters ?? [],
            reportScheduleId: $schedule->id,
        );

        return response()->json(['status' => 'queued', 'run_id' => $run->id]);
    }

    protected function findSchedule(Request $request): ReportSchedule
    {
        return ReportSchedule::query()->forCurrentTeam()->whereKey($request->route('schedule'))->firstOrFail();
    }

    /**
     * @return array{report: string, frequency: string, parameters?: array<string, mixed>, enabled?: bool, notify_on_completion?: bool}
     */
    protected function validated(Request $request): array
    {
        return $request->validate([
            'report'               => ['required', 'string'],
            'frequency'            => ['required', 'string'],
            'parameters'           => ['nullable', 'array'],
            'enabled'              => ['boolean'],
            'notify_on_completion' => ['boolean'],
        ]);
    }

    /**
     * @return class-string<Report>
     */
    protected function classFromToken(string $token): string
    {
        return Report::fromToken($token)::class;
    }
}
