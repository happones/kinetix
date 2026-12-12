<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Forms\Components\MapPicker;
use Happones\Kinetix\Settings\KinetixSettings;
use Happones\Kinetix\Settings\SettingsPage;
use Happones\Kinetix\Tests\TestCase;
use Illuminate\Support\Facades\Schema;

class OfficeSettingsPage extends SettingsPage
{
    public function schema(): array
    {
        return [MapPicker::make('office')->latitude('office_latitude')->longitude('office_longitude')];
    }

    public function group(): string
    {
        return 'company';
    }
}

/**
 * A settings page keeps a map point in one setting per coordinate and reads
 * it back into the field.
 */
class MapPickerSettingsTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('cache.default', 'array');
        $app['config']->set('kinetix.settings.enabled', true);
        $app['config']->set('kinetix.settings.pages', [OfficeSettingsPage::class]);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('kinetix_settings', function ($table) {
            $table->id();
            $table->unsignedBigInteger('team_id')->nullable()->index();
            $table->string('key');
            $table->text('value')->nullable();
            $table->boolean('encrypted')->default(false);
            $table->timestamps();
            $table->unique(['team_id', 'key']);
        });
    }

    public function test_a_point_is_saved_per_coordinate_and_read_back(): void
    {
        $page = new OfficeSettingsPage;

        $page->save(['office' => ['latitude' => 19.4326, 'longitude' => -99.1332]]);

        $this->assertEquals(19.4326, KinetixSettings::get('company.office_latitude'));
        $this->assertEquals(-99.1332, KinetixSettings::get('company.office_longitude'));
        $this->assertNull(KinetixSettings::get('company.office'));

        $values = $page->currentValues();
        $this->assertEquals(['office_latitude' => 19.4326, 'office_longitude' => -99.1332], $values);

        $this->assertSame(
            ['latitude' => 19.4326, 'longitude' => -99.1332, 'radius' => null],
            $page->form()->fill($values)->toArray()['data']['office'] ?? null,
        );
    }
}
