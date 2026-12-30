---
name: kinetix-tables
description: "Handles database listings, query filters, search queries, pagination, and inline cell editing in Kinetix. Activates when creating tables, columns, checkbox/select/input/toggle filters, and record actions."
license: MIT
metadata:
  author: happones
---

# Kinetix Tables Development

## When to Apply

Activate this skill when:
- Designing database list grids for model directories.
- Registering column types (`TextColumn`, `IconColumn`, `ImageColumn`, `ColorColumn`, `ProgressColumn`, `ViewColumn`) to format model values.
- Creating inline cell editors (`SelectColumn`, `ToggleColumn`, `TextInputColumn`, `CheckboxColumn`, `NumberInputColumn` (steppers + decimal/percent/currency)).
- Adding footer **summaries** with `Column::summarize(Sum/Average/Count/Range/custom)` (also `ExportColumn::summarize()` to append a totals row to exports).
- Appending query filters: `Filter` (checkbox), `SelectFilter`, `MultiSelectFilter` (whereIn; `->bulkToggleable()` adds a tri-state Select all), `TernaryFilter` (boolean tri-state), `DateFilter`, `DateTimeFilter`, `DateRangeFilter` (with optional `->calendar()` shadcn/Reka range calendar), `NumberRangeFilter`, `MonthFilter`/`YearFilter`/`WeekFilter`, `AddressFilter` (OR-LIKE text search across `->columns([...])`). Filter control ids are generated (unique per table): in browser tests find a filter by its label, never by id.
- Localized dates: `TextColumn::date()`/`dateTime()` with no argument format via Carbon `isoFormat()` in the **app locale** (`config('kinetix.formats.date'|'datetime')`, defaults `ll`/`lll`); a format string = plain PHP `format()`; `isoDate()`/`isoDateTime()` take explicit iso tokens; `->locale()` overrides per column. Display timezone: `config('kinetix.formats.display_timezone')` (IANA name or `[Class::class, 'method']` given the current team; null = as the value comes) and `->timezone(string|Closure)` per column; a `date`/`immutable_date` cast or `Y-m-d` string is never shifted; storage stays in `app.timezone`. Date filters (Date/DateRange/DateTime/Week/Month/Year) read the picked value in that zone for date-time-cast/timestamp columns and query `col >= start AND col < next` in `app.timezone` (index-friendly); `->timezone(null|true|string|Closure|false)` per filter (`true` = any column, `false` = compare as stored); `date` casts never convert; the presets read that zone's clock. Own Vue pages: `useKinetixZonedTime()` (skill `kinetix-timezones`) uses the same zone, shared as `kinetix_config.display_timezone`. Date filters' calendars also default to the app locale. `money($currency, $divideBy=1, $locale=null)` formats via intl in the app locale (divideBy=100 for cents).
- Column sugar: `Column::state(fn ($record) => …)` (alias `getStateUsing()`) overrides the raw cell value before `formatStateUsing()`; `SelectFilter`/`MultiSelectFilter` `->relationship('author', 'name', ?Closure)` builds options from the related model and filters via `whereHas` (prefer `searchUsing()` for large related tables). `searchUsing($model, $label, $columns, $value, ?string $modifyQueryUsing /* invokable class-string, else InvalidArgumentException */)` + `->searchScope(['team_id' => …])` bound the remote search AND the selected-option labels (sealed in the token) — declare it whenever the model has no global tenant scope (with teams on the active team is bound automatically by `kinetix.search.team_scope`; `->withoutTeamScope()` opts a cross-team filter out, `->teamScopeIncludesGlobal()` keeps NULL-team rows; `SelectFilter::relationship()` options are bound too); the search term is capped by `kinetix.search.max_length` (see the `kinetix-search` skill).
- Attaching row-level record actions or header toolbar buttons.
- Styling table rows with custom CSS background status classes.
- **Sorting by relationship columns**: `TextColumn::make('author.name')->sortable()` sorts via a correlated subquery (BelongsTo/HasOne). The sort key is allowlisted to defined sortable columns. Custom/multi-column sort: `->sortable(using: fn (Builder $q, string $dir) => $q->orderBy(...))`.
- **Client-side (TanStack) mode**: `Table::make(...)->clientSide()` ships the full (capped, default 500) row set once and a TanStack engine does search/sort/pagination in-browser — no round-trip. Same PHP API; `<KinetixTable>` lazy-loads the renderer only when `clientSide` is set. Needs the optional peer `@tanstack/vue-table`. Best for small datasets; omits server-only features (interactive filters, saved views, polling, reorder, bulk actions) — keep the default server-driven mode for those or for large data.

