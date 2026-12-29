<?php

declare(strict_types=1);

namespace Happones\Kinetix\Docs\OpenApi;

use Happones\Kinetix\Docs\DocsManager;
use Happones\Kinetix\Docs\DocsPage;
use Happones\Kinetix\Docs\Placeholders;
use Happones\Kinetix\Support\ConfigCallback;
use Happones\Kinetix\Support\KinetixTeams;
use Happones\Kinetix\Tokens\KinetixTokens;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\UrlGenerationException;
use Illuminate\Support\Facades\Route;

/**
 * The console of an API reference: what a page tells `<KinetixDocs>` about it,
 * and the forms it fills in. The requests themselves go from the reader's
 * browser to the API: nothing is sent, or authorized, here.
 *
 * @internal
 */
final class ApiConsole
{
    public function __construct(private readonly DocsManager $docs, private readonly ApiReferences $references) {}

    /**
     * Null when the page has no endpoints to try.
     *
     * @return array{url: string, reader: string, tokens: bool, team: string|null, developersUrl: string|null}|null
     */
    public function of(DocsPage $page, Request $request): ?array
    {
        if (! $this->on($page)) {
            return null;
        }

        $user   = $request->user();
        $tokens = config('kinetix.tokens.enabled', false) && $user !== null && method_exists($user, 'createToken');

        return [
            'url'           => route(config('kinetix.docs.routes.name', 'docs.').'requests', ['section' => $page->section, 'page' => $page->slug], false),
            'reader'        => $user === null ? '' : substr(hash('sha256', $user::class.'|'.$user->getAuthIdentifier().'|'.KinetixTeams::currentRouteKey($request)), 0, 16),
            'tokens'        => $tokens,
            'team'          => $tokens ? $this->team($request) : null,
            'developersUrl' => $user !== null ? $this->developersUrl($request) : null,
        ];
    }

    /**
     * The page's endpoints as forms, by the id each has on the page.
     *
     * @return array<string, mixed>|null
     */
    public function forms(DocsPage $page, Request $request): ?array
    {
        $reference = $this->on($page) ? $this->references->get($page->section) : null;
        $document  = $reference !== null ? $this->references->document($reference) : null;
        $tag       = array_column($document?->tags() ?? [], null, 'slug')[$page->tag] ?? null;

        if ($reference === null || $document === null || $tag === null) {
            return null;
        }

        $lines = ReferenceTranslations::read(ReferenceTranslations::path($this->docs->path(), $this->docs->locale(null), $reference->section));
        $forms = (new RequestForms($document, static fn (string $text): string => Placeholders::mark($lines->translate($text))))->of($tag);
        $json  = Placeholders::fill(
            json_encode($forms, JSON_THROW_ON_ERROR),
            $this->docs->placeholders($request),
            static fn (string $value): string => substr(json_encode($value, JSON_THROW_ON_ERROR), 1, -1),
        );

        /** @var array<string, mixed> */
        return json_decode($json, true, flags: JSON_THROW_ON_ERROR);
    }

    private function on(DocsPage $page): bool
    {
        $reference = $page->openApi && $page->tag !== null ? $this->references->get($page->section) : null;

        return $reference !== null && $this->references->console($reference);
    }

    /**
     * The team a token made now acts on; null when the app's tokens aren't
     * tied to one, so the console doesn't claim it.
     */
    private function team(Request $request): ?string
    {
        $tied = KinetixTokens::sealPrefix() !== null || (string) config('kinetix.tokens.team_column') !== '';
        $team = $tied && config('kinetix.teams', false) ? KinetixTeams::currentTeamOrNull($request) : null;
        $name = $team?->getAttribute((string) config('kinetix.team_switcher.name_attribute', 'name'));

        return is_scalar($name) && (string) $name !== '' ? (string) $name : null;
    }

    private function developersUrl(Request $request): ?string
    {
        $setting  = config('kinetix.docs.reference.developers');
        $callback = ConfigCallback::resolve($setting);

        if ($callback !== null) {
            $url = $callback($request);

            // A link: never `javascript:`.
            return is_string($url) && preg_match('#^(https?://|/(?!/))#i', $url) === 1 ? $url : null;
        }

        $route = is_string($setting) ? Route::getRoutes()->getByName($setting) : null;

        if ($route === null) {
            return null;
        }

        $team = array_intersect($route->parameterNames(), KinetixTeams::teamParametersOf($route));

        try {
            return route($setting, array_fill_keys($team, KinetixTeams::currentRouteKey($request)));
        } catch (UrlGenerationException) {
            // Nobody's team, or a parameter of the app's own.
            return null;
        }
    }
}
