<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Forms\Components\DateTimePicker;
use Happones\Kinetix\Forms\Components\Grid;
use Happones\Kinetix\Forms\Components\Repeater;
use Happones\Kinetix\Forms\Components\TableRepeater;
use Happones\Kinetix\Forms\Components\TextInput;
use Happones\Kinetix\Forms\Form;
use Happones\Kinetix\Tests\TestCase;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Schema;

class RutEvent extends Model
{
    protected $table = 'rut_events';

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['slots' => 'array'];
    }

    /**
     * @return HasMany<RutSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(RutSession::class, 'event_id');
    }
}

class RutSession extends Model
{
    protected $table = 'rut_sessions';

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime'];
    }
}

class RutUser extends Authenticatable
{
    protected $table = 'users';

    public $timestamps = false;

    protected $guarded = [];
}

class RutLockedForm extends Form
{
    protected function buildSchema(): array
    {
        return [
            Repeater::make('slots')->schema([
                TextInput::make('name'),
                DateTimePicker::make('starts_at')->userTimezone('America/Mexico_City')->disabled(),
            ]),
        ];
    }
}

/**
 * A `->userTimezone()` date-time picker inside repeater rows: the rows are
 * shown in the user's zone and stored in app.timezone, through layouts,
 * nested repeaters, locked rows and a table repeater's per-row autosave.
 */