## Choosing a column (decision table)

Pick by the DATA and whether it should be editable inline — do not default everything to `TextColumn`:

| Data | Read-only | Inline-editable |
|---|---|---|
| Text / slug / phone / email | `TextColumn` (`->limit()`, `->wrap()`, `->copyable()`) | `TextInputColumn` |
| Boolean | `IconColumn->boolean()` (custom `trueIcon/falseIcon/trueColor/falseColor`) | `ToggleColumn` (switch) or `CheckboxColumn` (plain box) |
| Enum / status | `TextColumn->badge()` — auto-resolves `HasLabel`/`HasColor`/BackedEnum | `SelectColumn->options(Enum::class)` |
| Number / Slider value | `TextColumn->numeric($decimals)` | `NumberInputColumn` (min/max/step, `->currency()`/`->percent()`) |
| Money | `TextColumn->money('USD', divideBy: 100)` | `NumberInputColumn->currency('USD')` |
| Date / datetime | `TextColumn->date()` / `->dateTime()` (localized isoFormat) | `TextInputColumn->type('date')` |
| Array (TagsInput / CheckboxList / multi-Select / JSON cast) | `TextColumn->badge()` = one pill per item; `->separator(', ')` = imploded text | — |
| RichEditor HTML | `TextColumn->html()` (trusted!) or `->html()->limit(n)` (tags stripped, then cut) | — |
| Color | `ColorColumn` (`->copyable()`) | — |
| Image / avatar / SignaturePad | `ImageColumn` (`->circular()`, `->disk('s3')`, `->visibility('private')` for temporary signed URLs, `->preview()`) | — |
| 0–100 metric / capacity / quota | `ProgressColumn` (`->maxValue()`, `->color(fn …)`) | — |
| Rating | `TextColumn->formatStateUsing(fn ($v) => str_repeat('★', (int) $v))` — no dedicated column | — |
| Link per cell | `TextColumn->url(fn ($record) => …)` (whole ROW: inferred from the `view`/`edit` action, or `Table::recordUrl()`) | — |
| Anything bespoke | `ViewColumn->view('MyCell')->props(fn ($record) => …)` | your component emits its own updates |
| KeyValue / Repeater | `->formatStateUsing()` into a summary string, or `ViewColumn` | — |

Enum resolution is duck-typed: any enum with public `getLabel()`/`getColor()`/`getIcon()`
methods resolves without implementing the `Happones\Kinetix\Support\Contracts` interfaces,
so enums written against equivalent third-party label contracts work unchanged. The
`Happones\Kinetix\Support\Concerns\HasLabelOptions` concern adds a static `::options()`
helper, and enums without any of these methods fall back to `value`/case `name`.

## Shared column properties (all types)

`label(__(…))`, `searchable()`, `sortable(bool, ?Closure $using)`, `alignment('left|center|right')`,
`toggleable($hidden = false)`, `tooltip('static hover text')`, `copyable()` (TextColumn plain +
badge and ColorColumn: the value itself is the click-to-copy trigger with a Copy → Copied! tooltip,
and it wins over a clickable row; `url()`/`html()` values get a copy button beside them instead),
`state(fn ($record) => …)` / `formatStateUsing()`,
`summarize(Sum|Average|Count|Range|custom)`.

