<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tables;

use Closure;
use DateTimeInterface;
use Happones\Kinetix\Actions\Action;
use Happones\Kinetix\Actions\ActionGroup;
use Happones\Kinetix\Actions\BulkAction;
use Happones\Kinetix\Actions\FormAction;
use Happones\Kinetix\Data\ActionData;
use Happones\Kinetix\Data\GroupData;
use Happones\Kinetix\Data\RecordModalsData;
use Happones\Kinetix\Data\SummaryData;
use Happones\Kinetix\Data\TableData;
use Happones\Kinetix\Data\TableEmptyStateData;
use Happones\Kinetix\Data\TablePaginationData;
use Happones\Kinetix\Data\TableRowData;
use Happones\Kinetix\Data\TableStatData;
use Happones\Kinetix\Data\TableStateData;
use Happones\Kinetix\Forms\Form;
use Happones\Kinetix\Infolists\Infolist;
use Happones\Kinetix\Query\KinetixQuery;
use Happones\Kinetix\Query\QueryBudget;
use Happones\Kinetix\Query\QueryBudgetExceeded;
use Happones\Kinetix\Query\SearchMode;
use Happones\Kinetix\Query\SearchTerm;
use Happones\Kinetix\Resources\Resource;
use Happones\Kinetix\Support\DescriptorAudience;
use Happones\Kinetix\Support\KinetixTeams;
use Happones\Kinetix\Support\SignedDescriptor;
use Happones\Kinetix\Tables\Columns\Column;
use Happones\Kinetix\Tables\Columns\IconColumn;
use Happones\Kinetix\Tables\Columns\ImageColumn;
use Happones\Kinetix\Tables\Columns\Summarizers\Summarizer;
use Happones\Kinetix\Tables\Columns\TextColumn;
use Happones\Kinetix\Tables\Events\TableQueryTimedOut;
use Happones\Kinetix\Tables\Filters\Filter;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Query\Expression;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Pagination\CursorPaginator as CursorPages;
use Illuminate\Pagination\LengthAwarePaginator;
use InvalidArgumentException;
use JsonSerializable;
use LogicException;
use WeakMap;

class Table implements Arrayable, JsonSerializable
{
    /**
     * The max-width steps a record modal accepts ({@see recordModals()}),
     * mirrored by the literal classes in KinetixTable.vue.
     *
     * @var list<string>
     */
    public const RECORD_MODAL_WIDTHS = ['sm', 'md', 'lg', 'xl', '2xl', '3xl', '4xl', '5xl', '6xl', '7xl'];

    /**
     * @var Builder|Model|string
     */
    protected mixed $queryOrModel;

    /**
     * @var array<int, Column>
     */
    protected array $columns = [];

    /**
     * @var array<int, Filter>
     */
    protected array $filters = [];

    /**
     * Relations to eager-load on top of the ones derived from dot-notation
     * columns. Computed columns — `state(fn ($r) => $r->author->name)` or a
     * `formatStateUsing()` that reaches into a relation — never expose the
     * relation in their name, so the column-derived eager-load can't see them
     * and the table lazy-loads once PER ROW (the N+1 this feature exists to
     * kill). Declaring them here is the explicit escape hatch.
     *
     * @var array<int, string>
     */
    protected array $with = [];

    /**
     * @var array<int, Action|ActionGroup>
     */
    protected array $recordActions = [];

    /**
     * @var array<int, Action|ActionGroup>
     */
    protected array $toolbarActions = [];

    /**
     * @var array<int, Action>
     */
    protected array $bulkActions = [];

    /**
     * @var array<int, Action|ActionGroup>
     */
    protected array $footerActions = [];

    protected ?string $heading = null;

    protected ?string $description = null;

    protected ?string $poll = null;

    protected int $defaultPaginationPageOption = 10;

    /**
     * @var array<int, int>
     */
    protected array $paginationPageOptions = [5, 10, 25, 50];

    protected bool $isPaginated = true;

    /**
     * Skip the `COUNT(*)` and report only whether a next page exists.
     * See {@see simplePaginated()}.
     */
    protected bool $simplePaginate = false;

    /**
     * Seek-based pagination (`WHERE key > …` instead of `OFFSET`).
     * See {@see cursorPaginated()}.
     */
    protected bool $cursorPaginate = false;

    /**
     * Remember the length-aware total between requests: `true` for the
     * configured TTL, an int for that many seconds, `false` for off.
     * See {@see cachedTotal()}.
     */
    protected bool|int $cachedTotal = false;

    protected ?int $cachedTotalMinimum = null;

    /** See {@see SearchMode()}. */
    protected SearchMode $searchMode = SearchMode::Contains;

    /** See {@see simplePaginatedWhileSearching()}. */
    protected bool $simpleWhileSearching = false;

    /** See {@see queryTimeout()}; null follows `kinetix.tables.query_timeout`. */
    protected ?int $queryTimeout = null;

    /**
     * The paginators whose total came from the cache, so the footer says
     * "about".
     *
     * @var WeakMap<object, true>|null
     */
    protected ?WeakMap $approximateTotals = null;

    /**
     * Whole-row click target. Left unset, the row infers one from its `view`
     * / `edit` record actions (see {@see resolveRecordClick()}); an explicit
     * `recordUrl(null)` switches the URL channel off for this table.
     */
    protected ?Closure $recordUrl = null;

    protected bool $hasRecordUrl = false;

    protected bool $shouldOpenRecordUrlInNewTab = false;

    /**
     * Name of the record action a row click runs when it has no URL — a string,
     * a per-record closure returning one, or null to switch the channel off.
     */
    protected string|Closure|null $recordAction = null;

    protected bool $hasRecordAction = false;

    /**
     * Tri-state: null defers to `config('kinetix.tables.clickable_rows')`.
     */
    protected ?bool $clickableRows = null;

    protected bool $isStriped = false;

    protected bool $stickyActions = false;

    protected int $searchMinLength = 0;

    /**
     * When set, rows can be drag-reordered and the new order is persisted to
     * this integer column. Null = not reorderable.
     */
    protected ?string $reorderColumn = null;

    /**
     * Optional prefix for this table's query-string params, so multiple tables
     * (e.g. relation managers) on one page don't clash. Empty = unprefixed.
     */
    protected string $queryPrefix = '';

    protected ?string $savedViewsKey = null;

    /**
     * Toolbar arrangement: 'auto' adapts to the TABLE's own width (stacked
     * below ~640px, inline above); 'inline' / 'stacked' pin one arrangement.
     */
    protected string $toolbarLayout = 'auto';

    /**
     * When true, the full (capped) result set is shipped to the client and a
     * TanStack-backed renderer does search / sort / pagination in the browser —
     * no round-trip per interaction. Best for small, fully-loadable datasets.
     */
    protected bool $clientSide = false;

    /**
     * Safety cap on rows serialized in client-side mode, so an unbounded table
     * can never dump the whole database into the payload.
     */
    protected int $clientSideMax = 500;

    /**
     * Resource class backing in-table modal CRUD (create/edit/view), or null
     * when the table doesn't host record modals. Set via {@see recordModals()}.
     *
     * @var class-string<\Happones\Kinetix\Resources\Resource>|null
     */
    protected ?string $recordModalsResource = null;

    /**
     * Where the edit modal reads its record data: 'server' (fetch a fresh copy)
     * or 'row' (prefill from the already-loaded row). Null inherits the config
     * default (`kinetix.tables.record_source`).
     */
    protected ?string $recordModalsSource = null;

    /**
     * Max-width step of the create/edit record modal (`2xl` when null). Set
     * via {@see recordModals()}.
     */
    protected ?string $recordModalsWidth = null;

    /**
     * KPI cards rendered above the table.
     *
     * @var array<int, TableStat>
     */
    protected array $stats = [];

    /**
     * Policy ability enforced on inline cell edits and reordering. Null lets
     * {@see TableWriteController} fall back to `update` whenever the model has
     * a policy. Set via {@see writeAbility()}.
     */
    protected ?string $writeAbility = null;

    /**
     * Explicit constraints bounding which records the table's write endpoints
     * may touch. Empty means they are captured from the base query at mint
     * time. Set via {@see writeScope()}.
     *
     * @var array<string, mixed>|null
     */
    protected ?array $writeScope = null;

    /**
     * Row-grouping definitions offered for this table (Filament's
     * `->groups([...])`). Keyed by group column so a {@see defaultGroup()}
     * string resolves to one, and the frontend's group picker can list them.
     *
     * @var array<string, Group>
     */
    protected array $groups = [];

    /**
     * Column of the group that is ACTIVE for this request — rows are bucketed
     * and ordered by it. Resolved from {@see defaultGroup()} unless the request
     * overrides it with an in-allowlist `?group=` param. Null = ungrouped.
     */
    protected ?string $activeGroup = null;

    /**
     * Create a new table builder instance.
     *
     * @param Builder|Model|string $queryOrModel Eloquent query builder, model instance, or model class string.
     */
    public function __construct(mixed $queryOrModel)
    {
        $this->queryOrModel   = $queryOrModel;
        $this->columns        = $this->buildColumns();
        $this->filters        = $this->buildFilters();
        $this->recordActions  = $this->buildRecordActions();
        $this->toolbarActions = $this->buildToolbarActions();
        $this->bulkActions    = $this->buildBulkActions();
        $this->footerActions  = $this->buildFooterActions();
    }

    protected function buildColumns(): array
    {
        return [];
    }

    protected function buildFilters(): array
    {
        return [];
    }

    protected function buildRecordActions(): array
    {
        return [];
    }

    protected function buildToolbarActions(): array
    {
        return [];
    }

    protected function buildBulkActions(): array
    {
        return [];
    }

    protected function buildFooterActions(): array
    {
        return [];
    }

    public static function render(mixed $queryOrModel): array
    {
        return static::make($queryOrModel)->toArray();
    }

    /**
     * Static helper to instantiate a Table.
     *
     * @param Builder|Model|string $queryOrModel
     */
    public static function make(mixed $queryOrModel): static
    {
        return new static($queryOrModel);
    }

    /**
     * Set columns.
     *
     * @param array<int, Column> $columns
     */
    public function columns(array $columns): static
    {
        $this->columns = $columns;

        return $this;
    }

    /**
     * Declare EXPLICIT eager-loads, merged on top of the ones inferred from
     * dot-notation columns in `getResolvedQuery()`.
     *
     * Use this for relations the column scanner can't see — accessed inside a
     * `state()` / `formatStateUsing()` closure, through an accessor, or nested
     * (`author.company`) past what a column name reveals. Values are plain
     * Eloquent `with()` keys, so constrained loads
     * (`['posts' => fn ($q) => $q->latest()]`) are intentionally NOT accepted
     * here: this is a string whitelist merged with the derived set. Call it
     * repeatedly to accumulate rather than overwrite.
     *
     * @param array<int, string> $relations
     */
    public function with(array $relations): static
    {
        $this->with = array_values(array_unique(array_merge($this->with, $relations)));

        return $this;
    }

    /**
     * Set filters.
     *
     * @param array<int, Filter> $filters
     */
    public function filters(array $filters): static
    {
        $this->filters = $filters;

        return $this;
    }

    /**
     * Set actions available per row record.
     *
     * @param array<int, Action|ActionGroup> $actions
     */
    public function recordActions(array $actions): static
    {
        $this->recordActions = $actions;

        return $this;
    }

    /**
     * The configured record actions (pre-serialization). Relation managers
     * use this to wire Attach/Detach actions to their signed descriptor.
     *
     * @return array<int, mixed>
     */
    public function getRecordActions(): array
    {
        return $this->recordActions;
    }

    /**
     * The configured toolbar actions (pre-serialization).
     *
     * @return array<int, mixed>
     */
    public function getToolbarActions(): array
    {
        return $this->toolbarActions;
    }

    /**
     * The configured bulk actions (pre-serialization).
     *
     * @return array<int, mixed>
     */
    public function getBulkActions(): array
    {
        return $this->bulkActions;
    }

    /**
     * The configured footer actions (pre-serialization).
     *
     * @return array<int, mixed>
     */
    public function getFooterActions(): array
    {
        return $this->footerActions;
    }

    /**
     * Set actions displayed in the table toolbar header.
     *
     * @param array<int, Action|ActionGroup> $actions
     */
    public function toolbarActions(array $actions): static
    {
        $this->toolbarActions = $actions;

        return $this;
    }

