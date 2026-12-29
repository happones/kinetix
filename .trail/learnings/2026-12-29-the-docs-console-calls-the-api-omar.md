---
title: "The docs console calls the API from the reader's browser, and forgets its token when the person or the team changes"
author: Omar
date: 2026-12-29
branch: main
cost: { minutes: 55, tokens: 560470 }
id: l-f7c5f7a1
scope: repo
status: active
src: agent
touches:
  - CHANGELOG.md
  - config/kinetix.php
  - docs/docs.md
  - docs/locale.md
  - gallery/messages.en.json
  - gallery/specimens.ts
  - resources/boost/skills/kinetix-docs/SKILL.md
  - resources/boost/skills/kinetix-locale/SKILL.md
  - resources/js/components/Docs/DownloadMenu.vue
  - resources/js/components/KinetixDocs.vue
---

## Decided
- "Try it" sends the request from the browser with the reader's token and no cookies. The token stays in memory, tied to who is signed in and their team: signing in as someone else or switching team doesn't reload the page, so the console would name one team and use another team's token.
- A test token is made through the tokens endpoint that already exists, so the team seal, the scopes, the plan middleware and the impersonation guard apply without new code.
- The downloads leave the credentials empty, and an id with no example in the document empty too: running a whole collection would otherwise delete somebody's first record.

## Tried and ruled out
- A server proxy for the requests: it opens the server to calling any address, and the API log would show the server as the client.
- `referrerPolicy: no-referrer` with `mode: same-origin` to look like an outside client: Chromium still sends `Origin` on a POST. With `statefulApi()`, Sanctum then asks for the session's CSRF token (419 on Laravel 12; Laravel 13 lets it through by `Sec-Fetch-Site`, which hides the problem). A marked request loses `Origin` in a middleware on the `api` group instead.

## Watch out
- The OpenAPI download has to drop what only the excluded paths used: tags with their descriptions, security schemes, an operation's own servers and callbacks. Pruning the schemas isn't enough.
- A GET of a JSON:API sent with `Accept: application/json` gets a 406. Running the collection against a real API found it; the schema check didn't.

In the code: `src/Docs/OpenApi/ApiConsole.php`, `src/Docs/Middleware/ServeConsoleRequest.php`, `src/Docs/OpenApi/Exports/OpenApiExport.php`, `resources/js/composables/useKinetixApiConsole.ts`.
