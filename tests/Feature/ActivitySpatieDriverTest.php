<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Activity\Concerns\LogsKinetixActivity;
use Happones\Kinetix\Activity\KinetixActivity;
use Happones\Kinetix\Data\ActivityData;
use Happones\Kinetix\Tests\TestCase;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Activitylog\ActivitylogServiceProvider;
use Spatie\Activitylog\Models\Activity as SpatieActivity;

class SpatieProduct extends Model
{
    use LogsKinetixActivity;

    protected $table = 'products';

    protected $guarded = [];
}

class SpatieActivityUser extends Authenticatable
{
    protected $table = 'users';

    public $timestamps = false;

    protected $guarded = [];
}

class ActivitySpatieDriverTest extends TestCase
{
    /**
     * @param  Application              $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), ActivitylogServiceProvider::class];
    }

    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('cache.default', 'array');
        $app['config']->set('kinetix.activity.enabled', true);
        $app['config']->set('kinetix.activity.driver', 'spatie');
        $app['config']->set('kinetix.activity.teams', false);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function ($table) {
            $table->increments('id');
            $table->string('name')->nullable();
        });

        Schema::create('products', function ($table) {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->timestamps();
        });

        // spatie/laravel-activitylog's table, with both majors' columns: v4
        // writes `batch_uuid`, v5 `attribute_changes`.
        Schema::create('activity_log', function ($table) {
            $table->bigIncrements('id');
            $table->string('log_name')->nullable();
            $table->text('description');
            $table->nullableMorphs('subject', 'subject');
            $table->string('event')->nullable();
            $table->nullableMorphs('causer', 'causer');
            $table->json('properties')->nullable();
            $table->json('attribute_changes')->nullable();
            $table->uuid('batch_uuid')->nullable();
            $table->timestamps();
        });
    }

    public function test_trait_logs_through_spatie_with_diff_and_causer(): void
    {
        $user = SpatieActivityUser::create(['name' => 'Editor']);
        $this->actingAs($user);

        $product = SpatieProduct::create(['name' => 'Widget']);
        $product->update(['name' => 'Widget Pro']);

        // Stored in spatie's table, not the native one.
        $this->assertSame(2, SpatieActivity::count());

        $updated = SpatieActivity::where('event', 'updated')->firstOrFail();
        $this->assertSame('Widget', $updated->properties['old']['name']);
        $this->assertSame('Widget Pro', $updated->properties['attributes']['name']);
        $this->assertSame($user->id, (int) $updated->causer_id);
    }

    public function test_query_normalizes_spatie_entries_to_the_kinetix_dto(): void
    {
        $this->actingAs(SpatieActivityUser::create(['name' => 'Editor']));
        $product = SpatieProduct::create(['name' => 'A']);

        $result = KinetixActivity::for($product);

        $this->assertSame(1, $result['pagination']['total']);
        $this->assertSame('created', $result['data'][0]->event);
        $this->assertSame('Editor', $result['data'][0]->causerName);
        $this->assertSame(SpatieProduct::class, $result['data'][0]->subjectType);
    }

    public function test_team_scoping_lives_in_properties_without_touching_spatie_schema(): void
    {
        config()->set('kinetix.activity.teams', true);

        // No current team → team-less entry; still readable in the global scope.
        $this->actingAs(SpatieActivityUser::create(['name' => 'Editor']));
        $product = SpatieProduct::create(['name' => 'A']);

        $this->assertNull(SpatieActivity::first()->properties['team_id'] ?? null);
        $this->assertSame(1, KinetixActivity::for($product)['pagination']['total']);
    }

    public function test_a_diff_kept_in_attribute_changes_is_shown(): void
    {
        // What spatie/laravel-activitylog v5 writes for an app's own
        // LogsActivity model: the diff in `attribute_changes`, not `properties`.
        $product = SpatieProduct::withoutEvents(fn () => SpatieProduct::create(['name' => 'B']));

        DB::table('activity_log')->insert([
            'log_name'          => 'default',
            'description'       => 'updated',
            'event'             => 'updated',
            'subject_type'      => SpatieProduct::class,
            'subject_id'        => $product->id,
            'properties'        => json_encode(['source' => 'app']),
            'attribute_changes' => json_encode(['old' => ['name' => 'A'], 'attributes' => ['name' => 'B']]),
            'created_at'        => now(),
            'updated_at'        => now(),
        ]);

        $entry = KinetixActivity::for($product)['data'][0];

        $this->assertSame(['name' => 'A'], $entry->changes['old']);
        $this->assertSame(['name' => 'B'], $entry->changes['attributes']);
    }

    public function test_a_row_without_attribute_changes_reads_under_strict_models(): void
    {
        $this->actingAs(SpatieActivityUser::create(['name' => 'Editor']));
        $product = SpatieProduct::create(['name' => 'A']);
        $product->update(['name' => 'B']);

        Model::preventAccessingMissingAttributes();

        try {
            // Selected without the column, as a v4 table or the native store is.
            $row = SpatieActivity::query()
                ->select(['id', 'event', 'description', 'causer_id', 'causer_type', 'subject_type', 'subject_id', 'properties', 'created_at'])
                ->where('event', 'updated')
                ->firstOrFail();

            $changes = ActivityData::fromModel($row)->changes;
        } finally {
            Model::preventAccessingMissingAttributes(false);
        }

        $this->assertSame(['name' => 'A'], $changes['old']);
        $this->assertSame(['name' => 'B'], $changes['attributes']);
    }
}
