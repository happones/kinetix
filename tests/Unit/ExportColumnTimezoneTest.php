<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Unit;

use Happones\Kinetix\Exports\ExportColumn;
use Happones\Kinetix\Tests\TestCase;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Application;

class EctRequest extends Model
{
    protected $guarded = [];

    protected $casts = [
        'received_at' => 'datetime',
        'due_on'      => 'date',
    ];
}

/**
 * `ExportColumn::timezone()` writes date-times in a zone (fixed, or per
 * record), never shifting calendar dates.
 */
class ExportColumnTimezoneTest extends TestCase
{
    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('app.timezone', 'UTC');
    }

    private function record(): EctRequest
    {
        return (new EctRequest)->setRawAttributes([
            'received_at' => '2026-12-12 01:30:00',
            'due_on'      => '2026-12-12',
            'raw_at'      => '2026-12-12 01:30:00',
            'zone'        => 'Asia/Tokyo',
        ]);
    }

    public function test_date_times_are_written_in_the_zone(): void
    {
        $state = ExportColumn::make('received_at')->timezone('America/Mexico_City')->getState($this->record());

        $this->assertSame('2026-12-11 19:30:00', $state->format('Y-m-d H:i:s'));
        $this->assertSame('America/Mexico_City', $state->getTimezone()->getName());
    }

    public function test_stored_strings_convert_and_the_formatter_sees_the_zoned_value(): void
    {
        $state = ExportColumn::make('raw_at')
            ->timezone(fn (Model $record): string => $record->getAttribute('zone'))
            ->formatStateUsing(fn (mixed $value): string => $value->format('Y-m-d H:i'))
            ->getState($this->record());

        $this->assertSame('2026-12-12 10:30', $state);
    }

    public function test_calendar_dates_and_unknown_zones_are_left_alone(): void
    {
        $record = $this->record();

        $this->assertSame('2026-12-12', ExportColumn::make('due_on')->timezone('America/Mexico_City')->getState($record)->format('Y-m-d'));
        $this->assertSame('2026-12-12 01:30:00', ExportColumn::make('raw_at')->timezone('Mars/Olympus')->getState($record));
        $this->assertSame('2026-12-12 01:30:00', ExportColumn::make('raw_at')->getState($record));
    }
}
