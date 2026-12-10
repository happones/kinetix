<?php

declare(strict_types=1);

namespace Happones\Kinetix\Exports;

use Closure;
use Happones\Kinetix\Exports\Jobs\ExportProcessor;
use Happones\Kinetix\ReportsCenter\ReportRunStatus;
use Happones\Kinetix\Support\Concerns\CarriesQueueContext;
use Happones\Kinetix\Support\DescriptorAudience;
use Happones\Kinetix\Support\EloquentRelation;
use Happones\Kinetix\Support\KinetixTeams;
use Happones\Kinetix\Support\SignedDescriptor;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

abstract class Exporter
{
    use CarriesQueueContext;

    /**
     * The Eloquent model exported by default.
     */
    protected static ?string $model = null;

    /**
     * A signed token identifying this exporter class, safe to send to the
     * frontend (used by ExportAction to hit the export-start endpoint). Bound
     * to the user, team and expiry it was minted with ({@see SignedDescriptor}).
     */
    public static function token(): string
    {
        return SignedDescriptor::seal(['class' => static::class], DescriptorAudience::ClassToken);
    }

    /**
     * Resolve an exporter instance from a signed token, validating the class
     * and the token's binding to the current request.
     */
    public static function fromToken(string $token): self
    {
        $class = SignedDescriptor::classFrom($token, self::class);

        if ($class === null) {
            throw new RuntimeException('Invalid exporter token.');
        }

        return new $class;
    }

    /**
     * Define the columns written to the export file.
     *
     * @return array<int, ExportColumn>
     */
    abstract public static function getColumns(): array;

    public static function getModel(): string
    {
        if (static::$model === null) {
            throw new RuntimeException('Static property $model must be set on '.static::class);
        }

        return static::$model;
    }

    /**
     * The query whose records are exported. Override to filter/scope the export.
     *
     * This is the export's data boundary: the `ids` of a bulk export are applied
     * ON TOP of it, so a tampered id list can never reach beyond what this query
     * already allows. In a multi-tenant app, scope it here.
     */
    public function query(): Builder
    {
        $model = static::getModel();

        return $model::query();
    }

    /**
     * Policy ability required to run this export. Null resolves to `viewAny`
     * whenever the exported model has a policy; return a string to require a
     * different ability, or override {@see authorize()} for custom logic.
     */
    public function ability(): ?string
    {
        return null;
    }

    /**
     * Whether the given user may run this export.
     *
     * Enforced by the export-start endpoint before anything is queued, so an
     * exporter token leaked into a lower-privileged user's page can't be
     * replayed into a data dump. Without a policy on the model nothing is
     * enforced here and the host owns access — scope {@see query()} accordingly.
     */
    public function authorize(?Authenticatable $user): bool
    {
        $ability = $this->ability()
            ?? (Gate::getPolicyFor(static::getModel()) !== null ? 'viewAny' : null);

        if ($ability === null) {
            return true;
        }

        return Gate::forUser($user)->allows($ability, static::getModel());
    }

    /**
     * The query actually exported: {@see query()} automatically narrowed to the
     * selected `ids` when the export was triggered from a bulk action, and to
     * the parent's related records when it came from a relation manager. This
     * is what the processor runs, so a bulk export of N selected rows exports
     * exactly those N — no need to read `parameter('ids')` in your `query()`.
     */
    public function resolveExportQuery(): Builder
    {
        $query = $this->query();

        /** @var array<int, mixed> $ids */
        $ids = (array) $this->parameter('ids', []);

        if ($ids !== []) {
            $query->whereKey($ids);
        }

        $relation = $this->parameter('relation');

        if ($relation !== null) {
            $scope = RelationScope::open($relation, static::class);

            if ($scope === null) {
                $query->whereKey([]);
            } else {
                $this->applyRelationScope($query, $scope);
            }
        }

        return $query;
    }

    /**
     * Narrow the export to a relation manager's parent relationship (validated
     * server-side when the export was started, and only ever read from a
     * {@see RelationScope} seal): the query is INTERSECTED with the relation's
     * keys via a sub-select, so the exporter's own query() boundary (e.g.
     * tenant scoping) still applies in full. A parent deleted between start
     * and run, a name that is not a relation ({@see EloquentRelation}) or a
     * relation to another model exports zero rows rather than falling open.
     *
     * @param Builder<Model>       $query
     * @param array<string, mixed> $relation
     */
    protected function applyRelationScope(Builder $query, array $relation): void
    {
        $parentClass  = $relation['parent'] ?? null;
        $relationName = $relation['name']   ?? null;

        $relationObject = null;

        if (is_string($parentClass) && is_subclass_of($parentClass, Model::class) && is_string($relationName)) {
            $parent = $parentClass::query()->whereKey($relation['key'] ?? null)->first();

            $relationObject = $parent instanceof Model ? EloquentRelation::resolve($parent, $relationName) : null;
        }

        if ($relationObject === null || $relationObject->getRelated()::class !== static::getModel()) {
            $query->whereKey([]);

            return;
        }

        $related = $relationObject->getRelated();

        $query->whereIn(
            $query->getModel()->getQualifiedKeyName(),
            $relationObject->getQuery()->select($related->getQualifiedKeyName()),
        );
    }