class RepeaterUserTimezoneTest extends TestCase
{
    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('app.timezone', 'UTC');
        $app['config']->set('auth.providers.users.model', RutUser::class);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table): void {
            $table->increments('id');
        });
        Schema::create('rut_events', function (Blueprint $table): void {
            $table->increments('id');
            $table->json('slots')->nullable();
        });
        Schema::create('rut_sessions', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('event_id');
            $table->string('name')->nullable();
            $table->timestamp('starts_at')->nullable();
        });
    }

    private function repeater(): Repeater
    {
        return Repeater::make('slots')->schema([
            TextInput::make('name'),
            Grid::make(2)->schema([
                DateTimePicker::make('starts_at')->userTimezone('America/Mexico_City'),
            ]),
            Repeater::make('breaks')->schema([
                DateTimePicker::make('at')->userTimezone('America/Mexico_City'),
            ]),
        ]);
    }

    public function test_rows_show_in_the_users_zone_and_store_utc(): void
    {
        $event = RutEvent::create(['slots' => [
            ['name' => 'Opening', 'starts_at' => '2026-12-10 01:48:00', 'breaks' => [['at' => '2026-12-10 03:00:00']]],
            ['name' => 'Late', 'starts_at' => null, 'breaks' => []],
        ]]);

        $form = Form::make($event)->schema([$this->repeater()])->fill($event);
        $rows = $form->toArray()['data']['slots'];

        // 01:48 UTC is 19:48 the day before in Mexico City, layouts and
        // nested repeaters included.
        $this->assertSame('2026-12-09T19:48', $rows[0]['starts_at']);
        $this->assertSame('2026-12-09T21:00', $rows[0]['breaks'][0]['at']);
        $this->assertNull($rows[1]['starts_at']);

        $rows[0]['starts_at']       = '2026-12-09T20:15';
        $rows[0]['breaks'][0]['at'] = '2026-12-09T22:30';

        $this->assertSame([
            ['name' => 'Opening', 'starts_at' => '2026-12-10 02:15:00', 'breaks' => [['at' => '2026-12-10 04:30:00']]],
            ['name' => 'Late', 'starts_at' => null, 'breaks' => []],
        ], $form->getState(['slots' => $rows])['slots']);
    }

    public function test_rows_filled_as_an_array_are_read_as_stored_ones(): void
    {
        $form = Form::make()->schema([$this->repeater()])
            ->fill(['slots' => [['name' => 'a', 'starts_at' => '2026-12-10 01:48:00', 'breaks' => []]]]);

        $this->assertSame('2026-12-09T19:48', $form->toArray()['data']['slots'][0]['starts_at']);
        $this->assertSame('2026-12-10 01:48:00', $form->getState()['slots'][0]['starts_at']);
    }

    public function test_a_locked_date_time_is_restored_from_the_stored_row(): void
    {
        $event = RutEvent::create(['slots' => [['name' => 'a', 'starts_at' => '2026-12-10 01:48:00']]]);
        $rows  = RutLockedForm::make($event)->fill($event)->toArray()['data']['slots'];

        $this->assertSame('2026-12-09T19:48', $rows[0]['starts_at']);

        $rows[0]['starts_at'] = '2030-01-01T00:00';
        $rows[0]['name']      = 'A!';

        $this->assertSame(
            [['name' => 'A!', 'starts_at' => '2026-12-10 01:48:00']],
            RutLockedForm::make($event->fresh())->getState(['slots' => $rows])['slots'],
        );
    }

    public function test_without_a_zone_the_rows_are_left_as_they_come(): void
    {
        $plain  = Repeater::make('slots')->schema([DateTimePicker::make('starts_at')]);
        $stored = [['starts_at' => '2026-12-10 01:48:00']];

        $this->assertSame($stored, $plain->hydrate($stored));
        $this->assertSame($stored, $plain->dehydrate($stored));

        $event = RutEvent::create([]);
        $event->sessions()->create(['starts_at' => '2026-12-10 01:48:00']);
        $relation = $event->sessions;

        // A relation's collection is not turned into arrays for nothing.
        $this->assertSame($relation, TableRepeater::make('sessions')->columns([DateTimePicker::make('starts_at')])->hydrate($relation));
    }

    public function test_a_relation_table_repeater_shows_its_rows_in_the_users_zone(): void
    {
        $event = RutEvent::create([]);
        $event->sessions()->create(['name' => 'a', 'starts_at' => '2026-12-10 01:48:00']);

        $field = TableRepeater::make('sessions')->relationship('sessions')
            ->columns([TextInput::make('name'), DateTimePicker::make('starts_at')->userTimezone('America/Mexico_City')]);
        $rows = Form::make($event)->schema([$field])->fill($event)->toArray()['data']['sessions'];

        $this->assertSame('2026-12-09T19:48', $rows[0]['starts_at']);
    }

    public function test_autosave_stores_the_users_time_in_utc(): void
    {
        $event = RutEvent::create([]);
        $token = TableRepeater::make('sessions')->relationship('sessions')->autosave()
            ->columns([TextInput::make('name'), DateTimePicker::make('starts_at')->userTimezone('America/Mexico_City')])
            ->toData('edit', $event)->autosaveToken;

        $this->actingAs(RutUser::create([]))
            ->postJson('/_kinetix/tables/table-repeater', [
                'token'  => $token,
                'values' => ['name' => 'a', 'starts_at' => '2026-12-09T19:48'],
            ])
            ->assertOk();

        $session = $event->sessions()->firstOrFail();
        $this->assertSame('2026-12-10 01:48:00', $session->starts_at->format('Y-m-d H:i:s'));

        $this->putJson('/_kinetix/tables/table-repeater', [
            'token'  => $token,
            'id'     => $session->getKey(),
            'values' => ['starts_at' => '2026-12-09T20:00'],
        ])->assertOk();

        $this->assertSame('2026-12-10 02:00:00', $session->fresh()->starts_at->format('Y-m-d H:i:s'));
    }

    public function test_autosave_without_a_zone_writes_what_it_gets(): void
    {
        $event = RutEvent::create([]);
        $token = TableRepeater::make('sessions')->relationship('sessions')->autosave()
            ->columns([DateTimePicker::make('starts_at')])
            ->toData('edit', $event)->autosaveToken;

        $this->actingAs(RutUser::create([]))
            ->postJson('/_kinetix/tables/table-repeater', ['token' => $token, 'values' => ['starts_at' => '2026-12-09 19:48:00']])
            ->assertOk();

        $this->assertSame('2026-12-09 19:48:00', $event->sessions()->firstOrFail()->starts_at->format('Y-m-d H:i:s'));
    }
}
