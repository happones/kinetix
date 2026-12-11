<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Forms\Components\DatePicker;
use Happones\Kinetix\Forms\Components\DateRangePicker;
use Happones\Kinetix\Forms\Components\DateTimePicker;
use Happones\Kinetix\Forms\Components\MonthPicker;
use Happones\Kinetix\Forms\Components\TimePicker;
use Happones\Kinetix\Forms\Components\WeekPicker;
use Happones\Kinetix\Forms\Components\YearPicker;
use Happones\Kinetix\Support\KinetixTimezone;
use Happones\Kinetix\Support\WallTime;
use Happones\Kinetix\Tests\TestCase;

/**
 * The app's timezone is read in one place, and every picker takes the same
 * clock and locale options.
 */
class KinetixTimezoneTest extends TestCase
{
    public function test_the_app_zone_falls_back_to_utc_when_unknown(): void
    {
        config()->set('app.timezone', 'America/Mexico_City');
        $this->assertSame('America/Mexico_City', KinetixTimezone::default());
        $this->assertSame('America/Mexico_City', WallTime::storageZone());

        config()->set('app.timezone', 'Mars/Olympus');
        $this->assertSame('UTC', KinetixTimezone::default());

        config()->set('app.timezone', null);
        $this->assertSame('UTC', KinetixTimezone::default());
    }

    public function test_calendar_date_casts_are_told_apart_from_date_times(): void
    {
        foreach (['date', 'immutable_date', 'date:Y-m-d', 'immutable_date:d/m/Y'] as $cast) {
            $this->assertTrue(WallTime::isCalendarDateCast($cast), $cast);
        }

        foreach (['datetime', 'immutable_datetime', 'timestamp', 'datetime:Y-m-d', 'string', null, ['date']] as $cast) {
            $this->assertFalse(WallTime::isCalendarDateCast($cast), json_encode($cast) ?: '');
        }
    }

    public function test_every_picker_reads_the_clock_in_the_app_zone_unless_told(): void
    {
        config()->set('app.timezone', 'America/Mexico_City');

        $pickers = [
            DatePicker::make('a'),
            DateTimePicker::make('a'),
            DateRangePicker::make('a'),
            TimePicker::make('a'),
            MonthPicker::make('a'),
            YearPicker::make('a'),
            WeekPicker::make('a'),
        ];

        foreach ($pickers as $picker) {
            $this->assertSame('America/Mexico_City', $this->config($picker)['timezone'], $picker::class);
            $this->assertSame('Asia/Tokyo', $this->config($picker->timezone('Asia/Tokyo'))['timezone'], $picker::class);
        }

        foreach ([DatePicker::make('a'), DateTimePicker::make('a'), DateRangePicker::make('a'), MonthPicker::make('a'), WeekPicker::make('a')] as $picker) {
            $this->assertSame('fr', $this->config($picker->locale('fr'))['locale'], $picker::class);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function config(object $picker): array
    {
        $method = new \ReflectionMethod($picker, 'dateConfig');

        /** @var array<string, mixed> */
        return $method->invoke($picker);
    }
}
