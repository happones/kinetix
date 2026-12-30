---
name: kinetix-docs
description: "Technical documentation from markdown files: sections, grouped navigation, on-this-page rail, search, translations with a marked fallback, per-request placeholders and a link checker. Activates when writing docs pages under resources/docs, enabling kinetix.docs, mounting KinetixDocs, or wiring docs placeholders / the docs check in CI, or publishing an API reference from Scramble or an OpenAPI file."
license: MIT
metadata:
  author: happones
---

# Kinetix Docs Development

## When to Apply

Activate this skill when:
- Writing pages in `resources/docs/{locale}/{section}/{page}.md` (`kinetix.docs.path`).
- Turning on `kinetix.docs` or changing its routes, view, placeholders or cache.
- Mounting `<KinetixDocs>` or scaffolding the page (`kinetix:make-docs-page`).
- Checking the docs in CI (`kinetix:docs-check`).

## Documentation

Full details in `docs/docs.md` (https://happones.github.io/kinetix/docs). The
markdown syntax (callouts, code groups, highlighting) is in `docs/markdown.md`.

## Rules

- Docs are markdown files in the repo — never a database table.
- Routes are registered by Kinetix (`docs.index`, `docs.section`, `docs.show`,
  `docs.search`), public by default (`docs.routes.middleware = ['web']`), NOT
  team-scoped. Link with `route('docs.show', ['section' => 'guide', 'page' => 'install'])`.
- `index.md` = section landing page; front matter `section` (name), `order`
  (section order), `title`, `description`. Pages: `title`, `group`,
  `description`, `order`; an `NN-` file prefix orders without showing in the URL.
- Link pages by file (`[Setup](02-configure.md#env)`, `../api/auth.md`); they
  become page URLs. `README.md` and `_draft.md` are skipped.
- `{{ name }}` placeholders: `app_name`, `app_url`, `docs_url` built in; more via
  `docs.placeholders` as a CALLABLE ARRAY (`[Class::class, 'resolve']`, receives
  the Request) — never a closure (config:cache).
- Translations: same path under another locale directory; missing pages are
  served in `fallback_locale` and marked (`page.fallback`), never silently.
- API reference: `docs.openapi = ['api' => ['scramble' => 'default', 'include' => ['v1/*']]]`
  writes a landing page + one page per tag from the routes (needs `dedoc/scramble`,
  nothing to export). `include` is REQUIRED with Scramble: unlisted paths, and
  the schemas only they use, are never published. Cached until a
  `docs.reference.watch` file changes; no command after a deploy.
  From a file: `['api' => 'openapi.json']` (OpenAPI 3; YAML needs symfony/yaml).
- Its options: `include`, `exclude`, `title`, `group`, `locale`, `can` (Gate
  ability; denied = 404 and hidden from tabs and search), `samples`, `downloads`,
  `console`. One entry
  per API or version.
- Request examples: `docs.reference.samples` = `curl`, `php`, `javascript`,
  `python` or a class implementing `Docs\OpenApi\Samples\RequestSample`.
- Downloads: each page offers a Postman collection (`/docs/{section}/postman.json`,
  v2.1, folder per tag, credentials always empty) and the OpenAPI document
  (`openapi.json`). `docs.reference.downloads` (`[]` = off) or per section
  `downloads`; `docs.reference.postman` = callable array `(array $collection,
  string $section): array` to change it. Same `can` gate as the pages. In CI:
  `php artisan kinetix:docs-export {section} --format=postman|openapi --output=`.
- Try it: `docs.reference.console` (default `false`, or per section `console`)
  adds a console to each endpoint. Real requests from the reader's browser with
  their token (pasted, or a test token created there when `kinetix.tokens` is on
  and they are signed in; in memory only); writes are confirmed. No cookies are
  sent. `docs.reference.developers` = route name or callable array for the link to
  the page with `<KinetixDevelopers>`. An API on another domain needs CORS.
- Translate the API's texts: `php artisan kinetix:docs-translate es` fills
  `resources/docs/es/{section}/_openapi.json` (original => translation). Labels
  already follow the reader's language.
- Scramble's own page is `docs/api`: call `Scramble::ignoreDefaultRoutes()` when
  a section is named `api`.
- Written `index.md` / `{tag-slug}.md` in that section replace generated pages.
- Run `php artisan kinetix:docs-check` (`--strict` also fails untranslated pages;
  it also reports API documents that can't be read and untranslated API texts).

## Page

```vue
<script setup lang="ts">
import KinetixDocs from '@/components/kinetix/KinetixDocs.vue';
import type { KinetixDocsPayload } from '@/types/kinetix';

defineProps<{ docs: KinetixDocsPayload }>();
</script>

<template>
  <KinetixDocs :docs="docs" />
</template>
```

Below a fixed site header, pass its height: `<KinetixDocs :docs="docs" sticky-offset="5rem" />`
(sets `--kinetix-sticky-top`, which the rails and heading jumps read; a layout may set the
variable instead).

Text width: 48rem; `content-width="64rem"` (any CSS `max-width`, `"none"` for all the room) or the
`--kinetix-content-width` variable on a layout, shared with `<KinetixHelpArticle>`. An API reference
always takes the full width.

The root Blade view also receives `$kinetixDocs` (`title`, `description`, `url`)
for meta tags without JavaScript.
