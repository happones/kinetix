<?php

declare(strict_types=1);

namespace Happones\Kinetix\ReportsCenter;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Happones\Kinetix\Exports\Exporter;
use Happones\Kinetix\Forms\Components\Component;
use Happones\Kinetix\Support\DisplayTimezone;
use Happones\Kinetix\Support\SignedDescriptor;
use Illuminate\Database\Eloquent\Model;
use RuntimeException;

/**
 * A large-dataset, queued, DB-tracked report type. Extends `Exporter`
 * unchanged for data access (`query()`/`getColumns()`/`chunkSize()`/
 * `format()`) — "obtaining data in chunks" reuses the exact same Eloquent
 * chunk machinery rather than a parallel abstraction. What `Report` adds on
 * top is tracking: every run is a `ReportRun` row with progress, the ability
 * to cancel/retry, and optional scheduling via a `ReportSchedule`.
 */
abstract class Report extends Exporter
{
    /**
     * Parameter keys only the server sets: `ids` (a bulk selection) and
     * `relation` (a sealed relation scope). They are dropped from every
     * client-supplied parameter set ({@see clientParameters()}).
     */
    public const RESERVED_PARAMETERS = ['ids', 'relation'];

    /**
     * Client-supplied parameters (the launcher, the schedule editor) without
     * the {@see RESERVED_PARAMETERS}, which the server alone may set.
     *
     * @param  array<array-key, mixed> $parameters
     * @return array<array-key, mixed>
     */
    public static function clientParameters(array $parameters): array
    {
        return array_diff_key($parameters, array_flip(self::RESERVED_PARAMETERS));
    }

    /**
     * Display label in the launcher list / schedule editor.
     */
    public function label(): string
    {
        return (string) str(class_basename(static::class))->headline();
    }

    /**
     * Supporting description shown in the launcher list. Null hides it.
     */
    public function description(): ?string
    {
        return null;
    }

    /**
     * The parameters the launcher and the schedule editor ask for before a
     * run, as Kinetix form fields: their rules are checked on the server when
     * a run is launched or a schedule saved, and only their values are kept.
     * Read them in {@see query()} with {@see parameter()}, a period with
     * {@see period()}. Empty (the default): no form, and the parameters a
     * client sends pass through as before.
     *
     *     return [
     *         ReportPeriod::make('period')->default(ReportPeriodPreset::PreviousWeek)->required(),
     *         Select::make('branch')->options(Branch::pluck('name', 'id')->all()),
     *     ];
     *
     * @return array<int, Component>
     */
    public function parameterSchema(): array
    {
        return [];
    }

    /**
     * The days a {@see ReportPeriod} parameter resolved to when this run was
     * created: the first day's start and the last day's end, in the zone the
     * period was resolved in, converted to `app.timezone` for the query.
     * Null when the parameter is missing.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}|null
     */
    public function period(string $name = 'period'): ?array
    {
        $value = $this->parameter($name);

        if (! is_array($value) || ! is_string($value['from'] ?? null) || ! is_string($value['to'] ?? null)) {
            return null;
        }

        $zone = is_string($value['timezone'] ?? null) ? $value['timezone'] : (string) config('app.timezone', 'UTC');
        $app  = (string) config('app.timezone', 'UTC');

        return [
            CarbonImmutable::parse($value['from'], $zone)->startOfDay()->setTimezone($app),
            CarbonImmutable::parse($value['to'], $zone)->endOfDay()->setTimezone($app),
        ];
    }

    /**
     * The timezone a period's "today" is read in when a run is created for
     * `$teamId` (null outside a team). Defaults to that team's display
     * timezone (`kinetix.formats.display_timezone`, a callback hears the
     * team's model), else `app.timezone`.
     */
    public function periodTimezone(int|string|null $teamId): ?string
    {
        return DisplayTimezone::forTeam($teamId);
    }

    /**
     * How a run's parameters read in the runs table. By default the schema's
     * labels with the values (an option's label, a period's days).
     *
     * @param array<array-key, mixed> $parameters
     */
    public function describeParameters(array $parameters): ?string
    {
        return ReportParameters::describe($this, $parameters);
    }

    /**
     * Whether `ReportRunJob` may run a single upfront `COUNT(*)` to populate
     * `total_rows`/`percent`. Override to return false when even counting the
     * query is too expensive — progress then stays indeterminate (no
     * percentage), but `processed_rows` still increments as rows are written.
     */
    public function estimatesTotal(): bool
    {
        return true;
    }

    /**
     * The tracked entry point: creates a `ReportRun` row and dispatches
     * `ReportRunJob` against it. `$at` delays a single run (not recurrence —
     * recurring cadence is a separate `ReportSchedule` concept, driven by
     * `kinetix:report-schedules:dispatch-due`, not this method).
     *
     * @param array<string, mixed> $parameters
     */
    public function schedule(
        ?CarbonInterface $at = null,
        ?Model $launchedBy = null,
        array $parameters = [],
        ?int $reportScheduleId = null,
    ): ReportRun {
        return app(ReportRunDispatcher::class)->dispatch(
            $this,
            $at,
            $launchedBy,
            $parameters,
            $reportScheduleId,
        );
    }

    /**
     * Overridden so a `Report` is never accidentally routed through the
     * inherited, untracked `Exporter::export()`/`ExportProcessor` pipeline
     * (no `ReportRun` row, no progress, no cancellation) — always redirects
     * into the tracked {@see schedule()} instead.
     *
     * @param array<string, mixed> $parameters
     */
    public function export(?Model $recipient = null, array $parameters = []): void
    {
        $this->schedule(launchedBy: $recipient, parameters: $parameters);
    }

    /**
     * Resolve a report instance from a signed token, restricted to `Report`
     * subclasses (tighter than the inherited `Exporter::fromToken()`, which
     * accepts any Exporter).
     */
    public static function fromToken(string $token): self
    {
        $class = SignedDescriptor::classFrom($token, self::class);

        if ($class === null) {
            throw new RuntimeException('Invalid report token.');
        }

        return new $class;
    }
}