    /**
     * Extra eager loads for the export, on top of the relations the columns
     * read through (which are loaded automatically) — for what a
     * formatStateUsing() closure reads, or to constrain a load:
     *
     *     return ['customer.address', 'items' => fn ($query) => $query->select('id', 'order_id', 'sku')];
     *
     * @return array<int|string, mixed>
     */
    public function with(): array
    {
        return [];
    }

    /**
     * The relations to eager load per chunk: every relation path a column's
     * dot-notation name walks through (`product.category.slug` loads
     * `product.category`), plus {@see with()}. Each level costs one query per
     * chunk instead of one per record — and nothing is lazy-loaded, so an
     * app with `Model::preventLazyLoading()` exports fine.
     *
     * @return array<int|string, mixed>
     */
    public function eagerLoads(): array
    {
        $root  = new (static::getModel());
        $paths = [];

        foreach (static::getColumns() as $column) {
            $path = self::relationPath($root, explode('.', $column->getName()));

            if ($path !== null) {
                $paths[$path] = true;
            }
        }

        return [...array_keys($paths), ...$this->with()];
    }

    /**
     * Run $callback over the exported records, chunk by chunk, with the
     * columns' relations eager loaded. Without an explicit order it pages by
     * key (each chunk costs the same however deep into the table it is);
     * with one, it keeps that order and pages by offset. Return false from
     * the callback to stop.
     *
     * @param Closure(Collection<int, Model>): mixed $callback
     */
    public function eachChunk(Closure $callback): void
    {
        $query = $this->resolveExportQuery()->with($this->eagerLoads());
        $size  = max(1, $this->chunkSize());
        $base  = $query->getQuery();

        if (($base->orders ?? []) === [] && $base->unions === null) {
            $model = $query->getModel();
            $query->chunkById($size, $callback, $model->getQualifiedKeyName(), $model->getKeyName());

            return;
        }

        $query->chunk($size, $callback);
    }

    /**
     * The relation segments at the start of a dot-notation path
     * (`product.category` of `product.category.slug`), or null when the path
     * reads no relation (a plain or JSON attribute). Only a method
     * {@see EloquentRelation} accepts counts, so no other method is called.
     *
     * @param array<int, string> $segments
     */
    private static function relationPath(Model $model, array $segments): ?string
    {
        $relations = [];

        foreach (array_slice($segments, 0, -1) as $segment) {
            if ($segment === '*') {
                continue;
            }

            $relation = EloquentRelation::resolve($model, $segment);

            if ($relation === null) {
                break;
            }

            $relations[] = $segment;
            $model       = $relation->getRelated();
        }

        return $relations !== [] ? implode('.', $relations) : null;
    }

    /**
     * The download file name shown to the user (without extension).
     */
    public function fileName(): string
    {
        return (string) str(class_basename(static::class))->kebab();
    }

    /**
     * Output format: 'csv', 'xlsx', 'xls' (Excel 97–2003, for systems that
     * still import only that) or 'pdf' (PDF requires dompdf/dompdf).
     */
    public function format(): string
    {
        return 'csv';
    }

    public function chunkSize(): int
    {
        return 1000;
    }

    public function queue(): ?string
    {
        return null;
    }

    /**
     * Toast shown the moment the export is queued (via ExportAction). Override
     * to customize the message.
     */
    public function getStartedNotificationBody(): string
    {
        return (string) __('kinetix.export_started');
    }

    /**
     * Title of the completion notification sent when the export finishes.
     * `$failed` counts rows skipped because mapping them threw.
     */
    public function getCompletedNotificationTitle(int $exported, int $failed): string
    {
        return (string) __('kinetix.export_ready');
    }

    /**
     * Body of the completion notification. The default mentions skipped rows
     * when any failed; the download link is attached separately as an action.
     */
    public function getCompletedNotificationBody(int $exported, int $failed): string
    {
        $body = (string) __('kinetix.export_ready_body');

        if ($failed > 0) {
            $body .= ' '.__('kinetix.export_failed_rows', ['count' => $failed]);
        }

        return $body;
    }

    /**
     * Title of the notification sent when the whole export job fails
     * (after all retries are exhausted).
     */
    public function getFailedNotificationTitle(): string
    {
        return (string) __('kinetix.export_failed');
    }

    public function getFailedNotificationBody(): string
    {
        return (string) __('kinetix.export_failed_body');
    }

    /**
     * The header row (column headings).
     *
     * @return array<int, string>
     */
    public function headings(): array
    {
        return array_map(fn (ExportColumn $column) => $column->getHeading(), static::getColumns());
    }

    /**
     * Map a record to a row of cell values.
     *
     * @return array<int, mixed>
     */
    public function mapRecord(Model $record): array
    {
        return array_map(fn (ExportColumn $column) => $column->getState($record), static::getColumns());
    }

