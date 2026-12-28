<?php

declare(strict_types=1);

namespace Happones\Kinetix\Support;

use Happones\Kinetix\Channels\ChannelWebhookLog;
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
     * The entries that should be on the scheduler with the current config:
     * each command line and its cadence.
     *
     * @return array<string, string> command line => cron expression
     */
    public static function expected(): array
    {
        $tasks = [];

        if (config('kinetix.exports.auto_prune', true)) {
            $tasks['kinetix:exports:prune'] = '0 0 * * *';
        }

        if (config('kinetix.reports_center.enabled', false)) {
            $tasks['kinetix:report-schedules:dispatch-due'] = '* * * * *';
            $tasks['kinetix:report-runs:prune']             = '0 0 * * *';
        }

        if (config('kinetix.reports.enabled', false)) {
            [$hour, $minute] = self::reportsTime();

            $tasks['kinetix:reports:send --frequency=daily']   = "{$minute} {$hour} * * *";
            $tasks['kinetix:reports:send --frequency=weekly']  = "{$minute} {$hour} * * 1";
            $tasks['kinetix:reports:send --frequency=monthly'] = "{$minute} {$hour} 1 * *";
        }

        if (config('kinetix.flows.enabled', false)) {
            $tasks['kinetix:flows:resume'] = '* * * * *';
        }

        if (config('kinetix.channels.enabled', false)) {
            $tasks['kinetix:channels:sync'] = '*/5 * * * *';
        }

        if (ChannelWebhookLog::enabled()) {
            $tasks['kinetix:channel-webhooks:prune'] = '0 0 * * *';
        }

        if (config('kinetix.api_logs.enabled', false)) {
            $tasks['kinetix:api-logs:prune'] = '0 0 * * *';
        }

        if (config('kinetix.webhooks.enabled', false)) {
            $tasks['kinetix:webhooks:prune'] = '0 0 * * *';
        }

        if (config('kinetix.activity.enabled', false) && config('kinetix.schedule.activity_prune', false)) {
            $tasks['kinetix:activity:prune'] = '0 0 * * *';
        }

        return $tasks;
    }

    /**
     * Put the expected entries on the scheduler.
     */
    public static function register(Schedule $schedule): void
    {
        $own = [];

        foreach (self::expected() as $line => $expression) {
            $event = $schedule->command($line)->name($line)->cron($expression)->withoutOverlapping()->onOneServer();

            $own[spl_object_id($event)] = true;

            $event->when(static function () use ($schedule, $line, &$own): bool {
                return ! self::scheduledByApp($schedule, $line, $own);
            });
        }
    }

    /**
     * Whether an entry on the scheduler other than Kinetix's own already does
     * the work of `$line`: it runs the same command and, when `$line` carries
     * an option (`--frequency=daily`), the same option or none at all (which
     * covers every value).
     *
     * @param array<int, true> $own spl_object_id()s of Kinetix's entries
     */
    public static function scheduledByApp(Schedule $schedule, string $line, array $own = []): bool
    {
        [$command, $option] = array_pad(explode(' ', $line, 2), 2, '');

        foreach ($schedule->events() as $event) {
            if (isset($own[spl_object_id($event)]) || ! self::runs($event, $command)) {
                continue;
            }

            if ($option === '') {
                return true;
            }

            // `['--frequency' => 'daily']` compiles to `--frequency='daily'`.
            $appLine    = str_replace(["'", '"'], '', (string) $event->command);
            $optionName = explode('=', $option, 2)[0];

            if (self::hasWord($appLine, $option) || ! str_contains($appLine, $optionName.'=')) {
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

        $byModule = [
            'reports_center' => ['kinetix:report-schedules:dispatch-due', 'kinetix:report-runs:prune'],
            'reports'        => ['kinetix:reports:send'],
            'flows'          => ['kinetix:flows:resume'],
            'channels'       => ['kinetix:channels:sync'],
            'api_logs'       => ['kinetix:api-logs:prune'],
            'webhooks'       => ['kinetix:webhooks:prune'],
        ];

        foreach ($byModule as $module => $moduleCommands) {
            if (config("kinetix.{$module}.enabled", false)) {
                array_push($commands, ...$moduleCommands);
            }
        }

        if (ChannelWebhookLog::enabled()) {
            $commands[] = 'kinetix:channel-webhooks:prune';
        }

        return $commands;
    }

    /**
     * `kinetix.schedule.reports_at` as [hour, minute]; 06:00 when unreadable.
     *
     * @return array{0: int, 1: int}
     */
    private static function reportsTime(): array
    {
        $time = config('kinetix.schedule.reports_at', '06:00');

        if (! is_string($time) || preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $time, $matches) !== 1) {
            return [6, 0];
        }

        return [(int) $matches[1], (int) $matches[2]];
    }

    private static function runs(Event $event, string $command): bool
    {
        return self::hasWord(str_replace(["'", '"'], '', (string) $event->command), $command);
    }

    private static function hasWord(string $line, string $word): bool
    {
        return preg_match('/(^|\s)'.preg_quote($word, '/').'($|\s)/', $line) === 1;
    }
}
