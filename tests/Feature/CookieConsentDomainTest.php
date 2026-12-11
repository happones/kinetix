<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Tests\TestCase;
use Illuminate\Foundation\Application;
use Illuminate\Routing\Router;
use Inertia\Inertia;

/** Answers with the domain the session cookie uses. */
class CcdSessionDomain
{
    public static function domain(): ?string
    {
        return config('session.domain');
    }
}

/**
 * The cookie consent choice can be saved for a whole domain, so a visitor who
 * chose on one subdomain is not asked again on the next.
 */
class CookieConsentDomainTest extends TestCase
{
    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('kinetix.cookie_consent.enabled', true);
    }

    /**
     * @param Router $router
     */
    protected function defineRoutes($router): void
    {
        $router->middleware('web')->get('page', static fn () => Inertia::render('Page'));
    }

    private function domain(): mixed
    {
        $props = $this->withHeaders(['X-Inertia' => 'true'])->get('page')->assertOk()->json('props.kinetix_cookie_consent');

        $this->assertIsArray($props);
        $this->assertArrayHasKey('domain', $props);

        return $props['domain'];
    }

    public function test_the_choice_stays_on_the_host_by_default(): void
    {
        $this->assertNull($this->domain());
    }

    public function test_a_configured_domain_is_shared_without_its_leading_dot(): void
    {
        config()->set('kinetix.cookie_consent.domain', ' .example.com ');

        $this->assertSame('example.com', $this->domain());
    }

    public function test_a_callback_can_reuse_the_session_domain(): void
    {
        config()->set('session.domain', '.example.com');
        config()->set('kinetix.cookie_consent.domain', [CcdSessionDomain::class, 'domain']);

        $this->assertSame('example.com', $this->domain());
    }

    public function test_a_value_that_is_not_a_host_name_is_dropped(): void
    {
        // It becomes a cookie attribute: `;` would start another one.
        config()->set('kinetix.cookie_consent.domain', 'example.com;secure');
        $this->assertNull($this->domain());

        config()->set('kinetix.cookie_consent.domain', 'Example.COM');
        $this->assertSame('example.com', $this->domain());
    }

    public function test_an_empty_answer_keeps_the_choice_on_the_host(): void
    {
        config()->set('kinetix.cookie_consent.domain', '');
        $this->assertNull($this->domain());

        config()->set('kinetix.cookie_consent.domain', [CcdSessionDomain::class, 'domain']);
        $this->assertNull($this->domain());
    }
}