    /**
     * Alias of {@see toolbarActions()} — header-level actions (e.g. Create,
     * Import, Export) rendered in the table's top toolbar.
     *
     * @param array<int, Action|ActionGroup> $actions
     */
    public function headerActions(array $actions): static
    {
        return $this->toolbarActions($actions);
    }

    /**
     * Set actions that operate on the selected rows.
     *
     * @param array<int, Action> $actions
     */
    public function bulkActions(array $actions): static
    {
        $this->bulkActions = $actions;

        return $this;
    }

    /**
     * Set actions rendered in a bar below the table (next to pagination), e.g.
     * "Export all". Place the same Action in both {@see bulkActions()} and here
     * (or the toolbar) to support both whole-table and selected-rows contexts —
     * the bulk invocation merges the selected `ids` into the action payload.
     *
     * @param array<int, Action|ActionGroup> $actions
     */
    public function footerActions(array $actions): static
    {
        $this->footerActions = $actions;

        return $this;
    }

    /**
     * Custom empty state (heading / description / icon / CTA actions) rendered
     * in place of the plain "No records found" line when the table has no
     * rows. Actions behave exactly like toolbar actions — a
     * `CreateAction::make()->modal('create')` opens the same create modal.
     */
    protected ?string $emptyStateHeading = null;

    protected ?string $emptyStateDescription = null;

    protected ?string $emptyStateIcon = null;

    /** @var array<int, Action> */
    protected array $emptyStateActions = [];

    public function emptyStateHeading(string $heading): static
    {
        $this->emptyStateHeading = $heading;

        return $this;
    }

    public function emptyStateDescription(string $description): static
    {
        $this->emptyStateDescription = $description;

        return $this;
    }

    /**
     * Lucide icon name (the shared resolveIcon map).
     */
    public function emptyStateIcon(string $icon): static
    {
        $this->emptyStateIcon = $icon;

        return $this;
    }

    /**
     * @param array<int, Action> $actions
     */
    public function emptyStateActions(array $actions): static
    {
        $this->emptyStateActions = $actions;

        return $this;
    }

    /**
     * @return array<int, Action>
     */
    public function getEmptyStateActions(): array
    {
        return $this->emptyStateActions;
    }

    /**
     * The serialized empty state, or null when nothing was configured
     * (the frontend then renders the default "No records found" line).
     * Its actions have no record, so they're judged like the toolbar's
     * ({@see recordlessActionsData()}) and sealed with them.
     */
    protected function buildEmptyStateData(): ?TableEmptyStateData
    {
        $actions = $this->recordlessActionsData($this->emptyStateActions);

        if (
            $this->emptyStateHeading        === null
            && $this->emptyStateDescription === null
            && $this->emptyStateIcon        === null
            && $actions                     === []
        ) {
            return null;
        }

        return new TableEmptyStateData(
            heading: $this->emptyStateHeading,
            description: $this->emptyStateDescription,
            icon: $this->emptyStateIcon,
            actions: $actions,
        );
    }

    public function heading(string $heading): static
    {
        $this->heading = $heading;

        return $this;
    }