    /**
     * What each column's cells are ({@see ExportColumn::date()},
     * {@see ExportColumn::numeric()}, {@see ExportColumn::text()}), aligned to
     * the columns; null leaves the spreadsheet to read the value as it sees fit.
     *
     * @return array<int, array{type: CellType, format: string|null}|null>
     */
    public function cellTypes(): array
    {
        return array_map(
            fn (ExportColumn $column): ?array => $column->getCellType() !== null
                ? ['type' => $column->getCellType(), 'format' => $column->getCellFormat()]
                : null,
            static::getColumns(),
        );
    }

    /**
     * Whether to append a totals/summary row to the export. Set to false to
     * suppress it even when columns declare summarizers.
     */
    protected bool $withSummary = true;

    /**
     * Whether this export will append a summary row (any column has summarizers
     * and {@see $withSummary} is on). Exposed so callers can branch on it.
     */
    public function hasSummary(): bool
    {
        if (! $this->withSummary) {
            return false;
        }

        foreach (static::getColumns() as $column) {
            if ($column->hasSummarizers()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Build the summary row appended after the data, aligned to the columns.
     * Cells with multiple summarizers are joined; the first summary-less cell
     * carries a "Total" label. Returns null when no summary should be written.
     *
     * @return array<int, string>|null
     */
    public function summaryRow(Builder $query): ?array
    {
        if (! $this->hasSummary()) {
            return null;
        }

        $row         = [];
        $labelPlaced = false;

        foreach (static::getColumns() as $index => $column) {
            if ($column->hasSummarizers()) {
                $values = [];
                foreach ($column->getSummarizers() as $summarizer) {
                    $result = $summarizer->summarize(clone $query, $column->getName());
                    if ($result !== null) {
                        $values[] = ($result->label !== null ? $result->label.': ' : '').$result->value;
                    }
                }
                $row[] = implode(' / ', $values);

                continue;
            }

            if (! $labelPlaced && $index === 0) {
                $row[]       = (string) __('kinetix.summary_total');
                $labelPlaced = true;

                continue;
            }

            $row[] = '';
        }

        return $row;
    }

    /**
     * Runtime parameters passed to the queued export (e.g. selected `ids`,
     * filters). Read them in {@see query()} via {@see parameter()}.
     *
     * @var array<string, mixed>
     */
    protected array $parameters = [];

    /**
     * @param array<string, mixed> $parameters
     */
    public function withParameters(array $parameters): static
    {
        $this->parameters = $parameters;

        return $this;
    }

    /**
     * Read a runtime parameter (set via {@see withParameters()} / {@see export()}).
     */
    public function parameter(string $key, mixed $default = null): mixed
    {
        return $this->parameters[$key] ?? $default;
    }

    /**
     * Dispatch the queued export. The recipient receives a download notification.
     * `$parameters` (e.g. `['ids' => [...]]`) reach the exporter inside the job.
     *
     * The notification team and {@see context()} are read from the current
     * request: from the export endpoint, that request is bound to the team
     * the export token was minted in. With `kinetix.exports.history.enabled`
     * the export is also recorded as an {@see ExportRun}.
     *
     * @param array<string, mixed> $parameters
     */
    public function export(?Model $recipient = null, array $parameters = []): void
    {
        $parameters = $parameters    !== [] ? $parameters : $this->parameters;
        $context    = $this->context !== [] ? $this->context : $this->context(request());

        $run = ExportRun::enabled() ? $this->recordRun($recipient, $parameters, $context) : null;

        $pending = ExportProcessor::dispatch(
            static::class,
            $recipient !== null ? $recipient::class : null,
            $recipient?->getKey(),
            $parameters,
            // The worker has no request, so the team the export was started
            // from must be captured now (null when notifications aren't
            // team-scoped — the notification then stays global).
            KinetixTeams::keyFor('notifications'),
            // What the exporter's query needs from the request it was started
            // in (its team), restored on the worker before query() runs.
            $context,
            $run?->getKey(),
        );

        // Only pin a specific queue when the exporter defines one; otherwise use
        // the connection's default queue. (Passing config('queue.default') here
        // is the connection NAME, not a queue — Horizon would never pick it up.)
        if (($queue = $this->queue()) !== null) {
            $pending->onQueue($queue);
        }
    }

    /**
     * The name of this export in the export history: the model's plural
     * (`Products`). Override it for a clearer one (`Price list`).
     */
    public function exportLabel(): string
    {
        return (string) str(class_basename(static::getModel()))->plural()->headline();
    }

    /**
     * Record the export about to be queued. The context is kept only when it
     * fits a JSON column; a retry rebuilds it from its own request otherwise.
     *
     * @param array<string, mixed> $parameters
     * @param array<string, mixed> $context
     */
    protected function recordRun(?Model $recipient, array $parameters, array $context): ExportRun
    {
        $storableContext = json_encode($context) === false ? null : $context;

        return ExportRun::query()->create([
            'team_id'        => KinetixTeams::keyFor(ExportRun::kinetixTeamModule()),
            'exporter_class' => static::class,
            'status'         => ReportRunStatus::Pending,
            'format'         => $this->format(),
            'parameters'     => $parameters,
            'context'        => $storableContext,
            'launched_by_id' => $recipient?->getKey(),
        ]);
    }
}
