<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Tests\TestCase;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Orchestra\Testbench\Attributes\DefineEnvironment;

/**
 * Kinetix's maintenance commands (report schedules, prunes) only ran when the
 * app scheduled them itself, and nothing said when it hadn't: report
 * schedules never fired and logs, runs and export files grew forever.
 */
class KinetixScheduleTest extends TestCase
{
    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        // A test named like `*_switched_off_*` keeps the modules off; the
        // attribute environments run before this one.
        $modulesOn = ! str_contains($this->name(), 'switched_off');

        foreach (['reports_center', 'api_logs', 'webhooks', 'activity'] as $module) {
            $app['config']->set("kinetix.{$module}.enabled", $modulesOn);
        }
    }

    public function test_each_enabled_modules_commands_are_scheduled(): void
    {
        $events = $this->kinetixEvents();

        $this->assertSame([
            'kinetix:api-logs:prune'                => '0 0 * * *',
            'kinetix:exports:prune'                 => '0 0 * * *',
            'kinetix:report-runs:prune'             => '0 0 * * *',
            'kinetix:report-schedules:dispatch-due' => '* * * * *',
            'kinetix:webhooks:prune'                => '0 0 * * *',
        ], array_map(fn (Event $event): string => $event->expression, $events));

        foreach ($events as $event) {
            $this->assertTrue($event->withoutOverlapping);
            $this->assertTrue($event->onOneServer);
        }
    }

    #[DefineEnvironment('withActivityPrune')]
    public function test_the_activity_prune_waits_for_its_switch(): void
    {
        $this->assertArrayHasKey('kinetix:activity:prune', $this->kinetixEvents());
    }

    public function test_a_module_switched_off_schedules_nothing(): void
    {
        $this->assertSame(['kinetix:exports:prune'], array_keys($this->kinetixEvents()));
    }

    #[DefineEnvironment('withScheduleOff')]
    public function test_the_master_switch_leaves_every_command_to_the_app(): void
    {
        $this->assertSame([], $this->kinetixEvents());
    }

    public function test_a_command_the_app_schedules_itself_is_skipped_at_run_time(): void
    {
        $schedule = app(Schedule::class);
        $ours     = $this->kinetixEvents()['kinetix:api-logs:prune'];

        $this->assertTrue($ours->filtersPass($this->app));

        $schedule->command('kinetix:api-logs:prune --days=90')->dailyAt('03:00');

        $this->assertFalse($ours->filtersPass($this->app));
        $this->assertTrue($this->kinetixEvents()['kinetix:webhooks:prune']->filtersPass($this->app));
    }

    #[DefineEnvironment('withScheduleOff')]
    public function test_the_doctor_names_the_commands_nothing_schedules(): void
    {
        $this->artisan('kinetix:doctor')
            ->expectsOutputToContain('5 maintenance command(s) are not on the scheduler')
            ->expectsOutputToContain('kinetix:report-schedules:dispatch-due')
            ->expectsOutputToContain('the activity log is never pruned');
    }

    public function test_the_doctor_is_satisfied_when_they_are_scheduled(): void
    {
        $this->artisan('kinetix:doctor')
            ->expectsOutputToContain('maintenance commands are on the scheduler')
            ->doesntExpectOutputToContain('are not on the scheduler');
    }

    /**
     * @param Application $app
     */
    protected function withActivityPrune($app): void
    {
        $app['config']->set('kinetix.schedule.activity_prune', true);
    }

    /**
     * @param Application $app
     */
    protected function withScheduleOff($app): void
    {
        $app['config']->set('kinetix.schedule.enabled', false);
    }

    /**
     * Kinetix's own scheduler entries, by command, sorted.
     *
     * @return array<string, Event>
     */
    private function kinetixEvents(): array
    {
        $events = [];

        foreach (app(Schedule::class)->events() as $event) {
            if (is_string($event->description) && str_starts_with($event->description, 'kinetix:')) {
                $events[$event->description] = $event;
            }
        }

        ksort($events);

        return $events;
    }
}
