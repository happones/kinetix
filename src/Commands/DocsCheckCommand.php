<?php

declare(strict_types=1);

namespace Happones\Kinetix\Commands;

use Happones\Kinetix\Docs\DocsManager;
use Happones\Kinetix\Docs\DocsPage;
use Happones\Kinetix\Docs\OpenApi\ApiReferences;
use Happones\Kinetix\Docs\OpenApi\ReferenceTranslations;
use Illuminate\Console\Command;

class DocsCheckCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'kinetix:docs-check {--strict : Also fail on untranslated pages}';

    /**
     * @var string
     */
    protected $description = 'Check the docs: links to pages and headings that don\'t exist, and pages each language is missing';

    public function handle(DocsManager $docs, ApiReferences $references): int
    {
        $prefix  = '/'.trim((string) config('kinetix.docs.routes.prefix', 'docs'), '/').'/';
        $broken  = [];
        $missing = [];

        foreach ($docs->locales() as $locale) {
            // Every page's URL with the heading ids it carries.
            $targets = [];
            $pages   = [];

            foreach ($docs->sections($locale) as $section) {
                foreach ($section->pages as $page) {
                    $html = $docs->render($page)->html;
                    $url  = $docs->url($section->key, $page->slug);

                    preg_match_all('/\sid="([^"]+)"/', $html, $ids);
                    $targets[$url] = array_flip($ids[1]);
                    $pages[]       = [$page, $url, $html];

                    if ($page->fallback) {
                        $missing[$locale][] = $this->nameOf($page, $docs);
                    }
                }
            }

            foreach ($pages as [$page, $url, $html]) {
                // A fallback page is checked in its own language.
                if ($page->fallback) {
                    continue;
                }

                preg_match_all('/href="([^"]+)"/', $html, $links);

                foreach ($links[1] as $href) {
                    $href = html_entity_decode($href);

                    if (str_starts_with($href, '#')) {
                        $path     = $url;
                        $fragment = substr($href, 1);
                    } elseif (str_starts_with($href, $prefix)) {
                        $path     = strtok($href, '#') ?: $href;
                        $fragment = str_contains($href, '#') ? substr($href, strpos($href, '#') + 1) : '';
                    } else {
                        continue;
                    }

                    if (! isset($targets[$path]) || ($fragment !== '' && ! isset($targets[$path][$fragment]))) {
                        $broken[] = [$locale, $this->nameOf($page, $docs), $href];
                    }
                }
            }
        }

        // A document that can't be read leaves its section empty without a
        // word on the page: say why here.
        $unreadable   = [];
        $untranslated = [];

        foreach ($references->all() as $section => $reference) {
            $problem = $references->problem($reference);

            if ($problem !== null) {
                $unreadable[] = [$section, $problem];

                continue;
            }

            // A language someone started translating the API to.
            foreach ($docs->locales() as $locale) {
                $translations = ReferenceTranslations::read(ReferenceTranslations::path($docs->path(), $locale, $section));
                $texts        = $translations->exists ? $translations->missing($references->document($reference)?->texts() ?? []) : [];

                if ($texts !== []) {
                    $untranslated[] = [$locale, $section, count($texts)];
                }
            }
        }

        if ($unreadable !== []) {
            $this->error(count($unreadable).' OpenAPI document(s) could not be read:');
            $this->table(['Section', 'Problem'], $unreadable);
        }

        if ($broken !== []) {
            $this->error(count($broken).' broken link(s):');
            $this->table(['Language', 'Page', 'Link'], $broken);
        }

        foreach ($missing as $locale => $files) {
            $this->warn("[{$locale}] ".count($files).' page(s) not translated yet, served in '.$docs->fallbackLocale().':');

            foreach ($files as $file) {
                $this->line("  {$file}");
            }
        }

        if ($untranslated !== []) {
            $this->warn('API reference texts not translated yet (kinetix:docs-translate {locale} lists them):');
            $this->table(['Language', 'Section', 'Texts'], $untranslated);
        }

        if ($broken === [] && $missing === [] && $unreadable === [] && $untranslated === []) {
            $this->info('The docs check out: every link lands, every page is translated.');
        }

        return $broken !== [] || $unreadable !== [] || ($this->option('strict') && [...$missing, ...$untranslated] !== []) ? self::FAILURE : self::SUCCESS;
    }

    /**
     * The page's file; for a generated one, its address in the docs.
     */
    private function nameOf(DocsPage $page, DocsManager $docs): string
    {
        return $page->openApi
            ? rtrim("{$page->section}/{$page->slug}", '/').' (API reference)'
            : ltrim(substr($page->path, strlen($docs->path())), '/');
    }
}