    public function description(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function poll(string $poll): static
    {
        $this->poll = $poll;

        return $this;
    }

    public function defaultPaginationPageOption(int $perPage): static
    {
        $this->defaultPaginationPageOption = $perPage;

        return $this;
    }

    /**
     * Set page options or disable pagination.
     *
     * @param bool|array<int, int> $options
     */
    public function paginated(bool|array $options): static
    {
        if (is_bool($options)) {
            $this->isPaginated = $options;

            return $this;
        }

        $this->isPaginated           = true;
        $this->paginationPageOptions = $options;

        return $this;
    }

    /**
     * Paginate without counting the whole result set.
     *
     * A normal `paginate()` runs a `COUNT(*)` over the filtered query on every
     * page load to know the total — on a large or expensive-to-filter table that
     * count dominates the request. Simple mode fetches one extra row instead to
     * learn whether a next page exists.
     *
     * The trade is what the footer can show: no total, no last page, so no
     * "showing 1–10 of 4,231" and no jump-to-last button. Prefer it for tables
     * measured in the hundreds of thousands of rows, where the count is the cost
     * and nobody jumps to page 4,000 anyway.
     */
    public function simplePaginated(bool $simple = true): static
    {
        $this->isPaginated    = true;
        $this->simplePaginate = $simple;

        return $this;
    }

    /**
     * Paginate by cursor — a seek (`WHERE (sort, id) > (…)`) instead of an
     * `OFFSET`.
     *
     * `OFFSET n` makes the database walk and discard n rows, so page 5,000 of a
     * large table is thousands of times more expensive than page 1. A cursor
     * jumps straight to the row through the sort's index, so every page costs
     * the same. It is the right mode for deep or infinite scrolling over big
     * tables.
     *
     * What you give up: page numbers and jump-to-page. Navigation is prev/next
     * only, and the URL carries an opaque `cursor=` instead of `page=2`, so a
     * shared link points at a position in a result set rather than at a page.
     *
     * Kinetix appends the primary key to the sort so the ordering is **total**.
     * Without that, paging a non-unique sort silently *skips rows* — the cursor
     * is built from the ORDER BY columns, so on a tie it steps past the rest of
     * the tied group. Sorts a cursor cannot express (a relation column, a custom
     * `sortable(using:)` resolver) fall back to {@see simplePaginated()} for
     * that request rather than paginating wrongly.
     */
    public function cursorPaginated(bool $cursor = true): static
    {
        $this->isPaginated    = true;
        $this->cursorPaginate = $cursor;

        return $this;
    }

    /**
     * Remember the row total between requests, per query, team and user.
     *
     * A length-aware table runs a `COUNT(*)` over the filtered set on every
     * render, so paging or re-sorting a large list pays for the same count
     * again and again. With this on, the total is kept for `$ttlSeconds` and
     * the footer reads "about N" while it is served from the cache.
     *
     * Totals below `$minimum` rows are never cached: a small count is cheap
     * and stays exact. The key includes the connection, the team, the user
     * (and the impersonator), the filters and the search, so one team or user
     * never reads another's total; with teams on and no team resolved nothing
     * is cached at all. Ignored in simple and cursor modes, which have no
     * total.
     *
     * @param bool|int $ttlSeconds `true` uses `kinetix.tables.cached_total.ttl`; `false` turns it off
     * @param int|null $minimum    Row count from which a total is cached; null uses `kinetix.tables.cached_total.minimum`
     */
    public function cachedTotal(bool|int $ttlSeconds = true, ?int $minimum = null): static
    {
        $this->cachedTotal        = $ttlSeconds;
        $this->cachedTotalMinimum = $minimum === null ? null : max(0, $minimum);

        return $this;
    }

    /**
     * While a search term is active, page without the `COUNT(*)` (simple
     * mode for that request): a `LIKE` search is the query a large table
     * counts slowest. Without a search the table pages as configured.
     */
    public function simplePaginatedWhileSearching(bool $condition = true): static
    {
        $this->simpleWhileSearching = $condition;

        return $this;
    }

    /**
     * A time budget, in milliseconds per statement, for this table's count,
     * page and aggregate queries. A cancelled count falls back to simple
     * paging for that request; a cancelled page renders a "took too long"
     * state instead of an error; cancelled aggregates come back empty.
     *
     * Only MySQL, MariaDB and PostgreSQL can cancel a statement; elsewhere it
     * has no effect. `0` switches the budget off for this table; not calling
     * it follows `kinetix.tables.query_timeout`.
     */
    public function queryTimeout(int $milliseconds): static
    {
        $this->queryTimeout = max(0, $milliseconds);

        return $this;
    }

    /**
     * The searchable columns as the `column => mode|closure` map
     * {@see KinetixQuery::search()} takes. Pivot columns search against the
     * JOINED pivot table (`pivot.role` is an accessor path, not a relation).
     *
     * Keyed by column name, so two searchable columns of the same name would
     * collapse to one (a table has one column per name).
     *
     * @return array<string, SearchMode|Closure>
     */
    protected function searchSpecs(): array
    {
        $specs = [];

        foreach ($this->columns as $column) {
            if (! $column->isSearchable()) {
                continue;
            }

            $specs[$this->translatePivotColumn($column->getName())] = $column->getSearchUsing()
                ?? $column->getSearchMode()
                ?? $this->searchMode;
        }

        return $specs;
    }

    /**
     * How the toolbar search matches by default: `SearchMode::Contains` (the
     * term anywhere), `Prefix` (index-friendly), `Exact` or `FullText`. A
     * column overrides it with `searchable(mode: …)`. Only changes the
     * comparison; the table's own scope and team constraints still wrap it.
     */
    public function searchMode(SearchMode $mode): static
    {
        $this->searchMode = $mode;

        return $this;
    }

    /**
     * Whether the resolved query's ordering can be expressed as a cursor.
     *
     * The cursor encodes each ORDER BY column's value from the last row, so a
     * subquery or raw order has nothing to encode — Laravel does not complain,
     * it just paginates incorrectly.
     *
     * @param Builder<covariant Model> $query
     */
    protected function supportsCursorPagination(Builder $query): bool
    {
        foreach ($query->getQuery()->orders ?? [] as $order) {
            if (! is_string($order['column'] ?? null)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Append the primary key to the ordering unless it is already there, making
     * the sort total so the cursor cannot step over tied rows.
     *
     * @param Builder<covariant Model> $query
     */
    protected function ensureTotalOrder(Builder $query): void
    {
        $model  = $query->getModel();
        $key    = $model->getKeyName();
        $orders = $query->getQuery()->orders ?? [];

        foreach ($orders as $order) {
            $column = $order['column'] ?? null;

            if ($column === $key || $column === $model->qualifyColumn($key)) {
                return;
            }
        }

        // Follow the last sort's direction so the sequence stays coherent.
        $direction = $orders === [] ? 'asc' : ($orders[array_key_last($orders)]['direction'] ?? 'asc');

        $query->orderBy($model->qualifyColumn($key), KinetixQuery::direction($direction));
    }

    /**
     * Render this table client-side: ship the full (capped) result set once and
     * let a TanStack-backed renderer handle search / sort / pagination in the
     * browser. Intended for small, fully-loadable datasets — for large data or
     * interactive server filters, keep the default server-driven mode.
     *
     * @param int $max Safety cap on rows serialized (default 500).
     */
    public function clientSide(bool $condition = true, int $max = 500): static
    {
        $this->clientSide    = $condition;
        $this->clientSideMax = $max;

        return $this;
    }

    /**
     * Make the whole row navigate to a URL resolved per record, or pass `null`
     * to switch row navigation off for this table (the `view` / `edit` actions
     * are then no longer inferred as the row's click target).
     */
    public function recordUrl(?Closure $callback, bool $shouldOpenInNewTab = false): static
    {
        $this->recordUrl                   = $callback;
        $this->hasRecordUrl                = true;
        $this->shouldOpenRecordUrlInNewTab = $shouldOpenInNewTab;

        return $this;
    }

    public function openRecordUrlInNewTab(bool $condition = true): static
    {
        $this->shouldOpenRecordUrlInNewTab = $condition;

        return $this;
    }

    /**
     * Run a record action when the row is clicked and has no URL — e.g. a
     * modal `view` action. Pass the action's name, a per-record closure
     * returning one (or null), or `null` to switch the channel off. Only an
     * action that renders for the record (visible + authorized) is honored.
     */
    public function recordAction(string|Closure|null $action): static
    {
        $this->recordAction    = $action;
        $this->hasRecordAction = true;

        return $this;
    }

    /**
     * Whether clicking a row opens its record. Defaults to the
     * `kinetix.tables.clickable_rows` config; `clickableRows(false)` disables
     * the URL, the action and the `view` / `edit` inference for this table.
     */
    public function clickableRows(bool $condition = true): static
    {
        $this->clickableRows = $condition;

        return $this;
    }

    public function hasClickableRows(): bool
    {
        return $this->clickableRows ?? (bool) config('kinetix.tables.clickable_rows', true);
    }

    public function striped(bool $condition = true): static
    {
        $this->isStriped = $condition;

        return $this;
    }

    /**
     * The fewest characters the toolbar search needs before it reloads the
     * table (0 = every keystroke). Clearing the box always reloads. A hint
     * only: a request carrying a shorter `search` is still answered.
     */
    public function searchMinLength(int $length): static
    {
        $this->searchMinLength = max(0, $length);

        return $this;
    }

    /**
     * Pin the record-actions column to the right edge so it stays visible while
     * the table scrolls horizontally.
     */
    public function stickyActions(bool $condition = true): static
    {
        $this->stickyActions = $condition;

        return $this;
    }

    /**
     * Enable drag-and-drop row reordering, persisting the new order to the
     * given integer column. Rows are ordered by it by default.
     */
    public function reorderable(string $column = 'sort_order'): static
    {
        $this->reorderColumn = $column;

        return $this;
    }

    /**
     * Host create/edit/view modals inside the table itself, driven by the given
     * Resource's `form()` and `infolist()`. Paired with actions that call
     * `->modal('create'|'edit'|'view'|'delete')`, this lets a page render just
     * `<KinetixTable :table>` and get full modal CRUD — the frontend fetches a
     * fresh form/infolist per record from a signed Kinetix endpoint and persists
     * through it (guarded by the record token + the model's policy).
     *
     * @param class-string<\Happones\Kinetix\Resources\Resource> $resource
     * @param string|null                                        $source   'server' (fetch a fresh record, default) or
     *                                                                     'row' (prefill the edit form from the loaded row).
     * @param string|null                                        $width    Max-width step of the create/edit modal, one of
     *                                                                     {@see self::RECORD_MODAL_WIDTHS} (`2xl` when null).
     *                                                                     The view modal takes it when wider than its `3xl`.
     *
     * @throws InvalidArgumentException When the width is not a known step.
     */
    public function recordModals(string $resource, ?string $source = null, ?string $width = null): static
    {
        if ($width !== null && ! in_array($width, self::RECORD_MODAL_WIDTHS, true)) {
            throw new InvalidArgumentException(sprintf(
                'Unknown record modal width [%s]. Use one of: %s.',
                $width,
                implode(', ', self::RECORD_MODAL_WIDTHS),
            ));
        }

        $this->recordModalsResource = $resource;
        $this->recordModalsSource   = $source;
        $this->recordModalsWidth    = $width;

        return $this;
    }

    /**
     * The resource class record modals resolve through, when enabled.
     * Relation managers use this to REJECT the combination (the modal
     * endpoints bypass the parent relationship).
     */
    public function getRecordModalsResource(): ?string
    {
        return $this->recordModalsResource;
    }

    /**
     * Defer the heavy aggregates (KPI `stats()` + column `summarize()` totals)
     * off the first paint. With this on, `toData()` ships the table WITHOUT
     * running their COUNT/SUM/AVG over the whole filtered set, plus a signed
     * descriptor; the frontend shows skeletons and fetches the aggregates from
     * `kinetix.tables.aggregates` once mounted (reflecting the active
     * search/filters). Only effective for a RECONSTRUCTIBLE table — one backed
     * by a resource (`recordModals(Resource::class)`), which the endpoint can
     * rebuild server-side; on a plain inline table it's a no-op (the aggregates
     * ship inline as before, since there's nothing to rebuild).
     */
    public function deferStats(bool $condition = true): static
    {
        $this->deferStats = $condition;

        return $this;
    }

    /**
     * Compute ONLY the deferred aggregates (KPI stats + column summaries) over
     * the current filtered/searched set — what {@see AggregatesController}
     * returns for a table rendered with {@see deferStats()}. Columns are gated
     * first (same as toData) so a user can't read a hidden column's totals.
     *
     * @return array{stats: array<int, mixed>, summaries: array<string, mixed>, hasSummaries: bool, timed_out?: true}
     */
    public function aggregates(): array
    {
        $this->columns = array_values(array_filter(
            $this->columns,
            static fn (Column $column): bool => $column->shouldRender(),
        ));

        foreach ($this->filters as $filter) {
            $filter->forModel($this->getModelClass());
        }

        $query = $this->getResolvedQuery();

        try {
            [$summaries, $hasSummaries, $stats] = $this->aggregatesWithinBudget($query);
        } catch (QueryBudgetExceeded) {
            return ['stats' => [], 'summaries' => [], 'hasSummaries' => false, 'timed_out' => true];
        }

        return [
            'stats'        => $stats,
            'summaries'    => $summaries,
            'hasSummaries' => $hasSummaries,
        ];
    }

    /**
     * Whether the aggregates are deferred. Only when the endpoint can rebuild
     * THIS table: it rebuilds from the resource ({@see rebuildFromResource()}),
     * so a page that built its table differently — another base query, extra
     * stats, filters or summarizers — would get totals over other rows. Such a
     * table computes its aggregates inline instead.
     */
    protected function aggregatesAreDeferred(): bool
    {
        if (! $this->deferStats || $this->recordModalsResource === null) {
            return false;
        }

        return $this->aggregateSignature()
            === self::rebuildFromResource($this->recordModalsResource)->aggregateSignature();
    }

    /**
     * The table the resource builds: what {@see AggregatesController} computes
     * deferred aggregates from.
     *
     * @param class-string<resource> $resource
     */
    public static function rebuildFromResource(string $resource): self
    {
        return $resource::table(self::make($resource::getEloquentQuery()));
    }

    /**
     * Everything deferred aggregates depend on: the base query (SQL and
     * bindings), the columns the user may see (search reads them), the filters
     * (the request applies them by name), the summarizers and the stat cards.
     *
     * @return array<string, mixed>
     */
    protected function aggregateSignature(): array
    {
        $query   = $this->getUnfilteredQuery();
        $columns = array_values(array_filter(
            $this->columns,
            static fn (Column $column): bool => $column->shouldRender(),
        ));

        return [
            'sql'      => $query->toSql(),
            'bindings' => array_map(
                static fn (mixed $binding): mixed => $binding instanceof DateTimeInterface
                    ? $binding->format('Y-m-d H:i:s')
                    : $binding,
                $query->getBindings(),
            ),
            'columns' => array_map(static fn (Column $column): array => [
                $column->getName(),
                $column->isSearchable(),
                $column->getSearchUsing() !== null ? 'custom' : $column->getSearchMode()?->value,
                array_map(
                    static fn (Summarizer $summarizer): string => $summarizer::class,
                    $column->getSummarizers(),
                ),
            ], $columns),
            'searchMode' => $this->searchMode->value,
            'filters'    => array_map(static fn (Filter $filter): string => $filter->getName(), $this->filters),
            'stats'      => array_map(static fn (TableStat $stat): array => $stat->signature(), $this->stats),
        ];
    }

    protected bool $deferStats = false;

    /**
     * Pre-built record-modals descriptor (internal). RelationManager sets this
     * so its tables get modal CRUD scoped to the PARENT relationship instead of
     * a resource query — {@see buildRecordModalsData()} then ships it as-is.
     */
    protected ?RecordModalsData $presetRecordModalsData = null;

    public function setRecordModalsData(?RecordModalsData $data): static
    {
        $this->presetRecordModalsData = $data;

        return $this;
    }

    public function getRecordModalsSource(): ?string
    {
        return $this->recordModalsSource;
    }

    /**
     * KPI cards shown above the table — counts, sums and averages over the same
     * dataset the table lists.
     *
     *     Table::make(Book::query())
     *         ->stats([
     *             TableStat::make('Total books')->count()->icon('book'),
     *             TableStat::make('On loan')->count()->where('status', 'loan')->color('warning'),
     *             TableStat::make('Overdue')->count()->where('due_at', '<', now())->color('danger'),
     *         ])
     *
     * Every card's condition compiles into ONE shared aggregate query, so the
     * cost is +1 query whether there are two cards or twelve. Cards follow the
     * table's active filters unless they declare `ignoreFilters()`.
     *
     * @param array<int, TableStat> $stats
     */
    public function stats(array $stats): static
    {
        $this->stats = $stats;

        return $this;
    }

    /**
     * Register the row-grouping definitions this table offers (Filament's
     * `->groups([...])`). A bare string is sugar for `Group::make($string)`.
     * The frontend lists these in its group picker; none is active until a
     * {@see defaultGroup()} or an in-allowlist `?group=` param selects one.
     *
     *     $table->groups([
     *         Group::make('status')->collapsible(),
     *         Group::make('author.name')->label('Author'),
     *     ]);
     *
     * @param array<int, Group|string> $groups
     */
    public function groups(array $groups): static
    {
        foreach ($groups as $group) {
            $group = $group instanceof Group ? $group : Group::make($group);

            // Keyed by column so a defaultGroup() string and the request's
            // `?group=` param resolve against the SAME allowlist — a client can
            // never activate a group the table did not register.
            $this->groups[$group->getColumn()] = $group;
        }

        return $this;
    }

    /**
     * Pre-select the group that is active on first load (Filament's
     * `->defaultGroup(...)`). A string resolves against {@see groups()}; passing
     * a {@see Group} registers it too, so `defaultGroup()` can stand alone
     * without a prior `groups()` call. Null leaves the table ungrouped.
     */
    public function defaultGroup(Group|string|null $group): static
    {
        if ($group === null) {
            $this->activeGroup = null;

            return $this;
        }

        if ($group instanceof Group) {
            $this->groups[$group->getColumn()] = $group;
            $this->activeGroup                 = $group->getColumn();

            return $this;
        }

        // A string names a group. Since this is DEVELOPER config (never client
        // input), auto-register it when `groups()` didn't already — Filament
        // allows `defaultGroup('status')` to stand alone. Only the request's
        // `?group=` param is allowlist-checked (see resolveActiveGroup()).
        if (! isset($this->groups[$group])) {
            $this->groups[$group] = Group::make($group);
        }

        $this->activeGroup = $group;

        return $this;
    }

    /**
     * The group active for THIS request: the request's `?group=` param when it
     * names a registered group (so the client can switch grouping), otherwise
     * the {@see defaultGroup()}. Resolving against the keyed allowlist means a
     * crafted param can never activate an unregistered column. Null = ungrouped.
     */
    protected function resolveActiveGroup(): ?Group
    {
        // param() already namespaces by the query prefix.
        $requested = $this->param('group');

        if (is_string($requested) && isset($this->groups[$requested])) {
            return $this->groups[$requested];
        }

        if ($this->activeGroup !== null && isset($this->groups[$this->activeGroup])) {
            return $this->groups[$this->activeGroup];
        }

        return null;
    }

    /**
     * Policy ability to enforce on inline cell edits and drag-and-drop
     * reordering. By default the model's `update` ability is used whenever it
     * has a policy; pass an explicit ability to require something narrower.
     */
    public function writeAbility(string $ability): static
    {
        $this->writeAbility = $ability;

        return $this;
    }

    /**
     * Constrain which records the table's write endpoints may touch, so a
     * tampered record id resolves to a 404 instead of a cross-tenant write.
     *
     * Kinetix captures the base query's simple `where` clauses automatically, so
     * `Table::make(Post::where('team_id', $id))` is already bounded. Declare the
     * scope explicitly when the base query builds its constraints in a way that
     * can't be introspected — a global scope, a nested closure, or a join:
     *
     *     Table::make($this->postsQuery())
     *         ->writeScope(['team_id' => $request->user()->currentTeam->getKey()])
     *
     * @param array<string, mixed> $constraints
     */
    public function writeScope(array $constraints): static
    {
        $this->writeScope = $constraints;

        return $this;
    }

    /**
     * Namespace this table's query-string params (e.g. 'posts_' → posts_search, posts_page).
     */
    public function queryPrefix(string $prefix): static
    {
        $this->queryPrefix = $prefix;

        return $this;
    }

    /**
     * Enable per-user saved views (presets of search/filters/sort/columns) for
     * this table. The key namespaces the views; defaults to the model class.
     */
    public function saveViews(?string $key = null): static
    {
        // Namespace the default by queryPrefix: a relation manager's table and
        // the model's own index (or two managers over the same related model)
        // must not share one saved-view list. An explicit $key still wins.
        $this->savedViewsKey = $key
            ?? ($this->queryPrefix !== ''
                ? $this->getModelClass().':'.$this->queryPrefix
                : $this->getModelClass());

        return $this;
    }

    /**
     * Pin the toolbar arrangement. 'auto' (the default) stacks heading /
     * full-width search / control row when the table itself is narrow and
     * inlines everything on one row when it is wide; 'inline' or 'stacked'
     * force one arrangement at every width.
     *
     * @param string $layout 'auto', 'inline' or 'stacked'
     */
    public function toolbarLayout(string $layout): static
    {
        if (! in_array($layout, ['auto', 'inline', 'stacked'], true)) {
            throw new InvalidArgumentException(
                "Unsupported toolbar layout [{$layout}]. Allowed: auto, inline, stacked."
            );
        }

        $this->toolbarLayout = $layout;

        return $this;
    }

    /**
     * Read a request param using this table's prefix.
     */
    protected function param(string $key, mixed $default = null): mixed
    {
        return request($this->queryPrefix.$key, $default);
    }

    /**
     * Build and resolve the Eloquent query applying request inputs.
     */
    protected function getResolvedQuery(): Builder
    {
        // Always a FRESH builder. Applying the request's search/sort/filters to
        // the caller's own instance would leak them back out — a developer who
        // reused `$query` after rendering the table would silently get the
        // table's filters — and would double-apply them if this ran twice.
        return $this->applyRequestState($this->getUnfilteredQuery());
    }

    /**
     * Apply what the user asked the table for — the search, the sort, the
     * active filters (and the eager loads its columns need) — to YOUR query,
     * for a list your controller fetches itself ({@see fromResource()}):
     *
     *     $posts = $table->paginate($table->applyTo(Post::query()->whereBelongsTo($team)));
     *
     * The same rules the table applies to its own query: searchable columns,
     * sortable columns (and their `sortable(using: …)`), filters by name. The
     * query is changed in place and returned.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel> $query
     * @return Builder<TModel>
     */
    public function applyTo(Builder $query): Builder
    {
        return $this->applyRequestState($query);
    }

    /**
     * Paginate YOUR query the way the table pages: its page size (the user's
     * choice included), its page parameter (under the table's `queryPrefix`),
     * and its mode (length-aware, simple or cursor).
     *
     * With a query timeout a cancelled count falls back to simple paging; a
     * cancelled page throws {@see QueryBudgetExceeded}.
     *
     * @template TModel of Model
     *
     * @param Builder<TModel> $query
     *
     * @throws QueryBudgetExceeded
     *
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator<int, TModel>|Paginator<int, TModel>|CursorPaginator<int, TModel>
     */
    public function paginate(Builder $query): mixed
    {
        return $this->paginateQuery($query);
    }

    /**
     * Page the query in the table's mode: cursor, simple, or length-aware
     * with the total from {@see resolveTotal()}. A page query the database
     * cancels ({@see queryTimeout()}) throws {@see QueryBudgetExceeded}.
     *
     * @template TModel of Model
     *
     * @param Builder<TModel> $query
     *
     * @throws QueryBudgetExceeded
     *
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator<int, TModel>|Paginator<int, TModel>|CursorPaginator<int, TModel>
     */
    protected function paginateQuery(Builder $query): Paginator|CursorPaginator
    {
        $perPage  = $this->resolvePerPage();
        $pageName = $this->queryPrefix.'page';

        if ($this->cursorPaginate && $this->supportsCursorPagination($query)) {
            $this->ensureTotalOrder($query);

            return $this->withinBudget($query, 'rows', fn (): CursorPaginator => $query->cursorPaginate($perPage, ['*'], $this->queryPrefix.'cursor'));
        }

        if ($this->simplePaginate || $this->cursorPaginate || $this->skipsCountWhileSearching()) {
            return $this->withinBudget($query, 'rows', fn (): Paginator => $query->simplePaginate($perPage, ['*'], $pageName));
        }

        [$total, $cacheKey] = $this->resolveTotal($query);

        if ($total === null) {
            return $this->withinBudget($query, 'rows', fn (): Paginator => $query->simplePaginate($perPage, ['*'], $pageName));
        }

        $paginator = $this->withinBudget($query, 'rows', fn (): Paginator => $query->paginate($perPage, ['*'], $pageName, null, $total));

        if ($cacheKey === null) {
            return $paginator;
        }

        if ($paginator->items() === [] && $total > 0) {
            // The cached total outlived its rows: forget it and count once more.
            TableTotalCache::forget($cacheKey);

            $fresh = $this->countTotal($query);

            if ($fresh === null) {
                return $this->withinBudget($query, 'rows', fn (): Paginator => $query->simplePaginate($perPage, ['*'], $pageName));
            }

            $this->rememberTotal($query, $cacheKey, $fresh);

            return $this->withinBudget($query, 'rows', fn (): Paginator => $query->paginate($perPage, ['*'], $pageName, null, $fresh));
        }

        $this->approximateTotals ??= new WeakMap;
        $this->approximateTotals[$paginator] = true;

        return $paginator;
    }

    /**
     * The total behind a length-aware pager: from the cache when
     * {@see cachedTotal()} is on, else counted under the budget. Null means
     * the count was cancelled and the request pages without a total.
     *
     * The second value is the cache key when the total came from the cache.
     *
     * @param  Builder<covariant Model>           $query
     * @return array{0: int|null, 1: string|null}
     */
    protected function resolveTotal(Builder $query): array
    {
        $key = $this->cachedTotalTtl() === null ? null : TableTotalCache::keyFor($query);

        if ($key !== null) {
            $cached = TableTotalCache::get($key);

            if ($cached !== null) {
                return [$cached, $key];
            }
        }

        $total = $this->countTotal($query);

        if ($total !== null && $key !== null) {
            $this->rememberTotal($query, $key, $total);
        }

        return [$total, null];
    }

    /**
     * @param Builder<covariant Model> $query
     */
    protected function countTotal(Builder $query): ?int
    {
        try {
            return $this->withinBudget($query, 'count', static fn (): int => $query->toBase()->getCountForPagination());
        } catch (QueryBudgetExceeded) {
            return null;
        }
    }

    /**
     * @param Builder<covariant Model> $query
     */
    protected function rememberTotal(Builder $query, string $key, int $total): void
    {
        $ttl = $this->cachedTotalTtl();

        if ($ttl === null || $total < max(1, $this->cachedTotalMinimum ?? TableTotalCache::defaultMinimum())) {
            return;
        }

        TableTotalCache::put($key, $total, $ttl);
    }

    /** Seconds a total is kept, or null when {@see cachedTotal()} is off. */
    protected function cachedTotalTtl(): ?int
    {
        if ($this->cachedTotal === false) {
            return null;
        }

        $ttl = $this->cachedTotal === true ? TableTotalCache::defaultTtl() : $this->cachedTotal;

        return $ttl >= 1 ? $ttl : null;
    }

    /**
     * The summaries, the has-summaries flag and the stats, computed in one
     * budgeted phase. A table with no summarizer and no stat card runs no
     * aggregate query, so it opens no budget (on PostgreSQL that would be a
     * transaction for nothing).
     *
     * @param Builder<covariant Model> $query
     *
     * @throws QueryBudgetExceeded
     *
     * @return array{0: array<string, array<int, SummaryData>>, 1: bool, 2: array<int, TableStatData>}
     */
    protected function aggregatesWithinBudget(Builder $query): array
    {
        $compute = fn (): array => [...$this->computeSummaries($query), $this->computeStats($query)];

        if ($this->stats === [] && ! $this->hasSummarizers()) {
            return $compute();
        }

        return $this->withinBudget($query, 'aggregates', $compute);
    }

    protected function hasSummarizers(): bool
    {
        foreach ($this->columns as $column) {
            if ($column->hasSummarizers()) {
                return true;
            }
        }

        return false;
    }

    protected function skipsCountWhileSearching(): bool
    {
        if (! $this->simpleWhileSearching) {
            return false;
        }

        $search = $this->param('search');

        return is_string($search) && trim($search) !== '';
    }

    /** The per-statement budget in milliseconds, or null when it is off. */
    protected function resolveQueryTimeout(): ?int
    {
        if ($this->queryTimeout !== null) {
            return $this->queryTimeout >= 1 ? $this->queryTimeout : null;
        }

        $value = config('kinetix.tables.query_timeout');

        return is_numeric($value) && (int) $value >= 1 ? (int) $value : null;
    }

    /**
     * Run one phase of the table's queries under the budget. A cancelled
     * statement dispatches {@see TableQueryTimedOut} and is rethrown.
     *
     * @template TReturn
     *
     * @param Builder<covariant Model> $query
     * @param callable(): TReturn      $fn
     *
     * @throws QueryBudgetExceeded
     *
     * @return TReturn
     */
    protected function withinBudget(Builder $query, string $phase, callable $fn): mixed
    {
        $ms = $this->resolveQueryTimeout();

        if ($ms === null) {
            return $fn();
        }

        try {
            return QueryBudget::run($query->getQuery()->getConnection(), $ms, $fn);
        } catch (QueryBudgetExceeded $e) {
            TableQueryTimedOut::dispatch(
                $this->getModelClass(),
                $phase,
                $ms,
                KinetixTeams::keyFor('tables'),
            );

            throw $e;
        }
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel> $query
     * @return Builder<TModel>
     */
    protected function applyRequestState(Builder $query): Builder
    {
        // Eager-load the relations behind dot-notation columns. Without this
        // `data_get($record, 'author.name')` lazy-loads once PER ROW — the N+1
        // the feature is supposed to avoid. Derived from the rendered columns,
        // so it stays in sync with what the payload actually reads.
        // The active group's column too: a group on `team.name` with no
        // `team.name` column lazy-loaded the team once per row.
        KinetixQuery::eagerLoad($query, array_values(array_filter([
            ...array_map(static fn (Column $column): string => $column->getName(), $this->columns),
            $this->resolveActiveGroup()?->getColumn(),
        ])));

        // Explicit eager-loads declared via with(). The column scanner above
        // can only see relations named in a column; anything reached inside a
        // state()/formatStateUsing() closure is invisible to it, so these are
        // the developer's manual escape hatch. A relation the base query
        // already loads with a constraint keeps it (re-stating it here must
        // not widen what loads); an empty list skips the call entirely.
        if ($this->with !== []) {
            KinetixQuery::withPreservingConstraints($query, $this->with);
        }

        // Apply searching (grouped OR, LIKE wildcards escaped).
        $search = $this->param('search');

        if ($search !== null && $search !== '') {
            KinetixQuery::search($query, SearchTerm::from($search), $this->searchSpecs(), $this->searchMode);
        }

        // Apply sorting
        $this->applySort($query);

        // When a group is active, its column must be the PRIMARY order so rows
        // of the same bucket come out contiguous — the user's sort (applied
        // above) then orders rows WITHIN each bucket. Done after applySort
        // because that calls reorder(), which would otherwise drop a group
        // order placed before it.
        $this->applyGroupOrder($query);

        // Apply active filters
        $activeFilters = $this->param('filters', []);
        if (is_array($activeFilters)) {
            foreach ($activeFilters as $filterName => $value) {
                if ($value !== null && $value !== '') {
                    $filter = collect($this->filters)->first(fn ($f) => $f->getName() === $filterName);
                    if ($filter !== null) {
                        $filter->apply($query, $value);
                    }
                }
            }
        }

        return $query;
    }

    /**
     * Apply the active sort. The sort key is allowlisted against the defined,
     * `sortable()` columns (so an arbitrary query-string value can never reach
     * `orderBy` and blow up a query). Precedence:
     *   1. a column's custom `sortable(using: …)` resolver,
     *   2. a dot-notation relation column (`author.name`) → correlated subquery,
     *   3. a plain column → `orderBy`.
     * Falls back to the persisted manual order for reorderable tables.
     */
    protected function applySort(Builder $query): void
    {
        $sort      = $this->param('sort');
        $direction = KinetixQuery::direction($this->param('direction', 'asc'));

        if ($sort === null || $sort === '') {
            if ($this->reorderColumn !== null) {
                // The base query often ships its own order (a relation's
                // ->orderBy(), a global scope) — it would outrank the manual
                // order and make drag positions appear to "not stick". The
                // key breaks ties (a fresh column of zeros), or rows sharing a
                // position could repeat or vanish across pages; the reorder
                // endpoint numbers such a list in this same order.
                $query->reorder()
                    ->orderBy($this->reorderColumn)
                    ->orderBy($query->getModel()->getQualifiedKeyName());
            }

            return;
        }

        $column = collect($this->columns)->first(
            fn (Column $c) => $c->getName() === (string) $sort && $c->isSortable()
        );

        if ($column === null) {
            return;
        }

        // A user-chosen sort must WIN: without reorder(), any order already on
        // the base query (relations commonly carry one) stays primary and the
        // clicked header changes nothing visible.
        $query->reorder();

        $using = $column->getSortUsing();
        if ($using !== null) {
            $using($query, $direction);

            return;
        }

        // Pivot columns order by the JOINED pivot table — the accessor is not
        // a relation path, so the correlated-subquery branch can't handle it.
        $pivotColumn = $this->translatePivotColumn((string) $sort);

        if ($pivotColumn !== (string) $sort) {
            $query->orderBy($pivotColumn, $direction);

            return;
        }

        if (! str_contains((string) $sort, '.')) {
            // Qualified: under a joined base query (a BelongsToMany relation
            // table joins the pivot) a bare shared column name (`id`,
            // `created_at`) is ambiguous and 500s.
            $query->orderBy($query->getModel()->qualifyColumn((string) $sort), $direction);

            return;
        }

        KinetixQuery::sortByRelation($query, (string) $sort, $direction);
    }

    /**
     * Make the active group's column the PRIMARY sort so same-bucket rows come
     * out contiguous (the frontend renders one header, then its rows). Any sort
     * already applied by {@see applySort()} is preserved and demoted to order
     * rows WITHIN each bucket — Eloquent appends later `orderBy`s after earlier
     * ones, so pushing the group order to the FRONT of the orders list is what
     * guarantees "group first".
     *
     * The column is read from the keyed allowlist of registered groups, never
     * from a raw request value, so no untrusted string reaches `orderBy`.
     * Relation (dot-notation) group columns reuse the same correlated-subquery
     * resolver the sortable relation columns use.
     */
    protected function applyGroupOrder(Builder $query): void
    {
        $this->groupOrderedInQuery = true;
        $group                     = $this->resolveActiveGroup();

        if ($group === null) {
            return;
        }

        $column = $group->getColumn();

        // Snapshot the user's sort orders — and their bindings, which travel
        // separately — so the group order can be stitched in front of them.
        $base                    = $query->getQuery();
        $existingOrders          = $base->orders ?? [];
        $existingBindings        = $base->bindings['order'];
        $base->orders            = [];
        $base->bindings['order'] = [];

        if (str_contains($column, '.')) {
            // BelongsTo/HasOne relation path → correlated subquery, same as a
            // sortable relation column. Safe: $column came from the allowlist.
            // Anything else (a nested path, a HasMany) can't be ordered in SQL;
            // the page's rows are grouped after fetching instead.
            $this->groupOrderedInQuery = KinetixQuery::sortByRelation($query, $column, 'asc');
        } elseif ($this->isSelectAlias($base, $column)) {
            // An aggregate alias (withCount → `tasks_count`) is not a table
            // column: qualifying it would name a column that doesn't exist.
            $query->orderBy($column, 'asc');
        } else {
            // Qualify so a bare shared name stays unambiguous under a joined
            // base query (mirrors applySort()).
            $query->orderBy($query->getModel()->qualifyColumn($column), 'asc');
        }

        // Re-append the user's sort after the group order: group buckets stay
        // contiguous, their rows stay in the chosen order. Bindings follow the
        // same order, or a sort bound to a value would read the group's.
        $base->orders            = array_merge($base->orders ?? [], $existingOrders);
        $base->bindings['order'] = array_merge($base->bindings['order'], $existingBindings);
    }

    /**
     * Whether the group couldn't be ordered in SQL, so its rows must be
     * gathered after fetching (see toData()).
     */
    protected bool $groupOrderedInQuery = true;

    /**
     * Whether `$column` names a select alias (`… as tasks_count`) rather than a
     * column of the table.
     */
    protected function isSelectAlias(QueryBuilder $base, string $column): bool
    {
        foreach ($base->columns ?? [] as $selected) {
            $sql = $selected instanceof Expression
                ? (string) $selected->getValue($base->getGrammar())
                : (string) $selected;

            if (preg_match('/\sas\s+[`"\[]?'.preg_quote($column, '/').'[`"\]]?\s*$/i', $sql) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Convert the entire table configuration and data to TableData.
     */
    public function toData(): TableData
    {
        // Row FormActions ship without their form; the modal fetches it for
        // its row on open (see FormAction::resolveFormOnOpen()).
        foreach ($this->collectFormActions($this->recordActions) as $formAction) {
            $formAction->resolveFormOnOpen();
        }

        // Authorization evidence for the server-side action endpoints, filled
        // while rows serialize (see recordActionGrants()) and sealed below.
        $this->formActionGrants = [];
        $this->bulkActionGrants = [];
        $this->gatedBulkActions = array_values(array_filter(
            $this->bulkActions,
            static fn (mixed $action): bool => $action instanceof BulkAction && $action->hasRecordGates(),
        ));

        // Drop columns the current user may not see (visible()/hidden()/can())
        // BEFORE anything downstream runs: headers, row values, summaries,
        // search/sort application and the signed editable-columns list all read
        // $this->columns, so a gated column's data never reaches the payload —
        // and can't be probed through sorting or inline edits either.
        $this->columns = array_values(array_filter(
            $this->columns,
            static fn (Column $column): bool => $column->shouldRender(),
        ));

        // Filters may resolve relationship options against the table's model.
        foreach ($this->filters as $filter) {
            $filter->forModel($this->getModelClass());
        }

        $query = $this->getResolvedQuery();

        // Resolve the active group ONCE for the whole payload: formatRecord
        // reads each row's key/title from it, and it's serialized below so the
        // frontend knows which group to render under.
        $activeGroup = $this->resolveActiveGroup();

        // Compute column summaries over the full filtered dataset, before
        // pagination narrows the query — UNLESS deferred, where the heavy
        // COUNT/SUM/AVG is skipped on first paint and fetched on demand.
        $deferred = $this->aggregatesAreDeferred();

        // A list the controller fetched has no query here to aggregate.
        if ($deferred || $this->presetRecords !== null) {
            $summaries    = [];
            $hasSummaries = false;
            $stats        = [];
        } else {
            // Same window: the KPI cards read the filtered-but-unpaginated set,
            // so they describe the list the user is looking at rather than one
            // page.
            try {
                [$summaries, $hasSummaries, $stats] = $this->aggregatesWithinBudget($query);
            } catch (QueryBudgetExceeded) {
                $summaries    = [];
                $hasSummaries = false;
                $stats        = [];
            }
        }

        // Paginate if enabled
        $records    = [];
        $pagination = null;
        $timedOut   = false;

        $perPage = $this->resolvePerPage();

        if ($this->presetRecords !== null) {
            [$records, $pagination] = $this->presetRows($activeGroup);
        } elseif ($this->clientSide) {
            // Ship the full (capped) set; the browser paginates. Base-query
            // search/sort/filters still apply on load via getResolvedQuery().
            foreach ($query->limit($this->clientSideMax)->get() as $record) {
                $records[] = $this->formatRecord($record, $activeGroup);
            }
        } elseif ($this->isPaginated) {
            try {
                $paginator = $this->paginateQuery($query);

                foreach ($paginator->items() as $record) {
                    $records[] = $this->formatRecord($record, $activeGroup);
                }

                $pagination = $this->paginationData($paginator);
            } catch (QueryBudgetExceeded) {
                $records    = [];
                $pagination = null;
                $timedOut   = true;
            }
        } else {
            $items = $query->get();

            foreach ($items as $record) {
                $records[] = $this->formatRecord($record, $activeGroup);
            }
        }

        // A group the query couldn't order (see applyGroupOrder()) is gathered
        // here, within the page — a stable sort keeps each bucket's rows in
        // the user's order — so its header shows once instead of per row.
        if ($activeGroup !== null && (! $this->groupOrderedInQuery || $this->presetRecords !== null)) {
            usort($records, static fn (TableRowData $a, TableRowData $b): int => [$a->groupKey === null, (string) $a->groupKey] <=> [$b->groupKey === null, (string) $b->groupKey]);
        }

        $editableColumns = [];
        foreach ($this->columns as $column) {
            if ($column->isEditable()) {
                // Map name → sealed validation rules, so the write endpoint
                // enforces them server-side from the signed descriptor (the
                // client never supplies rules and can't tamper with them).
                $editableColumns[$column->getName()] = $column->getValidationRules();
            }
        }

        $columnsData = array_map(fn ($c) => $c->toData(), $this->columns);
        $filtersData = array_map(fn ($f) => $f->toData(), $this->filters);
        // Drop actions the current user is not authorized to see.
        $recordActionsData = array_values(array_filter(array_map(fn ($a) => $a->toData(), $this->recordActions)));
        // Toolbar and footer actions never get a record, so they're judged
        // now, the way a record-less endpoint run is: visibility closures
        // run with none, and an ability is checked against the model class.
        // Nothing waits for a row pass that never comes — the button and its
        // endpoint agree, inside groups too.
        $toolbarActionsData = $this->recordlessActionsData($this->toolbarActions);
        $bulkActionsData    = array_values(array_filter(array_map(fn ($a) => $a->toData(), $this->bulkActions)));
        $footerActionsData  = $this->recordlessActionsData($this->footerActions);

        // Seal the server-side actions this user may run, with what the
        // endpoints need to re-check them (see SealedAction).
        $secureBulk = $this->sealBulkActions();
        $secureForm = $this->sealFormActions();

        $state = new TableStateData(
            search: (string) $this->param('search', ''),
            sort: (string) $this->param('sort', ''),
            direction: (string) $this->param('direction', 'asc'),
            filters: (array) $this->param('filters', []),
            perPage: $perPage,
        );

        return new TableData(
            heading: $this->heading,
            description: $this->description,
            poll: $this->poll,
            isStriped: $this->isStriped,
            stickyActions: $this->stickyActions,
            searchMinLength: $this->searchMinLength,
            model: $this->buildWriteDescriptor($editableColumns),
            columns: $columnsData,
            filters: $filtersData,
            recordActions: $recordActionsData,
            toolbarActions: $toolbarActionsData,
            bulkActions: $bulkActionsData,
            footerActions: $footerActionsData,
            records: $records,
            isPaginated: $this->isPaginated,
            paginationPageOptions: $this->paginationPageOptions,
            pagination: $pagination,
            state: $state,
            queryPrefix: $this->queryPrefix,
            summaries: $summaries,
            hasSummaries: $hasSummaries,
            stats: $stats,
            reorderable: $this->reorderColumn !== null,
            savedViewsKey: $this->savedViewsKey,
            toolbarLayout: $this->toolbarLayout,
            clientSide: $this->clientSide,
            recordModals: $this->buildRecordModalsData(),
            emptyState: $this->buildEmptyStateData(),
            bulkDescriptor: $secureBulk                 === [] ? null : $this->buildBulkDescriptor($secureBulk),
            formActionDescriptor: $secureForm['record'] === [] && $secureForm['toolbar'] === []
                ? null
                : $this->buildFormActionDescriptor($secureForm),
            groups: array_values(array_map(static fn (Group $group): GroupData => $group->toData(), $this->groups)),
            defaultGroup: $activeGroup?->getColumn(),
            deferStats: $deferred,
            aggregatesDescriptor: $deferred ? $this->buildAggregatesDescriptor() : null,
            timedOut: $timedOut,
        );
    }

    /**
     * The page size for this request, clamped so a crafted `?perPage=10000000`
     * can't hydrate the whole table into one Inertia payload. Values the table
     * itself offers via paginationPageOptions() are always honored; anything
     * else is capped at `kinetix.tables.max_per_page`.
     */
    protected function resolvePerPage(): int
    {
        $perPage = (int) $this->param('perPage', (string) $this->defaultPaginationPageOption);

        if ($perPage < 1) {
            return $this->defaultPaginationPageOption;
        }

        if (in_array($perPage, $this->paginationPageOptions, true)) {
            return $perPage;
        }

        $max = config('kinetix.tables.max_per_page', 200);

        if (! is_numeric($max) || (int) $max < 1) {
            return $perPage;
        }

        return min($perPage, (int) $max);
    }

    /**
     * Mint the signed descriptor the write endpoints trust.
     *
     * Beyond the model and the editable-columns allowlist, it carries everything
     * {@see TableWriteController} needs to fail closed without the client ever
     * naming a class: the resource (so records resolve through the resource's own
     * query), the scope bounding the lookup, the ability to enforce, plus the
     * user/team/expiry binding ({@see SignedDescriptor}) so a leaked token isn't
     * replayable by someone else.
     *
     * @param array<string, array<int, mixed>> $editableColumns Map of editable
     *                                                          column name → sealed server-side validation rules.
     */
    protected function buildWriteDescriptor(array $editableColumns): string
    {
        return SignedDescriptor::seal([
            'model'    => $this->getModelClass(),
            'columns'  => $editableColumns,
            'reorder'  => $this->reorderColumn,
            'resource' => $this->recordModalsResource,
            'scope'    => $this->writeScope ?? $this->captureWriteScope(),
            'relation' => $this->writeRelation,
            'ability'  => $this->writeAbility,
        ], DescriptorAudience::TableWrite);
    }

    /**
     * Mint the signed descriptor the bulk-action endpoint trusts. Mirrors the
     * write descriptor (model + resource + scope + relation + ability + the
     * user/team/expiry binding), but its allowlist is the name → sealed spec
     * map ({@see SealedAction}) of the table's server-side {@see BulkAction}s.
     * {@see BulkActionController} runs only a class named here, over records
     * resolved through this scope and authorized one by one against the
     * action's own sealed gates — the client names neither class nor record.
     *
     * @param array<string, array<string, mixed>> $bulkActions
     */
    protected function buildBulkDescriptor(array $bulkActions): string
    {
        return SignedDescriptor::seal([
            'model'    => $this->getModelClass(),
            'bulk'     => $bulkActions,
            'resource' => $this->recordModalsResource,
            'scope'    => $this->writeScope ?? $this->captureWriteScope(),
            'relation' => $this->writeRelation,
            'ability'  => $this->writeAbility,
        ], DescriptorAudience::TableBulk);
    }

    /**
     * Record keys each record FormAction rendered for on this page, by name.
     *
     * @var array<string, list<string>>
     */
    protected array $formActionGrants = [];

    /**
     * Record keys each bulk action with a record-dependent visible()/hidden()
     * closure allows on this page, by name.
     *
     * @var array<string, list<string>>
     */
    protected array $bulkActionGrants = [];

    /**
     * @var list<BulkAction>
     */
    protected array $gatedBulkActions = [];

    /**
     * Note which server-side actions this row allows: every record FormAction
     * it rendered (whatever gated it — an ability, a closure, its group), and
     * every bulk action whose record-dependent closure passes for it. The
     * endpoints rebuild an action from its bare class, so this evidence is the
     * only way its per-record gates reach them.
     *
     * @param array<int, ActionData> $resolvedActions
     */
    protected function recordActionGrants(Model $record, array $resolvedActions): void
    {
        $key = (string) $record->getKey();

        foreach ($this->renderedFormActionNames($resolvedActions) as $name) {
            $this->formActionGrants[$name][] = $key;
        }

        foreach ($this->gatedBulkActions as $action) {
            if ($action->shouldRender($record)) {
                $this->bulkActionGrants[$action->getName()][] = $key;
            }
        }
    }

    /**
     * The names of the FormActions in a rendered action list, groups included.
     *
     * @param  array<int, ActionData> $actions
     * @return list<string>
     */
    protected function renderedFormActionNames(array $actions): array
    {
        $names = [];

        foreach ($actions as $data) {
            if ($data->isFormAction) {
                $names[] = $data->name;
            }

            if ($data->actions !== null) {
                array_push($names, ...$this->renderedFormActionNames($data->actions));
            }
        }

        return $names;
    }

    /**
     * The sealed map of this user's server-side bulk actions. Each INSTANCE
     * decides for itself: a visible plain action sharing a name no longer lets
     * a hidden BulkAction through.
     *
     * @return array<string, array<string, mixed>>
     */
    protected function sealBulkActions(): array
    {
        $sealed = [];

        foreach ($this->bulkActions as $action) {
            if (! $action instanceof BulkAction || ! $action->shouldRender()) {
                continue;
            }

            $name = $action->getName();

            if (isset($sealed[$name])) {
                throw new LogicException("Two bulk actions on this table are named [{$name}]. Give each a distinct name: make('…').");
            }

            $sealed[$name] = SealedAction::seal(
                $action,
                $action->hasRecordGates() ? ($this->bulkActionGrants[$name] ?? []) : null,
            );
        }

        return $sealed;
    }

    /**
     * Serialize toolbar or footer actions: places with no record, judged the
     * way a record-less endpoint run is ({@see Action::toDataWithoutRecord()}).
     *
     * @param  array<int, Action|ActionGroup> $actions
     * @return array<int, ActionData>
     */
    protected function recordlessActionsData(array $actions): array
    {
        $modelClass = $this->getModelClass();

        return array_values(array_filter(array_map(
            static fn (Action|ActionGroup $action): ?ActionData => $action->toDataWithoutRecord($modelClass),
            $actions,
        )));
    }

    /**
     * The sealed maps of this user's server-side form actions, per context. A
     * record action carries the keys of the rows it rendered for, so it only
     * runs on a row where the user saw it. A toolbar, footer or empty-state
     * action — all run with no record — is sealed when it shows: the same
     * record-less judgement as its button, its group's included.
     *
     * @return array{record: array<string, array<string, mixed>>, toolbar: array<string, array<string, mixed>>}
     */
    protected function sealFormActions(): array
    {
        $sealed = ['record' => [], 'toolbar' => []];

        foreach ($this->formActionsByName($this->recordActions) as $name => $action) {
            $grants = $this->formActionGrants[$name] ?? [];

            if ($grants !== []) {
                $sealed['record'][$name] = SealedAction::seal($action, $grants);
            }
        }

        $modelClass = $this->getModelClass();
        $classes    = [];

        foreach ([$this->toolbarActions, $this->footerActions, $this->emptyStateActions] as $actions) {
            foreach ($this->collectFormActions($actions, withGroups: true) as [$action, $group]) {
                $name = $action->getName();

                // The same action in the toolbar, the footer or the empty
                // state is one action; two classes under one name can't both
                // be found.
                if (isset($classes[$name]) && $classes[$name] !== $action::class) {
                    throw new LogicException("Two form actions on this table are named [{$name}]. Give each a distinct name: make('…').");
                }

                $classes[$name] = $action::class;

                if (
                    ($group !== null && ! $group->shouldRenderWithoutRecord($modelClass))
                    || ! $action->shouldRenderWithoutRecord($modelClass)
                ) {
                    continue;
                }

                $entry = SealedAction::seal($action);

                if (isset($sealed['toolbar'][$name]) && $sealed['toolbar'][$name]['state'] != $entry['state']) {
                    throw new LogicException("The form action [{$name}] is on this table twice, configured differently. The endpoint finds it by name, so give each a distinct name: make('…').");
                }

                $sealed['toolbar'][$name] = $entry;
            }
        }

        return $sealed;
    }

    /**
     * The FormActions among $actions (groups flattened), keyed by name.
     *
     * @param  array<int, Action|ActionGroup> $actions
     * @return array<string, FormAction>
     */
    protected function formActionsByName(array $actions): array
    {
        $byName = [];

        foreach ($this->collectFormActions($actions) as $action) {
            $name = $action->getName();

            if (isset($byName[$name])) {
                throw new LogicException("Two form actions on this table are named [{$name}]. Give each a distinct name: make('…').");
            }

            $byName[$name] = $action;
        }

        return $byName;
    }

    /**
     * Flatten a set of record/toolbar actions down to the {@see FormAction}s
     * they contain, descending one level into {@see ActionGroup}s so a
     * FormAction tucked inside a dropdown is sealed just like a top-level one.
     * With `$withGroups`, each comes paired with its enclosing group (or null),
     * whose gate it shows behind.
     *
     * @param  array<int, Action|ActionGroup>                                                       $actions
     * @return ($withGroups is true ? list<array{FormAction, ActionGroup|null}> : list<FormAction>)
     */
    protected function collectFormActions(array $actions, bool $withGroups = false): array
    {
        $forms = [];

        foreach ($actions as $action) {
            if ($action instanceof ActionGroup) {
                foreach ($action->getActions() as $child) {
                    if ($child instanceof FormAction) {
                        $forms[] = $withGroups ? [$child, $action] : $child;
                    }
                }

                continue;
            }

            if ($action instanceof FormAction) {
                $forms[] = $withGroups ? [$action, null] : $action;
            }
        }

        return $forms;
    }

    /**
     * Mint the signed descriptor the form-action endpoint trusts. Mirrors the
     * bulk descriptor (model + resource + scope + relation + ability + the
     * user/team/expiry binding), but its allowlist is the name → sealed spec
     * map ({@see SealedAction}) of the table's server-side {@see FormAction}s,
     * split into record and toolbar actions. {@see FormActionController} runs
     * only a class named here: it reconstructs that class's form to validate
     * the submission, resolves the record through this scope (a record action
     * requires one the user saw it on; a toolbar action takes none) and
     * authorizes it — the client names neither class, record nor rule.
     *
     * @param array{record: array<string, array<string, mixed>>, toolbar: array<string, array<string, mixed>>} $formActions
     */
    protected function buildFormActionDescriptor(array $formActions): string
    {
        return SignedDescriptor::seal([
            'model'    => $this->getModelClass(),
            'forms'    => $formActions,
            'resource' => $this->recordModalsResource,
            'scope'    => $this->writeScope ?? $this->captureWriteScope(),
            'relation' => $this->writeRelation,
            'ability'  => $this->writeAbility,
        ], DescriptorAudience::TableFormAction);
    }

    /**
     * Mint the signed descriptor the aggregates endpoint rebuilds this table
     * from. Carries only the resource class (the sole reconstructible source)
     * and the table's query prefix, so {@see AggregatesController} re-runs
     * `Resource::table()` against the current request's search/filters and
     * returns just the stats + summaries — bound to the user/team/expiry like
     * every descriptor. Reconstructibility is guaranteed by
     * {@see aggregatesAreDeferred()} (resource present).
     */
    protected function buildAggregatesDescriptor(): string
    {
        return SignedDescriptor::seal([
            'resource'    => $this->recordModalsResource,
            'queryPrefix' => $this->queryPrefix,
        ], DescriptorAudience::TableAggregates);
    }

    /**
     * Relation binding for the write endpoints (internal — RelationManager
     * sets it). When present, cell-update/reorder resolve records through the
     * PARENT's relationship instead of the captured where-scope: the captured
     * scope can't express a BelongsToMany membership (its equality lives on
     * the pivot table, which the write endpoint's join-less query lacks).
     *
     * @var array{parent: class-string, key: mixed, name: string}|null
     */
    protected ?array $writeRelation = null;

    public function writeRelation(string $parentClass, mixed $parentKey, string $relationship): static
    {
        $this->writeRelation = [
            'parent' => $parentClass,
            'key'    => $parentKey,
            'name'   => $relationship,
        ];

        return $this;
    }

    /**
     * Pivot metadata for a BelongsToMany relation table (internal —
     * RelationManager sets it): the pivot table name, the accessor its columns
     * are addressed through (`pivot.role`), and the declared withPivot columns.
     * Lets sort/search on `pivot.*` columns qualify against the JOINED pivot
     * table instead of treating the accessor as a relation path.
     *
     * @var array{table: string, accessor: string, columns: array<int, string>}|null
     */
    protected ?array $pivotMeta = null;

    /**
     * @param array<int, string> $columns
     */
    public function pivotColumns(string $pivotTable, string $accessor, array $columns): static
    {
        $this->pivotMeta = [
            'table'    => $pivotTable,
            'accessor' => $accessor,
            'columns'  => $columns,
        ];

        return $this;
    }

    /**
     * `pivot.role` → `pivot_table.role` when pivot metadata is configured;
     * anything else passes through untouched.
     */
    protected function translatePivotColumn(string $name): string
    {
        if ($this->pivotMeta === null) {
            return $name;
        }

        $prefix = $this->pivotMeta['accessor'].'.';

        return str_starts_with($name, $prefix)
            ? $this->pivotMeta['table'].'.'.substr($name, strlen($prefix))
            : $name;
    }

    /**
     * The rows your controller already fetched and shaped, set by
     * {@see fromResource()}: the table renders them instead of querying.
     */
    protected ?ResourceCollection $presetRecords = null;

    /**
     * A table over a list your controller fetches and shapes itself — the
     * collection your API returns:
     *
     *     $posts = $table->paginate($table->applyTo(Post::query()->whereBelongsTo($team)));
     *
     *     Table::fromResource(PostResource::collection($posts))
     *         ->columns([...])
     *         ->scopedBy(Post::query()->whereBelongsTo($team));
     *
     * Each row is presented through its own resource (as with
     * {@see apiResource()}), and the paginator it wraps drives the pager. The
     * table runs no query for the rows: the search, sort, filters and page
     * the user picks reach your controller in the request, where
     * {@see applyTo()} and {@see paginate()} apply them, or your own code
     * does. Summaries and stat cards, which need the table's query, aren't
     * computed.
     *
     * Kinetix's own write endpoints (inline edits, reorder, server-side bulk
     * and row form actions, record modals) resolve records through a query,
     * so they need {@see scopedBy()}; a table that uses one without it throws
     * when it renders. Actions pointing at your own routes need nothing.
     *
     * @param class-string<Model>|null $model the model, when the collection may be empty
     */
    public static function fromResource(ResourceCollection $collection, ?string $model = null): static
    {
        $first      = $collection->collection->first();
        $modelClass = $model ?? ($first instanceof JsonResource && $first->resource instanceof Model ? $first->resource::class : null);

        if ($modelClass === null || ! is_subclass_of($modelClass, Model::class)) {
            throw new InvalidArgumentException('The collection is empty, so it names no model: pass it, as in Table::fromResource($posts, Post::class).');
        }

        $table                = static::make($modelClass);
        $table->presetRecords = $collection;

        return $table;
    }

    /**
     * The query that bounds what Kinetix's write endpoints may touch, for a
     * table built {@see fromResource()}: the records your list could show,
     * as `Post::query()->whereBelongsTo($team)`. Its equality constraints are
     * sealed into the endpoints' descriptors, as for any table; declare
     * {@see writeScope()} for a scope they can't express.
     *
     * @template TModel of Model
     *
     * @param Builder<TModel> $query
     */
    public function scopedBy(Builder $query): static
    {
        $this->queryOrModel = $query;
        $this->isScopedBy   = true;

        return $this;
    }

    protected bool $isScopedBy = false;

    /**
     * The Laravel API resource each row is presented through: a
     * `JsonResource` class, or a closure building one for a record.
     *
     * @var class-string<JsonResource>|(Closure(Model): mixed)|null
     */
    protected string|Closure|null $apiResource = null;

    /**
     * Present every row through a Laravel API resource, the one your API
     * already uses (`PostResource::class`). Columns read their state from the
     * array it returns (`author.name` is that array's `author.name`), so it
     * decides what the table shows: what it formats, what it leaves out
     * (`whenLoaded()`, `when()`), what it hides. A key it doesn't return is
     * an empty cell, never the model's own attribute.
     *
     * The table still queries, searches, sorts, filters and paginates the
     * model, and every record action, gate and endpoint still gets the model.
     * Search and sort run in the database: keep `searchable()` on columns
     * named after a real attribute, and sort a key the resource computes with
     * `sortable(using: …)`. A closure builds the resource itself when its constructor
     * takes more than the model:
     * `->apiResource(fn (Post $post) => new PostResource($post, $locale))`.
     *
     * @param class-string<JsonResource>|(Closure(Model): mixed)|null $resource a closure must return a JsonResource
     */
    public function apiResource(string|Closure|null $resource): static
    {
        if (is_string($resource) && ! is_subclass_of($resource, JsonResource::class)) {
            throw new InvalidArgumentException("[{$resource}] is not a Laravel API resource (a JsonResource subclass).");
        }

        $this->apiResource = $resource;

        return $this;
    }

    /**
     * Per-record transformer applied before serialization (internal —
     * RelationManager uses it to hydrate BelongsToMany pivot models from the
     * aliased selects, so `data_get($record, 'pivot.role')` resolves).
     */
    protected ?Closure $recordTransformer = null;

    public function transformRecordsUsing(?Closure $callback): static
    {
        $this->recordTransformer = $callback;

        return $this;
    }

    /**
     * The configured columns (pre-serialization).
     *
     * @return array<int, Column>
     */
    public function getColumns(): array
    {
        return $this->columns;
    }

    /**
     * Capture the base query's simple equality constraints so the write
     * endpoints resolve records through the same bounds the table rendered
     * under — without this, `Table::make(Post::where('team_id', $id))` would
     * hand out a descriptor good for every Post in the database.
     *
     * Only plain `where(column, value)` and `whereNull(column)` clauses are
     * readable this way; a table whose constraints live in a join or a nested
     * closure should declare them with {@see writeScope()}. Authorization is
     * enforced independently, so an uncapturable scope degrades to the host's
     * policy rather than to nothing.
     *
     * @return array<string, mixed>
     */
    protected function captureWriteScope(): array
    {
        if (! $this->queryOrModel instanceof Builder) {
            return [];
        }

        $scope = [];

        $ownTable = $this->queryOrModel->getModel()->getTable();

        foreach ($this->queryOrModel->getQuery()->wheres as $where) {
            $type   = $where['type']   ?? null;
            $column = $where['column'] ?? null;

            if (! is_string($column)) {
                continue;
            }

            // A column qualified to ANOTHER table (a BelongsToMany relation
            // qualifies its parent constraint to the PIVOT) is meaningless —
            // and fatal SQL — on the write endpoint's join-less model query.
            // Drop it ONLY when writeRelation() carries the real scope;
            // otherwise keep it and let the endpoint fail closed rather than
            // silently widening writes to the whole model.
            if (
                $this->writeRelation !== null
                && str_contains($column, '.')
                && ! str_starts_with($column, "{$ownTable}.")
            ) {
                continue;
            }

            if ($type === 'Basic' && ($where['operator'] ?? null) === '=' && is_scalar($where['value'] ?? null)) {
                $scope[$column] = $where['value'];

                continue;
            }

            if ($type === 'Null') {
                $scope[$column] = null;
            }
        }

        return $scope;
    }

    /**
     * Build the in-table modal CRUD descriptor, or null when the table did not
     * opt in via {@see recordModals()}. The signed token carries the model +
     * resource so the record endpoint trusts them; the create form blueprint is
     * shipped inline for an instant "New" modal (no round-trip).
     */
    protected function buildRecordModalsData(): ?RecordModalsData
    {
        if ($this->presetRecordModalsData !== null) {
            return $this->presetRecordModalsData;
        }

        $resource = $this->recordModalsResource;

        if ($resource === null) {
            return null;
        }

        $modelClass = $this->getModelClass();
        $source     = $this->recordModalsSource
            ?? (string) config('kinetix.tables.record_source', 'server');

        // Reactive through the resource, like the forms the record modal
        // endpoint resolves: without it a `live()` field in the create modal
        // never recomputes, so a dependent `options()` or `afterStateUpdated()`
        // stays frozen at its first render.
        /** @var Form $createForm */
        $createForm = $resource::form(Form::make(new $modelClass)->operation('create'))
            ->reactiveVia($resource)
            ->fill();
        $hasForm     = $createForm->getFields()                                               !== [];
        $hasInfolist = $resource::infolist(Infolist::make(new $modelClass))->toData()->schema !== [];

        return new RecordModalsData(
            enabled: true,
            token: SignedDescriptor::seal([
                'model'    => $modelClass,
                'resource' => $resource,
            ], DescriptorAudience::TableRecordModals),
            source: $source === 'row' ? 'row' : 'server',
            hasForm: $hasForm,
            hasInfolist: $hasInfolist,
            createForm: $hasForm ? $createForm->toArray() : null,
            width: $this->recordModalsWidth,
        );
    }

    /**
     * Compute each column's summarizers over the (filtered, unpaginated)
     * dataset. Returns [summaries keyed by column name, whether any exist].
     *
     * @return array{0: array<string, array<int, SummaryData>>, 1: bool}
     */
    protected function computeSummaries(Builder $baseQuery): array
    {
        // Every plain aggregate shares one scan. Previously each summarizer ran
        // its own query, so a footer with sum + average + count over a filtered
        // table scanned it three times — and that is precisely the table where
        // the scan is expensive.
        $values = $this->fetchBatchedAggregates($baseQuery);

        $summaries = [];
        $index     = 0;

        foreach ($this->columns as $column) {
            if (! $column->hasSummarizers()) {
                continue;
            }

            $columnSummaries = [];

            foreach ($column->getSummarizers() as $summarizer) {
                $key = $index++;

                $result = $summarizer->isBatchable()
                    ? $summarizer->summarizeFromValues($values[$key] ?? [], $baseQuery)
                    : $summarizer->summarize(clone $baseQuery, $column->getName());

                if ($result !== null) {
                    $columnSummaries[] = $result;
                }
            }

            if ($columnSummaries !== []) {
                $summaries[$column->getName()] = $columnSummaries;
            }
        }

        return [$summaries, $summaries !== []];
    }

    /**
     * Run every batchable summarizer's aggregate in a single query.
     *
     * Returns the values keyed by the summarizer's position (the same order
     * {@see computeSummaries()} walks), then by the summarizer's own local name.
     *
     * @param  Builder<covariant Model>         $baseQuery
     * @return array<int, array<string, mixed>>
     */
    /**
     * Compute the KPI cards above the table.
     *
     * Cards are grouped by the dataset they read — the filtered query, or the
     * unfiltered one for `ignoreFilters()` — and each group resolves in a SINGLE
     * query, because a card's conditions become conditional aggregates rather
     * than a scoped query of their own. A `using()` card is the documented
     * exception and pays for its own query.
     *
     * @return array<int, TableStatData>
     */
    protected function computeStats(Builder $filteredQuery): array
    {
        if ($this->stats === []) {
            return [];
        }

        // A card the user may not see is dropped BEFORE anything is computed, so
        // its aggregate never reaches the query at all.
        $stats = array_values(array_filter(
            $this->stats,
            static fn (TableStat $stat): bool => $stat->shouldRender(),
        ));

        if ($stats === []) {
            return [];
        }

        $batched = [];
        $custom  = [];

        foreach ($stats as $index => $stat) {
            $stat->isBatchable()
                ? $batched[$stat->ignoresFilters() ? 'all' : 'filtered'][$index] = $stat
                : $custom[$index]                                                = $stat;
        }

        /** @var array<int, mixed> $values */
        $values = [];

        foreach ($batched as $dataset => $group) {
            // getUnfilteredQuery() returns a fresh builder every call, so asking
            // for it here — after the filters were applied to a clone — still
            // yields the pristine dataset.
            $query = $dataset === 'all' ? $this->getUnfilteredQuery() : $filteredQuery;

            foreach ($this->fetchStatAggregates($query, $group) as $index => $value) {
                $values[$index] = $value;
            }
        }

        $resolved = [];

        foreach ($stats as $index => $stat) {
            $resolved[$index] = isset($custom[$index])
                ? $stat->toDataFromFormatted($stat->resolveUsing(
                    $stat->ignoresFilters()
                        ? $this->getUnfilteredQuery()
                        : (clone $filteredQuery),
                ))
                : $stat->toData($values[$index] ?? null);
        }

        ksort($resolved);

        return array_values($resolved);
    }

    /**
     * Run one aggregate query covering every card in the group.
     *
     * @param  array<int, TableStat> $stats keyed by their position
     * @return array<int, mixed>     values keyed the same way
     */
    protected function fetchStatAggregates(Builder $baseQuery, array $stats): array
    {
        $grammar  = $baseQuery->getQuery()->getGrammar();
        $selects  = [];
        $bindings = [];
        $map      = [];

        foreach ($stats as $index => $stat) {
            [$expression, $statBindings] = $stat->aggregateExpression($grammar);

            $alias       = "kinetix_stat_{$index}";
            $selects[]   = "{$expression} as {$alias}";
            $bindings    = array_merge($bindings, $statBindings);
            $map[$alias] = $index;
        }

        if ($selects === []) {
            return [];
        }

        // Same reasoning as fetchBatchedAggregates(): aggregate off the base
        // builder with no eager loads, columns, orders or limit, which would be
        // invalid without a GROUP BY.
        $query                     = (clone $baseQuery)->toBase();
        $query->columns            = null;
        $query->orders             = null;
        $query->limit              = null;
        $query->offset             = null;
        $query->bindings['select'] = [];
        $query->bindings['order']  = [];

        $row = (array) ($query->selectRaw(implode(', ', $selects), $bindings)->first() ?? []);

        $values = [];

        foreach ($map as $alias => $index) {
            $values[$index] = $row[$alias] ?? null;
        }

        return $values;
    }

    /**
     * A FRESH builder for the table's dataset, before the request's
     * search/sort/filters are applied.
     *
     * Every caller gets its own instance — {@see getResolvedQuery()} applies the
     * request state to one of these rather than to the builder the developer
     * handed in, and an `ignoreFilters()` stat card reads another.
     *
     * @return Builder<Model>
     */
    protected function getUnfilteredQuery(): Builder
    {
        if ($this->queryOrModel instanceof Builder) {
            return clone $this->queryOrModel;
        }

        if (is_string($this->queryOrModel) && is_subclass_of($this->queryOrModel, Model::class)) {
            return $this->queryOrModel::query();
        }

        if ($this->queryOrModel instanceof Model) {
            return $this->queryOrModel->newQuery();
        }

        throw new InvalidArgumentException('Invalid query or model type provided to Table.');
    }

    protected function fetchBatchedAggregates(Builder $baseQuery): array
    {
        $grammar = $baseQuery->getQuery()->getGrammar();
        $selects = [];
        $map     = [];
        $index   = 0;

        foreach ($this->columns as $column) {
            if (! $column->hasSummarizers()) {
                continue;
            }

            foreach ($column->getSummarizers() as $summarizer) {
                $key = $index++;

                if (! $summarizer->isBatchable()) {
                    continue;
                }

                foreach ($summarizer->aggregateExpressions($grammar->wrap($column->getName())) as $local => $expression) {
                    $alias       = "kinetix_agg_{$key}_{$local}";
                    $selects[]   = "{$expression} as {$alias}";
                    $map[$alias] = [$key, $local];
                }
            }
        }

        if ($selects === []) {
            return [];
        }

        // Aggregate off the BASE builder: no eager loads, and no columns/orders
        // /limit from the paginated read, which would be invalid without a
        // GROUP BY (Laravel's own aggregate() strips them for the same reason).
        $query                     = (clone $baseQuery)->toBase();
        $query->columns            = null;
        $query->orders             = null;
        $query->limit              = null;
        $query->offset             = null;
        $query->bindings['select'] = [];
        $query->bindings['order']  = [];

        $row = (array) ($query->selectRaw(implode(', ', $selects))->first() ?? []);

        $values = [];

        foreach ($map as $alias => [$key, $local]) {
            $values[$key][$local] = $row[$alias] ?? null;
        }

        return $values;
    }

    /**
     * Convert the entire table configuration and data to array.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->toData()->toArray();
    }

    /**
     * The rows of a list the controller fetched ({@see fromResource()}), each
     * presented through its own resource, and the pager its paginator drives.
     *
     * @return array{0: list<TableRowData>, 1: TablePaginationData|null}
     */
    protected function presetRows(?Group $group): array
    {
        $this->assertScopedForEndpoints();

        /** @var WeakMap<Model, JsonResource> $resources */
        $resources = new WeakMap;
        $models    = [];

        foreach ($this->presetRecords->collection as $item) {
            if (! $item instanceof JsonResource || ! $item->resource instanceof Model) {
                throw new InvalidArgumentException('Table::fromResource() needs a collection of resources over models, as PostResource::collection($posts) gives.');
            }

            $resources[$item->resource] = $item;
            $models[]                   = $item->resource;
        }

        $presenter         = $this->apiResource;
        $this->apiResource = static fn (Model $record): JsonResource => $resources[$record];

        try {
            $rows = array_map(fn (Model $record): TableRowData => $this->formatRecord($record, $group), $models);
        } finally {
            $this->apiResource = $presenter;
        }

        $paginator = $this->presetRecords->resource;

        return [
            $rows,
            $paginator instanceof Paginator || $paginator instanceof CursorPaginator ? $this->paginationData($paginator) : null,
        ];
    }

    /**
     * Kinetix's write endpoints resolve the records they touch through the
     * table's query. A table over a list the controller fetched has only the
     * model unless {@see scopedBy()} gives one, which would let them reach any
     * record of it: refused here rather than at the endpoint.
     */
    protected function assertScopedForEndpoints(): void
    {
        if ($this->isScopedBy) {
            return;
        }

        $needs = array_keys(array_filter([
            'inline edits'             => array_filter($this->columns, static fn (Column $column): bool => $column->isEditable())            !== [],
            'reorder'                  => $this->reorderColumn                                                                               !== null,
            'server-side bulk actions' => array_filter($this->bulkActions, static fn (mixed $action): bool => $action instanceof BulkAction) !== [],
            'row form actions'         => $this->collectFormActions($this->recordActions)                                                    !== [],
            'record modals'            => $this->recordModalsResource                                                                        !== null,
        ]));

        if ($needs !== []) {
            throw new LogicException('This table is built from a resource collection, so it has no query to bound its '.implode(', ', $needs).' to. Give it the query your list comes from: ->scopedBy(Post::query()->whereBelongsTo($team)).');
        }
    }

    /**
     * @param Paginator<int, mixed>|CursorPaginator<int, mixed> $paginator
     */
    protected function paginationData(Paginator|CursorPaginator $paginator): TablePaginationData
    {
        return match (true) {
            $paginator instanceof CursorPaginator => new TablePaginationData(

                perPage: $paginator->perPage(),
                hasMore: $paginator->hasMorePages(),
                // A cursor has no page number and no offsets to report.
                currentPage: null,
                nextCursor: $paginator->nextCursor()?->encode(),
                prevCursor: $paginator->previousCursor()?->encode(),
                onFirstPage: $paginator instanceof CursorPages
                    ? $paginator->onFirstPage()
                    : $paginator->previousCursor() === null,
            ),
            $paginator instanceof LengthAwarePaginator => new TablePaginationData(
                perPage: $paginator->perPage(),
                hasMore: $paginator->hasMorePages(),
                currentPage: $paginator->currentPage(),
                total: $paginator->total(),
                lastPage: $paginator->lastPage(),
                from: $paginator->firstItem(),
                to: $paginator->lastItem(),
                totalIsApproximate: isset($this->approximateTotals[$paginator]),
            ),
            default => new TablePaginationData(
                perPage: $paginator->perPage(),
                hasMore: $paginator->hasMorePages(),
                currentPage: $paginator->currentPage(),
                from: $paginator->firstItem(),
                to: $paginator->lastItem(),
            ),
        };
    }

    /**
     * Map model instance to frontend-friendly record structure.
     *
     * When a group is active, its key/title are read off the ALREADY-LOADED
     * record (via the Group's dot-notation `data_get`) — never a fresh query —
     * and shipped on the row so the frontend can bucket it under a header.
     */
    protected function formatRecord(Model $record, ?Group $group = null): TableRowData
    {
        if ($this->recordTransformer !== null) {
            $record = ($this->recordTransformer)($record);
        }

        if ($this->apiResource === null) {
            return $this->buildRow($record, $group);
        }

        ApiResourceRow::present($record, $this->makeApiResource($record), request());

        try {
            return $this->buildRow($record, $group);
        } finally {
            // The model may be shown again elsewhere, by a table that reads
            // it directly.
            ApiResourceRow::forget($record);
        }
    }

    protected function makeApiResource(Model $record): JsonResource
    {
        if ($this->apiResource instanceof Closure) {
            $resource = ($this->apiResource)($record);

            if (! $resource instanceof JsonResource) {
                throw new LogicException('The table\'s apiResource() closure must return a JsonResource.');
            }

            return $resource;
        }

        /** @var class-string<JsonResource> $class */
        $class = $this->apiResource;

        return new $class($record);
    }

    /**
     * The row for a record: its cells, actions and click target.
     */
    protected function buildRow(Model $record, ?Group $group): TableRowData
    {

        $rowValues         = [];
        $rowUrls           = [];
        $rowIcons          = [];
        $rowIconColors     = [];
        $rowBadgeColors    = [];
        $rowDescriptions   = [];
        $rowProgress       = [];
        $rowProgressColors = [];
        $rowViewProps      = [];

        foreach ($this->columns as $column) {
            $colName = $column->getName();
            // Image columns resolve their stored path to a disk URL.
            $state = $column instanceof ImageColumn
                ? $column->getImageUrl($record)
                : $column->getState($record);
            $rowValues[$colName] = $state;

            if ($column instanceof IconColumn) {
                $rowIcons[$colName]      = $column->getIcon($record);
                $rowIconColors[$colName] = $column->getIconColor($record);
            }

            if ($column instanceof TextColumn) {
                $rowDescriptions[$colName] = [
                    'text'     => $column->getDescription($record),
                    'position' => $column->getDescriptionPosition(),
                ];

                if ($column->isBadgeColumn()) {
                    $rowBadgeColors[$colName] = $column->getBadgeColor($record);
                }

                $url = $column->getUrl($record);

                if ($url !== null) {
                    $rowUrls[$colName] = $url;
                }
            }

            if ($column instanceof Columns\ProgressColumn) {
                $rowProgress[$colName]       = $column->getProgress($record);
                $rowProgressColors[$colName] = $column->getProgressColor($record);
            }

            if ($column instanceof Columns\ViewColumn) {
                $rowViewProps[$colName] = $column->getViewProps($record);
            }
        }

        $resolvedActions = [];
        foreach ($this->recordActions as $action) {
            $data = $action->toData($record);
            if ($data !== null) {
                $resolvedActions[] = $data;
            }
        }

        $this->recordActionGrants($record, $resolvedActions);

        [$recordUrlStr, $recordUrlInNewTab, $recordActionName] = $this->resolveRecordClick($record, $resolvedActions);

        return new TableRowData(
            id: $record->getKey(),
            values: $rowValues,
            icons: $rowIcons,
            iconColors: $rowIconColors,
            badgeColors: $rowBadgeColors,
            descriptions: $rowDescriptions,
            recordUrl: $recordUrlStr,
            actions: $resolvedActions,
            progress: $rowProgress,
            progressColors: $rowProgressColors,
            viewProps: $rowViewProps,
            urls: $rowUrls,
            recordUrlInNewTab: $recordUrlInNewTab,
            recordAction: $recordActionName,
            groupKey: $group?->resolveKey($record),
            groupLabel: $group?->resolveTitle($record),
        );
    }

    /**
     * What a click on the row does: navigate to a URL, run one of the row's
     * own actions, or nothing. An explicit `recordUrl()` / `recordAction()`
     * wins on its channel; a channel left unset is inferred from the first of
     * the `view` then `edit` actions that renders for this record — a plain
     * link becomes the row URL, anything else (a modal, a confirmation, a
     * request) becomes the row action. The URL always takes precedence over
     * the action on the frontend.
     *
     * @param  array<int, ActionData>                         $resolvedActions
     * @return array{0: string|null, 1: bool, 2: string|null}
     */
    protected function resolveRecordClick(Model $record, array $resolvedActions): array
    {
        if (! $this->hasClickableRows()) {
            return [null, false, null];
        }

        $rowActions = $this->flattenRowActions($resolvedActions);

        $inferredUrl    = null;
        $inferredNewTab = false;
        $inferredAction = null;
        $needsInference = ! $this->hasRecordUrl || ! $this->hasRecordAction;

        if ($needsInference) {
            foreach (['view', 'edit'] as $name) {
                $candidate = $rowActions[$name] ?? null;

                if ($candidate === null) {
                    continue;
                }

                if ($this->isPlainLink($candidate)) {
                    $inferredUrl    = $candidate->url;
                    $inferredNewTab = $candidate->shouldOpenInNewTab;
                } else {
                    $inferredAction = $candidate->name;
                }

                break;
            }
        }

        $url    = $this->hasRecordUrl ? ($this->recordUrl === null ? null : ($this->recordUrl)($record)) : $inferredUrl;
        $newTab = $this->hasRecordUrl ? $this->shouldOpenRecordUrlInNewTab : ($inferredNewTab || $this->shouldOpenRecordUrlInNewTab);

        if ($url !== null) {
            return [$url, $newTab, null];
        }

        $action = $inferredAction;

        if ($this->hasRecordAction) {
            $action = $this->recordAction instanceof Closure
                ? ($this->recordAction)($record)
                : $this->recordAction;
        }

        if ($action !== null && ! isset($rowActions[$action])) {
            $action = null;
        }

        return [null, false, $action];
    }

    /**
     * The row's rendered actions keyed by name, with grouped actions lifted
     * out of their dropdown so `view` inside an ActionGroup is still found.
     *
     * @param  array<int, ActionData>    $resolvedActions
     * @return array<string, ActionData>
     */
    protected function flattenRowActions(array $resolvedActions): array
    {
        $flat = [];

        foreach ($resolvedActions as $data) {
            if ($data->type === 'group') {
                foreach ($data->actions ?? [] as $child) {
                    $flat[$child->name] ??= $child;
                }

                continue;
            }

            $flat[$data->name] ??= $data;
        }

        return $flat;
    }

    /**
     * A plain navigation: a URL with no request, event, modal, download,
     * preview or confirmation attached — safe to reproduce as a row link.
     */
    protected function isPlainLink(ActionData $data): bool
    {
        return $data->url !== null
            && $data->inertiaVisit  === null
            && $data->httpRequest   === null
            && $data->dispatchEvent === null
            && $data->modal         === null
            && ! $data->isDownload
            && ! $data->isPreview
            && ! $data->requiresConfirmation;
    }

    public function getModelClass(): string
    {
        if ($this->queryOrModel instanceof Builder) {
            return $this->queryOrModel->getModel()::class;
        }

        if (is_string($this->queryOrModel)) {
            return $this->queryOrModel;
        }

        return $this->queryOrModel::class;
    }

    public function jsonSerialize(): mixed
    {
        return $this->toArray();
    }
}
