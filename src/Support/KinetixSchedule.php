<?php

declare(strict_types=1);

namespace Happones\Kinetix\Support;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;

/**
 * The maintenance commands Kinetix puts on the app's scheduler (they run as
 * long as the app runs `schedule:run`), each only while its module is on.
 *
 * `kinetix.schedule.enabled` false leaves every one to the app. A command the
 * app schedules itself is skipped here at run time, so it never runs twice.
 * The activity prune deletes an audit trail, so it waits for
 * `kinetix.schedule.activity_prune`.
 *
 * @internal
 */
final class KinetixSchedule
{
    /**
     * The commands that should be on the scheduler with the current config,
     * and how often: `everyMinute` or `daily`.
     *
     * @return array<string, 'everyMinute'|'daily'>
     */
    public static function expected(): array
    {
        $tasks = [];

        if (config('kinetix.exports.auto_prune', true)) {
            $tasks['kinetix:exports:prune'] = 'daily';
        }

        if (config('kinetix.reports_center.enabled', false)) {
            $tasks['kinetix:report-schedules:dispatch-due'] = 'everyMinute';
            $tasks['kinetix:report-runs:prune']             = 'daily';
        }

        if (config('kinetix.api_logs.enabled', false)) {
            $tasks['kinetix:api-logs:prune'] = 'daily';
        }

        if (config('kinetix.webhooks.enabled', false)) {
            $tasks['kinetix:webhooks:prune'] = 'daily';
        }

        if (config('kinetix.activity.enabled', false) && config('kinetix.schedule.activity_prune', false)) {
            $tasks['kinetix:activity:prune'] = 'daily';
        }

        return $tasks;
    }

    /**
     * Put the expected commands on the scheduler.
     */
    public static function register(Schedule $schedule): void
    {
        foreach (self::expected() as $command => $frequency) {
            $event = $schedule->command($command)->name($command)->withoutOverlapping()->onOneServer();

            $frequency === 'everyMinute' ? $event->everyMinute() : $event->daily();

            $event->when(static fn (): bool => ! self::scheduledByApp($schedule, $command, $event));
        }
    }

    /**
     * Whether another entry on the scheduler (the app's own) runs `$command`.
     */
    public static function scheduledByApp(Schedule $schedule, string $command, ?Event $except = null): bool
    {
        foreach ($schedule->events() as $event) {
            if ($event !== $except && self::runs($event, $command)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The commands no entry on the scheduler runs: by default, every command
     * an enabled module needs.
     *
     * @param  list<string>|null $commands
     * @return list<string>
     */
    public static function missing(Schedule $schedule, ?array $commands = null): array
    {
        $missing = [];

        foreach ($commands ?? self::modules() as $command) {
            $scheduled = false;

            foreach ($schedule->events() as $event) {
                if (self::runs($event, $command)) {
                    $scheduled = true;

                    break;
                }
            }

            if (! $scheduled) {
                $missing[] = $command;
            }
        }

        return $missing;
    }

    /**
     * Every command an enabled module needs, whatever the schedule switches
     * say (the activity prune excepted: keeping the trail is a choice).
     *
     * @return list<string>
     */
    private static function modules(): array
    {
        $commands = ['kinetix:exports:prune'];

        if (config('kinetix.reports_center.enabled', false)) {
            $commands[] = 'kinetix:report-schedules:dispatch-due';
            $commands[] = 'kinetix:report-runs:prune';
        }

        if (config('kinetix.api_logs.enabled', false)) {
            $commands[] = 'kinetix:api-logs:prune';
        }

        if (config('kinetix.webhooks.enabled', false)) {
            $commands[] = 'kinetix:webhooks:prune';
        }

        return $commands;
    }

    private static function runs(Event $event, string $command): bool
    {
        $line = (string) $event->command;

        return preg_match('/(^|[\s\'"])'.preg_quote($command, '/').'($|[\s\'"])/', $line) === 1;
    }
}
