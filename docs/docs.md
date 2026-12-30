# Docs

Technical documentation for your app — guides, an API reference, a CLI manual —
written as markdown files in your repository and served as pages: sections,
grouped navigation, an "on this page" rail, search, previous/next links,
translations with a marked fallback, and values filled per reader.

The pages use [Kinetix markdown](/markdown): callouts, highlighted code with
copy buttons, tabbed code groups and scrollable tables all work.

::: tip Help Center or Docs?
The [Help Center](/help-center) is an in-app manual for signed-in users, with
articles gated by permission. Docs are pages anyone can read (or only signed-in
users, if you say so), organized in sections, at their own URLs — the kind of
documentation a developer opens in a new tab.
:::

---

## 1. Setup

```bash
php artisan kinetix:make-docs-page
```

It writes `resources/js/pages/Kinetix/Docs.vue` — a thin page that mounts
`<KinetixDocs>` — and a sample section in `resources/docs/` when the directory
is empty. Then turn the module on:

```php
// config/kinetix.php
'docs' => [
    'enabled' => true,
    // …
],
```

Kinetix registers the routes itself:

| Route | Name | |
|---|---|---|
| `GET /docs` | `docs.index` | opens the first section |
| `GET /docs/{section}` | `docs.section` | the section's landing page, or its first page |
| `GET /docs/{section}/{page}` | `docs.show` | a page |
| `GET /docs/search.json` | `docs.search` | the search index |

They're public (`['web']` middleware) and not team-scoped: the docs are the same
for every reader. Wrap the page in a layout that fits — a public one, or your
app layout if you make the docs private:

```php
'routes' => [
    'prefix'     => 'docs',
    'name'       => 'docs.',
    'middleware' => ['web', 'auth'],   // signed-in readers only
    'domain'     => null,              // e.g. 'docs.example.com'
],
```

## 2. Writing pages

```
resources/docs/
├── en/
│   ├── guide/
│   │   ├── index.md              → /docs/guide
│   │   ├── 01-install.md         → /docs/guide/install
│   │   └── 02-configure.md       → /docs/guide/configure
│   └── api/
│       └── authentication.md     → /docs/api/authentication
└── es/
    └── guide/
        └── 01-install.md         (the Spanish install page)
```

- **Sections** are the directories under each language. Their order comes from
  `docs.sections` when you set it, else from each section's `index.md`.
- **A section's `index.md`** is its landing page and names the section:

  ```md
  ---
  section: Guide
  title: Overview
  order: 1
  description: What this guide covers.
  ---
  ```

  `section` is the name in the header (falls back to `title`), `order` places
  the section among the others. Without an `index.md`, the section is named
  after its directory and `/docs/{section}` opens its first page.
- **Pages** are ordered by `order`, then file name — an `NN-` prefix orders
  them without showing in the URL — and grouped in the sidebar by `group`:

  ```md
  ---
  title: Install
  group: Basics
  description: Get the CLI running.
  ---
  ```

  Without a `title`, the first `# ` heading is used, then the file name.
  `description` shows under the title and as the page's meta description.
- Files named `README.md` or starting with `_` are skipped (drafts).

### Links between pages

Link to the markdown file, the way it works on a code host:

```md
See [configuration](02-configure.md#environment) and the
[authentication reference](../api/authentication.md).
```

Kinetix turns those into page URLs (`/docs/guide/configure#environment`).

### Placeholders

<code v-pre>{{ name }}</code> is filled in per request, in text and in code blocks alike:

```bash
curl {{ app_url }}/api/ping -H "Authorization: Bearer {{ token_prefix }}…"
```

`app_name`, `app_url` and `docs_url` are always there. Add your own with a
callable array that receives the request:

```php
// config/kinetix.php
'docs' => [
    'placeholders' => [App\Docs\Placeholders::class, 'resolve'],
],
```

```php
namespace App\Docs;

use Illuminate\Http\Request;

class Placeholders
{
    /**
     * @return array<string, string>
     */
    public static function resolve(Request $request): array
    {
        return [
            'team_slug' => $request->user()?->currentTeam?->slug ?? 'your-team',
            'api_url'   => url('/api/v1'),
        ];
    }
}
```

