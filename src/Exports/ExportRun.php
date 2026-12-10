<?php

declare(strict_types=1);

namespace Happones\Kinetix\Exports;

use Happones\Kinetix\ReportsCenter\ReportRunStatus;
use Happones\Kinetix\Support\Concerns\ScopedToTeam;
use Happones\Kinetix\Support\HostKeys;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One table export, recorded when `kinetix.exports.history.enabled` is on:
 * who started it, in which team, its status, the rows written and the file.
 *
 * Unlike a report run, an export belongs to the user who started it: its file
 * holds the rows THAT user could see, so it is listed and served to them only
 * (and to whoever the `viewAnyKinetixExportRuns` ability lets in).
 *
 * @property int                       $id
 * @property int|string|null           $team_id
 * @property class-string<Exporter>    $exporter_class
 * @property ReportRunStatus           $status
 * @property string|null               $format
 * @property int                       $exported_rows
 * @property int                       $failed_rows
 * @property array<string, mixed>|null $parameters
 * @property array<string, mixed>|null $context
 * @property string|null               $disk
 * @property string|null               $path
 * @property string|null               $file_name
 * @property string|null               $error_message
 * @property int|string|null           $launched_by_id
 * @property Carbon|null               $expires_at
 * @property Carbon|null               $started_at
 * @property Carbon|null               $completed_at
 * @property Carbon|null               $cancelled_at
 * @property Carbon|null               $created_at
 */
class ExportRun extends Model
{
    use ScopedToTeam;

    public static function kinetixTeamModule(): string
    {
        return 'exports';
    }

    protected $table = 'kinetix_export_runs';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status'       => ReportRunStatus::class,
            'parameters'   => 'array',
            'context'      => 'array',
            'expires_at'   => 'datetime',
            'started_at'   => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * Whether export runs are recorded at all.
     */
    public static function enabled(): bool
    {
        return (bool) config('kinetix.exports.history.enabled', false);
    }

    /**
     * Days a finished run and its file are kept.
     */
    public static function retentionDays(): int
    {
        return max(1, (int) config('kinetix.exports.history.retention_days', 7));
    }

    /**
     * The user who started the export.
     *
     * @return BelongsTo<Model, $this>
     */
    public function launchedBy(): BelongsTo
    {
        /** @var class-string<Model> $model */
        $model = HostKeys::userModelClass() ?? 'App\\Models\\User';

        return $this->belongsTo($model, 'launched_by_id');
    }

    /**
     * Runs the given user started, unless they may see the whole team's.
     *
     * @param  Builder<static> $query
     * @return Builder<static>
     */
    public function scopeVisibleTo(Builder $query, mixed $user, bool $viewAny): Builder
    {
        if ($viewAny) {
            return $query;
        }

        $key = $user instanceof Model ? $user->getKey() : null;

        return $key === null
            ? $query->whereRaw('1 = 0')
            : $query->where($query->getModel()->qualifyColumn('launched_by_id'), $key);
    }

    public function isLaunchedBy(mixed $user): bool
    {
        return $user instanceof Model
            && $this->launched_by_id !== null
            && (string) $this->launched_by_id === (string) $user->getKey();
    }

    public function isDownloadable(): bool
    {
        return $this->status === ReportRunStatus::Completed
            && $this->disk !== null
            && $this->path !== null
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    /**
     * The exporter this run was made with, or null when its class is gone.
     */
    public function exporter(): ?Exporter
    {
        $class = $this->exporter_class;

        if (! class_exists($class) || ! is_subclass_of($class, Exporter::class)) {
            return null;
        }

        return (new $class)->withParameters($this->parameters ?? []);
    }
}
