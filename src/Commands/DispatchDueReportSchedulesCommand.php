<?php

declare(strict_types=1);

namespace Happones\Kinetix\Commands;

use Happones\Kinetix\ReportsCenter\ReportAccess;
use Happones\Kinetix\ReportsCenter\ReportRunDispatcher;
use Happones\Kinetix\ReportsCenter\ReportSchedule;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Fire every due `ReportSchedule`: dispatches a tracked `ReportRun` for it
 * and advances `next_run_at`. Run this from the scheduler — same "Kinetix
 * doesn't own cron, the host app does" convention as `kinetix:reports:send`:
 *
 *     $schedule->command('kinetix:report-schedules:dispatch-due')->everyMinute();
 */
class DispatchDueReportSchedulesCommand extends Command
{
    protected $signature = 'kinetix:report-schedules:dispatch-due';

    protected $description = 'Dispatch every due Kinetix report schedule';

    public function handle(ReportRunDispatcher $dispatcher): int
    {
        $due = ReportSchedule::query()
            ->where('enabled', true)
            ->where(function ($query) {
                $query->whereNull('next_run_at')->orWhere('next_run_at', '<=', now());
            })
            ->get();

        $dispatched = 0;

        foreach ($due as $schedule) {
            // Claimed before anything else: another `dispatch-due` (a second
            // server, or a second scheduler entry) that read the same due
            // schedule loses the claim and skips it, so a firing runs once.
            if (! $this->claim($schedule)) {
                continue;
            }

            $report = $schedule->report();

            // The creator must still be allowed to run the report: a role
            // lost since the schedule was saved stops the firing (the
            // schedule still advances, so it doesn't warn every minute).
            // Judged in the schedule's team: the console has no request team,
            // so a role held in that team must be read there.
            if (! ReportAccess::allowsInTeam($report, $schedule->createdBy, $schedule->team_id)) {
                Log::warning('Kinetix skipped a report schedule its creator may no longer run.', [
                    'schedule' => $schedule->id,
                    'report'   => $schedule->report_class,
                    'user'     => $schedule->created_by_id,
                ]);
                $this->warn("Schedule #{$schedule->id} skipped: its creator may no longer run {$schedule->report_class}.");

                continue;
            }

            $dispatcher->dispatch(
                report: $report,
                launchedBy: $schedule->createdBy,
                parameters: $schedule->parameters ?? [],
                reportScheduleId: $schedule->id,
                // Console run: no request to resolve the team from, so the run
                // inherits the schedule's tenant.
                teamId: $schedule->team_id,
            );

            ReportSchedule::query()->whereKey($schedule->getKey())->update(['last_run_at' => now()]);
            $dispatched++;
        }

        $this->info("{$dispatched} schedule".($dispatched === 1 ? '' : 's').' dispatched.');

        return self::SUCCESS;
    }

    /**
     * Move the schedule to its next firing (a one-off one is disabled), only
     * if it still holds the firing this run read: false when another run
     * claimed it first.
     */
    protected function claim(ReportSchedule $schedule): bool
    {
        $nextRunAt = $schedule->frequency->next(now());
        $readAt    = $schedule->getRawOriginal('next_run_at');

        $query = ReportSchedule::query()->whereKey($schedule->getKey())->where('enabled', true);

        $readAt === null
            ? $query->whereNull('next_run_at')
            : $query->where('next_run_at', $readAt);

        return $query->update([
            'next_run_at' => $nextRunAt,
            'enabled'     => $nextRunAt !== null,
        ]) === 1;
    }
}
