<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Support\CookieConsent;
use Happones\Kinetix\Tests\TestCase;
use Illuminate\Foundation\Application;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Lang;
use Inertia\Inertia;

/**
 * The bar's own text, optional cookie categories, and reading the visitor's
 * choice on the server.
 */
class CookieConsentCategoriesTest extends TestCase
{
    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('kinetix.cookie_consent.enabled', true);
        $app['config']->set('kinetix.cookie_consent.categories', [
            'necessary' => ['label' => 'cookies.necessary', 'required' => true, 'cookies' => ['XSRF-TOKEN']],
            'analytics' => ['description' => 'How the app is used.', 'services' => ['Google Analytics', ''], 'cookies' => ['_ga']],
            'bad key'   => ['label' => 'Dropped'],
        ]);
    }

    /**
     * @param Router $router
     */
    protected function defineRoutes($router): void
    {
        $router->middleware('web')->get('page', static fn () => Inertia::render('Page'));
        $router->middleware('web')->get('allows/{category}', static fn (string $category) => ['allowed' => CookieConsent::allows($category)]);
    }

    /**
     * @return array<string, mixed>
     */
    private function shared(): array
    {
        $props = $this->withHeaders(['X-Inertia' => 'true'])->get('page')->assertOk()->json('props.kinetix_cookie_consent');
        $this->assertIsArray($props);

        return $props;
    }

    public function test_the_message_is_kinetix_s_unless_the_app_names_one_translated(): void
    {
        $this->assertNull($this->shared()['message']);

        Lang::addLines(['cookies.banner' => 'We and our partners use cookies.'], 'en');
        Lang::addLines(['cookies.banner' => 'Nosotros y nuestros socios usamos cookies.'], 'es');
        config()->set('kinetix.cookie_consent.message', 'cookies.banner');

        $this->assertSame('We and our partners use cookies.', $this->shared()['message']);

        app()->setLocale('es');
        $this->assertSame('Nosotros y nuestros socios usamos cookies.', CookieConsent::shared()['message']);

        config()->set('kinetix.cookie_consent.message', 'Plain text works too.');
        $this->assertSame('Plain text works too.', CookieConsent::shared()['message']);
    }

    public function test_categories_reach_the_bar_translated_and_a_key_a_cookie_cannot_carry_is_left_out(): void
    {
        Lang::addLines(['cookies.necessary' => 'Strictly necessary'], 'en');

        $this->assertSame([
            [
                'key'         => 'necessary',
                'label'       => 'Strictly necessary',
                'description' => null,
                'required'    => true,
                'services'    => [],
                'cookies'     => ['XSRF-TOKEN'],
            ],
            [
                'key'         => 'analytics',
                'label'       => 'Analytics',
                'description' => 'How the app is used.',
                'required'    => false,
                'services'    => ['Google Analytics'],
                'cookies'     => ['_ga'],
            ],
        ], $this->shared()['categories']);

        $this->assertSame(['bad key'], CookieConsent::invalidCategoryKeys());
    }

    public function test_the_server_reads_the_choice_the_browser_wrote(): void
    {
        $allows = fn (string $category, ?string $cookie): bool => (bool) $this
            ->withUnencryptedCookies($cookie === null ? [] : ['kinetix_cookie_consent' => $cookie])
            ->get("allows/{$category}")
            ->assertOk()
            ->json('allowed');

        $this->assertTrue($allows('necessary', null), 'a required category is always allowed');
        $this->assertFalse($allows('analytics', null));
        $this->assertTrue($allows('analytics', 'accepted'));
        $this->assertFalse($allows('analytics', 'declined'));
        $this->assertTrue($allows('analytics', 'custom:analytics|marketing'));
        $this->assertFalse($allows('analytics', 'custom:marketing'));
        $this->assertFalse($allows('analytics', 'custom:analyticsx'));
    }

    public function test_the_doctor_names_category_keys_left_out(): void
    {
        Artisan::call('kinetix:doctor', ['--json' => true]);
        $findings = array_column((array) json_decode(Artisan::output(), true)['findings'], 'items', 'message');

        $this->assertSame(['bad key'], $findings['1 cookie_consent.categories key(s) left out of the bar'] ?? null);
    }
}