**Security-relevant:** `visible()/hidden()/can('ability')` GATE the column — a gated column is
stripped from headers, row payloads, the sort allowlist AND the signed editable-columns list, so
`->can('posts.viewCost')` genuinely hides the data from unauthorized users, not just the pixels.
A column has no per-row pass, so a `visible()`/`hidden()` closure runs once with no record:
write `fn () => auth()->user()->isAdmin()`; a closure typed for a record (`fn (Post $record)`)
can't run and hides the column.

**API resources:** `->apiResource(PostResource::class)` (or a closure returning a `JsonResource`)
presents each row through a Laravel API resource: columns read the resolved array (nested resources,
`whenLoaded()`/`when()` honored; a key it doesn't return is empty, never the model's attribute),
while querying, search, sort, actions, gates and endpoints still use the model. Searchable columns
must name real attributes; sort computed keys with `sortable(using: …)`.
`Table::fromResource(PostResource::collection($posts))` renders a list the controller fetched (no
row query; its paginator drives the pager); `$table->applyTo($query)` / `$table->paginate($query)` give
the controller the table's search/sort/filters/page. Kinetix write endpoints then need
`->scopedBy(Post::query()->whereBelongsTo($team))` — without it the table throws on render.

**Your own routes:** `RouteFormAction::make('edit')->modalForm(PostForm::class|UpdatePostRequest::class)
->submitTo(fn (Post $p) => route('posts.update', $p), 'put')` opens a modal form (fetched per row through
the signed form endpoint, filled from the record) and submits it top-level, as an Inertia visit, to the
host route — its FormRequest validates, its controller/policies/events run; Kinetix never runs it.
`->precognitive()` validates live against that route (needs `HandlePrecognitiveRequests`). A
FormRequest as the form infers fields from its rules (`Form::fromRequest()`); `kinetix:make-form
PostForm --from-request=…` writes that guess as a class to edit.

**Server-side actions:** prefer `BulkAction` (bulk) and `FormAction` (record/toolbar modal form)
over a plain action posting to a host route — Kinetix scopes the ids to the table and authorizes
them itself. `->authorize('ability')` is re-checked on the endpoint per record (a toolbar
`FormAction` against the model class) and replaces the table's default `update` check — unless it
has an explicit subject (`authorize('deleteAny', Post::class)`): then each record also passes the
`update`/`writeAbility()` check. A record `FormAction` only runs on rows it rendered on; a bulk
action whose `visible()`/`hidden()`/`authorize()` closure takes a record (even `?Post $record`)
only runs on the rows it allowed on the pages shown (a selection kept across pages sends each page's
descriptor). Setters chained on the table reach the endpoint:
subclass-declared properties that differ from a fresh `make()` are sealed and restored (models as
identifiers, re-fetched). A closure set by a setter, or an unsaved model, throws at render time, so
compute it inside the class; closures the class builds itself are compared by source and need
nothing, and `#[Unsealed]` keeps a render-time memo behind. Toolbar/footer/empty-state actions
(groups included) are judged with no record: closures run now (one typed for a record hides the
action), and `authorize('ability')` is checked against the model class. The button shows exactly
when the endpoint would run it. A footer or empty-state `FormAction` runs like a toolbar one. Names
must be unique per table.

## Tables inside relation managers

The manager's table is a full Table (search/sort/filters/columns/bulk/reorder all work, params
namespaced `{relationship}_…`). Rules that differ:
- **Pivot columns** (BelongsToMany): declare `->withPivot('role')` on the relationship, then
  `TextColumn::make('pivot.role')` displays/sorts/searches (custom `->as('membership')` accessor
  supported). **Editable `pivot.*` columns** (`TextInputColumn`, `SelectColumn`, …) write straight
  to the pivot row via `updateExistingPivot` — model events don't fire for them, and an editable
  pivot column NOT declared in `withPivot()` throws at serialize time.
