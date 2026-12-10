<?php

declare(strict_types=1);

namespace Happones\Kinetix\Commands;

use Happones\Kinetix\Exports\ExportRun;
use Happones\Kinetix\ReportsCenter\ReportRunStatus;
use Happones\Kinetix\Support\KinetixDisk;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\FileAttributes;
use Throwable;

/**
 * Delete the export files nothing can open any more, and expired history runs.
 *
 * Exports, an import's failed rows and GDPR dumps are written to
 * `kinetix-exports/` and reached through a link that expires after
 * `kinetix.exports.download_ttl` minutes. Past that, no link opens the file,
 * yet it stayed on the disk forever. A file older than the TTL is deleted
 * here, unless an export history run still keeps it (history runs have their
 * own retention). With a TTL of null links never expire, so no loose file is
 * touched.
 */
class ExportsPruneCommand extends Command
{
    protected $signature = 'kinetix:exports:prune {--days= : Override kinetix.exports.history.retention_days for history runs}';

    protected $description = 'Delete expired Kinetix export files and export history runs';

    private const DIRECTORY = 'kinetix-exports';

    public function handle(): int
    {
        $runs  = $this->pruneRuns();
        $files = $this->pruneLooseFiles();

        $this->info("Pruned {$runs} export run".($runs === 1 ? '' : 's')." and {$files} file".($files === 1 ? '' : 's').'.');

        return self::SUCCESS;
    }

    /**
     * Completed runs past their expiry lose their file and row; failed and
     * cancelled ones (no file) their row, once older than the retention.
     */
    protected function pruneRuns(): int
    {
        if (! $this->historyTableExists()) {
            return 0;
        }

        $days   = $this->option('days');
        $cutoff = now()->subDays(is_numeric($days) ? max(0, (int) $days) : ExportRun::retentionDays());
        $count  = 0;

        ExportRun::query()
            ->where('status', ReportRunStatus::Completed->value)
            ->where('expires_at', '<', now())
            ->chunkById(200, function ($expired) use (&$count): void {
                foreach ($expired as $run) {
                    if ($run->disk !== null && $run->path !== null) {
                        Storage::disk($run->disk)->delete($run->path);
                    }

                    $run->delete();
                    $count++;
                }
            });

        $count += ExportRun::query()
            ->whereIn('status', [ReportRunStatus::Failed->value, ReportRunStatus::Cancelled->value])
            ->where('created_at', '<', $cutoff)
            ->delete();

        return $count;
    }

    /**
     * Files in the export directory older than the download TTL that no kept
     * run points at.
     */
    protected function pruneLooseFiles(): int
    {
        $ttl = config('kinetix.exports.download_ttl', 1440);

        if (! is_numeric($ttl) || (int) $ttl <= 0) {
            return 0;
        }

        $disk      = KinetixDisk::privateName();
        $storage   = Storage::disk($disk);
        $threshold = now()->subMinutes((int) $ttl)->getTimestamp();
        $kept      = $this->keptPaths($disk);
        $count     = 0;

        try {
            $listing = $storage->getDriver()->listContents(self::DIRECTORY, false);

            foreach ($listing as $item) {
                if (! $item instanceof FileAttributes) {
                    continue;
                }

                $path     = $item->path();
                $modified = $item->lastModified() ?? $storage->lastModified($path);

                if ($modified >= $threshold || isset($kept[$path])) {
                    continue;
                }

                $storage->delete($path);
                $count++;
            }
        } catch (Throwable $e) {
            // A missing directory is nothing to prune; anything else is told.
            if ($storage->directoryExists(self::DIRECTORY)) {
                $this->warn('Could not list '.self::DIRECTORY.": {$e->getMessage()}");
            }
        }

        return $count;
    }

    /**
     * The files history runs still keep on this disk, as a lookup set.
     *
     * @return array<string, true>
     */
    protected function keptPaths(string $disk): array
    {
        if (! $this->historyTableExists()) {
            return [];
        }

        $paths = [];

        foreach (ExportRun::query()->where('disk', $disk)->whereNotNull('path')->pluck('path') as $path) {
            $paths[(string) $path] = true;
        }

        return $paths;
    }

    protected function historyTableExists(): bool
    {
        try {
            return Schema::hasTable((new ExportRun)->getTable());
        } catch (QueryException) {
            return false;
        }
    }
}
