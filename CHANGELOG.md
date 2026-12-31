# Changelog

All notable changes to `kinetix` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

> **Published assets.** Kinetix publishes Vue components, stores, TypeScript
> types, translations and config into your app. When upgrading, re-publish with
> `--force` (`php artisan vendor:publish --tag=kinetix-components --force`, etc.)
> and review the entries below marked **(published)** for changes you may have
> customized locally.

## [Unreleased]

## [0.344.1] - 2026-12-31

The preview of a PDF template stays in view while you scroll its options.

### Fixed

- **PDF templates:** beside the controls, the preview of `<KinetixPdfTemplate>` stays in view while a long list of fields scrolls, and shrinks to fit the window. Before, it scrolled away and the last options were changed without seeing them **(published)**.
- **PDF templates:** a change reloads the preview where you were reading, not at the top of the document **(published)**.

### Added

- **PDF templates:** `sticky-offset` on `<KinetixPdfTemplate>`, or the `--kinetix-sticky-top` CSS variable on a layout, keeps the preview below a fixed header. See [The configurator component](docs/pdf-templates.md#_3-the-configurator-component).

### Upgrading

- Re-publish the components (`php artisan kinetix:upgrade`) and rebuild your frontend. If your layout has a fixed header, set `--kinetix-sticky-top` on it, or the preview goes under the header.

## [0.344.0] - 2026-12-31

"Use my location" on a map says when the device only knows roughly where it is.

### Added

- **Maps, approximate locations:** when the device may be off by more than 100 meters, as a computer without GPS can be, `MapPicker` still places the pin, but zooms out to show the whole margin and says "Your location is approximate (±5 km)" with what to do, until the pin moves. Set the limit with `kinetix.maps.precise_within`, or on one field with `->preciseWithin(20)`; `null` never warns. Saving isn't blocked **(published)**. See [Approximate locations](docs/maps.md#approximate-locations).

### Upgrading

- Re-publish the components, types and translations (`php artisan kinetix:upgrade` says how). Fields that offer "Use my location" start warning past 100 meters; to keep them as they were, set `'precise_within' => null` in the `maps` section of `config/kinetix.php`.

## [0.343.0] - 2026-12-30

A plan can change its price without its subscribers losing it, and two models that sign in, such as a `User` in the panel and a `Client` in a portal, no longer share what is kept for each account.

### Security

- **Connected accounts:** a Google or GitHub account linked by a `Client` no longer signs in as the `User` with the same id. Each model links its own, and the login finds only those of the model that signs in there. It needs the new migration.

### Added

- **Per-user data by account type:** accessibility preferences, announcements read or closed, tours, onboarding, alerts closed for good, completed wizards, saved views and connected accounts are stored with the model's type. A `Client` #1 and a `User` #1 no longer read or change each other's. One new migration per module.
- **Billing, plans with several prices:** a plan remembers the Stripe price you replace, in the new `other_prices` column. Its subscribers keep the plan and the price they signed up at, and the billing page shows them that price with a note **(published)**. `$plan->rememberPrice($id, $cycle, $amount)` adds any other one, such as a price in another currency. See [Change the price of a plan](docs/billing.md#change-the-price-of-a-plan).
- **Help center and docs, width of the text:** `content-width` on `<KinetixHelpArticle>` and `<KinetixDocs>`, or the `--kinetix-content-width` CSS variable on a layout. The default is still 48rem **(published)**.
- **`kinetix:doctor`:** it lists the Stripe prices with live subscriptions that no plan recognises.
- **`kinetix:doctor`:** with two account models it lists the tables that still lack the column, and the linked accounts that don't say which model linked them.

### Fixed

- **Billing, a replaced price:** a customer subscribed at a price their plan no longer sells at fell to the free plan, or to none, while still paying. Choosing their own plan again would have moved them to the new price.
- **Rows from before the type column:** they stay with the app's default user model on every guard. On `auth:client` the client took them, also in notification preferences and in the password history.
- **Forms, date hints:** a date rule that names another field has its own sentence. In Spanish it read "El Vigente desde o después" and now reads "Igual o posterior a «Vigente desde»" **(published)**.

To get it: `php artisan kinetix:upgrade`, or re-publish the components, the composables, the types and the translations together, and rebuild your frontend. There are six new texts, `rule_date_*_field` and `billing_price_kept`.

If you use billing, publish `kinetix-billing-migrations` and run `php artisan migrate` before you next change a price. For prices you replaced earlier, run `kinetix:doctor` and give each one back to its plan with `rememberPrice()`. If your own class extends `Plan` or `BillingManager`, check that it has no method called `otherPrices`, `rememberPrice`, `rememberReplacedPrices`, `planData`, `keptPrice` or `keepSubscription`.

If your CSS widened the help article through its `max-w-3xl` class, use `content-width` instead: the class is gone.

If two models sign in to your app, publish the tags of the modules you use (`kinetix-accessibility-migrations`, `-announcements-`, `-tours-`, `-onboarding-`, `-dismissals-`, `-wizards-`, `-saved-views-`, `-connected-accounts-`) and run `php artisan migrate`. Rows from before belong to the default user model; if another model already linked accounts, give those rows their `user_type` or delete them. With one model you can migrate whenever you like. See [What each account keeps](docs/credentials.md#what-each-account-keeps).

## [0.342.2] - 2026-12-30

### Fixed

- **Searchable selects with an empty option:** `SelectFilter::make(…)->searchable()` with its own options opens its list again. Its "All" option has an empty value, which the list refused, so clicking the filter did nothing. The same goes for any `<KinetixCombobox>` with an option whose value is `''` **(published)**.
- **Table filters, width:** the two native dates of a `DateRangeFilter` fit in the panel instead of running out of its right side. `NumberRangeFilter` got the same change **(published)**.
- **Table filters, names:** the title of each filter names its control, for a screen reader and for a click on the title. A button that shows a choice says both, "Due on, Dec 30, 2026". A filter made of several controls is a group with that title, and the native ends of a date range are named "From" and "To" **(published)**.
- **Table filters, ids:** two tables on a page with a filter of the same name no longer repeat its ids, including the fields of a `FormFilter` **(published)**.
- **Year and week pickers:** the error and the help of a form field are tied to the button that opens the picker, as in the other pickers. They were lost **(published)**.
- **Date and time picker:** the empty button reads "MM/DD/YYYY hh:mm". The minutes were missing **(published)**.

To get it: `php artisan kinetix:upgrade`, or re-publish the components and the translations together, and rebuild your frontend. There are two new texts, `filter_range_from` and `filter_range_to`. If a browser test of yours looks for a filter by id (`#filter-<name>` in a checkbox filter, `#<field>` in a `FormFilter`), look for its label instead: those ids now carry a prefix.

## [0.342.1] - 2026-12-30

### Fixed

- **Members, activation page:** it no longer replaces the `name` your app shares with every page, usually the app's own name, which the layout and the title read. The name typed at invitation now arrives as `memberName` **(published)**.
- **Members, activation message:** someone without an account is told which team invites them, in the email and in `smsContent()`. Without teams it says the app's name, as before **(published)**.
- **Billing, usage meters:** `0 / 0`, a plan that includes none of something, no longer shows as a limit reached. `1 / 0` and `2 / 2` still do.
- **Language switcher:** `<html lang>` changes with the language, so a screen reader uses the right voice without a full page load. It goes back if the choice can't be saved **(published)**.
- **PDF template configurator:** the hex field of each color is named by its label. So is the name field in `<KinetixRoleForm>` **(published)**.
- **Scheduled reports:** the report select says "Choose a report" instead of "Reports", which read like a choice already made, and both selects are named by their labels **(published)**.

To get it: `php artisan kinetix:upgrade`, or re-publish the components, the composables and the translations, and rebuild your frontend. Do it with this update: a `<KinetixMemberActivation>` from before would start its name field with your app's shared `name`. Your own `Kinetix/MemberActivation` page keeps working as it is. If you built that screen yourself and it reads `name`, read `memberName`. With teams, the message uses new texts (`member_activation_team_subject`, `_intro` and `_sms`); if you reworded `member_activation_*`, reword those too.

## [0.342.0] - 2026-12-30

### Added

- **Wizard, `guided` variant:** an account setup with one question per screen and no step numbers. It has a back arrow, a thin progress line, "Skip for now" where you allow it and steps that depend on an answer. `Wizard::make()->variant('guided')` or `<KinetixWizard variant="guided">` **(published)**.
- **`<KinetixSetupPage>`:** the page around it, like a dialog or full screen. `layout`, `surface` and `width` choose the header, the card and how much room it takes; a phone gets the full width **(published)**.
- **`<KinetixWizardReview>`:** the answers with a "Change" button each, for the last step **(published)**.
- **Forms:** `->cards()` on `Radio` and `CheckboxList` shows the options as cards, with `->optionDescriptions()` and `->optionIcons()`. `<KinetixChoiceCards>` on a page of your own **(published)**.
- **Wizard:** `Step::skippable()`, `Step::continueLabel()` and `Wizard::progressLine()`, for the `guided` variant.
- **`<KinetixForm>`:** `processing` locks a guided wizard while the form is being saved **(published)**.

To get it: `php artisan kinetix:upgrade`, or re-publish the components, the composables, the types and the translations, and rebuild your frontend. No new npm package. The other variants don't change. A class of yours that extends `Radio`, `CheckboxList`, `Wizard` or `Step` and already has a method or property with one of these names (`cards`, `cardColumns`, `optionDescriptions`, `optionIcons`, `applyOptionCards`, `progressLine`, `skippable`, `continueLabel`) has to rename it. See [Guided setup](docs/wizard.md#guided-setup).

## [0.341.0] - 2026-12-29

### Added

- **Forms:** `->help()` puts an icon beside a label that opens the detail: Markdown, a title and a "Learn more" link. It opens with the mouse, a click, a tap or Enter. On every field, `Section`, `Fieldset` and `Placeholder` **(published)**.
- **Forms:** `->helpStates(on:, off:)` on `Toggle` and `Checkbox` says what happens in each state, and marks the current one.
- **Forms:** `kinetix.forms.help` sets the icon, side, width and hover for the whole app.
- **`<KinetixFieldHelp>`:** the same help on a page of your own, with a slot **(published)**.

### Fixed

- **`KinetixModal`, `KinetixSheet`:** Escape closes a calendar, a list or a menu open over them first, and not the whole form with it. Tab stays in that panel instead of jumping to the first field **(published)**.

To get it: `php artisan kinetix:upgrade`, or re-publish the components, the composables, the types and the translations, and rebuild your frontend. Forms without `help()` don't change. A field class of yours that already has a method `help()` or `helpData()`, or a property `$help` or `$helpStates`, has to rename it. See [Help beside the label](docs/forms.md#help-beside-the-label).

## [0.340.1] - 2026-12-29

### Fixed

- **GDPR:** with `gdpr.deletion` set to `delete`, an account with a remember token was inserted again while its session was closed.
- **Impersonation:** leaving it answered 404 to someone outside the team in the URL (a super-admin) when the activity log is on. The entry is now recorded before the swap, in that team.
- **Billing, usage meters:** `meteredUsage()` counts the credits already spent in the limit. It said the limit was reached with credits left.
- **API logs:** the path includes the folder the app is served from. New rows only.
- **Team switcher:** `keep-page` also keeps the page of an app served from a folder. `kinetix_config` carries it in `base_path` **(published)**.
- **Query string:** two writes in a row no longer lose the first one. Opening a failure from the developers overview dropped `section` from the URL **(published)**.
- **Mail templates:** the body field shows several lines instead of one **(published)**.
- **Online users:** the group has a role, so screen readers read its label **(published)**.

To get the published fixes: `php artisan kinetix:upgrade`, or re-publish the components, the composables and the types, and rebuild your frontend.

## [0.340.0] - 2026-12-29

### Added

- **Docs, API reference:** a console to **try each endpoint** from its page: fill in the request, send it, read the answer. Off by default: `docs.reference.console`, or `console` in one section. The requests are real and go from the reader's browser with their own token; one that can change data is confirmed first **(published)**.
- **Docs, API reference:** in the console, a signed-in reader can create a test token for their current team when `kinetix.tokens` is on. It ends the next day, stays in memory only and can be revoked there.
- **Docs, API reference:** `docs.reference.developers` links each answer to your page with the API logs.

To use it: `php artisan kinetix:upgrade`, or re-publish the components, the composables, the types and the translations, then set `docs.reference.console` and rebuild your frontend. If you cache your routes and config, cache them again. See [Trying an endpoint](docs/docs.md#trying-an-endpoint).

## [0.339.0] - 2026-12-29

### Added

- **Docs, API reference:** a Download menu with a **Postman collection** and the **OpenAPI document**. The collection has a folder per resource, variables for the address and the credentials (always empty), bodies and example responses, in the reader's language. The files carry only what the pages publish, and follow the section's `can` **(published)**.
- **Docs, API reference:** `kinetix:docs-export` writes either file from the console, for a repository or a pipeline.
- **Docs, API reference:** `docs.reference.downloads` (and `downloads` per section) to choose the files or turn them off, and `docs.reference.postman` to change the collection before it's sent.
- **Doctor:** warns when the selected language is applied after Inertia has shared the page's.

### Fixed

- **Docs, API reference:** the examples ask for the type the endpoint answers with. A `GET` of a JSON:API asked for `application/json`, which those APIs refuse with a 406.
- **Locale:** the installation steps put `SetKinetixLocale` after `HandleInertiaRequests`, so a page could show two languages. If yours is there, move it before, in `bootstrap/app.php`.

The downloads are on by default for the API references you already publish. To get the menu: `php artisan kinetix:upgrade`, or re-publish the components and the translations (`--tag=kinetix-components --force`, `--tag=kinetix-translations --force`), and rebuild your frontend. If you cache your routes, cache them again. See [Downloads](docs/docs.md#downloads-postman-and-openapi).

## [0.338.0] - 2026-12-29

### Added

- **Docs, API reference:** it can be written straight from your routes with [Scramble](https://scramble.dedoc.co) (optional): `'openapi' => ['api' => ['scramble' => 'default', 'include' => ['v1/*']]]`. Nothing to export, and it follows your code by itself. Only the paths you list are published.
- **Docs, API reference:** a new design. The code sits beside the text, the menu lists each endpoint with its method, nested fields and responses open in place, and the language picked for one request shows in all of them **(published)**.
- **Docs, API reference:** its titles are in the reader's language, in the 8 locales. `kinetix:docs-translate es` prepares the file to translate your own descriptions.
- **Docs, API reference:** options per section: `include`, `exclude`, `title`, `locale`, `samples`, and `can`, a Gate ability to open it.
- **Docs, API reference:** Python examples (`docs.reference.samples`), and `RequestSample` to add a language of your own.
- **Doctor and `kinetix:docs-check`:** say why a reference is empty, which ability nobody defined, and which texts are not translated.

### Changed

- **Docs, API reference:** the pages have new HTML. Re-publish the components with this version: without them the content is there, but unstyled. `DocsManager::openApiDocument()`, not documented, is gone.

### Fixed

- **Docs, API reference:** the examples of an endpoint that takes a form or a file send a form. They sent JSON with the form's content type. Nested fields go as `contact[email]`, which is what Laravel validates.
- **Docs, search:** a result opens at the heading with the most words of the search. It opened at the first one with any of them **(published)**.
- **Docs, API reference:** a response whose body nobody described no longer shows `{}` as its example, and a response with no description shows its status text.
- **Docs, API reference:** the examples with HTTP Basic authentication carry it, and a required query parameter is in the URL.

To get it: `php artisan kinetix:upgrade`, or re-publish the components and the translations (`--tag=kinetix-components --force`, `--tag=kinetix-translations --force`), and rebuild your frontend. See [API reference](docs/docs.md#_6-api-reference).

## [0.337.1] - 2026-12-29

### Fixed

- **Tables:** a column the server adds after the page opened shows at once, without a reload, and the columns the user hid stay hidden. In the Reports Center, the parameters column was missing after generating or scheduling the first report **(published)**.
- **Tables:** the last column on screen can no longer be hidden when another one left the table **(published)**.

To get it: `php artisan kinetix:upgrade`, or re-publish the components (`--tag=kinetix-components --force`), and rebuild your frontend.

## [0.337.0] - 2026-12-29

### Added

- **Webhooks:** the webhooks screen, also inside the developers one, recommends [webhookcatcher.com](https://webhookcatcher.com) to try webhooks, and reminds people to send it test data only. `kinetix.webhooks.catcher_url` (`KINETIX_WEBHOOKS_CATCHER_URL`) recommends another service; `null` removes the note **(published)**.

To get it: `php artisan kinetix:upgrade`, or re-publish the components and the translations (`--tag=kinetix-components --force`, `--tag=kinetix-translations --force`), and rebuild your frontend.

## [0.336.0] - 2026-12-29

### Added

- **Webhooks:** `kinetix.webhooks.test` sets the event and the JSON that "send test" sends: an array, or a callback given the endpoint and the event.
- **Webhooks:** an event can declare an example (`KinetixWebhooks::events(['order.created' => ['label' => 'Order created', 'example' => [...]]])`), and the Test button lets the customer pick it. Existing declarations work as before **(published)**.
- **Webhooks:** tests carry an `X-Kinetix-Test: 1` header, also when redelivered from the log.
- **Webhooks:** `kinetix.webhooks.header_prefix` (`KINETIX_WEBHOOKS_HEADER_PREFIX`) names the headers after your app: `X-Acme-Signature`. The default stays `X-Kinetix`. Changing it breaks receivers that already check the signature, so tell your customers first.

### Changed

- **Webhooks:** the default test message names your app (`app.name`) instead of Kinetix.
- **Webhooks:** with the spatie driver, deliveries also carry the `X-Kinetix-Event` header.
- **Maps:** the geocoders identify your app as `<app.name> (<app.url>)`, without naming Kinetix.

### Fixed

- **Webhooks:** with `spatie/laravel-webhook-server`, "send test" and "redeliver" are delivered and signed like the real events (its `Signature` header). They were sent by the native job with `X-Kinetix-Signature`, so a receiver could accept the test and refuse the events. If a receiver of yours checks `X-Kinetix-Signature` on tests with that driver, check `Signature` instead.

To get it: `php artisan kinetix:upgrade`, or re-publish the components and the translations (`--tag=kinetix-components --force`, `--tag=kinetix-translations --force`), and rebuild your frontend. The new settings have defaults: add them to your `config/kinetix.php` only to change them. See [Webhooks](docs/webhooks.md).

## [0.335.0] - 2026-12-29

### Added

- **Translations:** `kinetix.translations.terms.team` says what your app calls a team, in every Kinetix text and with its grammar ("Nueva organización", "este negocio"): `organization`, `company`, `business` or `workspace` in the 8 locales, or your own word per locale. `terms.staff` does the same for the people who answer in the inbox and the flows.
- **Translations:** any Kinetix text can be changed in `lang/vendor/kinetix/{locale}/kinetix.php`. Both are written into the published translations on every publish, so `--force` and `kinetix:upgrade` keep them.
- **Developers screen, tokens, webhooks and integration logs:** a `labels` prop changes the texts of one use, placeholders included, and reaches the components inside. `useKinetixText()` lets your own wrappers do the same **(published)**.
- **Doctor:** warns about a word or a text that can't be applied, or isn't published yet.

### Changed

- **Translations:** five German texts say "Mitglied des Teams" where they had a compound ("Teammitglied"), so the word can be changed **(published)**.
- **Translations:** if your app already has `lang/vendor/kinetix/{locale}/kinetix.php`, its texts now reach the published translations too. Review it before you publish.

### Fixed

- `kinetix:upgrade` refreshes the translations of an app that publishes only its own locales (`kinetix.translations.locales`) and has no English copy.

To get it: `php artisan kinetix:upgrade`, or re-publish the components and the translations (`--tag=kinetix-components --force`, `--tag=kinetix-translations --force`), and rebuild your frontend. See [Your own words](docs/wording.md).

## [0.334.1] - 2026-12-28

### Fixed

- **Integration logs:** a link to a log that fails to load because of the network or the server says so and stays in the URL, so a reload tries it again. It used to say the log was no longer available **(published)**.
- **Channels:** the incoming webhook log keeps the status the provider got when a listener throws a validation, authorization or not-found exception. It said 500 for all of them.
- **Channels:** a call that fails is always answered in JSON. A validation error thrown by a listener was answered with a redirect when the provider didn't ask for JSON.
- **Channels:** with the incoming webhook log on and its table not migrated yet, the feed and its numbers are empty and the daily prune does nothing, where they failed. `kinetix:doctor` still warns about the table.
- **Webhooks:** `POST {prefix}/webhooks/logs/{log}/redeliver` answers 404 to an id that isn't a number, like the other log endpoints. PostgreSQL failed with a 500.

To get it: re-publish the components and the translations (`php artisan vendor:publish --tag=kinetix-components --force`, `--tag=kinetix-translations --force`).

## [0.334.0] - 2026-12-28

### Added

- **Channels:** a log of the calls providers make to each line's webhook: event, result (processed, ignored, rejected, failed), duration and message count. Off by default (`channels.webhook_log.enabled`). The content of the calls is your customers' messages, so it is kept only with `channels.webhook_log.log_payload`. Pruned daily after `retention_days` (14).
- **Developers screen and integration logs:** the incoming webhooks as a third feed, with its numbers and failures, for users with `channels.manage`. `<KinetixIntegrationLogs>` takes `only="channels"` or a `feeds` list; it shows the same two feeds as before by default **(published)**.
- **Channels:** a driver can implement `NamesWebhookEvents` to name its provider's events in the log.
- **Doctor:** warns when that log is on and its table is missing.

To get it: re-publish the components and the translations (`php artisan vendor:publish --tag=kinetix-components --force`, `--tag=kinetix-translations --force`). For the log, publish and run the new migration (`--tag=kinetix-channels-migrations`, then `php artisan migrate`) and set `KINETIX_CHANNELS_WEBHOOK_LOG=true`.

## [0.333.0] - 2026-12-28

### Added

- **Developers screen:** the overview shows each log in numbers: calls, share that failed, median and 95th percentile duration, and a chart over the last hour, 24 hours, 7 or 30 days. The list of failures follows the same period **(published)**.
- **Integration logs:** `GET {prefix}/api-logs/metrics` and `GET {prefix}/webhooks/logs/metrics` answer those numbers, behind the same gate and for the current team. Webhook deliveries are counted once each, by their latest attempt.

To get it: re-publish the components, the types and the translations (`php artisan vendor:publish --tag=kinetix-components --force`, `--tag=kinetix-translations --force`). Publish and run the API log's new migration too (`php artisan vendor:publish --tag=kinetix-api-logs-migrations`, then `php artisan migrate`): its index lets the numbers be read without fetching the rows, and takes the place of the listing index. On a very large table, run it in a maintenance window. Webhook durations need the migration of 0.332.

## [0.332.0] - 2026-12-28

### Added

- **API logs:** every logged request gets an id, sent back in the `X-Request-Id` header, shown in its detail and searchable. An id your app or a proxy already set is kept; `api_logs.request_id_header` renames the header or turns it off with `null`.
- **API logs:** a request's headers listed in `api_logs.log_headers` (`accept`, `content-type` and `origin` by default) and, with `api_logs.log_query` on, its query string. Names that look like a secret are redacted.
- **Webhooks:** the attempts of a delivery share an id, sent in the `X-Kinetix-Delivery` header by both drivers so a receiver can ignore a retry it already processed, and each keeps how long the endpoint took to answer. `GET {prefix}/webhooks/logs/{log}/attempts` lists them, and `?group=delivery` on the feed keeps the latest of each.
- **Doctor:** warns while the new columns are missing.

### Changed

- **Integration logs:** the viewer and the developers overview list one row per webhook delivery, its latest attempt, with every attempt in the detail. A delivery that failed and then arrived no longer counts as failed **(published)**.

### Fixed

- **API logs:** with `log_request_body` on, a request with bytes that aren't UTF-8 in its body was left out of the log. The bytes are now replaced.

To get it: publish the new migrations and migrate (`php artisan vendor:publish --tag=kinetix-webhooks-migrations`, `--tag=kinetix-api-logs-migrations`, then `php artisan migrate`), and re-publish the components and the translations (`--tag=kinetix-components --force`, `--tag=kinetix-translations --force`). Until you migrate, requests and deliveries are logged as before. The first migration builds an index on `kinetix_webhook_logs`: on a very large table, run it in a maintenance window.

## [0.331.1] - 2026-12-28

### Fixed

- **Developers screen:** its tabs take less room on a phone, and the open one is scrolled into view when a link or the overview opens it **(published)**.
- **Integration logs:** in a log's detail, "Only this token" looks like a link, labels line up with their values, and on a phone the values get more of the width. `true`, `false` and `null` are no longer red in a body. The refresh button sits beside the search, so an active filter doesn't push it to a line of its own **(published)**.

To get it, re-publish the components: `php artisan vendor:publish --tag=kinetix-components --force`.

## [0.331.0] - 2026-12-28

### Added

- **Developers screen:** `<KinetixDevelopers />` puts the user's API tokens, the team's webhooks and the logs of both on one page, with an overview of what failed in the last 24 hours. Its tabs follow the modules that are on and what the user may open in the current team (`GET {prefix}/developers`), and it links to the Docs module's API reference when there is one. The open tab and log are in the URL (`?section=logs&log=api-9`) **(published)**. See [Developers Screen](docs/developers.md).
- **Integration logs:** `layout="split"` shows the open log beside the list, or in a modal below 1024px. Payloads and bodies show their JSON in color, with a copy button **(published)**.
- **Integration logs:** both feeds filter by status (`404`, `4xx`) and period; API requests also by method and token, deliveries by endpoint. One log is read at `GET {prefix}/api-logs/{log}` and `GET {prefix}/webhooks/logs/{log}` **(published)**.
- **Composables:** `useKinetixMediaQuery()`, and `writeQueryParams()` to change several query params at once **(published)**.

### Changed

- **Integration logs:** the open log is written to the page's URL as `?log=`. If your page already uses that param, set `log-param` to another name or to `false` **(published)**.

### Fixed

- **Webhooks:** redelivering a delivery whose payload wasn't stored (`webhooks.log_payloads` off) sent the event with empty data. It is now refused with a 422, and the button is disabled with the reason **(published)**.
- **Integration logs:** a feed that couldn't load looked like an empty one; it now shows the error and a retry. A log can be opened with the keyboard **(published)**.

To get it, re-publish the components (with the composables and types) and the translations: `php artisan vendor:publish --tag=kinetix-components --force` and `php artisan vendor:publish --tag=kinetix-translations --force`. No migrations or config change.

## [0.330.0] - 2026-12-18

### Added

- **Settings layout:** `<KinetixSettingsLayout>` renders a settings-style page: a heading, the menu of its sections and the current section's content. `variant="sidebar"` (default) puts the menu beside the content from `lg` up and in one sideways-scrolling row on a phone; `variant="tabs"` puts it above the content as tabs at every width. The current section is found from the page's path (`match="prefix"` also covers the pages below it), or set with `active` **(published)**. See [Settings Layout](docs/settings-layout.md).
- **Settings layout:** `<KinetixSectionNav>` is that menu alone, for a page that builds its own shell, and `KinetixSectionNavItem` its item type **(published)**.
- **Translations:** `kinetix.sections`, the menu's default accessible name, in every locale.

To get it, re-publish the components, types and translations: `php artisan vendor:publish --tag=kinetix-components --force` and `php artisan vendor:publish --tag=kinetix-translations --force`. No migrations or config change.

## [0.329.1] - 2026-12-18

### Fixed

- **Header menus:** the Accessibility menu and the theme menu opened out of sight, off the top of the screen, so they never showed. The tooltip around their buttons (since 0.323.0) took over the position the menu is placed by. The menus of a channel card, of a flow, of the inbox's bots and of its quick replies had the same fault. In each, the menu's trigger now wraps the tooltip, and a test fails any component that nests them the other way round **(published)**.
- **Tooltips:** `<KinetixTooltip>` passes the attributes it is given to the control inside it, so a menu trigger can wrap it **(published)**.

To get it, re-publish the components: `php artisan vendor:publish --tag=kinetix-components --force`. No migrations, config, types or translations change.

## [0.329.0] - 2026-12-16

### Added

- **Locale:** `useKinetixRegion()` gives your Vue code the region `kinetix.locale.regions` maps the page's language to: `formatNumber(12999)` writes `12,999` with `'es' => 'es-MX'`, and `formatLocale` goes to any other `Intl` API. The regions are shared in `kinetix_locale.regions`, with the language switcher on or off **(published)**.

### Changed

- **Locale:** the components that format in the browser now use that region, as tables, forms and usage meters already did: dates and times written by `useKinetixZonedTime()` (activity log, comments, notifications, members, tokens, subscriptions…), the event calendar, business hours, the timezone picker, the limits a form field announces, rating counts and the importer's row count **(published)**. **If you map a region, its clock shows too:** `15:05` becomes `3:05 p.m.` with `'es' => 'es-MX'`.
- **Locale:** the event calendar, and the date, time, month, week and range pickers you mount yourself without a `locale`, follow the app's language and region. They followed the browser's, so a page in Spanish could show an English calendar **(published)**. Pass `locale` to keep another one.

### Fixed

- **Billing:** the price of a plan ignored the region: with `'es' => 'es-MX'`, 12,999 was written `$12.999`, as in Spain **(published)**.
- **Billing:** with four plans on a laptop, the "Recommended for you" badge ran past the edge of its card. It goes below the plan's name when both don't fit on one line **(published)**.
- **Locale:** a region or app locale written with an underscore (`es_MX`) no longer breaks the components that format in the browser, and a region `Intl` doesn't know is skipped there **(published)**.

To get it, re-publish the components, composables and types: `php artisan vendor:publish --tag=kinetix-components --force`. No migrations, config or translations change.

## [0.328.2] - 2026-12-16

### Fixed

- **Role editor:** on a phone, the pinned module column could take more than half of the permission matrix, and all of it with a long module name, which left the permissions out of reach. It is now at most 160px wide there, and a long name wraps **(published)**.
- **Role editor:** moving through the permissions with the keyboard left many of the focused checkboxes hidden under the pinned column or the header row, on a computer too. The matrix now scrolls far enough to show them **(published)**.
- **Role editor:** the count of selected permissions ran past the edge of the form on a phone. It goes to the next line **(published)**.

To get it, re-publish the components: `php artisan vendor:publish --tag=kinetix-components --force`.

## [0.328.1] - 2026-12-16

### Fixed

- **Dialogs:** on a phone, a title of more than one line ran under the close button. The confirmation (`KinetixConfirmModal`) and the title of every `KinetixModal` now keep that space free, lines of a long title have room between them, and a very long word wraps instead of leaving the dialog. `KinetixUpgradeModal` gets the same line height and wrapping **(published)**.
- **Notifications:** a long title no longer touches the button that removes the notification **(published)**.

To get it, re-publish the components: `php artisan vendor:publish --tag=kinetix-components --force`. A dialog of yours that fills the `#header` slot of `KinetixModal` sets its own spacing: give its title `pr-6`.

## [0.328.0] - 2026-12-16

### Added

- **Billing:** during a no-card trial, the plan being tried has a **Subscribe** button, so the customer can pay for it without waiting for the trial to end. It asks first: the trial ends and the plan is charged from that day. `<KinetixPricingTable :trial-plan-slug>` and `<KinetixPlanCard :trialing>` **(published)**; `kinetix:make-billing` generates a page that passes it. With `lock_plans_during_trial`, that plan is the only one that can be chosen.
- `kinetix.billing_subscribe`, `billing_keep_trial`, `billing_trial_subscribe_confirm_title` and `billing_trial_subscribe_confirm_description` in the 8 locales **(published)**.

### Fixed

- **Billing:** with `billing.trial_generic` on, a paying customer that had never taken a trial had its subscription **canceled** and a free trial started when it picked a plan with `trial_days`. It now changes plan like any other, and its trial stays unused. A subscription with a payment overdue (`past_due`, `unpaid`, `paused`) is not replaced by a trial either: `trialAvailable` is false and the customer is asked to settle it.
- **Billing:** changing plan on an existing subscription ends a no-card trial still running. The plan is read from the trial first, so the one just paid for did not show until the trial ended.
- **Billing:** subscribing without a card during the trial said the trial was already used. It now asks for a payment method.
- **Actions:** `->modalIcon()` had no effect: the confirmation always showed the warning triangle. It shows the icon set, and the triangle when there is none **(published)**.
- The notice shown while plans are locked says "You can choose **another** plan once it ends" **(published)**.

### Upgrade notes

- Re-publish the components and the translations together. The billing page belongs to your app: to get the button, add `:trial-plan-slug="subscription?.trialPlan ?? null"` to its `<KinetixPricingTable>`. If you lock plans during the trial, also change `can-subscribe` to `(plan) => can.manage && (!plansLocked || plan.slug === subscription?.trialPlan)`.
- To find customers affected by the canceled subscriptions, look for billables with `trial_taken_at` set and a subscription whose `ends_at` was set about the same time. One still in its grace period can be resumed from the billing page, or by subscribing again.
- If you extend `BillingManager`, the new protected method is `holdsSubscription()`.

## [0.327.0] - 2026-12-16

### Added

- **Billing:** `<KinetixPricingTable :visible-features="5">` **(published)** keeps long plans compact: each card shows its first rows and **See all 12 features** opens the rest, in every plan at once so they can be compared. A plan whose rows fit has no button. On a phone the card that was pressed stays in place while the ones above it open. `<KinetixPlanCard>` **(published)** takes `visible-features` too, with `v-model:expanded`.
- `kinetix.billing_show_all_features` and `kinetix.billing_show_fewer_features` in the 8 locales **(published)**.

### Upgrade notes

- Nothing changes until you pass `visible-features`. Re-publish the components and the translations together.

## [0.326.0] - 2026-12-16

### Added

- **Billing:** the billing page says what the no-card trial offers and stops asking for a card. `<KinetixTrialNotice :plans="plans">` **(published)** shows the days the plans give ("up to 30 days" when they differ) and **No card required**; without `plans` it keeps its first wording.
- **Billing:** the `kinetix:make-billing` page puts that notice above the plans, and leaves out the card form, the secure payments note and the empty invoice list while every paid plan starts a no-card trial. With a plan that is paid for up front, or a saved card, the form stays. During the trial the form says that the trial needs no card.
- **Billing:** `kinetixBillingTrial` **(published)**: `plansNeedPaymentMethod()`, `noCardTrialOffer()` and `startsNoCardTrial()`, the one rule the cards, the notice and the page share. In PHP, `BillingManager::startsGenericTrial($slug)`.
- **Billing:** starting the trial answers "Your free trial has started" instead of "Subscription updated successfully".
- **Billing:** `KinetixPricingTable` **(published)** shows what paying yearly saves next to **Yearly**: the smallest saving among the paid plans, rounded down, so it holds for all of them. Nothing shows when a paid plan saves nothing or has no yearly price.
- **Billing:** `<KinetixPaymentMethods :description>` **(published)** replaces the line under its title.
- Ten `kinetix.billing_*` strings in the 8 locales **(published)**.

### Changed

- **Billing:** a plan that starts the no-card trial reads **Start free trial** (it was "Start a 14-day free trial") and its badge **14 days free, no card**. The trial badge is green, not amber: it is a benefit, not a warning. `KinetixPlanCard.vue` **(published)**.
- **Billing:** the pricing table has one solid button: the recommended plan's, else the selected one's, else the featured one's. The others are outlined. With none of those, every button stays solid. One or two plans no longer stretch over the whole page. `KinetixPricingTable.vue` **(published)**.

### Fixed

- **Billing:** the page went on advertising "14-day trial" on every plan after the no-card trial was used. The scaffolded page now passes `show-plan-trials`.
- **Billing:** `genericTrialAvailable()` was true when only a free plan had `trial_days`, and a free plan never starts a trial.
- **Billing:** choosing a plan shows the spinner on the pressed card; it only showed on the preselected one. `KinetixPlanCard.vue` **(published)**.
- **Accessibility:** the monthly/yearly toggle says which one is on. `KinetixPricingTable.vue` **(published)**.
- **Billing:** the secure payments card has the same border as the rest. `KinetixSecurePayments.vue` **(published)**.

### Upgrade notes

- Re-publish components, composables and translations together: the cards import the new `kinetixBillingTrial`.
- `pages/Billing/Index.vue` is yours and does not change by itself. Run `kinetix:make-billing` again if you never edited it (it overwrites the page), or copy the three changes from [The billing page while a trial is on offer](docs/billing.md#the-billing-page-while-a-trial-is-on-offer).
- `kinetix.billing_start_trial` no longer uses `days`. A test that looks for "Start a 14-day free trial", or for a button named exactly "Yearly", needs the new text.
- A host class that extends `BillingManager` and already has a `startsGenericTrial()` method must rename it.

## [0.325.0] - 2026-12-15

### Added

- **Frontend:** every button that shows only an icon has a tooltip with its name (**published**), on hover and on keyboard focus. New in this release: table paging and drag handles, the lightbox toolbar and arrows, dialog, sheet and drawer close buttons, alerts and announcements, calendars and the month and year pickers, the inbox and flow editors, channel and flow menus, notifications and their routing, invoices, the media library, file uploads, repeaters, key-value rows, tags, business hours, saved views, mail template variables, onboarding, the password field's eye, and the theme and accessibility menus. Rating stars, empty calendar slots and picture previews have none: what they show already says it.
- **Frontend:** `KinetixSharedTooltip` **(published)** shows a control's `aria-label` when `data-kinetix-tooltip` has no value, so the text is written once. `inline` renders the bubble inside the area instead of in `<body>`, for an area that goes fullscreen or has its own theme.

### Changed

- **Frontend:** a tooltip opens on focus only when the person moved it with Tab, the arrows, Home or End (**published**: `useKinetixFocusIntent`, used by both tooltips). A dialog or date picker opened with Enter focuses its first button, and its hint would have popped up over every dialog.

### Fixed

- **Accessibility:** the month arrows of `KinetixCalendar`, `KinetixRangeCalendar` and `KinetixWeekCalendar` **(published)** were announced as "Previous page" and "Next page" in English whatever the locale. They are now "Previous month" and "Next month", translated.
- **Frontend:** with one `KinetixSharedTooltip` area inside another, both answered for the same control. The nearest one does now. Dragging a row over other handles opens no tooltip.

### Upgrade notes

- Re-publish the components and the composables together: the tooltips import the new `useKinetixFocusIntent`.
- The three calendars now use vue-i18n, as the rest of the components do. A test that mounts one alone needs the plugin, and one that looks for `aria-label="Previous page"` needs the new name.

## [0.324.0] - 2026-12-15

### Added

- **API logs:** each request logged by `kinetix.api-log` stores the client's `User-Agent` in a new `user_agent` column (512 characters, longer ones are cut), so an SDK, an automation tool or an old version of your CLI can be told apart. It is in `ApiLogData` / `KinetixApiLog.userAgent`, in the viewer's detail (**published**: `LogDetailModal.vue`, `types/kinetix.ts`, translations) and in the feed's `?search=`. On by default; `kinetix.api_logs.log_user_agent` (`KINETIX_API_LOGS_USER_AGENT`) turns it off.
- **Doctor:** `kinetix:doctor` warns when the API log is on and the table has no `user_agent` column.

### Upgrade notes

- `php artisan vendor:publish --tag=kinetix-api-logs-migrations && php artisan migrate` adds the column. Until it runs, requests keep being logged, without their client.

## [0.323.0] - 2026-12-15

### Added

- **Permissions:** `KinetixRoleManager` **(published)** has the Duplicate button too, on every role but the super-admin one, global roles included. It opens the inline form as a new role with the source's permissions and says how many were left out. `:duplicable="false"` hides it. Its row buttons are named after the role for screen readers ("Edit Supervisor").
- **Frontend:** `KinetixTooltip` **(published)** takes `label`, for an icon button whose tooltip is its own name: screen readers announce the name once. `KinetixSharedTooltip` **(published)** is one tooltip for every control inside an element that has `data-kinetix-tooltip="…"`, for buttons repeated on each row of a table.

### Changed

- **Frontend:** buttons that hinted with the browser's `title` show a Kinetix tooltip (**published**), on hover and also on keyboard focus: role cards and the roles matrix header, icon-only row actions of tables, calendar event actions, the rich editor toolbars, `KinetixCopyableInput`, `KinetixGenerator`, the typed pickers' button, the help center's view switch, announcements, queue, saved cards, integration logs, the tour trigger and the confidential unlock of infolists and tables. Where a button is disabled for a reason (a global role or announcement), the reason can now be reached with the keyboard.
- **Frontend:** a tooltip no longer opens when a dialog or popover closed with the mouse gives the focus back to its button.
- **Frontend:** `KinetixSpotlightTrigger` **(published)** has no `title`: its text and shortcut are already visible.

### Fixed

- **Permissions:** `KinetixRoleManager` **(published)** offered Edit and Delete on the super-admin role to a super-admin, which the server always refuses.
- **Accessibility:** icon buttons that had no accessible name now have one (**published**): the invoice download, the previous and next buttons of the month and year pickers and of the integration logs, adding and removing a mail template variable, the PDF template's color swatches (which also say which one is chosen), the calendar's hour slots, files without a thumbnail in the media library, the help center's view switch, the integration logs' refresh and the confidential unlock.

### Upgrade notes

- The `title` attribute is gone from those buttons. Browser tests or CSS that select `button[title="Edit"]` must use the accessible name: `button[aria-label="Edit"]`, or `button[aria-label^="Edit"]` on role cards.
- Re-publish the components and the translations: the pickers use four new keys (`picker_previous_year`, `picker_next_year`, `picker_previous_years`, `picker_next_years`).

## [0.322.0] - 2026-12-15

### Added

- **Permissions:** duplicate a role. Every role card in `KinetixRoleMatrix` and `KinetixRolesOverview` **(published)** has a Duplicate button, global roles included, except the super-admin role. It opens the editor as a new role named "<role> (copy)" (numbered when that name is taken) with the source's permissions checked. Saving creates a role of the current team through the usual create endpoint and checks; the source is never touched. `:duplicable="false"` hides the button; `useKinetixRoleEditor().duplicate(role)` **(published)** returns the draft for custom UIs.
- **Permissions:** each ability in `GET {prefix}/permissions/features` has `grantable`: whether this viewer may put it on a role, by the same rule saving enforces (everything for a super-admin, never a platform ability otherwise, else what the Gate grants in the current team). A duplicate starts without the abilities the viewer can't grant, and the editor **(published)** says how many were left out. `KinetixPermissionAbility.grantable` in `types/kinetix.ts` **(published)**; `PermissionFeatureData::fromFeature()` takes an optional `$grantable` callable.

### Changed

- **Permissions:** when saving a role is refused with a reason (403 or 422, such as a permission the viewer can't grant or a name in use), the role editors' toast shows the server's message instead of "couldn't save". The edit and delete buttons of a role card are named after the role for screen readers ("Edit Supervisor"); their `title` is unchanged. The card footer is now `Roles/KinetixRoleCardActions.vue` **(published)**.

## [0.321.0] - 2026-12-14

### Added

- **Billing:** `kinetix.billing.upsell`, a `[Class::class, 'method']` given `($request, PlanFeatureUnavailableException $denial)` that answers a plan denial per person. Return the response (a member who can't buy a plan is sent to ask an admin, with one message of the app's), or `null` for Kinetix's answer (the upgrade page, or the 403). Kinetix flashes nothing before it runs, so no second toast is left behind. It answers `kinetix.plan` and the plan or limit denials of `kinetix.entitled`, web and JSON alike; a `Responsable` is turned into its response, anything else throws a `LogicException`. `kinetix:doctor` warns when the value isn't a callback and lists it among the options that must not be closures.

## [0.320.1] - 2026-12-14

### Fixed

- **Maps:** a select, date picker or dialog opened over a `MapPicker` showed the map's zoom buttons, pin and attribution on top of it. The map library stacks its panes and controls up to z-index 1000 (Leaflet), above Kinetix's popover (120) and modal (100) layers, and the map's frame did not contain them. The frame is now its own stacking context (`isolate`) (**published**: `KinetixMapPicker.vue`), so those layers stay inside the map whatever the driver.

## [0.320.0] - 2026-12-14

### Added

- **Forms:** every picker marks where "now" is (**published**): today's day in the calendars (`DatePicker`, `DateRangePicker`, `WeekPicker`, `DateTimePicker`, date filters), this month in `MonthPicker`, this year in `YearPicker`, and the current hour, minute step and AM/PM in `TimePicker`. `DateTimePicker` marks the current time while today (or no day yet) is the chosen day. Read in the picker's timezone, never the browser's, so around midnight it marks the app's day. The mark is a bold label with an inset ring (`pickerCurrentClass`), apart from the selection and from hover, and screen readers get it through `aria-current`. On by default; `->highlightCurrent(false)` on a field, or `:highlight-current="false"` on the Vue components, turns it off.
- **Forms:** `DateTimePicker::twentyFourHour()` and `DateTimeFilter::twentyFourHour()`, to fix a 24-hour clock whatever the locale. `TimePicker` takes `->locale()`.
- **Frontend:** `KinetixTimeColumns` (**published**), the hour / minute / AM-PM columns `KinetixTimePicker` and `KinetixDateTimePicker` now share; `localeUsesTwelveHourClock()` in `kinetixZonedTime.ts` and `useKinetixToday()` in `useKinetixTimezone.ts`.

### Changed

- **Forms:** `TimePicker`, `DateTimePicker` and `DateTimeFilter` follow the locale's clock when no clock is set: 12-hour with AM/PM in `en` and `es-MX`, 24-hour in `es`, `en-GB`, `de`, `fr`, `pt`, `ru`, `ja` and `zh` (as the browser's `Intl` writes them). Before, `TimePicker` was always 12-hour and `DateTimePicker` always 24-hour. The standalone `KinetixTimePicker` (was 12-hour) and `KinetixDateTimePicker` (was 24-hour) do the same with their `locale` prop, or the browser's locale without one. The stored value is still the 24-hour `H:i` / `Y-m-dTH:i`. `FormFieldData::$hour12` and `FilterData::$hour12` are now `?bool` (null = the locale's).

### Upgrade notes

- To keep a clock as it was, set it: `TimePicker::make(...)->twelveHour()` (the old default), `DateTimePicker::make(...)->twentyFourHour()` / `DateTimeFilter::make(...)->twentyFourHour()` (the old default), or `:hour12="true|false"` on the Vue components.
- `CanHighlightCurrent` adds `highlightCurrent()` to the picker fields. A subclass of one of them with its own `highlightCurrent()` method must rename it.
- Re-publish the components (`php artisan vendor:publish --tag=kinetix-components --force`) if you customized a picker: `KinetixTimePicker` and `KinetixDateTimePicker` now render their columns through `KinetixTimeColumns`.

## [0.319.1] - 2026-12-14

### Fixed

- **Membership:** someone who was removed from a team can be invited again. The revoked invitation still held their user, and inviting the same email answered 422 "This person is already a member of this team." although they no longer were. The invitation is now reset to pending and their account follows `membership.existing_users` like any other existing account: with `invite` they sign in to accept, with `attach` they are added back at once, with `reject` they are refused. Someone whose account is still in the team (the app kept them there) is still refused as already a member. Teams off works the same way.

## [0.319.0] - 2026-12-14

### Added

- **Teams:** the `kinetix.team-required` middleware. A signed-in user who belongs to no team (their access was revoked everywhere, or they never had one) is redirected instead of getting a 403 or 404; a JSON request gets a `409` with `{ message, url }`. Guests, teams off and the destination itself pass. Where they go is `no_team.redirect`: null for Kinetix's page, a route name without parameters, a path, or `[Class::class, 'method']` given the user.
- **Teams:** Kinetix's no-team page, `GET {prefix}/no-team` (`kinetix.teams.none`, teams on only), rendering `no_team.view` (default `Kinetix/NoTeam`). It lists the person's pending invitations with a link to accept each, offers **Create my team** when `team_switcher.create_route` is set (`no_team.create`), and **Sign out**. Invitations are listed only for a verified email (`no_team.invitations`), so an account that merely typed an address never sees what was sent to that mailbox.
- `<KinetixNoTeam>`, reading `account`, `invitations`, `createUrl` and `logoutUrl` from the page when the page passes none, with an `actions` slot for your own buttons. `KinetixNoTeam.vue` **(published)**, `KinetixNoTeamInvitation` in `types/kinetix.ts` **(published)**, `NoTeamInvitationData`.
- `KinetixTeams::userHasAnyTeam()` and `KinetixTeams::moveOffTeam()`.
- `kinetix:doctor` warns when `no_team.redirect` names a route that needs parameters.
- Every new string ships in the 8 locales **(published)**.

### Changed

- **Membership:** revoking a member whose current team was the revoked one now moves them to another of their teams (the lowest key), or to none, once your `detach_member` has removed them from it. Before, `current_team_id` kept pointing at the team they had left, so an app that redirects to the current team sent them to a 403 or 404. Set `membership.reset_current_team` to false to keep handling it in `detach_member`.

### Upgrade notes

- To use the page, create `resources/js/pages/Kinetix/NoTeam.vue` mounting `<KinetixNoTeam />` and add `kinetix.team-required` after `auth` on the routes a signed-in user reaches first. See [Someone with no team](docs/team-switcher.md#no-team).
- If your `detach_member` already moves the current team, nothing breaks: Kinetix only moves it when it still points at the revoked team. To keep yours alone in charge, set `membership.reset_current_team` to false.

## [0.318.0] - 2026-12-14

### Added

- **Membership:** `membership.existing_users` (`invite` by default, `attach` or `reject`) for someone who already has an account. With `invite`, they get a message saying they were invited to the team, and the activation page asks them to sign in and accept; only the account that owns the invited email, username or phone can accept. `attach` adds them at once and tells them. `reject` answers 422 with `kinetix.members_existing_account`. It applies to `direct` provisioning too, which gives an existing account a link, never a temporary password.
- **Membership:** the activation link sent to the member's mailbox now proves they own it. Activating or accepting through it marks the email verified on a `MustVerifyEmail` user (`markEmailAsVerified()` and Laravel's `Verified` event). Links handed to an admin or sent by SMS don't.
- `MemberActivationNotification` gains `$kind` (`MemberNotificationKind::Activation`, `Invitation` or `Added`) and `$teamName`, with mail and SMS texts for each.
- `<KinetixMemberActivation>` shows **Sign in to accept**, **Accept invitation**, or who is signed in instead, from the new `existingAccount`, `signedIn`, `signedInAs`, `loginUrl` and `logoutUrl` props. It reads them from the page when the page doesn't pass them. `KinetixMemberActivation.vue` **(published)**.
- `kinetix:doctor` warns when `membership.existing_users` isn't one of the three values.
- Every new string ships in the 8 locales **(published)**.

### Fixed

- **Membership:** inviting someone who already had an account (another team's owner, a consultant) failed when they accepted. Activation always created a user, so it hit the unique email (a 500) and the invitation stayed pending for good. Where the email isn't unique, a second account was created. `direct` provisioning failed the same way as soon as the admin invited them. An account created after the invitation was sent hit the same error.
- **Confidential:** 1 in 256 one-character values could not be decrypted. Their ciphertext is one byte, and when that byte was `"0"`, `decrypt()` read it as a failed decode and threw "decryption failed". Nothing was lost: the stored value is intact and decrypts after this fix. Found through an intermittent test failure.
- **Members list:** a member added at once (an existing account with `attach`) says "Member added." instead of "Invitation sent." `KinetixMemberList.vue` **(published)**.

### Changed

- `kinetix:doctor`, without teams, flags a pending provision only when the person it names already holds that role. Before, any existing account was flagged, and an invitation to an existing account is now normal.

### Upgrade notes

- Nothing to change for the default behaviour. Your `attach_member` callback now also runs for accounts that already existed: check `$user->wasRecentlyCreated` if it does something only a new account should get, such as switching the current team.
- If you subclass `MemberActivationNotification` and override `toMail()` or `smsContent()`, read `$kind` there too: an existing account should be asked to sign in, not to set a password. If your subclass already declares properties named `$kind` or `$teamName`, rename them.
- `MembershipController` gains protected methods `joinTeam()`, `acceptWithAccount()`, `activateNewAccount()`, `existingAccount()`, `existingAccountFor()`, `accountMatches()`, `shownIdentifier()`, `notifyAdded()`, `notificationOf()`, `existingUsersPolicy()`, `openedFromMailbox()`, `markEmailVerified()` and `announceVerified()`. A subclass with a method of the same name needs to rename it.

## [0.317.0] - 2026-12-13

### Added

- **Billing:** `<KinetixPricingTable :trial-available>` and `<KinetixPlanCard :trial-available>`. While the no-card trial can still be started (the billing page's `trialAvailable`), a plan with trial days reads **Start a 14-day free trial** instead of **Upgrade**, because choosing it starts the trial and charges nothing. The `kinetix:make-billing` page passes it. `KinetixPricingTable.vue`, `KinetixPlanCard.vue` **(published)**.
- **Billing:** `<KinetixPricingTable :recommended-slug>` and `<KinetixPlanCard :recommended>`. The plan your app suggests to this billable says **Recommended for you** in place of the featured badge, with a primary border. **Current plan** still wins.
- `kinetix.billing_start_trial` and `kinetix.billing_recommended` in the 8 locales **(published)**.

### Upgrade notes

- Nothing changes until you pass the new props. A billing page generated before this release passes no `trial-available`: add `:trial-available="trialAvailable"` to its `<KinetixPricingTable>` (the prop is already on the page).

## [0.316.0] - 2026-12-12

### Added

- **Cookie consent:** set your own text. `cookie_consent.message` takes a translation key of your app (one text per language) or plain text. `<KinetixCookieConsent>` props `message`, `policyUrl` (`null` hides the link), `policyLabel`, `acceptLabel`, `declineLabel` and `preferencesLabel` override it for one mount. The `#message` and `#actions` slots replace those parts of the bar. `KinetixCookieConsent.vue`, `CookieConsent/CookieConsentBody.vue` **(published)**.
- **Cookie consent:** optional cookie categories. Each entry of `cookie_consent.categories` has a `label`, a `description`, `required`, `services` and `cookies`. The bar then gets a **Preferences** dialog with one switch per category: required ones show as "Always on", nothing is switched on in advance, and it offers Reject all, Save choices and Accept all. The choice is saved as `accepted`, `declined` or `custom:analytics|support`, and the existing values keep their meaning. `CookieConsent/CookieConsentPreferences.vue` **(published)**, a chunk of its own that loads the first time the dialog opens.
- **Cookie consent:** `useKinetixCookieConsent()` gains `allows(category)`, `whenAllowed(category, callback)`, which runs a third-party script once, as soon as its category is allowed, plus `save(categories)`, `openPreferences()`, `choice` and `categories`. Each saved choice is announced on `window` as `kinetix:cookie-consent` (`detail: { status, allowed }`) for tag managers. On the server, `CookieConsent::allows('analytics')` reads the same choice. `composables/useKinetixCookieConsent.ts` **(published)**.
- `kinetix:doctor` names category keys the cookie can't carry (anything other than letters, digits, `-` and `_`, up to 40). Those categories are left out of the bar.
- Every new string ships in the 8 locales **(published)**.

### Fixed

- **Cookie consent:** the server could not read the visitor's choice. The bar writes the cookie unencrypted in the browser, so Laravel's `EncryptCookies` turned it into `null`, and the documented `request()->cookie(...) === 'accepted'` was never true. While the bar is enabled, Kinetix now excludes the consent cookie from encryption.

### Upgrade notes

- Nothing to change: without `message` and `categories`, the bar is the same accept/decline bar, and the choices already saved keep working. The bar's region is now named "Cookie consent" instead of reading out the whole message.

## [0.315.0] - 2026-12-12

### Added

- **Maps:** a new `MapPicker` form field for a point on a map, with an optional radius around it (a geofence). People search an address, use their device's location, click the map, drag the pin, or type the coordinates. The value `{latitude, longitude, radius}` is kept in its own columns (`->latitude('latitude')->longitude('longitude')->radius('geofence_radius', min: 10, max: 5000, default: 150)`) or in one array attribute. It validates itself (ranges, both coordinates or neither, radius bounds). `->geocodeFrom(['address'])` places the pin from the address fields of the same form. The latitude and longitude inputs are always there: they are the keyboard and screen-reader path, and the fallback when the map can't be drawn. `KinetixMapPicker.vue`, `composables/kinetixMaps.ts`, `kinetixMapLeaflet.ts`, `kinetixMapGoogle.ts`, `kinetixMapGl.ts`, `kinetixMapShapes.ts`, `useKinetixMap.ts` **(published)**. See the new Maps docs page.
- **Maps:** map drivers for Leaflet (OpenStreetMap, the default, no key), Google Maps, Mapbox GL and MapLibre GL, behind one small interface (`KinetixMapView`). Kinetix never imports a map library: the app installs one and registers it with `registerKinetixMaps()`. Google needs no package (Kinetix loads its script with the browser key). Only each driver's public settings reach the browser.
- **Maps:** address search on the server through geocoders: Nominatim, Google and Mapbox, or a class of your own (`Happones\Kinetix\Maps\Geocoder`). The new endpoint `GET {prefix}/forms/geocode` takes a signed token (user and team) naming the geocoder, so the keys stay on the server. It is throttled per user (`kinetix-geocode`) and cached on the server and in the browser.
- **Maps:** new config section `kinetix.maps` (`driver`, `drivers`, `center`, `zoom`, `point_zoom`, `geocoder`, `geocoders`, `geocode_limit`, `geocode_cache`, `browser_cache`, `geocode_throttle`). `kinetix:doctor` reports a secret Mapbox token sent to the browser, an unknown geocoder, and a Google or Mapbox driver without its key.
- **Forms:** field types of the app's own. A `Field` subclass names its type in `getType()` and sends settings from the new `clientFieldConfig()` (as `fieldConfig`). In the browser, `registerKinetixFormField('type', { component | loader, props })` from `Form/kinetixFormFieldRegistry.ts` **(published)** renders it, with the `value` / `update:value` contract of every Kinetix control. A lazy one downloads with the form's other field types. Built-in types can't be replaced.
- **Forms:** a field can keep one value in several attributes by implementing `Forms\Contracts\WritesAttributes`. The form fills it from those attributes, `getState()` returns them instead of the field's name, a settings page stores one setting per attribute, and an attach form checks each of them against the pivot columns.
- Every new string ships in the 8 locales **(published)**.

### Upgrade notes

- `Field` gains a protected method, `clientFieldConfig(?Model $record = null): ?array`. If one of your field classes already has a method with that name, rename it: a different signature is a fatal error on load, and a compatible one would be sent to the browser as `fieldConfig`.
- To use `MapPicker`, install the map library of your driver and register it (see the Maps docs). Nothing changes for forms without one.
- The new config keys reach your config through the merge; nothing to add by hand.

## [0.314.0] - 2026-12-12

### Added

- **Activity:** the activity log shows an entry's `description` under its line, so the reason recorded with a change (`KinetixActivity::log('restored', $record, $properties, description: 'Support fix: Ticket 42')`) reaches the team that reads the feed. A description that only repeats the event name (what the activitylog driver stores when none was given) is not shown. `KinetixActivityLog.vue` **(published)**.
- **Activity:** `restored` and `force_deleted` have labels in every locale (`activity_event_restored`, `activity_event_force_deleted`) **(published)**. A camelCase event (`forceDeleted`) reads the snake_case key. Before, such an entry showed its raw English name ("restored by Support") in every language.
- **Activity:** `kinetix.activity.event_labels` labels an app's own events: event => translation key (or the text itself). The server translates it in the reader's locale and sends it as `ActivityData::$eventLabel` (`KinetixActivityEntry.eventLabel` in `types/kinetix.ts` **(published)**), which the feed shows before Kinetix's own label. Default `[]`.

### Upgrade notes

- Re-publish the components, types and translations (`kinetix:upgrade` does it). The new config key needs nothing from you: the default reaches your config through the merge.
- `ActivityData` gains a last constructor argument, `?string $eventLabel = null`. Code that builds it positionally keeps working.

## [0.313.6] - 2026-12-11

### Fixed

- **Help Center:** the article index always picks up an edited file. The index is keyed on the files' modification times, but PHP can hand back a stale one: a long-lived worker (Octane) keeps the last file's stat between requests, and some PHP builds (Ubuntu's stock 8.3.6) keep it even after `touch()`. With a single article, the edit never showed. The stat cache is now cleared before the times are read.
- **Tests:** CI fails again only when something is really broken. Since 0.313.1 the PHP suites failed on GitHub's Ubuntu runners. One test expected `US/Eastern` to be a valid display zone, but Ubuntu 24.04 ships the old zone aliases separately, in `tzdata-legacy`, and the PHP that CI installs reads the system's zone data. Where PHP doesn't know an alias, it isn't valid, and the test now expects that.

## [0.313.5] - 2026-12-11

### Security

- **Webhooks:** with `spatie/laravel-webhook-server` 4 installed, deliveries skipped Kinetix's SSRF guard. Version 4 sends through Laravel's HTTP client and never calls `getClient()`, where `KinetixCallWebhookJob` checked the URL again when the job ran, pinned the connection to the checked address and turned redirects off. So a customer's endpoint whose name later resolved to a private address, or that redirected there, was called. The job now applies the same guard to version 4's `requestOptions()`. Version 3 is unchanged. Nothing stopped an app from installing version 4, even though Kinetix listed only `^3.0`.

### Fixed

- **Activity:** with `spatie/laravel-activitylog` 5, the activity log shows the changes of an app's own `LogsActivity` models. Version 5 keeps that diff in its new `attribute_changes` column, and Kinetix read only `properties`, so those entries showed no changes. The column is read only when the row has it, so strict models (`Model::shouldBeStrict()`) don't throw on the native store or a version 4 table.

### Changed

- Kinetix is tested against the new majors of its optional integrations: `spatie/laravel-permission` 6 to 8, `spatie/laravel-activitylog` 4 and 5, `laravel/scout` 10 and 11, `spatie/laravel-webhook-server` 3 and 4, and `spatie/laravel-typescript-transformer` 2 and 3. Composer's `suggest` and the docs list them. activitylog 5 and webhook-server 4 need PHP 8.4, so PHP 8.3 keeps the previous major.

### Upgrade notes

- `KinetixCallWebhookJob` now overrides `requestOptions()` (webhook-server 4). If your `webhook-server.webhook_job` subclass overrides `requestOptions()`, call `parent::requestOptions()`, or the SSRF guard is lost again.
- activitylog 5 itself needs a migration of your `activity_log` table: see that package's upgrade guide. Kinetix needs no change of its own.

## [0.313.4] - 2026-12-11

### Fixed

- **Migrations (published):** the ten migrations that read `Schema::getIndexes()` or `Schema::getColumns()` (`000028`, `000030`, `000045`–`000052`) no longer fall back on keys Laravel always returns. An app whose static analysis covers `database/migrations` failed 21 checks with PHPStan 2.4 and Larastan 3.16. Behaviour is unchanged. Kinetix's own analysis now covers its migrations.

### Upgrade notes

- Only if your static analysis covers `database/migrations`: copy those ten files again from `vendor/happones/kinetix/database/migrations/` over your published copies. They keep their names, and the ones that already ran don't run again.

## [0.313.3] - 2026-12-11

### Fixed

- **Tests:** the billing test double of a Cashier subscription accepts Cashier 16.12's `cancel(array $options = [])`. The suite failed to load on the latest Cashier.

### Changed

- The development lock moves to the latest compatible versions (Laravel 13.46, Cashier 16.12, PhpSpreadsheet 5.12, Symfony 8.2, PHPStan 2.4, Pint 1.32), clearing every `composer audit` advisory in it. Hosts resolve their own versions: nothing changes in what Kinetix requires.
- Internal code reads the shapes Laravel 12+ guarantees (`Schema::getColumns()`, `Schema::getIndexes()`) without fallbacks that no longer apply, and the failed-jobs list reads each row through one helper. Behaviour is unchanged.

## [0.313.2] - 2026-12-11

### Fixed

- **Billing:** with two subscriptions of the type, where the newer one was canceled and the older one is still active, the billable kept the plan the older one pays for. Before, the plan fell to free, the billing page showed the subscription as canceled, and cancel, resume and plan changes acted on the canceled one. The plan and `BillingManager` now use the newest subscription that is still valid (active, on trial or in its grace period), and the newest of all only when none is. This happens with duplicates from before 0.296.0, ones created in the Stripe dashboard, and rows mirrored back by the Stripe check. Upgrade note: an app that overrode `subscription()` on its billable to get this can remove that override.

## [0.313.1] - 2026-12-11

### Fixed

- **Timezones:** a `formats.display_timezone` callback that throws no longer fails every table with a date filter: the exception is reported and dates show as stored. A closure there (which breaks `config:cache`, so use a callable array) no longer fails either.
- **Timezones:** only zones the browser also understands count as display zones: IANA names, aliases included (`US/Eastern`), and `+HH:MM` offsets. An abbreviation PHP takes but the browser's `Intl` rejects (`CEST`, `PDT`) counts as none. Before, the server showed dates in it while the page fell back to another zone. A name in other casing is given in its canonical spelling. `app.timezone` is not affected. Calendar moves read their sealed zone the same way.
- **Tables:** a date filter with a year before 1001 or after 9998 (`0000-01-01`) is compared as typed instead of being shifted into a date no database stores (`-0001-12-31`, a 500 on PostgreSQL).
- **Forms:** a disabled `DateTimePicker->userTimezone()` saves its default unshifted on create, as an enabled one does. It was read as the user's wall time and moved by their offset.

## [0.313.0] - 2026-12-11

The refactors from the 2026-12-11 design audit: one place for the app's timezone, for date formatting in the browser, for cookies and for the stat card.

### Added

- **Timezones:** `useKinetixRelativeTime()` **(published)**: "Just now", "5 minutes ago", "3 hours ago", then the date, with days counted in the display timezone and Kinetix's locale (`ago()`, `daysAgo()`, `day()`). See [Timezones](docs/timezones.md#how-long-ago-usekinetixrelativetime).
- **Frontend:** `@/composables/kinetixCookies` **(published)**: `readCookie`, `writeCookie(name, value, { days, domain })` and `forgetCookie`, the one cookie helper the consent bar, the appearance switch and the XSRF header now share.
- **Widgets:** `KinetixStatSummary.vue` **(published)**, the label, value and sparkline of a stat card, shared by the stats overview widget and the table stat cards.

### Changed

- **Timezones:** the dates Kinetix's own components show follow the display timezone (`formats.display_timezone`) and Kinetix's locale instead of the browser's: the activity log, comments, sessions, notifications, API tokens, members list, subscription status, announcements, docs pages and the inbox, whose "Today"/"Yesterday" dividers now fall on the reader's calendar day. A naive server value (`2026-12-11 19:00:00`) is read in `app.timezone` instead of the browser's zone. Without a display timezone the browser's zone is used, as before. Comments and sessions count whole minutes and hours, as notifications already did (90 minutes reads "1 hour ago", not "2 hours ago"). **(published)** components.
- **Timezones:** an unknown `app.timezone` falls back to `UTC` everywhere Kinetix reads it (`KinetixTimezone::default()`): the pickers' clock, the shared `kinetix_config.timezone`, reports, flows, calendar moves and exports.
- **Timezones:** `zonedNow()` and the `timezone` field-constraint check use the same zone helpers as `useKinetixZonedTime()`.

### Fixed

- **Tables:** stat cards with a `chart()` draw the sparkline beside the value, so the label keeps the card's width. In a four-card row it was cut to ~78px, as 0.312.0 fixed for the stats widget. `KinetixTableStats.vue` **(published)**.
- **Reports / Flows:** an unknown zone in a report period parameter or a business-hours flow node falls back to `app.timezone` instead of throwing.
- **Cookie consent:** a `cookie_consent.domain` that is not a host name (`example.com;secure`) is ignored instead of being written into the cookie's attributes; the name is lower-cased.

### Upgrade notes

- Republish the frontend files (`php artisan vendor:publish --tag=kinetix-components --force` is safe for these vendor-managed files). A host copy of one of the components above that you customised keeps the old date formatting until you merge the change.
- The pickers' `timezone()` and `locale()` moved into traits with the same signatures; no method was added to an extendable class.

## [0.312.0] - 2026-12-11

### Added

- **Cookie consent:** `cookie_consent.domain` (`KINETIX_COOKIE_CONSENT_DOMAIN`, or a `[Class::class, 'method']` callback) saves the visitor's choice for a whole domain, so an app with a subdomain per team asks once instead of on every host. Shared as `KinetixCookieConsentConfig.domain` **(published)** and applied by `useKinetixCookieConsent` **(published)** only on hosts under that domain; elsewhere (localhost, previews) the cookie stays host-only. Default `null`: the cookie is written as before. See [Cookie consent](docs/cookie-consent.md#one-choice-for-every-subdomain).

### Changed

- **Widgets:** a `Stat` with `->chart()` draws its sparkline beside the value instead of beside the label, so the label keeps the card's full width. In a four-card row next to the sidebar it was cut to ~80px ("Requests t…"). The sparkline now shrinks before the value does. `KinetixStatsOverviewWidget.vue` **(published)**.

### Fixed

- **Billing:** `<KinetixPlanLock variant="overlay">` **(published)** no longer widens the page when its content has a long unbreakable line (a URL in a `<pre>`, a row of tabs): its grid column is `minmax(0, 1fr)` instead of `auto`, which grew to the content's width and scrolled a phone screen sideways.
- **Cookie consent:** a `cookie_name` with regex characters (`app.consent`) is matched literally when the bar checks for an earlier choice.

### Upgrade notes

- Republish the frontend files (`php artisan vendor:publish --tag=kinetix-components --force` is safe for these vendor-managed files) to get the three changes. The new config key arrives through the config merge; nothing to add by hand.

## [0.311.0] - 2026-12-11

### Added

- **Tables:** `->timezone(bool|string|Closure|null)` on `DateFilter`, `DateRangeFilter`, `DateTimeFilter`, `WeekFilter`, `MonthFilter` and `YearFilter`: the zone the picked value is read in. `true` reads it in the display timezone for any column, a name or a closure picks a zone, `false` compares as stored. See [Tables](docs/tables.md#date-filters-in-the-reader-s-timezone).
- **Exports:** `ExportColumn::timezone(string|Closure|null)` writes date-times in a zone, fixed or given by a closure that receives the record; `date` casts are never shifted. See [Import & export](docs/import-export.md#typed-cells-dates-numbers-and-text).
- **Integration logs:** `useKinetixLogTime()` in `kinetixLogFormat.ts` **(published)**; `formatTime()` takes an optional formatter.

### Changed

- **Tables:** with `kinetix.formats.display_timezone` set, the date filters read the picked day, week, month, year or date-time in that zone, the one the table shows its dates in, for columns the model casts as date-times (and its timestamp columns). They query `column >= start AND column < next` in `app.timezone` instead of `whereDate()`/`whereMonth()`/`whereYear()`, so an index on the column is used. Before, the picked day was a UTC day: a row shown as Dec 11, 7:30 PM in Mexico City only matched Dec 12. The pickers' *Today*/*Now*/*This week* presets read the same zone's clock (`FilterData::$timezone`). Columns cast as `date`, columns without a cast and setups without a display timezone build the same SQL as before.
- **Integration logs:** `ApiLogsTable`, `WebhookLogsTable` and `LogDetailModal` **(published)** show times in the reader's zone and Kinetix's locale, with seconds, instead of the browser's zone and locale.

### Upgrade notes

- If you set `display_timezone` and a report or test relied on UTC days in a date filter, add `->timezone(false)` to that filter.
- New methods on classes you may extend: the date filters get `timezone()`, `getFilterTimezone()`, `conversionTimezone()`, `whereInstantRange()`, `startOfDayIn()` and `storedValue()` (trait `Tables\Filters\Concerns\InterpretsInTimezone`); `ExportColumn` gets `timezone()`. A subclass in your app that already defines a method with one of those names must rename it.
- Republish the frontend files (`php artisan vendor:publish --tag=kinetix-components --force` is safe for these vendor-managed files) to get the log viewer change.

## [0.310.0] - 2026-12-11

### Added

- **Forms:** `DateTimePicker::userTimezone()` inside `Repeater` and `TableRepeater` rows. Each row is shown in the user's zone and stored in `app.timezone`, through layouts and nested repeaters, with locked (disabled) row values still restored from the stored rows. An autosave `TableRepeater` converts on its per-row endpoint: the column's zone is sealed in the descriptor with the allowlist. Rows that come from a relation reach the page as arrays when there is something to convert. See [Forms](docs/forms.md#in-the-user-s-timezone-usertimezone).

### Upgrade notes

- New methods on classes you may extend: `Repeater::rowsToUserTimezone()`, `rowsFromUserTimezone()`, `zonedSubFields()` and `convertRowTimezones()`; `TableRepeater::columnZones()`; `DateTimePicker::fromUserTimezone()`. `Repeater` now overrides `hydrate()` (it calls the parent). A subclass in your app that already defines a method with one of those names must rename it. Without `->userTimezone()` on a sub-field nothing changes.

## [0.309.0] - 2026-12-11

### Added

- **Forms:** `DateTimePicker::userTimezone(bool|string|Closure $timezone = true)`: show and capture the value in the user's timezone while it is stored in `app.timezone` (keep it UTC). Filling converts the stored value (a `datetime` cast, a naive value, an ISO instant; values filled as an array count as stored) to the user's wall time, and `getState()` converts the submission back to `Y-m-d H:i:s` in `app.timezone`, on every Kinetix save path. `true` uses `kinetix.formats.display_timezone` for the current team; a zone name or a closure given the record picks one. The Now preset reads that zone's clock and `default()` is shown in it. No effect inside a `Repeater`; `DatePicker` and `TimePicker` never convert. See [Forms](docs/forms.md#in-the-user-s-timezone-usertimezone).

### Upgrade notes

- `DateTimePicker` gained `userTimezone()`, `getUserTimezone()` and `toUserTimezone()`, and now overrides `hydrate()`, `dehydrate()` and `toData()` (each calls the parent). A subclass of `DateTimePicker` in your app that already defines a method with one of those three new names must rename it. Without `->userTimezone()` nothing changes.

## [0.308.0] - 2026-12-11

### Added

- **Timezones:** `useKinetixZonedTime()` **(published)**: store date-times in UTC, show and capture them in the user's zone. `toLocal()` turns a stored value (Laravel's JSON instants, or a naive value in `app.timezone`) into the user's wall time in the date-time pickers' `Y-m-dTH:i` format; `toStorage()` turns the user's input back into `Y-m-d H:i:s` in `app.timezone`; `toUtc()` gives an ISO UTC string; `format()` formats in the user's zone and Kinetix's locale. The zone is the `timezone` option (e.g. the user's own), else `kinetix.formats.display_timezone` for the current team, else the browser's. Calendar dates (`Y-m-d`) and bare times are never converted; DST gaps and overlaps resolve as Carbon does. No date library is added. See [Timezones](docs/timezones.md).
- **Timezones:** `kinetixZonedTime.ts` **(published)**, the same conversions without Vue (`parseKinetixDateTime`, `wallTimeToInstant`, `instantToWallParts`, `formatWallTime`, `isValidTimezone`, `browserTimezone`).
- **Timezones:** `kinetix_config.display_timezone`, the display timezone resolved on the server for the current team (null when unset), and its `display_timezone` field on the `KinetixConfig` type in `types/kinetix.ts` **(published)**.
- **Agent skill:** `kinetix-timezones`, and the [Timezones](docs/timezones.md) docs page.

### Upgrade notes

- Re-publish the components tag to get the two new composables and the type. Nothing changes until a page uses them.

## [0.307.0] - 2026-12-11

### Added

- **Billing:** `Billing\Exceptions\PlanFeatureUnavailableException`, the 403 behind every plan gate on a route: `plan.feature`, `kinetix.plan` when it does not redirect (JSON, or no `kinetix.billing.upgrade_url`), and a plan or usage-limit denial of `kinetix.entitled`. It extends `HttpException` with the same status and message, and carries `feature` (the plan dot-path, e.g. `capabilities.api` or `usage.projects`), `entitlement`, `label` and `limitReached`. An app's error page can now tell "your plan doesn't include this" from "your role doesn't allow it" on a direct URL, and offer an upgrade instead of telling a team owner to ask the owner for access. See [Billing](docs/billing.md#tell-a-plan-denial-from-a-permission-denial).
- **Billing:** `UpsellResponse::forDenial(PlanFeatureUnavailableException $denial)`, the upsell answer for a denial that names what the plan lacks; `UpsellResponse::make($message)` keeps working and throws the same exception with no feature.
- **Entitlements:** `Verdict` carries the plan dot-path behind a plan or limit denial (`$verdict->planFeature`, a new trailing argument of `Verdict::deny()`).

### Changed

- **Billing:** `plan.feature` throws `PlanFeatureUnavailableException` instead of calling `abort(403)`; `UpsellResponse` and `Verdict::enforce()` throw it instead of a plain `HttpException`. Status and message are unchanged.

### Upgrade notes

- Nothing to change. An exception handler that matches `HttpException` or a 403 status keeps matching; only code that compares the exact class (`get_class($e) === HttpException::class`) would miss the subclass. No method was added to a class you extend.

## [0.306.0] - 2026-12-09

### Changed

- **The onboarding card stays short however many steps it has.** `<KinetixOnboardingChecklist>` (card variant) used to list every step open, about 1,000px tall for ten steps on a desktop and 1,450px on a phone. Now:
  - every pending step is listed on one numbered line, and only one is open at a time: the next one by default, with its description, CTA and *Mark as done*;
  - completed steps fold into a *Completed (n)* group the reader can open to see them again;
  - a **minimize** control folds the card to its header, progress bar and the next step with its CTA. The choice is kept in `localStorage` per user and team;
  - once complete with `:hide-when-complete="false"`, the card reads *You're all set*.

  Ten steps now take about 720px on a phone, or 150px minimized. The sidebar variant is unchanged.
- **The card has color.** A tinted header, numbered badges, a gradient progress bar and solid CTAs, all in one accent color:
  - `accent="auto"` (default) follows the theme's `primary` when it has a hue, and falls back to blue when the theme is neutral;
  - `primary`, `blue`, `indigo`, `violet`, `emerald`, `amber` and `rose` pick a fixed accent;
  - `appearance="plain"` keeps the neutral look.

### Added

- `useKinetixOnboarding()` returns `minimized` and `setMinimized(value)` for a custom UI.
- `buttonShape(size)` in `useKinetixShadcnVariants`: a button's shape and size without its colors, for a button painted with a color of its own.
- New strings in every locale: `onboarding_minimize`, `onboarding_expand`, `onboarding_completed_count`, `onboarding_next`, `onboarding_all_done` and `onboarding_all_done_hint`.

**(published)** Republish these files:
- `KinetixOnboardingChecklist.vue`
- `Onboarding/OnboardingChecklistCard.vue`
- `Onboarding/onboardingAccent.ts` (new)
- `useKinetixOnboarding.ts`
- `useKinetixShadcnVariants.ts`

**Upgrade note:** a host that generates its vue-i18n locales from the lang files regenerates them to pick up the new strings.

## [0.305.1] - 2026-12-09

### Fixed

- **A strict form held a one-key field to one key.** Under `strictOptions()` (member custom fields, report parameters), a `Select` or `Radio` accepted a list whose items were all options (`color: ['red']`), so the code reading it got an array where it expected a key. Only a `CheckboxList` takes a list now; a list for a one-key field fails with `validation.in`. **Upgrade note:** a `Select` subclass of your own whose value is a list of keys overrides `protected function holdsSeveralOptions(): bool` to return `true`.
- **The schedule editor's frequencies read in the reader's language.** `<KinetixReportSchedules>` showed *Once / Daily / Weekly / Monthly* in English whatever the locale; it now uses the `kinetix.report_frequency_*` strings the schedules list already used. **(published)** `KinetixReportSchedules.vue`.

## [0.305.0] - 2026-12-09

### Added

- **Reports ask for parameters before a run.** `Report::parameterSchema()` returns Kinetix form fields: `<KinetixReportLauncher>` opens a dialog with them before queueing, and `<KinetixReportSchedules>` shows them under the report and frequency. Launch and schedule create/update validate against the fields (422 under `parameters.<name>`) and store only their values; a field left out takes its default. A report without a schema keeps today's pass-through. **(published)** `KinetixReportLauncher.vue`, `KinetixReportSchedules.vue`, `useKinetixReportTypes.ts`, `types/kinetix.ts` (`ReportTypeData.parameters`), the translations.
- **`ReportPeriod`: periods relative to the run.** A select of `ReportPeriodPreset` (today, yesterday, last 7/30 days, this/previous week, month, year). A schedule keeps the preset and each run stores the days it resolved to when it was created, so a weekly *Previous week* schedule exports the week that just ended every time, and a retry exports the same days again. `$this->period('period')` gives `[from, to]` as `CarbonImmutable` in `app.timezone`. "Today" is read in the run's team zone (`periodTimezone($teamId)`, by default the team's `display_timezone`, also for scheduled runs).
- **The runs table and the schedules list say what each run covered**: a Parameters column ("Period: Previous week (2026-11-30 – 2026-12-06) · Branch: North"), shown once a listed report has a schema; `describeParameters()` words it.
- `DisplayTimezone::forTeam($teamKey)`: a given team's display zone, for code with no request (the callback hears that team's model).

### Changed

- `KinetixMemberFields` now renders through the new internal `Form/KinetixSchemaFields.vue`, which the report forms share. **(published)** both files.

**Upgrade note:** `Report` gained four public methods: `parameterSchema(): array`, `period(string $name = 'period'): ?array`, `periodTimezone(int|string|null $teamId): ?string` and `describeParameters(array $parameters): ?string`. Check your `Report` subclasses before upgrading:
- **A different signature is a fatal error on load.** A method of the same name that isn't `public`, takes other parameters or returns another type fails with *Declaration … must be compatible*. A report that kept its date range in `protected function period()` is the usual case. Rename yours (for example to `reportPeriod()`).
- **A compatible signature is silently picked up.** Kinetix calls `parameterSchema()`, `periodTimezone()` and `describeParameters()` itself: when building the launcher and schedule forms, validating parameters, resolving period presets, and in the runs table's Parameters column. Kinetix never calls `period()`. If one of your methods has a compatible signature but means something else, rename it.

## [0.304.0] - 2026-12-09

### Added

- **`<KinetixAnnouncementManager>` speaks to the team when announcements are team-scoped.** Its empty list said an entry lands in everyone's *What's new* feed even when only the team would read it. In a team it now says the people in the team will see it (`kinetix.announcements_empty_hint_team`, in every locale), and the new `title` and `emptyHint` props replace the heading and the hint for an app that shows its announcements elsewhere. **(published)** `KinetixAnnouncementManager.vue` and the translations.
- **`<KinetixDocs sticky-offset="5rem">`: the side rails stick below a fixed site header.** Both rails stuck 1rem from the top, under a site's fixed header. The prop sets the `--kinetix-sticky-top` CSS variable, which the rails (also the help center's *On this page* rail) and their height read, and a heading reached from the list stops below the header too; a layout may set the variable itself. Unset, nothing moves. **(published)** `KinetixDocs.vue`, `KinetixPageToc.vue`.
- **The list of published paths ships with the package**, `resources/published-paths.json`, so a linter config can import it and follow new publish paths with each release.

### Changed

- **`kinetix:install` knows Vite+.** In an app with `vite-plus` (package.json or vite.config) it prints the `lint.ignorePatterns` block for `vite.config.ts`, importing the shipped list, instead of the ESLint one: Vite+'s linter (Oxlint) reads neither `.prettierignore` nor `eslint.config.js`. It still writes `.prettierignore`, which Vite+'s formatter (Oxfmt) reads. The ESLint block comes from the same list.

### Fixed

- The installation docs' ESLint block named `resources/js/types/index.ts` instead of the published `types/kinetix.ts`.

## [0.303.0] - 2026-12-09

### Added

- **Dates can be shown in the reader's timezone.** Columns and infolist entries showed a date in the zone it came in, `app.timezone` (UTC on most servers), so anything a team in Mexico City recorded after 18:00 read as the next day. New `kinetix.formats.display_timezone` (`KINETIX_DISPLAY_TIMEZONE`): an IANA name, or `[Class::class, 'method']` given the current team (null outside one) and returning one, run once per request and team. `TextColumn` and `TextEntry` get `->timezone(string|Closure)`, a zone or a closure given the record, which overrides it. Null (the default) keeps today's output.
- A calendar date is never shifted: a `date` / `immutable_date` cast (any format) or a `Y-m-d` string is shown as stored. Stored values, queries, filters, exports and the date pickers stay in `app.timezone`.
- `Happones\Kinetix\Support\DisplayTimezone::current()`: the zone for the current request, for dates the app formats itself.

### Upgrade notes

- `FormatsDates::formatDateValue()` (protected) takes an optional `?Model $record` second argument. A subclass of `TextColumn` or `TextEntry` that overrides it must accept that argument.

## [0.302.0] - 2026-12-09

### Added

- **`billing.plan_available`: which plans each billable may pick.** A callable array (or invokable class) given `($billable, Plan $plan)` and returning bool; null keeps the default, the active plans. The billing page lists the plans it allows and `POST billing/subscribe` accepts only those, so a plan negotiated for one team can stay inactive (out of the public catalog) and be offered to that team alone. `BillingManager::planAvailable($plan)` and `mayChoosePlan($slug)` expose the same answer to app code.
- **Each role in `GET permissions/roles` carries `label`**, resolved like the members screen (`permissions.role_label`, then the translated presets, else null). `<KinetixRolesOverview>`, `<KinetixRoleMatrix>`, `<KinetixRoleManager>` and the delete dialog title roles with it, else with the name made readable (`night-shift` → `Night Shift`); the role editor still edits the `name`. New `roleTitle(role)` in `useKinetixMembers`. **(published)** those components, `resources/js/composables/useKinetixMembers.ts` and `resources/js/types/kinetix.ts`.

### Security

- **`POST billing/subscribe` took any plan in the table, active or not.** The only check was that the slug existed, so a customer who sent the slug of a retired plan, an old price row or another team's custom plan got that plan, with its price and limits. Subscribe now takes only the plans the billable may pick (active ones by default), plus the plan it is already on, so a customer on a retired price can still change its billing cycle. An unknown slug and a refused one get the same validation error, so a guessed slug never confirms that a plan exists. `BillingManager::subscribe()` called from app code does not apply the rule.
- **Every team saw how many people hold the super-admin role.** Inside a team the Roles screen listed the protected roles, with a count that included assignments made without a team: platform staff, who are not members of that team. Inside a team, protected roles (`permissions.protected_roles`, the super-admin by default) are now listed only to a super-admin, and `usersCount` counts only the current team's assignments. A teamless assignment grants nothing inside a team, so it was never a member there. Outside any team the teamless ones are counted, as before. The in-use check before a delete still counts both.

### Upgrade notes

- A host that lets customers subscribe to inactive plans on purpose must allow them in `billing.plan_available`.
- A screen of your own that reads `usersCount` for a global role now gets the current team's members only.

## [0.301.1] - 2026-12-09

### Fixed

- **A role name with accents or ñ showed a capital in the middle of a word** (`Nóminas QA1209` read `NóMinas QA1209` in the invitations' role picker and member cards). `roleLabel()` capitalized with `\b\w`, which knows only ASCII letters, so `ó` split the word. It now capitalizes the first letter of each word with Unicode letter classes (`nóminas` → `Nóminas`, `support-agent` → `Support Agent`, as before), and shows a name that already has a capital letter as it is, since a person wrote it that way. **(published)** `resources/js/composables/useKinetixMembers.ts`.

## [0.301.0] - 2026-12-09

### Added

- **The activation page starts with the name given at invitation.** The name typed when inviting was stored on the provision but never reached the page, so the person typed it again (the field is required). `showActivation()` now passes `name`, and `<KinetixMemberActivation>` takes a `name` prop as the field's starting value; the field stays editable and required.
- **`membership.redirect_after` takes a route name or a callback.** Every activation landed on one fixed path, so an app with the team in its URLs (`/{team}/dashboard`) had nowhere to send the new member but its public home. It now takes a path (as before), a route name, whose team parameter (`{current_team}` or one in `tenancy.team_parameters`) is filled with the invitation's team by its route key, or `[Class::class, 'method']` given `($user, MemberProvision $provision)` and returning a URL. The team comes from the invitation, never the session. A route that can't be built with the team alone lands on `/` and is reported. The intended URL still wins, as before.
- `KinetixTeams::teamParametersOf($route)`: the team parameters of a given route, for building URLs to it.

### Upgrade notes

- **(published)** If your `Kinetix/MemberActivation` page declares its props, add `name?: string | null` and pass `:name="name"` (see the docs' activation page). A page whose root is `<KinetixMemberActivation>` already receives it through attribute fallthrough.
- A `redirect_after` that is also the name of a route now goes to that route rather than being used as a relative path.

## [0.300.0] - 2026-12-09

### Added

- **Kinetix also schedules the flows, channels and scheduled-reports commands.** While their module is on: `kinetix:flows:resume` every minute, `kinetix:channels:sync` every five minutes, and `kinetix:reports:send --frequency=daily|weekly|monthly` at the new `kinetix.schedule.reports_at` (`KINETIX_SCHEDULE_REPORTS_AT`, default `06:00`, app timezone; weekly on Mondays, monthly on the 1st). They follow `kinetix.schedule.enabled` like the 0.299.0 tasks, and `kinetix:doctor` now names them when nothing schedules them.
- For `kinetix:reports:send`, an app entry skips Kinetix's entry for the same `--frequency` only; an app entry without `--frequency` (which sends every enabled report) skips all three. A custom frequency label still needs the app's own entry.

### Changed

- An app's scheduler entry is now matched by whole command word, also when its options were given as an array (`['--frequency' => 'daily']` compiles to `--frequency='daily'`).

### Upgrade notes

- **With channels on, the scheduler starts asking each linked line's provider for its status every five minutes**, if you weren't scheduling `kinetix:channels:sync` already. With scheduled reports on, the daily, weekly and monthly reports start going out at 06:00 unless you already schedule them; set `KINETIX_SCHEDULE_REPORTS_AT` to move them.
- Already scheduling any of these in `routes/console.php`? Nothing runs twice: Kinetix's matching entry skips itself.

## [0.299.0] - 2026-12-09

### Added

- **Kinetix puts its maintenance commands on the app's scheduler.** They only ran when the app scheduled them itself, and nothing said when it hadn't: report schedules never fired, and API logs, webhook deliveries and report runs grew past their `retention_days`. While their module is on, Kinetix now registers `kinetix:report-schedules:dispatch-due` (every minute), `kinetix:report-runs:prune`, `kinetix:api-logs:prune` and `kinetix:webhooks:prune` (daily), next to the `kinetix:exports:prune` added in 0.297.0, each `withoutOverlapping()->onOneServer()`. They run wherever the app runs `schedule:run`. `kinetix.schedule.enabled` (`KINETIX_SCHEDULE`) `false` leaves all of them to the app. A command the app already schedules itself is skipped at run time, so it never runs twice. New docs page: Scheduled maintenance.
- `kinetix:activity:prune` deletes the audit trail past `activity.retention_days` (365), which can't be undone, so it is scheduled only with `kinetix.schedule.activity_prune` (`KINETIX_SCHEDULE_ACTIVITY_PRUNE`, default `false`).
- `kinetix:doctor` warns when an enabled module's command isn't on the scheduler (neither Kinetix's entry nor the app's), and notes when the activity log is never pruned.

### Fixed

- **A report schedule could fire twice.** `kinetix:report-schedules:dispatch-due` read the due schedules, dispatched them, then moved them forward: two runs at once (two servers, or two scheduler entries) dispatched the same firing twice. Each schedule is now claimed (moved forward only if no other run did first) before it is dispatched.

### Upgrade notes

- **After upgrading, the scheduler starts pruning** API logs, webhook deliveries and report runs older than their `retention_days`, for the modules you have on, if it wasn't already. Raise those values first if you need to keep more, or set `KINETIX_SCHEDULE=false` to keep scheduling them yourself.
- If you already schedule any of these commands in `routes/console.php`, nothing runs twice: Kinetix's entry for that command skips itself. `schedule:list` shows both.
- The server still needs Laravel's cron entry (`* * * * * php artisan schedule:run`).
- The `onOneServer()` entries need a cache store with locks (database, redis, memcached, dynamodb, file or array).

## [0.298.0] - 2026-12-09

### Added

- **`authorize` for the modules that opened only in `local`.** Eight modules are guarded by one ability that Kinetix defines when the app doesn't: `viewKinetixReportsCenter`, `viewKinetixPdf`, `viewKinetixApiLogs`, `manageKinetixAnnouncements`, `viewKinetixQueue`, `viewKinetixMail`, `viewKinetixHealth` and `revealKinetixConfidential`. That definition allows only the `local` environment, so a module that worked on a laptop answered 403 to everyone in production. Each module now takes `authorize` next to `enabled` (`reports_center.authorize`, `pdf.authorize`, `api_logs.authorize`, `announcements.authorize`, `queue.authorize`, `mail_templates.authorize`, `health.authorize`, `confidential.authorize`) **(published)**: a permission name, asked with the user's `can()` in the current team, or a callable array / invokable class `($user, ...$arguments): bool`. `null` (the default) keeps the local-only behaviour, and an app's own `Gate::define()` still wins over it.
- **`kinetix:doctor` reports a module that is on and still opens only in `local`**: an error outside `local`, a warning in `local` (where it works only because of the environment). It also reports an `authorize` value nobody can pass: neither a permission name nor a callback, the ability's own name, or a permission name nothing answers (no `Gate::define()` for it and spatie/laravel-permission not installed). Running the doctor in CI catches a missing definition that tests hide by defining the gate themselves.
- Every module's docs page and skill now say up front who may open it and how to decide.

### Fixed

- **A report's download link refused users whose access comes from a team role.** The link the notification sends has no team segment, and `viewKinetixReportsCenter` was asked before the run was found, outside any team: a permission or role held per team never counted, so the download answered 403. The ability is now asked inside the run's own team, after the membership check.

### Upgrade notes

- Nothing changes until you set an `authorize` option. Run `php artisan kinetix:doctor` in your production-like environment: an error under "Module access" means that module answers 403 to everyone there today. Set its `authorize` option or define its ability.

## [0.297.0] - 2026-12-09

### Added

- **Export history (opt-in).** With `kinetix.exports.history.enabled` (`KINETIX_EXPORT_HISTORY`, default `false`) every export is recorded as an `Exports\ExportRun`: who started it, in which team, its status, the rows written and skipped, and the file. The new `<KinetixExportRunsTable :poll>` **(published)** (composable `useKinetixExportRuns`) lists the current member's exports in the current team, with download, cancel (queued or running; the job stops at its next chunk) and retry (failed or cancelled). The completion notification then links to the run (`kinetix.export-runs.download`), which works for as long as the file is kept (`history.retention_days`, default 7), instead of a token that expires after `download_ttl`. A run belongs to the user who started it, since its file holds the rows they could see: other members get a 404, and the new `viewAnyKinetixExportRuns` gate (false until the app defines it) lets admins list, download and cancel the whole team's. Retry stays with the launcher. Download and retry ask the exporter's `authorize()` again inside the run's team, and retry re-checks a relation manager parent's `view` policy. A failed run stores only the exception's class, never its message. Migration `2026_01_01_000056_create_kinetix_export_runs_table` **(published)**, tag `kinetix-exports-migrations`; `kinetix:doctor` reports the history switched on without its table.
- **`Exporter::exportLabel()`**: the export's name in the history, the model's plural by default.
- **Export files are cleaned up.** Files in `kinetix-exports/` (exports, an import's failed rows, personal-data exports) stayed on the disk forever, though their links expire after `download_ttl`. The new `kinetix:exports:prune` deletes loose files older than `download_ttl` that no history run keeps (none when `download_ttl` is `null`), expired history runs with their files, and failed or cancelled runs past retention. Kinetix schedules it daily, so it runs wherever the app runs `schedule:run`; `kinetix.exports.auto_prune` (`KINETIX_EXPORTS_AUTO_PRUNE`) `false` turns that off.
- `ExportAction` dispatches `kinetix:export-runs-changed`, so an open history refreshes at once.
- TypeScript: `KinetixExportRunsPayload` **(published)**. New strings in every locale: `export_runs_export_column`, `export_runs_failed_column`, `export_runs_loading`, `export_runs_load_failed`, `export_runs_empty`, `export_run_not_cancellable`, `export_run_not_retryable` **(published)**.

### Changed

- `useKinetixReportRuns` now delegates to a shared `useKinetixRunsTable` composable **(published)**; its API and behaviour are unchanged.
- `ExportProcessor`'s constructor takes a new trailing `?int $runId = null`. Code that builds the job itself keeps working.

### Upgrade notes

- **Old export files are deleted after this upgrade** once the scheduler runs: anything in `kinetix-exports/` on the private disk older than `kinetix.exports.download_ttl` (24 h by default), whose links had already expired. Set `KINETIX_EXPORTS_AUTO_PRUNE=false` first if you need to keep them.
- To use the history: `php artisan vendor:publish --tag=kinetix-exports-migrations`, `php artisan migrate`, set `KINETIX_EXPORT_HISTORY=true`, re-publish the components (`php artisan vendor:publish --tag=kinetix-components --force`) and mount `<KinetixExportRunsTable />`.

## [0.296.5] - 2026-12-09

### Fixed

- **A notification action that opened a page left the drawer on top of it (published).** Clicking an action with an internal `url` or an `inertiaVisit` (such as "Review request") visited the page, but the notifications drawer stayed open over it, so the click looked like it had done nothing. The drawer now closes once the visit lands on another page. It stays open when the visit fails, when it ends back on the same page (a `post` that redirects back), for a new tab, and for actions that don't navigate.

### Upgrade notes

- Re-publish the stores (`php artisan vendor:publish --tag=kinetix-components --force`, which includes `stores/kinetixNotifications.ts`).

## [0.296.4] - 2026-12-09

### Fixed

- **Help showed no articles and its search failed for everyone on Laravel 13 with the help cache on.** Laravel 13's skeleton sets `cache.serializable_classes` to `false`, so a store that serializes (redis, file, database) hands every object back as `__PHP_Incomplete_Class`. The help index cached `HelpArticle` objects, and from the second request on `{team}/_kinetix/help` and `{team}/_kinetix/help/search` answered 500 with a `TypeError`. The index is now cached as plain arrays (`HelpArticle::toArray()` / `fromArray()`) under a new key, and an entry in any other shape is rebuilt instead of trusted. Hosts that allowed `HelpArticle::class` in `serializable_classes` as a workaround can remove it.
- **The same setting broke billing when `kinetix.billing.cache.ttl` was set.** The plan catalog cached the `Plan` models, and the incomplete class it got back failed outside the fallback, so every plan lookup threw a `TypeError`. It now caches the rows' attributes and hydrates them as a fresh query would; an unreadable entry falls back to the query.
- **A help request that failed read as an empty manual (published).** `<KinetixHelpCenter>` showed "No help articles yet." when the list request failed. It now shows an error with a retry button. `<KinetixHelpArticle>` showed "This article is not available." for any failure; it now says so only for a 404 or 403 and offers a retry otherwise. `useKinetixHelp()` exposes `articlesError`, `articleNotFound` and `reloadArticle()`.

### Upgrade notes

- Re-publish the components (`php artisan vendor:publish --tag=kinetix-components --force`) for the Help Center error states. Three new strings ship in every locale: `help_load_failed`, `help_article_load_failed`, `help_retry`.
- The help index and plan catalog use new cache keys, so the old entries are never read again and expire on their TTL. Nothing to clear.

## [0.296.3] - 2026-12-09

### Fixed

- **A second click on Finish sent a wizard's form again (published).** `<KinetixWizard>` emits `finish` and can't wait for the request its handler starts, so the Finish button was enabled again while `form.post()` was still running. A second click sent the form twice, and when the first save renamed the team, the second went to the old slug's URL and failed. The wizard now takes the save's state through a new `busy` prop (`:busy="form.processing"`). While it is `true`, Back, Finish and the step indicator are locked, the actions slot's `next`/`prev`/`finish` do nothing, and Finish shows a spinner. The default Back/Next buttons now render through `KinetixButton`, so the `beforeNext` guard and the `slug` completion call show the same spinner.

### Upgrade notes

- Re-publish the components (`php artisan vendor:publish --tag=kinetix-components --force`) if you use `<KinetixWizard>`, then pass `:busy="form.processing"` wherever `@finish` saves a form. A wizard whose `finish` handler only navigates needs no change.

## [0.296.2] - 2026-12-09

### Fixed

- **The error page for another team's URL could still end in a fatal error on inertia-laravel 3.** The 0.296.1 fix ran each `kinetix_*` share closure without aborting, but a prop kept between visits (`kinetix.shared_props.once`, which lists `kinetix_tours` and others by default) hands Inertia a once prop that Inertia resolves after the closure has returned, outside that scope. Such a prop that reads the team (the tours a host registers per team, features, onboarding, permissions) aborted 404 inside the exception handler again. `KinetixSharedProps::once()` now runs its resolver without aborting, whether or not the prop is kept.

### Upgrade notes

- Nothing to re-publish.

## [0.296.1] - 2026-12-09

### Fixed

- **The error page for another team's URL ended in a PHP fatal error.** An error page renders the shared props for the URL that failed. When that URL named a team that isn't the user's (another team, a team the user was removed from, or the old slug of a renamed team), `kinetix_config.team_id` resolved the team through `KinetixTeams::currentTeamKey()`, which aborted 404 again inside the exception handler; nothing catches that, so the request died with an uncaught `NotFoundHttpException` and an empty 500 instead of the 404 page. Every `kinetix_*` shared prop now resolves the team without aborting: on such a URL it gets no team (`team_id` null, team-scoped feeds empty), as for a user without a team. Nothing is memoized for the refused team, so `currentTeamKey()`, `currentTeam()` and `keyFor()` still answer 404 on the same request.

### Added

- `KinetixTeams::currentTeamKeyOrNull()` and `KinetixTeams::currentTeamOrNull()`: the current team like `currentTeamKey()` / `currentTeam()`, but null instead of a 404 for a team that isn't the user's. For a host's own shared props and layout code. `KinetixTeams::withoutAborting($callback)` runs any code that way. See [Display code: no team instead of a 404](docs/team-switcher.md#display-code-no-team-instead-of-a-404).

### Changed

- A page whose route has no membership middleware is no longer 404'd by Kinetix's shared props alone. Its own reads through `keyFor()` / `currentTeam()` still are, and so is any route behind `SetPermissionsTeam`.

### Upgrade notes

- Nothing to re-publish. If your own `HandleInertiaRequests::share()` resolves the team with `currentTeamKey()` / `currentTeam()`, switch it to `currentTeamKeyOrNull()` / `currentTeamOrNull()`, or the error page for another team's URL still dies the same way.

## [0.296.0] - 2026-12-08

### Fixed

- **Subscribing again after a lost Stripe webhook created a second subscription, and Stripe charged both.** `subscribe()` decided between swapping and creating from Cashier's local row only. That row is written by Stripe's webhooks; when one was lost (a renewal, the payment of an overdue invoice) it stayed `past_due`, `unpaid` or canceled with `ends_at` in the past while Stripe kept the subscription active, so the team looked unsubscribed and Kinetix created a new one next to it. Now, when the local row is not valid, `subscribe()` lists the customer's subscriptions in Stripe before creating anything (one call, only on that path):
  - one live subscription of the type is written back onto the local row and swapped to the chosen price (resumed first when set to cancel);
  - one `past_due` or `unpaid` refuses the change: the customer pays the open invoice or updates the card;
  - more than one refuses any change and reports an exception naming the Stripe subscription ids;
  - none creates the subscription as before. A failing Stripe read creates nothing.

  Subscriptions without type metadata (all those Kinetix created before) match by the local row's type or by a catalog price. See [One subscription per billable](docs/billing.md#one-subscription-per-billable).
- **Two quick clicks on Subscribe could create two subscriptions.** A paid subscribe now holds an atomic cache lock per billable and subscription type; a second request meanwhile is refused instead of waiting. A cache store without locks, or one that fails, runs unlocked and reports the failure, so subscribing never depends on it.
- **A refused subscription ended a running no-card trial.** The trial was cleared before the payment method was checked, so "add a payment method first" also ended the trial. Every refusal now comes before anything is written.

### Added

- **`billing.before_new_subscription`**: a callable array receiving `($billable, Plan $plan, string $priceId, string $type)` right before a new subscription is created (never on swaps). Throw `BillingActionException` to refuse it with a message the customer sees.
- New subscriptions carry `metadata.type` and `metadata.name` with the configured `billing.subscription`, as Cashier's Checkout does, so Cashier's webhook types the local row correctly when it creates it.
- `BillingActionException::subscriptionNeedsAttention()`, `::duplicateSubscriptions()` and `::subscriptionInProgress()`, with their messages in every locale (`billing_subscription_needs_attention`, `billing_duplicate_subscriptions`, `billing_subscription_in_progress`).

### Changed

- `BillingManager::subscribe()` can now throw those three `BillingActionException`s. The bundled controller shows their message as an error toast; a host calling `subscribe()` directly should catch `BillingActionException` as it already does for a missing payment method.

### Upgrade notes

- Nothing to publish. With several app servers, use a shared cache store (Redis, database) so the subscribe lock holds across them.
- A team already charged for two subscriptions is not changed automatically: its next plan change is refused and reported with both ids. Cancel the extra one in Stripe (and refund it if needed).
- Keep Stripe's `customer.subscription.*` and `invoice.*` webhooks configured: they still keep every status change in sync; this check only stops a lost one from charging twice.

## [0.295.5] - 2026-12-05

### Fixed

- **Toasts a page arrived with never showed** **(published components)**. `<KinetixToaster>` fired the toasts of a full page load (the Inertia flash channel and the `kinetix_toast` prop) in its own setup, but vue-sonner's `<Toaster>` inside it subscribes in ITS setup, which runs later, and vue-sonner never replays a toast published before a subscriber exists. Inertia visits were fine, since their flash event arrives with the toaster mounted; every full page load with a flash showed nothing, most visibly the return from an OAuth provider after linking an account (0.295.4). The toaster now delivers those toasts once it is mounted. A spec with the real vue-sonner and a browser check (`npm run test:e2e:toaster`, gallery specimen `toaster-initial-flash`) cover it; both fail on the old code.

### Upgrade notes

- Re-publish the components (`php artisan vendor:publish --tag=kinetix-components --force`).

## [0.295.4] - 2026-12-05

### Fixed

- **Connected accounts: after linking, the user landed on the wrong page and saw no message.** The link callback answered with `->with('status')` / `->with('error')`, flashes Kinetix never shares or shows, so "linked", "failed" and "this account is already linked to another user" were lost. And since 0.295.2 the callback runs on `APP_URL`, so the fixed `connected_accounts.redirect` (default `/`) sent a team on subdomains to the public apex page instead of its workspace. Now:
  - the outcome is a Kinetix toast (`KinetixFlash`), shown by `<KinetixToaster>`; the `status` / `error` flashes are still set for apps that read them;
  - the user goes back to **the page the link started from**, kept in the session from the `Referer` of `redirect/{provider}` and only when it has the same origin as that request, so the callback never redirects to another site or another team's host;
  - `connected_accounts.redirect` is the fallback when there is no such page, and it also takes a callable array, `[Class::class, 'method']`, called with the user and the provider key.

  With teams on subdomains the session must be shared across the subdomains (`SESSION_DOMAIN`), as subdomain tenancy already requires. See [Connected accounts → After linking](docs/connected-accounts.md).

### Upgrade notes

- If you set `connected_accounts.redirect` to send users to a page after linking, they now return to the page they started from instead; your value is used only when there is none. To keep a per-user destination, make it a callable array.

## [0.295.3] - 2026-12-05

### Fixed

- **A modal with `scrollBody` could scroll its whole panel off screen** **(published components)**. An absolutely positioned helper inside the form (an `sr-only` hint, a hidden native select) took the ScrollArea root as its containing block, escaped the viewport's clipping and overflowed the panel at its static position. The modal's fixed wrapper then had something to scroll even though the panel fit: in a 1280×560 window a 488 px panel left the wrapper with 1,130 px of scroll (reproduced in the gallery: 1,343 px, panel at -727 px after the wheel), and wheeling past the end of the form scrolled the panel away, leaving only the backdrop. It hit every create/edit modal on a short screen. The ScrollArea viewport (`primitives/ScrollArea.vue`) is now `relative`, so those helpers stay inside the scroller (KinetixSheet's body gets the same fix), and a `scrollBody` panel in `KinetixModal` is `overflow-hidden` as a second guard. The ScrollArea root is not clipped, so the viewport's keyboard focus ring stays visible, and neither is a bare `fullscreen` panel, whose body may rely on the wrapper to scroll. `npm run test:e2e:modals` covers it: a top-placed `scrollBody` form with `sr-only` hints, wheeled past its end.

### Upgrade notes

- Re-publish the components (`php artisan vendor:publish --tag=kinetix-components --force`).

## [0.295.2] - 2026-12-04

### Fixed

- **Connected accounts: the link callback was a different URL for every team.** With teams on, linking an account sent the provider `/{team}/_kinetix/connected-accounts/callback/{provider}`, and with teams on subdomains `https://{team}.your-app.com/...`. Google, GitHub and the rest only accept redirect URIs registered one by one, so every team but the one you happened to register got `redirect_uri_mismatch`. The callback route now sits outside the team prefix and the team's host: `/_kinetix/connected-accounts/callback/{provider}`, the same for every team, built on `APP_URL` with subdomain tenancy. A linked account belongs to the user, not a team; the callback still needs a signed-in user and stays blocked while impersonating. The redirect, password and unlink routes keep the team prefix. Teams off: the URL is unchanged. See [Connected accounts → Redirect URIs](docs/connected-accounts.md).
- **Billing: when Stripe.js could not load, the user saw an English developer message** **(published components, translations)**. `useKinetixStripe` showed "Stripe.js is unavailable. Add the Stripe script tag or install @stripe/stripe-js." in every language and dropped the cause. The user now sees the translated `kinetix.billing_payment_unavailable` ("We couldn't load the payment form. Reload the page or try again later."), and the cause goes to the browser console with a `[Kinetix] Stripe.js could not load` hint naming the missing package and the Content-Security-Policy origins. The "not ready" and card-error fallbacks of `confirmCardSetup` are translated too (`kinetix.billing_card_error`). New keys in all 8 locales. [Billing → Content Security Policy](docs/billing.md) lists the directives Stripe needs.

### Upgrade notes

- **Teams on, connected accounts enabled:** before deploying, add `https://your-app.com/_kinetix/connected-accounts/callback/{provider}` (with your `APP_URL`) as an authorized redirect URI in each provider's console, once per provider. The old per-team URIs can go after the deploy. A link started before the deploy and finished after it lands on the old URL and fails; the user starts it again.
- Re-publish the components and translations (`php artisan vendor:publish --tag=kinetix-components --force`, and `--tag=kinetix-translations --force` if you published the translations).

## [0.295.1] - 2026-12-04

### Fixed

- **Inbox: a message with a long link made the whole page scroll sideways** **(published components)**. A long unbroken string (a signed URL) in a message body pushed the inbox wider than the screen at 1440 px and below, cutting off the contact panel and the header search. `break-words` only breaks a word after it overflows and keeps its full width as the minimum, which every flex column around the bubble then grew to. The body and the quoted reply in `KinetixInboxBubble` now use `[overflow-wrap:anywhere]`, the thread column in `KinetixInboxThread` gets `min-w-0`, and the flow simulator's chat bubbles (`KinetixFlowSimulator`) get the same fix. Reproduced in a browser: a 183-character link in a 900 px layout measured 1423 px wide before and 900 px after.

### Upgrade notes

- Re-publish the components (`php artisan vendor:publish --tag=kinetix-components --force`).

## [0.295.0] - 2026-12-04

### Changed

- **`config/kinetix.php` is merged key by key** (`Support\KinetixConfig`). Laravel's merge only filled in whole top-level sections, so a key added inside a section your app had published (`tenancy.team_parameters`, `inbox.mirror_sent`…) never reached it. Now a key you leave out takes the package default at any depth, and new keys arrive with upgrades on their own. A list replaces the default list whole (a shorter list stays short), and an empty array, `null` or `false` you set wins. In `locale.locales`, `channels.providers`, `locations.providers`, `announcements.levels` and `notification_preferences.channels` your keys decide which entries exist; an entry you keep still gets the default's other keys. A `locations.providers.*` column mapping replaces the default mapping whole. With `config:cache` the merged result is cached: no cost per request. See [Installation → Configuration](docs/installation.md).
- **`--tag=kinetix-config` publishes a short file** **(published config)** with only commented examples, for the values you change. `--tag=kinetix-config-full` copies the full reference, as before.
- **The reference config is half the size**: 1,479 lines / 69 KB instead of 2,652 / 128 KB. Every key keeps a comment of at most a few lines, each section names its docs page, and the code is unchanged (checked token for token). Measured: with `config:cache` the file is never read, and with opcache requiring the full file took about 8 µs, so this is about reading the file, not speed. A test keeps comments short.

### Removed

- **`brand` and `assets` config keys.** No code read them (the README and the notifications page still showed them). The `kinetix-assets` publish tag is unchanged.
- **The `kinetix:doctor` "missing config keys" check.** Missing keys now get their defaults by themselves.

### Upgrade notes

- **Keys your published config was missing now take the package default instead of the code's fallback.** Before upgrading, run `php artisan kinetix:doctor` on your current version: the keys it lists as missing are the ones affected. Where the two differed: `filesystem.upload_blocked_extensions` (no blocklist → the default blocklist: html, svg, js, php…), `api_logs.redact` (none → password, secret, token…), `inbox.accepted_mimes` (any → the default list), `connected_accounts.verified_email_providers` (none → github, bitbucket), `credentials.passwords.warn_before_days` (0 → 7) and `locations.cities_limit` (50 → 100). Set a key to keep the old behaviour.
- Your existing full copy of `config/kinetix.php` keeps working as is. You can delete from it every value you never changed, and stop adding new keys by hand. Don't force-publish the config: it would replace your values with the short file.
- Remove `brand` and `assets` from your config if you like; they did nothing.

## [0.294.0] - 2026-12-04

### Added

- **Which route parameters are the team** (`kinetix.tenancy.team_parameters`, default `['team']`) **(published config)**. Kinetix always reads `{current_team}`, plus the parameters listed here. Set `[]` when `{team}` on your own routes names something else, such as the business behind a public client link. `{team}` is then never read as the panel team, so a signed-in user who isn't a member of that business no longer gets a 404 from the permission team middleware, the team switcher or a Kinetix component on the page. `{current_team}` keeps its membership 404, and the Billing routes keep their `{team}` (they declare it themselves with the `kinetix_team_parameter` route action). New `KinetixTeams::teamParameters()`, `routeSegment()` and `routeSegmentFor()`: every place that read `{current_team} ?? {team}` by hand now goes through them. See [Teams → Your own `{team}` routes](docs/team-switcher.md).
- **Timezone picker: country and zone name in the app's language** **(published components)**. Under each IANA city, the picker shows the zone's country and generic name, translated by the browser (`México · hora estándar central`), and the search matches them. They follow the app's vue-i18n locale unless the `locale` prop is set. A zone → country table from tzdata ships with the picker (`kinetixTimezoneCountries.ts`, about 4.4 KB gzipped, generated by `scripts/gen-timezone-countries.mjs`). The city itself stays as IANA names it: browsers have no translation for it.

### Fixed

- **Calendar: the details popup showed the old time after a reschedule** **(published composable + component)**. `useKinetixCalendarEventDetails` kept the event it was opened with. It now takes an `events` getter, re-picks the selected event by id after every reload, and closes the popup when the event is gone. `KinetixEventCalendar` passes it.
- **Wizard: screen readers heard "Step 4 of 6" in English** **(published component)**. The stepper primitive announces a fixed English text that can't be changed. That node is now hidden, and the stepper announces `wizard_step_of` in the app's language instead (already in every locale).
- **Phone field: country names in English** **(published component)**. The browser now names each country in the app's language (`Intl.DisplayNames`) and sorts the list in that language's order. A code it cannot name keeps the server's English name.

### Upgrade notes

- Re-publish the components and composables. If your app has public routes with a `{team}` parameter that isn't the panel team, set `'team_parameters' => []` under `tenancy` in `config/kinetix.php` (merge the key by hand; don't force-publish the config). Nothing changes if you don't set it.

## [0.293.0] - 2026-12-02

### Added

- **Bell toast limit.** `kinetix.notifications.max_toasts` (default `3`,
  `KINETIX_NOTIFICATIONS_MAX_TOASTS`; shared as `kinetix_config.max_toasts`)
  caps the bell toasts on screen. Past it, one summary toast ("4 more
  notifications") is updated in place, with a **View** button that opens the
  drawer. `0` turns bell toasts off; the badge and the drawer still update.
  New keys `kinetix.notifications_more` and `kinetix.notifications_view` in
  every locale. **(published: config, `stores/kinetixNotifications.ts`,
  `types/kinetix.ts`, lang)**

### Fixed

- **Switching team no longer fires the other team's unread notifications as a
  wall of toasts.** The first list the bell gets for a team (or a different
  user in the same tab) is a baseline like the initial page load: it updates
  the badge and the drawer, but doesn't toast. The previous team's toasts
  close, and a poll still in flight for the previous team is dropped instead of
  overwriting the new team's list. **(published:
  `stores/kinetixNotifications.ts`)**
- **Toasts no longer cover the bell drawer.** Opening the drawer closes the bell
  toasts, so clicks on its bottom rows (delete, actions) reach the rows instead
  of a toast. A burst plays the notification sound once.
  `KinetixToaster` tells the bell when it unmounts, so the toast limit doesn't
  count toasts that went away with it. **(published:
  `components/KinetixNotifications.vue`, `components/KinetixToaster.vue`,
  `composables/useKinetixFlash.ts`)**
- **Session-mode notifications are stored per user and team.** The bell's
  `localStorage` list was kept under one key for the whole browser, so the next
  person or team on the same browser saw it. A page that flashed a notification
  at load also replaced the stored history with just that notification.

### Upgrade notes

- Re-publish the components, stores, composables, types and translations
  (`php artisan vendor:publish --tag=kinetix-components --force` and the other
  asset tags), and review the files marked **(published)** if you customized
  them. Add `max_toasts` to your published `config/kinetix.php` only if you want
  a value other than `3`; the default applies without it.
- Session mode: the old `kinetix_notifications_list` / `kinetix_seen_ids`
  `localStorage` keys are removed on the next visit, so each browser starts with
  an empty bell history once. Code of your own that read those keys should read
  `kinetix_notifications_list:{userId}|{team}` instead.

## [0.292.0] - 2026-11-24

### Added

- **Private files.** `FileUpload::visibility('public'|'private')`,
  `ImageColumn::visibility()` and `ImageEntry::visibility()`, plus a global
  `kinetix.filesystem.visibility` (null = each disk's default). A private file
  is stored privately and shown through a temporary signed URL (S3, or a local
  disk with `serve` on), valid for `kinetix.filesystem.temporary_url_ttl`
  minutes (30) and reused for half of that so the browser cache keeps hitting.
  `kinetix:doctor` warns when private files sit on a disk that can't make
  temporary URLs.
- **Upload throttle.** `kinetix.filesystem.upload_throttle` (`'60,1'`, `false`
  = off) limits uploads per user, answering the localized 429 the other
  limiters use.
- `FormFieldData::$previewUrls`: stored path => preview URL, resolved on the
  field's disk.

### Fixed

- **FileUpload previews on any disk** **(published)**. `KinetixFileUpload.vue`
  previewed every stored path as `/storage/{path}`, so an `s3` (or any
  non-`public`) field showed broken images on create and edit. Previews now use
  the URL the server resolves on the field's disk; a path it can't preview
  shows a file tile instead of a guess.
- **Removing a stored file no longer deletes it before saving**
  **(published)**. The X on a file the record already stores deleted it from
  disk at once, so cancelling the edit left the record pointing at a missing
  file. It now only leaves the value; files uploaded in the same form are still
  deleted right away.
- Table and infolist images, media tiles and upload previews load lazily
  (`loading="lazy"`, `decoding="async"`); image cells carry the column label as
  `alt` and reserve their box with `width`/`height` when `size()` is in pixels
  **(published)**.

### Security

- **Uploads can only be deleted by the session that uploaded them.** Each
  upload answers a receipt (bound to the user, team and expiry) naming that one
  file, and `uploads/delete` now requires it instead of the field token and a
  path. Before, any user holding a field token could delete any file in that
  field's directory when `scope_uploads_by_user` was off, and their own
  already-attached files in any case.
- **Uploads are foldered per team.** With teams on, uploads land in
  `{directory}/{team}/{user}/` (hashed), a request that resolves no team
  uploads nothing, and `KinetixMedia::keep()` / `sync()` only adopt files
  uploaded in the current team. `kinetix.filesystem.teams` (null = follow
  `kinetix.teams`) turns the team segment off.

### Upgrade notes

- Re-publish the components (`kinetix-components`): the old
  `KinetixFileUpload.vue` sends `uploads/delete` the field token and a path,
  which now answers 422 and deletes nothing.
- Deleting a record's previous file after a save stays your controller's job;
  Kinetix no longer deletes it when the user clicks the X.
- With teams on, new uploads go to a team subfolder. Stored paths keep working;
  a form opened before the upgrade and saved after it must re-upload a file it
  uploaded before the upgrade.
- With teams on, `KinetixMedia::keep()` / `sync()` called where no team resolves
  (a console command, a job) no longer adopt new uploads; existing items are
  kept as before.
- New config keys (`visibility`, `temporary_url_ttl`, `upload_throttle`,
  `teams` under `filesystem`) have safe defaults; add them to a published
  config only if you want to change them.

## [0.291.1] - 2026-11-12

### Changed

- **Smaller install archive.** The Packagist archive no longer ships the
  repository's contributor tooling (`.claude/`, `CLAUDE.md` files). No runtime
  or published file changed; nothing to do on upgrade.

## [0.291.0] - 2026-11-12

### Added

- **Search modes.** `Happones\Kinetix\Query\SearchMode` (`Contains`, `Prefix`,
  `Exact`, `FullText`) chooses how a search term is matched. `Contains` is still
  the default (`LIKE '%term%'`); `Prefix` (`LIKE 'term%'`) lets a B-tree index
  serve the search on a large table; `Exact` compares with `=`; `FullText` uses
  the engine's full-text search (MySQL and MariaDB natural language, PostgreSQL
  `plainto_tsquery`, `Contains` on SQLite and SQL Server).
  - `Table::searchMode()` sets the table default, and
    `Column::searchable(bool $condition = true, ?SearchMode $mode = null, ?Closure $using = null)`
    overrides it per column (the first argument is unchanged).
  - `Select::searchMode()` and `SelectFilter::searchMode()` seal the mode into
    the search token; a token minted before this (no mode) means `Contains`.
  - `KinetixQuery::search($query, $term, $columns, SearchMode $default)` accepts
    a plain list as before or a `column => SearchMode|Closure` map.
  - `Exact` has a type guard: a term that cannot be a value of the column
    (letters or a number past bigint against an integer key or cast, a
    non-finite float, a date that is not strictly `Y-m-d[ H:i[:s]]`, a malformed
    UUID or ULID) skips the column instead of erroring; on PostgreSQL the integer
    primary key binds as `bigint` and other integer columns are bounded to int4. When every
    column is skipped the search matches nothing.
  - `searchable(using:)` replaces the match for one column. The closure runs
    inside the search's grouped OR, so an `orWhere` in it cannot widen past the
    table's own constraints (a tenant filter); it must bind the term.
  - Config: `search.full_text.language` (`KINETIX_SEARCH_FULL_TEXT_LANGUAGE`,
    default `english`, PostgreSQL only).
- `tests/Integration/SearchModeEngineTest.php` (runs with `KINETIX_DB_INTEGRATION`):
  the PostgreSQL `LIKE` on a bigint, escaped wildcards, `EXPLAIN` of a prefix
  search, full text with its index, and the `Exact` guard.
- Docs: Search modes in Search (indexes per mode and engine, full-text limits,
  `using`), Forms and Tables; the `kinetix-search`, `kinetix-tables` and
  `kinetix-forms` Boost skills cover them. A mode adds no cache key and no data:
  the team scope of remote search and every tenant constraint apply as before.

### Fixed

- **PostgreSQL:** a `Contains` or `Prefix` search on a key, a numeric or date
  cast, or a native `uuid` column raised `operator does not exist: bigint ~~
  unknown` (for example the relation manager pickers' default search on the
  record key), and so did `created_at` / `updated_at` without a cast. Those
  columns are now compared as `cast(col as text)` on PostgreSQL only; text columns are never cast, so their indexes stay usable.

### Upgrade notes

- With no mode, a search behaves as in 0.290.x. Nothing published (Vue,
  TypeScript, translations) changed.
- A host `Column` subclass that overrides `searchable(bool $condition = true): static`
  must add the two new parameters (`?SearchMode $mode = null, ?Closure $using = null`),
  or PHP reports an incompatible signature.
- In a `KinetixQuery::search()` column list (and so `searchUsing()`,
  `$recordSelectSearchColumns` and spotlight `searchColumns`), a string value is
  still a column name searched in the default mode, even under a string key, as
  before. A value that is neither a string, a `SearchMode` nor a closure now
  throws `InvalidArgumentException` (it used to be ignored).

## [0.290.0] - 2026-11-12

### Added

- **Cached totals.** `Table::cachedTotal(bool|int $ttlSeconds = true, ?int $minimum = null)`
  remembers a length-aware table's row total, so paging and re-sorting a large
  list run no `COUNT(*)` within the TTL. The cache key holds the database
  connection, the team, the user (and the impersonator), and the count
  statement with its bindings, so one team or user never reads another's total;
  with teams on and no team resolved nothing is cached (the count runs fresh).
  Totals below `kinetix.tables.cached_total.minimum` (default `10000`) are never
  cached; an empty page under a cached total drops the entry and recounts once.
  The payload gains `TablePaginationData.totalIsApproximate`, and the footer
  reads "of about N results" while a cached total is shown. Off unless a table
  calls it. Config: `tables.cached_total.ttl|minimum|store`.
- `Table::simplePaginatedWhileSearching()`: pages without the `COUNT(*)` while a
  search term is active, and counts again when the box is cleared.
- **Table query timeout.** `Table::queryTimeout(int $milliseconds)` and
  `kinetix.tables.query_timeout` (`KINETIX_TABLES_QUERY_TIMEOUT_MS`, off by
  default) give a table's count, page and aggregate queries a per-statement
  budget (MySQL, MariaDB, PostgreSQL), each phase on its own: a cancelled count
  pages without a total, a cancelled page sets `TableData.timedOut` (no rows,
  `pagination: null`), cancelled aggregates come back empty with
  `timed_out: true`. `Happones\Kinetix\Tables\Events\TableQueryTimedOut`
  (model, phase, timeout, team key) is dispatched on each cancellation and never
  carries the search term. `kinetix:doctor` flags the timeout on an engine
  without one, a PostgreSQL read/write split, and an `array` cached-total store.
- Engine test `tests/Integration/TableQueryBudgetEngineTest.php` (runs with
  `KINETIX_DB_INTEGRATION`).
- **(published)** `KinetixTable` takes `reloadOnly: string[]`: the table's own
  refreshes (search, sort, filters, per-page, paging, polling, inline edits,
  Retry) become partial reloads with `only`; mutations (bulk actions, record
  modals, form actions, expired descriptors) still reload fully. Without the
  prop nothing changes. The poll's `only` is read once, at setup.
- **(published)** Timed-out lists: when `TableData.timedOut` is set, the table
  shows a warning alert with a "Try again" button (loading state, honours
  `reloadOnly`) in place of the empty state, and the timeout is announced to
  screen readers first.
- **(published)** `TablePaginationData.totalIsApproximate`: the footer and the
  announcement say "of about N results". `timedOut` and `totalIsApproximate` are
  mirrored in `types/kinetix.ts`; the aggregates response type gains
  `timed_out` (typed only, no UI).
- 8 locales gain `showing_records_approximate`, `table_timed_out_heading`,
  `table_timed_out` and `table_retry`.
- Docs: Cached totals, No total while searching, Query timeout and Partial
  reloads in Tables; Relation managers, Performance and Search link to them;
  the `kinetix-tables` and `kinetix-search` Boost skills cover them.

### Changed

- Kinetix now requires Laravel 12 or 13 (`illuminate/support ^12.0|^13.0`).
  Composer blocks every Laravel 11 release by security advisory, so Laravel 11
  was no longer installable.
- `kinetix_toast` and `kinetix_flash` are shared as `Inertia::always()` props, so
  a toast flashed by an action still arrives on a following partial reload.
  Full visits are unchanged; code that reads `Inertia::getShared()['kinetix_toast']`
  directly now gets an `Inertia\AlwaysProp` to invoke.
- Generated `Index.vue` pages (`kinetix:make-resource`) pass
  `:reload-only="['table']"`; their controllers already wrap the table in a
  closure.
- **(published)** `KinetixRelationManager` and `KinetixRelationManagers` now
  forward `reloadOnly` to their table. A host that already set `reloadOnly` on a
  manager (for its own reloads) now also gets partial reloads for the table's
  search, sort, filters, paging, polling and inline edits; check that the prop
  list covers what the table reloads. Attach, detach, associate and dissociate
  already reloaded with `only`; record modals and bulk actions stay full reloads.
- Every table payload now carries `pagination.totalIsApproximate: false` and
  `timedOut: false` (additive keys).
- **(published)** `KinetixTable.vue`, `KinetixTablePagination.vue`,
  `KinetixRelationManager.vue`, `useKinetixTableQuery.ts`,
  `useKinetixTableAggregates.ts` and `types/kinetix.ts` changed.

### Upgrade notes

- Requires Laravel 12 or 13. On Laravel 11, stay on 0.289.x (Composer already
  refuses to install Laravel 11 releases because of security advisories).
- Re-publish the components and translations
  (`php artisan vendor:publish --tag=kinetix-components --force` and
  `--tag=kinetix-translations --force`), then review any local edits to the files above.
- Everything is opt-in: with no config and no new calls, tables behave as in
  0.289.0 apart from the two additive payload keys above. To use partial reloads on an existing page, add
  `:reload-only="['table']"` to its `<KinetixTable>` only where no other prop
  depends on the table's query string, and make sure the controller wraps the
  prop in a closure (`'table' => fn () => ...`).

## [0.289.0] - 2026-11-11

### Added

- **Tokens per team.** A token can now belong to one team, by the existing
  `tokens.team_column` (now documented, with a migration snippet and a
  `kinetix:doctor` check for a configured column the table lacks) and/or by an
  ability seal: `tokens.team_ability` (`'team:'` seals `team:{teamKey}` on
  create; the list and revoke reach only the current team's tokens),
  `tokens.stamp_abilities` (extra abilities on every new token, e.g.
  `['integration']`) and `tokens.require_team`. `KinetixTokens::teamOf($token)`
  reads the team back (column first, then the seal).
- `tokens.create_middleware`: middleware for the create route ONLY (e.g.
  `['kinetix.entitled:api', 'can:webhooks.manage']`), so listing and revoking
  keep working after a plan downgrade.
- Middleware alias `kinetix.token-team`: place it after `auth:sanctum`; for a
  request authenticated by a token that names a team, the work done while the
  request is handled (`KinetixTeams`, `ScopedToTeam`, route-model bindings,
  billing and plan limits, permission checks, streamed bodies) acts on that
  team instead of the holder's `currentTeam`; a holder who left the team, or a
  URL team segment that is not the token's, gets `403`; and
  `tokens.require_team` refuses teamless tokens. Callbacks that run after the
  response (`afterResponse`, `terminate()`, queued jobs) are not pinned.
- `kinetix:doctor` errors on a token scope that collides with the seal prefix
  or a stamped ability, and warns about tokens minted without a seal.

### Fixed

- API logs written for a token request are attributed to the token's team, not
  to the token holder's current team.
- The create form answers `422` for an ability that is a team seal or a stamp
  (instead of dropping it silently), and `403` when `team_column` is set and no
  team resolves. Billing resolves a pinned team before the route and the
  holder's `currentTeam`.
- The User model is resolved in one place (`HostKeys::userModelClass()`). It no
  longer falls back to `App\Models\User` when `auth:sanctum` has made the
  provider-less token guard the default; comments, report runs and schedules,
  connected accounts and the doctor use it too.

### Changed

- `TokenData` (and the token list) hides the team seal and the stamped
  abilities from the UI. The payload shape and `KinetixToken` are unchanged.

### Upgrade notes

- The token keys are opt-in, but four things apply to every app: the User model
  lookup above; the kernel middleware priority gains entries: `kinetix.token-team` runs
  right after authentication and before route-model binding; after binding
  come `kinetix.permissions.team` (so spatie's team id is set), then
  `kinetix.entitled`, then spatie's `role`, `permission` and
  `role_or_permission`, before `can:`. This keeps those checks after the token's
  team and after the team-id bridge whatever order a route lists them in
  (a route that listed `role:`/`permission:`/`kinetix.entitled` before an
  explicit `SubstituteBindings` now binds first, so a missing record answers
  404 before the 403);
  entitlement checks are memoized per pinned team; and, with `team_column` set
  and teams on, creating a token answers `403` when no team resolves.
- Apps that replaced `TokenController` to scope tokens per team can drop it and set
  `team_ability`, `stamp_abilities` and `create_middleware` instead; add
  `kinetix.token-team` to the API route group so requests act on the token's
  team. Tokens minted before sealing stay visible in every team's list and pass
  the middleware unless `require_team` is on.

## [0.288.0] - 2026-11-11

### Changed

- **`fire()` without a resolvable team fails closed.** With teams on, a webhook
  fired from a queued job, the scheduler or the console (no team in the request)
  used to reach the platform's endpoints with the tenant's payload. It now
  delivers nothing and logs a warning with the event name only. Set
  `webhooks.unresolved_team` to `'platform'` to keep the old behaviour.
  `fireFor(null, ...)` is unchanged and remains the explicit platform path.

### Added

- `channels.phone_countries` (`null` or ISO alpha-2 codes, e.g. `['MX']`): the
  WhatsApp linker offers only those countries, a `phone_country` default outside
  the list is dropped, and the link endpoint answers 422
  (`channel_phone_country_not_allowed`, 8 locales) to a number that is not `+`
  and an allowed dial code. App-wide, not per team; `+1` is shared by several
  countries.

### Fixed

- **(published)** `KinetixChannelLinker`: when the phone-pairing country picker has no configured default, it now picks the browser-locale country if listed, then `US` if listed, then the first country offered (previously always `US`, even when `US` isn't in `channels.phone_countries`). A 422 on the phone number (e.g. `channel_phone_country_not_allowed`) now shows on the phone field with `aria-invalid` and `aria-describedby`, and clears when the number is edited.

### Security

- Tenant webhook events can no longer fall through to the platform's endpoints
  because the team was not resolved. `fireFor()` documents that a Model is taken
  as the team and that `fireFor($record->team_id, ...)` on a nullable column
  reaches the platform's endpoints.

### Upgrade notes

- Behaviour change: a team app that fires webhooks from jobs, commands or the
  scheduler with `fire()` must switch to `fireFor($team, ...)` (or set
  `webhooks.unresolved_team` to `'platform'`). Watch the log for the warning
  "no team resolved, nothing delivered".
- An app that wrapped `WebhookDispatcher` to make `fireFor(null)` skip must NOT
  simply delete the wrapper: upstream `fireFor(null)` still means the
  platform's endpoints. First make every caller return on a null team and call
  `fireFor($teamId, ...)`; then drop the wrapper (and its binding). An
  `instanceof` check against the deleted class silently becomes false.
- With teams on, `fire()` outside a routed request no longer reads the
  authenticated user's `currentTeam` (a queue worker may still hold one): use
  `fireFor($team, ...)`.
- An app that extended `ChannelController` only to narrow the phone countries
  can drop it and set `channels.phone_countries`.
- Re-publish the components (`--force`) to pick up the `KinetixChannelLinker` fix.

## [0.287.0] - 2026-11-11

Re-publish the components (`--force`) to pick up the token form fix.

### Changed

- **Selects, filters and relation pickers are bounded to the active team by
  default.** With teams on, every `relationship()` select (searchable or not,
  also `CheckboxList` and `Radio`, including the strict-options validation),
  every remote `searchUsing()` select (endpoint and selected label), select and
  multi-select filters (remote search, selected label and the preloaded
  `relationship()` options) and the relation manager attach/associate pickers
  (and their id validation, when the resource does not override
  `getEloquentQuery()`) only see the active team's rows. The bound is
  `forCurrentTeam()` for a `ScopedToTeam` model (plus its `NULL` rows when it
  declares them shared with the new `kinetixTeamRowsIncludeGlobal()`, true for
  announcements and mail templates), team plus global roles for the configured
  role model, else the `team_id` column when the table has
  it (team rows only). Tables without the column are untouched, a
  `searchScope()` on the team column wins, and with no team resolved nothing
  matches (the role model keeps its global roles; a `ScopedToTeam` model whose
  module is single-tenant is not bound). Closure and class modifiers run inside
  their own group, so an `orWhere` cannot widen the bound. Configure with `kinetix.search.team_scope` (env
  `KINETIX_SEARCH_TEAM_SCOPE`) and `kinetix.search.team_column`.
- A searchable `relationship()` select now also applies its own `searchScope()`
  to its eager options and its strict validation, and a `searchUsing()` select
  applies it to the selected label.
- The "table has the team column" check is cached in the store for
  `kinetix.search.schema_cache_ttl` seconds (default 3600, `null` = process
  only) and in the process (cleared by the request/job state reset), and
  forgotten when migrations finish on that node. After migrating a multi-node
  deploy, other nodes see the column when the entry expires, or call
  `SearchScope::flush()`.
- `SearchScope::bindToTeam()` is a public helper for resources that override
  `getEloquentQuery()`.

### Added

- `->withoutTeamScope()` and `->teamScopeIncludesGlobal()` on `Select`,
  `CheckboxList` and `SelectFilter` (sealed into the descriptor), for pickers
  that span teams and for host catalogs where a `NULL` team means shared.

### Security

- Closes the cross-team read of selects, filters and relation pickers in apps
  that did not declare a scope. The signed descriptor (user and team seal) and
  the membership check are unchanged and covered by tests.

### Fixed

- **(published)** `KinetixTokenManager`: the "Create token" button no longer opens a form with no default scopes ticked when clicked before the token list has loaded. The button now shows its loading state (disabled, `aria-busy`, label kept) until the list arrives, and still works after a failed load (the error is toasted and the next click retries). If the form is open when the default scopes arrive, they are applied unless the person already ticked or unticked a scope.

### Upgrade notes

- A deliberately cross-team picker (a platform console) must call
  `->withoutTeamScope()`, or set `KINETIX_SEARCH_TEAM_SCOPE=false`.
- A table that mixes team rows with shared `NULL` rows Kinetix does not know
  (a host catalog of defaults) hides the shared rows until the field calls
  `->teamScopeIncludesGlobal()`, or the model declares them with
  `kinetixTeamRowsIncludeGlobal()` (announcements, mail templates and the role
  model already do).
- A resource (or base resource) that overrides `getEloquentQuery()` owns its
  scoping: bound it with `SearchScope::bindToTeam($query, [])`.
- Pickers of users through a membership pivot are not bounded automatically;
  add a query modifier that joins the pivot.
- Apps that replaced `SearchController`, patched `SelectFilter` to bound its
  preloaded options, or overrode relation managers only to bound by team can
  drop those replacements: a search controller that skips the signed descriptor
  or the membership check is a cross-team hole. Filter tokens minted before the
  upgrade are bounded too.

## [0.286.0] - 2026-11-11

Re-publish the translations and the components (`--force`) to pick up the new
copy; see the upgrade notes.

### Added

- **Routable types.** `KinetixNotificationRouting::type($t)->routable(false)`
  hides a type from the routing screen, answers rules and previews for it with
  a 422 and ignores rules already saved for it when sending. `kinetix.*` types
  stay not routable unless `->routable()` opts them in.
- **Per-team availability.** `->availableWhen($callback)`, called as
  `fn (int|string|null $teamKey, string $type): bool` (the team key is null
  without teams), decides per team whether a type is offered, accepted, editable
  and honoured when sending.
- **Default recipients.** `->fallbackUsing($callback)`
  (`fn ($teamKey, ?object $notification): iterable<Model>`) names who gets a
  notification while the team has chosen nobody; `->fallback()` on the sender
  still wins, and the users are held to the team's members. The preview shows
  them (`fellBack`), and `->fallbackDescription($keyOrText)` explains it on the
  screen, translated per request.
- **Role labels.** `permissions.role_label` (`[Class::class, 'method']`,
  `fn (string $name, $teamId): ?string`) and `RoleLabels::label()`: the routing
  role picker and the member roles picker show a label instead of the raw name.
  The seeder's `admin`, `editor` and `viewer` roles are translated in all
  eight locales.
- Payloads: `NotificationRoutingTypeData` gains `fallback` and `hasFallback`,
  `NotificationRecipientsData` gains `fellBack`; the TypeScript types follow
  (`KinetixNotificationRoutingType`, `KinetixNotificationRecipients`).
- **(published)** Notification routing: the empty state of a type now explains where the notification goes when no recipients are chosen (the type's own description, the app's default recipients, or a neutral prompt) instead of developer-facing wording.
- **(published)** The routing recipients preview lists the app's default recipients under their own copy when no rule applies. If the type's default recipients resolve to nobody for the team, it warns that nobody would be notified right now. When a type has no default at all, it shows the type's description instead of 'Nobody would be notified'.
- **(published)** The routing dialog's role picker shows the role's translated name.

### Changed

- **(published)** `notification_routing_no_routes` and
  `notification_routing_preview_no_rules` no longer talk about "fallbacks"; new
  `notification_routing_no_routes_fallback`, `notification_routing_preview_fallback`
  and `role_preset_admin|editor|viewer` in every locale.
- The member roles picker labels the `admin`, `editor` and `viewer` roles with
  their translated presets when the catalog gives no label of its own.

### Fixed

- The routing role picker offered the super-admin role and accepted a rule for
  it. It now excludes only `permissions.super_admin_role` (other protected roles
  stay valid) and a rule for it is a 404.
- `update()` re-checks that the rule's type is still offered (404 otherwise).

### Upgrade notes

- Rules already stored for the super-admin role stay in the table; delete them
  from the screen if you like. They are no longer offered.
- Roles named `admin`, `editor` and `viewer` now show translated labels instead
  of `Admin` / `Editor` / `Viewer`; set `permissions.role_label` to override.
- Apps that subclassed `RoutingAudiences` to hide super-admin or to label roles
  can drop the subclass and set `permissions.role_label`. Subclasses that
  transform `parent::roles()` now receive labels, not raw names.
- A `role_label` callback should return `null` for roles it doesn't label, so
  the default (translated preset, else the name) applies.
- Apps that overrode the screen's copy to describe a fallback can use
  `->fallbackDescription(...)` and `->fallbackUsing(...)` on the type.
- Apps that subclassed `NotificationRoutingController` to hide types or to
  offer routing only to some teams can use `->routable(false)` and
  `->availableWhen([Content::class, 'method'])` (handle a null team key when
  teams are off) and delete the subclass.

## [0.285.1] - 2026-11-11

Re-publish the translations (`--force`) to pick up German.

### Added

- **German.** Kinetix ships `resources/lang/de/kinetix.php`: every key, in the
  formal *Sie*. `vendor:publish --tag=kinetix-translations` and
  `kinetix:upgrade` now publish eight locales (en, es, de, fr, pt, ja, ru, zh);
  an app that kept its own German file gets it replaced on the next upgrade.
- `locale.locales` lists the eight shipped locales by default, each with its
  native label.

## [0.285.0] - 2026-11-11

### Added

- **Concurrency cap for lookups (`kinetix.search.concurrency`).** Off by
  default. Set `KINETIX_SEARCH_CONCURRENCY=3` to let one user have that many
  lookups running at once; the next answers `429` with
  `{message, code: 'busy', retry_after: 1}` and the browser retries the
  latest term once. Plain cache locks, so it needs a store that supports them
  (Redis recommended) and does nothing on one without; `concurrency_ttl`
  (15 s) frees a slot a crashed worker never released. Applies to select and
  filter search, tag suggestions, help search and the relation pickers.
- **Query timeout for lookups (`kinetix.search.timeout`).** Off by default.
  `KINETIX_SEARCH_TIMEOUT_MS=1500` gives the searchable select and relation
  picker queries a statement budget on MySQL, MariaDB and PostgreSQL (no-op on
  SQLite and SQL Server); a query that runs out answers
  `{options: [], meta: {timed_out: true}}`. The session limit is always
  restored, and PostgreSQL skips it inside your own transaction. With a
  read/write split MySQL and MariaDB limit the read connection; PostgreSQL
  budgeted lookups go to the primary (transactions run on the write side).
  If the limit cannot be set the lookup runs without a budget.
- **`kinetix.search.client`** (`debounce` 250 ms, `cache_ttl` 30 s,
  `cache_entries` 100) and the shared `kinetix_config.search` prop now carries
  `{min_chars, max_length, debounce, cache_ttl, cache_entries}` (still no
  queries).
- **`Table::searchMinLength(int)`** and `TableData.searchMinLength`: the
  fewest characters the toolbar search needs before it reloads (0 = every
  keystroke; a UI hint, not a server rule).
- **`kinetix:doctor`** warns when `search.concurrency` is set and the cache
  store cannot lock or is the `database` store, and when `search.timeout` is
  set on a driver without a statement timeout or on a read/write split
  connection. It also warns about the `array` cache store, which does nothing
  under PHP-FPM.
- New translation keys `search_results_count` (plural),
  `search_throttled_retrying` and `search_timed_out` in all locales.
- **(published)** **`useKinetixSearch`**: a shared composable for typed
  lookups. It debounces, lets the latest answer win, joins an identical
  in-flight query, answers repeats from a small client cache, never sends a
  term below the minimum, and turns 429 (`throttled` or `busy`), timeouts and
  expired tokens into a status instead of an exception. A throttled search
  keeps its last results and is retried once.
- **(published)** **`kinetixSearchCache`** with `clearKinetixSearchCache(namespace?)`:
  an LRU + TTL cache for lookup answers, keyed by endpoint and signed
  token plus who is asking (user, impersonation, team, language): a change of
  that empties it, so one user never sees another's answers. Disabled under
  SSR.
- **(published)** **`useKinetixSearchAnnouncer`**: tells screen readers how a
  lookup ended (result count, retrying, timed out), once per settled search
  and never per keystroke.
- **(published)** The table toolbar search honours `Table::searchMinLength()`:
  no reload while the term is below it, with a polite hint. Clearing the box
  always reloads.

### Changed

- **(published)** KinetixCombobox, KinetixCheckboxList, the relation manager
  picker, KinetixTags, the Help Center, the notification group and route
  dialogs, and the team switcher search now run on `useKinetixSearch`. Lists
  set `aria-busy` and show a spinner (static under reduced motion).
  Throttled and timed-out searches say so inline. A custom `fetchOptions` is
  still never cut by the minimum or cached.
- **(published)** The table search no longer reloads when the term equals what
  the table already shows.
- **(published)** `useKinetixHelp` gains `searchDebounced`; its `results` is
  now a read-only computed.
- **(published)** `searchMembers` of `useKinetixNotificationRouting` aborts
  the superseded request and accepts `ctx.signal`.

### Fixed

- **(published)** After attach, associate, detach or dissociate, the relation
  picker no longer offers a cached list that predates the write.
- **(published)** The lookup cache never serves one user's answers to another
  in the same tab (logout and login, impersonation, another team or
  language).
- **(published)** A failed or cancelled table search visit no longer blocks
  sending the same term again.
- **(published)** The Help Center sends nothing for an empty or blank search
  and no longer announces "0 results" for it.

### Tests

- `tests/js/lookupRequests.spec.ts` fails when a component or composable pairs
  a debounce timer with a request without `createKinetixLatest` or
  `useKinetixSearch`.

### Fixed

- A MySQL filesort cancelled by the statement limit (error 1028 naming the
  maximum statement execution time) is recognised as a timeout.

### Upgrade notes

- A guest is counted by IP, so configure `TrustProxies` behind a proxy, and
  keep `concurrency_ttl` at or above `timeout`.

- Nothing changes until you opt in: concurrency and timeout are off. If you
  turn the cap on, point it at Redis; on the `database` cache store every
  lookup takes database locks.
- Config merges automatically, so the new `search` keys need no
  re-publishing.
- `useKinetixHelp().results` is now read-only (a computed); read it, do not
  assign it.
- A bare 429 on a lookup now retries once after its `retry_after` (up to
  10 s), so a custom spec that rejects with a plain 429 and expects the error
  at once should send `retryAfter: 60`.
- The lookup cache lives at module level. A host with its own lookup specs
  should call `clearKinetixSearchCache()` between tests, or a spec answers
  from what the previous one fetched.

## [0.284.0] - 2026-11-11

### Added

- **Search guardrails (`kinetix.search`).** Every type-ahead lookup shares
  one set of limits: `max_length` (100, the term is truncated, never
  rejected), `min_chars` (1, so behavior is unchanged until you raise it),
  `throttle` (`120,1`) and `relation_throttle` (`60,1`). Env names
  `KINETIX_SEARCH_MAX_LENGTH`, `KINETIX_SEARCH_MIN_CHARS`,
  `KINETIX_SEARCH_THROTTLE` and `KINETIX_RELATION_PICKER_THROTTLE`; `null`
  turns a throttle or the length cap off. See [Search](docs/search.md).
- **Per-user throttles on lookups.** Select and filter search, tag
  suggestions, help search (`kinetix-search`) and the relation manager attach
  and associate pickers (`kinetix-relation-picker`) answer the standard
  `429` body (`{message, code: 'throttled', retry_after}`).
- **`below_min` lookup answers.** A non-empty term shorter than `min_chars`
  returns `{options: [], meta: {below_min: true, min_chars: N}}` without
  querying, on the select search endpoint and the relation pickers.
- **`kinetix_config.search`** shared prop (`{min_chars, max_length}`, no
  queries) so inputs can cap what is typed and explain the minimum.
- **`SelectFilter::searchScope(array)`** and an invokable class-string
  modifier as the fifth argument of `searchUsing()`, sealed into the filter's
  token.
- New translation keys `search_min_chars` and `search_busy` in all locales.
- **(published)** The `kinetix_config.search` and `KinetixLookupMeta`
  (`below_min`, `min_chars`, `timed_out`) types in `types/kinetix.ts`, and a
  `useKinetixSearchLimits()` composable that reads the limits (and tolerates
  them missing).
- **(published)** Remote pickers on Kinetix's own search endpoints
  (searchable selects and select filters, checkbox lists with a search token,
  the relation manager attach/associate picker) don't send a non-empty term
  shorter than `min_chars`; they show a polite hint instead
  (`kinetix.search_min_chars`, also when the server answers
  `meta.below_min`). A custom `fetchOptions` source is never cut. An empty
  term still loads the initial list. Their search inputs and the table search
  honor `max_length` as `maxlength`.

### Changed

- The select search endpoint's `403` bodies gain `code:
  descriptor_expired | descriptor_forbidden` (the message is unchanged).
- Search terms are normalized (non-strings are empty, control characters
  become a space, trimmed, truncated) by one shared `SearchTerm` helper in the
  select, relation picker, spotlight, tag, help, API log, webhook log and
  inbox searches and the table toolbar search.

### Fixed

- **(published)** A failed Help Center search is shown inline instead of
  surfacing as an unhandled promise rejection.

### Security

- **Select filters no longer label other tenants' rows.** A searchable
  `SelectFilter` / `MultiSelectFilter` looked up the labels of the selected
  values without any bound, so a forged `filters[...]` value could reveal a
  row from another team. The filter's scope and modifier now bound both the
  search endpoint and the selected-label lookup.

### Upgrade notes

- Add `->searchScope([...])` to every `SelectFilter::searchUsing()` (and
  `MultiSelectFilter`) whose model has no global tenant scope.
- The lookups are now rate limited. End-to-end suites that fire many lookups
  can set `KINETIX_SEARCH_THROTTLE=null` and
  `KINETIX_RELATION_PICKER_THROTTLE=null`.
- Re-publish the components and types (`php artisan kinetix:upgrade`, or
  `vendor:publish --tag=kinetix-components --force` plus the types tag if you
  publish it separately) and the translations. Re-publishing the config is
  optional and only shows the new keys: the package merges the `search`
  defaults on its own, and `--force` would overwrite your config.
- `SelectFilter::searchUsing()` gained a fifth parameter,
  `?string $modifyQueryUsing`; a subclass that overrides it must add it. A
  modifier (here and in `Select::relationship()`) must be the class-string of
  an invokable class or an `InvalidArgumentException` is thrown when it is
  defined. Its `where` clauses are nested in their own group, so an
  `orWhere` can't reach past the scope constraints; its joins and ordering
  still apply.
- Filter tokens minted before the deploy carry no scope and stay unscoped
  until they expire (`kinetix.tables.token_ttl`) or the page reloads.
- `min_chars` applies to searchable selects, select/multi-select filters,
  checkbox lists and relation pickers. The client-side cut applies to
  Kinetix's own search endpoint only: a custom `fetchOptions` still receives
  every term.
- Clients that branch on the search `403` can now read `code`.

## [0.283.1] - 2026-11-11

### Fixed

- **Relation manager attach picker on large relations.** The "attachable"
  lookup no longer sends every already-attached id back to the database as
  bind parameters, which failed once a relation held more rows than the
  database's parameter limit. The attached set is now a pivot subquery that
  keeps the parent, `wherePivot` filters and the morph type.
- **Tag suggestions treat `%` and `_` literally.** Typing either character in
  the tags input no longer matches every tag.
- **Inbox search works on SQLite and treats `%` and `_` literally.** The inbox
  search used a backslash escape that SQLite ignores; it now shares the
  escaping every other Kinetix search uses.
- **(published)** **Searchable selects, select/multi-select table filters and
  checkbox lists keep the latest answer.** A slower response for an older term
  no longer replaces the results of a newer one: superseded requests are
  cancelled, and the spinner follows only the latest request. A failed lookup
  now shows the server's message inside the list instead of failing silently.
  A custom `fetchOptions` receives an optional `{ signal }` second argument.
- **(published)** **Relation manager attach/associate picker.** Typing
  quickly, reopening the picker or switching mode no longer shows stale
  records; closing the picker cancels the pending lookup.
- **(published)** **Help Center search** no longer comes back with old results
  after the query is cleared or shortened; a language change cancels it.
- **(published)** **Webhook and API logs** no longer mix the rows or
  pagination of a previous tab, filter, page or search into the current view.
- **(published)** **Tag suggestions** no longer show matches for an earlier
  keystroke, and clear when the input is emptied.
- **(published)** **Inbox conversation list:** a superseded request can no
  longer hide the loading state or overwrite a newer filter or search.

## [0.283.0] - 2026-11-09

### Added

- **Notification Routing** (opt-in, `kinetix.notification_routing.enabled`):
  each team chooses who receives each notification type (members, roles,
  groups, or everyone eligible) and on which channels, on top of the types
  registered for Notification Preferences. Send with
  `KinetixNotificationRouting::for($type, $teamKey)->notify($notification)`
  (queued; `notifyNow()`, `send()` for a Kinetix in-app notification,
  `fallback()`, and `recipients()` as a dry run). A person reached by several
  rules gets one notification on the union of their channels; recipients are
  always current team members; the type's `requires()` ability is judged at
  send time; the queries stay constant for a whole audience (two more per 200
  people when the type has a `requires`). With teams on and no way to resolve
  the team's members it reaches nobody and `kinetix:doctor` errors; set
  `notification_routing.members`. Members are identified by an opaque member ref
  (`{modelType}|{key}`). The recipients preview returns a sample of at most 50
  skipped people plus `skippedCount`. See docs/notification-routing.md.
- JSON endpoints for the routing screens (`kinetix.notification-routing.*`:
  types with their rules, audiences, rules, groups and members, recipients
  preview), guarded by the new `notification_routing.manage` ability, with
  `Data` payloads and `KinetixNotificationRoutingType`, `KinetixNotificationRoute`,
  `KinetixNotificationGroup`, `KinetixNotificationAudience` and
  `KinetixNotificationRecipients` types.
- Mandatory notification channels: `KinetixNotificationRouting::type($type)->mandatory(['mail'])`
  keeps a channel on whatever the user chose (code only: no screen or endpoint
  can set it). The preferences matrix lists them in each type's `mandatory`,
  and turning one off answers a 422. Never use it for marketing types.
- `KinetixNotificationRouting.vue` (one row per type: audiences with their
  channel icons, "Add audience" dialog with a remote member search, mandatory
  badge, recipients preview with the reason each skipped person is left out)
  and `KinetixNotificationGroups.vue` (group create/edit/delete with a member
  picker), backed by `useKinetixNotificationRouting()`. Screens of the same
  team share one store, so a group created or deleted on one shows up on the
  other. `GET audiences` returns at most 200 members (`?search=`,
  `membersComplete`, `?members=0` for roles and groups only).
- `KinetixNotificationPreferences` shows mandatory channels checked and locked
  (`aria-disabled`, still focusable) with the reason, and never posts them.
- `NotificationPreferenceManager::storedMany()` and `deliverableMany()` read
  many users' preferences in one query.
- `KinetixTeams::members($teamKey, $resolver, $relation)`: the team's people
  the Inbox already resolved, now shared (the Inbox delegates to it; its
  behavior is unchanged).
- `Gdpr\Events\GdprPurged`, dispatched after an account is purged.
- `PermissionTeam::pin()` (internal): code run for a given team, such as the
  routing fan-out, sees that team from `KinetixTeams` and the owner bypass.
- `kinetix:doctor` checks Notification Routing, and flags a closure in
  `notification_routing.members`.
- Events `AudienceResolved`, `RoutedNotificationSent` and
  `NotificationRouteChanged`; a limiter for the recipients preview
  (`notification_routing.preview_throttle`).

### Upgrade notes

- Nothing changes until you opt in. To use Notification Routing, publish and
  run the migrations (000054 to 000055), then enable the module:
  `php artisan vendor:publish --tag=kinetix-notification-routing-migrations && php artisan migrate`.
- Add the `notification_routing` block to your published `config/kinetix.php`
  (`kinetix:doctor` lists the missing keys), and give `notification_routing.manage`
  to whoever administers routing.
- `mandatory()` is for what the person must receive (a security alert, a
  billing notice). Do not use it for marketing or optional types.
- Frontend: `types[].mandatory` is new in the notification preferences payload
  (`KinetixNotificationPreferences` type). Re-publish the TypeScript types
  and components (`kinetix:upgrade` does both).

## [0.282.0] - 2026-11-09

### Added

- `KinetixComments::commentableType($request)` and
  `KinetixTags::taggableType($request)`: the allowlisted model class a comments
  or tags request names, read from its signed reference, the legacy raw type,
  or (comments) the comment being edited. Null when it names none or its
  reference can't be used by that request.

### Fixed

- Host middleware that gated comments or tags per type (an entitlement, a
  plan) read `commentable_type` / `taggable_type` from the request. Since
  0.274.0 the components send a signed `reference` instead, so that check saw
  no type and let every request through. Read the type with the new helpers.

### Upgrade notes

- If your app gates comments or tags by `$request->input('commentable_type')`
  or `taggable_type`, switch to `KinetixComments::commentableType($request)` /
  `KinetixTags::taggableType($request)` (docs/comments.md → Authorization).

## [0.281.0] - 2026-11-09

### Added

- **Record reference**: a discreet, copyable global id for a record (ULID, UUID,
  slug) under its page heading, e.g. `Order · …7KQZ`. One click copies the full
  value with the kind of record (`Order: 01JD…`), so support can find the exact
  record when the number customers see is only unique inside their account.
  Set `protected static ?string $recordReferenceAttribute = 'ulid';` on a
  resource, or override `recordReference(): ?RecordReference` for the shown
  part (`last()`, `first()`, `full()`), the label (`label()`, defaulting to the
  new `getModelLabel()`, never the table name) and the copied text
  (`copyWithLabel()`, `copyUsing()`). `Resource::getRecordReference($record)`
  serializes it; `KinetixPageHeader` takes it as `recordReference`, and the
  simple-resource View/Edit modals show it in their footer.
  New component `KinetixRecordReference` **(published)**, new
  `Resource::$modelLabel`, and 4 translation keys in every locale.
- `kinetix:make-resource` passes `recordReference` to the generated Show and
  Edit pages and leaves a commented `$recordReferenceAttribute` on the
  resource.

### Changed

- Generated resource pages hand `breadcrumbs` to the app layout explicitly, as
  a layout prop (`defineOptions({ layout: (props) => ({ breadcrumbs: props.breadcrumbs ?? [] }) })`),
  the way the starter kit's own pages do. Earlier pages keep working: the
  layout already receives every page prop.

### Fixed

- **(published)** The in-table View/Edit modals dropped a server response that
  lands after the modal moved on (closed, or reopened on another record).
  Before, a slow response could fill the open Edit modal with another record's
  form, so Save wrote those values into the record being edited.
- The breadcrumbs guide showed wrapping each page in `<AppLayout>`, which
  renders the layout twice under the starter kit's default layout. It now
  documents the layout prop.

### Upgrade notes

- To show a record reference on existing Show/Edit pages, pass
  `'recordReference' => fn () => YourResource::getRecordReference($record)` from
  the controller, declare `recordReference?: KinetixRecordReference | null` and
  add `:record-reference="recordReference"` to `KinetixPageHeader`.
- `Resource` gains `$modelLabel`, `$recordReferenceAttribute`,
  `getModelLabel()`, `recordReference()` and `getRecordReference()`. A resource
  of yours that already declares one of them with another type or signature
  must match the new one.
- Re-publish the components (`kinetix:upgrade`) for `KinetixRecordReference`,
  `KinetixPageHeader`, `KinetixTable` and the types.

## [0.280.2] - 2026-11-09

### Fixed

- **(published)** The copyable and revealable `TextInput` variants
  (`copyable()`/`revealable()`) now take `extraInputAttributes()` and the rule
  attributes too, in the same order as the plain input (rules, then the
  field's own, then the caller's). `KinetixCopyableInput` also put the
  attributes it received, including the field's `aria-describedby` and
  `aria-invalid`, on its wrapper `<div>`: they now land on the `<input>`, so
  screen readers announce the help text and errors. Its own id, value and the
  reveal's masked `type` can't be overridden.

## [0.280.1] - 2026-11-07

`composer install` no longer leaves a clean checkout dirty.

### Fixed

- `kinetix:upgrade` (the `post-autoload-dump` hook) and Laravel Boost's
  `boost:update` both wrote the agent skills, in different formatting. On
  every machine that only ran `composer install`, seven skills flipped back
  to Kinetix's copy, and the next pull conflicted. Both causes are fixed:
  - Every shipped skill is already in the exact form Boost writes, so the
    two writers produce the same bytes. A test keeps it that way
    (`php scripts/format-skills.php` reformats the sources).
  - When Boost writes the skills directory (`kinetix.skills_path`) and lists
    every Kinetix skill already there, `kinetix:upgrade` leaves the skills to
    Boost and no longer tracks them for local edits. Otherwise (Boost writes
    another directory, or skips a skill you have) Kinetix keeps publishing.
    Override with the new `kinetix.skills_publish_on_upgrade` (`true` always
    publishes, `false` never; `null`, the default, detects Boost).
- **(published)** `TextInputField` ignored `extraInputAttributes()`
  (`autocomplete`, `inputmode`, `data-*`…). They now reach the text and
  password inputs, as they already did on the textarea (the copyable and
  revealable variants still don't take them). Rule attributes come first,
  then the field's own, then the caller's attributes, which still win. An
  `id` or `value` in them is ignored, since those wire the label, errors and
  model.

### Upgrade notes

- On an app where Boost owns the skills, new skill content now arrives with
  `php artisan boost:update` instead of `composer install`. Boost's installer
  already runs it from `post-update-cmd`; add it there if your app doesn't.

### Docs

- Installation: the compiled vue-i18n bundle is regenerated on every
  `composer install` and isn't byte-identical across machines yet, so
  `.gitignore` it instead of committing it.

## [0.280.0] - 2026-11-06

Members can carry data of your own: a checkbox, a few inputs, or a relation
such as the branches a member may work in. You collect it when a member is
invited and edit it later from an Edit member dialog. Four lifecycle events
let the rest of the app react to members joining, changing and leaving.

### Added

- `membership.fields` (default `null`): the class-string of a class extending
  `Happones\Kinetix\Membership\MemberFields`. It has three methods:
  - `schema(MemberFieldsContext)`: the Kinetix form components to show;
  - `values(Model $user, MemberFieldsContext)`: an active member's current
    values;
  - `apply(Model $user, MemberProvision $provision, array $values, MemberFieldsContext)`:
    writes the values to your own columns or pivots.

  `MemberFieldsContext` carries `operation` (`Provision`, `Edit`,
  `Activation`), `teamId`, `actor`, `provision` and `user`.
- Pending values are stored on the invitation in a new nullable JSON column,
  `kinetix_member_provisions.fields`, from migration `000053`. Publish it with
  `--tag=kinetix-membership-migrations`; it is only needed when you use fields.
  `apply()` runs when the member activates (or at once in `direct` mode).
  After that the column is cleared and your app owns the data.
- Member forms validate option fields against their own options: a `Select`,
  `Radio` or `CheckboxList` value that isn't one of the options from
  `schema()` is rejected. Resolve options for `$context->teamId` and an id from
  another team never validates. A `relationship()` select is checked with a
  query on its related query (your modifier applies, no option cap). Keys
  outside the schema are dropped. Fields
  hidden from the acting admin (on their own or inside a hidden section, grid
  or fieldset) or `disabled()` for them ignore any submitted value: on edit
  they keep their current one, and at invitation they're simply not stored
  (`apply()` may then see the key missing). Hidden fields aren't validated, and the edit form
  doesn't send their values to the browser.
- `GET {prefix}/members/{provision}/fields` (`members.update`) returns a
  member's current values. `PUT {prefix}/members/{provision}` accepts
  `fields` next to `role`. The index adds `has_fields` and `fields_form`.
- Events, all dispatched after commit:
  - `MemberProvisioned` (`provision`, `actor`, `fields`);
  - `MemberActivated` (`provision`, `user`, `fields`, `direct`);
  - `MemberUpdated` (`previousRole`/`role`, `previousFields`/`fields`, with
    `roleChanged()` and `fieldsChanged()`; fired only when something changed);
  - `MemberRevoked` (`provision`, `actor`).
- `KinetixMembership::revoke($provision, $actor = null)` accepts the actor
  for the event.
- `kinetix:doctor` reports a `membership.fields` class that doesn't exist or
  doesn't extend `MemberFields`, a closure in that key, and a configured
  `fields` class whose column is missing.
- **(published)** `<KinetixMemberList>`:
  - With fields configured, each non-revoked row has an Edit button (for
    viewers with `members.update`). It opens a dialog with the role and your
    fields, replacing the inline role select.
  - The invite form shows your fields too.
  - Without fields, the screen is unchanged and loads no form code.
- **(published)** `<KinetixMemberProvisioner>`:
  - New props `fields`, `errors` and `resetOnSubmit` (default `true`), and an
    exposed `reset()`.
  - Submit emits the field values as a fourth argument.
- **(published)** `useKinetixMembers()` adds:
  - `hasFields` and `fieldsForm`;
  - `provision(..., fields?)`;
  - `memberFields(member)` and `updateMember(member, { role, fields })`;
  - `memberFieldErrors()`.
- Docs: a "Custom member fields" section in `docs/membership.md` with two
  end-to-end recipes:
  - an independent-portal-access checkbox;
  - branches: a pivot table, team-scoped options, `apply()`, and record
    scoping through `Resource::getEloquentQuery()` plus a policy, including
    which screens honour that query.

### Changed

- Activation, `direct` provisioning, role/field updates and revoking now run
  in a database transaction. Previously, an `attach_member`, `assign_role` or
  `detach_member` callback that threw left an orphan user (and a retry hit the
  unique identifier) or a half-revoked member. Now nothing is kept. Revoke
  and activation also re-read the invitation under a row lock, so two
  concurrent requests can't both act on it.
- A `PUT` that keeps the member's current role no longer calls
  `assign_role`/`syncRole`. It also no longer answers 422 when that role has
  since left the assignable list, so you can edit the fields of a member
  whose role is locked.
- The "member was revoked" 422 message is now translated (same English text).
- In `<KinetixMemberList>`, a rejected invitation keeps what was typed;
  the form resets only after a successful one.

### Fixed

- **(published)** Two forms rendering the same field name no longer produce
  duplicate element ids (which broke `label[for]`, `aria-describedby` and
  error focus). Form fields now read an optional id prefix provided by
  their container (`KINETIX_FIELD_ID_PREFIX` / `useKinetixFieldId()`). The
  member forms provide one; without a prefix ids are unchanged.
- **(published)** `CheckboxList` rows (and its select-all) are at least 24px
  tall, meeting the touch-target minimum.

### Upgrade notes

- With `membership.fields` left `null` nothing changes: the index payload only
  gains `has_fields: false` and `fields_form: null`, the new column is never
  read, and the migration is optional.
- A subclass of `MembershipController` that overrides the protected
  `provisionDirectly()` must add the new trailing `?array $fields = null`
  parameter. Likewise, a subclass of `KinetixMembership` overriding
  `revoke()` must add the trailing `?Authenticatable $actor = null` parameter.
- `MemberProvisioned` and `MemberActivated` carry the field values: a queued
  listener serializes them into the queue payload (and `failed_jobs` on
  failure).
- If `values()` returns option ids, return them as strings (as the form
  submits them). Otherwise every save counts as a change and fires
  `MemberUpdated`.
- Re-publish the components (`--tag=kinetix-components --force`) to get the
  new members UI.

## [0.279.0] - 2026-11-06

Per-resource control over the messages shown after a record is created,
updated, deleted, restored or force-deleted: change the text, send nothing,
or store it as a notification instead of (or as well as) the toast.

### Added

- `Resource::getCrudNotification(CrudEvent $event, Model $record): ?Notification`
  (return `null` to send nothing),
  `Resource::getCrudNotificationDelivery(CrudEvent $event, Model $record): CrudNotificationDelivery`
  and the `final` sender `Resource::sendCrudNotification()`. `RelationManager`
  has the same three as instance methods, defaulting to its
  `$relatedResource`'s.
- `CrudEvent` (`Created`, `Updated`, `Deleted`, `Restored`, `ForceDeleted`);
  the default messages reuse the existing `kinetix.record_*` strings.
- `CrudNotificationDelivery`:
  - `Toast` (default, today's behaviour);
  - `Database`: stored unread, broadcast when enabled, no toast;
  - `ToastAndDatabase`: a toast plus a row stored already read and never
    broadcast, so the bell doesn't toast it a second time.
  Stored rows carry the current team and the `kinetix.records` type.
- The simple-resource record modals, relation-manager modal CRUD and newly
  generated resource controllers all send through these hooks.
- `KinetixNotificationPreferences::RECORDS` (`kinetix.records`), so users can
  turn the stored and broadcast record messages off; the toast is unaffected.
- `Notification` getters: `getTitle()`, `getBody()`, `getStatus()`,
  `getTeam()`, `getRecipient()`.

### Fixed

- `kinetix:make-resource --simple --soft-deletes` generated a controller
  whose `restore()` and `forceDelete()` failed with a class-not-found error:
  the template imported neither `KinetixFlash` nor `DB`.

### Upgrade notes

- Nothing changes without overrides: same toast, same message, same legacy
  `message` flash. That flash is set only when a toast is sent: it is
  omitted when a hook returns `null` or the delivery is `Database`.
- `->team(null)` and `->type(null)` don't opt a CRUD message out of the team
  and `kinetix.records` stamping.
- Controllers generated before 0.279.0 keep working but ignore the hooks. To
  opt in, replace each `KinetixFlash::success(__('kinetix.record_created'))`
  with `PostResource::sendCrudNotification(CrudEvent::Created, $record);`
  (likewise `Updated`, `Deleted`, `Restored`, `ForceDeleted`) and import
  `Happones\Kinetix\Resources\CrudEvent`. A simple controller generated with
  `--soft-deletes` before 0.279.0 also lacks the `KinetixFlash` and
  `Illuminate\Support\Facades\DB` imports its `restore()` and `forceDelete()`
  use: add them, or make the swap above and import `DB`.
- `Resource` and `RelationManager` now declare `getCrudNotification`,
  `getCrudNotificationDelivery` and a `final` `sendCrudNotification`, and
  `Notification` declares `getTitle`, `getBody`, `getStatus`, `getTeam` and
  `getRecipient`. A subclass that already declares one of these names with
  another signature, or declares `sendCrudNotification` at all, fails to
  load: rename it.
- Rows stored by `ToastAndDatabase` go through
  `Happones\Kinetix\Notifications\ReadDatabaseChannel`, so a
  `NotificationSent` listener or test that compares the channel to
  `'database'` doesn't match them.
- `Database` and `ToastAndDatabase` store the row even when
  `kinetix.notifications.database` is off; the bell only lists stored rows
  when `KINETIX_DATABASE_NOTIFICATIONS=true`.
- The message is sent after the write commits. A hook of yours that throws
  surfaces as an error and does not roll the write back; a failure while
  Kinetix stores or queues the notification is reported and the request
  still succeeds.

## [0.278.1] - 2026-11-06

The last leftovers from the 2026-11-05 audit.

### Security

- Channel lines' webhook secrets are encrypted at rest, like webhook endpoint
  secrets in 0.278.0. Plaintext secrets keep authenticating, and an
  unmigrated `varchar(64)` column keeps receiving plaintext instead of
  failing. Migration `000052` (in `kinetix-channels-migrations`) widens the
  column; `kinetix:webhooks:encrypt-secrets` now also encrypts channel
  secrets; `kinetix:doctor` reports plaintext, narrow-column and
  undecryptable line secrets.
- Inviting members (`kinetix.members.store`) is rate-limited per user by
  `membership.invite_throttle` (`'10,1'`, `false` turns it off).

### Fixed

- Spotlight search, webhook test/redeliver, the flow simulator and form
  recomputation answered an untranslated 429. They now go through named
  limiters and answer the localized `{message, code: "throttled",
  retry_after}` with `Retry-After`, and the published webhook manager,
  integration logs and Spotlight show that message instead of failing
  silently.
- A channel line whose webhook secret can't be decrypted (for example after
  rotating `APP_KEY` without `APP_PREVIOUS_KEYS`) answers 401 to provider
  calls instead of 500. Their config keys and defaults are
  unchanged; the old `'N,M,prefix'` form still parses, and the prefix is
  ignored because each family has its own counter.

### Upgrade notes

- Publish the channels migrations and migrate (`000052`), then run
  `php artisan kinetix:webhooks:encrypt-secrets` once. Until then nothing
  breaks. Code that reads `kinetix_channels.webhook_secret` raw sees
  ciphertext afterwards; read it through the model.
- When rotating `APP_KEY`, keep the previous key in `APP_PREVIOUS_KEYS`, or
  those lines' provider calls stop authenticating (`kinetix:doctor` lists
  them). The same applies to webhook endpoint secrets.
- If you provision members by scripting `POST …/members`, raise
  `membership.invite_throttle` or set it to `false`.
- Tests that asserted `throttle:60,1,kinetix-spotlight` or
  `throttle:120,1,kinetix-recompute` on the routes now see
  `throttle:kinetix-spotlight` and `throttle:kinetix-recompute`.

## [0.278.0] - 2026-11-06

Closes the remaining follow-ups from the 2026-11-05 audit: rate limits on
password confirmations and on endpoints that queue jobs or send mail,
encrypted webhook secrets, confidential values bound to their row, redacted
activity history and API logs, server-side enforcement of disabled fields in
repeater rows, clearer expired-page errors, accessible editor toolbars, Echo
on demand in Inbox and Channels, and a team switcher that scales to long team
lists. Several items change behaviour; read the upgrade notes.

### Security

- **Password confirmations are rate-limited** (5 attempts a minute per user,
  `password_confirmation.throttle`). The budget is shared by the confidential
  unlock, GDPR account deletion, logging out other devices, the
  connected-accounts password and the password change, so moving between them
  doesn't multiply attempts.
- **Endpoints that queue jobs or send mail are rate-limited per user**:
  export start (`exports.start_throttle`, 10/min), GDPR export
  (`gdpr.export_throttle`, 3/hour), report launch, retry and run-now
  (`reports_center.launch_throttle`, 10/min), the mail-template test
  (`mail_templates.test_throttle`, 5/min), member invitation resend
  (`membership.resend_throttle`, 6/min) and channel link/test
  (`channels.action_throttle`, 10/min). Every attempt counts. `false` turns a
  limit off. A 429 answers `{message, code: "throttled", retry_after}` with a
  `Retry-After` header, and the published components show its message.
- The mail-template test is sent only to the acting user's own address by
  default (`mail_templates.test_recipients`, `'self'`); `'any'` restores the
  old behaviour.
- Export start acts in the team the export was rendered for (the token's team
  claim), with a membership check, instead of the user's stored current team.
  A user browsing team B could export team A's data.
- Member activation validates the password with `Password::defaults()`
  instead of `min:8`.
- The channel link endpoint changes state, so it is now `POST
  {prefix}/channels/{channel}/link` with a JSON `{phone}` body; the `GET`
  answers 405.
- Activity `per_page` is clamped to `activity.max_per_page` (100) over HTTP.
- API logs redact secrets recursively, in request bodies and JSON response
  bodies, by key substring and segment (`password`, `secret`, `token`, `key`,
  `authorization`, `cookie`, `passphrase`, and whole `pwd`, `bearer`, `jwt`
  and `auth` segments, plus your configured keys), before truncation.
- Webhook endpoint secrets are encrypted at rest. Existing plaintext secrets
  keep working until they are encrypted, and an unmigrated `varchar(255)`
  column keeps receiving plaintext instead of failing.
- Confidential values use envelope v2: AES-GCM with the table, column and row
  as associated data, a required 16-byte tag and 12-byte IV. A ciphertext
  copied into another row no longer reveals. v1 envelopes still read while
  `confidential.legacy_envelopes` is true (the default). Keyed reads reject
  a value copied from another row. Keyless reads (`pluck()`, `value()`, a
  select without the key) and rows written without model events
  (`createQuietly`, `saveQuietly` on a new model, `withoutEvents`) are bound
  to their column only; `kinetix:confidential:encrypt-existing` binds them,
  `kinetix:doctor` counts them, and with `legacy_envelopes => false` keyed
  reads refuse column-bound values (except the value the same model instance
  just sealed, so `created` observers can still read it).
- Activity history is redacted when read: hidden, encrypted and confidential
  attributes and passwords show as `[redacted]`, including rows written
  before 0.275.0. `kinetix:activity:redact` rewrites them at rest.
- `disabled()` fields inside Repeater and TableRepeater rows are enforced on
  the server. Each stored row carries a signed `__kinetix_row` key; a row
  without a valid key is treated as new and gets the field defaults for its
  disabled sub-fields. One nesting level is enforced.

### Changed

- **(published)** Calendar moves, kanban moves and form recomputation show a
  single "this page is out of date" message with a Reload button when their
  token expires (`code: descriptor_expired`). Recomputation stops posting the
  expired token. `DescriptorRejection::code()` returns `descriptor_expired` or
  `descriptor_forbidden`.
- **(published)** The basic and Tiptap rich-editor toolbars are ARIA toolbars:
  one tab stop, arrow/Home/End navigation, Enter/Space activation,
  localized labels and `aria-pressed` on toggles. Buttons act on click, so
  they work from the keyboard.
- **(published)** Inbox and Channels load `@laravel/echo-vue` only when a line
  broadcasts, and their polls pause while the tab is hidden. A bundle guard
  keeps echo-vue out of static imports.
- The team switcher shares at most `team_switcher.max_teams` (20) teams,
  always including the current one, and adds a search box backed by
  `GET {prefix}/team-switcher/teams?q=` when the list is cut.
- **(published)** A throttled request shows the server's message in the GDPR
  export, the report launcher and the mail-template test; the mail test also
  confirms success.

### Added

- **(published)** A "Remove saved value" control on write-only fields (such
  as encrypted settings) that can be cleared, with Undo
  (`FormFieldData::$isClearable`, `Form::CLEAR_SENTINEL`).
- `kinetix:webhooks:encrypt-secrets`, `kinetix:activity:redact`, and doctor
  checks for webhook secret storage and legacy confidential envelopes.
- Migration `000051` (in `kinetix-webhooks-migrations`) widens the webhook
  secret column to hold ciphertext.
- Frontend: `KinetixFetchError` / `isKinetixFetchError`
  (`useKinetixHttp`), `isKinetixThrottled` / `kinetixFailureMessage`
  (`kinetixThrottle`), `isKinetixDescriptorExpired` /
  `toastKinetixDescriptorExpired`, `listenOnKinetixChannel` (`kinetixEcho`),
  `useKinetixTeamSearch`, `KINETIX_CLEAR_VALUE`, `KINETIX_ROW_KEY`; TS
  `KinetixTeamsState.{total,truncated,searchUrl}`, `KinetixTeamSearchResult`,
  `KinetixMailTestMeta`.

### Upgrade notes

- Publish the webhooks migrations and migrate (`000051`), then run
  `php artisan kinetix:webhooks:encrypt-secrets` once. Code that reads the
  secret column raw (SQL, `getRawOriginal`) sees ciphertext afterwards.
- Run `php artisan kinetix:confidential:encrypt-existing <Model>` for each
  confidential model to re-wrap v1 envelopes, then set
  `confidential.legacy_envelopes => false`. Changing a row's primary key,
  renaming the table or column, or copying ciphertext at the database level
  makes a value unreadable through keyed reads, by design (see the binding
  limits above). Creating a confidential row costs one extra UPDATE.
- Optionally run `php artisan kinetix:activity:redact` to redact old activity
  rows at rest.
- Re-publish the components (`kinetix:upgrade`). Code that calls
  `GET …/channels/{channel}/link?phone=` must switch to `POST` with a JSON
  `{phone}` body.
- Expect 429s where there were none; tune or disable each limit with the keys
  above.
- Set `mail_templates.test_recipients => 'any'` to keep sending tests to any
  address.
- Exporters whose `context()` reads `$request->user()->currentTeam` should use
  `KinetixTeams::currentTeamKey($request)`.
- Member activation passwords now follow `Password::defaults()`.
- Code that reads `$request->input('items')` of a repeater with disabled
  sub-fields directly sees the `__kinetix_row` key; `Form::getState()` strips
  it. A FormRequest that whitelists item keys (`'items.*' => 'array:name,price'`)
  must allow `__kinetix_row`. A form hook that rebuilds repeater rows from
  scratch must carry `Repeater::ROW_KEY` across, or the rebuilt rows count as
  new.
- Restart queue workers and Octane (`queue:restart`, `octane:reload`) after
  migrating `000051`, so long-running processes start encrypting webhook
  secrets.
- Set `team_switcher.max_teams => null` to share every team again. Search
  needs `team_switcher.search_column` (the name attribute by default) to be a
  real column.
- Some non-secret API-log keys containing a `token` or `key` segment are now
  redacted too.

## [0.277.0] - 2026-11-05

Server performance, plus translations on demand as an option. With every
module on, an authenticated visit went from 29 Kinetix queries to 15 (14 on
the visits after it); with teams and the database bell on, from 4 to 2. The
default config still runs none. See the new Server section of
[Performance](docs/performance.md).

### Changed

- The current team is resolved once per request and reused by settings,
  `ScopedToTeam` models, activity, billing, the owner bypass, feature flags
  and the team switcher. Ten `KinetixSettings::get()` calls under a team now
  cost 3 queries instead of 13. A 404 answer is never cached, and the cache
  is cleared after Kinetix's own membership changes and before every queued
  job and Octane request.
- When routes are cached, Kinetix no longer registers its routes at boot
  (about 2.5 ms and 300 KB per request with every module on). Gates,
  broadcast channels, middleware aliases and listeners are still registered.
- **(published)** The notification bell polls `GET {prefix}/notifications`
  instead of reloading the page's `kinetix_notifications` prop, so a poll no
  longer re-runs the page's controller. Marking as read, deleting, clearing
  and real-time broadcasts refresh through the same endpoint. A failed poll
  (an expired session, a network error) logs a warning and retries on the
  next tick; it no longer follows the redirect to the login page.
- On inertia-laravel 3, six shared props stay on the client between visits:
  `kinetix_tours`, `kinetix_locale`, `kinetix_cookie_consent`,
  `kinetix_queue`, `kinetix_health` and `kinetix_reports_center`. They are
  sent again when the user, team, locale or config changes, after a write
  through Kinetix in a module that feeds them, after
  `kinetix.shared_props.once_ttl` (1 hour), on a full load, or after
  `KinetixSharedProps::refresh()`. Billing, entitlements, the bell, alerts,
  impersonation and other security or self-changing props are never kept.
- Generated resource and page controllers wrap their props in closures, so a
  partial reload resolves only what it asks for.
- The super-admin check no longer reloads the user's roles (one query less per
  request).
- The `kinetix_weekly_schedule` validation message is translated when
  validation fails, in the request's locale, instead of at boot in the boot
  locale. It also falls back to the package's translation when the app hasn't
  published one (it used to show the raw key).
- Misconfiguration warnings at boot are logged once, and only in console
  processes or the `local` environment; `kinetix:doctor` reports them
  everywhere.
- Settings, announcements and help clear their per-request memos (and the
  permission team is reset) before every Octane request and queued job, so a
  long-running worker never serves stale values.
- Permission, spotlight and report class discovery can be cached with
  `kinetix:optimize`.
- The notifications list query no longer orders by `created_at` twice.

### Fixed

- Feature flags scoped to teams resolve for the team in the URL
  (`{current_team}`), not the user's stored `current_team_id`. The stored
  team is used only when the request has no team context.
- `kinetix:install` wired vue-i18n by adding a `withApp` next to an existing
  `setup()`, which Inertia never calls, so pages had no i18n or Pinia. It now
  builds the i18n inside `setup()` (or adds `withApp` only when there is no
  `setup`), and when it can't read the entry unambiguously it writes nothing
  and prints the snippet.
- The team switcher marks the team in the URL as current instead of the
  user's stored team, falling back to the stored team only when the request
  has no team context.

### Added

- `KinetixTeams::currentTeam()` and `KinetixTeams::forgetCurrentTeam()`.
- `GET {prefix}/notifications` (`kinetix.notifications.index`, returns
  `KinetixNotificationsFeed`, `Cache-Control: no-store, private`) and a
  `refresh()` action on the notifications store.
- `kinetix.shared_props.once` / `once_ttl` and `KinetixSharedProps::refresh()`.
- `kinetix:optimize` / `kinetix:optimize-clear`, which write and remove
  `bootstrap/cache/kinetix-discovery.php`, hooked into `optimize` /
  `optimize:clear` on Laravel versions with provider optimize hooks.
- Index migrations, each in its module's migrations tag: `000045`
  `kinetix_activity (team_id, created_at)`, `000046` `kinetix_api_logs
  (team_id, created_at)`, `000047` `kinetix_webhook_logs
  (webhook_endpoint_id, created_at)`, `000048` `kinetix_report_runs
  (team_id, created_at)`, `000049` `kinetix_conversations (team_id,
  archived_at, last_message_at)`. An optional `000050` indexes your
  `notifications` table (`kinetix-notifications-migrations` tag). Each skips
  an index that already exists on the same columns.
- `kinetix:doctor` checks for missing indexes, kept props that can't be kept,
  a discovery cache in local development, and connected accounts enabled
  without `laravel/socialite`.
- **(published)** Translations on demand, opt-in: `kinetix:install
  --lazy-locales` and `@/plugins/kinetixLocales` (`registerKinetixLocales`,
  `kinetixLocaleLoaderFromGlob`, `withKinetixLocales`, `attachKinetixI18n`,
  `kinetixLoadedMessages`, `kinetixPageLocale`). The browser downloads only
  the visitor's locale and the fallback, and the first paint never shows raw
  keys; on the server, i18n is created per request. `preloadFallback: 'idle'`
  loads the fallback after the first paint. The language switcher waits for
  the new messages before switching. Measured on a two-locale app (`es`,
  fallback `en`) with every entry wired: first paint 340 → 309 KB gzip for an
  `en` visitor; for an `es` visitor 340 → 347 KB with the default
  `preloadFallback: 'block'` and 340 → 315 KB with `'idle'`. Each extra locale adds
  about 20–30 KB to the eager bundle. Root `lang/*.json` catalogs aren't part
  of the default wiring (the generator's per-locale output doesn't convert
  them); see [Locale](docs/locale.md#loading-locales-on-demand).

### Upgrade notes

- Publish the new index migrations for the modules you use (`kinetix:upgrade`
  lists the missing ones) and run `php artisan migrate`.
- Re-publish the components (`kinetix:upgrade` does it) for the bell's new
  feed and the locale plugin.
- If you cache routes, rebuild the cache after changing which Kinetix modules
  are on.
- Add `php artisan kinetix:optimize` to your deploy script if your Laravel
  version doesn't run it from `optimize`.
- On inertia-laravel 3, calling the closure from
  `Inertia::getShared('kinetix_tours')` (and the other kept props) now returns
  an `Inertia\OnceProp` instead of the plain value. Code (or tests) that
  evaluates a Kinetix shared prop directly must resolve it. If your own code
  changes tours, cookie consent, queue, health or Reports Center state that a
  kept prop shows, call `KinetixSharedProps::refresh()`, or set
  `'shared_props' => ['once' => []]` to turn keeping off.
- Tours are registered in code, so an open tab sees a changed tour (or a tour
  newly allowed by a plan or role change made elsewhere) after `once_ttl` or
  a full reload.
- Boot misconfiguration warnings no longer appear in production logs; run
  `kinetix:doctor` to see them.
- Hand-written pages that pass a heavy prop eagerly (`'table' => …->toArray()`)
  should wrap it in a closure.
- If your code read team-scoped feature flags or the team switcher's
  `current` expecting the user's stored team while on another team's URL, it
  now gets the URL's team.
- Lazy translations are opt-in. To adopt them, follow
  [Locale → Loading locales on demand](docs/locale.md#loading-locales-on-demand):
  wire every client entry, and expect a gain from about three locales.

## [0.276.0] - 2026-11-05

Browser performance. A host that uses a few Kinetix modules no longer
downloads the rest: optional parts of the published components load the
first time they are used. See the new [Performance](docs/performance.md)
page.

Measured on a starter-kit app with every module enabled (Vite 8, gzip,
JavaScript on top of the initial load): a page with a table went from +135
to +42 KB, a create form from +108 to +25 KB, a kanban board from +117 to
+36 KB and the Reports Center from +138 to +47 KB; the initial load went
from 372 to 340 KB (314 KB on an app without broadcasting, where Echo and
pusher-js are no longer downloaded).

### Changed

- **(published)** **Optional parts load on demand.**
  - Layout hosts: the importer body and the lightbox load on first use (the
    lightbox prefetches on hover or focus over `[data-kinetix-lightbox]`).
    The spotlight palette and the shortcuts sheet load on their first
    trigger — Cmd/Ctrl+K and `?` are still caught from the first press.
    Tours, the announcement banner, the confidential unlock and the cookie
    bar load only when there is something to show.
  - Tables don't load the form or the infolist until a modal opens, and
    date, period, address, multi-select and form filters load when the
    Filters button is hovered, focused or opened. A modal's submit button
    stays busy until its form has loaded.
  - Forms ship text, select, checkbox, toggle, textarea and hidden fields
    with the form (a select's searchable or plain control downloads with
    the first select that needs it); every other field type and the wizard
    download on first use, all of a form's types in parallel. Table filter
    inputs load from the Filters button, and editable cells load only for
    the column types a table has.
  - A lazy part whose download fails retries twice; if it still fails it
    keeps its skeleton, and the next use downloads again and swaps it in.
  - Kanban, comments and the media library download the list virtualizer
    only when a list passes its threshold.
  - Nothing changes in your layout. Re-publish the components
    (`kinetix:upgrade` does it).
- **(published)** **Polling pauses in background tabs.** The queue, health,
  report-runs and report-schedules widgets and the notification bell stop
  while the tab is hidden, refresh as soon as it's visible again, and never
  overlap a request still in flight. The report-runs table drops to one
  request a minute while nothing is pending or running and returns to full
  speed after a launch or retry.
- **(published)** The timezone picker builds its zone list when it opens and
  shares it across pickers for the hour, instead of computing ~400 zones on
  every mount. Alias zones such as `US/Eastern` now show their label.
- With `kinetix.spotlight.enabled` off, Cmd/Ctrl+K is no longer intercepted
  and the spotlight trigger renders nothing.
- **(published)** The language switcher's `select` variant downloads where
  it is used; the default dropdown is unchanged.
- **(published)** `<KinetixTours>` always renders its default slot itself,
  with the tour driver beside it; attributes on `<KinetixTours>` now go to
  the driver, not to the slot content.

### Fixed

- **(published)** `<KinetixNotifications>` aborted its setup when Echo wasn't
  configured, so the bell never polled the database on apps without
  broadcasting. It now always polls, and loads `@laravel/echo-vue` /
  `pusher-js` only when real-time is on (`kinetix_config.realtime`: the
  notification broadcast flag, `broadcasting.echo`, or a real
  `broadcasting.default`) and Echo is configured.

### Added

- `kinetix_config.realtime` and `kinetix_config.spotlight.enabled` shared
  props; a `realtime` prop on `<KinetixNotifications>`.
- `GET …/report-runs` returns `hasActive` (`KinetixReportRunsPayload`); the
  `kinetix:report-runs-changed` browser event (`KINETIX_REPORT_RUNS_CHANGED`)
  brings an open runs list back to full speed.
- **(published)** `defineKinetixLazy` (`composables/kinetixLazy.ts`),
  `useKinetixPolling` (with an optional run `timeout`), and `joinKinetixPresence` / `listenForKinetixNotifications`
  (`composables/kinetixEcho.ts`).
- `kinetix.tailwind.exclude_agent_skills`: on Tailwind 4.1+, `kinetix:install`
  and `kinetix:upgrade` add `@source not` lines for the agent skill folders
  that hold Kinetix skills to `resources/css/app.css`, so Tailwind stops
  generating classes from them; `kinetix:doctor` reports missing lines.
- Bundle-guard specs that fail when a table, form or layout host statically
  imports a lazy body again.

- Optional host recommendation in the Performance docs: a Vite 8 /
  Rolldown `codeSplitting` group that merges the authenticated entry's small
  chunks without touching other entries (measured on the same app: initial
  JavaScript 340 → 319 KB gzip in 10 requests instead of 53).

### Upgrade notes

- Re-publish the components with `--force` (or let `kinetix:upgrade` do it).
- Add a `vite:preloadError` listener to `resources/js/app.ts` so a page
  opened before a deploy reloads instead of keeping a skeleton when a
  lazily loaded chunk no longer exists:
  `window.addEventListener('vite:preloadError', (event) => { event.preventDefault(); window.location.reload(); });`
- If you call `configureEcho()` yourself while none of the real-time sources
  above is set, pass `:realtime="true"` to `<KinetixNotifications>`.
- If your own code joins a presence channel Kinetix also uses, join it with
  `joinKinetixPresence()` instead of echo-vue's `useEchoPresence`, or
  Kinetix's `leave()` may drop your subscription.
- A custom UI that queues report runs can dispatch
  `kinetix:report-runs-changed` so an open runs list refreshes at once.
- Specs in your app that mount Kinetix forms, tables or layout hosts need
  `await flushPromises()` (or a preload) before asserting lazily loaded
  parts.
- Exclude your own `docs/` from Tailwind yourself if it holds Markdown.

## [0.275.0] - 2026-11-05

Second security release from the 0.273.0 audit. Every hole below was
reproduced with a test before it was fixed. Several fixes change behaviour
host apps may rely on — each one has an upgrade note and, where it makes
sense, a config switch back.

### Security

- **Signed endpoint tokens carry an audience.** A token minted for one
  Kinetix endpoint was accepted by any other endpoint whose payload shape it
  matched: a read-only relation manager's token deleted rows through the
  table-repeater endpoint (skipping the row policy and model events), and an
  inline-edit table's token opened full create/update/delete through the
  record modal. Every token now names the endpoint family it was minted for,
  and every endpoint refuses the others. The table-repeater endpoint also
  enforces the row model's policy, requires its column allowlist and deletes
  rows as models.
- **Outbound HTTP (webhooks, flow HTTP nodes) could reach internal
  services.** Redirects were followed, only IPv4 records were checked,
  hostnames were resolved twice (DNS rebinding) and CGNAT/cloud-metadata
  ranges were allowed — and the response could be read back from webhook
  logs or the flow simulator. Every A/AAAA record is now validated, the
  connection is pinned to the validated address, redirects are not followed
  unless you opt in (each hop re-validated), the blocked ranges cover the
  special-use IPv4/IPv6 blocks, flow HTTP nodes can't set `Host` or
  hop-by-hop headers, and the webhook test/redeliver and flow simulator
  endpoints are throttled.
- **Social login could take over an account by email.** When
  `connected_accounts.login_enabled` was on, a provider login whose email
  matched an existing user signed in as that user without checking that the
  provider verified the email, and skipped two-factor authentication. An
  existing provider link is now honoured first, an email match only links
  when the email is verified, and users with two-factor auth go through the
  challenge.
- **Comments and tags reached other teams' records** by type and id. Under
  teams, the components now take a signed reference to their record.
- **Settings pages sent decrypted secrets to the browser**, and a team page
  also received — and could probe — the platform's own secret. `encrypted()`
  settings are now write-only, and the settings cache holds ciphertext.
- **Impersonation and member credentials ignored other teams.** A stored
  `users.impersonate` (or `members.credentials`) holder could take over users
  of teams they don't belong to, including team owners. The target's teams
  must now all be the actor's, protected permissions are checked in each of
  them, and owners are protected.
- **App-wide modules followed team ownership.** With teams on and a module's
  `teams` set to `false` (webhooks, channels, settings, activity,
  membership), every team owner managed the single app-wide copy. Those
  abilities are now platform-level.
- **Disabled fields were only disabled in the browser.** `disabled()` and
  `disabledWhen()` are now enforced on the server.
- **Kinetix's own credential endpoints weren't protected while
  impersonating**: an impersonator could mint an API token, link an OAuth
  account or change the password of the target. They are now blocked during
  impersonation.
- **(published)** **Mail templates**: variables were inserted unescaped in
  HTML templates, Markdown values could add links, and the editor preview
  ran stored HTML in the admin's page. Values are escaped in both formats,
  Markdown bodies drop unsafe links, and the preview renders in a sandboxed
  iframe.
- **Inbox files were served inline with the sender's content type**, so an
  external contact could send an HTML/SVG "document" that ran script when an
  agent opened it. Only image, audio, video and PDF types render inline; the
  rest download, and every file gets a sandboxing CSP.
- The activity log stored decrypted old values and hidden attributes; Help
  Center search and excerpts leaked text from `kinetix:can` blocks; the
  Confidential mask showed short values in full; re-provisioning an active
  member made a later revoke remove nothing.

### Added

- `Field::savedWhenDisabled()`, `Form::writeOnly([...])`, and an
  `isWithheld` flag on serialized fields (rendered as "Saved — leave blank to
  keep" with a hint).
- `KinetixComments::reference($model)`, `KinetixTags::reference($model,
  editable: true)` and a `reference` prop on `KinetixComments` /
  `KinetixTags` and their composables.
- `kinetix.module_middleware`: per-module middleware for gating a module's
  endpoints on the server (plans, feature flags) — see "Gating a Kinetix
  module on the server" in the installation docs.
- Config: `webhooks.follow_redirects`, `webhooks.test_throttle`,
  `flows.follow_redirects`, `flows.simulate_throttle`,
  `connected_accounts.link_by_email`, `verified_email_providers`,
  `email_verified`, `two_factor_challenge`, `comments.require_reference`,
  `tags.require_reference`, `membership.protected_permissions`.
- `TeamOwner::owns()`, `WebhookUrlGuard::target()`, and
  `KinetixCallWebhookJob` as the extension point for spatie deliveries.
- **(published)** The table repeater shows a refused autosave and puts back
  a row whose delete was refused; comments and tags show a refused request
  instead of failing silently.

### Fixed

- Notifications "mark all read" and "clear all" acted on every team's
  notifications while the bell shows the current team's; both are now
  team-scoped, and "mark all read" is a single query instead of one per
  notification.
- `kinetix:doctor` warns when social login links accounts by email
  unconditionally.

### Upgrade notes

- Re-publish the components with `--force` (mail templates, form field,
  wizard, table repeater, comments, tags).
- **Open pages reload once:** tokens minted before the upgrade are refused
  as expired.
- **Table repeater:** the row model's policy (`create`/`update`/`delete`) now
  applies on top of the parent's `update` policy; deleting fires model
  events; deleting a row that isn't on the relation answers 404.
- **Webhooks and flow HTTP nodes no longer follow redirects.** Set
  `webhooks.follow_redirects` / `flows.follow_redirects` to a hop count to
  allow re-validated redirects (the spatie driver never follows them). Host
  names need `ext-curl` for address pinning. More address ranges are
  blocked (CGNAT, IPv4-mapped IPv6, ULA, documentation, benchmarking).
  Behind an HTTP(S) proxy, egress filtering is the proxy's job. A followed
  redirect to another origin drops the caller's headers (Authorization,
  Cookie, a flow node's own headers). With the spatie driver,
  `webhook-server.webhook_job` must be `KinetixCallWebhookJob` or a subclass
  of it — any other job class is replaced; an override of `getClient()`
  must keep `parent::getClient()`.
- **Export and report download links** minted before the upgrade stop
  working (download tokens now carry a purpose); run the export again.
- **Social login** (only with `connected_accounts.login_enabled`): an email
  that matches an existing user links only when it's verified — the provider
  is in `verified_email_providers` (github, bitbucket) or its
  `email_verified` claim is true; a `connected_accounts.email_verified`
  callback replaces both checks. Otherwise the user is asked to sign in and
  connect the provider from their profile. `link_by_email => 'always'`
  (`KINETIX_CONNECTED_ACCOUNTS_LINK_BY_EMAIL=always`) restores the old
  behaviour. Users with two-factor auth are sent to `two-factor.login`, or
  refused when that route doesn't exist; `two_factor_challenge` takes over
  that step. A provider login also no longer creates an account from an
  email the provider didn't verify: the person signs up with their email
  first, then connects the provider. This check runs before a custom user
  creator too — if yours verifies emails itself, tell Kinetix through the
  `email_verified` callback.
- **Comments and Tags under teams:** pass `KinetixComments::reference($model)`
  / `KinetixTags::reference($model)` to `:reference`. With `kinetix.teams` on,
  the raw type + id props answer 403 unless `comments.require_reference` /
  `tags.require_reference` is `false`, and then the model needs a policy.
  Apps without teams are unchanged.
- **Encrypted settings are write-only:** they render empty with a "saved"
  hint and a blank field keeps the stored value; team pages no longer show
  or inherit the platform's secrets in the form (runtime
  `KinetixSettings::get()` still inherits). On a team page, a secret the
  team doesn't set itself can be left blank and keeps inheriting the global
  value, so a `required()` secret doesn't block the save. The settings cache
  key changed; the first load after the upgrade deletes the old entry,
  which held decrypted values.
- **Impersonation and member credentials:** the target's teams must all be
  the actor's; protected permissions are checked in each team; only an
  owner of a team can take over that team's owner. Owning a team counts as
  holding a protected permission there only when the owner bypass grants it.
  Super-admins still cross teams, and `can_impersonate` callbacks that start
  with `passesBuiltInGuards()` inherit this. Issuing member credentials
  applies the same guard with `membership.protected_permissions`.
- **App-wide modules** (`teams => false` while `kinetix.teams` is on) now
  register platform-level abilities: run `kinetix:doctor` and remove them
  from team roles.
- **Disabled fields are not saved from the client.** Fields whose value the
  page computes in the browser must add `->savedWhenDisabled()`. An autosave
  `TableRepeater` also leaves disabled columns out of what it may write.
  Disabled fields inside `Repeater` / `TableRepeater` rows are still only
  disabled in the browser — validate or derive those values on the server.
- **Mail templates escape `{{ var }}` in HTML templates too.** Use
  `{!! var !!}` for trusted markup. In Markdown templates, values are
  backslash-escaped, so a variable can no longer form a link, an autolink
  (`<{{ url }}>`) or a code span; put the Markdown syntax in the template
  and only the value in the variable, or use `{!! var !!}`.
- **Impersonation now blocks** API token writes, connected-account link /
  callback / password / unlink, password change, GDPR export and delete,
  session revocation, member credentials and billing writes.
- **Membership:** provisioning someone who's already an active member
  answers 422 instead of resetting their row to pending (the reset dropped
  the row's user, so a later revoke left their role in place). Revoking a
  pending invitation still only marks it revoked. `kinetix:doctor` warns
  about pending provisions whose identifier belongs to an existing member
  of that team — rows left by the old reset; review each one.
- **Activity:** hidden and encrypted attributes are logged as `[redacted]`
  and old values are the stored ones. Existing rows aren't rewritten;
  consider pruning old activity.
- **Help Center:** the index cache key changed.
- **Confidential:** the mask never shows more than half of a value.
- **Inbox:** files other than images, audio, video and PDF download as
  attachments.
- Notifications "mark all read" and "clear all" act on the current team
  only, and "mark all read" no longer fires per-notification model events.

## [0.274.0] - 2026-11-05

Security release. Every fix below closes a hole an audit of 0.273.0 proved
with a test; upgrade promptly and read the upgrade notes — billing has a
breaking change for team-billed apps.

### Security

- **Reports Center could call any method on any record (critical).** A user
  with access to the Reports Center could send a `relation` report parameter
  naming any model, record and method (`delete`, for instance), and the run
  invoked it — across teams, and again on every scheduled run. A relation
  scope now only counts when it is a sealed, purpose-bound value minted by
  the server (`RelationScope::seal()`); anything else exports nothing, on
  every path (launch, retry, run-now, the scheduler, queued export jobs).
  Relation methods are resolved by a guard that refuses anything that
  isn't a relation your model declares. `ids` and `relation` are
  stripped from client report parameters.
- **Reports honour their own `authorize()`.** The type list, the runs list,
  launch, schedule creation, run-now, retry, cancel and download now check
  each report's `authorize()`; the scheduler skips (and logs) schedules
  whose creator may no longer run the report.
- **Billing actions had no authorization.** Any member of a team-billed team
  could change the plan, cancel, remove payment methods or download
  invoices. Billing now has `billing.view` and `billing.manage` permissions
  (see Breaking).
- **A host-bound `{current_team}` model skipped the membership check.** When
  the app registered `Route::bind`/`Route::model` for the team segment, a
  non-member reached that team's data through every Kinetix module. A bound
  team model is now checked like a plain key and answers 404 for
  non-members.
- **(published)** **Stored XSS in the default rich editor.** The basic
  RichEditor inserted the stored HTML into the page as-is, so a saved
  `<img onerror>` ran for whoever opened the edit form. Content is now
  sanitized against an allowlist on load, paste and drop, and links only
  keep `http`, `https`, `mailto` and relative URLs
  (`useKinetixHtmlSanitizer`).
- **(published)** The Markdown editor's preview didn't escape quotes, so a
  stored link could inject attributes. Quotes are escaped and unsafe links
  render as plain text.
- **Confidential stored its raw data key in the app cache.** With the
  database cache store that put the key next to the ciphertext. Unwrapped
  keys now live only in process memory (bounded by `key_cache_ttl_minutes`);
  the cache only holds wrapped key rows.
- **Saving an edit form while confidential fields were locked replaced the
  real value with its mask.** Forms no longer send confidential attributes
  to the browser (blank means keep, like hidden attributes), and assigning
  the current mask back to the attribute is a no-op.

### Added

- `billing` permission feature (`billing.view`, `billing.manage`),
  `billing.authorize` config callback (`[$class, 'method']`, receives
  `($user, $billable, string $ability)`), `BillingAbilitiesData` /
  `KinetixBillingAbilities` and a `can` prop on the billing page.
- **(published)** `canManage` prop on `KinetixPaymentMethods` and
  `KinetixSubscriptionStatus`.
- `RelationScope::seal()` / `open()`, `ConfidentialCast::appliesTo()`,
  `ConfidentialManager::flushKeys()`.
- `kinetix:doctor` warns when team billing has nobody who can manage it.

### Breaking

- **Team billing needs a permission.** With team billing on, a member needs
  `billing.view` to see the billing page and invoices and `billing.manage`
  to subscribe, cancel, resume or change payment methods. Without the
  permissions module, members can view and the team owner (`ownsTeam()`)
  manages. A user who is their own billable is unaffected. The billing page
  gets `intent: null` when the viewer can't manage.

### Upgrade notes

- Re-publish the components: `php artisan vendor:publish
  --tag=kinetix-components --force` (rich editor, Markdown editor, billing
  components, sanitizer composable), and `types/kinetix.ts`.
- **Billing:** run `php artisan kinetix:permissions:sync`, then grant
  `billing.view`/`billing.manage` to the roles that need them (re-seeding
  gives both to admin and editor and `billing.view` to viewer), turn on the
  owner bypass for billing, or set `billing.authorize` to your own callable.
  Re-run `php artisan kinetix:make-billing`, or add the `can:
  KinetixBillingAbilities` prop to `pages/Billing/Index.vue` and pass
  `:can-subscribe="!plansLocked && can.manage"` and
  `:can-manage="can.manage"`.
- **Confidential:** run `php artisan kinetix:confidential:rotate-key` once.
  It purges the raw keys earlier versions cached
  (`kinetix-confidential-dek:*`). It doesn't re-encrypt existing rows: if
  your cache store may have been read by someone else, treat the old key as
  exposed and rewrite your rows under the new key with the recipe in the
  Confidential docs (assign each confidential column its revealed value,
  then save; keep the old key row until every row is rewritten). The
  `database` cache store never garbage-collects expired entries, so also
  delete any leftover `%kinetix-confidential-dek:%` rows from the cache
  table.
- **Confidential values overwritten by their mask:** records saved through a
  locked edit form before this release may hold the mask instead of the real
  value. `docs/confidential.md` has a snippet that finds values containing
  `•`; restore those from a backup.
- **Exports and reports:** export jobs queued before the upgrade with a
  relation scope export nothing; re-run them. Report runs and schedules that
  stored a client-supplied `relation` parameter are inert — review
  `kinetix_report_runs.parameters` / `kinetix_report_schedules.parameters`
  for a `relation` key and delete those rows. Code that called
  `withParameters(['relation' => [...]])` must pass
  `RelationScope::seal($parent, $relation, $exporterClass)` instead.
  Subclasses of `ExportController` overriding `relationScope()` now return
  the sealed string.
- **Teams:** if you bind the team route segment to a model, non-members now
  get a 404 from Kinetix routes, as they already did with a plain key.
- **Reports authorization:** each report's `authorize()` (its `ability()`,
  or the model's `viewAny` policy) now gates the Reports Center. Users who
  fail it no longer see the report type or its runs, and launching,
  scheduling, downloading or cancelling it answers 403 — as does a run whose
  report class no longer exists. Retry and run-now also require the user the
  run is delivered to (the original launcher or the schedule's creator) to
  still pass, so a colleague can't send a report to someone who lost access.
  The scheduler checks each schedule's creator inside the schedule's team
  (team-scoped roles count); a schedule that fails is skipped and logged,
  and its `next_run_at` still advances, so a skipped `once` schedule doesn't
  come back. When the creator or launcher no longer exists (a deleted user,
  or a schedule seeded without `created_by_id`) and the report's model has a
  policy, retry and run-now answer 403 and the scheduler skips the schedule.
  Check your reports' abilities before upgrading.
- **Relations from framework traits** (`Notifiable::notifications()`,
  `readNotifications()`, `unreadNotifications()`,
  `DatabaseNotification::notifiable()`) are no longer resolved by
  relation-scoped exports or dot-notation export columns — only relation
  methods your models declare. Declare your own relation method and use its
  name; a relation-manager export over such a relation answers 422.
- **Confidential fields in edit forms** are no longer prefilled, even while
  unlocked, and a blank field keeps the stored value — so a confidential
  value can't be cleared through a form. Clear it in code if you need to.
- **`billing.resolve_billable`** given as `[Class::class, 'method']` with an
  instance method used to be ignored (the user was billed); it now resolves
  as documented, so the billable becomes the one your callable returns.
- **`kinetix:doctor`** now reports a closure in `billing.resolve_billable`
  as an error (it breaks `php artisan config:cache`), so doctor exits with a
  failure for apps that followed the old closure example. Use a callable
  array such as `[\App\Billing\Billables::class, 'forUser']` or an
  invokable class-string.

## [0.273.0] - 2026-11-04

### Added

- **Scoped owner bypass.** `permissions.owner_bypass` takes a structured form
  — `['using' => true, 'only' => null, 'except' => ['users', 'settings']]` —
  so team owners pass every module ability except the ones you list. A
  pattern is a feature name, `feature.*` or an exact key; `except` wins over
  `only`. The owner `Gate::before` and the shared `kinetix_permissions` prop
  answer from the same check (`TeamOwner::grants()`), so the server and the
  SPA always agree, and the prop still costs no Gate call per ability.
- `Feature::platform(...$abilities)` marks abilities that never follow team
  ownership, whatever `owner_bypass` says; `Feature::isPlatform()`,
  `PermissionRegistry::featureOf()` / `isPlatform()`, `TeamOwner::grants()` /
  `filter()`.
- `ImpersonationManager::passesBuiltInGuards()`: the super-admin and
  protected-permission guards, for a `can_impersonate` callback to keep.
- `PermissionRegistry::platformPermissions()` and
  `AssignableRoles::platformRoleNames()`.
- `kinetix:doctor` reports what the owner bypass grants ("N of M registered
  abilities (platform: …; except: …)"), warns about `only` / `except` patterns
  that match nothing (a typo in `except` over-grants), and flags a closure in
  `owner_bypass.using`.

### Security

- `users.impersonate` is platform-level: a team owner no longer gets it from
  `owner_bypass`, in any form. Before, any owner could impersonate users of
  other teams, and could add `users.impersonate` to a team role.
- Only a super-admin can add or remove a platform ability on a role, whatever
  the Gate says: holding `users.impersonate`, or passing a host `Gate::define`
  for it, is not enough to hand it out.
- Only a super-admin can assign a role that carries a platform ability: the
  member picker leaves it out and inviting or changing a member to it is
  refused ("Role is not assignable."), whatever `membership.assignable_roles`
  returns.
- `KinetixRolesSeeder`'s `admin` and `editor` presets no longer include
  platform abilities. They used to include `users.impersonate` whenever
  impersonation was on, so every team admin and editor could impersonate users
  of other teams. **Databases seeded earlier keep that grant — see the upgrade
  notes.**
- The built-in impersonation guard now recognises a platform-wide (teamless)
  super-admin target inside a team request (`SuperAdmin::check()` instead of a
  team-scoped `hasRole()`), so it can no longer be impersonated from a team. In
  turn, a teamless super-admin may impersonate a super-admin who holds the role
  only in that team.

### Fixed

- **(published)** `v-can` shows its element to a super-admin, like
  `useKinetixCan()` and `<KinetixCan>`; both now share one permission check.

### Upgrade notes

- **Owners lose implicit impersonation.** To let owners impersonate their own
  members, follow the recipe in the permissions docs (`Gate::define` plus a
  `can_impersonate` callback that starts with `passesBuiltInGuards()`, lets
  only a super-admin cross teams and keeps everyone else inside the team in
  the URL).
- **Seeded roles in existing databases — act on this.** `admin` and `editor`
  rows seeded with impersonation on still carry `users.impersonate`: every
  holder, in every team, can impersonate users of any tenant until you remove
  it, and owners no longer find those roles in the Members picker. Run
  `kinetix:doctor`, which lists every assigned role carrying a platform
  permission, then remove it as a super-admin on the Roles screen, or with
  `setPermissionsTeamId(null); Role::findByName('admin')->revokePermissionTo('users.impersonate');`
  (and the same for `editor`), unless you mean them to be platform roles.
  Re-running `KinetixRolesSeeder` also removes it, but it re-syncs all three
  presets and drops any permission you changed on them.
- **Invitations** keep the role they were created with at activation; only the
  invite and later role changes are checked.
- **Audit stored grants.** Owners with `roles.manage` could add
  `users.impersonate` to team roles before this release; those rows survive
  the upgrade and still let their holders impersonate anyone. Review and remove
  them. From now on an owner can only grant what the scoped bypass gives them,
  and platform abilities can only be granted or revoked by a super-admin.
- **Config.** A published `true` or callable keeps working ("every registered
  ability except platform ones"). To scope the bypass, convert it to the
  structured form; `KINETIX_PERMISSIONS_OWNER_BYPASS` now feeds `using`.
  Without a published config, `config('kinetix.permissions.owner_bypass')` is
  an array, truthy even when off: read `TeamOwner::enabled()` instead.
- **App-wide modules.** A module with `kinetix.{module}.teams = false` (and
  roles when `permissions.teams` is off) holds data shared by every team; put
  it in `except` so owners don't manage it.
- **Drop the workarounds.** A hand-written owner `Gate::before`, a
  `kinetix_permissions` prop override and local edits to
  `kinetixPermissions.ts` / `useKinetixCan.ts` are no longer needed;
  `dynamic_grants: sweep` isn't either. Re-publish the components with
  `--force`: plugins **and** composables together, since
  `plugins/kinetixPermissions.ts` now imports from
  `composables/useKinetixCan.ts`.
- **`can_impersonate` replaces the built-in guard.** An existing callback
  should start with `app(ImpersonationManager::class)->passesBuiltInGuards()`.

## [0.272.3] - 2026-10-30

No code changes: re-release of 0.272.2 after rewording its commit message.

## [0.272.2] - 2026-10-30

### Fixed

- **(published)** `KinetixLightbox`: closing no longer flickers. Once the image
  had flown back into its thumbnail, the backdrop and the controls came back
  for the dialog's fade-out; they now stay hidden until it's gone.

## [0.272.1] - 2026-10-30

### Fixed

- `pint --test` passes again: a multi-line condition in
  `AddressPicker::normalize()` made Pint re-align it on every run. No behavior
  change.

## [0.272.0] - 2026-10-30

### Added

- **Addressing by postal code.** `AddressPicker::locations(…)->postalCodeFirst()`:
  typing the postal code fills the state and city and lists the neighborhoods
  (colonias, barrios) it serves; a code with one neighborhood picks it, and an
  unknown code says so under the field. Picking a neighborhood — from the code's
  list or from the city's — fills the code.
- **`neighborhood` address part** (opt-in through `fields()`; `postalCodeFirst()`
  adds it). In locations mode, from a provider that knows postal codes, it is a
  fourth chained level (city → neighborhood); the value adds `neighborhood` and
  `neighborhoodId`. Validated against the city; on save the name and the postal
  code come from the provider.
- `Locations\PostalCodeProvider` (`postalCode()`, `neighborhoods()`,
  `neighborhood()`). The `database` driver implements it when its entry maps a
  `postal_codes` table (one row per neighborhood: code, name, state, city — a
  SEPOMEX import fits as is). Answers are cached like the other levels
  (`CachedPostalCodeProvider`); `KinetixLocations::postalCodes()` resolves one.
- The locations endpoint answers `level=postal-code` and `level=neighborhoods`;
  `kinetix.locations.neighborhoods_limit` (200) pages large cities.
- Gallery specimen `address-picker-postal-code`; strings in all seven locales.

### Changed

- `KinetixAddressPicker.vue`, `useKinetixLocations.ts`, `KinetixFormField.vue`
  and `types/kinetix.ts` (published) gained the neighborhood level and the
  postal-code lookup. Pickers without `neighborhood` behave and store exactly as
  before.

## [0.271.0] - 2026-10-30

### Added

- **Typed export cells.** `ExportColumn::date('dd/mm/yyyy')` writes a real
  spreadsheet date with that number format (no more locale-dependent
  `12/04/2001` text), `->numeric('0.00')` a number, `->text()` text that keeps
  its leading zeros (`06700`). In a CSV or PDF the cell holds the text the format
  shows. A value that can't be its type is written as it is. `Exporter::cellTypes()`
  and `FileWriter::withCellTypes()` carry them; exports, reports and the reports
  center use them.
- **`xls` export format** (Excel 97–2003) for systems that still import only
  that: `format()` returns `'xls'`.
- **Per-page settings access.** `SettingsPage::ability()` (default
  `'settings.manage'`, an array = any of them) or an overridden `authorize()`;
  each user is listed, shown and allowed to save only the pages they may open.
- `Placeholder::make('name')->label(...)`: the label can be set apart from
  `make()`, like any other field.

### Fixed

- **Options keep their order** (published). A JavaScript object lists
  integer-like keys first, ascending, so `pluck('name', 'id')` ordered by name
  rendered ordered by id — and a ternary filter listed *No* before *Yes*. When
  that would happen, `Select`, `Radio`, `CheckboxList`, table filters,
  `SelectColumn` and the remote search (`forms/search`) now send a list of
  `{value, label}`; `KinetixRadioGroup`, `KinetixCheckboxList`,
  `FilterSelectField` and `KinetixCombobox` read both shapes through the new
  `kinetixOptionList()` (`composables/kinetixOptions.ts`).
- **Import modes and an unsaved `resolveRecord()`.** A `resolveRecord()` that
  returns a new, unsaved model (`firstOrNew()`) counts as no match, so `Create`
  creates those rows instead of turning every one down as "already exists".
- **`KinetixTours.vue` type-checks against any driver.js** (published): the
  component types the part of `driver()` it uses, so an app's narrower
  `declare module 'driver.js'` shim no longer fails `vue-tsc`.

### Upgrade notes

- **From before 0.267: `$matchBy`.** Import modes added `protected array
  $matchBy` to `Importer`. An importer that declared its own `static $matchBy`
  fails with *Cannot redeclare non static … as static*: drop `static` (it then
  drives matching for the modes) or rename the property.
- **`resolveRecord()` returns null when nothing matches**; build new records in
  `importRow()`. Import modes count a row as matched only for a stored record.
- **Option payloads may be lists.** A custom component that iterates a field's,
  filter's or column's `options` as an object should use `kinetixOptionList()`;
  maps whose order JavaScript keeps are still sent as maps.
- Exports and reports without types are written exactly as before.

## [0.270.0] - 2026-10-30

### Added

- **Relation columns export without N+1.** Dot-notation columns
  (`category.name`, `product.category.slug`) have their relation paths eager
  loaded with each chunk — one query per relation level per chunk instead of
  one per record — so an app with `Model::preventLazyLoading()` exports fine.
  `Exporter::with()` adds (or constrains) loads for what a `formatStateUsing()`
  reads.
- **To-many paths** (`tags.name`, `items.product.sku`) join their values
  (`->separator()`, default `', '`; `->distinct()` drops repeats). They used to
  export empty.
- `Exporter::eachChunk()` iterates the export with relations loaded; the export
  job, `ReportRunner` and the reports center run through it.

### Changed

- **Exports page by key** (`chunkById`) when `query()` sets no order, so every
  chunk costs the same however deep into the table; an explicit `orderBy()` is
  kept (offset paging, as before).

## [0.269.0] - 2026-10-30

### Added

- **Relationship columns in imports.** `ImportColumn::relationship('category',
  ['id', 'name'])` fills a BelongsTo from a cell holding the id **or** the name
  (or any column, tried in order); `->multiple(',')` fills a BelongsToMany
  (synced after save). A cell that matches nothing or several records fails its
  row with the reason ("No Category matches "Panadería"").
- `->relationshipQuery(fn ($query, $context))` bounds the match per tenant,
  `->createMissing()` (off by default) creates what a cell names, and
  `->caseSensitive()` switches off the default case-insensitive match.
- **Batched lookups:** each chunk resolves its distinct cells in one query per
  match column, and every answer is cached for the import (bounded) — a file of
  100,000 rows over 40 categories costs a handful of queries.
- `Importer::syncRelationships($record, $data)` for custom `importRow()`s.

## [0.268.0] - 2026-10-30

### Added

- **`AddressPicker::locations()`: country → state → city selects** from a
  location provider (published). Choosing a country lists its states, choosing a
  state lists its cities; changing a parent clears its children, and a level
  with nothing in the catalog falls back to typing. Free text stays the default.
- **Location providers** (`kinetix.locations`): `world` (nnjeim/world) and
  `countries` (altwaireb/laravel-countries) ship as the `database` driver mapped
  to their tables — map it to your own tables the same way — or set `driver` to
  a class implementing `Happones\Kinetix\Locations\LocationProvider` to read
  locations from an API or anywhere else.
- **Address validation.** The field validates itself: the shape, the country
  against the selectable list, the state against the country and the city
  against the state, and `->requiredFields([...])`. On save only the address
  parts are kept, and `state` / `city` are rewritten with the provider's names.
  The value gains `stateId` / `cityId` in locations mode.
- **Performance:** countries in the payload, states whole per country, cities
  paged (`cities_limit`) and searched server-side past one page; lists and
  labels cached (`cache_ttl`), endpoint answers browser-cacheable, one shared
  client cache with in-flight dedupe (a repeater of addresses asks once).
- `KinetixCombobox` takes `[{ value, label }]` options (keeps their order even
  with numeric values), a `fetch-options` source of its own and `value-label`
  (published).

### Fixed

- **The combobox search opened prefilled with the selected value** (a country
  code, an id) instead of empty (published).
- **Address picker ids repeated** across pickers on the same page (a repeater
  of addresses), so a label could point at another picker's input (published).

## [0.267.0] - 2026-10-30

### Added

- **Import modes: choose what an import does with existing records.** An
  importer lists the modes its dialog offers (`$importModes`) and the user picks
  one in the review step (published): **Create** (only add; rows that match an
  existing record fail), **Upsert** (update what matches, add the rest),
  **Update** (only update; rows that match nothing fail) and **Replace** (the
  file becomes the active list: matches are updated and reactivated, new rows
  added, and every active record missing from the file is deactivated — soft
  deleted, or its `active` / `is_active` / `$activeColumn` set to false). Opt-in:
  an importer without modes imports exactly as before.
- `$matchBy` identifies the record a row is about (the default
  `resolveRecord()` looks it up; a blank key matches nothing), `query()` scopes
  what the importer may match and deactivate (scope it per tenant),
  `deactivate()`, `authorizeMode()` and `getImportModeLabel/Description()`.
- Replace deactivates only after the last row, only records that were active
  when the import began and that no row matched, and never when no row
  imported. The completion notification says how many were deactivated.
- `ImportSettingsData` carries `modes` and `defaultMode`; `ImportOptionsData`
  carries the chosen `mode`. The `start` endpoint rejects a mode the importer
  doesn't offer (422) or `authorizeMode()` refuses (403).

## [0.266.0] - 2026-10-29

### Added

- **Tour step helpers whose selectors Kinetix keeps working**:
  `TourStep::action('create')`, `field('department_id')`, `tab('employment')`,
  `wizardStep('billing')` and `tableHeader()`, on new stable hooks
  (`data-kinetix-field`, `data-kinetix-tab`, `data-kinetix-wizard-step`,
  `data-kinetix-table-header`) instead of shadcn internals or element ids
  (published).
- **Tours open what hides their target.** A step on a field in a closed tab —
  nested tabs included — or in a later wizard step opens it first, waits for it
  to render and highlights it, forwards and backwards. A wizard still never
  skips a step whose required fields are empty: the tour highlights that step
  in the indicator instead.
- **`->optional()`** skips a step whose target isn't on the page instead of
  showing it centered; in development, a missing target logs which selector
  matched nothing.
- With a modal open over the page, a step points at the visible match.

### Changed

- Tabs and wizard steps always carry their key (`Tab::key()` / the label's
  slug), even with `persistInQueryString(false)`; only the URL param depends on
  it.

## [0.265.0] - 2026-10-29

### Added

- **Every rendered action carries `data-action="<name>"` (published)** —
  table toolbar, row, bulk bar, empty state and footer, page header and
  footer, action groups (trigger and items), infolist sections, calendar and
  notification actions. A stable hook for tours, E2E tests and analytics, so
  apps no longer patch published components to add one.
- **`Action::extraAttributes([...])`**: any other HTML attribute on the
  rendered control. Scalars only; event handlers (`on*`) are dropped on the
  server and in the browser, and `data-action` always stays the name.
- **`TourStep::titleKey()` / `descriptionKey()`**: step copy as translation
  keys, translated per request in the viewer's language. `->title(__())` in a
  provider's `boot()` translated into the app's language, before the locale
  middleware ran.
- **`Tour::version(2)`**: people who saw an older version see the tour again;
  the id stays. "Seen" is stored as `id@v2` (version 1 keeps the bare id, so
  existing state survives).
- **`<KinetixTourTrigger />` (published)**: "Show me around this page" —
  replays the current page's tour, seen or manual-only, and renders nothing
  on a page without one. Icon-only mode and a slot for menu items. New string
  `kinetix.tour_replay` in every locale.
- **`kinetix.tours.skip_when_automated`** (default `true`,
  `KINETIX_TOURS_SKIP_WHEN_AUTOMATED`): tours don't auto-start in a browser
  driven by automation (`navigator.webdriver`), whose overlay swallowed E2E
  clicks. A test of the tour opts in with `?kinetix-tours=1` or
  `localStorage['kinetix.tours.automated'] = '1'`; manual launches always run.
- `useKinetixToursStore().tourFor(component, path)`.

### Upgrade notes

- Re-publish the components (`kinetix-components --force`) and translations
  (`kinetix-translations --force`). A local patch adding `data-action` to the
  toolbar can go.
- Swap `->title(__('…'))` for `->titleKey('…')` in tour declarations.

## [0.264.0] - 2026-10-29

### Fixed

- **`ImportColumn::rules('required|string')` crashed the whole import.** A
  piped string was stored as one rule named `required|string`, so any row with
  a value in that column threw `Method validateRequired|string does not exist`
  outside the per-row error handling: the job died before importing a row and
  the user never got the completion notification. Strings are now split on `|`
  the way Laravel splits them (also inside a list), and rule objects and
  closures are accepted. Anything a row throws — validation, a bad rule, a
  database error — now fails that row, never the job.
- **Accented headers didn't auto-map.** `ImportColumn::normalize()` stripped
  `é` as punctuation, so "Teléfono" (`telfono`) never matched "Telefono".
  Headers are transliterated to ASCII first.
- **The import dialog overflowed with many fields (published).** The modal
  surface capped the ScrollArea root, whose viewport (`size-full` against a
  max-height-only parent) grew without limit and covered **Back** and
  **Continue**. The cap now sits on the viewport.
- **Notification sound logged an uncaught rejection (published)** on every
  notification that arrived before the user interacted with the page (autoplay
  blocked). The rejection is now handled.
- **The template opened garbled in Excel on Windows.** It now starts with a
  UTF-8 byte order mark ("Teléfono", not "TelÃ©fono"), and the reader skips a
  BOM on upload. A `getTemplateFileName()` override without an extension now
  downloads as `.csv`.

### Added

- **Import rows validate like a FormRequest.** `Importer` gains
  `prepareRow()` (normalize before validating, like `prepareForValidation()`),
  `rules(array $row, ?Model $record)` (per-row rules with the captured context
  and the record the row updates — `Rule::unique()->ignore($record)` works),
  `messages()`, `attributes()` (column labels by default) and
  `after(array $row, ?Model $record)` for checks across fields. Every message
  of a failed row is reported, not just the first.
- **`protected ?string $validateUsing`** on an importer validates each row with
  the screen's own FormRequest, Form class or Resource, so importing and
  capturing can't disagree. A FormRequest runs its `prepareForValidation()`,
  rules, messages, attributes, `after()` and `withValidator()`, with
  `$this->user()` = whoever started the import and the record the row updates
  as the route parameter named after the model.
- **The record a row updates is resolved once** and shared by `rules()`,
  `after()` and `importRow()` (`$this->record($data)`).
- **`$this->reject($reason)` / `RowRejected`** counts a row as failed with a
  reason instead of silently as imported.
- **One savepoint per row** inside the chunk's transaction: a row that fails
  half way leaves nothing behind (and, on PostgreSQL, no longer aborts the rest
  of the chunk). `kinetix.imports.transaction_per_row` /
  `KINETIX_IMPORT_TRANSACTION_PER_ROW` (default `true`) or
  `protected ?bool $transactionPerRow` turn it off.
- **`ImportColumn::sensitive()`** blanks the cell in the failed-rows CSV.
- **`ImportColumn::labelKey()`** writes the template in the user's language and
  maps a header in any configured locale; **`aliases()`** is a clearer name for
  `guess()` (which stays).
- `Importer::getUser()` / `forUser()`: the user who started the import, on the
  worker.

### Upgrade notes

- Publish the config or add `'transaction_per_row' => true` under `imports`
  only if you want to switch it off; a missing key means on.
- An importer that overrides both `resolveRecord()` and `importRow()` should
  read the record with `$this->record($data)` in `importRow()` when it also
  uses `rules()`/`after()`/`$validateUsing`, so it is resolved once.
- Re-publish the components (`kinetix-components --force`) for the dialog and
  notification-sound fixes.

## [0.263.0] - 2026-10-28

### Added

- **The open tab and the wizard step live in the URL** (published). Form tabs,
  infolist tabs and form wizards write their state into the query string —
  `?tab=security`, `?step=billing` — with a client-side history replace, so a
  reload, a redirect back after a failed save or a shared link reopens it.
  Keys are the label's slug (`Tab::key()` / `Step::key()` fix one for
  translated labels); nested tab groups share the param (`?tab=address` opens
  the outer and inner tab); validation still jumps to the errored tab/step and
  the URL follows. A wizard never opens past a step whose required fields are
  empty. Tabs and wizards inside modals never touch the URL.
- **On by default, switchable:** `kinetix.forms.query_string.tabs` /
  `.steps` (env `KINETIX_TABS_IN_QUERY_STRING`,
  `KINETIX_WIZARD_STEPS_IN_QUERY_STRING`); a published config without the keys
  counts as on. Per group: `Tabs::persistInQueryString('name'|false)`,
  `Wizard::persistStepInQueryString('name'|false)`.
- `useKinetixQueryParam` (published composable): `readQueryParam`,
  `writeQueryParam`, `requestedIndex`. Relation managers' `?relation=` now use it.

## [0.262.1] - 2026-10-27

### Fixed

- **Provisioning form at medium widths** (published): in a ~700px card the
  submit button fell to a row of its own under a large gap. The form is now a
  container grid: stacked when narrow, identifier | name and role | submit
  from `@xl`, one row from `@4xl`.

## [0.262.0] - 2026-10-27

### Changed

- **Member roles follow the Roles screen by default.**
  `membership.assignable_roles` now defaults to `null`: with the permissions
  module on, the member picker offers this team's roles plus global ones
  (the `AssignableRoles` resolver), so a role created in Roles & Permissions
  can be given to a member at once; without it the default stays
  `['editor', 'viewer']`. **Published configs keep their fixed list** — set
  it to `null` to link the two (`kinetix:doctor` says which one you have).
- **Super-admin is never assignable to members.** The protected roles
  (`permissions.protected_roles`, `super-admin` by default) are removed from
  the allow-list whatever it returns, so provisioning, role change and
  activation reject them with a 422 even when a fixed list or callback names
  them.
- **Members directory UX** (published): status filters with counts, joined /
  invited / link-expiry dates (and "Activation link expired — resend it"),
  avatars, search over name / identifier / role, rows laid out by the card's
  width (container queries). A member whose role is no longer assignable keeps
  it listed, locked, instead of a blank select. Actions show only when the
  viewer holds their `members.*` ability (the index now returns `can`).
- **Provisioning form** (published): optional name, the field
  `membership.identifier` names (email, username or phone — the form used to
  send `email` whatever the setting, so username/phone provisioning failed
  with a 422), what the chosen role grants (permission count, Global mark, or
  the app's description) and a note that super-admin is the team owner's.

### Added

- **Roles from the app's own logic.** `assignable_roles` entries may be
  `['name' => …, 'label' => …, 'description' => …]`, and the new
  `membership.assign_role` (`[Class, 'method']`, receiving
  `($user, ?string $to, ?string $from, MemberProvision)`) takes over every
  role write — activation, direct provisioning, role change, revoke — so
  member roles don't have to be Roles & Permissions roles.
  `KinetixMembership::syncRole()` is the single entry point.
- **Credentials shown in the directory.** A temporary password or activation
  link the server hands back (direct provisioning, manual delivery) is shown
  once in a dialog, ready to copy; **New link** / **New password** row actions
  re-issue it (`members.credentials`).
- `GET members` also returns `roles` (label, description, permission count,
  global), `identifier_field`, `reserved_roles` and `can`; provisions carry
  `invitedAt`. `useKinetixMembers()` exposes them plus `issueCredential()`.
- `kinetix:doctor`: whether member roles follow the Roles screen, and warnings
  for a fixed list naming a protected role or roles that don't exist.
- Translation keys for the above in all seven locales.

## [0.261.0] - 2026-10-27

### Changed

- **Role editor: pinned footer, bulk selection, module filter** (published).
  The create/edit role modal (`KinetixRoleMatrix`, `KinetixRolesOverview`) now
  scrolls only the permission matrix: the role name, a new bulk bar and the
  Cancel / Create (Save when editing) footer stay put. Bulk selection is
  tri-state on every level: a checkbox per module row (replaces the clickable
  module name), per column header (one ability on every module), per
  `Feature::group()` title, plus **Select all** / **Clear all** and a live
  "`n` of `total` selected" count. **Filter modules…** narrows rows by label,
  name, group or custom ability, accent-insensitive; Enter in it never submits.
  The modal is `sm:max-w-4xl` and long column headers wrap.
- New translation keys `role_filter_modules`, `role_selected_count`,
  `role_grant_column`, `role_no_modules_match` in all seven locales;
  `role_matrix_hint` reworded for the checkboxes (published translations).

### Added

- **`KinetixModal` `contentScroll`** (published): pins header and footer like
  `scrollBody`, but hands the body the remaining height as a flex column so
  the content owns its scroller (sticky table headers, fixed filters above a
  list).

### Fixed

- **`KinetixCheckbox` indeterminate state in dark mode** (published): the
  dash rendered on the dark input background (nearly invisible) because
  `dark:bg-input/30` beat `data-[state=indeterminate]:bg-primary`.

## [0.260.0] - 2026-10-26

### Added

- **Lightbox: rotate and slideshow** (published).
  - `rotate` toolbar button (and `r` / `Shift`+`R`): turns the image a quarter
    at a time and refits it, so a landscape photo turned upright still fits;
    zoom and pan keep working at any angle, and the next item starts upright.
  - `slideshow` toolbar button: plays the gallery every `slideshowInterval` ms
    (default 4000) with a progress bar, wrapping around. Paging by hand
    restarts the countdown, a drag holds it, zooming in stops it, a hidden tab
    pauses it; slides aren't announced one by one. `autoplay` starts it on
    open, except under reduced motion.
  - Both are in the default toolbar; `slideshowInterval` and `autoplay` are
    new `<KinetixFilePreview>` / `<KinetixLightbox>` options.

### Fixed

- **The lightbox toolbar follows the order of `toolbar`**, as documented; it
  used to render the buttons in a fixed order. On phones the zoom buttons give
  way to pinch and double-tap so the bar stays on one row.

## [0.259.0] - 2026-10-26

### Added

- **Markdown images in the lightbox can be switched off app-wide** (published).
  New `kinetix.lightbox.markdown` config (default `true`,
  `KINETIX_LIGHTBOX_MARKDOWN`), shared as `kinetix_config.lightbox.markdown`.
  `<KinetixHelpArticle>` and `<KinetixDocs>` take a `lightbox` prop and pass
  it to their Markdown body; on `<KinetixMarkdownContent>` the prop now
  defaults to the config instead of `true`, and an explicit prop wins either
  way. See [Lightbox → Markdown images](docs/lightbox.md#markdown-images).

## [0.258.0] - 2026-10-26

### Added

- **Lightbox: a full-screen media viewer for every image Kinetix shows**
  (published). `<KinetixLightbox>` opens images by zooming them out of the
  thumbnail clicked and shrinks them back into it on close; galleries page with
  the arrows, ←/→ Home/End, a swipe or a thumbnail strip; images zoom with the
  wheel, a pinch, a double-click/tap or the toolbar (+/−/0) and pan by
  dragging; a vertical swipe closes. PDFs show in a frame and other files as a
  download card. Toolbar: zoom, thumbnails, full screen, open in a new tab,
  download. Built on Reka's Dialog (focus trap, Escape, focus back to the
  trigger), always dark through your theme's own dark tokens, translated in
  all seven locales, still under reduced motion. See [Lightbox](docs/lightbox.md).
  - `<KinetixFilePreview />` is now the lightbox host: its props
    (`loop`, `toolbar`, `thumbnails`, `zoom`, `maxZoom`, `closeOnBackdrop`,
    `swipeToClose`, `animation`, `preload`, `bind`) are the app-wide defaults.
    The `kinetix:preview` event keeps its single-file shape and also takes
    `items` + `index` + `options`.
  - `<KinetixLightboxImage>`: a thumbnail button that opens its `group` as a
    gallery. Plain markup opens too: `data-kinetix-lightbox="group"`.
  - `openKinetixLightbox(items, { index, options })` in
    `useKinetixLightbox` (falls back to a new tab without a host).
  - Help Center and Docs: images in a Markdown body open as one gallery per
    article and are keyboard-reachable buttons (`KinetixMarkdownContent`
    `:lightbox="false"` opts out).
  - `ImageColumn::preview(gallery: true)`: the column's images on the page
    browse as one gallery; `preview(gallery: false)` keeps one at a time. The
    thumbnail is now a real button, reachable with the keyboard.
  - `ImageEntry::preview()`: infolist images open in the lightbox.
  - The media library browses all its images as one gallery; inbox images
    zoom out of the bubble.
  - `useKinetixTransition`: `slide-left` / `slide-right` presets.

## [0.257.2] - 2026-10-24

### Fixed

- **What someone types on a bot line's phone is no longer signed as the bot.**
  `recordSent()` decided by whether the line had a bot, so on a line with one
  every message the line sent, phone included, was stored as the bot's, and a
  person answering from the phone never made a flow step back. The origin now
  comes from the event: `messages.upsert` with `fromMe` is the phone (marked
  _Sent from the phone_, fires `ConversationReplied`), `send.message` is the
  server (signed by the line's bot when it has one).
  - New `InboundMessage::$fromPhone`. A custom driver that reports the line's
    own messages sets it on what a person typed.
  - **Behavior change:** a server send on a line without a bot (an API call
    from outside the inbox) is no longer marked _Sent from the phone_. It shows
    unsigned and doesn't make a flow step back, like a message sent with no
    author.
- **`messages.delete` wrapped as `{"keys": [...]}`** (as some Evolution builds
  send it) now marks the messages deleted instead of being silently ignored.

## [0.257.1] - 2026-10-24

### Fixed

- `kinetix:doctor` no longer reports entries an app left out of a map of plain
  values it already set (`locale.locales` narrowed to its own languages) as
  missing config keys.

## [0.257.0] - 2026-10-24

### Added

- **Messages deleted for everyone stay in the thread, marked.** WhatsApp
  `MESSAGES_DELETE` events and REVOKE notices mark the message _Deleted by the
  contact_ (or _Deleted_), with its text struck through, instead of being
  ignored. The REVOKE notice itself is no longer recorded as an empty message.
  - New `ChannelMessageDeleted` event and `WebhookResult::$deleted`.
  - **(published)** `KinetixInboxBubble` shows the mark; messages carry
    `deletedAt`.
- **One-to-one chats only** (`providers.whatsapp.direct_only`): groups,
  broadcast lists and channels (newsletters) stay out of the inbox. Statuses
  (`status@broadcast`) never come in, with or without it.
- **"typing…" before sending** (`providers.whatsapp.typing`): Evolution shows
  the presence for a delay that grows with the text's length (`min_ms` +
  `ms_per_char` × length, capped at `max_ms`). No more overriding the
  gateway's `sendText`/`sendMedia` for it.
- **Variables filled on send.** `{{contact.name}}`, `{{contact.key}}`,
  `{{agent.name}}` and `{{line.name}}` are filled server-side too, for
  messages from the API or your code. `inbox.variables` (a callable array)
  adds your own; an unknown placeholder stays as written. See also
  `InboxManager::variables()` and `fillVariables()`.
- **Writing first.** `InboxManager::conversationWith($line, $contactKey,
  $name)` opens the conversation for a reminder or a campaign, keeping a
  WhatsApp number as digits so the contact's answer lands in the same thread.
  `send()` takes a null author for messages from your code, which don't pause
  a flow.
- **Who sees each line** (`channels.visible`): a callable array receiving the
  lines query and the user. The line manager, its plan count, the line agents,
  the inbox and the bot editor all go through it (`Channel::visibleTo()`), so
  members' personal lines stay out of the team's list and plan.

## [0.256.0] - 2026-10-24

### Fixed

- **Security: billing now checks that the team in the URL is the user's.**
  - Before this, `BillingManager` looked up the `{team}` segment without
    checking membership, so anyone signed in could open, or cancel, another
    business's billing by changing the slug.
  - It's now looked up among the user's teams (`team_switcher.teams_relation`)
    and someone else's team answers 404, as `KinetixTeams::currentTeamKey()`
    does. This applies to subdomain tenancy too.
- **Team billing with the default `billing.billable`.** It is
  `App\Models\User`, but the route lookup assumed a team model, so it never
  found one and fell back to the user's current team whatever the URL said.
  The team model now comes from the user's teams relation.
- **A provider refusal no longer reads as "couldn't connect".** A 4xx from
  Evolution (e.g. 400 "instance is not connected") answers 422 with the
  server's reason (`channel_error_whatsapp`), read from the response body
  under the client's generic "Bad Request". Unlinking a line that's already
  logged out counts as done.
  - `ChannelException::$refusedByProvider` is new.
- **A child WhatsApp driver can add webhook events.** `webhookEvents()`
  replaces `self::EVENTS` everywhere the webhook is set. The new
  `providers.whatsapp.webhook_events` config adds events without a subclass.
- **`kinetix:doctor` no longer flags whitespace as local edits.** Blank lines
  and trailing spaces, such as the ones `boost:update` leaves in the published
  skills, now count as unchanged. The manifest records whitespace-normalized
  fingerprints; old manifests still compare.

### Added

- **`kinetix:doctor` names package config keys missing from
  `config/kinetix.php`.** Laravel merges only whole top-level sections, so a
  new key inside one you publish (`inbox.mirror_sent`,
  `billing.lock_plans_during_trial`) falls back to its default unseen.

## [0.255.0] - 2026-10-23

### Fixed

- **"Cancel subscription" ended a no-card trial for good.**
  - **(published)** `KinetixSubscriptionStatus` showed the button whenever
    `onTrial` was true, including a generic trial with no Stripe subscription.
    Its confirmation promised the rest of a paid period that didn't exist.
  - `BillingManager::cancel()` then cleared `trial_ends_at` while
    `trial_taken_at` stayed, so access stopped at once and the trial could
    never reopen.
  - Now `cancel()` only cancels a Stripe subscription, and the status card
    offers Cancel/Resume only when there is one.

### Added

- **Lock plans during a trial** (`billing.lock_plans_during_trial`, off by
  default).
  - While a no-card trial runs, `subscribe()` refuses any plan with a
    `BillingActionException` the page shows as a message, so the lock holds
    on the server too.
  - The trial's own plan (`trial_plan`) can still subscribe: that's how it
    converts.
  - The billing page gets `plansLocked`, and `kinetix:make-billing`
    scaffolds it into the pricing table.
- **(published)** `KinetixPricingTable` takes `canSubscribe` (a boolean, or a
  function of the plan) and `disabledReason`, passed on to `KinetixPlanCard`.
  The buttons are disabled, and the reason shows above the plans and is
  linked to each button with `aria-describedby`.

## [0.254.0] - 2026-10-21

### Added

- **The inbox shows what a WhatsApp line sends outside it.**
  - Messages typed on the linked phone show on the team's side, marked
    _Sent from the phone_. They count as a person answering, so a flow steps
    back.
  - A bot the provider runs on the line has its answers signed with its name
    (`WhatsAppBot::named()`, or _Bot_). The integration never shows.
  - Each one is recorded once and none counts as unread. The inbox's own
    sends that come back from the line are matched to the message already in
    the thread, even when they arrive before the send finishes. A message
    marked failed by a timeout although it went out turns sent.
  - **(published)** `KinetixInboxBubble` shows the label; messages carry
    `fromPhone`.
  - New `ChannelMessageSent` event and `WebhookResult::$sent`. WhatsApp lines
    now subscribe to `SEND_MESSAGE`. Older lines pick it up after a
    **Restart**, or when a bot is attached.
  - `kinetix.inbox.mirror_sent` (new, on by default) turns it off.

## [0.253.0] - 2026-10-21

### Added

- **A bot behind a WhatsApp line**: the Evolution server can run one of its
  integrations on a line (Evolution Bot, Typebot, OpenAI, Dify, Flowise, n8n,
  EvoAI). It's for apps whose bot lives behind the scenes: the team only
  links its number.
  - `kinetix.channels.providers.whatsapp.bot` (new) gives every new line a
    bot. It takes a definition, or a callable array that receives the line and
    returns a `WhatsAppBot`, to pick one per team or plan.
  - `WhatsAppBot::evolutionBot()`, `typebot()`, `openai()` (stores the key as
    credentials first), `dify()`, `flowise()`, `n8n()`, `evoai()` and
    `make()`. By default the bot answers every message and steps back once
    someone writes from the line.
  - `KinetixChannels::attachBot($line, $bot)` and `detachBot($line)` work on
    lines already set up.
  - Kinetix Flows don't start on their own on a line with such a bot.
  - If the bot can't be created, the line isn't created either, and the
    reason goes to the log.
  - The new `EvolutionBotGateway` interface carries the bot calls. The default
    gateway implements it; a custom `EvolutionGateway` adds it to run bots.

## [0.252.0] - 2026-10-21

### Changed

- **Messaging copy names only the providers turned on.** With only WhatsApp
  (or only Telegram) enabled, the line manager, its empty state, the add-line
  dialog and the bot editor's options hint talk about that provider alone.
  - **(published)** `KinetixChannelManager`, `KinetixChannelCreateDialog`,
    `KinetixFlowInspector`; flow details carry `providers`.
- **The messaging components use Kinetix controls throughout**: no browser
  select, datalist, radio or title tooltip is left in the lines, inbox and
  bot components, and a scan test keeps it that way.
  - **(published)** Every select (inbox line filter, stats version, keyword
    match, the steps' fields) is a `KinetixSelect`; the trigger and provider
    pickers are reka radio groups (arrow keys move between them).
  - **(published)** Keywords are chips (`KinetixTagsInput`): Enter or a comma
    after each one, or paste a list.
  - **(published)** A condition's variable suggests the flow's variables as
    you type and still takes any name; the business-hours time zone is a
    searchable `KinetixCombobox`.
  - **(published)** The number for a WhatsApp pairing code is a
    `KinetixPhoneInput` with a country picker: the country is
    `kinetix.channels.phone_country` (new), else the browser's region. The
    channels index sends the countries as `phone`.

### Added

- **(published)** `primitives/KinetixTooltip`: a hint on hover and keyboard
  focus for the element it wraps (used for the inbox archive button, the
  unpublished stats button and the per-step statistics).
- **(published)** `KinetixSelect` takes `size="sm"`, and its options as a list
  of `{ value, label }` when the order matters (an object always lists
  integer-like keys first). An empty choice in an object now stays on top.
- `PhoneInput::countryList()` returns the phone field's countries.

### Fixed

- **(published)** `KinetixTagsInput` and `KinetixPhoneInput` put `aria-*`
  attributes (describedby, invalid) on their text field instead of the
  wrapper, so helper text and errors are announced. `KinetixPhoneInput` stacks
  the country over the number in a narrow box.

## [0.251.0] - 2026-10-18

### Added

- **Inbox quick replies**: the team's saved answers, inserted where the cursor
  is.
  - Type `/` and a shortcut to get suggestions (keyboard-navigable, announced
    as a combobox), or pick one from the lightning button, which has a search.
  - The contact's name and number, the agent's name and the line's name fill
    in on insert.
  - **(published)** `KinetixInboxQuickReplies` manages them, behind the new
    `conversations.quick_replies` ability; everyone in the inbox uses them.
  - The new migration ships in `kinetix-inbox-migrations`; publish it again.

### Fixed

- The inbox's assign button no longer pushes a 320px-wide screen sideways.

### Docs

- Screenshots for Channels (line manager and linker), the Inbox (with quick
  replies), Flows (list and editor) and the sidebar team switcher.

## [0.250.0] - 2026-10-18

### Added

- **Flows**: bots built in a visual editor, answering the lines of Channels in
  the Inbox. Turn on `kinetix.flows`, publish `kinetix-flows-migrations`,
  register Vue Flow in your app entry (`registerKinetixFlowEditor()`, optional
  and code-split) and mount `<KinetixFlowList>` and `<KinetixFlowEditor>`
  behind the new `flows.manage` ability.
  - **Triggers**: a keyword (contains, exact or regex), a contact's first
    message, any message, or manual from the inbox, per line and with a
    priority. One bot per conversation; conversations a person is assigned to
    stay with them.
  - **Steps**: message, question (validated text, number, email or phone),
    options, condition, set variable, API request (SSRF-guarded), wait,
    business hours, hand to the team, end — with `{{variables}}`.
    - Options show as buttons on Telegram and as a numbered menu on WhatsApp.
  - **(published)** `<KinetixFlowEditor>`:
    - drag or click steps onto the canvas and wire their outputs;
    - set each step up, with variables inserted at the cursor;
    - the draft saves as you go, and problems are pointed out per step;
    - **Publish** freezes a version (running conversations finish on theirs);
    - **Test** runs the unsaved draft in a chat that sends nothing, highlighting the step it's on;
    - **Stats** shows per step how many conversations reached it, are waiting there or stopped there.
  - **(published)** `<KinetixFlowList>`: flows with trigger, lines, status, live version, unpublished changes and conversations handled; create, edit, turn on/off, duplicate and delete.
  - **(published)** In the inbox:
    - the thread shows the bot answering, with **Stop**, plus a menu to start a flow by hand;
    - a person replying pauses the bot;
    - bot messages are signed with the flow's name.
  - `FlowRunFinished` (with the collected variables), `KinetixFlows::start()`, and `KinetixFlows::node()` to add a kind of step (`FlowNode`).
  - `kinetix:flows:resume` resumes waits the queue missed.
- **Channels**: `OutgoingMessage::$options` — Telegram sends inline buttons and reads taps (`callback_query`), and WhatsApp sends a numbered menu.

## [0.249.0] - 2026-10-18

### Added

- **Inbox**: a team inbox for the lines of Channels. Every message that reaches
  a WhatsApp number or a Telegram bot lands in a conversation, answered from
  one screen. Turn on `kinetix.inbox`, publish `kinetix-inbox-migrations`, and
  mount `<KinetixInbox>`.
  - **(published)** `<KinetixInbox>`:
    - the list has server-side search and *All / Unread / Mine / Unassigned / Archived* filters, plus a line picker, with infinite scroll;
    - the thread loads older messages, separates them by day, and shows images, video, voice notes and documents with delivery ticks;
    - a refused message stays in the thread with its reason and a retry;
    - the composer sends on Enter, attaches a file with a preview, answers a specific message, and writes internal notes;
    - conversations can be assigned and archived, and the list and thread take turns on a phone;
    - the `aside` slot holds a side panel, the `conversation` prop opens one on load, and `@open` reports the open one.
  - **Unread is per person** (each user's own read cursor).
  - **Agents per line**: `conversations.view` sees the lines a user answers, while `conversations.view_all` and `channels.manage` see every line.
    - The rule holds on every endpoint, file and realtime channel.
    - **(published)** The line manager gains an **Agents** action.
  - Sending is optimistic. Files a contact sends are fetched on the queue onto a private disk and served only to people who see the conversation.
  - Live updates broadcast ids only on `kinetix.inbox.{line}` (when `channels.broadcast` is on). Without broadcasting, the inbox polls.
  - `ConversationMessageCreated` is the hook for bots, and `inbox.contact_resolver` links conversations to your own contacts.
- **Channels**:
  - WhatsApp lines report delivery and read receipts (`ChannelMessageStatusUpdated`), and receive replies and files.
  - Optional driver interfaces: `SendsMessages`, `DownloadsMedia`.
  - `InboundMessage` gains `replyTo` and `mediaRef`.
  - **Restart** brings a line added earlier up to date.

### Changed

- `EvolutionGateway::sendText()` now takes an optional quoted message id and returns the provider's id for what it sent. The gateway also gained `sendMedia()` and `mediaBase64()`.
  - Update a gateway of your own (tests usually bind one) accordingly.
- **(published)** `KinetixFilePreview` marks the `kinetix:preview` event handled, so a sender can skip its own fallback.

## [0.248.0] - 2026-10-17

### Added

- **Channels**: messaging lines a SaaS team links to talk with its customers —
  **WhatsApp numbers** through an Evolution API server (linked by QR code or
  by a pairing code typed on the phone; needs
  `happones/laravel-evolution-client ^4.0`) and **Telegram bots** (a BotFather
  token; nothing extra). Turn on `kinetix.channels`, publish
  `kinetix-channels-migrations` and mount `<KinetixChannelManager>`, gated by
  the new `channels.manage` ability.
  - **(published)** `<KinetixChannelManager>`: add a line (provider picker,
    name, bot token), see its number or username and status, send a test
    message, restart, unlink, rename and delete; a team's line limit
    (`channels.limit` — a number or a plan's callable) shows as `2 of 3 lines`.
  - **(published)** `<KinetixChannelLinker>`: the QR refreshes itself before
    it expires, with the time left; a pairing code for phones that can't scan
    (the default on a phone); a linked screen once the provider confirms.
    Polls the status while open, and takes broadcasts when
    `channels.broadcast` is on (`channel.updated` on the private
    `kinetix.channels.{team}`).
  - Each line has its own webhook, authenticated by its own secret, and
    Kinetix normalizes what arrives: `ChannelMessageReceived` (the same
    `InboundMessage` for every provider), `ChannelStatusChanged`,
    `ChannelQrUpdated`. Reply with `KinetixChannels::sendText()`.
  - `kinetix:channels:sync` checks linked lines against their provider;
    linking works even when webhooks can't reach the app.
  - `KinetixChannels::extend()` registers another provider (`ChannelDriver`);
    `EvolutionGateway` is the seam to swap the Evolution client.
  - Credentials are encrypted and, like the webhook secret, never sent to the
    browser.

## [0.247.0] - 2026-10-17

### Added

- **(published)** The team switcher shows each team as itself. On the left,
  its **logo** (`team_switcher.logo` — an attribute holding a URL or a path on
  a disk, or a resolver); without one, `logo.default` — a Lucide icon or an
  image URL/path — and then its initials, also when an image fails to load.
  On the right, an **indicator** (`team_switcher.indicator`): a small dot in
  the color of the team's type — a theme color name, any CSS color, an enum's
  `getColor()` or a `colors` map — that an icon can replace (`icon` for every
  team, `icons` per type, `enum_icons` for the enum's `getIcon()`, or an
  `icon_resolver`). With the sidebar collapsed, the dot rides on the logo's
  corner. Both are off by default.
- **(published)** `KinetixTeamAvatar` (a team's mark) and
  `KinetixTeamIndicator` (its dot or icon), used by the switcher and reusable
  elsewhere.
- **(published)** `KinetixTeamSwitcher` `variant`: `button` (the default),
  `sidebar` — a full-width sidebar row that keeps only the team's mark when the
  sidebar collapses to icons — and `header`. Its menu fits the screen and
  scrolls inside with many teams.
- `team_switcher.labels`: the switcher's words (`switch`, `select`, `create`),
  so it can say "account" or "business" where your app does — translation
  keys or plain text. The `create` slot receives the label.
- `team_switcher.redirect_after_create` and
  `KinetixTeams::redirectAfterCreate($team, $default)`: where creating a team
  lands — a route name (given the new team's route key) or a callable array —
  for your app's store action to return.

### Changed

- **(published)** The switcher's trigger is named for screen readers with the
  current team (`Switch team: Acme`), not only the action.

## [0.246.0] - 2026-10-17

### Added

- `MultiSelectFilter::make()->bulkToggleable()`: the same **Select all**
  checkbox (with its `2/5` count and in-between dash) as the form's
  `CheckboxList`, above a table filter's options — over the options a search
  left, when searchable.

### Fixed

- **(published)** A table's Filters panel had no height limit: with many
  filters it opened above its button with the top ones off-screen and out of
  reach. It — and the Columns panel — now fits the space available and
  scrolls inside, 8px clear of the screen's edge.

## [0.245.0] - 2026-10-17

### Added

- `CheckboxList::make()->bulkToggleable()`: a **Select all** checkbox above the
  options, with a count (`2/5`). It checks every option in view or clears them,
  shows a dash (announced as mixed) when only some are checked, and with
  `->searchable()` acts on the options the search left, keeping the rest of
  the selection.
- **(published)** `KinetixCheckbox` takes `indeterminate`.

### Fixed

- **(published)** `KinetixCheckboxList`'s search placeholder, loading and empty
  texts were hard-coded English; they read `checkbox_list_*` in every locale.

## [0.244.1] - 2026-10-17

### Fixed

- **(published)** `KinetixSwitch` was an 18px-tall tap target — every
  `Toggle`, toggle column, the business-hours editor and the announcement
  manager. An invisible `::after` extends it to 32×26px, as on the checkbox.
- **(published)** The checkbox's extended hit area (0.244.0) reached 22×22px,
  not 24: the `::after` hangs off the padding box, 1px inside the border. It
  now reaches 5px out — 24×24px.

## [0.244.0] - 2026-10-17

### Added

- `kinetix.locale.regions` maps a language to the region it formats numbers,
  money and calendars in (`'es' => 'es-MX'`). A bare `es` grouped "12.999" but
  not "1199" in the same column and used Spain's separators. It drives
  `->money()`, numeric columns, table summaries, usage meters and the locale
  pickers get (`KinetixLocale::bcp47()`); translations still come from the
  language.
- `kinetix:doctor` reports Kinetix `user_id` / `team_id` columns whose type
  doesn't match the app's keys — the `char(26)` columns holding numbers that
  key detection before 0.219.15 created for a User/Team using `HasUlids` only
  for a public column — and `php artisan kinetix:fix-key-columns` writes the
  migration that converts them (`--dry-run` lists them). A column holding
  anything but numbers is listed, not touched; PostgreSQL gets its `USING`
  cast.

### Fixed

- **(published)** Tables on a phone: the empty message was centred across
  every column of a table wider than the screen and showed half off it — it
  is pinned to the visible width; the paginator and page size no longer
  overflow the card (they wrap); sortable headers are 24px targets, not 16px;
  checkboxes get a 24px hit area; the page-size select is named.
- **(published)** Searchable selects (`KinetixCombobox`, the timezone picker,
  the phone's country, the address country) were announced as "Show popup",
  in English, instead of by their field label, and could not be reached with
  Tab (`tabindex="-1"` from the primitive). They take their label's name and
  the keyboard; the phone's country selector is named `phone_country_code`.

## [0.243.2] - 2026-10-15

### Fixed

- **(published)** `<KinetixMemberProvisioner>` with no assignable role: **Add
  member** did nothing and said nothing. The button is disabled and the form
  says why (`member_no_assignable_roles`, in every locale) until a role
  arrives.

## [0.243.1] - 2026-10-15

### Fixed

- **(published)** The notifications drawer's close button was named "Cerrar"
  in every language and was a 20px target; it reads `kinetix.close` and is a
  32px button.

## [0.243.0] - 2026-10-15

### Added

- Exporters take the `context(Request $request)` hook importers have: called
  when the export is started, carried in the queue payload and restored on
  the worker before `query()` runs, so an export can be scoped to the team it
  was started from (`$this->context['team_id']`). Both share the
  `CarriesQueueContext` concern. An unscoped `query()` exports every tenant's
  rows — see "Multi-tenancy: scoping an export" in the import/export docs.

## [0.242.0] - 2026-10-15

### Added

- The member activation page receives `team`, the name of the business the
  person is joining, and **(published)** `<KinetixMemberActivation>` says it
  ("You were invited to join Acme Coffee") — a set-password form naming no
  business reads like any phishing page. Forward `team` (and `identifier`)
  from your `Kinetix/MemberActivation` page; see the membership docs.

### Fixed

- **(published)** `KinetixModal` keeps wide content inside the panel: its grid
  column was sized to the content, so the import wizard's review step (a wide
  sample table) spilled past the dialog's edge, buttons included.
- **(published)** The import preview numbers its sample rows by their line in
  the file (2 under a header), as the skipped-rows notice does — the same row
  was "row 3" in the preview and "row 4" in the notice.
- A skipped import row is reported under its column's label ("The Name field
  is required."), not the column's internal name.
- **(published)** Removing a pending member asks to cancel the invitation
  (not to strip a role), its confirm button says **Remove**, and the toast
  says the invitation was cancelled.

## [0.241.0] - 2026-10-15

### Added

- **(published)** `<KinetixTable>` takes `heading-level` (1–6, default 3): a
  page whose content IS the table (a resource index) makes the table's
  heading its one `<h1>`, the title screen readers jump to — those pages had
  none.
- `kinetix:make-resource` scaffolds the index with `:heading-level="1"` and the
  resource's table with `->heading(static::getNavigationLabel())`.

### Fixed

- The billing page scaffold (`kinetix:make-billing`) has a title: an `<h1>`
  with `billing_page_title` / `billing_page_description`, in every locale.

## [0.240.0] - 2026-10-15

### Added

- **(published)** `<KinetixSessions>`, `<KinetixNotificationPreferences>` and
  `<KinetixConnectedAccounts>` take `hide-title`, for a settings page that
  already titles the section — mounted under one, the same heading showed
  twice.

### Fixed

- The billing page answered a 500 for a team with a Stripe id while no Stripe
  secret is configured ("api_key cannot be the empty string"): the payment
  methods, the default one and the invoices are now read only for a real
  customer with a secret, and a failing Stripe read is reported instead of
  taking the page down — the plans still show during an outage.
- **(published)** Billing pills: the trial badge on a plan card no longer
  title-cases its text ("Prueba De 15 Dias"), the trial and status pills and
  the invoice status use `KinetixBadge`'s AA status colors, and an invoice's
  status is translated (`billing_invoice_status_*`) instead of Stripe's raw
  `paid` / `open`.
- **(published)** The generic-trial notice names the plan as the reader knows
  it ("You are trialing the Pro plan"), not its slug: `subscriptionData()`
  adds `trialPlanName` (`trialPlan` stays the slug). The notice is a warning
  `KinetixAlert`.
- **(published)** Product tours on a target taller than the screen (a long
  table): driver.js scrolled the page so the target's top sat under the
  sticky header and parked the message at the bottom of the screen, arrowless,
  over the rows. The tour now highlights the target's top down to what fits
  with its message, so the page doesn't jump and the message points at what
  it describes. A one-step tour no longer shows a disabled **Back**.
- **(published)** Role cards: a role's name shared its line with the Global and
  member-count badges and was cut to its first letter in a three-column
  grid; the name now has its own line and the badges wrap below it.
- Permission labels follow the reader's language: Kinetix's own modules
  (Roles, Members, Settings, Activity log, Users, Webhooks), their abilities
  and the CRUD / access / soft-delete presets every feature uses were fixed
  English strings. Labels are read through the translator when shown, so a
  host's `->label()` / `->group()` can be a translation key or a string its
  JSON lang file translates.
- The report runs and report schedules tables headed their status, progress,
  format and date columns with the attribute in English; they are labelled in
  every locale.
- **(published)** The report launcher's "queued" message no longer says the
  progress is "below" — in the reports center it is on another tab.
- **(published)** Tab strips hide their scrollbar: a classic scrollbar is
  taller than the strip's padding and covered the labels.
- **(published)** The activity log shows an empty value as a dash and a JSON
  value without its escaped slashes, and shortens a long value (the whole one
  is in the line's tooltip).
- Mail templates read a variables list given as bare names
  (`['team', 'count']`) as `{key, label, sample}` rows — the editor showed
  empty rows for it and every preview sample was blank.

## [0.239.0] - 2026-10-15

### Added

- **(published)** Typed date and time input: `->typed('dd/mm/yyyy')` on
  `DatePicker`, `DateTimePicker`, `TimePicker` and `MonthPicker` turns the
  trigger into a masked text input the reader types into — separators
  inserted as they go, the picker on a button to its right. Any order and
  separator (`mm/dd/yyyy`, `yyyy-mm-dd`, `dd.mm.yy`, `dd/mm/yyyy HH:mm`,
  `hh:mm a`, `mm/yyyy`); `->typed()` alone follows the reader's locale order
  and the field's clock. The stored value stays ISO. A date that doesn't
  exist, one outside the bounds, and a half-typed value each get a message
  under the field, and leave the field `null` meanwhile; a format missing a
  part throws where it's written. New components
  `<KinetixMaskedDateInput>` and `<KinetixTypedPickerTrigger>`, and
  `typed` / `input-format` props on the four pickers. New translation keys
  `pick_date_time` and `date_mask_*` in every locale.

### Changed

- **(published)** The date, date-time, time and month pickers pass the
  field's `aria-describedby` / `aria-invalid` to the control their label
  points at; the popover root renders no element, so they were dropped
  before.
- **(published)** `<KinetixDateTimePicker>` takes `min-value` / `max-value`,
  and its calendar honours the date part — the form field passes the bounds
  it already worked out from the rules.

## [0.238.0] - 2026-10-15

### Added

- `impersonation.redirect_to` / `redirect_back` take a callable array too,
  receiving the user the session now belongs to (the target after starting,
  the admin after leaving) and returning the URL — so an app with teams lands
  each one on their own team's pages instead of a fixed `/`.

## [0.237.5] - 2026-10-15

### Fixed

- **(published)** `<KinetixTokenManager>` let a token be created with no scope
  when a scope catalog exists, which the server refuses (as documented): the
  user only got a raw "The abilities field is required." toast. Create waits
  for a scope, and the picker says one is needed.

## [0.237.4] - 2026-10-15

### Fixed

- **(published)** "On this page" (help articles, docs) highlighted the wrong
  section after a click: the page scrolled to the clicked heading, but the
  heading tracker named whatever the scroll passed — and for a last section
  the page can't bring to the top, the one above it. The clicked entry now
  holds until the scroll settles, and at the bottom of the page the last
  section is the current one. The smooth scroll honours reduced motion.

## [0.237.3] - 2026-10-15

### Fixed

- **The language switcher answered 404 to guests when teams are on.** The
  switch endpoint (documented as reachable before login) was only registered
  under `{current_team}`, so the login screen and public pages (docs) called a
  URL that didn't exist. With teams on it is also registered without the team
  segment (`kinetix.locale.switch`).

## [0.237.2] - 2026-10-15

### Fixed

- Docs: an upgrade of Kinetix that changes how pages render kept serving the
  pages cached by the previous version until each file changed; the page
  cache is keyed on the installed Kinetix version too.
- Docs API reference: generated pages could sort before written pages that
  have no `order`; written pages always come first now.

## [0.237.1] - 2026-10-15

### Fixed

- Docs API reference: a request body listed (and its samples sent) the fields
  the server fills in, like `createdAt`; `readOnly` fields are left out of
  requests and `writeOnly` ones out of response examples.

## [0.237.0] - 2026-10-15

### Added

- **Docs: API reference from OpenAPI.** `docs.openapi = ['reference' =>
  'openapi.json']` turns an OpenAPI 3 document (JSON, or YAML with
  `symfony/yaml`) — a Scramble export, or any generator's — into a docs
  section: a landing page (description, base URL, authentication, resources)
  and one page per tag with every operation's parameters, request body
  (nested objects spelled out, `allOf` merged, enums listed), responses with
  example JSON, and a request in curl, PHP and JavaScript, authenticated the
  way the operation says. Deprecated operations are flagged.
  - The pages render like written ones: table of contents, search,
    highlighted samples, `kinetix:docs-check` (which also reports a document
    it can't read).
  - Written pages mix in: an `index.md` replaces the generated landing page, a
    `{tag}.md` replaces that tag's page.
  - A schema that contains itself is named, not opened again; examples come
    from the document, else from each field's type.

## [0.236.2] - 2026-10-15

### Fixed

- **(published)** The docs search opened with focus on the dialog's close
  button, so typing after `/` went nowhere and Enter closed the dialog. Focus
  starts in the search field.
- **(published)** Every Kinetix modal's focus trap now starts on an element
  marked `autofocus` when the panel has one (otherwise the first focusable
  element, as before).

## [0.236.1] - 2026-10-15

### Fixed

- Docs: `{{ name }}` placeholders in front matter (a page's or a section's
  title and description) were shown as written; they're filled per request
  like the body. The values are raw there — the page escapes them.
- **(published)** `<KinetixDocsSearch>`: a long label (Spanish, French…) pushed
  the `/` hint out of the button; it's cut with an ellipsis now.

## [0.236.0] - 2026-10-15

### Added

- **Docs module** (`kinetix.docs`, off by default): technical documentation
  from markdown files in `resources/docs/{locale}/{section}/{page}.md`, served
  at `/docs` by routes Kinetix registers (public by default, not team-scoped;
  prefix, name, middleware and domain configurable).
  - Sections with a landing page (`index.md` names and orders them), pages
    ordered by `order` or an `NN-` file prefix and grouped by `group`.
  - Links between the markdown files (`[Setup](02-configure.md#env)`) become
    page URLs; `{{ name }}` placeholders are filled per request (`app_name`,
    `app_url`, `docs_url`, plus a `docs.placeholders` callable array), escaped.
  - A page missing in the reader's language is served in the fallback one and
    marked; its group takes the translated name.
  - Search over every page's title, headings and text (`/docs/search.json`),
    accents and case ignored, a matching heading as the target.
  - Rendered pages cached under their path and modification time.
  - "Edit this page" (`docs.edit_url`), last updated date, previous / next.
  - `php artisan kinetix:make-docs-page` scaffolds the page and a sample
    section; `php artisan kinetix:docs-check [--strict]` reports links to
    pages or headings that don't exist and untranslated pages, for CI.
  - The root view receives `$kinetixDocs` (title, description, url) for meta
    tags without JavaScript. See [Docs](docs/docs.md).
- **(published)** `<KinetixDocs :docs>` (sections, sidebar, mobile menu, on
  this page, search on `/`, fallback notice), with `<KinetixDocsSearch>`,
  `<KinetixDocsNav>` and `<KinetixPageToc>`; types `KinetixDocsPayload` and
  friends in `types/kinetix.ts`.

### Changed

- **(published)** `<KinetixHelpArticle>` uses the shared `<KinetixPageToc>`;
  the table of contents leaves a heading's `#` permalink out of its name.

## [0.235.1] - 2026-10-15

### Fixed

- **(published)** `BusinessHours` picked times with the browser's native time
  inputs, unlike every other Kinetix field. It uses the Kinetix time picker
  now, each one named for screen readers ("Monday opens at, 09:00 AM"), with
  `->twentyFourHour()` / `->minuteStep()` like `TimePicker`. Its "Add hours" /
  "Apply to all days" row wraps on a phone instead of spilling past it.
- **(published)** The markdown editor (`RichEditor::make()->markdown()`) wore
  the classes of a one-line input, so its text area was squeezed to an input's
  height. It's a fixed-height textarea again (10rem, resizable, scrolling past
  that), with a focus ring on the whole editor.
- **(published)** `<KinetixTimePicker>` takes `aria-label` (the time is read
  after it), and in a narrow slot its clock icon gives its room to the time.

## [0.235.0] - 2026-10-15

### Added

- **Markdown content engine** (`Happones\Kinetix\Markdown`), for the markdown
  an app ships. GitHub-flavored and safe like before (raw HTML stripped, unsafe
  links dropped), plus:
  - callouts from GitHub's alert syntax (`> [!NOTE]`, `[!TIP]`,
    `[!IMPORTANT]`, `[!WARNING]`, `[!CAUTION]`; text after the marker is the
    title), translated in all 7 languages;
  - code blocks with a label and a copy button, highlighted on the server when
    `phiki/phiki` is installed (optional, now in `suggest`; light and dark
    themes at once, `kinetix.markdown.highlight`); adjacent ```` ```lang [Title] ````
    blocks become a tabbed code group (arrow keys, Home/End);
  - Unicode-aware heading ids, the same ones the help TOC builds, an h2/h3
    table of contents, optional `#` permalinks and a plain-text version for
    search;
  - tables that scroll on their own instead of widening a phone.

  `app(MarkdownRenderer::class)->render($markdown, $locale, anchors: true)`
  returns `html`, `toc` and `text`; `FrontMatter::parse()`/`strip()` read the
  flat front matter. A custom `CodeHighlighter` binding swaps the engine. See
  [Markdown Content](docs/markdown.md).
- **(published)** `<KinetixMarkdownContent :html as="article">` displays it:
  typography, callouts, code, tabs and copy buttons. Its colors go through
  Tailwind's theme (`--color-*`), so they work whether the app's tokens are full
  colors or HSL triplets.

### Changed

- **(published)** Help articles render through the new engine and
  `<KinetixHelpArticle>` displays them with `<KinetixMarkdownContent>` (its own
  copy of the typography is gone). Existing articles look the same; callouts,
  highlighted code, code groups and scrollable tables now work in them.

## [0.234.2] - 2026-10-14

### Fixed

- **(published)** More long unbroken values that widened a phone:
  - an infolist entry's label, when it comes from data (a file name in a
    `RepeatableEntry`, say);
  - an activity log change line holding JSON (`gallery: null → [{...}]`).
    Both now wrap.

### Changed

- `npm run audit:mobile` also reports text wider than its own element (one
  long word, even when an ancestor clips it out of sight), and any read a
  specimen makes that the gallery stubs don't answer. The activity log
  specimen had rendered empty because its stub missed the query string.

## [0.234.1] - 2026-10-14

### Fixed

- **(published)** A linked infolist text entry (`TextEntry::url()`) showing a
  long unbroken value, such as a URL, widened the page on a phone. The value
  now wraps; the gallery's infolist specimen carries one so `npm run
  audit:mobile` checks it.
- `KinetixMedia::keep()` labelled a new item with its stored file name (a
  random hash). It keeps the original file name the upload reported, as a
  plain single-line label; url, size and mime still come from the disk.

## [0.234.0] - 2026-10-14

### Security

- **The media library trusted submitted paths.** The form state a
  `MediaLibrary` field submits is client-controlled:
  - `KinetixMedia::sync()` didn't forward the field's directory, so the
    manager accepted any path on the disk: a forged item could pull any file
    (another user's upload, an export) into a spatie collection. A new file is
    now accepted only from the **current user's** upload directory for the
    field (`kinetix.filesystem.scope_uploads_by_user`), and `..` paths never.
  - Standalone mode (no spatie) said to persist the array however you like,
    which stored client-chosen paths, URLs and names as-is.

  **Upgrade:** if your field sets `directory()`, pass it to `sync()`
  (`KinetixMedia::sync($record, 'images', $items, directory: 'products')`),
  otherwise new uploads are dropped. Without a directory the default
  `uploads` applies, as before.

### Added

- `KinetixMedia::keep($items, $current, $directory, $disk)`: the submitted
  items safe to store in your own column when spatie isn't in play. Stored
  items keep their stored data; a new one must be the user's own upload and
  exist, and its url/name/size/mime come from the disk. Order follows the
  submission.

## [0.233.1] - 2026-10-14

### Fixed

- **Several endpoints read the team as their route parameter.** Laravel hands
  a controller its route parameters by position, and under the team prefix
  every Kinetix route gains a leading `{current_team}`. Controllers declaring
  the parameter in their signature got the team instead:
  - editing, deleting or making default a saved view, and editing or deleting
    a comment, answered 404;
  - restoring a dismissal restored the key named after the team;
  - unlinking a connected account looked up the team's slug, and the link
    redirect and callback read the team as the provider;
  - a wizard's status and `complete` endpoints worked on a wizard named after
    the team, so `<KinetixWizard slug=...>` never opened its gate.

  Every controller now reads its route parameters by name. A test fails the
  build if a controller declares one positionally again.

## [0.233.0] - 2026-10-14

### Added

- **A wizard gate can be completed once for the whole team** (`'scope' => 'team'`).
  With `wizards.teams` on, completion was per user and team, so after the
  owner set the team up every other member was still sent to the wizard.
- **A wizard gate can be decided by your data** (`'completed' => [Class::class, 'method']`):
  the gate opens when the information exists, and the self-service
  `complete` endpoint answers 403, so it can't be opened by asking.
  A gate stays a plain route name when it needs neither.
- The gate middleware remembers the page the user was going to (finish with
  `redirect()->intended(...)`), answers a JSON request with a 409
  `{ wizard, url }` instead of a redirect, and passes the team segment to a
  wizard route under `{current_team}`.

## [0.232.0] - 2026-10-14

### Added

- **`kinetix:install` adds the status tokens** (success · warning · info, both
  themes, mapped in `@theme`) to `resources/css/app.css` when it maps none of
  them. Badges, alerts, stat chips, modals and action colors use them, and
  without the mapping Tailwind generates no `bg-success` / `text-warning`:
  those surfaces rendered colorless with no error. Idempotent.
- **`kinetix:doctor` warns when `app.css` maps no status tokens.**

### Fixed

- **`kinetix:doctor` missed middleware appended to a group.** It read each
  route's middleware without expanding groups, so the password middleware
  appended to `web`, as the docs advise, was reported as applied nowhere.

## [0.231.1] - 2026-10-14

### Fixed

- **(published)** **The team switcher couldn't switch against a POST switch
  route**, like the starter kit's `teams.switch`: it visited every switch URL
  with a GET, a 405. It now visits with the verb the route declares, shared as
  `kinetix_teams.switchMethod`.

## [0.231.0] - 2026-10-14

### Added

- **(published)** `<KinetixTeamSwitcher keep-page>` reopens the current page
  for the new team after a switch (`/acme/products/7` → `/beta/products/7`)
  instead of leaving it to the switch route's redirect; also
  `useKinetixTeams().switchTeam(team, { keepPage: true })`. Each team in
  `kinetix_teams` carries its route `key` for it.
- **(published)** `#trigger="{ current }"` and `#create` slots, so a host
  keeps its own trigger (a sidebar menu button) and its own "New team" (a
  modal), and `side` / `align` props to place the menu.

## [0.230.0] - 2026-10-14

### Added

- **`Action::submits('form-id')`** submits a form on the page, so a page
  footer's Save sends the `<KinetixForm>` in the body, with its values, its
  validation and its errors. A page action could only navigate, post without
  data or fire an event. A confirmation runs first.
- **(published)** `<KinetixForm>` takes an `id`, for a button outside it, and
  `hide-submit`, to drop its own submit button when something else submits it.

## [0.229.0] - 2026-10-14

### Added

- **`kinetix.impersonation.protect:writes`** blocks only the requests that
  change something while impersonating (anything but `GET`, `HEAD` and
  `OPTIONS`). The plain middleware blocks the page too, so an admin helping a
  user couldn't even see their plan; on a group like billing, `:writes` keeps
  it viewable and still refuses subscribing, cancelling or changing a card.

## [0.228.1] - 2026-10-14

### Fixed

- **A deleted tag left its pivot rows behind.** Nothing removed a tag's
  `kinetix_taggables` rows, so deleting a tag from anywhere but a migration
  left them pointing at a missing tag. Deleting a tag now takes it off every
  record.
- **A comment deleted outside the comments endpoint kept its replies.** Only
  `CommentManager::delete()` removed them. Any delete now takes the comment's
  whole thread with it, replies of replies included.

## [0.228.0] - 2026-10-14

### Added

- **`KinetixMembership::revoke($provision)`** revokes a provisioned member
  outside the members screen (an admin panel, a console command, a job), the
  same way the `DELETE` endpoint does: the role in the provision's team goes,
  `detach_member` runs and the provision stays as `revoked`. The endpoint now
  calls it. Revoking a revoked member changes nothing.

## [0.227.0] - 2026-10-14

### Changed

- **A team inherits the global settings.** With teams on, `KinetixSettings::get()`
  in a team returns the team's own value, else the global one (stored with no
  team), else the default. A global value was invisible inside every team, so a
  platform-wide setting never applied anywhere. `forget()` in a team brings the
  global value back. Teams stay isolated from each other.
- Saving a settings page in a team stores only the fields that differ from the
  global values, and forgets one set back to its global value, so the team keeps
  following later changes to the platform's values.

### Added

- `KinetixSettings::global()` and `KinetixSettings::forTeam($team)` read and write
  one scope whatever team the request serves (an admin panel, a job, the
  console). `own()` and `inherited()` split a team's values from the global ones
  it inherits.
- `SettingsPage::save()` and `currentValues()` take the scope as an optional
  second argument.

## [0.226.0] - 2026-10-14

### Added

- **`KinetixMail::sendFor($team, $to, $key, $data)`** sends one team's template
  (`null`: the global default) whatever team the request serves. `send()` reads
  the team from the request, so a queued job or a console command always sent
  the global default, never the team's override.
- **`KinetixMail::mailableFor($team, $key, $data)`** returns the rendered
  template as a Mailable, so a notification's `toMail()` can send an editable
  template and still honor the user's channel preferences.
- **`KinetixMail::templateFor($team, $key)`**: the team's enabled template.

### Fixed

- The `KinetixMail` class docblock showed `send()`'s arguments in the wrong
  order.

## [0.225.0] - 2026-10-14

### Added

- **`KinetixWebhooks::fireFor($team, $event, $payload)`** fires to one team's
  endpoints, or the platform's with `null`, whatever team the request serves.
  `fire()` reads the team from the request, so a queued job, a console command
  or a model event with no team in it reached the platform's endpoints instead
  of the customer's. With webhooks not team-scoped, the team is ignored.

## [0.224.11] - 2026-10-14

### Fixed

- **(published)** Moving a kanban card to another column with the arrow keys
  lost focus: the board refocused the card's old node, still leaving its
  column for its transition, so focus fell to the page. Focus now lands on
  the card in its new column, looked up on that board only, so another board
  showing the same record can't take it.

## [0.224.10] - 2026-10-14

### Fixed

- **A `reorderable()` board on an enum-cast status column failed every move**
  with a 500, so each card snapped back. The move compared the card's status
  as a string, which an enum can't be cast to. It now reads it the way the
  board groups cards: backing value, or case name.
- **(published)** Seven translation keys were declared twice in every locale
  (`kanban_keyboard_hint`, `password_change_title`, `password_current`,
  `password_new`, `password_confirm`, `tour_next`, `tour_done`). The second
  declaration always won; the dead first one is gone, so no text changes.

### Tests

- The duplicate-key check now counts aligned entries (`'key'    =>`), which
  it used to skip.

## [0.224.9] - 2026-10-13

### Fixed

- **`Period::scope()` took only a `Builder<Model>`,** so PHPStan rejected a
  host's `Builder<Order>` (Builder's model type is invariant). It now takes
  and returns a builder of any model.

### Tests

- PHPStan now also analyses `tests/Types`: host-shaped calls into the public
  API with a concrete model's query, so a signature that rejects them fails
  here instead of in the host's analysis.

## [0.224.8] - 2026-10-13

Re-publish the components (`--force`) **(published)**.

### Fixed

- **An infolist container's `columns()` laid nothing out.** Every entry
  defaulted to the full row, so `Tab::make('Profile')->columns(2)` (the
  recipe in the docs) or `Section::make()->columns(['md' => 3])` drew one
  column. In a container narrower than 12 columns an entry without
  `columnSpan()` now takes one cell; the 12-column grid keeps the full row
  for an unspanned entry, as before.
- **A pie chart drew its center label on top of its slices.** Only a
  doughnut has a hole to hold it; a full pie now shows none.
- **A masonry widget grid made the browser report a ResizeObserver loop,**
  and re-created an observer per widget on every render. One observer now
  watches every widget, and measured heights apply on the next frame, so a
  re-pack never resizes widgets inside the observer's own callback.

## [0.224.7] - 2026-10-13

### Fixed

- **An untouched toggle or checkbox submitted `null`, and a plain `boolean`
  rule rejected it** ("must be true or false") although the user left it off,
  as drawn. An on/off control now opens off: it submits `false` unless its
  `default()` or the record says otherwise. A hidden attribute behind a toggle
  still never reaches the browser, and off submitted back still keeps its
  stored value.

### Documentation

- **Live validation needs JSON errors for JSON requests.** An app that narrows
  `shouldRenderJsonWhen` (to `api/*`, say) turns Precognition's `422` into a
  redirect, and no live error ever shows. The Forms guide now says to keep
  `$request->expectsJson()` in it.

## [0.224.6] - 2026-10-13

### Fixed

- **Mail templates and scheduled reports went out as bare HTML,** with none of
  the app's mail header, footer or theme. Both are now sent inside the app's
  markdown mail layout (`<x-mail::message>`), so they look like every other
  email it sends. `kinetix.mail.layout` (`KINETIX_MAIL_LAYOUT`) = `false` keeps
  the bare HTML. A scheduled report's subject is escaped in its note.

## [0.224.5] - 2026-10-13

Re-publish the components (`--force`) **(published)**.

### Fixed

- **A toggle's label, and a calendar picker's label, named nothing.** The
  switch had no id, and the date, date-time, time, month, week, year and date
  range pickers' triggers carried the popover's generated id, so clicking the
  label did nothing and screen readers announced the control without its name.
  The switch and every picker trigger now take the field's id; the pickers
  accept an `id` prop when used on their own.

## [0.224.4] - 2026-10-13

Re-publish the components (`--force`).

### Fixed

- **A form rendered without `fill()` opened with every field empty,** its
  `default()`s ignored — a create form, a toolbar action's modal. It now opens
  with them; a form built on a record (an action's form on its row) takes the
  defaults, never the record's values.
- **`prefix()` and `suffix()` were never drawn** on a text input: they now sit
  joined to its edges (`$` … `MXN`). **(published)**

## [0.224.3] - 2026-10-13

### Fixed

- **Types that refused valid code under PHPStan:** `recordActions()`,
  `toolbarActions()`, `headerActions()` and `footerActions()` declare the
  `ActionGroup`s they accept; `Table::paginate()`/`scopedBy()` take a
  `Builder` of any model (`Builder<Post>`); `Select`/`SelectColumn` options may
  have integer keys; `RouteFormAction::submitTo()` takes a closure typed for
  your model.

## [0.224.2] - 2026-10-13

Re-publish the components (`--force`).

### Fixed

- **A form's label pointed at nothing for number, slug, phone, tags, PIN,
  slider and native date-range fields:** the field's id never reached the
  control, so clicking the label focused nothing and screen readers didn't
  name the input. The control now carries it (a PIN its first cell, a date
  range its first date). **(published)**

## [0.224.1] - 2026-10-13

### Fixed

- **Pages lost Kinetix's props in a process that flushes Inertia's shared
  data between requests** — a Pest browser-test server does before every
  request, a long-lived worker that resets state may. The props were shared
  once at boot, so permission-gated menus vanished, the route prefix fell back
  to `_kinetix`, and notifications, tours and billing state went missing. A
  middleware on the `web` group shares again any that are missing; one the app
  replaced is left to the existing override warning.

## [0.224.0] - 2026-10-13

### Added

- **`Table::fromResource(PostResource::collection($posts))`** renders a list
  your controller fetched and shaped: no query for the rows, each presented
  through its own resource, the collection's paginator driving the pager.
  `$table->applyTo($query)` applies the user's search, sort and filters to
  your query, and `$table->paginate($query)` pages it with the table's size,
  page parameter and mode. Kinetix's write endpoints (inline edits, reorder,
  server-side bulk and row form actions, record modals) need
  `->scopedBy($query)` to bound the records they touch; without it the table
  throws when it renders instead of letting them reach any record. Summaries
  and stat cards aren't computed for such a table.

## [0.223.0] - 2026-10-13

Dedicated inputs for the rules that call for one. Re-publish the components
and the translations (`--force`).

### Added

- **A password field shows its policy as a checklist.** Any `->password()`
  field has a show/hide toggle; with a `Password` rule
  (`Password::min(10)->mixedCase()->numbers()`), each part ticks off as the
  user types (met / not met for screen readers) next to a strength meter, and
  `uncompromised()` is listed as checked on save. **(published)**
- **`JsonInput`:** a JSON editor that says where the JSON breaks (line and
  column, the same in every browser) and formats it on demand. `->decoded()`
  saves the array, for an `array`-cast column. **(published)**
- **`TimezoneSelect`:** every IANA zone, searchable, labelled and ordered by
  its UTC offset.
- **`KeyValue::keys(['title', 'color'])`** (or the `array:title,color` rule):
  one labelled input per key, with no rows to add or remove. **(published)**
- **Codes look like codes:** a field with an `ip`, `mac_address`, `uuid`,
  `ulid` or `hex_color` rule is shown in a monospace font, with a tick once
  well formed. **(published)**
- **Date pickers respect `after`/`before`/`date_equals`,** another field's
  value included (`before:ends_on`). **(published)**
- **Files are checked before they upload:** types, size and dimensions from
  the field's rules. A refused file is named with the reason, the rest of the
  pick still uploads, and the picker offers only the accepted types.
  **(published)**
- **TagsInput says a tag is already there** (and points at it) instead of
  dropping the repeat silently; `distinct:ignore_case` matches regardless of
  case, and a `max:` on the list stops it once full. **(published)**
- Fields from a FormRequest use them: `json` a `JsonInput`, `timezone` a
  `TimezoneSelect`, `array:a,b` a `KeyValue` with those keys, and a list's
  `name.*` `distinct` rule reaches the list.

### Fixed

- **A calendar `DatePicker` ignored `minValue()`/`maxValue()`:** the bounds
  never reached the picker. **(published)**
- KeyValue's remove-row button had no accessible name, and an upload's error
  wasn't announced.

## [0.222.0] - 2026-10-13

Forms tell the user what a value needs before the server does. Re-publish the
components and the translations (`--force`).

### Added

- **Fields show what their validation rules ask for.** Each field now carries
  its rules in a form the browser reads (`constraints`, from the new
  `Forms\FieldConstraints`). The form uses them to:
  - write hints under the field, in the 7 languages: lengths, ranges, steps
    and decimals, digits, character sets and case, prefixes and suffixes,
    excluded values, formats (with an example), dates (fixed, relative or
    another field's), comparisons with other fields, a password policy's
    parts, and a file's types, size and dimensions;
  - count characters against a capped length (`12/20`), announced only near
    the limit, never cutting pasted text;
  - check the value when the user leaves the field, then live while they fix
    it, the message being the requirement the value misses (a server or
    Precognition error wins, an empty value is the server's);
  - say "Matches" when a confirmation equals its field;
  - open the right keyboard, turn off autocorrect on codes, and apply
    `lowercase`/`uppercase` as the user types.
  **(published)**
- **Conditional rules become live conditions:** `required_if`,
  `required_unless`, `required_with` and `required_without` (one field) make a
  field required as the form changes; `exclude_if`, `exclude_unless` and
  `prohibited_if` hide it. A condition the field sets itself wins.
- A form built from a FormRequest carries the request's rules (all but
  `unique`, `exists`, closures and custom rules), and its confirmation field
  checks `same:` its field.

## [0.221.0] - 2026-10-13

For apps that already work with Laravel's own pieces (API resources,
controllers, FormRequests, policies). Re-publish the components (`--force`) to
pick up the frontend part.

### Added

- **`Table::apiResource(PostResource::class)`** presents each row through a
  Laravel API resource. Columns read the array it returns, resolved as a JSON
  response would resolve it: nested resources through their own `toArray()`,
  `whenLoaded()`/`when()` dropped when they don't apply, dates and enums kept as
  objects. A key the resource doesn't return is an empty cell, never the
  model's own attribute. The table still queries, searches, sorts and
  paginates the model, and actions, gates and endpoints still get the model. A
  closure can build the resource (`fn (Post $post) => new PostResource($post, …)`).
- **`RouteFormAction`** opens a modal form and submits it to your own route
  (`->submitTo(fn (Post $post) => route('posts.update', $post), 'put')`): your
  FormRequest validates, its errors show in the modal, and your controller,
  policies and events run. On a row the form is fetched through the signed
  form endpoint and filled from the record. `->precognitive()` validates each
  field live against that route with Laravel Precognition. **(published)**
- **Fields from a FormRequest:** `RouteFormAction::modalForm()` also takes the
  FormRequest itself, and `Form::fromRequest(StorePostRequest::class, $record)`
  builds a form whose fields its rules decide (`boolean` a toggle, `in:`/enum a
  select, `date` a date picker, `numeric` a number field, `email`/`url`/
  password a text input of that kind, `file`/`image` an upload, a long `max:`
  a textarea, `confirmed` a confirmation field; `required`, lengths and
  `attributes()` labels carry over).
  `kinetix:make-form PostForm --from-request=…` writes that guess as a Form
  class to edit.

## [0.220.1] - 2026-10-13

### Fixed

- **Cookie consent:** the bar no longer covers the page. Its full-width strip
  let no click through, even beside the card, and while it showed it sat over
  the bottom of the page — a form's last button ("Delete team") could not be
  reached until the visitor chose. The strip now passes clicks to the page and
  only the card takes them, and the bar's height is reserved as padding on
  `<body>` (top or bottom, by its position) while it shows, so the page can be
  scrolled clear of it. **(published)** `KinetixCookieConsent.vue`.
- **Tests:** the subdomain tenancy tests compare a generated URL's host and path,
  not its port, which follows the test server's (`:8000` under
  `testbench package:test`). CI failed on them.

## [0.220.0] - 2026-10-13

### Added

- **Teams:** `kinetix.tenancy.domain` (`KINETIX_TENANCY_DOMAIN`) serves each
  team on its own subdomain (`acme.example.com`). Every team-scoped route
  registers on `{current_team}.{domain}` (billing on `{team}.{domain}`) instead
  of under a `{current_team}/` path prefix; the parameter keeps its name, so
  `route()`, team resolution and the permission team middleware are unchanged.
  `KinetixTeams::domain()`, `inHost()`, `routePrefix()` and `routes()` let a
  host register its own team routes the same way. `kinetix_config` gains
  `team_in_host`, and its `route_prefix` drops the team segment in this mode.
  Path tenancy (the default) is unchanged.
- **Teams (client):** `useKinetixTeams().teamUrl()` leaves paths unchanged when
  the team rides in the host, and `switchTeam()` loads a team on another origin
  outright instead of an Inertia visit, which cannot follow it.
  **(published)** `composables/useKinetixTeams.ts`, `types/kinetix.ts`.

## [0.219.18] - 2026-10-13

### Added

- **Tokens:** `kinetix.tokens.default_scopes` / `KinetixTokens::defaultScopes()`
  name the scopes a new token starts with ticked in `<KinetixTokenManager>`
  (typically the read-only ones). The token list endpoint returns them as
  `defaultScopes`; keys outside the scope catalog are ignored.
  **(published)** `KinetixTokenManager.vue`, `useKinetixTokens.ts`.

### Fixed

- **Tables (accessibility):** a toggle cell (`ToggleColumn`) is built on
  `KinetixSwitch`, so it is announced as a switch named after its column, with
  its on/off state. It was a bare `<button>` with no role, label or state.
  **(published)** `Table/cells/ToggleInputCell.vue`.

## [0.219.17] - 2026-10-12

### Fixed

- **Markdown:** `SafeMarkdown` (announcements, help articles) drops the code
  inside an inline `<script>` or `<style>` along with the tags. Stripping raw
  HTML removed the tags only, so the script itself showed up as text in the
  banner. A script written as code (`` `<script>` ``) is kept.
- **Markdown:** an unsafe link (`javascript:`, `data:`, …) renders as its text
  instead of an `<a>` without an `href`, which still looked and focused like a
  link that led nowhere.

## [0.219.16] - 2026-10-12

### Fixed

- **Tables:** a stat card counting or summing over no rows shows `0` instead of
  rendering blank. A conditional count is a `SUM(CASE …)`, and SQL's `SUM()` of
  an empty set is `NULL`, so a card like "Paused" on an empty table had no
  value at all. `min`, `max` and `avg` keep their `NULL`: there is nothing to
  show.

## [0.219.15] - 2026-10-12

### Fixed

- **Migrations:** `kinetix.key_types` `auto` detection reads the host model's
  primary key instead of its traits. A User or Team that uses `HasUlids` /
  `HasUuids` only for a secondary column — a public `ulid` next to an
  auto-increment id, `uniqueIds()` returning `['ulid']` — was taken for a
  ULID/UUID-keyed model, and every `user_id` / `team_id` Kinetix created for it
  was a `char(26)` holding a number. It is now `unsignedBigInteger`, like the
  key it points at. A model that cannot be built without arguments is still
  judged by its traits. Apps that already migrated with the wrong type need an
  `ALTER` migration of their own to convert the columns.
- **Billing:** the `billable_id` of `kinetix_usage` and `kinetix_credits`
  follows `kinetix.key_types.morph` like every other host morph, instead of
  always being `unsignedBigInteger` — a UUID/ULID-keyed team or user could not
  record usage or credits **(published)**.

## [0.219.14] - 2026-10-12

### Fixed

- **Billing:** a new subscription is charged right away, off-session
  (Cashier's `allowPaymentFailures()`). With Cashier's default
  (`default_incomplete`) Stripe left the first payment for the customer to
  confirm and asked for 3-D Secure again on a card the billing page had just
  authenticated, sending every such payer to Stripe. It now comes back `active`
  with its invoice paid; only a charge Stripe still wants confirmed goes to
  Cashier's confirmation page, as before.
- **Billing:** the billing page reads a subscription left `incomplete` from
  Stripe (`BillingManager::refreshIncompleteSubscription()`). A payment
  confirmed on Cashier's page reaches the app through Stripe's webhook, and
  until it arrived — or where the webhook is not set up — the team that paid
  kept its old plan. Only an `incomplete` subscription is read, and only with a
  Stripe secret; a failure is reported and the page renders as it was.

## [0.219.13] - 2026-10-12

### Fixed

- **Billing:** the billing page makes the billable a Stripe customer again
  before issuing the SetupIntent, when it is not one yet (reverting that part of
  0.219.5). A card confirmed on a customerless intent was authenticated for
  nobody, so a 3-D Secure card asked for confirmation again on the
  subscription's first charge and the payer was sent off to Stripe. Without a
  Stripe secret the page still makes neither.
- **Billing:** `HasPlan::currentPlan()` takes the plan only from a subscription
  the billable really holds (Cashier's `valid()`: active, on trial or in its
  grace period). Cashier saves a subscription whose first payment needs
  confirming as `incomplete`, already on the new price, which handed the plan
  over to a payer who left the confirmation page. A subscription record
  without `valid()` is taken as valid, as before.
- **Billing:** subscribing again cancels the subscription left `incomplete` by
  an abandoned confirmation, instead of creating a second one next to it.

## [0.219.12] - 2026-10-12

### Fixed

- **Billing:** a payment Stripe wants confirmed (3-D Secure) now opens Cashier's
  confirmation page as a full page from an Inertia visit. The controller
  redirected to it, the XHR followed the redirect, and Inertia showed the Blade
  page in its error dialog — an iframe with a `null` origin, where the page's
  Vue never rendered and Stripe.js refused every request, so the payment could
  not be confirmed. It now answers with `Inertia::location()`; a plain request
  still gets the redirect. The billing actions return a Symfony `Response`
  instead of a `RedirectResponse`.

## [0.219.11] - 2026-10-11

### Fixed

- **Tables:** the create form a table ships for its record modals is now
  reactive through the resource, like the forms the record modal endpoint
  resolves. Before, a `live()` field in the create modal never recomputed, so
  `options(fn (Get $get) => …)` and `afterStateUpdated()` stayed frozen at the
  first render; the edit modal was not affected.

## [0.219.10] - 2026-10-11

### Added

- **Reports Center:** `ReportFrequency::getLabel()`, and the schedules list
  shows the cadence in the visitor's language instead of the stored value
  (`weekly`). New `kinetix.report_frequency_*` keys. **(published)** —
  `lang/*/kinetix.php`.
- **Teams:** `KinetixTeams::userBelongsTo($user, $teamKey)`, a membership check
  through the configured teams relation for a team taken from a record rather
  than the URL.

### Fixed

- **Reports Center:** the download link a "report ready" notification carries
  works after switching teams. The link has no team segment, so the run was
  looked up in whatever team the reader was on and 404'd; it is now found by id
  and held to its own team, which the reader must belong to.
- **Reports Center:** the runs list reads the progress as a percentage (`40%`)
  and the format as a label (`XLSX`).
- **Tables:** a table with no heading, search, saved views, actions, filters or
  column toggle no longer renders an empty band above its rows.
  **(published)** — `Table/KinetixTableToolbar.vue`.

## [0.219.9] - 2026-10-11

### Added

- **Widgets:** a chart dataset takes `color` as a status name (`success` ·
  `danger` · `warning` · `info` · `primary` · `gray`) and is drawn in the
  theme's status color, so a "failed" series reads red whatever palette slot
  it lands in (a second series used to come out green). New
  `kinetixChartStatusColor()`. **(published)** — `KinetixChartWidget.vue`,
  `composables/useKinetixChartPalette.ts`, `types/kinetix.ts`.

### Fixed

- **Onboarding:** on a phone a checklist step's buttons take their own row
  under the text; beside it they squeezed the title and description to a
  word per line and overlapped them. **(published)** —
  `Onboarding/OnboardingChecklistCard.vue`.
- **Widgets:** the table widget's empty text is translated
  (`kinetix.no_records_found`); it was a hardcoded "No records found.".
  **(published)** — `KinetixTableWidget.vue`.

## [0.219.8] - 2026-10-11

### Fixed

- **Billing:** the toasts added in 0.219.6 called `Inertia::flash()`, which
  inertia-laravel only has from 2.0.16; on an older 2.0 every billing action
  threw (and the prefer-lowest CI failed). There the toast goes to the
  session instead, as `KinetixFlash` already does.
  `KinetixFlash::inertiaFlashKey()` is public.
- **Tokens:** with the new `kinetix.tokens.team_column` set, the token list
  shows the current team's tokens plus the teamless ones minted before the
  column existed, a new token is stamped with the current team, and a token
  can only be revoked from its own team. The list showed every team's tokens
  and let them be revoked from any of them.
- **Health:** `KinetixHealthStatus` says no checks have run yet instead of
  showing an empty card before the scheduled `health:check` first runs.
  **(published)** — `KinetixHealthStatus.vue`.

## [0.219.7] - 2026-10-11

### Fixed

- **Permissions:** the super-admin role holds no permission rows yet passes
  every check, so the roles overview showed it with "—" in every module and
  offered to edit or delete it. Roles now carry `isSuperAdmin` (`RoleData`);
  the overview shows the role with every module granted ("All modules") and
  without edit or delete. **(published)** — `KinetixRolesOverview.vue`,
  `KinetixRoleMatrix.vue`, `types/kinetix.ts`.
- **Permissions:** a role's member count agrees with its number ("1 member",
  was "1 members") wherever roles are listed. **(published)** —
  `KinetixRolesOverview.vue`, `KinetixRoleMatrix.vue`, `KinetixRoleManager.vue`.

### Added

- **Members:** `KinetixMemberList` takes `title` and `emptyText`, so an app
  whose people already show in a members list of its own can name the
  provisioning list for what it holds ("Invitations"). **(published)** —
  `KinetixMemberList.vue`.

## [0.219.6] - 2026-10-11

### Fixed

- **Billing:** every billing action now answers with a toast (the starter
  kits' `toast` flash). The outcome went to `session('status')` and
  `errors.message`, which no page rendered, so a plan change, a declined card
  or a failure said nothing. A refusal the customer can act on says why (new
  `BillingActionException`, translated); a declined card shows Stripe's
  message; any other failure is reported and answered with a generic message
  instead of its internals. A payment Stripe wants confirmed (3-D Secure)
  goes to Cashier's confirmation page.
- **Billing:** the page's `subscription` prop is null without a subscription
  or trial; the all-null record drew a blank status pill on every free team.
  The subscription card names the plan instead (new `currentPlanName` prop)
  and shows Stripe's status in words (`past_due` → "Past due"), with dates in
  the app's locale. **(published)** — `KinetixSubscriptionStatus.vue`.
- **Billing:** the "no payment method required" trial notice showed whenever
  generic trials were on, even with no plan to trial or the trial used. New
  `trialAvailable` prop (`BillingManager::genericTrialAvailable()`); the
  generated page uses it.
- **Billing:** cancelling, switching to a free plan and removing a card ask
  first. The trash button has a label and the card tiles are keyboard
  selectable radios. **(published)** — `KinetixSubscriptionStatus.vue`,
  `KinetixPlanCard.vue`, `KinetixPaymentMethods.vue`.
- **Billing:** without a publishable key or SetupIntent the new-card panel
  says card payments are not set up, instead of an empty field and a dead
  button; a card error shows under the field (it was only emitted), and the
  Stripe field speaks the app's locale. **(published)** —
  `KinetixPaymentMethods.vue`, `composables/useKinetixStripe.ts`.
- **Billing:** a plan card keeps the cents of its price (`Math.floor()` showed
  14.99 as 14), names its featured badge ("Popular", it was a bare ★), calls
  a cheaper plan "Switch plan" rather than "Upgrade", and lines its price up
  with the other cards. **(published)** — `KinetixPlanCard.vue`,
  `KinetixPricingTable.vue`.
- **Billing:** a usage meter without a limit says "Unlimited" instead of
  drawing an empty bar. **(published)** — `KinetixUsageMeters.vue`.
- **i18n:** a plan's description and highlighted features go through the
  translator, like the derived labels in 0.219.5; plan names stay as written.

## [0.219.5] - 2026-10-10

### Fixed

- **i18n:** a label Kinetix derives from a name (a column, filter, field,
  entry, group, export or import column without `->label()`, a relation
  manager without `$title`) and a resource's derived navigation label and
  breadcrumb now go through the translator. They stayed in English in every
  locale even when the app's JSON catalog had the key; the headline form
  ("User Agent") is tried first, then sentence case ("User agent"). An
  explicit `$navigationLabel` is translated too. New `Support\AutoLabel`.
- **Billing:** opening the billing page no longer makes the team a Stripe
  customer. `BillingManager::setupIntent()` creates the SetupIntent without a
  customer (one is created when a card is actually added), and returns null
  without a Stripe secret, where the page answered a 500 ("api_key cannot be
  the empty string"). New `BillingManager::stripeConfigured()`.

## [0.219.4] - 2026-10-10

### Fixed

- **Widgets:** a line, area or bar chart no longer labels every point on its x
  axis. A 30-day series wrapped each date onto two lines and a phone drew
  them on top of each other; the labels are now thinned to what the chart's
  width holds (measured with a ResizeObserver, every point while they fit).
  New `useKinetixChartTicks` composable (`kinetixChartTickValues()`,
  `useKinetixChartWidth()`). **(published)** —
  `widgets/UnovisChartCanvas.vue`, `composables/useKinetixChartTicks.ts`.

## [0.219.3] - 2026-10-10

### Fixed

- **Forms:** `Textarea::rows()` sets the field's height again. The textarea
  sizes itself to its content (`field-sizing-content`, as in shadcn v4), which
  makes the browser ignore the `rows` attribute, so a field asked for eight
  rows opened at two. The rows are now a minimum height, and longer content
  still grows the field. **(published)** — `Form/fields/TextareaField.vue`.

## [0.219.2] - 2026-10-10

### Fixed

- **Tables:** a sortable column header now has the same uppercase, spaced
  label as the others. Its label sits in a `<button>`, and Tailwind's preflight
  resets `text-transform` on buttons, so sortable headers read in mixed case
  next to uppercase ones. **(published)** — `Table/KinetixTableHead.vue`.
- **Actions:** `DeleteAction`'s confirmation names what it does: the heading
  is `kinetix.confirm_delete` ("Delete?") and the button `kinetix.delete`,
  instead of a bare "Are you sure?" answered by "Confirm". No default
  description, since whether a delete can be undone depends on the model (soft
  deletes); `modalHeading()` / `modalDescription()` still override both.

## [0.219.1] - 2026-10-10

### Fixed

- An `overlay` plan lock over content shorter than itself no longer spills
  out of it: the lock was absolutely placed, so two short locked panels in a
  row overlapped and the second one's padlock covered the first one's upgrade
  button, which could not be clicked. The lock and the content now share one
  grid cell, so the panel grows to fit the lock. **(published)** —
  `KinetixPlanLock.vue`.

## [0.219.0] - 2026-10-10

Record modals get a configurable width and stop cutting their fields at the
edges. Re-publish the components (`--force`) to pick both up.

### Added

- **`recordModals(..., width: '3xl')`** sizes the create/edit record modal: a
  Tailwind max-width step from `sm` to `7xl` (`2xl` stays the default, an
  unknown step throws). The view modal takes it when it is wider than its
  `3xl`. **(published)** — `KinetixTable.vue` and the `KinetixRecordModals`
  type.

### Fixed

- A modal with `scrollBody` (every record and form-action modal) no longer
  cuts the fields at its edges: the scroll viewport clipped their borders and
  3px focus rings, so the first input lost its ring and the side borders read
  as cut off. The viewport has a 1-unit inset, given back by negative margins,
  so the fields still line up with the header. **(published)** —
  `primitives/KinetixModal.vue`.

## [0.218.1] - 2026-10-09

### Fixed

- **Code style:** the float formatting `FieldCondition` gained in 0.218.0 was
  a `match` that Pint re-aligned on every run, so `pint --test` never passed.
  It's plain `if` statements now, with the same output.

## [0.218.0] - 2026-10-09

The rest of the review of 0.207.1–0.216.0: server-side actions, forms and
notification preferences. Re-publish the components and the translations
(`--force`) to pick up the frontend fixes, and the notification-preferences
migrations
(`--tag=kinetix-notification-preferences-migrations`) for the new `000040`.

### Added

- **`#[Unsealed]`** (`Happones\Kinetix\Actions\Unsealed`) on a property of a
  `BulkAction` or `FormAction` subclass keeps it on the table: the endpoint's
  instance keeps its fresh value. For a value the action fills in itself while
  it renders (a memoized form, a cache).
- **`KinetixNotificationPreferences::deliverOn($type, $channels)`** declares
  the channels a type is sent on; its row in the matrix shows only those
  switches, and the endpoint refuses the others.

### Changed

- **A personal-data (GDPR) export's notification is always delivered.** It
  answers the user's own request and is the only way to reach the file, yet a
  user who had switched `kinetix.data-exports` off got nothing.
  `KinetixNotificationPreferences::DATA_EXPORTS` is deprecated, and
  `kinetix:doctor` warns while it's registered.
- **The recompute and Spotlight rate limits count on their own**
  (`throttle:120,1,kinetix-recompute`, `throttle:60,1,kinetix-spotlight`).
  Without a prefix they shared one counter per user with every plain
  `throttle:N,M` route, so live-form typing could make the host's own limited
  routes (Fortify's verification resend) answer 429, and the host's traffic
  used up Kinetix's. A third segment in the config names the counter yourself.
- **Migration `000039` only adds the type column; the new `000040` moves the
  unique key** onto key + type, under a short name, adding the new key before
  dropping the old one. The generated name, with a MySQL table prefix, ran
  past 64 characters; the old key was dropped first, so the failure left the
  table with no unique key, and a re-run returned early. `000040` also repairs
  a table left that way, and `kinetix:doctor` warns while the key is missing.
  **(published)**

### Fixed

- **A gated bulk action refused rows selected on another page.** The
  selection outlives a page change, but each page's descriptor only vouched
  for its own rows, so the whole batch got a 403. The selection now sends the
  descriptors of the pages its rows were picked on, and each one minted for
  the same user, table and action adds the rows it allowed. **(published)**
- **A closure set over one the action builds itself was dropped silently.**
  Two closures always compared as the same setting, so the endpoint ran the
  class's default. Closures now compare by where they were written and what
  they captured: one set from the table throws when the table renders, like
  any closure set by a setter.
- **An action whose constructor builds closures (in an array, or an object
  holding one) threw on every render,** with nothing set fluently. Settings now
  compare member by member, and a closure the class builds itself matches the
  fresh instance's.
- **An unsaved model set on an action made every run a 404.** It throws when
  the table renders instead, naming the property.
- **Empty-state actions skipped the record-less judgement and weren't
  sealed.** An action denied in the toolbar still showed there, and a
  `FormAction` there did nothing. They're judged and sealed like the
  toolbar's.
- **A toolbar gate written `fn ($record) => $record->…` was reported on every
  render.** Using the missing record (an `Error`, or a warning raised as an
  `ErrorException`) is expected without a row and hides the action quietly;
  any other exception the gate throws is still reported.
- **A recompute superseded by a newer change, or one that failed, lost its
  fields.** The next request named only the new field, so the first one's
  `afterStateUpdated` never ran for the value the user ended up with (a
  currency that didn't follow the country). Those fields now go with the next
  request. **(published)**
- **A wizard step with a Repeater whose items have a required field never let
  the user go on.** The step guard looked for the item's fields among the
  form's own values. It now checks an item list by its own `required()` and
  `minItems()`, and leaves its items to the submit. **(published)**
- **The browser and the server disagreed on some field conditions,** so a
  field shown in the browser could be dropped or required on save. Lists with
  numeric-looking members (`['1', '1.0']`) now compare as text on the server;
  only ASCII whitespace is blank in the browser, as on the server; an object
  keyed `0..n-1` is a list in the browser, as the server decodes it; an
  expected map counts as the list of its values on both sides; and the server
  writes a float as the browser does (`1e+21`, `-0` as `0`, every digit of
  `0.30000000000000004`). The shared fixture covers each case.
  **(published)**
- **The notification matrix showed an Email switch for Kinetix's own types,**
  which only go out in-app and by broadcast; it did nothing either way. Their
  rows show a dash there now. **(published)**
- **`kinetix:doctor` kept the findings of an earlier run** in the same
  process (tests, a long-lived worker).

## [0.217.0] - 2026-10-09

The ordering and drag fixes from the review of 0.207.1–0.216.0. Re-publish the
components (`--force`) to pick up the frontend fixes.

### Changed

- **Only rows whose position changes are written and write-checked**
  (`Support\ManualOrder`, table reorder and kanban order). Every row listed in
  a drag had to pass the write check, so one locked row on the page, or one
  locked card in a column, refused every drop near it.
- **A row off screen sharing a position with a dragged one keeps it.** Such a
  tie used to number the whole list, which for a table over `whereIn()` /
  `whereHas()` (a scope the write descriptor can't capture) wrote every row of
  the model, other groups included, and could fail with a 403 or the
  `reorder_max` cap. The tie now orders by key, as everywhere else. A list
  whose dragged rows hold no usable positions is still numbered once; declare
  `writeScope()` for such a table so that numbering stays inside it.

### Fixed

- **A kanban card dropped into another column rewrote that column.** It
  brought the position it held in its old column, which usually collided with
  one in the new column, so the whole column was renumbered: cards a narrower
  board hides were written, or the drop failed with a 403. It now takes a free
  position between its new neighbours (a drop between 10 and 30 lands on 20),
  else the one after the column's last, and the cards around it don't move.
- **A refused table reorder put the rows back in the page-load order,** not
  the last saved one, after an earlier drag had succeeded; a cancelled drag
  did the same. Both now go back to the last saved order
  (`useKinetixListReorder` tracks it; `onCommit` may resolve `false` for a
  refusal, and `commit()` saves a keyboard move). **(published)**
- **A tap on a table or media grip saved the unchanged order** (a POST, or a
  dirty media field). A drop where the drag started saves nothing.
  **(published)**
- **Concurrent reorders could be lost.** The positions were read before the
  transaction, so a reorder racing another one compared against stale values
  and skipped its writes. Table and kanban rows are now read inside the
  transaction, locked (`lockForUpdate()`).
- **A second finger steered and ended a touch drag** (row, tile, card, event)
  **or a calendar resize.** Only the pointer that started the gesture counts
  now. **(published)**
- **A jitter on a resize grip cut an event short.** The grip of an event that
  ends past the visible hours sits at the grid's edge, and the slightest move
  rewrote the end to that edge. The grip now ignores movement under half a
  step. **(published)**
- **A timed event starting at midnight, resized to the next midnight, became
  an all-day event spanning two days.** It now stops at 23:45.
  **(published)**
- **An all-day event moved across a daylight-saving change turned into a
  timed one** (it ended at 23:00). The move shifts the end on the calendar's
  wall clock, like the start; the calendar's timezone is sealed in the move
  descriptor (older descriptors fall back to the default timezone).

## [0.216.1] - 2026-10-09

The urgent fixes from a review of 0.207.1–0.216.0: three authorization gaps
in server-side actions, two in forms, preferences lost after the 0.212
migration, and a touch drag that broke the next tap. Re-publish the components
(`--force`) to pick up the frontend fix.

### Security

- **A bulk action's closure that could take a record wasn't re-checked per
  record.** Only a `visible()`/`hidden()` closure with a *required* record
  parameter sealed the rows it allowed. `fn (?Post $record)`,
  `fn ($record = null)` and every `authorize()` closure passed the record-less
  pass with `null`, so a hand-made request ran the action on rows the closure
  refuses. Each of them now limits the action to the rows it allowed on the
  page shown. An `authorize()` closure typed for a record is deferred to the
  per-record pass, like a visibility closure, instead of failing record-less.
- **An ability with an explicit subject dropped the per-record write check
  (since 0.207.1).** `->authorize('deleteAny', Post::class)` on a `BulkAction`
  or `FormAction` replaced the table's `update` / `writeAbility()` check, so
  any record in scope ran even when the policy denied updating it. An ability
  about the class or another subject (a team) is now checked against it, and
  each record still passes the table's write check. An ability about the
  record itself (`authorize('archive')`) still replaces it.
- **Forms shipped attributes their model keeps out of serialization.** The
  0.210 fix only honoured `$hidden`: a model that whitelists with `$visible`
  (password not listed) and a related model's attribute (`owner.password`)
  still sent the hash to the browser. Both are now treated as hidden.

### Fixed

- **A hidden attribute saved untouched was overwritten by the field's
  default (since 0.210).** The edit form rendered a hidden attribute as its
  field's `default()` (`Toggle::make('is_admin')->default(false)`), and saving
  it untouched wrote that default. It now renders empty, and coming back
  blank, off or as the field's empty state keeps the stored value.
- **A toolbar `authorize('ability')` defined with `Gate::define()` for a model
  returned a 500 (since 0.216.0).** Laravel only drops a class-name argument
  for policies, so a closure typed `fn (User $user, Post $post)` received
  `Post::class` and threw a `TypeError`. It now denies, like a policy method
  that needs an instance.
- **Notification preferences and password history were lost after the
  type-column migrations (0.208 / 0.212) when the user model isn't
  `App\Models\User`.** Untyped rows belonged to `credentials.user_model` or
  `membership.user_model` only, so a host that never set them (its own auth
  model in another namespace) lost every stored opt-out: notifications turned
  off started arriving, and recent passwords could be reused. Unless
  `credentials.user_model` names the owner, the default guard's provider
  model now owns them too. Rows written under the class name
  also keep belonging to it after a morph map gives the class an alias, and
  the next write moves them to the alias.
- **After a touch drag, the next tap anywhere was ignored.** A drag that moved
  produces no click, so the guard that swallows the release's click stayed
  armed and ate the user's next tap — after reordering a table row or media
  tile, or moving a kanban card or calendar event. It now expires shortly
  after the release (shared with the calendar resize, now
  `kinetixSwallowClick.ts`). **(published)**

## [0.216.0] - 2026-10-08

Closes the two limitations left open in 0.207.1: settings chained on a
`BulkAction` / `FormAction` now reach the endpoint, and toolbar and footer
buttons show exactly when their endpoint would run them.

### Added

- **Settings chained on a `BulkAction` or `FormAction` reach the endpoint.**
  The endpoint used to build a fresh instance, so
  `ArchivePosts::make()->reason('spam')` ran with the class default. Now each
  property the subclass declares that a setter changed (compared with a fresh
  `make()`) is sealed in the signed descriptor, and the endpoint's instance gets
  it back before `form()` / `handle()` run (`SealedAction::instantiate()`).
  - Scalars, arrays, enums and value objects travel as they are.
  - Models travel as identifiers and are fetched again, as in a queued job.
  - A closure set by a setter can't travel. The table throws a
    `LogicException` naming the property when it renders, instead of the
    endpoint silently running without it. So does a readonly property that
    differs.
- A `FormAction` in `footerActions()` is sealed and runs record-less, like a
  toolbar one. Before, it showed and opened its modal, but the endpoint
  refused it. The same action may sit in the toolbar and the footer; two
  differently configured copies under one name throw.
- `shouldRenderWithoutRecord(?$modelClass)`,
  `Action::toDataWithoutRecord()` / `ActionGroup::toDataWithoutRecord()` and
  `allowsAbility()` (a `Gate::allows()` where a policy method that needs a
  model instance denies instead of throwing).

### Changed

- **Toolbar and footer actions are judged with no record, inside groups too.**
  The table decides them right away instead of deferring part of the check to
  a per-row pass that never comes. A server-side action's button shows exactly
  when its endpoint would run it.
  - A child of a toolbar `ActionGroup` with a `visible()`/`hidden()` closure
    typed for a record showed but wasn't sealed. It now hides, and a group
    left with no child doesn't render.
  - An `authorize()` closure that needs a record (`fn (Post $record) => …`)
    used to fail the page on a toolbar action. It now hides the action.
  - **`->authorize('ability')` with no subject is now checked against the
    table's model class** (`Gate::allows('import', Post::class)`). Before, a
    toolbar or footer action's ability was never checked, so the button
    always showed. A host whose toolbar action names an ability that no policy
    or gate defines for the class will see that button disappear. Give it an
    explicit subject or define the ability.
  - A policy method that needs an instance (`update(User $user, Post $post)`)
    hides the button instead of making the endpoint fail with a 500. The
    endpoint makes the same check.

## [0.215.0] - 2026-10-08

Table rows and media library tiles can now be reordered on touch screens.
Re-publish the components (`--force`).

### Added

- **(published)** Touch and pen reorder in tables and the media library.
  Native drag-and-drop never fires on touch screens, so a reorderable table or
  media field couldn't be reordered on a phone at all.
  - Drag a row or tile by its grip: the drag starts as soon as the finger
    moves (the grip is a dedicated handle, so no long-press), with the same
    live preview as a mouse drag.
  - The page, or the list's own scroller, scrolls near its edges.
  - Letting go outside the list puts the item back, and so does a gesture the
    platform takes over.
  - On touch screens the table grip is a bigger target.
- **(published)** The media library tile's grip is now a real button. The
  arrow keys on it move the tile one place earlier or later, announced
  (`row_moved`). It and the remove button are always visible on touch screens.
- **(published)** `useKinetixListReorder` gains `onGripPointerDown(index,
  event)` and `reorderTarget(index)`, the latter for each item's
  `data-kinetix-reorder` attribute. Targets are scoped per list, so two tables
  on a page never trade rows. `useKinetixTableReorder` passes both through.
- **(published)** New `useKinetixTouchDrag` options:
  - `activation: 'immediate'` starts the drag from a grip;
  - `clone: false` drops the floating copy;
  - `scrollAxis: 'y'` edge-scrolls vertically: the given container, else the
    nearest scrolling ancestor, else the page;
  - `onCancel()`.
  - After an edge scroll it re-reads what the finger is over.

### Fixed

- **(published)** A touch drag the platform cancels (`pointercancel`) no longer
  leaves a kanban card dimmed or a calendar event marked as in flight.
- **(published)** A disabled media library no longer shows a grip or lets
  tiles be dragged.

## [0.214.0] - 2026-10-08

Calendar events can now be resized by dragging their end edge. Re-publish the
components (`--force`) and the translations.

### Added

- **`Calendar::resizable()`** lets an event's end edge be dragged to a new end.
  The start stays put. It needs `endColumn()` (`toData()` throws a
  `LogicException` without one) and works with or without `moveable()`.
  - **(published)** In the week/day views, the bottom edge of a timed event
    snaps to 15 minutes, and the hour grid scrolls near its edges. In the
    month view and the all-day row, the right end of the chip on the event's
    last day moves by whole days and keeps the time of day.
  - **(published)** The event grows and shrinks as you drag it. Letting go
    saves it and Escape puts it back. A timed event lasts at least 15 minutes,
    and an all-day event at least its own day.
  - **(published)** Mouse, touch and pen drag the handle directly. The grip
    shows on hover and is always visible on touch screens.
  - **(published)** Alt + Shift + arrows on a focused event change its end:
    ±1 day; ±1 week in month view, ±15 minutes in the time grids. The new end
    is announced (`calendar_resized_to`), and failures toast
    `calendar_resize_failed`. The keyboard hint covers whatever the calendar
    allows (`calendar_keyboard_hint_resize`,
    `calendar_keyboard_hint_move_resize`), in 7 locales.
  - **(published)** The component emits `event-resized(event, newEnd)`.
  - `POST {prefix}/tables/calendar-resize` (`kinetix.tables.calendar-resize`)
    takes `{ model, recordId, end }`. It is guarded by the same signed
    descriptor, `authorizeMove()` ability and `moveScope()` as moves, and it
    refuses an end before the start (422).
- `CalendarData` carries `moveable` and `resizable`, and the descriptor ships
  when either is on.

### Changed

- A calendar descriptor only allows the writes its calendar opted into. One
  minted for a calendar that only resizes can't move an event, and a moveable
  one can't resize. Descriptors minted before this release keep moving.
- **(published)** `useKinetixCalendarEventMove` exposes the optimistic
  `saveEvent()`/`patchEvent()` that both moves and resizes go through.

### Fixed

- **(published)** A timed event ending exactly at midnight no longer spills a
  sliver onto the next day in the week/day views, nor shows on that day in
  the month view. An all-day event's end day stays inclusive.
- The move endpoint refuses a missing `start` (422) instead of moving the
  event to the current time.

## [0.213.0] - 2026-10-08

Kanban cards can now be ordered within their column. Re-publish the components
(`--force`) and the translations.

### Added

- **`Kanban::reorderable('sort_order')`** keeps a manual order of cards within
  each column.
  - Cards are shown in that order, then by key.
  - **(published)** A card drops at the slot under the pointer (or the finger,
    on touch), with the dashed ghost previewing exactly where it will land.
    Dragging within its own column reorders it.
  - **(published)** The up/down arrow keys move a focused card one place
    earlier or later in its column. The new place is announced
    (`kanban_moved_to_position`), and the keyboard hint covers the new keys
    (`kanban_keyboard_hint_reorder`), in 7 locales.
  - The move posts the destination column's new `order`. The status and the
    positions are saved in one transaction, write-checked for every card whose
    position changes. A refused order leaves the card's status untouched too.
  - Cards trade the positions they already hold, so cards a narrower board
    doesn't show keep theirs. A column with no positions yet is numbered once,
    within the board's `moveScope()`.
- `useKinetixTouchDrag` takes an optional `onMove(key, x, y)`, fired on every
  move while dragging, for targets that place the item at a point within
  themselves.

### Changed

- Table row reorder and kanban card order share one implementation,
  `Support\ManualOrder` (the position-trading algorithm from 0.211.1). Table
  behaviour is unchanged.

## [0.212.0] - 2026-10-08

Notification preferences are now applied when Kinetix sends, not just saved.
Publish and run the new notification-preferences migration.

### Fixed

- **A user who turned a channel off kept receiving it.** The type × channel
  matrix was advisory: nothing in Kinetix's send path read it.
  - `Notification::make()->type('orders')` now filters the database and
    broadcast deliveries against the recipient's choices. A notification whose
    every channel is off isn't sent.
  - The check runs only while `notification_preferences.enabled` is on and the
    type is registered. With no type, or a type the matrix doesn't show, every
    channel goes out, so nobody is silenced by a switch they can't see.
  - The session flash path is never filtered.
- **A `Client` #1 read and wrote a `User` #1's preferences.** Rows were keyed
  by id alone. They now belong to a notifiable by key **and** model type.
  - Migration `000039` adds `notifiable_type` and makes the key unique per
    type.
  - Rows written before it stay with the default user model, and that user's
    next change claims the row.
  - Until the migration runs, rows match by key alone, as before.

### Added

- **Kinetix's own notifications carry a preference type:**
  - `KinetixNotificationPreferences::EXPORTS`;
  - `IMPORTS`;
  - `REPORTS` (Reports Center runs);
  - `DATA_EXPORTS` (personal-data exports).

  They are delivered as before until you register the key in
  `notification_preferences.types`; from then on users can turn them off.
  Transactional mail (temporary passwords, member activation) has no type and
  is always sent.
- **`kinetix:doctor` checks notification preferences:**
  - the table is missing;
  - the type column is missing;
  - the module is on with no types registered.

### Changed

- The key-and-type ownership used by the password history (0.208.0) and now by
  notification preferences is one shared `OwnedByModelType` concern.
  `PasswordHistory::of()` and `flush()` are unchanged.

## [0.211.1] - 2026-10-08

**If you have a reorderable, paginated table, upgrade.** Dragging rows on any
page but the first wrote positions that belonged to page one, and the two pages
got mixed together. Re-publish the components (`--force`) and the translations.

### Fixed

- **A drag on page two scrambled page one.** The reorder endpoint numbered the
  rows it received `1..n`, but those rows are only a window onto the list: one
  page, a filtered view or a search result.
  - The dragged rows now **trade the positions they already hold**. Every row
    outside the window, on other pages or filtered out, keeps its position.
  - A row that keeps its position is no longer saved, so it fires no model
    events.
  - A repeated id in the request takes one position, not two.
- **A column with no positions yet** (all `0`, `null`s, repeats) has nothing
  to trade.
  - The first drag numbers the whole list `1..n` in the order it was shown,
    with the dragged rows in their new order.
  - Every row it renumbers must pass the same write check as the dragged ones.
  - A list longer than `kinetix.tables.reorder_max` (default 1000) is refused
    with a message (`table_reorder_unnumbered`, 7 locales) and nothing is
    written.
- **Rows sharing a position could repeat or vanish across pages.** A
  reorderable table now breaks ties by key.
- **(published)** **Dragging under a column sort rewrote an order the table
  wasn't showing.** `KinetixTable` hides the drag handle while a column sort is
  active, as it already did while a group is. Clear the sort to reorder.

### Added

- **Gallery specimens** for the UI added since 0.196:
  - grouped tables;
  - deferred stats;
  - form filters and form actions (captured open);
  - key-value and repeatable infolist entries;
  - the generator, standalone and as form fields.

  The gallery's message catalog is regenerated, so the generator's preset
  picker shows its labels.

### Docs

- `docs/tables.md` explains how a reorder behaves with pages, filters, search,
  sorts and unnumbered columns, with a `creating` hook that gives new rows a
  position.

## [0.211.0] - 2026-10-08

The last leftovers of the 0.194–0.207 review: table rows are memoized again,
row action forms load on demand, and form reactivity honours its options.
Re-publish the components (`--force`).

### Fixed

- **Table rows re-rendered on every selection and poll.** The row `v-memo`
  dropped in 0.198.0 is back.
  - Header and data rows now share one memoized `<tr v-for>`. Vue can't memoize
    a `<template v-for>` holding `v-if`/`v-else`.
  - The key comes from a function. Vue's compiler pastes a ternary `:key`
    unparenthesized into its memo guard, which crashed the render.
  - The memo covers everything a row reads: record, selection, position, drag
    state, columns, edit revision, action lock, table config and locale.
  - A table with `cell-*` slots re-renders every row, because a slot can read
    state the table can't see.
- **A page built one FormAction form per row.** Each row serialized its
  action's whole form, and a relationship Select ran its options query once per
  row. Row actions now ship without their form. The modal fetches it for its
  row on open (`kinetix.tables.form-action.form`) through the same checks as a
  submission, with a skeleton meanwhile. Toolbar actions keep their inline
  form.
- **Toolbar buttons and their endpoint disagreed.** A toolbar action's
  `visible()`/`hidden()` closure was never run, so the button showed even when
  the endpoint refused. A toolbar has no record, so its closures now run with
  none, like a column's. A closure that needs the record it didn't get counts as
  hidden and is reported, instead of failing the page.
- **Form reactivity options:**
  - `live(onBlur: true)` and `live(debounce: …)` were serialized and then
    ignored; every live change recomputed 300ms after the keystroke. Blur
    fields now recompute when focus leaves them, and a field's own debounce
    wins.
  - `$set('items.0.qty', 5)` shipped nested, and the client's merge replaced
    the whole `items` array. Changes now ship by path and apply by path
    (`applyFormChanges()`).
  - The recompute endpoint is rate limited per user
    (`kinetix.forms.recompute_throttle`, default `120,1`; null disables it).
- **A wizard step blocked on fields nobody could see.** "Next" checked raw
  `isRequired` flags: a required field hidden by its condition blocked, and a
  `requiredWhen` field never did. It now checks the step as shown.
- **A Repeater stored condition-hidden values.** Fields inside an item show and
  hide against that item's values in the browser. The server now drops a hidden
  field's value from the item on save, too. Keys no field declares are kept.
- **The generator's preset picker read "Generate" and showed raw keys.** It is
  labelled "Preset" and lists translated preset names (`generator_preset_*`, all
  7 locales).

## [0.210.0] - 2026-10-08

The generator's passwords become real credentials, and forms stop shipping
password hashes. Credential profiles get their own change-password screen.
This closes the 0.194–0.207 review. Re-publish the components (`--force`).

### Security

- **Edit forms sent the password hash to the browser.** `Form::fill()` read
  attributes with `data_get()`, which looks past a model's `$hidden`, so an edit
  form shipped `password` (and any other hidden attribute) in its props. A
  revealable generator even showed it as text.
  - Hidden attributes are no longer read into a form.
  - On an existing record, a hidden attribute left blank keeps its stored
    value: it isn't validated or written. A form that used to round-trip the
    hash keeps working.
  - A new value is validated and saved as before.
- **Passphrases were guessable.** The memorable word lists held 24 adjectives
  and 24 nouns: a four-word `passphrase` was ~18 bits, a memorable password ~20.
  - The lists are now 256 adjectives and 512 nouns: curated, neutral words of
    3–7 letters, checked against a dictionary
    (`composables/kinetixGeneratorWords.ts`).
  - `passphrase` is 6 words (~51 bits, as strong as a four-word passphrase from
    the classic 7,776-word lists).
  - `password-memorable` is 4 words + 2 digits (~41 bits).
  - Handles keep their shape (2 words + 2 digits).

### Fixed

- **Generated passwords could miss a character class.** `password-strong`
  lacked a digit 13.6% of the time, so the app's own `Password::defaults()`
  rejected the value it generated. A class-flag charset now uses every enabled
  class at least once. Whole strings are resampled until one qualifies, so every
  qualifying string stays equally likely.
- **The username didn't follow its pattern.** The docs promised it "resolves
  live, like SlugInput"; it only appeared on a click. A
  `username()->pattern(...)` field now fills itself in as the sibling fields
  are typed, and stops once the user types their own.
- **The generator field wasn't wired to its label or its errors.** Its input had
  no `id`, so the field label named nothing. `aria-invalid` and
  `aria-describedby` landed on the wrapper `div`. They are now on the input.
- **A credential profile's users couldn't reach the change-password screen.**
  The screen sat behind the default guard, so a client with an expired or
  temporary password was sent to the staff login.
  - A profile that declares a `guard` now gets the screen behind that guard
    (`/_kinetix/password/{profile}`).
  - The `kinetix.password` middleware, the screen's form action and the
    shared `changeUrl` all point at the user's own profile screen.
- **`kinetix:doctor` checks credential profiles.** It reports:
  - a profile table missing the password columns;
  - a profile with no guard while passwords expire;
  - profiles still sharing one password history because the 0.208.0 migration
    hasn't run.
- **Docs.** forms.md now covers the strength of each password preset, that
  handles aren't checked for collisions, and that a generated value must be
  validated and hashed on the server. credentials.md covers profile guards.

## [0.209.0] - 2026-10-08

Tables and resources: the medium findings of the 0.194–0.207 review. Inline
edits validate the right column and say why they were refused. Resource hooks
run on every write path. Grouping handles enums, booleans and relations, and
`Table::with()` stops widening what a query loads. Re-publish the components
(`--force`).

### Fixed

- **Inline-edit validation checked the wrong column.**
  - The value was validated under the key `value`, so `unique:users` /
    `exists:roles` looked for a column named `value`. On MySQL/Postgres that was
    a 500; on SQLite the check was silently skipped. It is now validated under
    the column's own name, and the message names the field.
  - A `unique` rule (string or `Rule::unique()`) ignores the row being edited,
    so saving a cell unchanged doesn't collide with itself.
- **A closure rule failed the whole page.** `Column::rules()` with a closure,
  or with a rule holding one (`Rule::unique()->where(fn …)`), threw
  "Serialization of 'Closure'" when the table rendered. Rules are sealed into
  the signed token, so non-serializable ones are now refused where you declare
  them, with the column named.
- **A Select with no options accepted any value.** When an `options()` closure
  filtered everything out for a user, the column had no rule and any value was
  written. It now accepts no value.
- **Refused edits and reorders looked saved.** A 422 (or 403) went to the
  console only, and the cell kept the rejected value or the rows kept the
  refused order. The server's message now shows as a toast, the cell re-renders
  with the stored value, and the rows go back to their saved order.
- **Resource hooks were skipped in places.**
  - Records created, edited or deleted from a relation manager with a
    `$relatedResource` now run that resource's `mutateFormDataBefore*`,
    `afterCreate/afterUpdate/afterSave` and `beforeDelete/afterDelete`, in one
    transaction. Each is also overridable on the manager.
  - The generated controller's `forceDelete` runs `beforeDelete`/`afterDelete`.
- **`Table::with()` widened constrained eager-loads.** Eloquent replaces an
  eager-load of the same name. Re-stating `notes` — or a column reaching
  `author.company`, which re-queues `author` plainly — dropped the base
  query's constraint (approved notes only, a tenant filter), and excluded rows
  loaded. Existing constraints now stay (`KinetixQuery::withPreservingConstraints()`);
  a constraint passed to `with()` explicitly still applies.
- **Row grouping:**
  - Grouping by an enum column was a 500 (enum cast to string). Enums now
    bucket by value under their `getLabel()`.
  - `false` became `''` and read as "no value". Booleans now group as yes/no
    (new `table_group_true` / `table_group_false` keys in all 7 locales).
  - `?group=` was prefixed twice, so it never worked on a table with a query
    prefix (every relation manager).
  - A relation group without a matching column lazy-loaded once per row. Its
    relation is now eager-loaded too.
  - A group column SQL can't order (a nested relation, a `HasMany`) printed a
    header per row. Its rows are now gathered within the page.
  - An aggregate alias (`withCount` → `tasks_count`) was qualified as a table
    column, which was a QueryException. It is now ordered unqualified.
  - The group's ORDER BY moved ahead of the user's sort, but its bindings didn't,
    so a sort bound to a value could read the group's binding. Bindings now
    follow the orders.
  - On a reorderable table, the header and footer kept the drag column while
    grouped rows dropped it, so every cell sat under the wrong header. One flag
    now decides it everywhere.
- **The notification scrollbar stayed light in dark mode.** Chrome and Firefox
  use the standard `scrollbar-color`, which had a literal light grey, and ignore
  the webkit rules. The thumb now follows `--color-border`, like the table's. A
  new scan test requires every `scrollbar-color` to reach a theme token.

### Known

- The `v-memo` on table rows that 0.198.0 dropped is not back. Vue can't
  memoize the mixed header/row `<template v-for>` reliably. Restoring it means
  extracting the row into a component; that is tracked separately.

## [0.208.0] - 2026-10-08

The second half of the 0.194–0.207 review. Forms now evaluate their conditions
the same way in the browser and on the server, and their reactivity no longer
undoes itself. Credential profiles get the whole password lifecycle, with no
way for one account type to leak into another. Repeatable entries render, and
deferred table totals always describe the rows on screen.

**Upgrading:**
- Re-publish the components (`--force`).
- With credentials enabled, publish `kinetix-credentials-migrations` again and
  migrate. A new, additive migration keeps each profile's password history
  apart. Until it runs, history works as before.

### Security

- **Credential profiles fail closed.** An undeclared profile, or one without a
  `user_model`, used to fall back to the default model. A client portal could
  then log a `User` into its guard, and that guard loads the `Client` with the
  same id: someone else's account. `IdentityResolver::for()` (and every
  `KinetixIdentity` call with a profile) now throws. Validate a profile name
  that comes from input.
- **Password history is per model.** History rows were keyed by user id alone,
  so `Client` #1 and `User` #1 shared one history. A client's change-password
  form could test guesses against the staff member's passwords, and forgetting
  one account erased the other's. Rows now carry the model type (new
  `authenticatable_type` column); untyped rows stay with the default user
  model.
- **The queued temporary-password notification is encrypted**
  (`ShouldBeEncrypted`). The plaintext no longer sits readable in the jobs
  table, Redis, Horizon or `failed_jobs`. The parameters that carry it are
  `#[\SensitiveParameter]`, so stack traces don't show it. A
  `TemporaryCredential` refuses to be serialized: deliver it when you issue it.
- **Deferred aggregates no longer describe rows the page didn't show.** The
  aggregates endpoint rebuilds the table from its resource, so a page that
  narrowed the base query (or added stats, filters or summarizers) got totals
  over other rows. A table now defers only when that rebuild matches what it
  rendered (`Table::aggregatesAreDeferred()`); otherwise it computes its
  aggregates inline.
- **A FormRequest can't be fooled by a condition's type juggling.** See the
  condition parity entry below. The server's verdict on whether a field is
  hidden is now exactly the browser's.

### Fixed

- **Conditional fields disagreed between the browser and the server.** The two
  evaluators cast values differently, with several effects:
  - A multi-value field (checkboxes, a multi-select) in a condition was a 500
    ("Array to string conversion").
  - `hiddenWhen('active', false)` showed the field in the browser for an
    untouched toggle while the server dropped what was typed.
  - `visibleWhen('flag')` hid a field the server still required, which blocked
    the submit.

  Both sides now share one comparator, documented in forms.md and pinned by
  `tests/js/fixtures/field-conditions.json`, which PHPUnit and vitest both run
  (83 cases):
  - against a boolean, values compare as booleans;
  - otherwise as text, with `null` equal to `''`;
  - a list matches by containment.

  An unknown operator now throws, and `in`/`notIn` require a list.
- **`afterStateUpdated` ran for every live field on every recompute.** Picking a
  state re-ran the country's "clear the state" hook, so cascading selects could
  not work. The client now sends the live fields that changed (`changed`), and
  only their hooks run. A client from before this release still gets the old
  behaviour.
- **A create form lost its relationship options after the first recompute.** The
  endpoint rebuilt it around no model. It now uses a fresh instance, like every
  Kinetix create form.
- **`$get` read nothing on the first render.** An edit form opened with its
  dependent select empty until the parent field was touched. The form seeds its
  values before serializing.
- **A recompute response could overwrite newer input.** A response that arrived
  while the next change was still debouncing applied changes computed from the
  replaced value. A live change now aborts and invalidates the request in
  flight. Focus is only repaired when the schema swap took it: focus the user
  moved elsewhere is left alone. Timers and requests are cleaned up on
  unmount.
- **Credential profiles had no password lifecycle.** Only the default user model
  was observed, so for a profile's model:
  - temporary credentials never expired;
  - expiry never applied;
  - choosing a new password left the user stuck in the forced change.

  Every profile's model is now observed, and the observer's schema check is
  remembered per table.
- **Password expiry was silently off with `CarbonImmutable`.**
  `PasswordPolicy` checked `instanceof Illuminate\Support\Carbon`, so apps on
  `Date::use(CarbonImmutable::class)` never expired a password. Their temporary
  credentials carried no expiry either. The checks and the public signatures
  now use `CarbonInterface`.
- **Re-issuing a temporary password made it permanent.** On a user still
  flagged for a forced change, the flag didn't change on the second issue, and
  the observer cleared it. Issuing now marks the save explicitly.
- **Temporary credential delivery could send nothing.** `sendVia()` /
  `sendMail()` on a channel the notification's `via()` doesn't list now throw
  instead of dropping the credential. A misconfigured
  `credentials.passwords.notification` class throws too.
- **`RepeatableEntry` showed the wrong rows, as plain text.**
  - The raw-state memo was keyed by `spl_object_id()`, which PHP reuses once a
    row's temporary model is freed, so later rows repeated earlier ones. It is
    now a `WeakMap`.
  - Items are rendered by the full entry renderer, so badges, icons, colors,
    links, copy and confidential locks look as they do elsewhere.
  - `grid(n)` collapses to one column when the item is narrow.
  - In a grid, each entry takes one cell unless it sets `columnSpan()`.
  - The repeated relation, and the relations its entries read through, load in
    one query each, explicitly, so it also works under
    `Model::preventLazyLoading()`.
- **`KeyValueEntry` showed "—" for common casts.** It now reads `AsCollection`,
  `AsArrayObject` and uncast JSON strings. An empty map shows the placeholder.
- **Docs.**
  - forms.md: the condition comparison table and the reactivity behaviour.
  - tables.md: when `deferStats()` can defer, including that full-page
    scaffolds need `recordModals()`.
  - credentials.md: profiles, delivery and encryption.
  - The forms, tables and credentials skills are updated.

## [0.207.1] - 2026-10-08

Fixes from a review of 0.194–0.207: two features that silently did the wrong
thing, three authorization gaps and the gallery tooling. Re-publish the
components (`--force`) to pick up the frontend fixes.

### Security

- **`BulkAction` / `FormAction` ignored their own gates on the server.** The
  endpoints rebuild an action from its bare class, so `->authorize('ability')`,
  `->visible(fn …)` and an enclosing `ActionGroup`'s gate never reached them:
  a hand-made POST ran an action the user couldn't see, and a record
  `FormAction` sent with no `recordId` ran record-less, skipping the policy
  check. The table now seals, per action, what the endpoint re-checks
  (`SealedAction`):
  - `->authorize('ability')` is checked against each record (a toolbar
    `FormAction` against the model class). It **replaces** the table's default
    `update` / `writeAbility()` check for that action.
  - A record `FormAction` only runs on rows it rendered on, so whatever hid it
    there (an ability, a closure, its group) blocks a crafted request too.
  - Record and toolbar `FormAction`s are sealed apart: neither can be invoked
    as the other, and a malformed `recordId` is a 400.
  - A bulk action with a record-dependent `visible()`/`hidden()` closure only
    runs on the records it allows.
  - Visibility is decided per instance. A visible plain action that shares a
    hidden `BulkAction`'s name no longer lets it through.
  - Two server-side actions with the same name on one table now throw instead
    of silently running the wrong class.
  - Descriptors minted by 0.197–0.207.0 carry no authorization and are
    refused. A page left open across the upgrade needs a reload.
- **A column hidden by a closure still shipped.** `visible(fn …)` /
  `hidden(fn …)` on a column only ran when a record was present, and columns
  are only ever checked without one. So the column's header and values went to
  every user, and an editable column accepted writes. The closure now runs
  once with no record. One typed for a record (`fn (Post $record)`) can't run
  and hides the column (fails closed). Elsewhere, a `visible()`/`hidden()`
  closure that takes no record now runs in record-less passes too (toolbar and
  bulk actions, form fields on create, widgets) instead of being skipped.
- **The FormRequest bridge validated conditional fields against nothing.**
  `ResolvesKinetixForm::rules()` evaluated `visibleWhen()`/`requiredWhen()`
  without the submitted values. A `visibleWhen` field lost its rules while
  `dehydratedState()` still persisted it, and `requiredWhen` never added
  `required`. The rules now read the submitted input, the same values
  `dehydratedState()` uses (`Form::getValidationRulesForInput()`).

### Fixed

- **`GeneratorInput` produced only digits (since 0.205.0, published).** The
  field shipped every knob, including `strategy: null` and its default
  `pinMode: 'numeric'`, and the engine let them override the preset.
  `password()`, `username()` and every preset except PINs, `mask()`, `words()`
  and `custom(alphabet:)` generated 16 digits; with `masked()` nobody saw it.
  The field now sends only what was set explicitly on top of a preset. The
  engine ignores null knobs and reads `pinMode` only for a PIN, which also makes
  `excludeAmbiguous()` apply to PINs. `preset()` now throws on an unknown
  name. A shared contract fixture (`tests/js/fixtures/generator-configs.json`)
  is checked by both PHPUnit (the field's real output) and vitest (what the
  engine generates from it).
- **Table stats and summaries froze after the first render (since 0.203.0,
  published).** The aggregates were seeded once at mount, and a search, filter,
  sort, page change or poll keeps the table mounted. Every table with
  `stats()` or `summarize()` kept showing the first page's numbers. Inline
  aggregates are now read live from the prop. Deferred ones (`deferStats()`)
  are fetched again on every reload, with the previous request aborted so a
  slow response can't overwrite a newer one. The skeleton shows from the first
  paint and only until the first load lands, and a failed fetch no longer
  surfaces as an unhandled rejection.
- **The gallery, and with it `npm run audit:mobile`, has been dead since
  0.200.0.** Its `useKinetixHttp` stub lacked `isKinetixAbort`, so module
  linking failed and every specimen timed out. Fixed, and
  `tests/js/galleryStubs.spec.ts` now fails when a stub lacks any name a
  component imports.
- **`npm run audit:mobile` also checks touch targets.** Every pointer target is
  measured against WCAG 2.2's 24×24px minimum (2.5.8), with its spacing,
  equivalent-label and inline exceptions. The size is probed with the pointer,
  so padding, an enlarged hit area or a wrapping label count. This is the check
  0.194.0's sweep relied on, now committed.
- **Docs.** `BulkAction` is documented in tables.md (actions.md already linked
  there), along with how column visibility closures behave, and the
  `FormAction` security section describes the new checks.

## [0.207.0] - 2026-10-08

### Added

- **Credential profiles — more than one authenticatable (published).**
  Credentials no longer assumes a single `User`. Declare extra **profiles** for
  other authenticatables (a `Client` portal, a `Customer` login), each with its
  own model and identity fields; the top-level config stays the implicit
  `default`:

  ```php
  'credentials' => [
      'user_model' => App\Models\User::class,
      'profiles'   => [
          'client' => [
              'user_model' => App\Models\Client::class,
              'identity'   => ['fields' => ['email', 'phone'], 'phone_country' => 'MX'],
          ],
      ],
  ];
  ```

  `KinetixIdentity::attempt($login, $pw, 'client')` (and `resolve()`,
  `rules()`, `for()`) scope to a profile — each resolves against its own model
  and fields, so the same email on two tables finds the right record for each.
  A new `Blueprint` macro `kinetixPasswordColumns()` adds the password-lifecycle
  columns to any table, so a non-`User` model gets expiry/forced-change/temporary
  support with no bespoke migration. Single-model apps are unchanged — omit
  `profiles` and everything behaves as before.

  Together with 0.206.0's reusable `TemporaryCredential`, the credential module
  is now fully model- and guard-agnostic.

## [0.206.1] - 2026-10-08

### Fixed

- **`FilterFormField` broke the host build when components are published to a
  subdirectory (published).** The composite-filter field (added with
  `FormFilter` in 0.201.0) imported `KinetixFormSchema` through the
  `@/components/` alias instead of a relative path like every other component.
  When an app publishes Kinetix components under a subdirectory (e.g.
  `@/components/kinetix/`), that alias resolved to a non-existent path and the
  Vite/Rolldown build failed. Now a relative import (`../../KinetixFormSchema.vue`),
  immune to where the host publishes the files. A new `intraPackageImports`
  test scans every component and fails if any sibling is imported via
  `@/components/` again. Thanks to the reporter.

## [0.206.0] - 2026-10-08

### Added

- **Reusable temporary credentials with delivery (published).**
  `KinetixPasswords::issueTemporaryCredential($user)` returns a
  `TemporaryCredential` — the plaintext, its **expiry window**, and the means to
  **deliver** it — so the temporary-password flow is no longer locked inside
  Membership:

  ```php
  $cred = KinetixPasswords::issueTemporaryCredential($user);
  $cred->value;                     // show/copy ONCE
  $cred->expiresAt;                 // when an unused one stops working
  $cred->send($user);               // notify the model (mail by default)
  $cred->sendMail('ops@acme.dev');  // or an off-model address
  $cred->sendVia('vonage', $phone); // or any registered channel
  ```

  The plaintext is **redacted** in logs/traces/`dd()`. Delivery is a
  translatable `TemporaryPasswordNotification` (mail) — point
  `credentials.passwords.notification` at a subclass to add SMS/other channels,
  the same pattern as Membership's activation notification. Everything is
  **model-agnostic**: works on a `Client`, `Customer` or any authenticatable
  model with the two password columns, not only `User`. The existing
  `issueTemporary()` (returns a string) is unchanged.

## [0.205.0] - 2026-10-08

### Added

- **Generator presets catalog + custom (published).** The value generator grows
  from three kinds to a **catalog of presets** composed by data (add one in a
  single place), plus a fully custom escape hatch. Presets: `password-strong` /
  `password-simple` / `password-memorable` / `passphrase`, `pin-4` / `pin-6` /
  `otp` / `pin-alphanum`, `handle` / `handle-memorable`, and tokens/ids
  `uuid` / `hex` / `hex-64` / `nanoid` / `api-key` / `license-key` / `slug`.

  ```php
  GeneratorInput::make('token')->preset('api-key');       // sk_… base62
  GeneratorInput::make('serial')->preset('license-key');  // XXXX-XXXX-XXXX-XXXX
  GeneratorInput::make('id')->preset('uuid');
  GeneratorInput::make('ref')->custom(mask: 'INV-####-AA');
  GeneratorInput::make('nick')->words(2, separator: '-', appendDigits: 2);
  ```

  New engine primitives back them — `charset`, `mask` (`#`/`A`/`a`/`*`/`H` +
  literals), `words` (memorable adjective-noun), `uuid` (RFC-4122 v4),
  `template` (username pattern) — plus `->custom()`, `->mask()`, `->alphabet()`,
  `->words()`, `->valuePrefix()` and `->preset()`. The standalone
  `<KinetixGenerator>` gains an optional live **preset picker** (`:presets`).

  Existing `password()` / `pin()` / `username()` calls are unchanged — the
  legacy `kind` config still resolves through the new engine.

## [0.204.0] - 2026-10-07

### Added

- **`GeneratorInput` field + `<KinetixGenerator>` component (published).** A
  configurable value generator for passwords, PINs, usernames and custom
  charsets, generated client-side with crypto-strong randomness (rejection
  sampling — uniform, no modulo bias). Three presets bundle the same knobs:

  ```php
  GeneratorInput::make('password')->password(length: 20)->symbols(false)->excludeAmbiguous()->copyable()->masked();
  GeneratorInput::make('pin')->pin(length: 6, mode: 'numeric');
  GeneratorInput::make('username')->username()->pattern('{first_name}.{last_name}');
  ```

  The username `pattern` is resolved live from sibling field values (like
  `SlugInput`'s `from`) and normalized to a safe handle, falling back to a
  random one until the siblings are filled.

  It works **two ways**: as a form field with its own input (regenerate + copy +
  reveal), and as a **standalone `<KinetixGenerator>`** component for use outside
  a form — `:input="false"` plus a `target` (a writer callback, a CSS selector,
  or an element whose `.value` is set + `input` event dispatched) drives any
  external input. Styled with the shadcn token contract (`inputClass` /
  `buttonVariants`), copy via the shared `KinetixCopyable`. The generation
  engine is a reusable composable, `useKinetixGenerator`.

## [0.203.0] - 2026-10-07

### Added

- **`Table::deferStats()` — deferred table aggregates (published).** On a large
  table the KPI `stats()` cards and footer `summarize()` totals run their
  COUNT/SUM/AVG over the whole filtered set before the first byte reaches the
  browser. `->deferStats()` moves that off the first paint: the table renders
  immediately (a skeleton where the cards go), then fetches the aggregates from
  the signed `kinetix.tables.aggregates` endpoint once mounted — reflecting the
  active search/filters.

  ```php
  public static function table(Table $table): Table
  {
      return $table
          ->recordModals(static::class)   // makes the table reconstructible
          ->deferStats()
          ->stats([TableStat::make('Total')->count()])
          ->columns([...]);
  }
  ```

  Deferral needs a **reconstructible** table (one backed by a resource, which
  resource tables already are), so the endpoint can rebuild it server-side to
  recompute the totals; on a plain inline `Table::make(...)` it's a safe no-op
  (aggregates ship inline as before). The endpoint is bound to the
  user/team/expiry and re-applies the table's own scope and column gating — no
  row or column the user couldn't see leaks through its totals. This is the
  first real use of Inertia-style after-paint loading for the heavy part of a
  table payload.

## [0.202.0] - 2026-10-07

### Fixed

- **Repeatable infolist entry was masked as empty (published).** The entry
  renderer short-circuits to the "—" placeholder when an entry's `state` is
  empty, but a `RepeatableEntry` carries its data in `repeatableItems`, not
  `state` — so it always rendered the placeholder instead of its items. The
  empty-state guard now excludes `repeatable`, letting it reach its own branch
  (which still shows a placeholder when it genuinely has no items). Caught by a
  new render spec.

### Tests

- Render specs for the features added in 0.201.0: the `form` filter type
  resolves `FilterFormField` and merges a sub-field into the filter value
  object; the key-value and repeatable infolist entries render their rows /
  per-item blocks (and the repeatable empty-state placeholder).

## [0.201.0] - 2026-10-07

Filament-parity polish: composite form filters and two more infolist entries.
Re-publish the components (`--force`) to pick this up. Existing APIs unchanged.

### Added

- **`FormFilter` — composite filters (published).** A filter rendered as a form
  of several fields, whose combined values reach the query as an array — the
  Filament `->form([...])->query(fn ($q, array $data))` pattern:

  ```php
  FormFilter::make('price')
      ->schema([
          NumberField::make('from'),
          NumberField::make('to'),
          Select::make('category')->options([...]),
      ])
      ->query(fn (Builder $q, array $data) => $q
          ->when($data['from'] ?? null, fn ($q, $v) => $q->where('price', '>=', $v))
          ->when($data['to'] ?? null, fn ($q, $v) => $q->where('price', '<=', $v)));
  ```

  The schema reuses the shared form field components (every input type, plus
  conditional fields), rendered by `KinetixFormSchema`; blank sub-values are
  dropped before the callback runs, and an empty filter is a no-op.

- **`KeyValueEntry` (published).** Shows an array/JSON attribute as key → value
  rows (the read-only counterpart of the KeyValue form field), with optional
  `keyLabel()` / `valueLabel()` headers; nested values are JSON-encoded.

- **`RepeatableEntry` (published).** Repeats a block of entries once per item of
  a HasMany/array attribute, resolved through an entry sub-schema (any entry
  type inside); `->grid(n)` lays each item out in n columns. No per-row N+1 — it
  reads the already-loaded items.

## [0.200.0] - 2026-10-07

Server-driven form reactivity — `$get`/`$set`. A `live()` field now recomputes
the schema on the server as it changes, so dependent options, reactive
visibility/disable and value side-effects finally work. Re-publish the
components (`--force`) to pick this up. Existing APIs are unchanged; `live()`
and `afterStateUpdated()` change from documented no-ops to functional.

### Added

- **`$get` / `$set` reactivity (published).** Mark a field `->live()` and let
  others react to it:

  ```php
  Select::make('country')->live()
      ->options(Country::pluck('name', 'id'))
      ->afterStateUpdated(fn (Set $set) => $set('state', null));

  Select::make('state')
      ->options(fn (Get $get) => State::where('country_id', $get('country'))->pluck('name', 'id'));
  ```

  On change, `KinetixForm` POSTs the current values to the signed
  `kinetix.forms.recompute` endpoint; the server **rebuilds the form and
  recomputes its schema** against the live state (dependent options, reactive
  `visible`/`disabled`), and `afterStateUpdated` pushes derived values back
  through `$set`. The round-trip is debounced, out-of-order responses are
  dropped, and the focused field + caret are preserved across the swap.

- **`Get` / `Set` state accessors and `Field::evaluate()`.** Reactive closures
  receive what they ask for by type or name (`Get $get`, `Set $set`,
  `Model $record`); a legacy `fn ($record)` keeps working unchanged.

- **`Form::reactiveVia(Resource::class)`.** Opt a resource/inline-built form
  into reactivity. A `Form` subclass needs no call — it rebuilds itself. In-table
  record modals mark their resource forms reactive automatically.

### Security

- The recompute endpoint is a **signed descriptor** carrying only class
  references + the record id (never a closure), bound to the user/team/expiry
  like every Kinetix endpoint. The server re-runs only the form's **own**
  closures, rebuilt from its class; a record-bound form is authorized against
  the host's policy first. The client supplies plain values, never logic.

### Notes

- Reactivity requires a **reconstructible** form: a `Form` subclass or
  `->reactiveVia()`. An anonymous inline `Form::make()->schema([...])` ships no
  descriptor and stays non-reactive (its `live()` fields render but don't
  recompute). Conditional fields (`visibleWhen` etc., v0.199.0) still work on
  any form — they need no round-trip.

## [0.199.0] - 2026-10-07

Conditional form fields — show, hide, require or disable a field based on
another field's live value, with no server round-trip. Re-publish the
components (`--force`) to pick this up. Existing APIs are unchanged.

### Added

- **Conditional fields (published).** `visibleWhen()`, `hiddenWhen()`,
  `requiredWhen()` and `disabledWhen()` on any form field, comparing another
  field's value:

  ```php
  TextInput::make('company_name')->visibleWhen('type', 'company');
  TextInput::make('vat')->visibleWhen('country', ['ES', 'FR'], 'in');
  TextInput::make('reason')->requiredWhen('status', 'rejected');
  ```

  The condition serializes as plain data (no closure), so `KinetixForm`
  evaluates it live against the current values — showing/hiding/disabling and
  toggling `required` instantly, no round-trip. Operators: `equals`,
  `notEquals`, `in`, `notIn`, `truthy`, `falsy`, `filled`, `blank`.

  Crucially the **server enforces the same condition**: a conditionally hidden
  field is excluded from validation and never persisted (a smuggled value for a
  field the form didn't show never reaches the model), and a conditionally
  required one gains `required` on submit. The client is a UX layer, not the
  guard.

  This is the client-side slice of form reactivity; the server-driven
  `$get`/`$set` loop (recomputing options from the database, etc.) remains
  future work — `live()` / `afterStateUpdated()` are still annotated as
  not-yet-wired.

## [0.198.0] - 2026-10-07

Two Filament-parity table features: actions that collect input in a modal form
and run server-side, and row grouping. Re-publish the components and
translations (`--force`) to pick this up. Existing APIs are unchanged.

### Added

- **`FormAction` — actions with an embedded form (published).** Subclass
  `FormAction`, declare the schema in `form()` and the behaviour in
  `handle(array $data, ?Model $record)`. The action opens a modal hosting a
  `KinetixForm`; on submit the table seals its name → class into a signed
  descriptor and the new `FormActionController` resolves the record through the
  table's scope, authorizes it against the host's policy, validates the
  submitted data with the action's own form, and runs `handle()` in a
  transaction. Works as a record action (with `$record`) or a toolbar action
  (without). Same signed-endpoint model as `BulkAction` — the client never
  names a class or an unscoped record. Plain declarative actions are unchanged.
- **Row grouping — `Table::groups()` / `defaultGroup()` (published).** Group
  rows under collapsible headers by a column (dot-notation relations work when
  eager-loaded — no per-row N+1). `Group::make('status')->label(…)
  ->collapsible()->date()` with `getTitleFromRecord()` / `getKeyFromRecord()`
  for custom keys/labels. The active group becomes the primary sort so rows of
  a group stay contiguous (still allowlisted against sortable columns — no
  injection). Each row carries its `groupKey`/`groupLabel`; `KinetixTable`
  renders the group headers with counts, accessibly and without breaking the
  horizontal scroll. Drag reorder is disabled while grouped.

## [0.197.0] - 2026-10-07

A safe server-side path for bulk actions, an escape hatch for eager-loading,
and Filament-style resource lifecycle hooks. Re-publish the components and
translations (`--force`) to pick this up. Existing APIs are unchanged.

### Security

- **`BulkAction` runs server-side through a signed endpoint (published).** A
  plain `Action` bulk still POSTs the selected `ids` to a host URL/event (the
  host secures it). The new `BulkAction` class moves the work into a
  `handle(Collection $records)` method: the table seals its name → class into a
  signed descriptor, and the new `BulkActionController` resolves the ids
  through the table's own scope (ids outside it are dropped), authorizes each
  record against the host's policy, and only then runs the handler — in a
  transaction. The browser never names a class or an unscoped record. This is
  the bulk analogue of the inline-edit/reorder write path.

### Added

- **`BulkAction` + `kinetix.tables.bulk-action` endpoint (published).** Subclass
  `BulkAction`, implement `handle()`, drop it in `->bulkActions([...])`. The
  action name defaults to the kebab of the class short name.
- **`Table::with([...])` (published).** Declare explicit eager-loads on top of
  the ones derived from dot-notation columns, so a computed column that reaches
  a relation (`->state(fn ($r) => $r->author->name)`) doesn't lazy-load once
  per row (N+1). De-dupes and accumulates across calls; a no-op when empty.
- **Resource lifecycle hooks (published).** `mutateFormDataBeforeCreate()`,
  `mutateFormDataBeforeUpdate()`, `afterCreate()`, `afterUpdate()`,
  `afterSave()`, `beforeDelete()` and `afterDelete()` on `Resource`, fired by
  the in-table record modals (`RecordModalController`) and the generated
  full-page controller, each inside a transaction — side effects without
  hacking the generated controller. All default to no-ops, so existing
  resources are unchanged.

## [0.196.0] - 2026-10-07

Pre-1.0 hardening of the table write path and form API, plus an opt-in to
Inertia partial reloads for the drag-and-drop surfaces. Re-publish the
components, columns, translations and config (`--force`) to pick this up.
Desktop and existing APIs are unchanged unless noted.

### Security

- **Inline-edit values are validated server-side (published).** The cell-update
  endpoint used to write the client's value straight to the model
  (`$record->{$column} = $request->input('value')`). Each editable column now
  derives a validation rule — a `SelectColumn` constrained to its own options,
  a `NumberInputColumn` to its `min`/`max`, a `Toggle`/`CheckboxColumn` to
  `boolean`, a `TextInputColumn` to its input type — plus an explicit
  `->rules([...])`. The rules are sealed into the table's signed descriptor
  (the client never supplies them), and an invalid value is a `422` that never
  touches the model. The pivot-cell path is covered too.
- **Policy-gated columns are actually stripped (published).** A column with
  `->authorize('some.ability')` (a policy string, no explicit subject) was
  deferred and therefore never enforced — the column always leaked. Column
  authorization is now evaluated at serialization against the user, so the
  header and every cell value are dropped when the policy denies. `can()`,
  `visible()` and boolean `authorize()` were already enforced; this closes the
  policy-string case. Mirrors Filament, where column visibility gates the whole
  column.
- **Reorder is bounded.** A drag-and-drop reorder resolved one query per id
  (an N+1) with no batch limit. It now resolves every id in a single query and
  rejects a batch larger than `kinetix.tables.reorder_max` (default 1000) with
  a `422`, so one request can't ask the server to rewrite an unbounded number
  of rows.

### Added

- **`Column::rules()` (published).** Attach extra server-side validation rules
  to an inline-editable column, on top of the type's own derived rule.
- **`reloadOnly` on the drag surfaces (published).** `KinetixKanban`,
  `KinetixRelationManager(s)` and the calendar move composable accept an
  optional `reloadOnly` (Inertia prop names). When set, the post-write resync
  is a partial `router.reload({ only })` instead of a full one — on a
  dashboard with many props this avoids re-serializing the whole page. Omit it
  to keep the full reload (unchanged default): the components can't know the
  host page's prop names, so the optimization is opt-in.
- **`kinetix.tables.reorder_max` config** (`KINETIX_TABLES_REORDER_MAX`,
  default 1000; 0 disables the cap).

### Changed

- **`afterStateUpdated()` / `live()` are documented as not-yet-wired.** The
  server-driven form reactivity loop (`$get`/`$set` recomputing the schema) is
  not implemented yet; `afterStateUpdated()` was stored but never invoked, and
  `live()` only records intent. Both are now annotated as no-ops pending
  reactivity rather than silently promising behaviour they don't deliver — kept
  on the surface so code written against them keeps working once reactivity
  lands.

## [0.195.0] - 2026-10-07

The table and the notification panel stop imposing their own scrollbar on an
app that themes its scrollbar globally. Both now read overridable
`--kx-scrollbar-thumb` / `--kx-scrollbar-thumb-hover` tokens, defaulting to the
previous look — so they're unchanged out of the box, but an app can reuse its
own design without touching the published file. Re-publish the components
(`--force`) to pick this up.

### Fixed

- **Table scrollbar (published).** `.kinetix-scroll-x` now reads
  `--kx-scrollbar-thumb` / `--kx-scrollbar-thumb-hover` (and feeds the first to
  Firefox's `scrollbar-color`), falling back to the shadcn `--color-border` /
  `--color-muted-foreground` it used before. An app with a themed global
  scrollbar can reuse its design by setting those tokens up the tree.
- **Notification panel scrollbar (published).** The scrollbar styling lived in
  an un-scopeable `::-webkit-scrollbar` block in `KinetixNotifications.vue`
  that leaked document-wide, repainting the app's own scrollbar — not just the
  panel's. It now lives on the drawer's actual scroller
  (`.kinetix-notification-scroll` in `KinetixNotificationDrawer.vue`, scoped so
  it no longer touches the global scrollbar) and reads `--kx-scrollbar-thumb`,
  defaulting to the original `#e5e5e5` (light) / `#262626` (dark).

## [0.194.0] - 2026-10-07

The last two touch targets below the WCAG minimum, found by a full
`npm run audit:mobile` sweep (every gallery specimen at 320, 375, 430 and
1280px). The overflow sweep stayed clean — nothing pushes a phone's page
sideways. Re-publish the components (`--force`) to pick this up. Desktop
layout is unchanged.

### Fixed

- **Modal close button (published).** The ✕ was a bare 16×16px target — below
  WCAG 2.5.8's 24px floor and awkward on touch. It is wrapped in a 24×24
  (`size-6`) flex box with `touch-manipulation`, so the icon stays v4-sized
  (`size-4`) while the pointer and finger get a compliant target. Affects every
  Kinetix modal (`KinetixModal`).
- **Time picker columns (published).** The hour/minute/AM-PM buttons in
  `KinetixTimePicker` and `KinetixDateTimePicker` collapsed to ~16px wide from
  `sm:` up, where `sm:w-full` resolved against a narrow column. A `sm:min-w-8`
  floor keeps them at least 32px wide while still stretching to fill a wider
  column. Mobile rows (`w-12`, 48px) are unchanged.

## [0.193.0] - 2026-10-06

Every component fits a phone. A sweep of the whole gallery at 320, 375 and
430px found seven layouts that pushed the page sideways and one target below
the WCAG minimum; all are fixed and guarded. Re-publish the components and
composables (`--force`) to pick this up.

### Fixed

A sweep of every component at phone widths (320, 375 and 430px), after the
announcement banner. These were all pushing the page sideways or spilling out
of their card on a phone. Desktop is unchanged.

- **Kanban (published).** On a phone the page grew by up to 351px. A card's
  screen-reader text is absolutely positioned, and nothing inside the board's
  horizontal scroller was positioned, so off-screen columns escaped the clip.
  The scroller is now `relative`. Columns are `min(18rem, 85vw)` wide, so on a
  phone the next column peeks in instead of the first one being cut off.
- **Webhook manager (published).** The endpoint actions now wrap. The URL drops
  under the name when both don't fit, and each truncates. Before, the URL's
  `truncate` did nothing on an inline span.
- **Chart widget header (published).** The metrics and actions wrap under the
  title (which keeps 12rem) instead of sticking out of the card.
- **PDF template editor (published).** The editor has one `minmax(0, 1fr)`
  column below `xl`, and its Save / Reset / PDF row wraps.
- **Tab strips (published).** The reports center and form tabs now scroll
  sideways past their container, like the relation-manager tabs already did.
  All three share `tabsListClass` / `tabsTriggerClass` from
  `useKinetixShadcnVariants`.
- **Announcement manager header, PIN input (published).** The "New announcement"
  button wraps under the title. The PIN boxes shrink to fit a narrow card.
- **Responsive grids (published).** Eleven grids in the help center, the roles
  overview and matrix, the permission matrix, the report launcher, the mail
  templates and the announcement form gained `grid-cols-1`. A bare
  `grid sm:grid-cols-2` leaves phones an implicit `auto` column that grows to its
  content instead of the screen. `tests/js/mobileLayout.spec.ts` now rejects
  that pattern, and any tab strip that isn't `tabsListClass`.
- **Tag chips (published).** The ✕ that removes a tag was a 12×12px target. It
  is 24×24 now (the WCAG 2.5.8 minimum) without making the chip bigger
  (`tagRemoveButtonClass`). It is also named after its tag ("Remove tag: php").
  In `<KinetixTagsInput>` it had no accessible name at all.

### Added

- **`npm run audit:mobile`** (repo tooling). It renders every gallery specimen
  at 320/375/430/1280px and fails on anything that spills past the screen.

## [0.192.0] - 2026-10-06

The announcement banner fits a phone. Re-publish the components (`--force`) to
pick this up, and drop any `@container` class workaround on the banner.

### Fixed

- **The announcement banner no longer pushes a phone's page sideways
  (published).** A banner rotating several entries had one 24px dot per entry
  in a row that could not wrap, and its inline wrapper was a grid with an
  `auto` column, which grows to fit its content. Together they made the banner
  at least `216 + 28 × entries` px wide: 412px for 7 entries, wider than any
  phone. The pinned (`fixed-top`) bar cut its controls off instead. The banner
  now takes its width from its container (a `minmax(0, 1fr)` column, `min-w-0`
  on the pinned bar). The controls are a query container that wraps. A long
  word, URL or button label wraps too. A `class` workaround that hid the dots
  with `@container` can go.

### Added

- **`indicators` on `<KinetixAnnouncementBanner>` (published).** `auto` (the
  default) shows the dots while the controls have at least 25rem of room, and a
  "2 / 7" counter below that (a phone, a narrow column). `dots` and `counter`
  pin one or the other. The arrows, the pause button and the screen-reader
  position ("2 of 7") stay in every mode.

## [0.191.2] - 2026-10-05

A reduced-motion timing fix, and CI fully green again across every PHP,
dependency and front-end cell. Re-publish the composables (`--force`) to pick
this up.

### Fixed

- **Reduce motion applies to a component that mounts right after it's turned
  on (published).** `useKinetixReducedMotion()` learns about the user's
  `kx-reduce-motion` class from a shared observer that reports changes
  asynchronously. A component mounting in that gap (an announcement banner
  rendered right after the preference was switched on) read the old value and
  could start auto-rotating. Every new consumer now reads the current state
  when it subscribes. This also made a front-end test flaky under CI load
  (v0.191.1's front-end job). The observer tests now wait for the
  notification instead of assuming it lands within a microtask.

## [0.191.1] - 2026-10-05

**Upgrade from 0.187.0–0.191.0 if your app runs `inertiajs/inertia-laravel`
2.x.** On those versions `KinetixFlash` called a class that only exists in
inertia-laravel 3. Any flash (a toast after saving a record modal or a
relation-manager form, the password change, the forced-change and upsell
redirects) failed with a server error instead of redirecting. On
inertia-laravel 3 nothing was wrong, which is why it passed locally. CI's
lowest-dependency runs caught it. This release works on every version Kinetix
supports.

### Fixed

- **`KinetixFlash` works on inertia-laravel 2.x.** The flash session key no
  longer depends on the v3-only `Inertia\Support\SessionKey` class. On
  inertia-laravel older than 2.0.16, which has no flash channel at all, the
  toasts and alerts ride a `kinetix_flash` page prop instead. `<KinetixToaster>`
  and `<KinetixFlashAlerts>` pick them up, once per id, so a page restored
  from history stays quiet. On anything newer that prop is `null`.
- **`KinetixFlash::flashed()`** returns what is waiting for the next page
  whichever channel carries it, so a test can assert a flash without
  depending on Inertia's internals.

## [0.191.0] - 2026-10-05

Announcements speak Markdown. Bodies can use bold, italics, links and lists,
rendered on the server to safe HTML; a body written as plain text reads as
before. Re-publish the components and translations (`--force`) to pick this
up.

### Added

- **Markdown announcement bodies (published).** A body can use bold,
  italics, links, lists and code. The server renders it to safe HTML (raw
  HTML stripped, `javascript:` and `data:` links dropped) as `bodyHtml`, and
  the banner and the "What's new" popover show it. A single line break stays
  a line break, so a body written as plain text reads exactly as before. The
  authoring form says the field takes Markdown. `announcements.markdown`
  (`KINETIX_ANNOUNCEMENTS_MARKDOWN`, default on) turns it off, showing bodies
  exactly as typed. New translation key `announcements_field_body_hint` in
  all seven locales.
- **`Support\SafeMarkdown`.** One home for Markdown → safe HTML, built once
  per process and reused. The Help Center renders through it too, with the
  same output as before.

### Changed

- **The rich editor's Markdown preview and announcement bodies share one
  typography recipe (published)** (`markdownContentClass`). The preview
  gains a little space between blocks; links get a medium weight and offset
  underline.

## [0.190.0] - 2026-10-05

Kinetix's own toasts move to Inertia's flash channel, and two notices get
their right color. Nothing changes on screen for an app using
`<KinetixToaster>`.

### Changed

- **Kinetix's own toasts ride Inertia's flash channel.** The record modals,
  the relation-manager modal CRUD, the password change, the forced password
  change redirect and the plan-upsell redirect now flash through
  `KinetixFlash` instead of `->with('kinetix_toast', …)`. `<KinetixToaster>`
  shows both, so nothing changes on screen. A custom toaster of your own that
  only reads the `kinetix_toast` prop should also read `flash.kinetix.toasts`
  (`onKinetixFlash()` delivers them). `->with('kinetix_toast', …)` stays
  supported for your own code.
- **`kinetix:make-resource` scaffolds `KinetixFlash::success(…)`.** Newly
  generated controllers flash their create/update/delete/restore toasts
  through `KinetixFlash`. Controllers you already generated keep working
  unchanged.

### Fixed

- **The forced-password-change and plan-upsell notices had the wrong color.**
  Both flashed a bare string, which reads as a success, so "your password
  expired" and "upgrade to use this" showed as green toasts. They now show
  as a warning and an info toast.

## [0.189.0] - 2026-10-05

Status colors you can read. The shipped success, warning, info and danger
tokens now reach 4.5:1 in both themes, as text, as text on a badge's tint and
as a solid fill, and a test keeps it that way. Red is readable in dark mode,
and alerts gain a `solid` variant. Status colors look a little deeper in light
mode. Re-publish the components and styles (`--force`) to pick this up.

### Added

- **`solid` alerts (published).** `<KinetixAlert variant="solid">` (and
  `KinetixFlash::alert()->variant('solid')`) fills the surface with the
  status color. The icon, text and close button take the fill's own text
  color. The `danger` fill carries white text, dimmed in dark mode the way the
  destructive button is. The announcement banner takes no `solid`: its
  carousel controls are drawn for a light surface.
- **`ghost-current` button variant (published).** A ghost button that keeps
  the surrounding text color, for controls sitting on a colored fill.
- **A contrast guard for the status tokens.**
  `tests/js/statusTokenContrast.spec.ts` parses `kinetix.css` and checks, in
  both themes, every status as text on the page, as text on its own badge
  tint, and as a solid fill under its `-foreground`, plus the white-on-red
  recipe, all at 4.5:1.

### Fixed

- **Status colors now pass WCAG AA (published, `kinetix.css`).** With the
  shipped tokens, green and blue text failed 4.5:1 on a light page (3.35:1 and
  4.11:1). Every status badge failed on its own tint (3.0–4.4:1), and white
  text on a green or blue button failed too. The light `--success`,
  `--warning`, `--info` and `--destructive` are now a few steps deeper (all
  pairs at 4.9:1 or better), so every status reads a little darker in light
  mode. If you copied the status tokens from the installation guide, update
  them to the new values there.
- **Red is readable in dark mode (published, `kinetix.css`).** The dark
  `--destructive` was a dark red at ~2:1 against the page, so every danger
  text, icon and outline was barely visible. It is now a bright red (7.2:1),
  and its dark-mode `-foreground` is a dark red, so the token pair works as a
  fill too.
- **White on red holds in any theme (published).** The wizard error steps, the
  file-upload and media-library remove buttons, the payment-method remove
  button and the `danger` action button put white text or icons on a solid
  red. They now use shadcn's destructive recipe (`text-white` with
  `dark:bg-destructive/60`), which reads with any red a theme defines.
- **The installation guide's status-token snippet** was missing the dark-mode
  `-foreground` values and the `@theme` mapping Tailwind v4 needs to generate
  the utilities. Both are in it now.

## [0.188.0] - 2026-10-05

Closes that follow the user, and announcements that say more. With the new
Dismissals module, an alert closed for good stays closed on every device with
no wiring. Announcement levels are configurable with their own color and
icon, an entry can carry a button or refuse to be closed, and the banner can
take its entry's level color. Re-publish the components, translations and the
announcements migrations (`--force`), publish the dismissals migration if you
want the module, then migrate.

### Added

- **Dismissals module: `permanent` closes on every device, no wiring.** With
  `kinetix.dismissals.enabled` on and the migration published
  (`--tag=kinetix-dismissals-migrations`), `<KinetixAlert
  dismiss-mode="permanent">` stores the close per user in
  `kinetix_dismissals`, with no `persist` callback needed. The user's closed
  keys ride every Inertia response as `kinetix_dismissals`, so the alert
  renders closed from the first frame on any device. A `dismiss-duration` makes
  the close lapse on the server too, and re-opening it takes the close back.
  Endpoints: `POST {prefix}/dismissals` and `DELETE {prefix}/dismissals/{key}`
  (behind `auth`). Server side, use
  `KinetixDismissals::has/dismiss/restore/keysFor`. A `persist` callback still
  wins when given.
- **Configurable announcement levels.** `announcements.levels` maps each level
  to a status color and an icon (`'maintenance' => ['color' => 'warning',
  'icon' => 'wrench']`). Entries carry the resolved `color` and `icon`, and the
  authoring form offers the configured levels. A level published from code that
  the config doesn't list reads as neutral.
- **Announcement buttons and non-closable notices (published).** An entry can
  carry a call to action (`action_label` + `action_url`, shown as a button in
  the banner and a link in the popover) and can be marked not closable
  (`dismissible`), which hides the banner's close button and "Don't show
  again" link. Both are set from the manager form or from code:
  `KinetixAnnouncements::publish(..., dismissible: false, actionLabel: …,
  actionUrl: …)`. The URL must be an app path or an http(s) link, so
  `javascript:`, `data:` and protocol-relative URLs are rejected. Re-publish
  the announcements migrations (`--force`) and migrate. Existing entries stay
  closable and get no button, and an app that hasn't migrated yet keeps
  publishing plain entries.
- **Level-colored banner (published).** `<KinetixAnnouncementBanner
  variant="soft|outline|accent">` tints the surface and icon with each entry's
  level. `plain` (the default) keeps today's look. A pinned bar stays opaque
  under the tint.
- Translation keys `announcements_field_dismissible`,
  `announcements_field_dismissible_hint`, `announcements_field_action_label`,
  `announcements_field_action_url` and `announcements_field_action_hint` in
  all seven locales.

### Fixed

- **Announcement dates are readable (published).** The banner and the popover
  set the publish date in `text-muted-foreground/70`, below 4.5:1 contrast. It
  now uses the muted token at full strength.

## [0.187.0] - 2026-10-05

Flash, the Inertia way. `KinetixFlash` sends toasts and in-page alerts to the
next page over Inertia's own flash channel, which the browser history never
stores, so Back can't replay them. Alerts can also last for a few visits or
until the user closes them, and `<KinetixFlashAlerts>` shows them where page
messages belong. Re-publish the components (`--force`) to pick this up.

### Added

- **`KinetixFlash`: toasts and alerts over Inertia's flash channel.**
  `KinetixFlash::success()` / `error()` / `warning()` / `info()` /
  `toast($message, $type, $description, $duration)` flash a toast for the next
  page. `KinetixFlash::alert($title, $color)` flashes an in-page alert; its
  builder takes `->description()`, `->color()` (or `->success()` etc.),
  `->variant()`, `->icon()`, `->dismissible()` and `->id()`, and sends itself
  at the end of the statement. Both travel on Inertia's page-level
  `flash.kinetix`, which the browser history never stores, so Back can't
  replay them. Several in one request all show.
- **Alerts that outlive one page.** `->keep($visits)` shows an alert on the
  next page and that many visits after it. `->untilDismissed()` shows it on
  every page until the user closes it. They live in the session and reach the
  page as the new `kinetix_alerts` prop. A prefetch (hovering a link) doesn't
  use up a showing. A closed stable `->id()` stays closed for the session, so
  re-sending it on every request is safe. `KinetixFlash::forget($id)`
  withdraws one without counting it as closed. Closing goes through
  `POST {prefix}/flash/{id}/dismiss` (`kinetix.flash.dismiss`), which needs
  the session but no login, so it works on guest pages too.
- **`<KinetixFlashAlerts>` (published).** The outlet for flashed alerts:
  mount it once where page messages belong. One-shot alerts are collected
  from the `flash` event, so a poll or partial reload doesn't wipe them, and
  they leave when the user moves to another page. Session alerts report their
  close to the server, and the tab remembers it for pages restored from
  history. New one-shot alerts are announced to screen readers (`danger`
  alerts already are, as `role="alert"`).
- **`useKinetixFlash()` (published).** Flash toasts and alerts from the client
  with no request (`router.flash`), shown by the same toaster and outlet.
  `onKinetixFlash(handler)` hands over the current page's flash, then every
  new one.

### Changed

- **`<KinetixToaster>` shows flash-channel toasts too (published),** including
  their description and duration, deduped by id against the `kinetix_toast`
  ones. `->with('kinetix_toast', …)` keeps working unchanged.

## [0.186.0] - 2026-10-05

In-page alerts, closes that last as long as you choose, and motion you can turn
off. A new `<KinetixAlert>` covers every status color. The announcement banner
can hide an entry for now or for good, and keeps it closed when Back/Forward
restores a page. Four bugs are fixed: a flashed toast replayed on Back, a
"persistent" notification that closed after 4 seconds, auto-rotation that
ignored the user's Reduce motion preference, and the banner's lost focus on
close. Re-publish the components, translations and config (`--force`) to pick
this up.

### Added

- **`<KinetixAlert>` (published).** An in-page alert in the Kinetix status
  colors (`success`, `danger`, `warning`, `info`, `primary`, `gray`) on three
  surfaces (`soft`, `outline`, `accent`). It takes an icon (one per color by
  default, any registered name, or none), a title, a message, and `#actions`,
  `#title` and `#icon` slots. Only the surface and the icon take the color;
  text stays on the foreground tokens, so every variant keeps 4.5:1 contrast
  in light and dark mode. `danger` renders as `role="alert"` and every other
  color as `role="status"`; `region` and `none` are available too. A
  translated, visually hidden prefix ("Warning:") means the status is never
  carried by color alone. `heading-level` renders the title as a real heading
  when it belongs in the page outline. See `docs/alerts.md`.
- **Dismiss modes (published).** A closed alert stays closed according to
  `dismiss-mode`: `hide` (this mount), `session` (this tab), `device` (this
  browser, synced across open tabs) or `permanent` (the account, through a
  `persist` callback; falls back to `device` without one). `dismiss-duration`
  brings a `session`/`device` close back after a while. `dont-show-again`
  pairs a temporary ✕ with a "Don't show again" link. Closes are stored per
  signed-in user. A `permanent` close is optimistic and re-opens if `persist`
  rejects. The logic is available on its own as `useKinetixDismissal()` and
  `useKinetixDismissalStore()`.
- **Transition presets (published).** `useKinetixTransition(preset)` returns
  `<Transition>` props for `fade`, `slide-down`, `slide-up`, `scale`,
  `collapse` (animates the height, so content below glides instead of
  jumping) and `none`. All presets run within 150–300ms. `KinetixAlert` takes
  them as `transition` (plus `appear`); the announcement banner as
  `transition` and `slideTransition`.
- **`useKinetixReducedMotion()` and `kinetix.motion` (published).** A reactive
  check for motion that CSS can't stop. It is true when the OS setting, the
  user's Reduce motion preference or the new app-wide
  `kinetix.motion = 'reduced'` config (`KINETIX_MOTION`, shared as
  `kinetix_config.motion`) asks for it. Every transition preset and the
  banner's auto-rotation follow it.
- **The announcement banner closes for as long as you choose (published).**
  `dismissMode` (`permanent` by default, as before; `device`, `session`,
  `hide`), `dismissDuration` and `dontShowAgain`. The composable's
  `dismiss(entry, mode, duration)` takes the same modes.
- **`focusableNear(element)`** in `useKinetixFocusTrap`. When a focused
  element removes itself, focus goes to the next tab stop (or the previous
  one at the end of the page) instead of `<body>`.
- Translation keys `alert_dismiss`, `alert_hide`, `alert_dont_show_again`,
  `alert_dismissed`, `alert_hidden` and `alert_label_{success,danger,warning,info}`
  in all seven locales.

### Changed

- **The announcement banner renders on its first render (published).** It
  used to hydrate from the page payload on mount, so it replayed its enter
  transition on every page load and was never in the SSR output. It now
  hydrates during setup, and in a persistent layout it follows the payload of
  later responses instead of keeping the first one.
- **Inline banners animate in and out (published).** They default to `fade`.
  A pinned banner slides down on enter and up on leave instead of travelling
  its full height.
- **Level pills use `<KinetixBadge>` (published).** In the banner, the "What's
  new" popover and the manager, each level maps to a status color through the
  new `levelColor()`. `levelClass()` now returns the shared soft-badge recipe,
  which adds the badge's subtle border.
- **`<KinetixTrialNotice>` is a `KinetixAlert` (published).** It used a raw
  `text-blue-500` icon and an assertive `role="alert"` for a static notice. It
  now uses the `info` token and `role="status"`.
- `primitives/AlertTitle` takes `as` (default `h5`), and `primitives/Alert`
  accepts `role: null` for no role.

### Fixed

- **A flashed toast no longer replays on Back/Forward (published).**
  `kinetix_toast` is a page prop, and Inertia keeps page props in the browser
  history, so restoring a page showed its toast again. `<KinetixToaster>` now
  remembers every flash id it has shown for the life of the tab.
- **A dismissed banner entry no longer comes back on Back/Forward
  (published).** The restored page payload still held it. Every close is now
  written to the tab's dismissal ledger, and each payload is filtered through
  it.
- **`Notification::persistent()` stays on screen (published).** It sends
  `duration: null`, which the toast read as "use the 4s default". `null` now
  keeps the toast open until it is closed; only a missing duration falls back.
- **Banner auto-rotation honors the user's Reduce motion preference
  (published).** It only checked the OS setting, once, at setup. The
  `kx-reduce-motion` CSS guard stopped the transitions but not the rotation
  timer.
- **Closing a banner entry no longer drops keyboard focus (published).** The
  removed close button left focus on `<body>`. Focus now stays on the banner
  while entries remain and moves to the next control after the last one, and
  each close is announced to screen readers.

## [0.185.1] - 2026-10-05

The announcement banner now rotates as many entries as
`announcements.banner_limit` says, and keeps rendering from the page payload
when that isn't 3. Re-publish the components (`--force`) to pick this up.

### Fixed

- **The announcement banner follows `announcements.banner_limit` (published).**
  `<KinetixAnnouncementBanner>` defaulted its `limit` prop to `3`, so the
  config value never applied to a banner mounted without one: it rotated 3
  entries whatever `banner_limit` said. And whenever `banner_limit` was not 3,
  the banner couldn't render from the page payload and fetched on every mount.
  An unset `limit` now means the configured one. A banner that passes its own
  `limit` behaves as before. Re-publish the components (`--force`) to pick
  this up.

## [0.185.0] - 2026-10-01

Copyable values feel like controls. In tables and infolists, the value itself
is now the copy trigger, with a tooltip that reads Copy and then Copied!. A
few copy and alignment paths that were silently broken work now. Re-publish
the components and translations (`--force`) to pick this up.

### Changed

- **Copyable columns: the value is the trigger (published).** A `copyable()`
  `TextColumn` (plain or badge) or `ColorColumn` no longer hides a tiny copy
  icon next to the value. The value itself is now the button: hovering
  highlights it, shows a copy icon and a **Copy** tooltip, and a click (or
  <kbd>Enter</kbd>) copies it and confirms with a check icon, a **Copied!**
  tooltip and a screen-reader announcement. A failure says **Couldn't copy**.
  On a clickable row, a click on the value copies instead of opening the
  record. Linked (`url()`) and `html()` values keep their own clicks and get a
  copy button beside them; `html()` now copies the visible text instead of the
  markup. On touch screens the copy icon is always visible, and a tap shows
  the confirmation. New `primitives/KinetixCopyable.vue` and
  `composables/useKinetixClipboard.ts`; `KinetixCopyableInput` shares the
  clipboard logic. New translation keys `copied` and `copy_failed` in all
  seven locales.
- **Copyable infolist entries work the same way (published).** On a
  `copyable()` `TextEntry` or `ColorEntry`, the value is the trigger, with the
  same tooltips and announcement as the columns.

### Fixed

- **Copyable cells in `KinetixDataTable` (client-side tables) now copy
  (published).** Before, the copy button did nothing: the cell emitted an event
  that this table never listened to.
- **The clipboard works outside secure contexts.** An app served over plain
  http (for example a LAN address during development) has no async Clipboard
  API. Copying now falls back to the legacy selection copy instead of failing
  silently.
- **`ColorColumn` no longer shows a pointer cursor or an untranslated English
  tooltip when the column is not copyable.**
- **`copyable()` on badge and linked `TextEntry` values now works
  (published).** Before, it was silently ignored: a badge entry had no copy
  control at all, and a `url()` entry had no copy button.
- **`alignment('center' | 'right')` aligns `TextColumn` values (published).**
  The header moved but the value stayed at the start: the cell is a flex
  column, so the td's `text-align` never reached its content. Values and their
  descriptions now follow the column's alignment.

## [0.184.0] - 2026-10-01

Relation managers keep to the team. The attach and associate pickers, and the
records created from a parent's page, now follow the related model's own
Resource: its scoped query decides what can be offered and accepted, and its
save hook stamps the tenant columns. Team apps should declare
`$relatedResource` on their managers (see the security notes below).

### Added

- **`RelationManager::$relatedResource`**: the related model's Resource. With
  it set, the attach/associate pickers resolve through its
  `getEloquentQuery()` and the create/edit modals run its
  `mutateFormDataBeforeSave()`. Without a resource, override the manager's
  `getRelatedQuery()` / `mutateFormDataBeforeSave()` (the parent is
  `$this->parent`). `kinetix:make-relation-manager` scaffolds a commented hint.
- **Accessor titles in the pickers**: `$recordSelectSearchColumns` names the
  real columns the attach/associate pickers search and sort by, so
  `$recordTitleAttribute` can be an accessor (`full_name`) or a
  `relation.column`. Picker search now escapes LIKE wildcards like every other
  Kinetix search.

### Security

- **Relation-manager pickers no longer cross teams.** The attach and
  associate pickers listed every record of the related model, whatever team
  it belonged to, and the attach/associate endpoints accepted any id sent by
  hand. Both now go through the manager's related query, and an id outside it
  is ignored. **Team apps must declare `$relatedResource`** (or override
  `getRelatedQuery()`) on managers with Attach/Associate actions. Without
  either, the pickers still query the bare model.
- **Records created from a relation manager get their tenant columns.**
  `storeRecord()` wrote through the relationship without the save hook, so a
  child created from the parent's page got the parent FK but no `team_id`. The
  create/edit modals now run the related resource's
  `mutateFormDataBeforeSave()` (`'create'` / `'edit'`) like its own pages and
  modals do.
- **Associate accepts only orphans.** The endpoint re-parented any id it was
  sent, so a forged id could take a record away from another parent without
  that parent's policy ever being checked. It now accepts exactly what the
  picker offers.
- **Upgrade note:** `RelationManager` gains `$relatedResource`,
  `$recordSelectSearchColumns`, `getRelatedQuery()`,
  `mutateFormDataBeforeSave()`, `getRelatedResource()`,
  `getRecordTitleAttribute()` and `getRecordSelectSearchColumns()`. A manager
  in your app that already declares one of these names with a different
  signature will fail to load. Rename it.

### Fixed

- **Relation-manager edit/delete on a `BelongsToMany` hit the wrong record**
  when the pivot table has its own `id`: the lookup selected `*` across the
  pivot join, so the pivot row's id overwrote the record's and the update or
  delete went to whichever record shared that id. The lookup now selects the
  related table's columns only, like the table and cell-edit queries already
  did.

## [0.183.0] - 2026-10-01

Trust in what the browser sends back. Every signed descriptor a page hands
out is now bound to the user, the team and an expiry, so a token can't be
replayed by someone else, under another team, or forever — and optional form
fields stop rejecting the empty value that makes them optional. Pages left
open across the upgrade need one reload (see the upgrade note below).

### Fixed

- **Optional fields accept being left empty** — a field that isn't
  `required()` but carries rules (`email()`, `url()`, `numeric()`,
  `minLength()`, `->rules([...])`) rejected the empty value: Laravel turns an
  emptied input into `null`, and those rules fail on `null`. Such a field is
  now validated as `nullable` too, so clearing it passes while a filled value
  is still checked; presence rules (`required_if`, `accepted`…) still run, and
  rule-less fields stay rule-less (so `validated()` keys are unchanged).
- **Rule objects in `->rules()` no longer crash** — the documented
  `->rules([Password::min(8)])` threw "could not be converted to string",
  because every rule was cast to a string. Rule objects now reach the
  validator untouched; the form payload sent to the browser carries rule
  strings only.

### Security

- **Every signed endpoint descriptor is bound to the user, the team and an
  expiry.** Table writes, kanban/calendar moves, relation managers and table
  repeaters were already user-bound and expiring, but not team-bound — a
  token minted in one team could be replayed under another team's
  `{current_team}` endpoints, where the same user may hold a wider role. The
  record-modal, upload and select-filter search tokens, the import file token
  and the exporter/importer/report launch tokens carried no binding at all and
  never expired. All of them now go through one helper (`SignedDescriptor`)
  that stamps the user, the team's route key and an expiry
  (`kinetix.tables.token_ttl`), and every endpoint refuses a token minted for
  someone else, in another team, or past its expiry. Export endpoints are not
  team-prefixed, so they check user and expiry.
- **Upgrade note:** tokens minted before this release carry no binding and are
  refused, so a page left open across the deploy has to be reloaded once. If
  you mint a descriptor for a Kinetix endpoint yourself (e.g. a search token
  built with `Crypt::encrypt`), build it with `SignedDescriptor::seal()`
  instead.

## [0.182.2] - 2026-09-30

### Fixed

- **Resubmitting a form no longer re-flags the fields you already fixed**
  **(published)** — after a failed submit, editing a field hides its error,
  but pressing submit again brought every previous error back in red the
  instant the request left, before the server had answered: `KinetixForm`
  reset its dismissals on submit while `page.props.errors` still held the old
  bag. Dismissals now survive the submit, and only the response's error bag
  can flag a field again — including one that fails with the same message.

## [0.182.1] - 2026-09-09

### Changed

- **The role editor and the announcement form open near the top too**
  **(published)** — the two remaining form dialogs now pass
  `placement="top"`, so every dialog you work in shares the layout introduced
  in 0.182.0; confirmations and deletes stay centered.

## [0.182.0] - 2026-09-08

Where a form dialog sits. shadcn centers its dialogs, which is right for a
two-line confirmation and wrong for a form you work in: the record modal opens
on a loading skeleton, swaps in the fields, then shows validation errors, and a
centered panel re-centered itself on each of those, moving the title under your
eyes. Record modals now anchor near the top and only grow downward.

### Changed

- **Record modals open near the top of the screen** **(published)** — the
  create / edit / view modals of tables, simple resources and relation managers
  (and the relation-manager attach picker) now anchor 10vh from the top on `sm`
  and up instead of centering vertically. A centered panel grows in both
  directions, so every height change — the loading skeleton giving way to the
  form, a validation error, a conditional field — re-centered the dialog and
  moved its title and the field under the cursor; anchored, it only grows
  downward. Mobile stays centered. Confirmations, deletes and the upgrade modal
  keep the centered shadcn layout.
  - `KinetixModal` gains `placement: 'center' | 'top'` (default `center`, so a
    hand-mounted modal is unchanged); with `scroll-body` the panel's height
    budget shrinks by the offset so the pinned footer never drops below the
    fold. Docs: [Forms → Forms sit near the top](https://happones.github.io/kinetix/forms).

## [0.181.0] - 2026-09-08

Rows you can click. An admin list is expected to open a record when you click
anywhere on its row, and until now Kinetix only did that when a table wired
`recordUrl()` by hand — never for the modal view/edit of a simple resource. A
row now infers its target from its own `view` (else `edit`) action, navigates or
opens the same modal accordingly, keeps every nested control (the "⋯" menu
above all) to itself, and can be switched off per table or app-wide.

### Added

- **Clickable table rows** **(published)** — clicking a row opens its record,
  with the target inferred from the row's own record actions: the `view` action
  when the row renders one, otherwise `edit`. A routed action
  (`->route()` / `->url()`) makes the row navigate; a modal action
  (`->modal('view')`) opens that same modal; actions the user may not run do not
  count, so a row falls through to `edit` or stays inert per record. Grouped
  actions inside the "⋯" dropdown are found too. Every nested control keeps its
  own behaviour — the actions menu, inline editors, the selection checkbox and
  the reorder handle never double as a row click (the record-actions cell also
  swallows clicks outright). Rows are keyboard-operable (`Tab` + `Enter`) and
  `Ctrl`/`Cmd`+click opens a URL in a new tab.
  - Table API: `recordUrl(?Closure, bool $shouldOpenInNewTab = false)` (now
    accepts `null` to switch navigation off), `openRecordUrlInNewTab()`,
    `recordAction(string|Closure|null)` and `clickableRows(bool)`.
  - Config `kinetix.tables.clickable_rows` (`KINETIX_TABLES_CLICKABLE_ROWS`,
    default `true`) turns the default off app-wide; a table opts back in with
    `->clickableRows()`.
  - `TableRowData` / `KinetixTableRecord` gain `recordUrlInNewTab` and
    `recordAction`; row activation lives in the new
    `useKinetixRowClick` composable, shared by `KinetixTable` and the
    client-side `KinetixDataTable`.
  - Docs: [Tables → Clickable rows](https://happones.github.io/kinetix/tables#clickable-rows);
    Boost skills `kinetix-tables` / `kinetix-resources` updated.

### Documentation

- **Clarified what happens to password reset when you accept a username or a
  phone** ([Credentials §5.3](https://happones.github.io/kinetix/credentials)).
  The section was headed "password reset stops working", which reads as though
  it breaks for everyone — it does not. Login and reset are different endpoints:
  `fortify.username` governs the login form, while reset goes through Laravel's
  broker, which looks the user up by the **`email` column** and keys the token
  by it. **Anyone who has an email — the owner, admins, office staff — keeps
  self-service reset unchanged.** The boundary is per-user, not per-app, and
  the docs now say so, including what a username-only user actually sees.
- **Corrected the "reset by SMS" option**, which was described as swapping the
  notification channel. Laravel's reset token store is *keyed by email*
  (`DatabaseTokenRepository` → `getEmailForPasswordReset()`), so a null-email
  user has no usable row and two of them collide on the same null key. A real
  SMS reset needs its own token store and controller — materially more work
  than the old wording implied, and worth knowing before choosing it over an
  admin-issued temporary password.

## [0.180.1] - 2026-08-28

### Fixed

- **A member provisioned by username or phone activated into an account nobody
  could sign in as.** `activate()` copied only `email` onto the new user, so a
  provision carrying a `username` (or `phone`) produced a User with **no
  identifier at all** — created, attached to the team, given its role, and
  unable to ever log in. Both provisioning paths now copy every identifier the
  provision carries, through one shared helper so they cannot drift apart
  again. Only `activation` mode was affected; `direct` was already correct.
- **(published)** `<KinetixMemberActivation>` takes an `identifier` prop —
  whichever field identifies the member — and no longer renders a blank line
  when they have no email. `email` is still accepted, so a page that passes it
  keeps working. The controller sends both.

## [0.180.0] - 2026-08-27

Staff who have no email address. The starter kit assumes one everywhere, so
there was nowhere to send an activation link and no way to hand someone their
first password — which rules out onboarding a large part of the workforce in a
lot of real businesses. This adds the two halves that fixes: a **password
lifecycle** (expiry, no reuse, forced change, admin-issued temporary
credentials), and **login identity** — signing in with a username or a phone.
Membership then grows the modes that use them: an account created directly with
a credential handed over in person, and delivery by SMS.

Everything defaults to exactly the previous behavior.

### Added

- **Membership `delivery: sms` — texting the activation link.** Completes the
  delivery axis: `mail` (default), `sms`, `manual`.

  **Kinetix deliberately does not pick an SMS provider.** Vonage, Twilio and the
  local gateways each register their own notification channel *and* their own
  message object, they are mutually incompatible, and which one is right is a
  business decision about coverage and price in your country. So Kinetix routes
  over whatever channel `membership.sms_channel` names and ships the message
  **text** (`smsContent()`); your provider's message object is a five-line
  subclass pointed at by `membership.activation_notification`.

- **A link that cannot be sent is never silently dropped.** Laravel resolves
  `toVonage()` by name at *send* time, so a missing method throws inside a
  queued job — where nobody sees it and the member never gets their link.
  Kinetix checks the method exists **before** sending and falls back to handing
  the link to the admin, exactly like a member with no phone number on file.
- **`kinetix:doctor` reports the whole delivery chain**: an SMS channel the
  notification can't speak (error — the config claims links are texted while
  every one is handed back), SMS delivery for members provisioned by email
  (warning), and `provisioning: direct` without the Credentials module (error —
  the admin-chosen password never expires and is never forced to change).
- `MemberActivationNotification` is now channel-aware (`via()` returns the
  channel it was constructed with) and exposes `smsContent()`. The existing
  two-argument constructor is unchanged, so nothing that builds one today
  breaks.

### Added

- **Membership: provisioning a member who has no email address.** Two config
  axes, both defaulting to exactly today's behavior. `membership.provisioning`
  — **`activation`** (default) creates no `User` until the person sets their own
  password; **`direct`** creates it immediately with a temporary password.
  `membership.delivery` — **`mail`** (default) sends the activation link;
  **`manual`** sends nothing and hands the credential back to the admin.
  `membership.identifier` picks the field a member is provisioned with
  (`email`, `username` or `phone`).

  `direct` + `manual` is the combination that works with **no delivery channel
  at all**: the owner creates the account and hands over a password in person.
  It gives up the "no password-less accounts pile up" invariant the default
  exists for — the right price when the alternative is not being able to
  onboard your staff.

- **The credential is shown exactly once.** `POST
  {prefix}/members/{provision}/credential` always REGENERATES rather than
  reveals (the previous one stops working), and sits behind its own
  **`members.credentials`** ability, because handing someone a credential means
  being able to become them. Every issue is written to the Activity log with who
  did it; the credential itself never is, and the object carrying it redacts
  itself in `__toString()` and `var_dump()` so it cannot land in a log line by
  accident.
- **Identifiers are normalized through the login resolver**, so a phone typed
  `55 1234 5678` and `+52 55 1234 5678` cannot become two provisions. A
  `membership.identifier` the Credentials module does not accept falls back to
  `email` rather than create a member nobody could sign in as.
- **`direct` without `credentials.enabled` warns at boot** — the forced
  first-login change that makes a temporary password safe lives there, and
  without it the password an admin chose works forever.
- **(published)** `MemberProvisionData` gains `username`, `phone` and
  `identifier`, and `email` is now nullable; `<KinetixMemberList>` displays and
  searches `identifier`, and `<KinetixMemberProvisioner>` takes an
  `identifier-type` prop mirroring the server setting. Re-publish with
  `--tag=kinetix-components --force`, and `--tag=kinetix-membership-migrations`
  for the provisions-table columns.

### Added

- **Login identity — signing in with a username or a phone, not just email.**
  The second half of Credentials: `credentials.identity.fields` says which
  columns a login may resolve against (`['email']` is exactly today's
  behavior), and Fortify becomes one line.

  ```php
  Fortify::authenticateUsing(fn (Request $request) => KinetixIdentity::attempt(
      $request->input(Fortify::username()),
      $request->input('password'),
  ));
  ```

  `attempt()` resolves the login, verifies the password and refuses a temporary
  credential past its TTL, then hands the user back — Kinetix does not own your
  login, so sessions, throttling and two-factor stay where they were.
  `--tag=kinetix-identity-migrations` adds only the columns you accept, and
  relaxes `email` to nullable **only once something else can identify a
  person** (changing it while it is the sole identifier would allow an account
  nobody can log into).

- **A login is classified before it is queried.** An input that looks like an
  email is only ever matched against `email` — without that, someone could
  register another person's email address as their *username* and be found by
  it. The default `username_pattern` excludes `@` so the collision cannot even
  be created, and `kinetix:doctor` warns if you widen it.
- **Phone normalization, with the ambiguity confined to lookup.** Storage is
  strict: without a `+` or `00`, digits are a LOCAL number and get
  `phone_country`'s dial code. A bare string that already starts with the
  country code is genuinely ambiguous and nothing settles it without a
  numbering-plan library — so `resolve()` tries both readings against
  canonically-stored values while `normalize()` refuses to guess. People can
  type their number however they know it; one number still cannot become two
  accounts.
- **Ambiguous logins resolve to nobody.** An all-digit string is both a valid
  username and a plausible phone, so two different people can match one login
  with every column still perfectly unique. That is denied rather than guessed.
- **Failures are indistinguishable, including in timing.** Unknown identifier,
  wrong password and stale temporary credential all return null and all spend
  the same time (a dummy hash comparison stands in for the missing user), so the
  form is not a directory anyone can enumerate.
- **`KinetixIdentity::rules()`** generates validation for the accepted fields —
  each nullable and unique, plus a guard that at least one is present.
- **`kinetix:doctor`** errors on an accepted field with no column (nobody could
  ever sign in with it) and warns on a `username_pattern` that accepts an email
  address or phone logins with no `identity.phone_country` set.

### Added

- **Credentials — the password lifecycle.** A new opt-in module
  (`kinetix.credentials.enabled`) covering what a business app eventually needs
  and Laravel leaves to you: password **expiry**, a **history** so recent
  passwords can't be reused, a **forced change**, and **temporary passwords** an
  admin issues and hands over. Every knob is off by default, so enabling the
  module changes nothing until you opt into a rule.

  ```php
  KinetixPasswords::isExpired($user);
  KinetixPasswords::forceChange($user);              // after a breach
  $plain = KinetixPasswords::issueTemporary($user);  // returned ONCE
  ```

- **The bookkeeping maintains itself.** `password_changed_at`, the history and
  the forced-change flag hang off the user model's own events, not off call
  sites — because a password can be set from Fortify, a reset link, a seeder or
  `tinker`, and a policy that only holds on the path Kinetix owns is a policy
  with a hole in it. `$user->forceFill(['password' => Hash::make($x)])->save()`
  is the whole API.
- **`NotAPreviousPassword`** — a validation rule that takes the user
  explicitly, so it drops straight into Fortify's `UpdateUserPassword` /
  `ResetUserPassword`. The **current** password counts as used, which is the
  case a naive history table gets wrong: with an empty history a user could
  "change" to the password they already have. Depth is capped at 5 — each
  remembered password is a deliberately slow hash comparison.
- **`kinetix.password` middleware + `<KinetixPasswordChange>`** (published).
  The screen is used both by someone who chose to change their password and by
  someone sent there, and it does **not** ask for the current password on a
  temporary credential — an admin chose that one, so repeating it back proves
  nothing. `login`, `logout`, `password.*`, `verification.*` and the change
  screen itself are always exempt (without them a stuck user could neither fix
  it nor leave), and JSON requests get a **423** rather than an HTML redirect.
- **Existing accounts are never locked out.** A null `password_changed_at`
  means "predates the policy" and counts as current, so switching expiry on
  can't log out an entire company at once. The docs show the backfill for when
  you do want it retroactive.
- **`kinetix:doctor` checks it.** The columns missing is an **error** (the
  observer stands down, so nothing is ever stamped and no password can expire);
  expiry configured while the `kinetix.password` middleware is in no route group
  is a **warning** — everything looks configured and nobody is ever asked to
  change theirs.
- **Docs: signing in with a username or phone**
  ([Credentials §5](https://happones.github.io/kinetix/credentials#_5-signing-in-with-a-username-or-a-phone)).
  Many businesses have employees with no email address, and the starter kit
  assumes email everywhere. The identity half is the host's to own, so the docs
  spell out all three places to change — the migration (nullable `email`,
  unique `username`/`phone`, and **normalize phones to E.164 or the unique index
  is decoration**), the `Fortify::authenticateUsing()` resolver (branch on
  `FILTER_VALIDATE_EMAIL` so an email can't also match a username; one generic
  failure message so the lookup isn't an enumerable directory), and the
  validation — plus the consequence to decide **before** shipping: a user with
  no email cannot receive a password reset.

## [0.179.1] - 2026-08-27

Which gates a bypass actually bypasses. The answer lived only in the code, and
the two facts people get wrong are opposites — so it is now a table, and every
cell in it is pinned by a test.

### Documentation

- **The bypass precedence matrix is written down**
  ([Permissions §3.1](https://happones.github.io/kinetix/permissions#_3-1-what-each-bypass-actually-bypasses)).
  Which gates a super-admin and a team owner actually bypass lived only in the
  code, and the two facts people get wrong are opposites: a **super-admin
  short-circuits model policies** (its `Gate::before` is blanket, so it crosses
  the tenancy boundary by design) while a **team owner does not** (its bypass is
  scoped to registry keys, so it never can). And **neither bypasses billing or a
  feature flag** — the plan helpers never consult the Gate, so a super-admin on
  the free plan is on the free plan and `EnforcesPlanLimits` blocks them at the
  cap like anyone else. To exempt staff from a plan gate, model it as a plan or
  a flag, never as a role.

  Also documented: the owner bypass grants nothing without a resolvable team
  (ownership is a question about a *specific* team, so it fails closed), and
  impersonation replaces the authenticated user outright, so every bypass is
  re-evaluated for the target.

  Every cell is pinned by `tests/Feature/BypassPrecedenceTest.php`, so the table
  can't drift from the behavior. Mirrored into the `kinetix-permissions` and
  `kinetix-entitlements` skills and into
  [Entitlements §7](https://happones.github.io/kinetix/entitlements).

## [0.179.0] - 2026-08-27

Authorization overhead. The prop that builds the SPA's `can()` map had to
discover abilities the Gate grants without a stored row, and it did so by
probing the whole catalog on every page load — ~40ms of it, spent almost
entirely to rediscover a verdict that is all-or-nothing. It is now a config
choice with a default that answers the same question in 0.4ms. Also: proof that
last release's composition layer didn't quietly couple the four gating modules
to each other.

### Fixed

- **The `kinetix_permissions` prop no longer asks the Gate about every
  registered ability on every page load.** The prop has to include abilities
  granted by a `Gate::before` rather than a stored row — a team owner's, above
  all — and it discovered them by probing the whole catalog. That is quadratic
  in disguise: spatie's own `Gate::before` scans the user's permission
  collection per call, and an ability that isn't synced yet costs a thrown
  exception on top. On a 280-key catalog it measured **~40ms of pure overhead
  per full page load**, all of it to discover grants that are all-or-nothing in
  practice.

  The new `kinetix.permissions.dynamic_grants` decides how they are found:
  `auto` (the default) answers the owner bypass ONCE — it is scoped to registry
  keys, so one verdict settles the catalog — and additionally checks abilities
  the app declared with `Gate::define()`, which `Gate::has()` filters in O(1).
  Same catalog: **~0.4ms, a 113× improvement.**

  **Behavior change.** An app that registers its own `Gate::before` over
  registry keys — which [the docs](https://happones.github.io/kinetix/permissions)
  advise against, since a hand-written blanket bypass also short-circuits model
  policies — now needs `dynamic_grants => 'sweep'` to keep the old discovery.
  Nothing changes for `owner_bypass` (the documented path), for stored
  permissions, or for super-admins. Guessing wrong fails closed: the UI hides
  something the server would allow, never the reverse. `off` shares stored rows
  only.

### Added

- **Module-isolation coverage for the four gating layers.** Composing them
  behind Entitlements in 0.178.0 must not have coupled them, so there is now a
  suite asserting each works alone: `can()` and the `can:` middleware with
  billing, flags and entitlements off (and no `plans` table in existence); plan
  gating and the `kinetix.plan` middleware with **spatie not even registered**;
  flags and `kinetix.feature` on their own; every gating share inert with all
  modules off; and the per-request state reset running without any module
  enabled or a single query.

## [0.178.0] - 2026-08-27

Gating. Kinetix ships four gating layers — feature flags, plan capabilities,
plan usage limits and role permissions — and each is fine on its own. The
trouble is the feature that sits behind several of them: the `&&` chain gets
re-typed in the controller, in the button and in the menu, the three drift, and
`false` can't tell the user whether to upgrade or to ask an admin. Meanwhile
every link in that chain was re-querying the `plans` table. Both are fixed.

### Added

- **Entitlements — the four gating layers, composed under one declared name.**
  A new opt-in module (`kinetix.entitlements.enabled`) that does not replace
  `<KinetixCan>`, `<KinetixPlanFeature>` or `<KinetixFeature>` — a single-layer
  gate should keep using them directly. It exists for the feature behind more
  than one:

  ```php
  KinetixEntitlements::define('alerts.discord')
      ->flag('discord-alerts')        // rolled out here?
      ->plan('alerts.discord')        // did this tenant buy it?
      ->limit('alerts', [Alerts::class, 'countFor'])   // room left?
      ->permission('alerts.manage');  // may this user do it?
  ```

  Layers evaluate in a fixed `flag → plan → limit → permission` order,
  short-circuiting at the first denial — which makes it **cheaper** than the
  chain it replaces, because the per-user check (the one that can run a policy,
  per row, in a table) never runs once a memoized tenant-level layer already
  refused. Every layer is optional; a layer you don't declare passes.
  `define()` is additive, so two providers can each contribute one.
- **Verdicts say WHICH layer refused.** `KinetixEntitlements::check()` returns a
  `Verdict` carrying a `DenialReason`, so one gate can hide, sell or refuse
  instead of greying everything out: a **flag** denial is a 404 (an unreleased
  feature should be indistinguishable from one that was never built, so its
  existence can't be probed), a **plan** or **limit** denial takes the upsell
  redirect to `kinetix.billing.upgrade_url`, and a **permission** denial is a
  plain 403. An undeclared name is denied — authorization fails closed — and
  logs a warning under `app.debug`.
- **`kinetix.entitled` middleware** — one alias in place of the
  `kinetix.feature:… + kinetix.plan:… + can:…` stack, and unlike stacking them,
  the response matches the layer that refused. Accepts several names
  (`kinetix.entitled:reports.view,billing.view`); all must allow.
  `KinetixEntitlements::authorize()` is the in-controller twin.
- **`<KinetixEntitled>` + `useKinetixEntitlement()`** (published): the frontend
  half, reading a new `kinetix_entitlements` Inertia prop. The `denied` slot
  receives `reason` / `isUpsell` / `remaining`, so a padlock, a "read only" hint
  and rendering nothing are all one component. With no `denied` slot nothing
  renders — the safe default for flag and permission denials. New docs page:
  [Entitlements](https://happones.github.io/kinetix/entitlements), plus a
  `kinetix-entitlements` Boost skill.
- **`kinetix:doctor` checks entitlements.** Declaring entitlements while
  `kinetix.entitlements.enabled` is false is an **error**: the server still
  enforces them, but the prop stays empty, so every frontend check silently
  denies and the gated UI just disappears with nothing in the logs. It also
  warns about a `->permission()` naming an ability neither Kinetix nor the Gate
  defines (denies for everyone), and about plan layers declared with billing
  off (skipped, so they gate nothing).
- **`Happones\Kinetix\Support\Memo`** — the WeakMap-backed per-request memo
  now behind every cached authorization verdict. Keyed by the subject **object**
  rather than an id, so entries are released with it and nothing leaks between
  requests under Octane or in a queue worker. `SuperAdmin` and `TeamOwner` were
  refactored onto it (each had its own copy of the pattern).

### Fixed

- **Plan gating no longer re-queries the `plans` table per question.**
  `HasPlan::currentPlan()` ran a query on *every* call, so `planAllows()`,
  `planLimit()`, `canUseFeature()` and each plan-gated feature flag cost one
  query apiece — a page gating a dozen things paid a dozen queries, per request,
  per tenant. Plans are now read from `PlanCatalog` (the table in memory, loaded
  at most once per request) and the resolved plan is memoized per billable:
  **48 gate calls now cost one query**, and creating 20 records through
  `EnforcesPlanLimits` costs one plan query instead of 20. Nothing about the
  resolution changed — only how often it runs.
- **`BillingManager::resolve()` no longer re-queries the team per call.** In a
  teams app the billable is looked up from the `{team}` segment or the
  subdomain, and `EnforcesPlanLimits` calls it on every model `creating` event —
  so a bulk insert paid one team query per row. Now memoized per user, keyed by
  host + team segment + tenancy mode so it can never cross tenants. A host
  `resolve_billable` callback is still called live (its dependencies are
  unknowable).
- **Plan edits invalidate the catalog through every write path.** Model events
  cover `save()`/`delete()`; a new `PlanQueryBuilder` covers bulk
  `Plan::query()->update()`, which fires no model events at all. Flushing the
  catalog also drops the resolved-plan memo, so a billable resolved before an
  edit can't keep answering from the old plan.
- **`kinetix.plan` and entitlement plan denials share one implementation**
  (`Billing\UpsellResponse`), so the upsell redirect can never behave one way
  in the middleware and another in the resolver.

### Changed

- **New config: `kinetix.billing.cache`** — the plan catalog is loaded at most once per
  request regardless. Setting `ttl` (seconds) adds a persistent layer on top for
  zero queries across requests; writes through the model flush it automatically.
  Leave `ttl` null (the default) if something outside Eloquent writes your plans
  — raw `DB::table('plans')` writes bypass the invalidation. On multi-server
  setups point `store` at a shared store.
- **New config: `kinetix.entitlements.enabled`** — enables the
  `kinetix_entitlements` Inertia prop. `KinetixEntitlements::allows()` and the
  `kinetix.entitled` middleware work either way.
- **Docs**: [Permissions](https://happones.github.io/kinetix/permissions) now
  states outright that plans and feature flags must stay **out** of model
  policies — a policy runs per *record* while a plan is a per-*tenant* answer,
  so putting one inside multiplies a constant cost by N rows, a `bool` can't
  produce an upgrade CTA, and the three layers invalidate on different clocks —
  and that policies must compare foreign keys rather than lazy-load relations
  (a table serializes its record actions per row). [Billing](https://happones.github.io/kinetix/billing)
  documents the plan catalog and its invalidation paths.
- **(published)** New `resources/js/components/KinetixEntitled.vue`,
  `composables/useKinetixEntitlement.ts`, new types in `types/kinetix.ts`, two
  new keys in all seven locales, and the `billing.cache` / `entitlements` blocks
  in `config/kinetix.php`. Re-publish with
  `php artisan vendor:publish --tag=kinetix-components --force` (and
  `--tag=kinetix-translations --force`), then merge the new config blocks.

## [0.177.2] - 2026-08-26

Help Center screenshots. The default serving path never let a browser cache a
capture, so every view of an article re-streamed every image through PHP and the
storage disk — and the fallback path answered `public`, offering authenticated
content to any shared proxy. Also: what the docs never said about whether the
images belong in git.

### Fixed

- **Help Center screenshots were never cached by the browser** (published
  config). The disk-served path — the default — inherited the session's
  `Cache-Control: no-cache, private`, so every view of an article re-streamed
  every capture through PHP, auth and the storage disk. An article with a dozen
  screenshots cost a dozen requests per reader per visit, forever.

  Worse, the two serving paths disagreed: the committed-PNG fallback came back
  `Cache-Control: public`, which invites a shared proxy or CDN to hold a
  capture belonging to an authenticated user — squarely against the module's own
  promise that screenshots never leave the authenticated route.

  Both paths now answer `private, max-age=<ttl>, must-revalidate` with an ETag
  and `Last-Modified`, and a conditional request gets a `304` instead of the
  bytes. New `kinetix.help.screenshots.cache_ttl` (default 86400; `0` opts out
  and still never says `public`). The validator is the file's mtime and size, so
  a recapture is served fresh even inside the window.
- **Screenshot embeds render `loading="lazy"`** (and `decoding="async"`). Every
  capture is a round trip through an authenticated PHP route, so an article full
  of them used to fire all of those requests before the reader had scrolled to
  any of them.
- **The screenshot capture directory now ignores its own contents.** Every
  directory Laravel keeps under `storage/framework` ships a `*` + `!.gitignore`
  pair, but `storage/framework/kinetix-help-screenshots/` was created bare — so
  captured PNGs were kept out of git only by whatever the host's root
  `.gitignore` happened to say, and `--keep-local` or an upload that failed
  halfway left binaries in a possibly-tracked path. An existing `.gitignore` in
  that directory is never overwritten.

### Documentation

- **Help Center: whether the images belong in git, answered.** The docs
  described both the disk and the commit-the-PNGs workflows without ever saying
  which to choose. There is now a comparison of the two on repo size, fresh
  deploys, recapture cost and reviewability — plus the trap the disk workflow
  hides: a **local** disk is per-machine, so a new server serves 404s until
  `kinetix:help-screenshots` runs there or the disk points at S3. Nothing warned
  you; the images simply didn't appear.


## [0.177.1] - 2026-08-25

Generator hygiene. Every `kinetix:make-*` stub produced a file that failed the
host's own `pint` on the very first run — starting with a missing trailing
newline, and, once checked with the real formatter, a handful more of the same
kind. Nothing a consumer receives via `vendor:publish` changed; the code these
commands generate did.

### Fixed

- **Scaffolded code no longer fails the host's own formatter on its first run.**
  Every `kinetix:make-*` stub is a heredoc, and a heredoc ends at its closing
  marker with no trailing newline — so every generated file tripped
  `single_blank_line_at_eof` the first time a host ran `pint`. Generated code
  that arrives already violating the project's standards is a poor first
  impression, and it was every generator, not one.

  All of them now write through a shared `WritesGeneratedFiles` helper, so the
  tail is normalized in one place instead of being remembered per stub.
  `InstallCommand`'s append/edit paths are untouched — they manage their own
  newlines against files the host already owns.

  Checking it properly with the real formatter turned up more of the same class,
  now fixed too: unordered imports in the table, form, infolist, exporter,
  importer and relation-manager stubs; an inline `\App\Models\Model::class`
  where an import belongs (importer, exporter, report); a stray 12-space indent
  on the relation manager's `$recordTitleAttribute` line; and trailing
  whitespace plus mis-aligned method chaining in the notification stub.

  The guard is `GeneratedScaffoldStyleTest`, which runs **Pint itself** over what
  every generator actually wrote — a per-rule assertion only catches the rule
  someone thought of. Repo tooling only; nothing a consumer receives via
  `vendor:publish` changed, though the code these commands generate does.


## [0.177.0] - 2026-08-25

Custom pages. A screen that is not a CRUD resource had no way to declare its
chrome from PHP: the header bar took a raw `KinetixAction[]` prop, the footer bar
had only just arrived, and there was no scaffold for a blank page at all. Now a
page's heading and both action bars are one object on the server, and its body
stays whatever Vue you want.

### Added

- **`Happones\Kinetix\Pages\Page` — a page's chrome, declared in PHP.** Not
  every screen is a resource: a dashboard, a POS terminal, a bulk-adjust form.
  Their bodies differ, but the chrome around them is always the same, and it
  belongs on the server where authorization, routes and translations already are.

  ```php
  class InventoryAdjustPage extends Page
  {
      protected ?string $heading = 'Adjust stock';
      protected bool $stickyFooter = true;

      protected function buildFooterActions(): array
      {
          return [$cancel, $post];   // primary LAST — the row reverses on mobile
      }
  }

  return inertia('Kinetix/InventoryAdjust', [
      'page' => InventoryAdjustPage::make()->record($item)->toArray(),
  ]);
  ```

  It declares **only** the chrome — heading, description and the two action bars
  — and nothing about the body, which is the point. `->record($model)` feeds
  every action's serialization, so `->url(fn ($record) => …)` and
  `->authorize()` receive it, and an action the user may not run is dropped
  **before it reaches the browser** rather than hidden in the client. `Page` is
  `Arrayable` + `JsonSerializable`, so it can be passed straight to an Inertia
  prop. New docs page:
  [Custom Pages](https://happones.github.io/kinetix/pages), plus a
  `kinetix-pages` Boost skill.
- **`<KinetixPageShell>`** (published): renders a serialized page — header bar,
  your content, footer bar — from one `page` prop, so the payload doesn't have
  to be unpacked by hand. A bar with nothing to show is not rendered
  (`alwaysFooter` forces a footer whose content comes from a slot), and the four
  slots forward to the corresponding bar. It is sugar over composing
  `<KinetixPageHeader>` and `<KinetixPageFooter>` yourself, which remains fully
  supported and is the better fit when the layout between them is unusual.
- **`kinetix:make-page`** — scaffolds a blank page: the `Page` class, a
  single-action controller, and a Vue page whose body is a placeholder to
  replace. It prints the route line to register, and normalizes the suffix
  (`InventoryPage` yields `InventoryPage`, never `InventoryPagePage`). Options
  `--sticky-footer`, `--no-controller`, `--no-view`, `--force`. Every generated
  file ends in a newline, so the scaffold passes the host's own Pint and ESLint
  on the first run.


## [0.176.0] - 2026-08-25

Page action bars. A page had a header bar and nothing at the other end — the
only `footerActions` in the package belonged to `Table` and rendered inside the
table's own card, and the scaffolded pages hand-wrote a Save/Cancel row inside a
form. A custom page whose body is your own component now gets the same
PHP-declared actions at the bottom as it already had at the top.

### Added

- **`<KinetixPageFooter>` — page-level footer actions** (published). A page had
  a header action bar and nothing at the other end: `footerActions` existed only
  on `Table`, where it renders inside the table's own footer card, and the
  scaffolded create/edit pages hand-wrote a Save/Cancel row inside
  `KinetixForm`'s slot — coupled to a form and not driven by `Action` objects at
  all. So a custom page whose body was your own Vue component had no way to
  declare footer actions from PHP.

  Both bars now take **only** `actions` (plus the header's heading/description),
  so anything can sit between them:

  ```vue
  <KinetixPageHeader heading="Inventory" :actions="headerActions" />
  <MyCustomThing />
  <KinetixPageFooter :actions="footerActions" sticky />
  ```

  `sticky` pins the bar with the shadcn footer chrome, using `position: sticky`
  rather than `fixed` **on purpose** — the bar stays part of the layout, so it
  never covers the last of the content and the page owes it no bottom padding.
  The row is `flex-col-reverse` below `sm` (the last action — the primary one by
  convention — lands on top, full width) and a right-aligned row above, matching
  the dialog shells' footers. `shortcuts` defaults to **off** here: a footer
  usually repeats actions the header already bound, and two handlers on one
  chord is a bug. Slots `before-actions` (a save state, a hint, a validation
  summary) and default.
- **`<KinetixActionBar>`** (published): the action row both page bars render
  through — dropdown groups, `requiresConfirmation()` modals, `->shortcut()`
  registration, per-button pending state, `viewType: 'link'` vs button, icon
  position. Previously that logic lived only inside `KinetixPageHeader`, so a
  footer would have meant a second copy of it. Props `actions` / `shortcuts` /
  `stack`, slots `before` / `after` — use it directly for an action row where
  neither page bar fits.

### Changed

- `KinetixPageHeader` now delegates its action row to `KinetixActionBar`
  (published). Its props, slots and rendered output are unchanged — the
  extraction exists so the header and the footer cannot drift apart.

### Fixed

- **The frontend suite no longer flakes under parallel load.** A different spec
  failed on each full run — always a 5s **timeout**, never an assertion: the
  timezone picker builds the full IANA zone list and the import mapping mounts
  two dozen Reka selects, and either passes alone in about a second yet exceeds
  the default timeout while 160 other files share the CPU. `testTimeout` is now
  20s. Repo tooling only — nothing a consumer receives via `vendor:publish`
  changed.


## [0.175.0] - 2026-08-25

Icons. Every icon in Kinetix is declared from PHP by name, and a name the
shipped map didn't know resolved to nothing — which on an `->iconButton()` meant
a button with no icon and no label either: present, focusable, clickable, and
completely invisible, with nothing thrown and nothing logged. There was also
nowhere to register a name the package doesn't ship except patching a published
file that every upgrade overwrites.

### Added

- **`registerIcons()` — the icon map finally has a registration point**
  (published). Every icon is declared from PHP by name, and a name the shipped
  map didn't know resolved to `null`. The only way to add one was to patch the
  published `useKinetixIcons.ts`, which `kinetix:upgrade --force` drops on every
  bump — and `doctor`'s advice for a drifted published file ("move it into a
  wrapper, a slot, or config") had no target here: there is no icon config key,
  no slot for a row action's icon, and 21 published components import the
  composable, so "wrap it" meant patching 21 files instead of one.

  ```ts
  // resources/js/app.ts — a file Kinetix never publishes
  import { Forklift } from '@lucide/vue';
  import { registerIcons } from '@/composables/useKinetixIcons';

  registerIcons({ forklift: Forklift });
  ```

  Icons are passed as **components, not strings**, so the host's bundler still
  tree-shakes — which is why there is deliberately no `kinetix.icons` config
  block, and why a registered name can come from any icon set or be a component
  of your own. A registration **overrides** a shipped name, making this also the
  supported way to swap an icon without editing a published component.
  `registeredIconNames()` lists everything resolvable, sorted, for a host test
  that asserts every name the app declares actually resolves. New docs page:
  [Icons](https://happones.github.io/kinetix/icons), plus a `kinetix-icons`
  Boost skill.
- **37 more icon names ship** (published): the ordinary vocabulary a
  line-of-business app reaches for on day one, rather than leaving every host to
  register the same list. Commerce (`store`, `printer`, `receipt`, `truck`,
  `banknote`, `hand-coins`, `shopping-basket`, `archive`), org
  (`building`, `building-2`, `briefcase`, `home`, `globe`, `crown`), status
  (`ban`, `shield`, `shield-check`, `lock-open`, `minus-circle`,
  `check-circle-2`, `user-check`, `snowflake`), actions/layout (`refresh-cw`,
  `arrow-left-right`, `history`, `more-horizontal`, `table`, `grid-3x3`,
  `file-text`, `help-circle`, `webhook`, `wrench`, `sparkles`, `heart`) and
  trades (`stethoscope`, `pill`, `utensils-crossed`).
- **`<KinetixCollapsible>`** (published): the shadcn-vue new-york-v4 Collapsible
  on Reka UI's `Collapsible*` — a real `<button>` with `aria-expanded`, and an
  actual height animation. (`height: auto` cannot be animated, so the keyframes
  interpolate to the height Reka measures and publishes as
  `--reka-collapsible-content-height`; they live in the component's own scoped
  style, so the animation never depends on the host having declared shadcn's.)
  Props `open` / `defaultOpen` / `title` / `summary` / `disabled` / `bare`,
  slots `default` / `trigger`. The import dialog's reading options were a
  hand-rolled `v-show` with no animation; they now use it, and so should any new
  disclosure. Verified in a browser by `npm run test:e2e:collapsible`.
- **`kinetix:doctor` names the escape hatch it knows about.** A drifted
  `useKinetixIcons.ts` now gets told about `registerIcons()` specifically,
  instead of generic advice that did not apply to it.

### Fixed

- **An action with an unknown icon name no longer renders an invisible button.**
  The renderers guarded on the NAME (`v-if="action.icon"`), not on the resolved
  component, so an unresolvable name rendered no icon — and on an
  `->iconButton()` no label either, because an icon button hides it. The result
  was a button that was present, focusable and clickable with nothing drawn in
  it; nothing threw and nothing logged. An icon button whose icon does not
  resolve now falls back to its **label** and gives up its icon-only sizing
  (`isIconOnlyAction()` is the one predicate the size variant, the
  `title`/`aria-label` and the label all agree on), and every other call site
  guards on the resolved component. In a development build, the first
  unresolvable name is logged with the fix — once per name, so a 500-row table
  does not flood the console.
- **The import dialog's reading options were misaligned** (published). The field
  grid used viewport breakpoints (`lg:grid-cols-4`), but the form lives in a
  dialog whose width does not follow the screen: on any wide monitor it squeezed
  four columns into ~720px, wrapping the labels and breaking the row's baseline.
  It now measures **its own** width with a container query — one row of three
  aligned fields where there is room, stepping down instead of wrapping — and
  the header-row checkbox moved to its own row, since a checkbox has no
  label-over-field stack to share a baseline with. Also: the mapping search no
  longer carries a placeholder that merely echoed its visible label, and the
  required-field marker sits against its label instead of a gap away.

### Changed

- The import wizard's "columns will be ignored" note is phrased for any count
  (the shipped catalogs have no plural-form convention), so it reads correctly
  for one column as well as for several.


## [0.174.0] - 2026-08-25

Imports, rebuilt for wide files and huge ones. A file with twenty or more
columns destroyed the dialog: everything — parse options, one select per target
column, a full-width preview table — lived in one unbounded panel, so the modal
grew past the viewport and stranded its own actions. Underneath, the queued job
read the **whole file into an array** before importing a single row, which a
million-row upload does not survive.

### Added

- **A three-step import wizard** (published). `KinetixImporter` is now
  **file → mapping → review**, with a step indicator, and each step is bounded:
  the mapping list scrolls inside the step instead of growing the dialog, so the
  layout is the same whether the importer has three target columns or fifty.
  The pieces live in `components/Importer/*` (`ImporterSteps`,
  `ImporterDropzone`, `ImporterOptions`, `ImporterMapping`, `ImporterPreview`)
  over a new `composables/useKinetixImporter.ts` state machine.
  - **Step 1** is a drop zone that is also a real file input (drag-and-drop is
    never the only way in), showing the chosen file and its size, and the
    **reading options collapsed** — with the current delimiter / header /
    omitted-lines settings still stated in the collapsed summary, so folded
    never means hidden.
  - **Step 2** is searchable, filterable to "unmapped only", resettable to the
    suggestions, counts progress (`18 / 24 fields mapped`), and **names the
    source columns the import would otherwise silently drop**.
  - **Step 3** summarises the import (file, rows, mapped fields, ignored
    columns) before anything is queued.
- **The dialog sizes itself to the file** (published). Under the default
  `layout: 'auto'`, `KinetixImportModal` promotes the **same** `KinetixModal` to
  full screen once the parsed file exceeds `fullscreen_threshold` columns (12) —
  resized, not remounted, so a mapping the user already fixed survives it.
  `'modal'`, `'fullscreen'` and `'sheet'` pin one surface; `'sheet'` is an
  explicit choice only, because swapping shells mid-flow would unmount the
  wizard and lose the file.
- **`fullscreen` on `KinetixModal`** (published): the panel takes the viewport
  and hands its remaining height to the body, for content that needs the room
  rather than content that is merely long. Existing modals are untouched.
- **A file that lines up needs no mapping step.** `Importer::isExactMatch()` is
  true when every target column found a header *and* every non-blank header was
  claimed — always the case for a file filled in from the downloadable template
  — and the wizard goes straight to review, saying so. It deliberately fails
  when a source column goes unclaimed, since that column's data would be
  dropped; the mapping step names those columns instead.
- **Per-importer dialog settings**: `$preview`, `$previewRows`,
  `$previewColumns`, `$layout`, `$fullscreenThreshold` and `$maxUploadSize`,
  each falling back to a new `kinetix.imports` config block **(published
  config)**. `settings()` serialises them, and they ride both the
  `open-importer` event (so the shell can size itself before a file exists) and
  every preview payload.
- **The sample table is bounded on both axes**: `preview_rows` (10) rows —
  which is also the reader's ceiling — and `preview_columns` (8) columns, with
  the rest behind a *"show N more columns"* toggle and the horizontal scroll
  kept inside the table's own container so the dialog never scrolls sideways.
  `preview => false` maps the columns without showing (or parsing) any cells.

### Fixed

- **A large import no longer loads the file into memory.** `ImportProcessor`
  called `FileReader::read()` with no limit and chunked the resulting array, so
  peak memory scaled with the row count — a million-row file was a fatal error,
  not a slow import. The job now consumes `FileReader::stream()`, a generator,
  and holds one `chunkSize()` chunk at a time. Failed rows are written to the
  downloadable CSV **as they fail** instead of being collected, so a wholly
  mismatched file doesn't reproduce the same problem on the way out.
- **Previewing no longer parses more than it shows.** The reader stops at the
  row limit, so sampling 10 rows costs 10 rows regardless of file size, and
  spreadsheets are read in **windows** (`RowWindowFilter`, re-opening the file
  per window) instead of materialising every cell — the old path called
  `toArray()` on the entire sheet just to slice ten rows off the front.
- **Counting rows no longer reads the file twice.** CSV rows are counted by
  scanning newlines in 1 MB blocks, and a spreadsheet reports its own row count
  through `listWorksheetInfo()` with no cells loaded. The count is documented
  for what it is: a cheap label for the dialog, not a contract (a field
  containing a literal newline counts more than once) — the import itself
  streams the real records.
- **The upload ceiling is enforced.** `imports/upload` had no size limit at all;
  it now validates against the importer's `maxUploadSize` (100 MB by default),
  and resolves *and authorizes* the importer **before** validating the file, so
  an unauthorized caller never gets as far as storing an upload.
- **Accessibility of the import dialog**: every mapping select has a real
  `KinetixLabel`, required-but-unmapped selects are `aria-invalid`, parse errors
  are `role="alert"` and announced, the preview table has a `<caption>` and
  `scope` on every header, and the step indicator is an `<ol>` with
  `aria-current="step"`. Actions route through `KinetixButton`, so the pending
  state and double-click protection match the rest of the toolkit.

### Changed

- **A spreadsheet's FIRST worksheet is the one read** (previously whichever
  sheet the workbook marked active). Windowed reading needs a deterministic
  sheet, and an import file is single-sheet in practice.
- `ImportPreviewData` gained `settings` and `isExactMatch`; `ImportAction`'s
  `open-importer` detail gained `settings` (the `template` key is unchanged).
  `KinetixImporter` gained `settings` and `surface` props and
  `update:columns` / `started` / `cancel` emits; its `template` prop still works
  on its own.


## [0.173.1] - 2026-08-23

Internal development skill only — nothing a consumer receives via
`vendor:publish` changed.

### Fixed

- **Dev skill: the "there is no `KinetixButton`" rule was stale.** The internal
  development skill still recorded buttons as class strings only — a settled
  decision that `KinetixButton` superseded months ago — so an agent reading it
  would hand-roll `buttonVariants()` for a submit button and lose the pending
  state (spinner, `aria-busy`, double-click protection). The rule now states the
  real contract: `KinetixButton` for anything that fires a request,
  `buttonVariants()` for elements that are not a `<button>` and for controls
  that never go pending. What still holds is kept intact (no host
  `@/components/ui` imports, no parallel UI kit for fields/badges/cards, no
  `KinetixInput`), and three stale `@/composables/useShadcnVariants` paths now
  name the actual composable, `useKinetixShadcnVariants`. Internal tooling only
  — nothing a consumer receives via `vendor:publish` changed.

## [0.173.0] - 2026-08-23

Dialog shells. A long form in a modal could strand its own content off screen:
the shell had no bound of its own, so `scroll-body` was the only thing keeping a
tall panel reachable — without it the panel grew past the viewport with its
title and its footer actions off screen and nothing left to scroll. The shell
now scrolls itself, every scroller Kinetix owns inside a dialog moved to the
shadcn `ScrollArea`, and the surfaces that host long forms pin their actions.

### Fixed

- **Modals: a long form could strand its own content off screen (published).**
  The dialog shell had no bound of its own, so `scroll-body` was the only thing
  between a tall panel and unreachable content: without it the panel grew past
  the viewport and its title, first fields and footer actions sat off screen
  with nothing left to scroll. The shell now scrolls itself — the fixed wrapper
  is a scroll container and the centering row carries `min-h-full`, so a panel
  taller than the viewport scrolls whole instead of overflowing. `scroll-body`
  goes back to being what it reads like: the opt-in for the pinned
  header/footer layout. Affects every `KinetixModal` host, the simple-resource
  record modals and relation-manager pickers included.
  (`KinetixModal.vue`, `KinetixSheet.vue`)

### Changed

- **Modal and sheet bodies scroll in a shadcn `ScrollArea` (published).** The
  `scroll-body` layout and the sheet body both use the `ScrollArea` primitive
  instead of a raw `overflow-y-auto`, so every scroll surface in the package
  carries the same overlay scrollbar — parked in the panel's padding gutter
  rather than on top of the fields. `KinetixSheet` no longer scrolls its whole
  panel, so its footer stays pinned; the relation-manager record picker's
  option list moved to the same primitive.
- **The simple-resource record modal pins its actions (published).** Cancel and
  Save moved out of the form body into the modal's footer (wired to the form by
  the native `form` attribute, as the relation-manager picker already does), so
  a long schema scrolls under actions that stay put instead of scrolling them
  away. (`KinetixTable.vue`)
- **`KinetixAnnouncementManager` and `KinetixUpgradeModal` pin their footers
  (published).** Both host a body that can outgrow the panel, so their Save /
  upgrade actions now stay visible while the body scrolls.
- **Calendar event details rides the shared shells (published).** The modal
  presentation was a hand-rolled panel — no bound, no focus trap, no Escape,
  no `aria-labelledby`. Modal and sheet now share one body on `KinetixModal` /
  `KinetixSheet`, so the details surface can't drift between the two.

## [0.172.0] - 2026-08-16

Spotlight hardening, from a review of the module running 18 sources on a
multi-tenant platform. One finding breaks tenant isolation silently; three bite
under ordinary typing; the rest decide how the module scales.

> **Action required if you index a tenant-scoped model with Scout.** `->query()`
> now scopes the Scout path as well, which is the fix — but the engine still
> spends its buffer before that filter runs, so a source whose index holds every
> tenant's rows will return fewer results than its limit until you add
> `->scoutWhere([...])`. See [Scout & multi-tenancy](https://happones.github.io/kinetix/spotlight#scout-multi-tenancy).

### Fixed

- **Spotlight: a Scout source ignored its own tenancy scoping.** `->query()` is
  the seam a multi-tenant host binds a source to the active team with, and it
  was honored on the `LIKE` branch and dropped on the Scout one. So the moment a
  model adopted `Laravel\Scout\Searchable` — a change usually made in another
  file, for an unrelated reason — every tenant's records became searchable by
  every other tenant. No exception, green build, correct-looking UI; the only
  remaining defence was a `view` policy that may not exist and may not check
  tenancy. Under Scout the engine now only **proposes** candidates: they are
  hydrated through `->query()`, so a row it excludes cannot reach the palette,
  and the engine's relevance order is re-imposed afterwards. Pair it with the
  new `->scoutWhere()` (below) so the engine's buffer is spent on rows that
  survive the scope — constraining only the hydration is safe but returns fewer
  results than the limit.
- **Spotlight: `spotlight.limit` was config nothing read.** The published key
  did nothing; the per-source limit was a hardcoded 5, changeable only via
  `->limit()`. A documented env var that silently does nothing is worse than no
  knob at all **(published: `config/kinetix.php`)**.
- **Spotlight: responses landed out of order.** The palette debounced and then
  assigned whatever resolved, with no cancellation — so when typing outran the
  round-trip, the response for `emp` could land after the one for `empleado` and
  win, showing hits for a query the reader had already replaced, and doing it
  more often exactly as load rose. Each search now aborts the one before it;
  `search()` resolves to `null` when superseded and the palette skips the paint
  **(published: `useKinetixHttp.ts`, `useKinetixSpotlight.ts`,
  `KinetixSpotlight.vue`)**.
- **Spotlight: the per-record policy pass silently under-filled.** It fetched a
  fixed `limit * 3` buffer and rejected inside the loop, so a source whose
  policy rejected more than two thirds returned fewer results than the limit
  while matching, visible records went unshown — with nothing signalling the
  truncation. It now walks pages until the limit is filled or the result set is
  genuinely exhausted (five pages max), and the database path orders by key so
  paging can't repeat or skip rows.
- **Spotlight: `loading` was exposed and never rendered.** During a fan-out
  across many sources the palette showed its empty state, so an in-flight search
  was indistinguishable from one that found nothing. It now shows three distinct
  states — searching, keep typing, no results **(published:
  `KinetixSpotlight.vue`, 2 translation keys × 7 locales)**.
- **Spotlight: source discovery re-scanned the filesystem per search.** The
  registry is a singleton but `sources()` memoized nothing, so every keystroke
  that survived the debounce walked the discovery directory and reflected every
  file in it. The class-name scan is memoized; the **instances are deliberately
  not**, because a source reads request state when it is built (the active
  locale for its group heading, the current tenant for its query).

### Added

- **Spotlight: the search endpoint is rate limited.** One request fans out to
  every authorized source, so a held-down key was an unbounded multiplier on
  database load from any authenticated user. `spotlight.throttle` (default
  `'60,1'`, `null` removes it) **(published: `config/kinetix.php`)**.
- **Spotlight: `spotlight.min_chars` (default 2).** A single character is the
  most expensive query the module can produce — `%a%` matches nearly every row
  of every source — and it is the first thing every user types. Enforced in the
  model sources *and* in the palette, which reads the value from the shared
  config so the two can't disagree; the cheap in-memory `SpotlightLink`s still
  answer short and empty queries as before **(published: `config/kinetix.php`,
  `types/kinetix.ts`, `KinetixSpotlight.vue`)**.
- **`SpotlightResource::scoutWhere([...])`** — engine-side filters for the Scout
  driver, so the buffer is spent on rows the source may actually return.
- **`SpotlightResource::trustQuery()`** — declare `query()` authorization-complete
  and skip the per-record `view` pass. A source scoped by a Resource's own query
  has usually already answered the question, and the pass costs a policy call —
  often a query of its own — per candidate row.
- **`->priority(int)` on sources** (via the new optional `HasSpotlightPriority`
  interface, so custom `SpotlightSource` implementations keep working) —
  deterministic group order instead of registration order, which was effectively
  arbitrary and free to change between deploys.
- **`kinetixFetch` accepts `signal?: AbortSignal`**, with `isKinetixAbort(error)`
  to tell a superseded request from a real failure. Every Kinetix composable
  fetches through this helper, so cancellation is now expressible anywhere
  **(published: `useKinetixHttp.ts`)**.
- A **"Scaling profile of the `LIKE` driver"** section in the Spotlight docs:
  `%term%` applies no index, but a source query that filters an indexed tenant
  column first confines the scan to that tenant's slice — so cost tracks your
  largest single tenant, not the platform's total row count. That is the number
  that says when to move to Scout.

## [0.171.1] - 2026-08-16

Documentation only — nothing a consumer receives via `vendor:publish` changed.

### Added

- `onboarding-checklist-sidebar-collapsed` gallery specimen: the same mock rail
  expanded and collapsed side by side, the second one carrying shadcn's real
  `group` + `data-collapsible="icon"` contract — so the "it folds away with the
  rail" claim is demonstrated by rendering rather than asserted in prose. Both
  sidebar specimens now pin their footer to the bottom of a fixed-height rail,
  the way a real sidebar behaves.

## [0.171.0] - 2026-08-15

The onboarding checklist stops paying for itself on every page: its state rides
on the Inertia payload, and reading it no longer writes a row.

### Changed

- **The onboarding checklist rides on the page payload instead of a request per
  mount.** It fetched on mount, which was one round-trip per page load for the
  dashboard card — and one per *navigation* for the new sidebar variant, which
  lives in the layout and is therefore mounted on every page, for a list that
  changes a handful of times in an account's lifetime. The new
  `kinetix_onboarding` shared prop carries the whole checklist, so the component
  renders from the first paint with no request and no pop-in.
  `onboarding.share` (default `true`) turns it off and restores the old
  fetch-for-yourself behaviour. `useKinetixOnboarding()` is unchanged for
  callers: `load()` becomes a no-op when the payload is there, `load(true)`
  forces a refetch, and a ticked step or a dismissal wins over the payload until
  the next Inertia response. The cost to know about: every `completedUsing`
  callback now runs on **every** request, not only where the checklist is
  mounted — keep them cheap **(published: `useKinetixOnboarding.ts`,
  `types/kinetix.ts`, `config/kinetix.php`)**.

### Fixed

- **Reading the onboarding checklist wrote a row.** `OnboardingManager::for()`
  resolved its progress with `firstOrCreate`, so merely *looking* at the
  checklist created a `kinetix_onboarding` row — harmless when only the endpoint
  called it, a write on every account's first page view now that the state is
  shared on every response. It resolves with `firstOrNew`; the row is written
  the first time the user completes a manual step or dismisses the checklist.

## [0.170.0] - 2026-08-15

The onboarding checklist gets a second shape — a condensed block for the
navigation rail, so the remaining steps travel with the user. Announcements
gain an authoring UI, an expiry date, and a place on the page payload instead
of a request per mount.

### Fixed

- **The header triggers didn't match each other.** Every one of them is meant to
  be the same `outline` + `icon-sm` button, but the **notification bell** was a
  `ghost` variant (borderless, next to four bordered buttons) and the
  **spotlight trigger** hand-rolled a 36px borderless square when collapsed — so
  on a phone, or any narrow header, two of six controls looked like a different
  control and sat 4px taller than the row. Both now build on the shared recipe
  **(published: `KinetixNotificationTrigger.vue`,
  `KinetixSpotlightTrigger.vue`)**.
- **The two unread badges were different sizes.** The bell's pill and the
  megaphone's were styled independently (18px vs 16px, different offsets and
  cutoffs) even though they sit side by side. Both now use
  `triggerCountBadgeClass` — one recipe, exported from
  `useKinetixShadcnVariants` — and are `aria-hidden`, with the count spoken by
  the button's own label instead of as a loose number **(published:
  `useKinetixShadcnVariants.ts`, `KinetixNotificationTrigger.vue`,
  `KinetixAnnouncements.vue`)**.
- **The onboarding checklist announced its progress as a bare number.** Its
  progress bar had no accessible name and no `aria-valuetext`, so a screen
  reader read "33" with nothing to attach it to, and a completed step was
  marked only by a strike-through — a purely visual signal. Both variants now
  name the bar, spell its value out ("1 of 3 complete"), hide the decorative
  icons from the accessibility tree, and carry an `sr-only` "Completed" /
  "Not completed" on every row **(published: `KinetixOnboardingChecklist.vue`
  and its two variant components)**.
- The `announcements_unread_count` translation key is now **`unread_count`** —
  the notification bell uses the same string, and the key was scoped to the
  wrong feature **(published: translations)**.

### Added

- **The onboarding checklist can live in the sidebar.** It only ever had one
  shape — a full-width card — which meant picking a page to put it on and
  accepting that a user who lands anywhere else never sees the steps they have
  left. `<KinetixOnboardingChecklist variant="sidebar" />` renders the same
  checklist, the same steps and the same progress row as a condensed block
  sized for the starter kit's navigation rail: a terse `1 of 3` counter and a
  hairline bar instead of the heading, no step descriptions, an `×` for
  dismiss, and rows where the leading circle ticks a manual step off while the
  rest of the row is the step's CTA link — both affordances, no control nested
  inside another. It carries shadcn's own
  `group-data-[collapsible=icon]:hidden`, so a rail collapsed to icons drops it
  rather than squeezing it, and the class is inert outside a sidebar. The
  default stays `variant="card"` **(published:
  `KinetixOnboardingChecklist.vue`, `Onboarding/OnboardingChecklistCard.vue`,
  `Onboarding/OnboardingChecklistSidebar.vue`, 4 translation keys × 7
  locales)**.
- **`<KinetixAnnouncementManager>`: announcements without a deploy.** The
  feature was publish-from-code only — `KinetixAnnouncements::publish()` from a
  seeder or a tinker session — so every "heads up, maintenance on Sunday" went
  through an engineer. The manager is the authoring side: write, schedule, edit
  and delete from a page in the app, with drafts (no publish date) and
  scheduled entries (a future one) listed alongside the published ones. Gated
  by the new **`manageKinetixAnnouncements`** ability, which defaults to
  `local` only, so nothing can be published to production before the host
  decides who may. New endpoints `GET announcements/manage`, `POST
  announcements`, `PUT`/`DELETE announcements/{id}`; a platform-wide entry is
  read-only inside a team (403 — it belongs to every tenant), and deleting an
  announcement takes its banner dismissals with it **(published:
  `KinetixAnnouncementManager.vue`, `useKinetixAnnouncements.ts`,
  `types/kinetix.ts`, 14 translation keys × 7 locales)**.
- **`expires_at`: an announcement can now end.** "Maintenance on Sunday" used
  to sit in the feed forever, and a tenant's list only ever grew. Past its
  expiry an entry leaves every feed, banner and unread count on its own; `null`
  (every existing row) never expires, so nothing changes for what's already
  published. Settable from the manager UI, from
  `KinetixAnnouncements::publish(..., $expiresAt)` and via the API, which
  rejects an expiry before the publish date **(published:
  `KinetixAnnouncementManager.vue`, `types/kinetix.ts`, 3 keys × 7 locales)**.
- **The feed's size is configurable and bounded.** `?limit=` (ceiling 50) and
  `announcements.feed_limit` (default 20) replace the hardcoded 20. No cursor:
  a "what's new" feed is the last handful of entries, not an archive — and with
  expiry doing its job, old news stops piling up **(published:
  `config/kinetix.php`)**.
- **Announcements ride on the page payload instead of a request per mount.**
  Both the header trigger and the banner fetched on mount, so an app whose
  layout is re-created per page paid a round-trip **per navigation** for a feed
  that changes weekly. The new `kinetix_announcements` shared prop
  (`{ unread, bannerLimit, banner }`) feeds both: the trigger renders its badge
  from the payload and loads the list only when the popover is opened (once,
  not per open), and the banner hydrates from it unless narrowed with `levels`
  or a non-default `limit`. `announcements.share` (default `true`) turns it off
  and restores the old fetch-for-yourself behaviour **(published:
  `useKinetixAnnouncements.ts`, `KinetixAnnouncements.vue`,
  `types/kinetix.ts`, `config/kinetix.php`)**.
- `header-controls` / `header-controls-narrow` gallery specimens (the whole
  trigger strip in one shot, wide and sub-`sm`) plus a scan test pinning the
  shared button recipe — the drift above was invisible in each component's own
  tests, and only showed up side by side.

## [0.169.0] - 2026-08-11

Announcements grow a second face — an in-page banner instead of a header
popover — and stop leaking read state between a user's teams.

### Added

- **`<KinetixAnnouncementBanner>`: announcements where the work happens.** An
  alert-styled surface that shows one entry at a time and rotates through the
  rest: arrows, dots, an explicit pause button and left/right keys. Rotation
  pauses on hover and on keyboard focus, and is off entirely under
  `prefers-reduced-motion` (the manual controls stay). Props: `limit` (default
  3), `levels`, `autoplay` (ms, `0` = no clock), `dismissible`, `class`.
  Announced as a carousel region with a per-slide position label, and the live
  region is only polite while the clock is stopped — auto-rotation never
  interrupts a screen reader **(published:
  `KinetixAnnouncementBanner.vue`)**.
- **`position="fixed-top"`: the same banner pinned to the viewport**, above the
  page and below Kinetix's overlays (a modal still covers it), for the notice
  everyone has to see whatever page they're on. It publishes its measured
  height — which changes as entries wrap — as
  `--kinetix-announcement-banner-height` on `<html>`, so a layout can reserve
  the space with `padding-top: var(--kinetix-announcement-banner-height, 0px)`
  and get it back the moment the banner is dismissed. `fixedWidthClass`
  (default `max-w-3xl`) sizes the bar; the slide-in is skipped under
  `prefers-reduced-motion` **(published: `KinetixAnnouncementBanner.vue`)**.
- **Dismissing is per announcement, and persisted.** Closing a banner hides
  *that* entry for that user on every device — the feed's single "I read
  everything" timestamp could not express this. New
  `kinetix_announcement_dismissals` table, `GET {prefix}/announcements/banner`
  (`?limit=`, `?levels=`) and `POST {prefix}/announcements/{id}/dismiss`, which
  resolves through the team-scoped query, so another tenant's id is a 404.
  `AnnouncementManager::banner()` / `dismiss()`;
  `useKinetixAnnouncementBanner()` → `{ announcements, loading, load, dismiss }`
  **(published: `useKinetixAnnouncements.ts`)**.
- **New config** `announcements.banner_limit` (default 3, server ceiling 10) —
  the default rotation length when the component doesn't pass its own
  **(published: `config/kinetix.php`)**.
- **11 new i18n keys × 7 locales** (`announcements_level_*`, `_previous`,
  `_next`, `_dismiss`, `_pause`, `_play`, `_slide_position`, `_go_to`,
  `_unread_count`) **(published: translations)**.

### Fixed

- **Multi-tenant: reading one team's feed cleared every team's badge.** Read
  state was ONE row per user, so a user in two teams could open team A's feed
  and have team B's unread count drop to zero without ever seeing it. It is now
  one row per (user, team), plus a `team_id` NULL row for the platform-wide
  entries — read once, read everywhere, instead of following the user from team
  to team. Existing rows stay NULL, so nothing re-appears as unread after the
  upgrade; `kinetix:doctor` flags the table when the column is missing.
- **The feed had no index to sort on.** `where team_id = ? or team_id is null
  order by published_at desc` was served by two single-column indexes, leaving
  the sort to the database. Added a composite `(team_id, published_at)` index.
- **The feed endpoint ran the same read-state query twice** (`feed()` and
  `unreadCount()` back to back); it is now resolved once per request.
- **The announcements popover ignored the app's language.** The level badge
  printed the raw slug (`feature` in a Spanish feed) and dates were formatted in
  the *browser's* locale, not the app's. Both now go through the shared
  `useKinetixAnnouncementFormat()` **(published: `KinetixAnnouncements.vue`,
  `useKinetixAnnouncements.ts`)**.
- **Popover a11y**: the "new" dot carried an `aria-label` on a generic `<span>`
  (which screen readers ignore) — it is now `aria-hidden` with an `sr-only`
  label inside the heading; the trigger's label states what the badge counts
  instead of leaving it as a bare number; and the feed scrolls through the
  `ScrollArea` primitive rather than a raw `overflow-y-auto`
  **(published: `KinetixAnnouncements.vue`)**.
- The `Alert` primitive accepts a `role` override (default still `alert`), so a
  surface that rotates or is always present doesn't have to be an assertive live
  region **(published: `primitives/Alert.vue`)**.

### Upgrading

```bash
php artisan vendor:publish --tag=kinetix-announcements-migrations --force
php artisan migrate
```

Three additive, idempotent migrations: `team_id` on the views table, the
dismissals table and the feed index.

## [0.168.1] - 2026-08-10

### Fixed

- **Billing: an empty string is no longer mistaken for a Stripe id.** Every
  identifier check in the billing module went through `!== null`, so a
  `stripe_id` (or price, or payment method) of `''` — what a form default, a
  CSV import or a `fill()` routinely leaves in a column — was treated as a real
  value and only failed deep inside the Stripe API call:
  - `ensureStripeCustomer()` believed a blank `stripe_id` was a customer and
    skipped creation, breaking every later call. It now creates the customer —
    clearing the blank id first, because Cashier's own `hasStripeId()` is a
    plain null check and `createAsStripeCustomer()` would otherwise throw
    `CustomerAlreadyCreated` and leave the billable permanently stuck. New
    `BillingManager::hasStripeCustomer()` exposes the stricter check.
  - `HasPlan::currentPlan()` matched a blank subscription price against the
    plan table, so plans whose price columns were seeded as `''` all matched
    and **silently granted the wrong plan's features**. A blank price now
    matches nothing.
  - A blank `payment_method` is treated as "none given" (`subscribe()` takes
    the no-card path instead of sending `''` to Stripe), and
    `addPaymentMethod('')` fails immediately with a clear message.
  - `Plan::stripePriceId()` returns `null` for a blank column, so `subscribe()`
    reports "plan has no Stripe price id for this cycle" instead of forwarding
    an invalid id; a blank subscription price is reported as `null` in
    `subscriptionData()`, and a blank `trial_plan` slug no longer queries.

## [0.168.0] - 2026-08-10

The Help Center becomes properly multilingual: the manual now follows the
reader's language live, says which language they're actually reading, and
costs no file reads to search.

### Added

- **The language is part of the request**: every help endpoint accepts
  `?locale=` — validated against the locales the manual is authored in
  (`help.locales`, else the Locale module's, else the variants found on disk),
  so untrusted input can neither pick files nor widen the cache keyspace — and
  answers with `Content-Language` + `Vary`. The URL now varies per language, so
  no browser or CDN cache can serve one language's payload to another.
- **Per-article language switcher**: an article payload carries `locale`,
  `requestedLocale`, `isFallback` and `availableLocales`, and
  `<KinetixHelpArticle>` renders chips to read a single article in another
  language without changing the app's locale (`hide-language-switcher` opts
  out) **(published: `KinetixHelpArticle.vue`, `types/kinetix.ts`)**.
- **Untranslated content is marked, never silently swapped**: the article body
  carries its real `lang` (plus `dir="auto"`) with a notice naming the language
  shown, and index/search entries get a language badge and their own `lang`
  attribute — so a screen reader stops reading English as if it were Spanish
  **(published: `KinetixHelpCenter.vue`, `KinetixHelpArticle.vue`)**.
- **New config**: `help.locales`, `help.fallback_locale` (the language the base
  `.md` files are written in, and the last resort before them),
  `help.hide_untranslated` (strict mode: an article with no variant in the
  active language disappears from the index, search and its own URL) and
  `help.cache.strategy` (`fingerprint` | `ttl`) **(published:
  `config/kinetix.php`)**.
- **Localized screenshots**: `kinetix:help-screenshots --locale=es` stores a
  capture set under `{path_prefix}/{locale}/`, and embeds resolve it for
  articles written in that language, falling back to the shared capture — the
  markdown never changes.
- **`kinetix:help-status`**: translation coverage per article and locale, with
  `--strict` for a CI gate and `--locale` to narrow the report.
- **`kinetix:make-help-page --locale=es [--from=slug]`**: scaffolds the missing
  variants with the front matter verbatim (permissions and ordering must not
  drift between languages) and the heading skeleton with TODO markers.
- 3 new translation keys (`help_translation_missing`, `help_read_in`,
  `help_untranslated`) across all seven locales **(published)**.

### Fixed

- **The Help Center kept the previous language after a switch**: it fetched
  only on mount, and an Inertia reload re-renders the page component without
  re-running `onMounted`, so the index and the open article stayed in the old
  language until a full page load. `useKinetixHelp` now watches the active
  language and re-fetches **(published: `useKinetixHelp.ts`)**.
- **Heading anchors erased non-Latin headings**: the TOC slug used an
  ASCII-only rule, so `Configuración` lost letters and Cyrillic/CJK/Arabic
  headings collapsed to identical ids (`section`, `section-1`, …), breaking
  every deep link. Slugs are now Unicode-aware, folding diacritics on Latin
  text only (an Arabic combining mark changes the letter, it doesn't decorate
  it), and repeated headings dedupe as `-2`, `-3` **(published:
  `useKinetixHelpToc.ts`)**.

### Changed

- **Search stopped re-reading the manual**: each locale's articles are built
  once per request into an index holding both the metadata and the plain-text
  search corpus, so a query costs zero file reads (it previously re-read and
  re-parsed every article, twice, on every keystroke). The index memo is keyed
  on the files' mtimes so a long-lived worker can't serve a stale manual, and
  `HelpManager` is now a singleton shared by the endpoints and the Spotlight
  source.
- `useKinetixHelp` caches payloads per language client-side (switching back and
  forth costs no request); `clearKinetixHelpCache()` drops them **(published:
  `useKinetixHelp.ts`)**.
- Dev-only: the gallery gained Help Center specimens, and `docs/help-center.md`
  documents the whole translation workflow with light/dark screenshots.

## [0.167.0] - 2026-08-10

An optional plan-lock UI for the billing suite: the padlock every SaaS grows —
in a card, over a panel, in a banner or beside a menu item — plus the upgrade
dialog behind it. Hiding a plan-locked feature and padlocking it are now both
one-liners on the same dot-paths.

### Added

- **`<KinetixPlanLock>` — the plan padlock (billing UI, opt-in)**: one
  component for every way a plan-locked feature is presented, gated on the
  same dot-paths the server enforces (`feature` / `limit` + `count`). Four
  presentations via `variant`: `card` (dashed lock card replacing the content
  — what `<KinetixPlanGate>` renders), `overlay` (the content stays visible
  but blurred, dimmed and `inert` under a centred lock), `banner` (row-shaped
  upsell strip) and `badge` (the content dimmed with a padlock appended, any
  click opening the upgrade dialog instead of navigating — sidebar items, tab
  triggers). Copy is prop-driven (`featureName`, `title`, `description`,
  `ctaLabel`, `badgeLabel`) with translated defaults, and `#locked` replaces
  the lock UI entirely (receives `remaining` + an `open()` callback). A lock
  with no `feature`/`limit` prop is an unconditional upsell **(published:
  `KinetixPlanLock.vue`, `Billing/PlanLockPanel.vue`,
  `Billing/PlanLockCta.vue`)**.
- **`<KinetixUpgradeModal>`**: the shared upsell dialog the locks open (built
  on the `KinetixModal` primitive), also usable standalone via
  `v-model:open` + `feature-name`. Without an upgrade URL configured, no CTA
  renders anywhere — a lock never ships a dead-end button **(published:
  `KinetixUpgradeModal.vue`)**.
- **App-wide lock defaults**: new `kinetix.billing.lock` config block
  (`variant`, `modal`, `blur`, `badge_label`, each with a
  `KINETIX_BILLING_LOCK_*` env) shared to the SPA as `kinetix_billing.lock`,
  so a single decision applies to every lock while per-instance props still
  win **(published: `config/kinetix.php`, `types/kinetix.ts`)**.
- 5 new translation keys (`plan_locked_feature`, `plan_locked_hint`,
  `plan_upgrade_modal_title`, `plan_upgrade_modal_body`,
  `plan_upgrade_dismiss`) across all seven locales **(published)**.

### Changed

- **Plan gating is evaluated in one place**: the new `useKinetixPlanAccess()`
  helper in `useKinetixPlan()` is now the single implementation of "does this
  plan allow it?" — `<KinetixPlanFeature>` uses it, and `<KinetixPlanGate>`
  became a thin `<KinetixPlanLock variant="card">` wrapper (same props, same
  `#locked` slot, same CTA behaviour, no migration needed) **(published:
  `useKinetixPlan.ts`, `KinetixPlanFeature.vue`, `KinetixPlanGate.vue`)**.

### Documentation

- `docs/billing.md` gained a padlock section (variant table, prop table, config
  block, `#locked` slot) with light/dark screenshots of all four presentations,
  plus a "hide it or padlock it — your call" section spelling out that both
  behaviours are first-class and that neither replaces server-side enforcement.
- Dev-only: `npm run screenshots -- <name>` now accepts name filters instead of
  always recapturing the entire gallery.

## [0.166.0] - 2026-08-07

Drop-preview feedback across every drag surface, a kanban board reactivity
fix, and an enums documentation pass.

- **Drop-preview ghosts (kanban + calendar)**: while a drag is in flight, the
  hovered drop target now previews the landing spot with a dashed ghost
  placeholder labelled with the dragged item's title — kanban columns (at the
  end of the column, where the card lands; suppressed in the card's own column
  and in virtualized columns) and calendar month cells, all-day banner and
  hour slots. Built on a new shared `KinetixDropGhost` primitive (aria-hidden,
  pointer-transparent, `prefers-reduced-motion`-aware) **(published:
  `KinetixDropGhost.vue`, `KinetixKanban.vue`, `Kanban/KanbanColumn.vue`,
  `KinetixEventCalendar.vue`, `useKinetixCalendarEventMove.ts`)**.
- **Live-preview reorder (tables + media library)**: new generic
  `useKinetixListReorder` composable — live preview under the pointer, a
  single commit on drop, revert on a cancelled drag. Table row reordering now
  wraps it (`useKinetixTableReorder`): the in-flight row renders as a
  translucent preview of its landing position, and an Escape/out-of-bounds
  drag reverts instead of leaving an unpersisted order. The media library
  grid (which previously reordered only on drop, with no feedback) uses it
  directly **(published: `useKinetixListReorder.ts`,
  `useKinetixTableReorder.ts`, `KinetixTable.vue`,
  `KinetixMediaLibrary.vue`)**.
- **Shared drag styling vocabulary**: `kinetixDragStyles.ts` centralizes the
  drag-source dim and drop-preview classes reused by kanban, calendar, tables
  and the media library **(published)**.
- **Kanban: board resyncs on server updates**: `KinetixKanban` now watches
  the `kanban` prop and resyncs its local column state whenever Inertia ships
  fresh data (modal CRUD, post-move reloads) — previously the board kept its
  first-render snapshot until a manual browser refresh. A cancelled drag no
  longer leaves a column's drop highlight stuck for the next drag
  **(published: `KinetixKanban.vue`, `Kanban/KanbanColumn.vue`)**.
- **Enums & `HasLabel` docs**: documented the duck-typed enum resolution (any
  enum with a public `getLabel()`/`getColor()`/`getIcon()` method resolves
  everywhere — implementing the Kinetix contracts is optional, and enums
  written against equivalent third-party label contracts work unchanged), the
  `HasLabelOptions` `::options()` helper, and enum-driven Selects end-to-end
  (forms + tables docs and skills).
- **Docs: 31 broken in-page anchors fixed** — VitePress slugs collapse
  double dashes and prefix numbered headings with `_`; every cross-link is
  now validated against the real heading slugs.

## [0.165.0] - 2026-08-06

Kanban/Calendar interaction parity: modal-safe (flat) forms, calendar
drag-and-drop rescheduling, touch drag on mobile for both boards.

- **Flat modal forms — card-in-modal eliminated**: `KinetixForm` and
  `KinetixInfolist` gain a `flat` prop that renders `Section`/`Tabs` without
  card chrome (divided groups with heading/description intact), recursively
  through Grid/Fieldset/Tabs/Wizard/Split/Repeater. The table record modals,
  the view-modal infolist and relation-manager attach forms pass it
  automatically — a resource form WITH `Section`s is now safe in `--simple`
  record modals **(published: `KinetixForm.vue`, `KinetixFormSchema.vue`,
  `KinetixFormTabs.vue`, `KinetixFormWizard.vue`, `KinetixInfolist.vue`,
  `KinetixInfolistEntries.vue`, `KinetixTable.vue`,
  `KinetixRelationManager.vue`)**.
- **Calendar drag-and-drop rescheduling**: `Calendar::moveable()` (+
  `authorizeMove()`, `moveScope()`) makes events draggable to another day
  (month view — keeps time-of-day) or hour slot (week/day — snaps to the
  hour); the end column shifts by the same delta so durations survive. New
  signed `POST {prefix}/tables/calendar-move` endpoint mirrors the
  kanban-move guard chain (user-bound expiring descriptor, policy default
  `update`, moveScope → 404, unparseable start → 422). Optimistic with revert
  + error toast, `router.reload()` on success, new `event-moved` emit;
  `CalendarData` gains a nullable `model` descriptor **(published:
  `KinetixEventCalendar.vue`, `useKinetixCalendarEventMove.ts`)**.
- **Touch drag on mobile** for BOTH kanban and calendar via the new
  `useKinetixTouchDrag` composable: long-press (~250ms) lifts a floating
  clone that tracks the finger, the hovered target highlights, the board
  auto-scrolls near horizontal edges, and moving before the long-press simply
  scrolls (the gesture is never hijacked) **(published)**.
- **Kanban drag feedback**: the source card dims, the hovered column
  highlights (dragenter depth counter), and cards FLIP-animate into place via
  `TransitionGroup` — disabled for virtualized columns and under
  `prefers-reduced-motion` **(published: `KinetixKanban.vue`,
  `Kanban/KanbanColumn.vue`)**.
- **Kanban `card-click`**: `<KinetixKanban>` emits `card-click(card,
  columnKey)` on click/<kbd>Enter</kbd> — the hook for edit-in-modal or
  navigation (cards were previously inert).
- Calendar keyboard moves: Alt + arrow keys on a focused event (±1 day
  everywhere; ±1 week in month view, ±1 hour in the time grids), announced
  through the shared live region with focus restore; moveable chips point
  `aria-describedby` at sr-only instructions. 4 new i18n keys ×7 locales.
- Docs: kanban/calendar gain full CRUD wiring guides (in-page modal — flat
  form + `->dispatch()` header action + the `kinetix_toast` controller
  contract — or dedicated pages); actions doc adds "header actions that open
  a form in a modal" and clarifies `->modal()` is table-only; forms doc
  covers `flat`.

## [0.164.0] - 2026-08-06

Accessibility backlog cleared.

- **Field helper text, end to end**: `Field::helperText(string|Closure)`
  renders a hint under the field with an addressable id (`{name}-help`), and
  the control's `aria-describedby` now CHAINS helper + error
  (`{name}-help {name}-error`) — screen readers hear both **(published:
  `KinetixFormSchema.vue`, `Form/KinetixFormField.vue`)**. The DTO's
  `description` field existed but was never settable nor rendered for fields.
- **Kanban semantics**: cards expose `aria-roledescription` and point
  `aria-describedby` at a per-board screen-reader-only instructions element
  (the arrow-key move affordance is now discoverable); columns are labelled
  groups (`role="group"`, name + count) **(published: `KinetixKanban.vue`,
  `Kanban/KanbanColumn.vue`)**. 2 new translation keys ×7 locales.
- Note: the rest of the audited backlog was already shipped — `aria-sort`
  (v0.132), result-count announcements, keyboard alternatives for every
  drag-and-drop, and the global `prefers-reduced-motion` kill-switch (v0.155)
  that supersedes per-component `motion-reduce:` pairing.

## [0.163.0] - 2026-08-06

The v4 congruence backlog from the v0.155 audit, all **(published)**:

- **`primitives/KinetixBadge.vue`** — the badge/pill primitive (status-color
  soft pill via `statusBadgeClass`, shadcn `variant` mode via the previously
  unused `badgeVariants()`, `size="sm"` tab-badge size). Migrated the
  hand-copied pill class strings across 9 components (relation manager
  headings/tabs, table badge cells, infolist badges, member list, list/chart/
  stats widgets, webhook logs); non-status pills (raw-palette tints, code
  chips, dots) deliberately left as-is.
- **3 modals onto the `KinetixModal` shell**: `KinetixRoleEditorModal`,
  `KinetixRoleDeleteDialog`, `LogDetailModal`, `KinetixImportModal` — v4
  overlay/panel animations, shared close button, focus trap and z-scale come
  from the shell now. `KinetixFilePreview` stays on its own dialog BY DESIGN:
  it is a lightbox (edge-to-edge body, custom zoom/download toolbar) that the
  dialog shell cannot express — it already carries the v4 animation set.
- **Relation manager tab strip on Reka Tabs** — `aria-controls` wiring and
  roving tabindex (arrow-key navigation) come from the primitive; tab
  activation still writes `?relation=` to the URL.
- **Tour transitions**: the tour layer fades in/out, the tooltip zooms on
  mount and glides between steps like the spotlight ring.

## [0.162.0] - 2026-08-06

Metered usage + credits — the consumption backend the usage meters were
missing, closing the 2026-07 roadmap trio (plan gating → business hours →
this).

- **`HasMeteredUsage` billable trait** (tables `kinetix_usage` +
  `kinetix_credits`, published under `kinetix-billing-migrations`):
  `consume($key, $n)` records atomically (row locks; the plan's
  `features.usage.*` allowance is spent before credits; past
  `allowance + credits` a `UsageLimitExceededException` (403) aborts with
  nothing recorded), `canConsume()`, `currentUsage()` (resets per calendar
  month — `usagePeriodKey()` overridable), `remainingUsage()` (null =
  unlimited; unlimited keys never block or touch credits).
- **Top-up credits**: `addCredits($key, $n)` / `creditsFor($key)` — not
  period-scoped, persist until consumed.
- **Zero-wiring meters**: the trait ships a default `meteredUsage()`, so
  `<KinetixUsageMeters>` renders one meter per plan `usage.*` key with real
  tracked numbers; with credits the meter's limit shows the purchased
  headroom (`allowance + credits`).

## [0.161.0] - 2026-08-06

Weekly business-hours field — the roadmap's schedule kit for
booking/appointment apps.

- **`BusinessHours::make('hours')`** form field: per-day editor with an
  enable switch, one or more `HH:MM` ranges, add/remove range and "Apply to
  all days"; day names via `Intl` in the active locale; defaults to
  Monday–Friday 09:00–17:00 **(published: `KinetixBusinessHours.vue`)**.
- **`WeeklySchedule` value object** (`Support`): `isOpenAt($moment)` /
  `isOpenNow($tz)` / `effectiveSchedule()` / `rangesFor($day)`; overnight
  ranges wrap past midnight (`22:00–02:00`); `fromArray()` normalizes loose
  input. **`AsWeeklySchedule`** Eloquent cast round-trips the VO.
- **`kinetix_weekly_schedule` validation rule** (string-registered, usable
  on any validator) — the field seeds it automatically. New
  `validation_weekly_schedule` + 4 editor keys ×7 locales.
- **`primitives/KinetixSwitch.vue`** extracted as the single home of the
  shadcn switch recipe (the Toggle field and the new editor both build on
  it) **(published)**.

## [0.160.0] - 2026-08-06

Plan-gating kit: capabilities + limits enforcement wired end-to-end on the
existing Billing plan foundation.

- **Billable sugar** (HasPlan): `planAllows('api')` / `planLimit('projects')`
  / `isWithinPlanLimit('projects', $count)` over the namespaced features
  convention (`features: { capabilities: {...}, usage: {...} }`). No plan →
  capabilities denied (fail closed), limits unlimited (fail open).
- **`kinetix.plan:` middleware** — capability route gating with the upsell
  pattern: denied web requests redirect to the new
  `kinetix.billing.upgrade_url` config (`KINETIX_BILLING_UPGRADE_URL`) with a
  flash toast; JSON (or no URL) gets the 403. The dot-path `plan.feature`
  middleware is unchanged.
- **`EnforcesPlanLimits` model trait** — creating past the plan's
  `usage.{plural_snake_model}` limit throws `PlanLimitExceededException`
  (403, translated); overridable key/billable/count-query; unlimited plans
  skip the COUNT and billing-less environments skip the check.
- **`<KinetixPlanGate>`** — `<KinetixPlanFeature>` with a built-in locked
  state (lock card + Upgrade CTA to the upgrade URL; `#locked` slot
  overrides) **(published)**; `useKinetixPlan()` gains `allows()` +
  `upgradeUrl`; the `kinetix_billing` shared prop now carries `upgradeUrl`.
  4 new translation keys ×7 locales.

## [0.159.0] - 2026-08-06

Relation managers: groups, collapsible sections and a table-level empty-state
API — the last items of the relation-managers arc.

- **Groups**: managers sharing `protected static ?string $group = '…'` render
  as ONE tab, their sections stacked inside (each with its own heading). The
  tab badge sums the members' numeric badges; the group's `?relation=` key is
  the raw label slugged (locale-stable); opening the group tab loads all its
  lazy members in one request **(published: `KinetixRelationManagers.vue`,
  `KinetixRelationManager.vue`, `types/kinetix.ts`)**.
- **Collapsible sections**: `$isCollapsible` adds a collapse toggle to the
  manager's heading (stacked layout / group tabs); `$isCollapsed` starts
  closed and implies collapsible. A collapsed lazy section defers its load
  until expanded. No-op in a plain tab, where the heading is hidden.
- **Table empty state** (all tables, not just managers):
  `emptyStateHeading()/emptyStateDescription()/emptyStateIcon()/emptyStateActions()`
  render the shared `<KinetixEmptyState>` card instead of the plain
  "No records found" line **(published: `KinetixTable.vue`)**. Actions behave
  like toolbar actions (`->modal()` included), unauthorized ones are dropped,
  and a `$readOnly` manager strips them. New `TableEmptyStateData` DTO on
  `TableData.emptyState`.
- `kinetix:make-relation-manager` scaffolds commented `$group`/`$isCollapsible`
  hints.

## [0.158.0] - 2026-08-06

- Relation-scoped export: `ExportAction::make()->exporter(...)` now works in
  a relation manager's toolbar, footer and bulk actions — the manager wires
  its signed descriptor into the export-start URL, the endpoint validates it
  (user-bound, expiring, parent `view` policy, exporter model must match the
  related model) and the queued export intersects the exporter's own
  `query()` with the relation's keys, so tenant scoping still applies and a
  bulk export's ids narrow further. A parent deleted before the job runs
  exports zero rows.
- **Breaking (fail-loud only):** an ExportAction inside a manager without
  `->exporter()`, or with an exporter for a different model, throws at
  serialize time (previously EVERY toolbar/footer export threw).
  `ImportAction` inside a manager still throws.

## [0.157.0] - 2026-08-06

- Lazy relation managers: `protected static bool $isLazy = true` defers a
  manager to its tab activation — the initial render serializes only the tab
  stub (title + badge; `getBadge()` still runs), so no table queries execute
  for unopened tabs. Activating the tab revisits with `?relation={relationship}`
  and shows a skeleton **(published: `KinetixRelationManager.vue`,
  `KinetixRelationManagers.vue`)**; afterwards behavior matches an eager
  manager. A lazy manager always defers, even as the first tab.
- `RelationManagerData.table` is nullable with a `deferred` flag
  **(published: `types/kinetix.ts`)**; new `relation_loading` key in 7 locales;
  `kinetix:make-relation-manager` scaffolds a commented `$isLazy` hint.
- Serialize-time misconfiguration guards fire when a lazy manager loads, not
  on its stub; the stacked layout (`tabs: false`) supports at most one lazy
  manager per page (single `?relation=` param) — use the tabs host for several.

## [0.156.0] - 2026-08-06

- Writing pivot data in BelongsToMany relation managers — three paths, every
  write restricted to `withPivot()` columns (undeclared fields/columns throw
  at serialize time).
- Attach-modal pivot fields: `AttachAction::make()->form([...])` renders below
  the record picker **(published: `KinetixRelationManager.vue`)**; the attach
  endpoint revalidates server-side and writes the state to each attached
  record's pivot row; 422 errors render inline (`kinetixFetch` carries the
  error bag on its thrown error — **published: `useKinetixHttp.ts`**).
- Pivot fields in the manager's `form()`: plain-named fields matching
  `withPivot()` columns fill from the pivot row on edit and save via
  `updateExistingPivot`; on create they pass as the attach's pivot data; a
  pivot column beats a same-named related attribute; the view modal resolves
  `pivot.*` infolist entries.
- Inline-editable `pivot.*` columns route through `updateExistingPivot` on the
  pivot row (query-builder writes — model events don't fire); a dotted
  editable column on a relation-less table is now rejected (403) instead of
  written as a literal attribute.

## [0.155.0] - 2026-08-06

- shadcn new-york-v4 congruence sweep, all **(published)**: 12 floating
  surfaces that popped in with zero animation now carry the full v4 set
  (fade + zoom + directional slide) and 8 partial sets were completed;
  remaining hand-rolled modals aligned to the v4 dialog line; drawer surfaces
  moved to `shadow-lg` + v4 tokens; the wizard step tooltip uses the v4
  tooltip recipe.
- Tailwind v4 bug fixed: `w-[--var]` implicit `var()` was dropped, so
  combobox/timezone popovers had silently stopped matching their trigger
  width — now `w-(--var)` syntax plus reka `origin-(--…-transform-origin)` /
  available-height vars.
- `prefers-reduced-motion` is now honored at the OS level; hover-only
  affordances (copy/confidential cell buttons, saved-view and media-tile
  controls) are keyboard-reachable via focus-visible escapes; calendar nav
  buttons use `buttonVariants({ ghost, icon-sm })`; the DataTable renders the
  shared `<KinetixTableColumnToggle>`.
- New shared consts in `useKinetixShadcnVariants` (`popoverAnimationClass` /
  `popoverContentClass` / `menuContentClass` / `tooltipContentClass`) and a CI
  scan test failing any reka floating surface that drops part of the v4
  animation set.

## [0.154.1] - 2026-08-06

- **(published)** The modal close button anchored to the viewport corner
  instead of the panel — the panel was missing `relative`; fixed so
  `absolute top-4 right-4` anchors inside the panel.

## [0.154.0] - 2026-08-06

- **(published)** New shared modal shell `primitives/KinetixModal.vue` on the
  shadcn new-york-v4 dialog line: `bg-black/80` overlay, `bg-background`
  panel with fade + zoom-95 at 200ms, v4 close button and header/footer
  stacks, on the Kinetix z-scale with focus trap. Migrated onto it:
  `KinetixConfirmModal`, the table's create/edit and view record modals, and
  the relation-manager attach/associate picker; `KinetixSheet` aligned to the
  v4 sheet motion.
- **(published)** DRY convention now REQUIRED in the `kinetix-tables` /
  `kinetix-resources` / `kinetix-forms` skills: reuse `KinetixButton` (or
  `buttonVariants()`) and build modals on `KinetixModal`; the confirm-modal
  footer and pagination pagers dropped their hand-copied class strings.

## [0.153.0] - 2026-08-06

- **(published)** `TextColumn` covers the field spectrum: array states render
  one pill per item with `->badge()` or implode via `->separator(', ')`;
  `->html()` for rich-text attributes (with `->limit()` stripping tags before
  truncation); `->numeric($decimals, $locale)`; per-cell links via
  `->url(fn ($record) => …, openUrlInNewTab: true)`; `->wrap()`; a rating
  recipe via `formatStateUsing` is documented instead of a dedicated column.
- **(published)** `tooltip()` on every column; `IconColumn` gains
  `trueIcon()/falseIcon()/trueColor()/falseColor()` and `size()` and resolves
  the full shared icon map; `copyable()` now works on badge cells too.
- Rendered light/dark screenshots of every column type in docs/tables.md via
  `npm run screenshots`; the `kinetix-tables` skill rewritten with a
  "Choosing a column" decision table and a Table-builder surface list.
- Fixed: `ColumnData::size` typed `int|string|null`; `ColorColumn` no longer
  shadows `copyable()`; `formatRecord()` uses hot-path getters instead of a
  full `toArray()` per cell; `docs/relation-managers.md` freshness pass
  (modal-first examples, fixed section numbering, expanded API table).

## [0.152.0] - 2026-08-06

- Toasts rendered unstyled on hosts missing the vue-sonner stylesheet:
  `kinetix:install` now adds `@import 'vue-sonner/style.css';` to
  `resources/css/app.css` (idempotent, inserted after the last `@import`).
  **Existing installs: re-run `php artisan kinetix:install`** or add the
  import by hand.
- The `kinetix_toast` protocol is documented in the `kinetix-notifications`
  skill and docs: both flash shapes, per-flash uuid (no client dedupe),
  fallback rules, and the two prerequisites (`<KinetixToaster />` mounted
  once + the stylesheet).

## [0.151.0] - 2026-08-06

- Pivot columns in BelongsToMany relation managers: declare
  `->withPivot('role')` and address it as `TextColumn::make('pivot.role')` —
  display, **sorting and searching** included. The manager hydrates a real
  Pivot model per record, so badges, `formatStateUsing()` and descriptions
  work; row ids always stay the related model's keys; a custom `->as()`
  accessor is honored.
- Sort/search on `pivot.*` qualify against the joined pivot table;
  `KinetixQuery::search()` can now LIKE a table-qualified dotted column whose
  first segment isn't a relation.
- Editable pivot columns throw at serialize time — inline edit would write to
  the related model instead of the pivot row.

## [0.150.0] - 2026-08-06

- Policy ↔ permission delegation doctrine: `docs/permissions.md` §1.5 and the
  `kinetix-permissions` skill now REQUIRE model policies to delegate abilities
  to `$user->can('{feature}.{ability}')` — the policy owns the tenancy
  boundary, the matrix owns the capability, and an explicit
  `$user->ownsTeam(...)` clause keeps the policy correct with `owner_bypass`
  off.
- `owner_bypass` semantics documented: it grants the team owner every
  REGISTERED ability (a registry-scoped `Gate::before`); model policies still
  run, so it never crosses the tenancy boundary.
- `kinetix:doctor` flags features whose synced permissions coexist with a
  policy returning static `true`s, and registered features with no policy at
  all; `kinetix:make-resource` next-steps spell out the delegation pattern.

## [0.149.0] - 2026-08-06

- BelongsToMany relation tables were join-unsafe: `SELECT *` across the pivot
  join let pivot ids clobber row ids (sending Edit/Delete/Detach to the wrong
  record), search/sort 500'd on shared column names, and inline cell edits and
  drag reorder were dead. Relation queries now select the related model's
  columns qualified, and cell-update/reorder resolve through the parent's
  relationship for every relation type.
- `$readOnly` now strips footer actions too (and footer actions join the
  manager's wiring/guards); a clicked header sort wins over any order the
  relation carries; toolbar/footer `ExportAction`/`ImportAction` inside a
  manager throw at serialize time (they'd cover the whole model — a
  data-exposure surface; bulk export of selected rows remains); the Create
  modal action is auto-gated with `create` on the related model's policy.
- **(published)** The active manager tab lives in the URL (`?relation=…`,
  written client-side); create/edit/view modals gain `role="dialog"` +
  `aria-modal` + a label; query-state polish: search/filter/per-page reloads
  `replace` history, multi-value query params survive reloads, saved-view
  keys namespaced per manager.
- `kinetix:make-relation-manager --attach / --associate` compose
  Attach/Detach or Associate/Dissociate into the stub; new Playwright E2E
  suite (`npm run test:e2e`) drives the gallery specimen in real Chromium.

## [0.148.0] - 2026-08-06

- Server-flashed toasts: `->with('kinetix_toast', 'msg')` (string → success)
  or `['type' => 'error', 'message' => …]`; **(published)**
  `<KinetixToaster />` watches the shared prop (per-flash uuid lets repeats
  fire). Kinetix record endpoints and `kinetix:make-resource` controllers
  flash on every create/update/delete/restore/force-delete; new
  `record_restored` / `record_force_deleted` keys in all 7 locales.
- **(published)** Submitted form values survive a failed validation
  round-trip: `KinetixForm` keeps the user's values when the incoming render
  carries validation errors, and syncs again on the next error-free render.
- **(published)** Standalone `<KinetixWizard>` auto-jumps to the first errored
  step when `errorSteps` changes (unless the current step already holds one).

## [0.147.0] - 2026-08-06

- Relation managers: full modal CRUD — declare `form()` (and optionally
  `infolist()`) on the manager and flag table actions with
  `->modal('create'|'edit'|'view'|'delete')`; parent-bound endpoints wire
  automatically (no routes, controllers, or parent FK field). Create goes
  THROUGH the relationship (FK/morph stamped, forged FKs ignored,
  BelongsToMany creates and attaches); Edit/View/Delete resolve through it
  (other parents' ids 404; BelongsToMany delete drops the pivot row). Guarded
  by the signed descriptor, the parent's `update` policy, and the child
  model's policy; `->modal()` without the matching schema throws at serialize
  time. `kinetix:make-relation-manager` scaffolds the convention.
- `AssociateAction` / `DissociateAction` (HasMany/MorphMany): Associate picks
  records not owned by any parent (FK `NULL`, searchable on
  `$recordTitleAttribute`) and re-parents them; Dissociate confirms and nulls
  the FK, never deleting. Same descriptor + parent `update` policy contract;
  wrong relation type throws. New i18n keys in all 7 locales.
- **(published)** Infolists got the shadcn look (card sections with icon
  chips, weighted values, pill badges, ringed images, italic empty
  placeholders); `KinetixInfolist` gives a bare schema a card surface
  automatically (`:surface="false"` opts out); the `kinetix:make-resource`
  Show page scaffolds a two-column `Section` infolist.

## [0.146.0] - 2026-08-06

- `kinetix:install` scaffolds `App\Providers\KinetixServiceProvider` by
  default and registers it in `bootstrap/providers.php` (idempotent) — all
  Kinetix registration belongs there, with registrar-per-module classes; opt
  out with `--skip-provider` (`--provider` is a deprecated no-op).
  `kinetix:make-resource` now refuses to overwrite existing files unless
  `--force`.
- `kinetix:make-resource` hardening: the controller enforces the model policy
  on every endpoint via a policy-if-exists `authorizeAction()` helper; the
  scaffolded `CreateAction` is gated with `->authorize('create',
  Model::class)`; the resource overrides `permissionFeature()` so CRUD
  abilities appear in the role matrix; the index scopes through
  `Resource::getEloquentQuery()`; `mutateFormDataBeforeSave()` stamps
  `team_id` on create and strips it on edit; `--generate` excludes
  server-owned/hidden/secret columns; `--soft-deletes` now ships a
  `TrashedFilter` plus Restore/ForceDelete row actions.
- **(published)** Grouped record actions work again: `KinetixActionDropdown`
  accepts the row's `record` and emits `action-click` to its host, wired
  through `KinetixTable`, `KinetixDataTable`, the toolbar,
  `KinetixPageHeader` and `KinetixInfolistEntries`; standalone use keeps the
  internal confirm-and-run path.
- `--team` record pages no longer 404: under `Route::prefix('{current_team}')`
  the team segment landed in `$record`; team-mode signatures now lead with
  `string $current_team`.

## [0.145.0] - 2026-08-05

- BelongsToMany attach/detach for relation managers: `AttachAction::make()`
  (toolbar) opens a modal of not-yet-attached records — searchable on the new
  `protected static ?string $recordTitleAttribute`, capped at 50 — attaching
  via `syncWithoutDetaching`; `DetachAction::make()` (row/bulk) confirms and
  removes pivot rows only. Auto-wired via a signed, user-bound, expiring
  descriptor; new team-prefixed endpoints
  (`tables/relations/attachable|attach|detach`) require `update` on the
  PARENT when it has a policy; attach/detach on a non-BelongsToMany relation
  throws at serialize time. New i18n keys in all 7 locales.
- `protected static bool $readOnly` renders the manager's table with no
  record/toolbar/bulk actions.
- **(published)** `kinetixRoutePrefix` no longer throws outside a mounted
  Inertia app — it falls back to the default prefix.

## [0.144.0] - 2026-08-05

- **(published)** `<KinetixRelationManagers>` — the relation managers host
  with automatic tabs: several managers render as a tab each (title +
  optional badge via `getBadge()` / `$badgeColor`), one renders plain;
  `:tabs="false"` forces stacked. `canViewForRecord(Model $parent, string
  $page)` gives record/user-aware visibility; `getRelation()` exposes the
  relationship object; `$title` passes through `__()`.
  `kinetix:make-resource` wires managers end to end on show/edit pages.
- Fixed cross-team record access in scaffolded controllers: record routes now
  resolve through `Resource::getEloquentQuery()->findOrFail($record)`
  (out-of-scope ids 404). **Existing scaffolded apps: apply the same pattern
  manually** — see docs/relation-managers.md.
- Table write endpoints now INTERSECT the resource query with the captured
  scope (no widening); `recordModals()` inside a relation manager is rejected
  with a clear exception — use row actions instead.
- Published agent skills link to the hosted docs site instead of local
  filesystem paths.

## [0.143.0] - 2026-08-05

- **(published)** `MonthPicker`, `WeekPicker` and `YearPicker` join the picker
  contract shared by all seven date/time pickers: `->confirm()` (draft +
  Apply-only commit), `->todayButton()` (This month / This week / This year,
  new i18n keys in 7 locales, repositions the view), `->closeOnSelect(bool)`,
  and `->timezone(string)` (per-field → `app.timezone` → browser). Same props
  on the standalone Vue components; `<KinetixWeekCalendar>` gains `timezone`.
  Re-publish components.
- README + docs landing add a "Built with Kinetix" showcase (WebhookCatcher,
  Pokkeri) and support links.

## [0.142.0] - 2026-08-05

- **(published)** `DateRangePicker` reaches full picker parity: `->confirm()`
  (draft + Apply-only commit), `->todayButton()` (`from = to = today`),
  `->closeOnSelect(bool)` (default `true`), `->timezone(string)`; same props
  on `<KinetixDateRangePicker>`, a `timezone` prop on
  `<KinetixRangeCalendar>`, and `touch-manipulation` on the trigger.
  Re-publish components.

## [0.141.0] - 2026-08-05

- **(published)** `DateTimePicker`/`TimePicker` popovers gain a footer:
  **Done** (explicit dismissal) and **Now** (current date/time rounded to
  `minuteStep`, carrying overflow into hour/date).
- `->confirm()` explicit-commit variant on `DatePicker`, `DateTimePicker` and
  `TimePicker` (and a `confirm` Vue prop): clicks build a draft, the footer's
  Apply is the only commit, any other dismissal discards. Also
  `DatePicker->todayButton()` and `->closeOnSelect(false)`.
- Timezone correctness: Today/Now presets and initial views read the clock in
  the effective timezone — per-field `->timezone()` → `app.timezone` (shared
  via `kinetix_config.timezone`) → browser — through new
  `zonedNow`/`zonedTodayIso` helpers (`useKinetixTimezone.ts`, Intl-based,
  DST-correct). Pickers never convert values between zones (documented in
  Forms → Timezones).
- **(published)** Mobile touch targets + a11y on the time columns: ~40px rows
  on mobile, `touch-manipulation`, `80dvh` panel cap with internal scroll,
  `aria-label`s and `aria-pressed` on options. Re-publish components.

## [0.140.0] - 2026-08-05

- `AssignableRoles` — DB-backed allow-list resolver: point
  `kinetix.membership.assignable_roles` at
  `Happones\Kinetix\Permissions\AssignableRoles::class` and the invite picker
  offers the team's own roles PLUS global (team-NULL) ones, minus protected —
  matching the Roles UI; `::names($teamId, except: [...])` and
  `::query($teamId)` for customization.
- **(published)** Super-admins can create GLOBAL roles from the role editor
  (anyone else sending `global: true` gets 403); deleting a role in use is
  blocked (422) with the member count.
- Fixed: `usersCount` no longer leaks cross-tenant totals; the permission
  guard checks the DELTA both directions (added AND removed abilities); role
  changes/resends on a REVOKED provision rejected (422); role assignment pins
  spatie's team id whenever `permission.teams` is on (`kinetix:doctor` warns
  when membership and permissions team flags disagree); **(published)**
  `KinetixRoleManager` honors `isGlobal`; **(published)** `useKinetixCan` no
  longer throws outside a mounted Inertia app (denies instead).
- **(published)** `KinetixMemberList` reaches the package UI standard
  (per-row pending spinners, Remove confirmation, aria-labels, search,
  skeleton, async role default); docs cover the full roles journey (spatie
  install, first-admin bootstrap, server-side enforcement) and membership
  mail prerequisites (the activation notification is `ShouldQueue` — without
  a worker no invite is ever sent).

## [0.139.0] - 2026-08-05

- **(published)** Popovers opened inside a sheet or modal no longer render
  behind it: all body-teleported layers now sit on a documented CSS-variable
  z-index scale with inlined fallbacks — `--kinetix-z-overlay` (100),
  `--kinetix-z-modal` (100), `--kinetix-z-popover` (120, above modals) —
  overridable on `:root`; a source-scan test fails any component hardcoding
  `z-50`/`z-[100]`. Documented in Installation → Z-index scale. Re-publish
  components.

## [0.138.1] - 2026-08-04

- CI fix: the v0.138.0 notification tests pin `queue.default=sync` under the
  testbench runner, and the pre-push hook now also runs `composer test:ci`
  and `npm run test:unit` alongside vue-tsc + PHPStan.

## [0.138.0] - 2026-08-04

- Import/export notification lifecycle, automatic and customizable: a queued
  toast (`getStartedNotificationBody()`), a completion database notification
  (broadcast live when Echo is configured) via
  `getCompletedNotificationTitle/Body(int $done, int $failed)`, and a
  `danger` notification on exhausted retries. Exports now SKIP records whose
  `mapRecord()` throws (notification downgrades to `warning` with the count);
  failed import rows are downloadable as a full CSV behind a signed,
  user-bound, expiring token. New i18n keys in all 7 locales.
- **(published)** Notifications polling without Echo:
  `<KinetixNotifications />` polls via partial reload every
  `kinetix.notifications.poll` ms (default `30000`, `0` disables; pauses in
  background tabs); a genuinely new unread item toasts + sounds, broadcast
  arrivals are deduplicated. Re-publish components, stores and types.
- Team-scoped notifications: `kinetix.notifications.teams` tri-state
  (`true`/`false` win, `null` inherits `kinetix.teams`);
  `Notification::team($key)` stamps a team key (import/export jobs capture it
  automatically); the bell lists the active team's plus global ones;
  other-team broadcasts are suppressed client-side (new
  `kinetix_config.team_id`).
- **(published)** `KinetixButton` — shared base button with a pending state
  (`loading` disables, sets `aria-busy`, swaps icon for a spinner); table
  toolbar/footer and page-header actions render through it (`processingAction`
  on `useActionConfirmation()`); `kinetix:make-resource` pages scaffold it.
  `@laravel/echo-vue` is now a core install dependency (`--broadcasting` is a
  deprecated no-op); installation docs list every mount-once host and Vue
  plugin registration.

## [0.137.0] - 2026-08-03

- `make-resource` pages no longer double-wrap the form in two cards:
  full-mode resources scaffold `Section::make(__('Details'))` around the
  fields (one card); `--simple` keeps bare fields since the record modal is
  the surface; the mobile action row is full-width. Existing scaffolded apps
  untouched.

## [0.136.0] - 2026-08-03

- `make-resource` Create/Edit/Show pages scaffold an on-theme, mobile-first
  layout: `KinetixPageHeader`, responsive measure and padding, shared
  `buttonVariants()` buttons with a saving/disabled state, full-width stacked
  mobile buttons. Existing scaffolded pages untouched.
- **(published)** Product-tour popovers follow the active theme (dark mode
  included): styles now ship with `<KinetixTours />` and resolve through
  Tailwind-level `--color-*` variables, working on both token conventions and
  tracking `html.dark` live.
- **(published)** Infolist grids joined the responsive system: `columns(int)`
  means N columns from `lg` up and one below; breakpoint maps on `Infolist`,
  `Section`, `Fieldset`, `Grid` and `Tab`; container-query breakpoints and
  per-breakpoint span clamping; grid CSS moved to a shared `kinetix-grid.css`
  imported by forms and infolists.

## [0.135.0] - 2026-08-03

- **(published)** Form grids are responsive: `columns(int)` now means "N
  columns from `lg` up, ONE below"; `columns()`/`columnSpan()` accept
  breakpoint maps (`['default' => 1, 'sm' => 2, 'xl' => 3]`) on Grid,
  Section, Fieldset, Tab and wizard Step; breakpoints measure the form's OWN
  width via CSS container queries, and spans clamp so they never overflow.
  New `useKinetixResponsiveGrid` composable.
- **(published)** `Table::toolbarLayout('auto'|'inline'|'stacked')` — the
  default `auto` adapts to the table's own width (narrow stacks, wide
  inlines); pagination's page label no longer wraps mid-phrase.
- **(published)** Member-list row controls no longer overflow the card on
  narrow widths.

## [0.134.0] - 2026-08-03

- **(published)** The Tiptap rich-editor driver could never load in a
  production build (`@vite-ignore` bare imports never resolve in the browser)
  — the engine is now host-registered: call `registerKinetixTiptap()` in the
  app entry with your own dynamic imports (statically resolved by the host
  build, still code-split). New `useKinetixRichEditorEngine` composable;
  updated install notice in 7 locales.
- **(published)** Migrations no longer hardcode `unsignedBigInteger` for
  columns referencing HOST models: all 21 affected migrations type
  `user_id`/`team_id`/morph columns via `Happones\Kinetix\Support\HostKeys`
  at migrate time (ULID/UUID/string `$keyType` detected, else bigint); new
  `kinetix.key_types` config pins a type when detection can't (morph ids
  follow `kinetix.key_types.morph`, default bigint). Apps already migrated on
  bigint need their own `ALTER` path.
- `@tanstack/vue-virtual` is now a required peer and core `kinetix:install`
  dependency (`--tanstack` now covers only `@tanstack/vue-table`).
- `kinetix:upgrade` no longer reports upstream changes as "local edits": each
  publish records a hash manifest
  (`storage/app/kinetix-published-manifest.json`) and drift compares disk
  against what the last publish wrote. **(published)** Both membership role
  selects render the same labels (shared `roleLabel` in `useKinetixMembers`).

## [0.133.0] - 2026-08-03

- **(published)** UUID/ULID host-model guidance for humans and agents: which
  host-referencing columns to retype before migrating, per feature and
  publish tag (including the spatie-pivot exception), with the ALTER path for
  already-migrated apps — in the installation docs, the `kinetix-boost`
  skill, and each of the 18 affected feature skills.
- **(published)** Every drag-and-drop surface gains a keyboard alternative:
  reorderable table rows (focusable grip, Arrow Up/Down, announced moves,
  debounced persistence), kanban cards (Arrow Left/Right with announcement
  and an `sr-only` hint, focus follows the card), and repeater item buttons
  gain translated `aria-label`s and focus rings. New keys in all 7 locales.
- **(published)** Table result counts are announced to screen readers through
  the shared polite live region (`useKinetixAnnounce`) on
  search/filter/sort/page changes; `poll()` refreshes stay silent. New
  `results_count` key in all 7 locales.

## [0.132.0] - 2026-08-03

- **(published)** v0.131.0's chart axis/grid theming silently no-oped on
  complete-color hosts (double-wrapped `hsl(hsl(…))` was dropped by the
  browser): the eight surface properties now resolve in JS through the
  both-shapes token normalizer, bound as inline style and re-resolved on
  dark-mode changes. Documented that a stock theme defines only
  `--chart-1`…`--chart-5` — series 6-8 fall back to Kinetix's palette.
- **(published)** Tables & Forms accessibility pass: `aria-sort` on sortable
  headers; translated `aria-label`s on selection checkboxes and icon-only
  pager buttons; pagination in a labeled `<nav>`; errored fields set
  `aria-invalid` + `aria-describedby` pointing at a `role="alert"` error with
  a stable `<name>-error` id, wired via fallthrough attrs to all ~30 field
  types. New i18n keys in all 7 locales.

## [0.131.0] - 2026-08-03

- **(published)** Chart fixes: tooltips never rendered (XY now goes through
  the crosshair with per-series dots at visual height; the donut binds a
  per-segment trigger and shows the slice's share); axis/grid styling now
  flows through unovis' CSS custom properties mapped to theme tokens;
  stacked-area line overlays use cumulative accessors; per-slice
  `backgroundColor` arrays win over the palette; `useKinetixIcons` gains
  `book`, `chart-bar`, `trending-down` and more.
- **(published)** Chart legends default to AUTO: shown whenever the chart has
  two or more series; `legend(false)` forces off, `legend()` forces on.
  Legend entries toggle their series (colors stay keyed to the original
  index; the last visible entry can't be hidden).
- **(published)** Theme-token chart palette from `--chart-1`…`--chart-8` with
  separately tuned light/dark steps, validated for adjacent-pair colorblind
  separation and ≥3:1 contrast; `useKinetixChartPalette` resolves at runtime
  (HSL-triplet or complete-color values) and re-resolves when `html.dark`
  toggles; dataset colors still win; entrance animations respect
  `prefers-reduced-motion`.
- **(published)** `KinetixSparkline` shared component (`currentColor` tinting,
  per-instance gradient IDs, reduced-motion aware) used by stats widgets and
  table stat cards; `TableStat` gains `descriptionIcon()`,
  `descriptionColor()` and `chart([...])`. Tooling: husky pre-commit
  (lint-staged), commit-msg (commitlint) and pre-push (vue-tsc + phpstan)
  hooks.

## [0.130.1] - 2026-08-03

- Patch over v0.130.0 (red pipeline — **upgrade if you installed v0.130.0**):
  **(published)** `types/kinetix.ts` declared `KinetixChartDataset` twice
  (now one superset declaration); `Table::getResolvedQuery()` no longer
  mutates the builder passed to `Table::make()` (resolves onto a fresh
  builder); `composer test:ci` and `npm run types:check` mirror the CI
  commands so local green predicts pipeline green.

## [0.130.0] - 2026-08-03

- **(published)** `Table::stats()` — KPI cards above a table:
  `TableStat::make('Total')->count()/sum()/avg()/min()/max()` with
  `where()`/`whereNull()`/`whereNotNull()` conditions, `icon()`, `color()`,
  `description()`, `url()`, formatting helpers (`numeric()`, `money()`,
  `prefix()`, `suffix()`) and `visible()/hidden()/can()` (an invisible card
  is never computed). Every card compiles into a conditional aggregate inside
  ONE shared query; cards follow the table's active filters over the whole
  filtered set (`ignoreFilters()` opts out and shares a second query;
  `using()` is the explicit one-query escape hatch). Available on Resources
  via `Resource::table()`.
- **(published)** `KinetixLanguageSwitcher` gains a `variant` prop:
  `dropdown` (default) or `select` (built on `KinetixSelect`, with `label`
  and `:show-label="false"`).
- Numeric/money formatting shared via a `FormatsAggregateValue` concern;
  `KinetixTable`'s root is now a wrapper holding stat cards + the table card
  (attrs still forwarded to the table card); two language switchers on one
  page stay in sync — `current` is now derived from vue-i18n's locale
  (per-app, still per-request under SSR).

## [0.129.0] - 2026-08-03

- **Security:** inline cell edits/reorder now fully authorized (table-scoped record resolution, policy or `Table::writeAbility()`, user-bound expiring descriptors — `kinetix.tables.token_ttl`, default 24h); signed descriptors user-bound and expiring across tables, kanban, searchable Selects and TableRepeater; exports/imports gated by `Exporter::authorize()` / `Importer::authorize()`; generated artifacts (exports, import files, report runs, GDPR dumps) moved to `kinetix.filesystem.private_disk` (default `local`); download links recipient-bound and expiring (`kinetix.exports.download_ttl`); CSV/XLSX formula injection neutralized; uploads reject browser-executable files (`kinetix.filesystem.upload_blocked_extensions`, `upload_max_size`) and are stored per user (`kinetix.filesystem.scope_uploads_by_user`, default on); membership provision admin endpoints team-scoped; impersonation cannot be laundered into role management (`kinetix.impersonation.protected_permissions`); `Select::searchScope()` bounds remote search; `perPage` clamped (`kinetix.tables.max_per_page`); LIKE escaping in `AddressFilter`; PDF colour validation; `MediaManager::sync()` path constraints.
- Fixed: `php artisan route:cache` works (closure routes converted to controllers); the `kinetix-components` publish tag now includes `resources/js/icons` and `resources/js/plugins` so the published frontend builds; `KinetixConfirmModal` / `KinetixSheet` gain focus trap, initial focus, restore and `aria-labelledby` (`useKinetixFocusTrap`); kanban column virtualization bug (`virtual.enabled` read without `.value`); queued exports/imports/GDPR dumps declare `tries`/`backoff`/`failed()` and report failures; `validateEnvironment()` no longer runs per production request; missing-dependency guards for spatie/laravel-permission and laravel/socialite; stray timers cleared on unmount.
- **Breaking (published):** vendor-managed files renamed to never claim a host filename — `stores/kinetixNotifications.ts`, `stores/kinetixTours.ts`, `useKinetixMasonryColumns` / `useKinetixShadcnVariants` / `useKinetixStatusColor`, `icons/kinetixBrands*`. Update your imports.
- Misc: `KinetixTableCell` uses a component map; MediaLibrary grid virtualizes past a threshold; widgets serialize through `WidgetData` (generated TS contract); endpoint messages translated in 7 locales; slimmer Packagist dist via `.gitattributes`; `composer.json` `suggest` lists the optional packages the code guards for.

## [0.128.0] - 2026-08-03

- **Breaking:** form grid defaults changed — a field's default `columnSpan` is now **1** (was `'full'`); form root is 1 column, `Grid::make()` is 2, `Section`/`Fieldset`/`Tab`/`Step` are 1 (all were 12). Simple forms render identically; a field with no explicit span inside an explicit `Grid::make(12)` (or `->columns(12)`) now takes 1/12 — add `->columnSpanFull()` or drop the explicit count. Explicit spans inside explicit grids are unaffected; infolists keep their 12-column system.

## [0.127.0] - 2026-08-02

- `Select::relationship($name, $titleColumn, $modifyQueryUsing)` on form fields, inherited by `CheckboxList` and `Radio`; `Form` hands its model to relationship-aware fields (`ResolvesRelationships` contract), falling back to `options()` without one.
- `relationship()` composes with `searchable()` — the remote-search token derives from the relation; the query modifier travels in the token only as the class-string of an invokable class (closures are not serializable there).
- New config `kinetix.forms.relationship_options_limit` (default 200); `SelectFilter::relationship()` options are now capped and log a warning when truncated instead of loading every related row.

## [0.126.0] - 2026-08-02

- Column summaries now share a single aggregate query (`sum`/`avg`/`min`/`max`/`count` folded into one scan) instead of one query per summarizer; summarizers with a `query()` scope or `using()` callback keep their own query.
- New `Summarizer::aggregateExpressions()` / `summarizeFromValues()` / `isBatchable()` — the contract for custom summarizers to join the shared scan; not implementing it just keeps the per-summarizer query.

## [0.125.0] - 2026-08-02

- `Table::cursorPaginated()` — seek-based pagination (`WHERE (sort, id) > (…)`) so deep pages cost the same; the primary key is auto-appended to the sort as a tiebreaker; sorts a cursor cannot encode (relation columns, custom `sortable(using:)`) fall back to `simplePaginated()` for that request.
- Payload adds `pagination.nextCursor` / `prevCursor` / `onFirstPage`; the reload contract gains `cursor` (mutually exclusive with `page`, dropped when search/sort/filters/page size change).
- **Breaking:** `TablePaginationData.currentPage`, `from` and `to` are nullable (null in cursor mode); the bundled footer renders prev/next only there. `paginated()` tables unaffected.

## [0.124.0] - 2026-08-02

- `Table::simplePaginated()` — pagination without the `COUNT(*)` (fetches one extra row to detect a next page); `pagination.hasMore` added to the payload and to `useKinetixClientTable` as the mode-independent next-page signal.
- **Breaking:** `TablePaginationData.total` and `.lastPage` are nullable (null in simple mode) — guard custom footer reads before adopting; the bundled footer drops the total line and first/last jumps in simple mode.
- Pagination buttons carry `data-testid` (`page-first`/`page-prev`/`page-next`/`page-last`); new `page_number` and `showing_range` strings in all 7 locales.

## [0.123.0] - 2026-08-02

- Fixed: dot-notation table columns (`author.name`) now derive eager loads from the declared columns — no more per-row N+1; LIKE wildcards in search input escaped with an explicit `ESCAPE '!'` clause; `kinetix:make-resource` scaffolds `KinetixTeams::currentTeamKey()` instead of `request()->user()->currentTeam->id`.
- New `Happones\Kinetix\Query\KinetixQuery` — shared query primitives (`search()`, `escapeLike()`, `eagerLoad()`, `sortByRelation()`, `direction()`) used by `Table`, select-field search, Spotlight and the API-log/webhook-log feeds; tenancy stays the caller's job via an already-scoped base query (`Resource::getEloquentQuery()`), and grouped OR search terms cannot escape the tenant filter.

## [0.122.0] - 2026-08-02

- API request logs are tenant-aware: rows stamped with the caller's team (URL segment, else the token holder's `currentTeam`), viewer strictly scoped; NULL rows are unattributed and fail closed (prune with `kinetix:api-logs:prune`). `kinetix:doctor` updated for the newly scoped modules.
- Upgrade: `php artisan vendor:publish --tag=kinetix-api-logs-migrations --force` then `php artisan migrate` — additive and idempotent; single-tenant apps unaffected.

## [0.121.0] - 2026-08-02

- Mail Templates are tenant-aware: `team_id` NULL is a global default, teams hold overrides under the same key (uniqueness now `(team_id, key)`); editing a global template from a team forks it (copy-on-write), deleting the fork reverts, deleting the default from a team is refused.
- Announcements are tenant-aware; `KinetixAnnouncements::publishGlobally()` reaches every tenant, and NULL `team_id` entries are platform-wide.
- `ScopedToTeam` gains `->forCurrentTeamOrGlobal()` and `::teamAttributes()` (writes `team_id` only while scoped); `kinetix:doctor` reports tables missing their `team_id` column. Fixed: mail-template edit/delete/test broken with teams on (route parameter now read by name).
- Upgrade: publish `kinetix-mail-templates-migrations` and `kinetix-announcements-migrations` with `--force`, then `migrate` — additive and idempotent; existing rows keep `team_id` NULL and become the global defaults.

## [0.120.0] - 2026-08-02

- **Security:** Reports Center is now tenant-isolated — schedules and runs are stamped with the active team and every query (including `findRun()`/`findSchedule()`) scoped; previously any `viewKinetixReportsCenter` holder could list, run, cancel, download and delete another team's reports.
- Fixed: Activity, Settings, Webhooks, Onboarding and Wizards resolve the tenant from the `{current_team}` URL segment via `KinetixTeams` (with membership check) instead of the user's stored `currentTeam`; a route-model-bound team no longer crashes the `kinetix_config` share (`getRouteKey()`); billing's `{team}` segment is recognized alongside `{current_team}`.
- Added `useKinetixTeams().teamUrl()` and `currentTeamKey` (route-key-based team links, backed by a new `kinetix_config.team` prop); `KinetixTeams::keyFor('module')` as the one tenant resolver; `ScopedToTeam` trait (`->forCurrentTeam()`, `::currentTeamId()`, fails closed); `kinetix:doctor` names enabled global-data modules while teams are on.
- Docs: team-scoping coverage table in `installation.md` (route prefixing ≠ data isolation); exports endpoints documented as deliberately outside the team segment.

## [0.119.0] - 2026-07-30

- **Security:** the team-owner gate bypass no longer short-circuits model policies — it grants only abilities registered in the `PermissionRegistry`; record-bound policy abilities fall through to your policy. `PermissionRegistry::has()` is public for hand-written bypasses.
- **Breaking:** TypeScript declarations now publish to `resources/js/types/kinetix.ts` instead of `types/index.ts` (the app's own barrel, which the publish used to overwrite). Migration: restore your barrel and import Kinetix types from `@/types/kinetix`; `kinetix:upgrade` and `kinetix:doctor` flag a leftover Kinetix-authored `index.ts`.
- Config callbacks accept a `[ClassName::class, 'method']` callable array (container-resolved) — closures in config break `php artisan config:cache`.
- New `php artisan kinetix:doctor` — checks route prefix, module state, duplicated `kinetix.*` route names, half-enabled team scoping, teamless roles, missing `attach_member`, closures in config, duplicated i18n bundles, legacy `types/index.ts`, locally edited published files; non-zero exit, `--json`. Also: `kinetix:upgrade` lists local edits it overwrites; duplicated vue-i18n bundle detection; `kinetix:install` gitignores regenerated output.

## [0.118.0] - 2026-07-30

- New `php artisan kinetix:routes` — lists every registered Kinetix endpoint with resolved URI, name and (`-v`) middleware; `--json`, optional filter; app routes under the same prefix shown too.
- Team-owner gate bypass via config: `kinetix.permissions.owner_bypass` (`true` uses the host's `$user->ownsTeam($team)`, or a callback / invokable class-string); `membership.assignable_roles` accepts a callback receiving the team key; callback config options also accept invokable class-strings to keep `config:cache` working.
- New `vendor:publish --tag=kinetix-skills` publishes the 46 bundled agent skills; `kinetix:install` publishes them by default (`--skip-skills` opts out), `kinetix:upgrade` refreshes, `kinetix.skills_path` retargets (default `.claude/skills`).
- Diagnostics: `kinetix:permissions:sync` lists unprotected global (teamless) roles; boot warning when membership team scoping is on but `attach_member` is null; local-only warning when a host `share()` overwrites the `kinetix_*` Inertia props. Skills and docs now lead with common integration mistakes and the endpoint-prefix contract.

## [0.117.0] - 2026-07-25

- New Product Tours module: backend-declared, permission-aware guided tours (`KinetixTours::tour('posts')->page(...)->permission(...)->steps([TourStep::make(...)])`) shared via the `kinetix_tours` Inertia prop, permission-filtered server-side, with page/url wildcard matching and `auto(false)`.
- One global `<KinetixTours />` host auto-starts the unseen matching tour; driver.js is an opt-in host dependency (`kinetix:install --tours`), lazy-imported and themed by the published `kinetix.css` (light + dark).
- Seen-state drivers: `local` (localStorage, default) or `database` (per-user table, publish `kinetix-tours-migrations`); `useKinetixToursStore` for manual control (`start(id)`, `hasSeen`/`markSeen`/`reset`).
- New `tour_*` strings in all 7 locales; `docs/tours.md`; the dependency-free `useKinetixTour`/`<KinetixTour>` remains for hand-mounted cases.

## [0.116.1] - 2026-07-25

- `kinetix:upgrade` now forwards `kinetix.translations.vue_i18n_options` so multi-locale vue-i18n bundles are the ones recompiled (set `['--multi-locales' => true]` there), and `kinetix:install` appends the vendor-managed publish paths to `.prettierignore` (plus prints the eslint `ignores` equivalent) so host formatters stop churning published copies — existing installs re-run `kinetix:install`.

## [0.116.0] - 2026-07-24

- Permission shapes beyond CRUD: `Feature::access()` for access-only modules (a single `{feature}.access` ability as the matrix's first column); custom in-module abilities render inside their module's expandable row (the header vocabulary stays fixed); `Feature::group('HR')` adds titled sections (`PermissionFeatureData.group`).
- `->can('feature.ability')` server-side gating **(published trait)** for form fields, infolist entries, table columns and actions — evaluated at serialization; a denied component is stripped from the schema, validation rules, submitted state, infolist and table payloads, so gated data never leaves the server.
- New `access` / `role_custom_abilities` strings in all 7 locales; permissions docs cover the shapes and the can-vs-authorize distinction.

## [0.115.1] - 2026-07-24

- **Security:** role management is tenant-isolated under team scoping — listings and mutations scoped to the configured guard plus current team and global (team-NULL) roles; foreign roles 404, global roles are super-admin-only, duplicate names are a 422 instead of a silent `findOrCreate` takeover; permission team context follows the URL's team via `KinetixTeams::currentTeamKey()`; `RoleData.isGlobal` added and the role UIs badge global roles; the `kinetix_permissions` share is cheaper per request; matrix column headers now render generic translated CRUD labels **(published)** with new `view_any`/`delete_any` strings in 7 locales.

## [0.115.0] - 2026-07-23

- New Help Center module: in-app manual rendered from host-owned markdown (`kinetix.help.path`, default `resources/help`); front matter (`title`/`group`/`icon`/`order`/`permission`), locale variants with regional fallback; permission-aware server-side (hidden from index/search, 404 on direct access) plus `<!-- kinetix:can ability -->` block stripping; hardened rendering, metadata-only cache (`kinetix.help.cache`).
- Screenshots via `php artisan kinetix:help-screenshots` driving a publishable Playwright runner (`--tag=kinetix-help-screenshots`) with configurable disk (private disks stream through the authenticated endpoint).
- **(published)** `<KinetixHelpCenter>` (grouped/list views, debounced server-side search) and `<KinetixHelpArticle>` (sanitized HTML, TOC, prev/next), plus `useKinetixHelp()` / `useKinetixHelpToc()`; help articles surface in Spotlight; `kinetix:make-help-page` scaffold; 11 new strings in 7 locales; `docs/help-center.md`.

## [0.114.0] - 2026-07-22

- Plan-gating suite for the frontend **(published)**: the billable's current plan is shared as the `kinetix_billing` Inertia prop; `useKinetixPlan()` (`plan`/`onPlan`/`featureValue`/`canUseFeature`/`hasReachedLimit`/`remaining`) and `<KinetixPlanFeature>` (capability mode `feature="..."`, usage-limit mode `limit="..." :count`, both with a `#denied` slot). Display gating only — the server still enforces via `plan.feature` middleware / `HasPlan`.
- `Plan::remainingLimit()` / `HasPlan::remainingPlanLimit()` — units left before a usage limit (null = unlimited); billing docs cover the helpers and UI gating.

## [0.113.0] - 2026-07-21

- `KinetixRolesOverview` **(published)** — read-only roles-and-permissions matrix (role cards with member counts, per-module rows, full/partial/none cells, sticky header and module column); create/edit reuse the same editor modal as `KinetixRoleMatrix`. New `kinetix:make-roles-page` scaffold behind `roles.manage`; new locale strings in 7 languages.
- Sticky role-matrix editor **(published)**: matrix scrolls in its own container with sticky header row and module column; accessible row toggles (`aria-pressed`, `aria-label`); editor and delete dialogs extracted to reusable `Roles/KinetixRoleEditorModal.vue` / `Roles/KinetixRoleDeleteDialog.vue` — re-publish components.
- Fixed: ESLint crashed with ELOOP following testbench's circular vendor symlink; lint scripts now remove it defensively and accumulated style errors are fixed.

## [0.112.1] - 2026-07-21

- Fixed: the tables/imports/uploads/notifications route groups under `{current_team}` now carry the `kinetix.permissions.team` bridge middleware, so policy checks on them evaluate with team context (they previously denied users whose roles are team-scoped); export endpoints remain the documented exception (token-signed URLs built inside queued jobs), and billing keeps its own `kinetix.billing.teams` flag and `{team}` parameter.

## [0.112.0] - 2026-07-21

- `Resource::getUrl(operation, ?record)` is public API — builds team-aware URLs for resource operations, auto-filling the record's route key and the `{current_team}` segment.
- Fixed: the full-mode scaffold works under team-scoped routes — generated controllers pass server-resolved `storeUrl`/`updateUrl`/`cancelUrl` props and the Create/Edit pages consume them (the Edit page's `recordId` prop is gone; re-scaffold or update customized pages).
- Fixed **(published)**: simple-resource modals clear stale validation errors on open, and closing drops the active form/infolist DTO so nothing stale flashes on reopen.

## [0.111.3] - 2026-07-20

- Fixed **(published)**: role management no longer 403s a team owner whose permissions come from `Gate::before` — `assertCanGrant()` resolves "held" through the Gate, and the `kinetix_permissions` frontend `can()` map now includes Gate-granted registered abilities (prop shape unchanged); docs added on localizing schema labels via `__()` and on the starter-kit wide-table `min-w-0` fix.

## [0.111.1] - 2026-07-17

- Fixed **(published)**: wide tables no longer overflow the viewport in flex layouts — `KinetixTable`'s card carries `min-w-0 max-w-full` and the scaffolded page wrapper adds `min-w-0`, so a too-wide table scrolls locally.

## [0.111.0] - 2026-07-17

- Scaffold polish **(published)**: `kinetix:make-resource` wraps every generated page in a consistent flex container and groups row actions into a "⋯" dropdown (`ActionGroup::make([...])`) by default.
- Fixed: `ActionGroup` is dropped from a row's payload when every child action is hidden/unauthorized, instead of rendering an empty dropdown.

## [0.110.0] - 2026-07-17

- New `Action::route(string $name, array $params = [], string $method = 'get')` — wires actions to named routes (per-record or record-less), fills the `{current_team}` segment, and auto-hides when the route isn't registered; non-`get` methods perform an Inertia visit.
- Generated resources declare their table actions on the resource **(published)** — controllers are thin; full-mode actions use `->route()` (self-hiding), simple-mode use `->modal()`; the full-mode "New" button now comes from the table's self-hiding `CreateAction`.

## [0.109.0] - 2026-07-17

- Full resources scaffold a `show` page **(published)**: `show()` controller method, per-row `ViewAction`, and a `Show.vue` pairing the resource's `infolist()` with a `KinetixPageHeader` carrying Edit/Delete actions.
- New redirect hooks `Resource::getRedirectUrlAfterCreate(Model)` (default index) and `getRedirectUrlAfterSave(Model)` (default stay on edit); override with `static::resolveHref('index'|'edit'|'show', $record)`.
- Simple-resource record modals teleport to `<body>` **(published)**, so overlays are never clipped by the table's container.

## [0.108.1] - 2026-07-17

- Fixed **(published)**: `vue-tsc` type error in `useKinetixRecordModals` — the active form ref is `any` and the infolist ref is typed `KinetixInfolistData`, satisfying the `KinetixForm`/`KinetixInfolist` prop types.

## [0.108.0] - 2026-07-17

- Kinetix-owned in-table modal CRUD for simple resources **(published)**: a `--simple` page is literally `<KinetixTable :table>` with create/edit/view/reorder/delete — opt in with `Table::recordModals(Resource::class)` and `Action::modal('create'|'edit'|'view'|'delete')`; CRUD runs through a signed record endpoint (`_kinetix/tables/record` + `/resolve`) guarded by an encrypted token and the model's policy.
- Fresh-record-on-edit by default **(published)**; configure via new `kinetix.tables.record_source` (`server` default, `row`) or per table with `->recordModals(Resource::class, source: 'row')`.
- New resource hooks `getEloquentQuery()` and `mutateFormDataBeforeSave()`; `kinetix:make-resource --reorderable`; `record_created`/`record_updated`/`record_deleted` strings in all 7 locales **(published)**.
- The `--simple` scaffold is rewritten **(published)**: index-only controller, scaffolded `infolist()`, team overrides with `--team`; regenerate with `kinetix:make-resource {Model} --simple` (a simple resource now needs only its `index` GET route).

## [0.107.1] - 2026-07-17

- The confidential keyring migration is now publishable (`vendor:publish --tag=kinetix-confidential-migrations`); new `kinetix.tables.number_locale` config key for numeric column summaries; doc-vs-code corrections across the feature guides (install steps, component import paths, config defaults, widget CSS property names).

## [0.107.0] - 2026-07-17

- Fixed **(published)**: client-side tables now render toolbar/header actions (with the same in-flight `:disabled` guard as server-driven tables).
- Per-row actions carry their record into the action event **(published)**: `executeAction` receives the row, so `dispatchEvent` actions get `CustomEvent.detail.record` and `inertiaVisit`/`httpRequest` bodies include it.
- `make-resource --simple` scaffolds event-driven modal CRUD: Create/Edit dispatch `kinetix:{slug}-create`/`-edit` browser events and the generated `Index.vue` opens its in-page modal (edit prefilled from the clicked row); replaces the v0.106.0 `?edit` partial-visit approach.

## [0.106.1] - 2026-07-17

- `kinetix:make-resource` full multi-page mode now scaffolds per-row `EditAction` (navigates to the edit page) and `DeleteAction` (confirm then `DELETE`) — previously the full-mode table had no row actions; regenerate to pick this up.

## [0.106.0] - 2026-07-17

- Fixed: `kinetix:make-resource --simple` scaffolds a working modal CRUD — the generated controller attaches per-row `EditAction` (re-renders the index with `?edit={id}` via an Inertia partial visit, opening the modal prefilled) and `DeleteAction` (confirm then `DELETE`); the controller passes an `editRecord` prop that `Index.vue` consumes. Regenerate simple resources to pick this up.

## [0.105.0] - 2026-07-16

- Actions can no longer be double-submitted: `executeAction` is async, `useActionConfirmation` tracks `processing`, buttons disable and the confirm modal stays open (spinner) until the request resolves — applies to record/toolbar/footer/bulk, dropdown, page header, infolist and calendar-event actions. **(published)**
- Failed background actions surface the server's error message via new `action_failed` translation key (all locales).
- New-tab actions open with `noopener,noreferrer` (reverse-tabnabbing fix). **(published)**
- `KinetixConfirmModal` gains a `processing` prop and no longer self-closes on confirm — if you render it directly, close it from your `@confirm` handler or bind `v-model:open`. **(published)**

## [0.104.1] - 2026-07-16

- Performance: memoized `SuperAdmin::check` (per user × team, WeakMap), cached `discoverResources` scan, one-query permission sync, O(1) role-matrix cells; new `useKinetixRoleEditor` composable dedupes role save/delete flows and `KinetixRoleManager` shows member counts. **(published)**

## [0.104.0] - 2026-07-16

- Role-management endpoints hardened against privilege escalation (super-admin bypasses all): submitted permission keys allowlisted against the registry (422), managers can only grant permissions they hold (403), and protected roles (new `permissions.protected_roles` config, default super-admin role) can't be created/renamed/edited/deleted; self-revocation of `roles.manage` rolls back (403). New shared `Permissions\SuperAdmin` class. **(published)**
- **Breaking:** previously any `roles.manage` holder could grant any permission — give role administrators the seeded `admin` role or super-admin to manage the full catalog.
- Super-admins no longer see permission-gated UI as denied: `kinetix_permissions` carries `isSuperAdmin`, honored by `can()`/`canAny()`/`canAll()`/`<KinetixCan>`; `useKinetixCan` uses a Set (O(1)). **(published)**

## [0.103.1] - 2026-07-16

- Fixes `vue-tsc` type errors from 0.103.0 (virtualization refs, virtual-row key, date-range filter cast, `buildTableQuery` payload type); adds `kinetix:install --tanstack` to install the virtualization peers (`@tanstack/vue-table`, `@tanstack/vue-virtual`).

## [0.103.0] - 2026-07-16

- Internal refactor of the five largest components (`KinetixTable`, `KinetixEventCalendar`, `KinetixFormSchema`, `KinetixWizard`, `KinetixIntegrationLogs`) into composables and subcomponents under `components/{Table,Calendar,Form,Wizard,IntegrationLogs}/`; `v-if` chains replaced by component maps, table rows gain `v-memo`. No public API change. **(published)** — re-publish with `php artisan vendor:publish --tag=kinetix-components --force`.
- Charts code-split: `@unovis/vue` is async-loaded via `widgets/UnovisChartCanvas.vue` only when a chart renders. **(published)**
- O(1) selection membership (Set instead of `includes()`) in role/permission matrices, checkbox list, token and webhook managers. **(published)**
- Threshold-gated list virtualization via new `useKinetixVirtualRows` (over `@tanstack/vue-virtual`, new optional peer), applied to `KinetixComments` and `KinetixKanban`; lists ≤ 40 rows render in full. **(published)**

## [0.102.0] - 2026-07-15

- Tables: sort by relationship columns (`TextColumn::make('author.name')->sortable()`) via correlated subquery (`BelongsTo`/`HasOne`), sort keys allowlisted; `->sortable(using: fn (Builder $q, string $dir) => ...)` for custom sorts.
- Tables: client-side rendering mode — `Table::make(...)->clientSide()` ships the capped (default 500) result set once; search/sort/pagination run in-browser via an async-loaded renderer (`KinetixDataTable`). `@tanstack/vue-table` is a new optional peer; server-driven tables never load it. **(published)**

## [0.101.0] - 2026-07-15

- Forms validation: `KinetixFormRequest` + `ResolvesKinetixForm` trait derive `rules()`/`messages()`/`attributes()` from the form schema; `dehydratedState()` returns the validated, dehydrated payload (namespace `Happones\Kinetix\Forms\Http`).
- Live validation via Precognition: opt in with `Form::precognitive()`/`Form::validationUrl()` plus the `HandlePrecognitiveRequests` middleware; ships a built-in client (`useKinetixPrecognition`) with zero new dependencies.
- Custom messages/attributes: `Field::validationMessages()`/`validationAttribute()`, `Form::messages()`/`validationAttributes()`; fields default `:attribute` to their label.
- Error focus in Tabs & Wizards: `KinetixForm` reads Inertia's `errors` bag automatically, marks/jumps to the first errored tab or step (navigable even under `linear`), focuses the first errored field; `KinetixWizard` gains `errorSteps`. **(published)**

## [0.99.0] - 2026-07-12

- Confidential Fields — field-level encryption, new namespace `Happones\Kinetix\Confidential` and config `kinetix.confidential`, zero new dependencies: `ConfidentialCast` encrypts at rest and masks on read everywhere (per-field `':<visible>,<head|tail>'` control); legacy plaintext reads safely and migrates via `php artisan kinetix:confidential:encrypt-existing`. **(published)**
- Reveal gate: `<KinetixConfidentialUnlock>` (zero props) prompts for the current password and opens a session-scoped reveal window (`reveal_ttl_minutes`, default 5); queued jobs stay masked by design.
- Key management: single current DEK in `kinetix_confidential_keys`, rotated via `php artisan kinetix:confidential:rotate-key` (old keys retained); unwrapped key cached (`key_cache_ttl_minutes`); zero-dependency local key manager wrapping via `APP_KEY`, custom KMS/Vault via the 2-method `KeyManager` interface.

## [0.98.0] - 2026-07-12

- Reports Center — queued, DB-tracked CSV/XLSX report generation; new namespace `Happones\Kinetix\ReportsCenter` and config `kinetix.reports_center` (independent from the email-only `kinetix.reports`). `Report` classes via `php artisan kinetix:make-report {name}`, auto-discovered in `app/Kinetix/Reports` (or `KinetixReportsCenter::register()`).
- Runs tracked in `kinetix_report_runs` (`pending → running → completed|failed|cancelled`) with per-chunk progress; cooperative cancellation works on every queue driver; retry dispatches a fresh run; downloads are disk-agnostic and expire (`php artisan kinetix:report-runs:prune`).
- Scheduling: `ReportSchedule` (`once`/`daily`/`weekly`/`monthly`) dispatched by `php artisan kinetix:report-schedules:dispatch-due` from the host's scheduler.
- Components: `<KinetixReportLauncher>`, `<KinetixReportRunsTable>`, `<KinetixReportSchedules>`, and the tabbed `<KinetixReportsCenter>` — all zero-prop, self-fetching, polling on `kinetix.reports_center.poll`. **(published)**

## [0.97.0] - 2026-07-12

- `<KinetixCookieConsent>` — accept/decline cookie consent bar; config-only (`kinetix.cookie_consent`: `enabled`, `cookie_name`, `expiry_days`, `position`, `policy_url`), shared as `kinetix_cookie_consent`, visibility resolved client-side via `useKinetixCookieConsent()` (plain browser cookie). **(published)**

## [0.96.0] - 2026-07-12

- Calendar: switching to `week`/`day` view auto-scrolls the hourly grid to the current time (no-op outside `startHour`/`endHour`).
- `Calendar::eventActions(array $actions)` — per-event actions resolved against each event's record like `Table::recordActions()`, using the shared `Action` builder/engine; rendered in both the details modal and sheet. `CalendarEventData` gains `actions` (default `[]`). **(published)**

## [0.95.0] - 2026-07-12

- `WidgetsGrid::masonry(int|array $columns = 3)` — column-balanced masonry layout (shortest-column placement, `columnSpan` ignored) via new `<KinetixMasonryColumns>` and `useMasonryColumns.ts`.
- `WidgetsGrid::gap(...)` (default `'1.5rem'`) and `->dense()` — both accept responsive breakpoint maps like `columns()`.
- New self-polling widget types `queue-stats` / `health-status` (`QueueStatsWidget`/`HealthStatusWidget`) to position and gate the live queue/health panels inside a grid; stats-overview cards now use CSS `@container` queries. **(published)**

## [0.94.1] - 2026-07-12

- `ProgressWidget::display()`/`caption()` now accept `?string` instead of rejecting `null`.

## [0.94.0] - 2026-07-12

- `<KinetixTimezonePicker>` — standalone searchable timezone combobox over all runtime-supported IANA zones (`Intl.supportedValuesOf`); props: `regions`, `display` (`name|offset|both`), `groupByRegion`, `showCurrentTime`, `clearable`. Docs: `docs/timezone-picker.md`. **(published)**

## [0.93.0] - 2026-07-12

- Calendar timezone support: `Calendar::timezone(string|Closure|null)` (default `app.timezone` via new `Support\KinetixTimezone`); events serialize as absolute ISO-8601 datetimes, re-renderable under any zone including a client `timezone` prop override; `CalendarEventData` gains `allDay` and `description` (`Calendar::description()`).
- Month/week/day views via new `views` prop (default `['month']`); week/day render an hourly grid with all-day banner and current-time indicator; `startHour`/`endHour`, `anchorDate`.
- Event details popup: built-in modal or new standalone `<KinetixSheet>` primitive (`event-display="sheet"`, `sheet-side`); `:show-event-details="false"` opts out. **(published)**
- **Breaking:** `CalendarEventData.start`/`.end` changed from `Y-m-d` date strings to full ISO-8601 datetimes with UTC offset — update any code reading `calendar.events[].start`/`.end` directly; `CalendarData` gains a required `timezone` field.

## [0.92.0] - 2026-07-11

- `<KinetixWizard>` `stepLayout` (`inline` (default) | `stacked` | `tooltip`, horizontal only) — `stacked` always shows labels, `tooltip` shows indicators only with hover/focus labels; PHP `Wizard::make()->stepLayout(...)`.
- Per-step `color` (`success|danger|warning|info|primary|gray`) accents active/complete indicators; upcoming steps stay neutral. Applies to both the standalone component and PHP `Wizard`/`Step` builders. **(published)**

## [0.91.2] - 2026-07-11

- `<KinetixUsageMeters>` (and the `kinetix:make-billing` scaffold) no longer blank the billing page when `usage` is missing — `metrics` is optional with a `[]` default and null-safe fallback. **(published)**

## [0.91.1] - 2026-07-11

- `<KinetixWizard>` horizontal stepper no longer overflows with many/long steps — the indicator scrolls internally (`overflow-x-auto`) and titles/descriptions truncate. **(published)**

## [0.91.0] - 2026-07-10

- Role/permission-gated Widgets, Form fields & Infolist entries: `Widgets\Widget` gains `->visible()`, `->hidden()`, `->authorize()` and `shouldRender()`; `WidgetsGrid::toArray()` filters unauthorized widgets before computing data (denied users never trigger the widget's query).
- Form and Infolist components adopt the shared `HasAuthorization` trait (`->authorize(string $ability, mixed $subject = null)`); record-dependent abilities defer until a record exists; unauthorized fields/entries are dropped from validation, hydration and the payload.

## [0.90.0] - 2026-07-10

- Metered-usage billing: `Billing\UsageMetric` fluent VO declared via the billable's `meteredUsage(?Plan $plan): array` (implementing `ProvidesUsageMetrics` optional); `BillingManager::usage()` resolves limits (explicit or plan `features.usage.{key}`), caps percent at 100, flags `overLimit`, threshold-based color overridable per metric.
- `BillingManager::reportUsage(int $quantity = 1, ?string $priceId = null)` wraps Cashier metered reporting.
- `<KinetixUsageMeters>` progress-bar card (renders nothing when empty), wired into the `kinetix:make-billing` scaffold; shared `statusFillClass()` in `useStatusColor.ts`; new i18n keys in all seven locales. **(published)**

## [0.89.0] - 2026-07-10

- Chinese (zh), Japanese (ja) and Russian (ru) translations — full catalogs; shipped locales now en, es, fr, pt, zh, ja, ru.
- Selective translation publishing: `kinetix.translations.locales` (array or `KINETIX_TRANSLATION_LOCALES=en,es`) controls which catalogs `--tag=kinetix-translations` copies and `kinetix:upgrade` refreshes.

## [0.88.2] - 2026-07-10

- New `ProvidesPdfData` contract — implement `toPdfData(): array` and pass the model directly to `KinetixPdf::render()/pdf()` (hybrid method detection; plain arrays keep working); docs cover the model setup end-to-end.

## [0.88.1] - 2026-07-10

- Webhook delivery-log knobs: `kinetix.webhooks.log_payloads` (default `true`) and `kinetix.webhooks.response_limit` (previously hardcoded 1000 chars), applied by both the native job and the spatie bridge; docs gain a delivery-log section.

## [0.88.0] - 2026-07-10

- PDF Templates — configurable document formats: `PdfTemplate` classes (`static $key`, `fields()`, `sampleData()`, `paper()`, `logo()`) with a built-in generic document plus `html()`/Blade `view()` escape hatches.
- Declarative `PdfField` knobs (color, text, select, toggle, number) rendered by `<KinetixPdfTemplate>` — live iframe preview, per-template (and per-team) persisted settings, reset, sample-PDF download; `KinetixPdf` facade (`register`/`render`/`pdf`) applies stored settings.
- Driver auto-detection: `spatie/laravel-pdf` → `barryvdh/laravel-dompdf` → `dompdf/dompdf` (`kinetix.pdf.driver`); endpoints gated by `viewKinetixPdf`; migration tag `kinetix-pdf-migrations`. **(published)**

## [0.87.0] - 2026-07-10

- New `kinetix:upgrade` command re-publishes volatile published assets (components, composables, stores, TS types, translations; recompiles the Vue i18n bundle when available), only refreshing targets the app already published. `kinetix:install` registers `@php artisan kinetix:upgrade` in the host composer.json's `post-autoload-dump` (idempotent) — remove the hook if you keep local edits to published files.

## [0.86.1] - 2026-07-10

- `KinetixTokenManager` list polish: creation date shown, expiry badge next to the name, mobile-friendly row layout. **(published)**

## [0.86.0] - 2026-07-10

- Token expiration — optional expiration date on the developer-token create form (future dates only, validated 422 otherwise), persisted via Sanctum's native `expires_at`, surfaced as `TokenData.expiresAt` with an "Expired" badge in the list. **(published)**

## [0.85.0] - 2026-07-10

- API request logs (opt-in `kinetix.api_logs`): `kinetix.api-log` middleware logs method/path/status/duration/ip/token per request in `terminate()`; bodies opt-in, size-capped, sensitive keys redacted. Feed at `GET {prefix}/api-logs` (gate `viewKinetixApiLogs`), migration tag `kinetix-api-logs-migrations`, retention via `kinetix:api-logs:prune`.
- Webhook delivery logs enriched (`WebhookLogData` carries payload, response, endpoint name/URL); new cross-endpoint feed `GET {prefix}/webhooks/logs` (`webhooks.manage`) with filters.
- `<KinetixIntegrationLogs>` viewer — tabbed feeds (or single via `only`), filters, debounced search, pagination, detail modal with one-click webhook redelivery. **(published)**

## [0.84.0] - 2026-07-10

- `KinetixRoleMatrix` — spreadsheet-style role manager (role cards with member counts, modal editor with feature rows × ability columns, row-toggle by module); same endpoints, `roles.manage` gating and team rules as `KinetixRoleManager`. **(published)**
- `GET {prefix}/permissions/roles` now includes `usersCount` per role.
- `KinetixMemberProvisioner` polish: headline-cased role options (raw slug still submitted), better email placeholder. **(published)**

## [0.83.0] - 2026-07-09

- `{current_team}` is now resolved by route key with a membership check via new `KinetixTeams::currentTeamKey()` — slug/uuid-routed teams work, non-member teams 404; hosts without a teams relation keep the legacy raw-segment behavior. Shared route-prefix URLs use `currentTeam->getRouteKey()`.

## [0.82.0] - 2026-07-09

- Per-module `teams` flags now inherit the global `kinetix.teams` (tri-state: `null` inherits, `true`/`false` overrides), so `KINETIX_TEAMS_ENABLED=true` team-scopes the whole suite; resolution via new `Support\KinetixTeams::enabledFor($module)`. **(published config)** Upgrade: re-publish `kinetix-config` (or set flags to `env('…_TEAMS')` with no default) to adopt inheritance — previously published configs pin each flag to `false`.

## [0.81.0] - 2026-07-09

- Import template download — the import modal offers a "Download template" CSV (header row = importer column labels, auto-mapped on re-upload); per-importer `protected bool $downloadableTemplate = false` and `protected ?string $templateFileName`; new `GET {prefix}/imports/template?importer={token}` endpoint (`kinetix.imports.template`), `KinetixImporter` accepts a `template` prop; i18n `download_template` in en/es/fr/pt. **(published)**

## [0.80.1] - 2026-07-09

- CI fixes: esbuild npm override conflict breaking `npm ci`, testbench
  `query()` helper collision renamed, workflows bumped Node 20 → 22.

## [0.80.0] - 2026-07-09

- `money()` on `TextColumn` and infolist `TextEntry` is now locale-aware via
  intl `NumberFormatter::CURRENCY`; new signature
  `money(string $currency = 'USD', int $divideBy = 1, ?string $locale = null)`
  (`$divideBy` converts minor units, e.g. cents); locale resolves argument →
  `->locale()` → app locale, with a `CODE 1,234.50` fallback without ext-intl.
  Shared `FormatsMoney` concern, mirroring `Summarizer::money()`.

## [0.79.0] - 2026-07-09

- Locale-aware dates: `->date()` / `->dateTime()` with no argument now render
  through Carbon `isoFormat()` in the app locale; new `->isoDate($tokens?)` /
  `->isoDateTime($tokens?)` and per-column/entry `->locale()` override; shared
  `FormatsDates` concern for `TextColumn` and `TextEntry`.
- New `kinetix.formats` config block — app-wide default date/datetime tokens
  (`KINETIX_DATE_FORMAT` / `KINETIX_DATETIME_FORMAT` env keys).
- Date/Month/Week/Range pickers, date filters and `NumberField` now default to
  the application locale (as BCP-47) instead of the browser locale; an explicit
  `->locale()` still wins. **(published — no frontend change required; value
  is serialized from the backend)**
- Behavior change: argument-less `->date()` / `->dateTime()` output is now
  localized instead of fixed English `M j, Y`; call `->date('M j, Y')` to keep
  the exact old output.

## [0.78.0] - 2026-07-09

- Hardening fixes: kanban grouping/moves handle enum `statusColumn` casts;
  the `kanban-move` endpoint now authorizes the record (policy `update` or
  `->authorizeMove()` ability, `->moveScope()` seals tenant constraints into
  the encrypted descriptor); queued imports keep tenant context via the new
  `Importer::context(Request): array` hook (restored as `$this->context` on
  the worker); the `Gate::before` super-admin bypass honors teamless role
  assignments so platform admins keep access inside every team.
- Teams/permissions: new `kinetix-permission-team-migrations` publish tag
  (nullable `team_id` outside the pivot primary key, enabling global +
  team-scoped roles) and a boot-time `Log::warning` when
  `kinetix.permissions.teams` is true but spatie's `permission.teams` is false.
- Table/form API additions: `Column::state()` / `getStateUsing()`,
  `SelectFilter::relationship()` (also `MultiSelectFilter`),
  `Component::columnSpanFull()`, `OnboardingStep::cta()` Closure href,
  `searchable()` / `searchUsing()` on select filters (remote search via
  `KinetixCombobox`), new reusable `KinetixCheckboxList`, new `ViewColumn`
  (host-registered Vue cell components) and `ProgressColumn`, dynamic
  `cell-{column}` scoped slots in `KinetixTable`, and automatic detection of
  `getLabel()` / `getColor()` / `getIcon()` methods on enums for the
  `HasLabel` / `HasColor` / `HasIcon` contracts. **(published)**
- Billing: `is_free` plans column with `Plan::isFree()`; generic trial
  `trial_plan` support — with `trial_generic` enabled, `subscribe()` on a plan
  with `trial_days` starts a database trial (no Stripe subscription or card);
  consumers must add a nullable string `trial_plan` column to the billable
  table; `subscriptionData()` gains `trialPlan`, TS types gain
  `trialPlan` / `trialDays`, and the subscription status component shows the
  trialed plan (new `billing_trial_active_plan` i18n key). **(published)**

## [0.69.3] - 2026-07-02

- `BillingManager::subscribe()` no longer requires an upfront payment method
  for free plans, Stripe trials, or users with a default payment method on
  file. **(published)**

## [0.69.2] - 2026-07-02

- `KinetixPlanCard` shows a trial-days badge under the price; new
  `showPlanTrials` prop on `KinetixPricingTable` to hide the badges.
  **(published)**

## [0.69.1] - 2026-07-02

- New `trial_generic` config setting isolating database-driven generic trials
  from Stripe subscription trials (when active, new Stripe subscriptions
  ignore plan `trial_days` to prevent double-trialling). **(published)**

## [0.69.0] - 2026-07-02

- Plan trials: new `trial_days` column on the `plans` table — new
  subscriptions start with those trial days in Stripe. **(published)**
- `BillingManager::subscriptionData()` now reports trial details (`onTrial`,
  `trialEndsAt`, `onGenericTrial`); `KinetixSubscriptionStatus.vue` shows a
  trial badge and active-trial banner. **(published)**

## [0.68.8] - 2026-07-02

- `BillingManager::resolve()` handles a string/integer `{team}` route
  parameter by querying the corresponding model, avoiding type-mismatch
  crashes. **(published)**

## [0.68.7] - 2026-07-02

- Team billing route prefix corrected to `{team}/billing` (drops the `/teams`
  segment). **(published)**

## [0.68.6] - 2026-07-02

- Team billing support: new `billing.teams` config key
  (`KINETIX_BILLING_TEAMS` env) prefixes billing routes with
  `teams/{team}/billing` and resolves the team model from the request or the
  user's `currentTeam`; billing setup guide updated (Cashier migrations
  publish, `@stripe/stripe-js`, team-scoped setup). **(published)**

## [0.68.5] - 2026-07-01

- `billing.plan_model` config default changed to a string class path to avoid
  class-loading errors in host apps. **(published)**

## [0.68.4] - 2026-07-01

- `KinetixChartWidget` gains null-safety guards on data accessors and an
  empty-state fallback, avoiding runtime TypeError crashes. **(published)**

## [0.68.3] - 2026-07-01

- `KinetixPricingTable` imports `KinetixPlanCard` relatively, fixing
  compilation in host apps publishing under a subdirectory. **(published)**

## [0.68.2] - 2026-07-01

- Fixed `useKinetixStripe` dynamic-import resolution and a flaky calendar
  test; billing page template grid realigned and the "Secure Payments" section
  extracted to a reusable `KinetixSecurePayments.vue`. **(published)**

## [0.68.0] - 2026-06-27

- `AddressPicker::except()` — hide address sub-fields without spelling out the
  full allowlist; composes after `->fields()`. **(published)**

## [0.67.0] - 2026-06-27

- New `ProgressWidget` — goal/quota panel as a horizontal bar or circular
  ring; fluent `value()` / `target()` / `display()` / `caption()` / `color()` /
  `ring()`; registered as `type: 'progress'`. **(published)**

## [0.66.0] - 2026-06-27

- Chart area fills now use a per-series gradient; `Carbon` typehints widened
  to `CarbonInterface`; notification bell trigger uses the shared
  `buttonVariants`.
- New Mail Templates module (`mail_templates`, optional, **(published)**) —
  editable email templates (subject + Markdown/HTML with `{{ variable }}`
  placeholders) stored in `kinetix_mail_templates`, managed via
  `<KinetixMailTemplates>` (list, editor, live preview, send-test); send with
  `KinetixMail::send($to, $key, $data)` (also `render()` / `test()`); gated by
  the `viewKinetixMail` ability; migration tag
  `kinetix-mail-templates-migrations`.
- Fixed vue-i18n compilation crashes from literal `{{ … }}` / `@` in
  translation strings.

## [0.64.0] - 2026-06-27

- New `HeroWidget` (`type: hero`) — greeting + headline value, delta line and
  primary action button, with optional gradient; `ChartWidget::metric()` adds
  headline figures/badges to the chart header (new `KinetixChartMetric` TS
  type). **(published)**
- New `RatingWidget` (`type: rating`) — average score with proportional stars
  and a per-level breakdown of review counts as colored bars;
  `->average()->total()->breakdown([...])`. **(published)**

## [0.62.0] - 2026-06-27

- Period filter end to end **(published)** — `KinetixPeriodFilter.vue`
  (segmented buttons or select), `useKinetixPeriod()` composable (period from
  `?period=`, client-side range, server navigation), and the `Support\Period`
  PHP parser (`range()`, `fromRequest()`, `scope()`); one shared key set
  (`today`/`yesterday`/`7d`/`30d`/`90d`/`month`/`year`/`all` + `custom`)
  keeps client and server in agreement.

## [0.61.0] - 2026-06-27

- Stat cards gain `->badge($text, $color)` trend chips and `->url()` footer
  links; `Widget::headerAction($label, $url, $icon?)` adds header link/button
  actions to Chart, Table and List widgets. **(published)**

## [0.60.0] - 2026-06-27

- More `ChartWidget` variants **(published)**: `chartType('horizontalBar')`,
  stacked areas, stacked bars via `->stacked()`, `->legend()`, and donut
  `->centerLabel($value, $caption)`.

## [0.59.0] - 2026-06-27

- Richer dashboard widgets **(published)**: stat cards gain
  `->icon()->iconColor()` leading icon badges; new `ListWidget` (`type: list`)
  feed panel with `ListItem` icon/subtitle/value/badge/progress/url rows and a
  footer action; chart `area` type; more common dashboard icons in
  `resolveIcon()`.

## [0.58.0] - 2026-06-27

- Failed-job retry/delete in the Queue widget **(published)** —
  `QueueMetrics::failed()` lists recent failed jobs (with or without Horizon),
  `retry($id)` / `forget($id)` backed by new gated endpoints
  `POST {prefix}/queue/retry` and `DELETE {prefix}/queue/failed`;
  `useKinetixQueue()` gains `retry` / `forget`.

## [0.57.0] - 2026-06-27

- New Scheduled Reports module (`reports`, optional) — email an Exporter's
  output on a schedule: register with `KinetixReports::register(
  ScheduledReport::make(...))`, run `kinetix:reports:send` from the scheduler
  (`--frequency=daily|weekly|monthly` or by key); builds CSV/XLSX/PDF via the
  shared `FileWriter` pipeline and mails it as a queueable attachment.
  Backend-only.

## [0.56.0] - 2026-06-27

- New `MediaLibrary` form field **(published)** — multi-file media manager
  (drag-drop upload, thumbnail grid, drag-to-reorder, delete, preview) built
  on `FileUpload`; optional spatie/laravel-medialibrary integration via
  `KinetixMedia::items()` / `KinetixMedia::sync()` (no-op without spatie, so
  the same form code works either way).

## [0.55.0] - 2026-06-27

- `TextInput::copyable()` / `->revealable()` (click-to-copy and masked
  reveal-toggle inputs, new `KinetixCopyableInput.vue`) and
  `Column::copyable()` hover click-to-copy on any table cell. **(published)**

## [0.54.0] - 2026-06-27

- New `TableRepeater` form field **(published)** — a repeater rendered as an
  editable spreadsheet-style table with footer summaries
  (`sum`/`avg`/`count`/`min`/`max`), CSV export, and deferred (default) or
  autosave (`->relationship('items')->autosave()`) persistence via a
  signed-descriptor endpoint; new `kinetix.table-repeater.*` routes and
  `useKinetixTableRepeater()` composable.

## [0.53.0] - 2026-06-27

- New System health widget (`health`, optional, **(published)**) —
  `HealthMetrics` reads spatie/laravel-health stored results (works without
  the package installed); gated `GET {prefix}/health` endpoint (ability
  `viewKinetixHealth`), `<KinetixHealthStatus />` polling component,
  `useKinetixHealth()` composable and `kinetix_health` Inertia share.

## [0.52.0] - 2026-06-27

- New Queue health widget (`queue`, optional, **(published)**) —
  `QueueMetrics` reads Horizon repositories when installed and falls back to
  queue sizes + `failed_jobs` otherwise; gated `GET {prefix}/queue` endpoint
  (ability `viewKinetixQueue`), `<KinetixQueueStats />` polling component,
  `useKinetixQueue()` composable, `kinetix_queue` Inertia share; new config
  keys `queues` and `poll`.

## [0.51.0] - 2026-06-27

- New Presence module (`presence`, optional, **(published)**) — live online
  indicators over a Reverb/Pusher presence channel; Kinetix registers the
  team-aware channel authorization and shares the channel via the
  `kinetix_presence` Inertia prop; `<KinetixOnlineUsers />` avatar facepile
  and `useKinetixPresence()` composable; config keys `channel`,
  `name_attribute`, `avatar_attribute`; requires broadcasting
  (`kinetix:install --broadcasting`).

## [0.50.0] - 2026-06-27

- Resource breadcrumbs **(published)** —
  `Resource::breadcrumbs($operation, $record?)` auto-derives the trail for
  `index`/`create`/`edit`/`show` from navigation label, record title
  (override via `$recordTitleAttribute`) and route base name (override via
  `$routeBaseName`), auto-filling record and `current_team` route params;
  `kinetix:make-resource` now emits breadcrumbs from each controller action
  and a typed `breadcrumbs` page prop.

## [0.49.0] - 2026-06-27

- **Team Switcher module** (`team_switcher`, optional, **(published)**) — header dropdown to switch the active team. Kinetix does not own the `Team` model: it resolves teams by convention (`teams_relation`/`current_relation`/`name_attribute`) and shares them with switch URLs (from `switch_route`) via the `kinetix_teams` Inertia prop; optional `create_route` adds a "New team" entry. `<KinetixTeamSwitcher />` + `useKinetixTeams()`; i18n en/es/fr/pt; degrades gracefully when the route is missing.

## [0.48.0] - 2026-06-27

- **Language Switcher module** (`locale`, optional, **(published)**) — list locales in config, drop `<KinetixLanguageSwitcher />` in the header. Switch is instant via vue-i18n, persisted in session (and on the user's `locale` column with the optional `kinetix-locale-migrations` migration). New `kinetix.locale` middleware applies the persisted locale per request; `POST {prefix}/locale` endpoint is auth-optional so it works on the login screen. `KinetixLocale` static API, `useKinetixLocale()` composable, `kinetix_locale` Inertia prop.

## [0.47.0] - 2026-06-27

- **Wizard `fullWidth` option** (**(published)**) — horizontal step indicator toggle (default `true`); `false` gives a compact, centered indicator. Available on `<KinetixWizard :full-width="false">` and `Wizard::make()->fullWidth(false)`; applies to `stepper`/`default`/`gradient`/`panels` variants.

## [0.46.0] - 2026-06-27

- **Announcements module** (`announcements`, optional, **(published)**) — "what's new" feed with per-user unread badge. `KinetixAnnouncements::publish($title, $body, $level)` (`info`/`feature`/`fix`, optional scheduled `published_at`); header trigger shows unread count + popover, opening marks seen. Backed by `kinetix_announcements` / `kinetix_announcement_views` tables and `useKinetixAnnouncements`; i18n en/es/fr/pt.

## [0.45.0] - 2026-06-27

- **PDF exports** — an `Exporter` may return `'pdf'` from `format()` to produce a landscape-A4 table PDF. Requires the **suggested** `dompdf/dompdf` (^3.0) dependency (only for PDF); CSV/XLSX unchanged; missing dompdf fails fast with an install hint.

## [0.44.0] - 2026-06-27

- **Calendar module** — month-view event scheduler over any Eloquent model via the server-driven `Calendar` builder (`->dateColumn()`, `->endColumn()`, `->title()`, `->color()`, `->url()`, `->query()`, `->heading()`); render `<KinetixEventCalendar :calendar="calendar.toData()" />`.
- 6-week month grid with colored chips, links, "+N more"; client-side month nav; `event-click`/`day-click` events; `week-starts-on` + `locale` props; zero calendar dependency. No migration, route or config. i18n `calendar_*` (en/es/fr/pt).

## [0.43.0] - 2026-06-27

- **Kanban module** — drag-and-drop board over any Eloquent model via the server-driven `Kanban` builder (`->statusColumn()`, `->statuses()` with labels + colors, `->cardTitle()`, `->cardDescription()`, `->query()`, `->heading()`); render `<KinetixKanban :kanban="board.toData()" />`.
- Native HTML5 drag-and-drop persists status moves optimistically (reverts on error) via `POST {prefix}/tables/kanban-move`, guarded by a signed descriptor — only declared status column + statuses are writable. No migration or config flag. i18n `kanban_*` (en/es/fr/pt).

## [0.42.0] - 2026-06-27

- **Saved Views module** (`saved_views`, optional, **(published)**) — per-user table presets. `->saveViews()` on a `Table` adds a Views toolbar dropdown: save search + filters + sort + page size + visible columns under a name, switch presets, star a default. Per-user and team-scoped when `kinetix.teams` is on; backed by `kinetix_saved_views` table + `useKinetixSavedViews`; `TableData.savedViewsKey`. i18n `saved_view*` (en/es/fr/pt).

## [0.41.0] - 2026-06-26

- **Notification Preferences module** (`notification_preferences`, optional, **(published)**) — per-user opt-in matrix of notification types × channels (email / in-app / push). Declare via config or `KinetixNotificationPreferences::types([...])`; gate a notification's `via()` with `channelsFor($user, $type, $channels)` or `allows()`. Defaults to enabled — only opt-outs stored, so new types/channels stay on. `KinetixNotificationPreferences` Vue matrix + composable; `kinetix_notification_preferences` table. i18n `notification_prefs_*` (en/es/fr/pt).

## [0.40.0] - 2026-06-26

- **Tags module** (`tags`, optional, **(published)**) — polymorphic reusable tags stored in their own table (vs the form `TagsInput` string array). `HasKinetixTags` trait + allowlist via `KinetixTags::for([...])`; autocomplete, slug dedupe, automatic team scoping when `kinetix.teams` is on, host `view`/`update` policy honored.
- `TagFilter` table filter (`whereHas`); `KinetixTags` Vue component (chips + autocomplete + create-on-Enter) + `useKinetixTags`; `kinetix_tags` / `kinetix_taggables` tables. i18n `tag_*` (en/es/fr/pt).

## [0.39.0] - 2026-06-26

- Lint & format aligned with the official Laravel Vue starter kit: added `.prettierrc` (single quotes, 4-space, printWidth 80, `prettier-plugin-tailwindcss`), `.prettierignore`, `.editorconfig`; `resources/js` reformatted and now passes `eslint` + `prettier --check`.
- **Comments module** (`comments`, optional, **(published)**) — polymorphic threaded comments. Allowlist models with `KinetixComments::for([...])`; anyone who may view a record can read/post; replies thread one level deep; users edit/delete only their own; deleting a top-level comment removes its replies. `kinetix_comments` table, `useKinetixComments`, `KinetixComments` Vue component. i18n `comment_*` (en/es/fr/pt).

## [0.37.0] - 2026-06-26

- **`KinetixModeToggle`** — drop-in dark-mode header button (Light/Dark/System) via new `useKinetixAppearance`, matching the official starter kit's appearance contract (same `appearance` localStorage key + cookie, `html.dark`, `prefers-color-scheme`).
- **`KinetixAccessibilityMenu`** — compact accessibility quick-menu popover (same controls as `KinetixAccessibilityPanel`) for headers/login/setup.
- `useKinetixAccessibility().set()` now persists server-side best-effort, so the menu works for guests (localStorage mirror still applies).

## [0.36.0] - 2026-06-26

- **`PhoneInput` form field** (`phone-input`, **(published)**) — international phone field with searchable country selector (flag + dial code), storing the full E.164-style string; `->defaultCountry('MX')`, `->countries([...])`. New `Support\DialCodes` map; `KinetixPhoneInput` component.

## [0.35.0] - 2026-06-26

- Two new form fields (**(published)**): **`SlugInput`** (`slug-input`) — live slug generation from a sibling field via `->from('title')` + `->separator()` until manually edited; **`SignaturePad`** (`signature-pad`) — canvas signature storing a PNG data URL, with `->penColor()`, `->backgroundColor()`, `->height()` and Clear. i18n `signature_clear` (en/es/fr/pt).

## [0.34.0] - 2026-06-26

- Three new form fields (**(published)**): **`Slider`** (`slider`) — range slider with `->min()/->max()/->step()`; **`Rating`** (`rating`) — star rating with `->max()` and `->allowHalf()`; **`PinInput`** (`pin-input`) — segmented PIN/OTP input with `->length()`, `->mask()`, `->otp()`, `->numeric()`.

## [0.33.0] - 2026-06-26

- **`NumberField` form field** (`number-field`, **(published)**) — numeric input with stepper buttons, `min`/`max`/`step`, and `Intl.NumberFormat` formatting via `->percent()`, `->currency('USD')`, `->decimals()`, `->numberLocale()`; plus **`NumberInputColumn`** (`number-input`), its inline-editable table twin saving through the cell-update endpoint. `KinetixNumberField` component with a `compact` table mode.

## [0.32.0] - 2026-06-26

- **Wizard `stepper` variant** built on Reka UI Stepper primitives (numbered indicators, titles, descriptions, separators) with a new `orientation` prop (`horizontal`|`vertical`). **Breaking:** `stepper` is now the default wizard variant (was `default`); previous variants remain available.
- **Breaking:** social auth icons are monochrome (`currentColor`) by default in `KinetixSocialButton` / `KinetixConnectedAccounts`; pass `colorized` for brand colors — replaces the previous `branded` prop (which defaulted to on).

## [0.30.0] - 2026-06-26

- **`RichEditor` form field** (`rich-editor`, **(published)**) — rich text field with three swappable drivers via new `config('kinetix.forms.rich_editor')` or per-field `->editor()/->basic()/->tiptap()/->markdown()`: `basic` (default, zero-dependency contenteditable), `tiptap` (optional `@tiptap/core` + `@tiptap/starter-kit`, lazily loaded, inline install notice if missing), `markdown` (zero-dependency textarea + live preview). HTML is not sanitized server-side — escape on output. i18n `editor_*` (en/es/fr/pt).

## [0.29.0] - 2026-06-26

- **`KinetixSocialButton` + bundled brand icons** — reusable single-provider social-auth button (`provider`, `mode="login|link"`, `label`, `branded`, `block`, `variant`, `href`). Local brand icon components under `resources/js/icons/brands/` (github, google, microsoft, gitlab, bitbucket, facebook, x, apple, discord, twitch + fallback) via `brandFor()`; `KinetixConnectedAccounts` reuses the registry. i18n `continue_with`.

## [0.28.0] - 2026-06-26

- **Browser Sessions / device management** (`sessions`, optional) — lists the user's active sessions (device, browser, platform, IP, last-active, "this device" badge) from Laravel's `sessions` table (requires `SESSION_DRIVER=database`); password-gated "log out other sessions" (skipped for passwordless users). Built-in `UserAgentParser` (no external agent dependency); `useKinetixSessions` + `KinetixSessions` component; no migration. i18n `session*` (en/es/fr/pt).

## [0.27.0] - 2026-06-26

- **Connected Accounts / social auth** (`connected_accounts`, optional, requires suggested `laravel/socialite` ^5.0, **(published)**) — sign in/register with a provider (opt-in guest flow, customizable via `KinetixConnectedAccounts::resolveUserUsing()` / `createUserUsing()`); link/unlink providers via the `KinetixConnectedAccounts` Vue manager; set a password for social-only users; lockout protection blocks unlinking the last sign-in method (`prevent_lockout`).
- Backed by the `kinetix_connected_accounts` table (tokens encrypted at rest) and `useKinetixConnectedAccounts`; no User trait needed. New "Connected Accounts" and starter-kit ownership docs. i18n `connected_account_*`, `password_*` (en/es/fr/pt).

## [0.26.0] - 2026-06-26

- **`AddressPicker` form field** (`address-picker`, **(published)**) — structured address storing `{ line1, line2, city, state, postalCode, country }`, with a searchable ISO 3166-1 country select (`Support\Countries`); `->fields([...])` to limit/reorder, `->countries([...])` to override. `KinetixAddressPicker` component.
- **`AddressFilter` table filter** (type `address`) — single text input matching with OR `LIKE` across `->columns([...])`. i18n `address_*` (en/es/fr/pt).

## [0.25.0] - 2026-06-26

- **`KinetixSpotlightTrigger`** — visible header launcher for the Spotlight palette (`⌘K`/`Ctrl K` hint), decoupled via a `window` `kinetix:spotlight` event.
- **`WeekPicker`/`WeekFilter` `->startWeek(0-6)`** — region-aware first day of the week (default Monday); `WeekPicker` now highlights the whole selected week.
- `TimePicker` now renders as an input-style popover trigger and defaults to a 12-hour clock with AM/PM; `->twentyFourHour()` for 24-hour.
- Docs: fixed two Mermaid v11 diagram syntax errors (quoted `subgraph` titles).

## [0.24.1] - 2026-06-26

- Feature flags no longer 500 for guests: a throwing user-scoped resolver resolves as inactive when the scope is `null`, and `all()` resolves per-flag so one bad resolver can't break the set; authenticated-scope errors still surface.

## [0.24.0] - 2026-06-26

- **Accessibility module** (optional, `KINETIX_ACCESSIBILITY_ENABLED`) — per-user preferences: reduce motion, increase contrast, text size, underline links, enhanced focus. Persisted (`kinetix_accessibility` table), shared on every Inertia response, applied to `<html>` before mount (no flash) by the new `KinetixAccessibility` Vue plugin, with a localStorage mirror.
- **`<KinetixAccessibilityPanel />`** (**(published)**), `useKinetixAccessibility`, `GET/POST {prefix}/accessibility` endpoints; screen-reader primitives `<KinetixSkipLink />` and `useKinetixAnnounce()` (shared ARIA live region). i18n `a11y_*`, `skip_to_content` (en/es/fr/pt).

## [0.23.0] - 2026-06-26

- **`DateRangePicker` form field** — start + end date storing `{from,to}`; range calendar popover by default or two native inputs via `->native()`; supports `->numberOfMonths()`, `->weekdayFormat()`, `->fixedWeeks()`, `->locale()`, `->minValue()/->maxValue()`. New `KinetixDateRangePicker` component (**(published)**); pairs with the existing `DateRangeFilter`. i18n `pick_date_range` (en/es/fr/pt).

## [0.22.0] - 2026-06-26

- **Month / Year / Week pickers** as form fields (`MonthPicker` `Y-m`, `YearPicker` `Y`, `WeekPicker` `o-\WW`; popover by default or native input via `->native()`) and table filters (`MonthFilter`, `YearFilter`, `WeekFilter` as an ISO-week date range). New `KinetixMonthPicker`/`KinetixYearPicker`/`KinetixWeekPicker` components (**(published)**).
- Generic `->minValue()` / `->maxValue()` on the `Field` base (mapped to native `min`/`max`), also on `DatePicker`/`DateTimePicker`. i18n `pick_month`/`pick_year`/`pick_week`/`week_of`.
- Time pickers now scroll the selected hour/minute into view on open.

## [0.21.0] - 2026-06-26

- **`TimePicker` form field** (time-only) — scrollable hour/minute columns (+ AM/PM via `->twelveHour()`), stores `H:i`; `->native()` falls back to `<input type="time">`; `->minuteStep()`. New `KinetixTimePicker` component (**(published)**).
- Docs: embedded missing component screenshots (form layouts, TimePicker, DateTimePicker, resource pages); screenshot tool can open a teleported popover before capture (`openSelector`).

## [0.20.1] - 2026-06-26

- **`Action::iconButton()`** — compact icon-only action button (label kept for `aria-label`/tooltip; `ActionData.isIconButton`); `KinetixActionDropdown` with no group label now renders a borderless ghost icon trigger (outline + label are opt-in).

## [0.20.0] - 2026-06-26

- **Reorderable tables**: `Table::reorderable('sort_order')` adds drag-and-drop row reordering with a grip-handle column; order persists to the integer column via a signed, token-guarded `tables/reorder` endpoint; rows default to that order.
- `Table::poll('10s')` now actually works — `KinetixTable` drives it through Inertia's `usePoll` (partial reload, preserves scroll + state); tables aligned to the standard data-table look (`data-state="selected"`, header/hover/selection density).
- Fixed the screenshot light/dark toggle leaking dark captures into light mode.
- Docs: component screenshots embedded per feature (single previews page removed) with a light/dark-aware `<Screenshot>` component.

## [0.19.1] - 2026-06-26

- Impersonation banner "Return to your account" button now uses `text-foreground` explicitly (label was invisible on the banner background); adds dev-only automated component screenshot tooling (Vite gallery + Playwright `npm run screenshots` into `docs/public/screenshots/`).

## [0.19.0] - 2026-06-26

- **GDPR self-service** (optional, `KINETIX_GDPR_ENABLED`): "Download my data" — register sections with `KinetixGdpr::export('profile', fn ($user) => …)`; a queued `GdprExportJob` builds a JSON dump and notifies with a download link. "Delete my account" — `POST {prefix}/gdpr/delete` validates the current password (`kinetix.gdpr.require_password`), then anonymizes configured PII columns or hard-deletes (`kinetix.gdpr.deletion`) and logs out; override with `KinetixGdpr::deleteUsing(...)`.
- **`<KinetixGdprPanel />`** (**(published)**) renders both actions (delete behind a password-gated confirmation); `useKinetixGdpr` for custom UIs. i18n `gdpr_*` (en/es/fr/pt).

## [0.18.0] - 2026-06-26

- Table summaries: `Column::summarize()` renders aggregate footer rows over the full filtered dataset — `Sum`, `Average`, `Count`, `Range`, plus custom `Summarizer::make()->using(...)`; formatting via `label()`/`query()`/`prefix()`/`suffix()`/`numeric()`/`money()`/`hidden()`. New config `kinetix.tables.number_locale`.
- Serialized as `TableData.summaries`/`hasSummaries` and `ColumnData.hasSummary` (**(published)** `KinetixTable` footer).
- Export parity: `ExportColumn::summarize(...)` appends a totals row to CSV/XLSX over the exported query; suppress with `$withSummary = false`.

## [0.17.0] - 2026-06-26

- Wizard multi-step flows: form layout `Wizard::make()->variant(...)->steps([Step::make(...)])` gating advance on the step's required fields, and a standalone **(published)** `<KinetixWizard>` (slot content, `beforeNext` guard, five indicator variants, `useKinetixWizard` composable, `KinetixFormWizard` wrapper).
- Route gating: `kinetix.wizard:<slug>` middleware redirects until completion, persisted per user/team in `kinetix_wizard_completions`; config `wizards`; publish `--tag=kinetix-wizards-migrations`; endpoints `GET/POST {prefix}/wizards/{slug}[/complete]`.

## [0.16.0] - 2026-06-26

- New form layout components alongside `Grid`/`Section`: `Fieldset`, `Tabs`+`Tab` (per-tab schema, optional icon), `Split` (responsive flex row), and `Placeholder` (read-only display, excluded from validation/dehydration).
- All nest arbitrarily, share `columnSpan()`/visibility helpers, and nested fields are auto-discovered for validation/hydration (**(published)** Vue renderer + new `KinetixFormTabs`).

## [0.15.0] - 2026-06-26

- Onboarding module (optional, `KINETIX_ONBOARDING_ENABLED`): backend-driven checklist via `KinetixOnboarding::step(...)->cta(...)->completedUsing(...)`, persisted per user/team in `kinetix_onboarding`; publish `--tag=kinetix-onboarding-migrations`; self-service routes `GET/POST {prefix}/onboarding[/complete|/dismiss]`.
- **(published)** `<KinetixOnboardingChecklist />` + `useKinetixOnboarding`, `<KinetixEmptyState />`, and `<KinetixTour />` + `useKinetixTour` (dependency-free spotlight tour, auto-starts once per id).

## [0.14.0] - 2026-06-26

- Developer Tokens module (optional, requires `laravel/sanctum`, `KINETIX_TOKENS_ENABLED`): self-service dashboard to mint, scope and revoke personal access tokens; `KinetixTokens::scopes([...])` (or `kinetix.tokens.scopes`) declares grantable abilities — with a catalog, tokens need ≥1 declared scope, otherwise default `*`.
- **(published)** `<KinetixTokenManager />` (create with scope picker, one-time plaintext reveal, revoke), `useKinetixTokens`; routes `GET/POST {prefix}/tokens`, `DELETE {prefix}/tokens/{token}`. User model must use Sanctum's `HasApiTokens`.

## [0.13.0] - 2026-06-26

- `Action::shortcut('c')` binds a keyboard hotkey to an action rendered in `KinetixPageHeader` (confirmation modal included); serialized as `ActionData.shortcut`.
- Fixed lang-file `=>` alignment for Pint; docs home regrouped into six feature areas; dev skill: run Pint over the whole repo, not `--dirty`.

## [0.12.0] - 2026-06-26

- Keyboard Shortcuts module (frontend-only): conflict-safe app-wide hotkeys — single keys and sequences fire only when not typing, `mod+` combos always, `?` opens help; native matcher, no extra dependency.
- **(published)** `v-kinetix-hotkey` directive (`@/plugins/kinetixHotkeys`), `useKinetixHotkeys` composable, `<KinetixShortcuts>` cheat-sheet overlay, per-user binding overrides via `setHotkeyOverrides`.

## [0.11.0] - 2026-06-26

- Searchable `Select`: `->searchable()` renders a combobox with a search box — local filtering with `options()`, or remote `->searchUsing($model, $labelColumn, $searchColumns, $valueColumn)` (debounced, lazy) via a signed encrypted token hitting new `POST {prefix}/forms/search`; selected label resolved server-side.
- **(published)** `KinetixCombobox` component; `FormFieldData` gains `isSearchable` + `searchToken`; plain selects unchanged.

## [0.10.1] - 2026-06-26

- Webhooks prefer `spatie/laravel-webhook-server` when installed via new `webhooks.driver` config (`auto`/`spatie`/`native`); SSRF re-checked, deliveries logged to the same `WebhookLog` so the dashboard stays consistent across drivers.

## [0.10.0] - 2026-06-26

- Webhooks module (optional, `KINETIX_WEBHOOKS_ENABLED`): declare events with `KinetixWebhooks::events([...])`, fire with `::fire($event, $payload)` — signed (`X-Kinetix-Signature` HMAC-SHA256), retried, logged deliveries per team scope; SSRF guard rejects private/loopback/metadata IPs unless `allow_private`.
- Dashboard endpoints (gated `webhooks.manage`): CRUD, rotate secret (shown once), test send, logs, redeliver; `kinetix:webhooks:prune` command; publish tag `kinetix-webhooks-migrations`.
- **(published)** `<KinetixWebhookManager>`, `useKinetixWebhooks`, endpoint/log types, `webhook_*` translations; `kinetix-webhooks` Boost skill.

## [0.9.0] - 2026-06-26

- Spotlight Command Palette module (optional, `KINETIX_SPOTLIGHT_ENABLED`): global `Cmd/Ctrl+K` search over models, navigation and actions via `KinetixSpotlight::register([...])` with `SpotlightResource` and `SpotlightLink` sources; authorization-aware (source `->authorize()` + per-record `view` policy filtering).
- Driver `auto` routes through `laravel/scout` when available, else a capped `LIKE` query; endpoint `GET {prefix}/spotlight?q=…`.
- **(published)** `<KinetixSpotlight>` palette owning the shortcut, `useKinetixSpotlight`, item/group types, `spotlight_*` translations; `kinetix-spotlight` Boost skill.

## [0.8.0] - 2026-06-26

- Feature Flags module (optional, `KINETIX_FEATURES_ENABLED`): `KinetixFeatures` facade (`define`/`active`/`inactive`/`all`), resolver receives user or team scope and can defer to Billing plan-gating; driver `auto` uses `laravel/pennant` when installed, else a native closure evaluator.
- `kinetix.feature:<flag>` route middleware (404 when inactive).
- **(published)** `<KinetixFeature flag="…">` gate component with `#denied` slot, `useKinetixFeature`, `kinetix_features` shared prop; `kinetix-feature-flags` Boost skill.

## [0.7.0] - 2026-06-26

- Impersonation module (optional, `KINETIX_IMPERSONATION_ENABLED`): `KinetixImpersonation` facade (`start`/`stop`/`isImpersonating`), original user kept in session, target resolved through the auth provider.
- Safety: `users.impersonate` ability, escalation guard blocking impersonating a super-admin unless you are one (`can_impersonate` override), `kinetix.impersonation.protect` middleware 403s sensitive routes, start/stop audited via the Activity event spine. Endpoints `POST {prefix}/impersonate/{user}` / `DELETE {prefix}/impersonate`.
- **(published)** `<KinetixImpersonationBanner>`, `useKinetixImpersonation`, prebuilt `ImpersonateAction`, state type and translations; `kinetix-impersonation` Boost skill.

## [0.6.1] - 2026-06-26

- Activity Log prefers `spatie/laravel-activitylog` when installed via new `activity.driver` config (`auto`/`spatie`/`native`), normalized to the same `ActivityData` DTO; team scoping carried in `properties.team_id`; **Breaking:** `ActivityLogger::log()`/`KinetixActivity::log()` now return `?Model` and `ActivityLogged` carries a base `Model` (storage-agnostic).

## [0.6.0] - 2026-06-26

- Activity Log module (optional, `KINETIX_ACTIVITY_ENABLED`): `LogsKinetixActivity` trait auto-records created/updated/deleted with old→new diffs, `KinetixActivity` facade logs anything, entries dispatch `ActivityLogged` — the event spine later modules consume.
- Team-scoped `kinetix_activity` store gated by `activity.view`; paginated `GET {prefix}/activity` feed with filters; `kinetix:activity:prune` command; publish tag `kinetix-activity-migrations`.
- **(published)** `<KinetixActivityLog>` self-loading timeline (global or scoped to one record), `useKinetixActivity`, entry/response types, i18n descriptions; `kinetix-activity` Boost skill.

## [0.5.1] - 2026-06-26

- **(published)** `<KinetixSettingsForm page-key="…">` now self-loads its page DTO so app settings can be hosted as a tab in the host's own settings layout; settings endpoints content-negotiate JSON; `useKinetixSettings` gains `load()` + `loading`.

## [0.5.0] - 2026-06-26

- Settings module (optional, `KINETIX_SETTINGS_ENABLED`): class-based `SettingsPage::schema()` panels built on the Forms engine; `KinetixSettings` facade (`get`/`set`/`forget`/`all`/`pages`) — team-scoped, cached, type-preserving, with an `encrypted` option; gated by `settings.manage`; publish tag `kinetix-settings-migrations`; generator `kinetix:make-settings-page`.
- **(published)** `KinetixSettingsForm`, `useKinetixSettings`, `KinetixSettingsPageData` type, `settings_saved` translation; `kinetix-settings` Boost skill; `ROADMAP.md` added.
- **(published)** Fixed last v3 focus rings: `<KinetixForm>` submit button uses `buttonVariants()`; table sort-header uses the v4 `ring-[3px]` ring.

## [0.4.8] - 2026-06-26

- **(published)** Aligned remaining hand-rolled controls (table search box, filter-panel inputs, inline-edit cell, `KinetixTagsInput`) to the shadcn-vue new-york-v4 focus-ring/shadow conventions.

## [0.4.7] - 2026-06-26

- Documentation: doc-vs-code audit documenting previously undocumented capabilities across Tables (`poll()`, `paginated()`, `recordUrl()`, Table-as-a-class), Forms (`extraAttributes()`, conditional `required(Closure)`, `buildSchema()`), Actions, Notifications builder helpers + `kinetix.notifications.broadcast`, Infolists, Resources (`registerPermissions()`, `kinetix:make-relation-manager`), Widgets, and Billing manager methods.

## [0.4.6] - 2026-06-26

- Documentation corrections: removed fabricated `formatStateUsing()` form method (documented `afterStateUpdated()` + `live()` instead), fixed `KINETIX_TEAMS_ENABLED` env name, clarified `vue-i18n:generate` is an optional third-party package, fixed the Membership state diagram and Widgets sparkline example, and documented the read-only View/Show page recipe.

## [0.4.5] - 2026-06-26

- Documentation: completed the Resources docs (route registration incl. soft deletes/team prefix, Resource hooks, Create/Edit views) and added the Roles/Permissions/Membership home card.

## [0.4.4] - 2026-06-24

- **(published)** New `KinetixLabel` (shadcn-vue new-york-v4 Label) adopted across form/role/membership components; fixed membership "Add member" button height misalignment (`h-9` everywhere) and normalized label spacing.

## [0.4.3] - 2026-06-23

- **(published)** Membership components now use the Reka UI / shadcn-vue new-york-v4 primitives (`<KinetixSelect>`, `inputClass`, `statusBadgeClass`) instead of raw HTML; dev-skill rule that every control must trace to the Kinetix primitives and canonical class helpers.

## [0.4.2] - 2026-06-23

- Corrected the `HasTeams` × spatie `HasRoles` `teams()` collision guidance for spatie/laravel-permission v8: `insteadof` alone resolves it, alias optional; docs and skills updated.

## [0.4.1] - 2026-06-23

- Added `kinetix-membership` Boost skill + Membership dev-skill section; rule requiring a consumer-facing Boost skill per feature; documented the `HasTeams` × spatie `HasRoles` `teams()` trait collision fix.

## [0.4.0] - 2026-06-23

- Membership & Provisioning module (optional, `KINETIX_MEMBERSHIP_ENABLED`): admin provisions an email + role, the person activates via a single-use expiring signed link; roles drawn from a curated `assignable_roles` allow-list enforced at provision and activation, so provisioners cannot escalate.
- Registers a `members` feature (`viewAny`/`provision`/`update`/`revoke`) with the permission registry; team-aware gated management endpoints; optional `attach_member`/`detach_member` config callables for host team pivots.
- **(published)** `KinetixMemberList`, `KinetixMemberProvisioner`, `KinetixMemberActivation`, `useKinetixMembers`, `KinetixMemberProvision` type, `member_*`/`activation_*` translations; migration publish tag `kinetix-membership-migrations`; new Membership guide.

## [0.3.2] - 2026-06-23

- Inline table edits now send the `XSRF-TOKEN` cookie (fixing 419s in Inertia apps without a csrf meta tag); all stateful `fetch` calls consolidated into `useKinetixHttp`.

## [0.3.1] - 2026-06-23

- `kinetix:install` now installs the frontend runtime deps the published components import (`reka-ui`, `@internationalized/date`, `@lucide/vue`, `vue-sonner`, `pinia`, `vue-i18n`; optional `--charts` / `--broadcasting`), fixing fresh-install Vite resolve errors; test specs moved out of publishable paths.

## [0.3.0] - 2026-06-23

- Roles & Permissions (optional, `spatie/laravel-permission`): feature-scoped registry (`KinetixPermissions::feature()/resource()`, `{feature}.{ability}` keys, auto-CRUD from Resources), `kinetix:permissions:sync` (`--prune`), `super-admin` Gate bypass, `kinetix.permissions.team` middleware, `kinetix_permissions` Inertia prop, gated role-management endpoints, `KinetixRolesSeeder`; config under `kinetix.permissions`.
- **(published)** `useKinetixCan`, `<KinetixCan>`, `v-can` directive, and drop-in `KinetixRoleManager`/`KinetixRoleForm`/`KinetixPermissionMatrix` (en/es/fr/pt).
- Fixed `kinetix:install` injecting a TypeScript cast into JS entry files.

## [0.2.1] - 2026-06-23

- Fixed `<Teleport>` hydration mismatches with an `isMounted` guard in `KinetixConfirmModal`/`KinetixNotificationDrawer`, and installer-generated `createI18n` now uses `legacy: false`.

## [0.2.0] - 2026-06-23

- New installer command `php artisan kinetix:install` (initializes Pinia + Vue i18n) and setup docs for wiring vue-i18n via Inertia's `withApp`.

## [0.1.1] - 2026-06-22

- CI/CD workflows for PHP/JS testing and VitePress deployment, issue/PR templates, development skill reference, VitePress Mermaid plugin, theme logos/favicon, MIT license.

## [0.1.0] - 2026-06-22

- Initial release: custom UI primitives (Dialog, Popover, Select, ScrollArea) on shadcn v4 tokens; Stripe subscription/billing management; Date/Time/DateTime pickers; Download/Export/Import/Preview prebuilt actions; VitePress docs site; relation managers scoped via `$visibleOn`; Pint integration; **(published)** `KinetixToaster`.
- Fixes: bulk export scopes to selected rows (`Exporter::resolveExportQuery()` auto-`whereKey`), team-mode notification delete/read route binding, notification requests send `Accept: application/json` + credentials, components aligned to shadcn-vue new-york-v4 (`ring-[3px]`), pagination `from`/`to` serialized, `vue-tsc` clean with hand-maintained TS types, table debounce and Echo subscription cleaned up on unmount.
