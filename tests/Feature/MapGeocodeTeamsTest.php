<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Forms\Components\MapPicker;
use Happones\Kinetix\Tests\Concerns\ResolvesTeamRoutes;
use Happones\Kinetix\Tests\TestCase;
use Spatie\Permission\PermissionServiceProvider;

/**
 * With teams on, a map field's address search lives under the team's URL and
 * its token holds only there: one minted in one team (empresa) searches
 * nothing in another.
 */
class MapGeocodeTeamsTest extends TestCase
{
    use ResolvesTeamRoutes;

    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), PermissionServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('cache.default', 'array');
        $app['config']->set('kinetix.teams', true);
        $app['config']->set('kinetix.maps.geocoder', 'ours');
        $app['config']->set('kinetix.maps.geocoders.ours', ['driver' => FixedGeocoder::class]);
    }

    private function token(): string
    {
        return (string) MapPicker::make('location')->toData('create')?->mapConfig['geocodeToken'];
    }

    public function test_a_token_searches_in_its_own_team_only(): void
    {
        $this->actingAs(new UploadUser(['id' => 7, 'current_team_id' => 5]));
        $this->withTeamSegment('5');
        $token = $this->token();

        $this->getJson(route('kinetix.forms.geocode', ['current_team' => '5', 'token' => $token, 'q' => 'Centro']))
            ->assertOk()
            ->assertJsonPath('results.0.label', 'Centro (en)');

        $this->actingAs(new UploadUser(['id' => 7, 'current_team_id' => 6]));
        $this->getJson(route('kinetix.forms.geocode', ['current_team' => '6', 'token' => $token, 'q' => 'Centro']))
            ->assertForbidden();
    }

    public function test_another_user_cannot_use_the_token(): void
    {
        $this->actingAs(new UploadUser(['id' => 7, 'current_team_id' => 5]));
        $this->withTeamSegment('5');
        $token = $this->token();

        $this->actingAs(new UploadUser(['id' => 8, 'current_team_id' => 5]));
        $this->getJson(route('kinetix.forms.geocode', ['current_team' => '5', 'token' => $token, 'q' => 'Centro']))
            ->assertForbidden();
    }
}