- `ExportAction` inside a manager is **relation-scoped**: wire it via `->exporter()` (a bare
  request/url export throws) with an exporter whose `$model` IS the related model (mismatch
  throws); the queued export intersects the exporter's `query()` with the relation's keys, so
  tenant scoping still applies and bulk ids narrow further. `ImportAction` inside a manager
  THROWS (rows would not be attached to the parent).
- See the **kinetix-resources** skill for the manager itself (modal CRUD, attach/detach).

## Clickable rows (default ON)

A row click opens the record: the `view` record action if the row renders one, else `edit`
(found inside an `ActionGroup` too). Routed action (`->route()`/`->url()`) → the row navigates;
modal action (`->modal('view')`) → the row opens that same modal. Unauthorized/hidden actions
don't count (per record); no view/edit → inert row. Nested controls ("⋯" menu, inline editors,
checkbox, links) never trigger the row. Keyboard: `Tab` + `Enter`; `Ctrl/Cmd`+click → new tab.

- `->recordUrl(fn ($record) => …, shouldOpenInNewTab: false)` explicit URL (wins over the action);
  `->openRecordUrlInNewTab()`; `->recordAction('view' | fn ($record): ?string | null)`.
- Off: `->clickableRows(false)` (table), `->recordUrl(null)` / `->recordAction(null)` (one channel),
  `kinetix.tables.clickable_rows` = false (app-wide; `->clickableRows()` opts a table back in).

## Table builder surface (one-liners)

`heading()/description()`, `striped()`, `poll('10s')`, `stickyActions()`,
`reorderable('sort_order')` (drag with a translucent live preview of the landing row, persisted on
drop, reverted on a cancelled drag; touch screens drag from the grip, the keyboard uses ↑/↓ on
it; the dragged rows trade the positions they hold, so paging,
filters and search are safe; off while a column sort or group is active), `saveViews(?key)` (per-user presets; key defaults
to `Model:queryPrefix`), `queryPrefix('tags_')` (multiple tables per page), `stats([...])` (KPI
cards over the same filtered query), `recordModals(Resource::class)` (in-table modal CRUD for
simple resources — NOT inside relation managers; `width: '3xl'` sizes the form modal, `sm`…`7xl`, default
`2xl`; form grids measure the FORM, so inside a modal use `columns(['default' => 1, 'sm' => 12])`, not
`columns(12)`, which only applies from 1024px), `simplePaginated()` (no COUNT) /
`cursorPaginated()` (seek), `cachedTotal($ttl = true, $minimum = null)` (remember the length-aware
total per connection + team + user + count SQL/bindings; below the minimum rows never cached; teams
on with no team resolved = cache untouched; payload `pagination.totalIsApproximate`, footer "about"),
`searchMode(SearchMode::Prefix|Exact|FullText)` (table default; `Column::searchable(mode:, using:)` overrides, `using` runs inside the grouped OR and must bind the term; Exact skips columns the term cannot match, all skipped = no rows; see kinetix-search), `simplePaginatedWhileSearching()` (simple mode while a search term is active),
`queryTimeout($ms)` (per-statement budget for count / rows / aggregates, each its own phase:
count timeout = simple paging, rows timeout = `TableData.timedOut` + no rows + `pagination: null`,
aggregates timeout = empty + `timed_out: true`; `0` = off; `kinetix.tables.query_timeout`; event
`Tables\Events\TableQueryTimedOut` with model/phase/timeoutMs/teamKey, never the search term; only
MySQL/MariaDB/PostgreSQL cancel), `<KinetixTable :reload-only="['table']">` (the table's own refreshes
become partial reloads; mutations stay full; opt-in, sibling props go stale, the controller must
wrap the table prop in a closure; scaffolded Index.vue ships with it), `clientSide()` (TanStack in-browser mode), `writeAbility('ability')` /
`writeScope([...])` (inline-write policy + bounds), `toolbarLayout('auto'|'inline'|'stacked')`,
`emptyStateHeading/Description/Icon/Actions()` (custom no-rows card via the shared
`<KinetixEmptyState>`; actions behave like toolbar actions incl. `->modal()`, unauthorized ones
dropped).

