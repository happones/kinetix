<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Support\KinetixSharedProps;
use Happones\Kinetix\Support\KinetixTeams;
use Happones\Kinetix\Tests\Concerns\ResolvesTeamRoutes;
use Happones\Kinetix\Tests\TestCase;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class SharedPropsTeam extends Model
{
    protected $table = 'teams';

    public $timestamps = false;

    protected $guarded = [];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}

class SharedPropsTeamUser extends Authenticatable
{
    protected $table = 'users';

    public $timestamps = false;

    protected $guarded = [];

    /**
     * @return BelongsToMany<SharedPropsTeam, $this>
     */
    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(SharedPropsTeam::class, 'team_user', 'user_id', 'team_id');
    }

    /**
     * @return BelongsTo<SharedPropsTeam, $this>
     */
    public function currentTeam(): BelongsTo
    {
        return $this->belongsTo(SharedPropsTeam::class, 'current_team_id');
    }
}

/**
 * An error page renders the shared props for the very URL that failed. When
 * that URL names a team that isn't the user's (another team, or a slug that
 * changed with the team's name), resolving the team there aborted 404 again,
 * inside the exception handler, and PHP ended the request with a fatal error.
 */
class SharedPropsForeignTeamTest extends TestCase
{
    use ResolvesTeamRoutes;

    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('kinetix.teams', true);
    }

    protected function defineRoutes($router): void
    {
        $router->middleware('web')->get('/{current_team}/dashboard', fn () => Inertia::render('Dashboard', [
            'team' => KinetixTeams::currentTeamKey(),
        ]));
    }

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->unsignedInteger('current_team_id')->nullable();
        });

        Schema::create('teams', function (Blueprint $table) {
            $table->increments('id');
            $table->string('slug');
        });

        Schema::create('team_user', function (Blueprint $table) {
            $table->unsignedInteger('team_id');
            $table->unsignedInteger('user_id');
        });

        SharedPropsTeam::create(['id' => 1, 'slug' => 'alpha']);
        SharedPropsTeam::create(['id' => 2, 'slug' => 'beta']);
    }

    public function test_the_error_page_for_another_teams_url_renders_with_the_shared_props(): void
    {
        $this->renderNotFoundAsAnInertiaPage();
        $this->actingAs($this->memberOfAlphaOnly());

        $response = $this->withHeader('X-Inertia', 'true')->get('/beta/dashboard');

        $response->assertNotFound();
        $this->assertSame('Error', $response->json('component'));
        $this->assertNull($response->json('props.kinetix_config.team_id'));
    }

    public function test_the_error_page_for_a_slug_that_no_longer_exists_renders_too(): void
    {
        $this->renderNotFoundAsAnInertiaPage();
        $this->actingAs($this->memberOfAlphaOnly());

        $response = $this->withHeader('X-Inertia', 'true')->get('/old-name/dashboard');

        $response->assertNotFound();
        $this->assertSame('Error', $response->json('component'));
    }

    public function test_a_prop_kept_between_visits_resolves_without_aborting_too(): void
    {
        // A once prop is resolved by Inertia after the share closure returned.
        config()->set('kinetix.shared_props.once', ['kinetix_probe']);
        Inertia::share('kinetix_probe', static fn (): mixed => KinetixSharedProps::once(
            'kinetix_probe',
            [],
            static fn (): int|string|null => KinetixTeams::currentTeamKey(),
        ));

        $this->renderNotFoundAsAnInertiaPage();
        $this->actingAs($this->memberOfAlphaOnly());

        $response = $this->withHeader('X-Inertia', 'true')->get('/beta/dashboard');

        $response->assertNotFound();
        $this->assertSame('Error', $response->json('component'));
        $this->assertNull($response->json('props.kinetix_probe'));
    }

    public function test_a_members_page_still_shares_its_team(): void
    {
        $this->actingAs($this->memberOfAlphaOnly());

        $response = $this->withHeader('X-Inertia', 'true')->get('/alpha/dashboard');

        $response->assertOk();
        $this->assertSame(1, $response->json('props.team'));
        $this->assertSame(1, $response->json('props.kinetix_config.team_id'));
    }

    public function test_the_lenient_read_is_null_for_another_team_and_the_strict_one_still_refuses(): void
    {
        $this->actingAs($this->memberOfAlphaOnly());
        $this->withTeamSegment('beta');

        $this->assertNull(KinetixTeams::currentTeamKeyOrNull());
        $this->assertNull(KinetixTeams::currentTeamOrNull());

        // Nothing was remembered for the refused team.
        $this->expectException(NotFoundHttpException::class);

        KinetixTeams::currentTeamKey();
    }

    public function test_the_lenient_read_is_null_for_a_bound_team_of_someone_else(): void
    {
        $this->actingAs($this->memberOfAlphaOnly());
        $this->withTeamSegment(SharedPropsTeam::query()->findOrFail(2));

        $this->assertNull(KinetixTeams::currentTeamKeyOrNull());

        $this->expectException(NotFoundHttpException::class);

        KinetixTeams::currentTeamKey();
    }

    public function test_the_lenient_read_of_a_members_team_is_the_team(): void
    {
        $this->actingAs($this->memberOfAlphaOnly());
        $this->withTeamSegment('alpha');

        $this->assertSame(1, KinetixTeams::currentTeamKeyOrNull());
        $this->assertSame(1, KinetixTeams::currentTeamOrNull()?->getKey());
        $this->assertSame(1, KinetixTeams::currentTeamKey());
    }

    public function test_the_strict_read_inside_a_lenient_one_is_lenient_and_aborts_again_after_it(): void
    {
        $this->actingAs($this->memberOfAlphaOnly());
        $this->withTeamSegment('beta');

        $this->assertNull(KinetixTeams::withoutAborting(
            static fn (): int|string|null => KinetixTeams::withoutAborting(static fn () => KinetixTeams::keyFor('settings')),
        ));

        $this->expectException(NotFoundHttpException::class);

        KinetixTeams::keyFor('settings');
    }

    /**
     * What a host's exception handler does: a 404 becomes the app's error
     * page, with the shared props (Inertia v3's `withSharedData()`).
     */
    private function renderNotFoundAsAnInertiaPage(): void
    {
        $handler = $this->app->make(ExceptionHandler::class);
        $this->assertInstanceOf(Handler::class, $handler);

        $handler->renderable(static fn (NotFoundHttpException $e, Request $request) => Inertia::render('Error', ['status' => 404])
            ->toResponse($request)
            ->setStatusCode(404));
    }

    private function memberOfAlphaOnly(): SharedPropsTeamUser
    {
        $user = SharedPropsTeamUser::query()->create(['name' => 'Member', 'current_team_id' => 1]);
        $user->teams()->attach(1);

        return $user;
    }
}