Values are escaped. A placeholder nobody fills stays as written.

## 3. Translations

Write every page in the fallback language (`docs.fallback_locale`, else
`app.fallback_locale`) and translate them one by one into `{locale}/` — the
same path. A reader gets the page in the app's current language when it
exists, else in the fallback one, **marked**: a notice says which language
they're reading, and the body carries its real `lang`. A page served in the
fallback language joins the translated name of its group.

The language follows the app (`app()->getLocale()`), so a language switcher
that sets it switches the docs too. `pt_BR` falls back to `pt`, then to the
fallback language.

## 4. Search

The search box (also on `/`) loads `/docs/search.json` once — every page's
title, headings and text in the reader's language — and searches in the
browser: every word must appear, accents and case don't matter, a word in a
title counts most, and a matching heading is where the result leads. Arrow
keys and Enter pick a result.

## 5. Checking the docs

```bash
php artisan kinetix:docs-check            # broken links fail it
php artisan kinetix:docs-check --strict   # untranslated pages fail it too
```

It renders every page in every language and reports links to pages or
headings that don't exist, and the pages each language is missing. Run it in
CI.

## 6. API reference

A section can be written from your API: a landing page (description, base URL,
authentication, every endpoint) and one page per resource, with each endpoint's
parameters, body and responses beside the code to call it. The menu lists the
endpoints of the open page, and the language a reader picks for one request is
the one shown in all of them.

### From your routes, with Scramble