## UI reuse (DRY — REQUIRED)

Never re-write a component's classes to imitate an existing Kinetix component:

- **Buttons**: use `<KinetixButton variant="…" size="…" :loading :disabled>` —
  it owns the shadcn recipe plus the pending contract (loading → disabled +
  spinner + aria-busy). Map an action's status color with
  `actionButtonVariant(color)`. Only when a component genuinely can't be used
  (a `<DropdownMenuTrigger>`, a link) compose classes with
  `buttonVariants({ variant, size })` from `useKinetixShadcnVariants` — never
  a hand-copied class string.
- **Modals**: build on `primitives/KinetixModal.vue` (the shadcn new-york-v4
  dialog shell: overlay/panel animation, header/footer stacks, close button,
  focus trap, Kinetix z-scale) — never a hand-rolled Teleport + overlay div.
- **Checkboxes/selects/inputs**: `<KinetixCheckbox>`, `<KinetixSelect>`, the
  form field components.

A duplicated class string is a bug: when the base component evolves, the copy
silently drifts.

## Documentation

For full details, reference the [Kinetix Tables Documentation](https://happones.github.io/kinetix/tables).

## Localizing labels

Any display string you set is **your app's copy** — wrap it in Laravel's `__()` so
it's translatable: `$table->heading(__('posts.table.heading'))`,
`TextColumn::make('title')->label(__('posts.fields.title'))`, and filter/select
**option labels** (`->options(['draft' => __('posts.status.draft')])`). Columns with
no explicit `->label()` are auto-humanized (no wrapping needed). See the
**kinetix-locale** skill.

## Usage Guide

### 1. Backend Schema Definition

Set up the Model query, define the columns, add active filters, and configure actions:

```php
use Happones\Kinetix\Tables\Table;
use Happones\Kinetix\Tables\Columns\TextColumn;
use Happones\Kinetix\Tables\Columns\ImageColumn;
use Happones\Kinetix\Tables\Columns\ToggleColumn;
use Happones\Kinetix\Tables\Filters\SelectFilter;
use Happones\Kinetix\Actions\Action;
use App\Models\Product;

$table = Table::make(Product::query())
    ->heading('Inventory Manager')
    ->striped()
    ->columns([
        ImageColumn::make('image_url')
            ->label('Preview')
            ->circular(),

        TextColumn::make('title')
            ->searchable()
            ->sortable(),

        TextColumn::make('category.name')
            ->label('Category'),

        TextColumn::make('price')
            ->money('USD')
            ->sortable(),

        ToggleColumn::make('in_stock')
            ->label('In Stock'),
    ])
    ->filters([
        SelectFilter::make('supplier_id')
            ->options([1 => 'Supplier A', 2 => 'Supplier B']),
    ])
    ->recordActions([
        Action::make('edit')
            ->icon('edit')
            ->url(fn ($record) => route('products.edit', $record)),
    ]);
```

### 2. Frontend Rendering

Include `<KinetixTable />` in your template and bind the table data structure:

```vue
<script setup lang="ts">
import KinetixTable from '@/components/kinetix/KinetixTable.vue';
import type { KinetixTableData } from '@/types/kinetix';

defineProps<{
    productsTable: KinetixTableData;
}>();
</script>

<template>
    <KinetixTable :table="productsTable" />
</template>
```

---

## Summaries

```php
use Happones\Kinetix\Tables\Columns\Summarizers\{Sum, Average, Count, Range};

TextColumn::make('price')->summarize(Sum::make()->money('EUR'));
TextColumn::make('rating')->summarize([Average::make()->numeric(1), Range::make()]);
IconColumn::make('is_published')
    ->summarize(Count::make()->query(fn ($q) => $q->where('is_published', true)));
```

- Summarizers (`Tables\Columns\Summarizers`): `Sum`, `Average`, `Count`, `Range`, and `Summarizer::make()->using(fn ($q) => …)` for custom. Shared: `label()`, `query()` (scope), `prefix()/suffix()`, `numeric()/money()`, `hidden()/visible()`.
- Computed over the **full filtered dataset** and rendered in a `<tfoot>` row (`TableData.summaries` / `hasSummaries`; `ColumnData.hasSummary`).
- **Exports**: `ExportColumn::summarize(...)` appends a totals row to CSV/XLSX (over the exported query, so bulk-selected exports total exactly those rows). `Exporter::hasSummary()`; disable with `protected bool $withSummary = false`.

## Best Practices

- **Pass the table as a closure (REQUIRED)**: `inertia('Products/Index', ['table' => fn () => $table->toArray()])`. Inertia calls only the closures a response sends, so a partial reload that asks for other props never runs the table's count, page and eager loads. Generated controllers do this.
- **Avoid N+1 Relationship Queries**: Eager-load all relationships on the backend query definition (e.g. `Product::with('category')`). The columns extract value state cleanly using dot-notation (`category.name`).
- **Inline Editing Architecture**: Inline editors trigger XHR updates to `/tables/cell-update`. To prevent tampering, the model class string is encrypted (`Crypt::encryptString`) on serialization and validated before updating attributes.
- **Client-Side Column Visibility**: Visible columns are managed client-side by `useKinetixColumnVisibility()` (`KinetixTable` and `KinetixDataTable`). Toggles are instant and do not require server request updates. A column the server adds later appears by its `isToggledHiddenByDefault`; the ones the user hid stay hidden.
- **TypeScript Type Sync**: Annotate Spatie Data classes with `#[TypeScript]` and run `php artisan typescript:transform` in the parent application to generate frontend types automatically.
- **Teams & Multi-Tenancy**: When routing under a `{current_team}` prefix, toggle `'teams' => true` in `config/kinetix.php` to ensure Kinetix's API endpoints match and closure actions inherit the active team parameters natively.
- **Lazy modals and filters (REQUIRED)**: `KinetixTable` and `KinetixRelationManager` load `KinetixForm` / `KinetixInfolist` lazily (block skeleton, preloaded when a modal opens, together with the schema's field chunks). Every filter input is a `defineKinetixLazy()` entry in `components/Table/kinetixTableFilterLoaders.ts`, preloaded on intent (hover/focus/open of the Filters button), not in setup. Editable input cells (select/toggle/text/number/checkbox) are entries in `components/Table/kinetixTableCellLoaders.ts`, preloaded at table setup only for the column types present (`KinetixDataTable` too). A record/action modal's submit stays busy until its lazy form mounts. Never add a static import that pulls the form, infolist, date pickers, `@internationalized/date` or `@tanstack/*` into the table chunk; `tests/js/bundleGuard.forms.spec.ts` fails if you do.
- **Shadcn Checkboxes**: Always use `<KinetixCheckbox>` for table filters, column toggles, and editable checkbox cells to ensure consistent UI styling.
- **Translations & Documentation**: Do not hardcode strings; always define them in translations and keep documentation updated for any new components or options.

## Responsive Toolbar

`Table::toolbarLayout('auto'|'inline'|'stacked')` — default `auto` adapts to
the TABLE's own width (container queries): narrow tables stack heading /
full-width search / wrapping control row; wide tables inline everything with
right-aligned controls. Pin `inline` or `stacked` only when a host needs one
arrangement at every width. Do not hand-roll toolbar arrangements in host
code — the toolbar already adapts.
