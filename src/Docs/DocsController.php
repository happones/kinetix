<?php

declare(strict_types=1);

namespace Happones\Kinetix\Docs;

use Happones\Kinetix\Docs\OpenApi\ApiConsole;
use Happones\Kinetix\Docs\OpenApi\Exports\ReferenceExports;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The docs pages: `/{prefix}` opens the first section, `/{prefix}/{section}`
 * its landing page (or its first page), `/{prefix}/{section}/{page}` a page,
 * all rendered into the host's `docs.view` page, which mounts `<KinetixDocs>`.
 * `/{prefix}/search.json` feeds the search box, and an API reference is also
 * `/{prefix}/{section}/postman.json` and `openapi.json`.
 */
class DocsController
{
    /**
     * Resolved per call, not injected: a route keeps its controller instance
     * between requests, and the manager is per request (scoped).
     */
    protected function docs(): DocsManager
    {
        return app(DocsManager::class);
    }

    public function index(): RedirectResponse
    {
        $first = array_key_first($this->docs()->readableSections());

        abort_if($first === null, 404);

        return redirect($this->docs()->url($first));
    }

    public function section(Request $request): Response|RedirectResponse
    {
        $section = $this->docs()->readableSections()[(string) $request->route('section')] ?? abort(404);
        $landing = $section->landing();

        if ($landing === null) {
            return redirect($this->docs()->url($section->key, $section->pages[0]->slug));
        }

        return $this->render($request, $section, $landing);
    }

    public function show(Request $request): Response
    {
        $section = $this->docs()->readableSections()[(string) $request->route('section')] ?? abort(404);
        $slug    = (string) $request->route('page');
        $page    = $slug === '' ? null : $this->docs()->find($section->key, $slug);

        return $this->render($request, $section, $page ?? abort(404));
    }

    /**
     * The page's endpoints as forms, for the console that tries them.
     */
    public function requests(Request $request, ApiConsole $console): JsonResponse
    {
        $section = (string) $request->route('section');
        $page    = $this->docs()->readable($section) ? $this->docs()->find($section, (string) $request->route('page')) : null;
        $forms   = $page !== null ? $console->forms($page, $request) : null;

        abort_if($forms === null, 404);

        return response()->json($forms, headers: ['Vary' => 'Accept-Language, Cookie']);
    }

    /**
     * An API reference as a file: `/docs/api/postman.json`, `openapi.json`.
     */
    public function download(Request $request, ReferenceExports $exports): HttpResponse
    {
        $section = (string) $request->route('section');
        $format  = (string) $request->route('format');

        // Whoever can't open the section isn't told there is a file of it.
        abort_unless($this->docs()->readable($section) && in_array($format, $exports->formats($section), true), 404);

        $file = $exports->make($section, $format, request: $request);

        abort_if($file === null, 404);

        return response($file['content'], 200, [
            'Content-Type'           => 'application/json',
            'Content-Disposition'    => 'attachment; filename="'.$file['name'].'"',
            'Vary'                   => 'Accept-Language, Cookie',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $locale = $this->docs()->locale();

        return response()
            ->json(['data' => $this->docs()->searchIndex($locale, $request)])
            ->header('Content-Language', $locale)
            ->header('Vary', 'Accept-Language, Cookie');
    }

    protected function render(Request $request, DocsSection $section, DocsPage $page): Response
    {
        $rendered = $this->docs()->render($page, $request);
        $position = array_search($page, $section->pages, true);
        $link     = fn (?DocsPage $other): ?array => $other === null ? null : [
            'title' => $other->title,
            'url'   => $this->docs()->url($section->key, $other->slug),
        ];
        $title = $page->isLanding() ? $section->title : "{$page->title} · {$section->title}";

        return Inertia::render((string) config('kinetix.docs.view', 'Kinetix/Docs'), [
            'docs' => [
                'sections' => array_values(array_map(fn (DocsSection $each): array => [
                    'key'    => $each->key,
                    'title'  => $each->title,
                    'url'    => $this->docs()->url($each->key),
                    'active' => $each->key === $section->key,
                ], $this->docs()->readableSections())),
                'section'    => ['key' => $section->key, 'title' => $section->title, 'downloads' => $this->downloads($section)],
                'navigation' => $this->navigation($section, $page),
                'page'       => [
                    'slug'        => $page->slug,
                    'title'       => $page->title,
                    'description' => $page->description,
                    'group'       => $page->group,
                    'html'        => $rendered->html,
                    'toc'         => $rendered->toc,
                    // An API reference: code beside the text, endpoints in the menu.
                    'layout'    => $page->openApi ? 'reference' : 'article',
                    'locale'    => $page->locale,
                    'fallback'  => $page->fallback,
                    'updatedAt' => $page->updatedAt() !== null ? date(DATE_ATOM, (int) $page->updatedAt()) : null,
                    'editUrl'   => $this->editUrl($page),
                    'console'   => app(ApiConsole::class)->of($page, $request),
                ],
                'previous'  => $link(is_int($position) ? ($section->pages[$position - 1] ?? null) : null),
                'next'      => $link(is_int($position) ? ($section->pages[$position + 1] ?? null) : null),
                'searchUrl' => $this->searchUrl(),
                'meta'      => [
                    'title'       => $title,
                    'description' => $page->description !== '' ? $page->description : $section->description,
                    'url'         => $request->url(),
                ],
            ],
        ])->withViewData(['kinetixDocs' => [
            'title'       => $title,
            'description' => $page->description !== '' ? $page->description : $section->description,
            'url'         => $request->url(),
        ]]);
    }

    /**
     * @return array<int, array{format: string, url: string}>
     */
    protected function downloads(DocsSection $section): array
    {
        return array_map(fn (string $format): array => [
            'format' => $format,
            'url'    => route(config('kinetix.docs.routes.name', 'docs.').'download', ['section' => $section->key, 'format' => $format], false),
        ], app(ReferenceExports::class)->formats($section->key));
    }

    /**
     * The search index's URL. The browser keeps the index by its URL, so what
     * a signed-in reader may search isn't left to whoever comes next.
     */
    protected function searchUrl(): string
    {
        $url    = route(config('kinetix.docs.routes.name', 'docs.').'search', [], false);
        $hidden = array_diff_key($this->docs()->sections(), $this->docs()->readableSections());

        return $hidden === [] ? $url : $url.'?v='.substr(md5(implode(',', array_keys($hidden))), 0, 8);
    }

    /**
     * The section's pages by group, groups in the order their first page
     * appears (the landing page heads an untitled group).
     *
     * @return array<int, array{title: string, pages: array<int, array{title: string, url: string, active: bool}>}>
     */
    protected function navigation(DocsSection $section, DocsPage $current): array
    {
        $groups = [];

        foreach ($section->pages as $page) {
            $groups[$page->group] ??= ['title' => $page->group, 'pages' => []];
            $groups[$page->group]['pages'][] = [
                'title'  => $page->title,
                'url'    => $this->docs()->url($section->key, $page->slug),
                'active' => $page === $current,
            ];
        }

        return array_values($groups);
    }

    /**
     * `docs.edit_url` with `{path}` replaced by the file's path inside the docs
     * directory: a link to edit the page on your code host.
     */
    protected function editUrl(DocsPage $page): ?string
    {
        $template = config('kinetix.docs.edit_url');

        if (! is_string($template) || $template === '' || $page->openApi) {
            return null;
        }

        return str_replace('{path}', ltrim(substr($page->path, strlen($this->docs()->path())), '/'), $template);
    }
}