[Scramble](https://scramble.dedoc.co) reads your routes, form requests and
resources, so there is nothing to write or export:

```bash
composer require dedoc/scramble
```

```php
'docs' => [
    'openapi' => [
        'api' => ['scramble' => 'default', 'include' => ['v1/*']],
    ],
],
```

`scramble` is the name of a Scramble API (`default`, or one of yours from
`Scramble::registerApi()`). **Only the paths in `include` are published**, and
only the schemas they use: without the list the section stays empty, and
`kinetix:docs-check` says so. `['*']` publishes all of them.

Generating takes a moment, so the document is kept in the cache until a file in
`docs.reference.watch` changes. An edit or a deploy shows up on the next visit,
with no command to run. Add your folders if your API lives outside `app`:

```php
'reference' => [
    'watch' => ['app', 'routes', 'database/migrations', 'composer.lock', 'modules'],
],
```

- A document written within a minute of an edit or a deploy is written once more
  after it, in case PHP was still running the code from before. If your servers
  take longer than that to reload PHP, run `php artisan cache:clear` once they did.
- Scramble reads the columns of your models from the database, so the first
  visit needs it migrated.
- The document is written for `app.url`, whatever address the visitor used.
- With `docs.cache.enabled` off, it's generated on every request.
- Scramble has a page of its own at `docs/api`. For a section named `api` under
  `/docs`, call `Scramble::ignoreDefaultRoutes()` in a service provider's
  `register()`. `kinetix:doctor` warns about it.

### From a file

Any OpenAPI 3 document works (relative to the project root). YAML needs
`symfony/yaml`:

```php
'openapi' => ['api' => 'openapi.json'],
```

A file is published whole unless you give it an `include` or `exclude`.

### Options

```php
'openapi' => [
    'api' => [
        'scramble' => 'default',        // or 'spec' => 'openapi.json'
        'include'  => ['v1/*'],         // paths, with or without the server's own (api/v1/*)
        'exclude'  => ['v1/admin/*'],
        'title'    => 'API v1',         // default: the document's title
        'group'    => 'Endpoints',      // menu heading over the resources
        'locale'   => 'en',             // the language it's written in; default: docs.fallback_locale
        'downloads' => ['postman'],     // default: docs.reference.downloads
        'console'  => true,             // default: docs.reference.console
        'can'      => 'read-api-docs',  // default: everyone the docs' middleware lets in
        'samples'  => ['curl', 'php'],  // default: docs.reference.samples
    ],
],
```

- **Several APIs or versions:** one entry each (`v1`, `v2`…), each a section with
  its own `title`.
- **`can`** names a Gate ability. Whoever doesn't have it gets a 404, and doesn't
  see the section in the tabs or in the search. For guests to be allowed, the
  ability has to accept a null user. An ability nobody defined lets nobody in.
- The reference is the same for every team, like the rest of the docs.

### Request examples

`docs.reference.samples` sets the languages and their order: `curl`, `php`
(Laravel's HTTP client), `javascript` (fetch) and `python` (requests). Python is
off by default. For another one, list a class of yours:

```php
use Happones\Kinetix\Docs\OpenApi\Samples\RequestSample;
use Happones\Kinetix\Docs\OpenApi\Samples\SampleRequest;

class GoSample implements RequestSample
{
    public function label(): string { return 'Go'; }

    public function language(): string { return 'go'; }

    public function code(SampleRequest $request): string
    {
        // $request->method, url, headers, body, files, credentialHeader…
    }
}
```

```php
'reference' => ['samples' => ['curl', 'php', GoSample::class]],
```

### Downloads: Postman and OpenAPI

Every page of the section has a **Download** menu with two files, written from
the same document as the pages:

- **Postman collection** (`/docs/api/postman.json`, format v2.1): a folder per
  resource, each endpoint with its parameters, body and example responses, in the
  reader's language.
- **OpenAPI document** (`/docs/api/openapi.json`).

The collection has the variables `base_url` and, depending on how your API
authenticates, `token`, `username` and `password`, or `api_key`. **The credentials
are always empty**: the reader fills them in, in their own tool. So are the ids in
an address (`:product`) your document gives no example of, so running the whole
collection doesn't delete somebody's first record. Importing the file again
updates the same collection.

```php
'reference' => [
    'downloads' => ['postman', 'openapi'], // an empty list turns them off
    'postman'   => [App\Docs\Collection::class, 'change'],
],
```

`downloads` can also go in one section (`'downloads' => false`). `postman` is a
callable array given the collection and the section's key, returning the collection
to send: a place to add scripts, variables or folders.

- The files carry only what the pages publish: the paths you list, the schemas
  they use and the first server. Webhooks and `x-` extensions are left out.
- A section with `can` gives its files to whoever has the ability, and a 404 to
  the rest. A tool that imports from the address needs a public section.

To write a file yourself, for a repository or a pipeline:

```bash
php artisan kinetix:docs-export api --output=postman/api.json
php artisan kinetix:docs-export api --format=openapi --language=es
```

Without `--output` the JSON is printed. The section can be left out when there is
only one.

### Trying an endpoint

Off by default. With it on, every endpoint has a **Try it** button that opens a
console: fill in the parameters and the body, send the request, read the answer.

```php
'reference' => [
    'console'    => true,              // or in one section: 'console' => true
    'developers' => 'developers.logs', // your page with <KinetixDevelopers>
],
```

**These are real requests to your real API**, sent by the reader's browser with
the reader's token. Your API authorizes them like any other client's. A request
that can change something (anything but `GET`, `HEAD` and `OPTIONS`) is confirmed
first, and an id your document gives no example of is left for the reader to fill
in.

- **The token.** The reader pastes one, or, when they are signed in and
  [developer tokens](/tokens) are on, creates a test token right there: same
  scopes, same `tokens.create_middleware`, and it ends the next day. It is kept in
  memory only: a reload, signing out or changing team forgets it. A token created
  there can be revoked from the console.
- **Teams.** A token created here belongs to the reader's current team, and the
  console names it, when your tokens are tied to a team (`tokens.team_column` or
  `tokens.team_ability`). Otherwise it names none, because the token acts on
  whatever your API decides.
- **The logs.** With `kinetix.api-log` on your API, these requests are logged like
  the rest. `developers` puts a link to that page beside each answer, for whoever
  is signed in: a route name (its team parameter is filled in) or a callable array
  given the request and returning the URL.
- **Your own session isn't used.** Cookies are never sent, so an answer is what
  another client would get. In an app with `statefulApi()`, a small middleware on
  the `api` group keeps Sanctum from asking these requests for a CSRF token.
- **An API on another domain** has to accept requests from the docs' domain
  (`config/cors.php` there); when it doesn't, the console says there was no answer.
  With `statefulApi()` there, leave the docs' domain out of `sanctum.stateful`.

The answer is shown as text, up to 200,000 characters; a file is only described.

### Other languages

The titles ("Request body", "Required"…) are in the reader's language, in the 8
Kinetix ships. The descriptions come from your code, in the language you wrote
them. To translate them:

```bash
php artisan kinetix:docs-translate es
```

It writes the texts to `resources/docs/es/api/_openapi.json`, with the original as
the key, like Laravel's `lang/es.json`:

```json
{
    "List products": "Listar productos",
    "The product's id.": ""
}
```

An empty text shows the original. Run it again when the API changes: it adds what's
new and keeps your work. A text whose original changed is a new one, so a
translation never describes what the API used to do. Addresses stay the same in
every language. `kinetix:docs-check --strict` fails while texts are missing.

### Your own pages

The generated pages behave like written ones (table of contents, search,
`{{ placeholders }}`, `docs-check`), and you can mix both:

- an `index.md` in `{locale}/api/` replaces the generated landing page;
- a written `{locale}/api/{tag}.md` replaces that resource's page (the slug is the
  tag name, slugged: `Order items` → `order-items`);
- other written pages in the section stay before the generated ones.

Nested objects open under their field, four levels deep; a schema that contains
itself is named, not opened again. Examples come from the document's
`example`/`examples`, else from each field's type.

## 7. The page

`DocsController` renders `docs.view` (default `Kinetix/Docs`) with one `docs`
prop (`KinetixDocsPayload` in `@/types/kinetix`):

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

### Below a fixed site header

The section's pages and the *On this page* list stick 1rem from the top of the
window as the reader scrolls. Inside a layout with a fixed header, give the
header's height so they stick below it; a heading reached from the list stops
below it too:

```vue
<KinetixDocs :docs="docs" sticky-offset="5rem" />
```

The prop sets the `--kinetix-sticky-top` CSS variable on the component, so a
layout can also set the variable itself (the help center's article rail reads
it as well):

```css
.site-with-fixed-header { --kinetix-sticky-top: 5rem; }
```

### Width of the text

A page's text is 48rem wide. `content-width` takes any CSS `max-width`, such as
`"64rem"`, or `"none"` for all the room between the side rails:

```vue
<KinetixDocs :docs="docs" content-width="64rem" />
```

It sets the `--kinetix-content-width` CSS variable, which the help center's
articles read too, so a layout can set it once for both. An API reference
always takes the full width.

`<KinetixDocs>` sets the document title and meta description. For crawlers
without JavaScript, the same values reach your root Blade view as
`$kinetixDocs` (`title`, `description`, `url`):

```blade
@isset($kinetixDocs)
  <meta name="description" content="{{ $kinetixDocs['description'] }}">
  <link rel="canonical" href="{{ $kinetixDocs['url'] }}">
@endisset
```

"Edit this page" appears when you set `docs.edit_url`:

```php
'edit_url' => 'https://github.com/acme/app/edit/main/resources/docs/{path}',
```

## Configuration

```php
'docs' => [
    'enabled'         => false,
    'path'            => null,          // resource_path('docs')
    'sections'        => null,          // ['guide', 'api'] to fix their order
    'locales'         => null,          // the language directories
    'fallback_locale' => null,          // app.fallback_locale
    'routes'          => [
        'enabled'    => true,
        'prefix'     => 'docs',
        'name'       => 'docs.',
        'middleware' => ['web'],
        'domain'     => null,
    ],
    'view'         => 'Kinetix/Docs',
    'placeholders' => null,             // [Class::class, 'method']
    'openapi'      => [],               // ['api' => 'openapi.json'], see API reference
    'reference'    => [
        'samples' => ['curl', 'php', 'javascript'],
        'downloads' => ['postman', 'openapi'],
        'postman' => null,
        'console' => false,
        'developers' => null,
        'watch'   => ['app', 'routes', 'database/migrations', 'composer.lock'],
    ],
    'edit_url'     => null,
    'cache'        => [
        'enabled' => true,              // rendered pages, keyed by path + mtime
        'store'   => null,              // the default store
    ],
],
```

Rendered pages are cached under their path and modification time, so an edit
shows up on the next request; the index of sections and pages is rebuilt once
per request.
