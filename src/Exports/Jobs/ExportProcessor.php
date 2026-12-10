<?php

declare(strict_types=1);

namespace Happones\Kinetix\Exports\Jobs;

use Happones\Kinetix\Actions\Action;
use Happones\Kinetix\Exports\DownloadToken;
use Happones\Kinetix\Exports\Exporter;
use Happones\Kinetix\Exports\ExportRun;
use Happones\Kinetix\Exports\FileWriter;
use Happones\Kinetix\NotificationPreferences\KinetixNotificationPreferences;
use Happones\Kinetix\Notifications\Notification;
use Happones\Kinetix\ReportsCenter\ReportRunStatus;
use Happones\Kinetix\Support\KinetixDisk;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\File;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ExportProcessor implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    protected string $directory = 'kinetix-exports';

    public int $tries = 3;

    /**
     * @param class-string<Exporter> $exporterClass
     * @param class-string|null      $recipientClass
     * @param array<string, mixed>   $parameters
     * @param int|string|null        $teamKey        captured at dispatch (the worker has no
     *                                               request); stamps the notification when
     *                                               notifications are team-scoped
     * @param array<string, mixed>   $context        the exporter's context(), captured at dispatch
     * @param int|null               $runId          the {@see ExportRun} tracking this export, when
     *                                               the export history is on
     */
    public function __construct(
        protected string $exporterClass,
        protected ?string $recipientClass = null,
        protected int|string|null $recipientId = null,
        protected array $parameters = [],
        protected int|string|null $teamKey = null,
        protected array $context = [],
        protected ?int $runId = null,
    ) {}

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [10, 30, 60];
    }

    /**
     * Runs once after $tries is exhausted. The user was promised an export and is
     * waiting for a notification, so tell them it failed instead of leaving the
     * job to die silently in `failed_jobs`.
     */
    public function failed(Throwable $e): void
    {
        // Only the exception's class: its message can carry row data or SQL,
        // and the history row is shown back in the UI.
        $this->updateRun([
            'status'        => ReportRunStatus::Failed->value,
            'error_message' => mb_substr($e::class, 0, 255),
        ]);

        $recipient = $this->resolveRecipient();

        if ($recipient === null) {
            return;
        }

        /** @var Exporter $exporter */
        $exporter = new $this->exporterClass;

        $notification = Notification::make()
            ->type(KinetixNotificationPreferences::EXPORTS)
            ->title($exporter->getFailedNotificationTitle())
            ->body($exporter->getFailedNotificationBody())
            ->team($this->teamKey)
            ->danger();

        if (Notification::shouldBroadcast()) {
            $notification->broadcast($recipient);

            return;
        }

        $notification->sendToDatabase($recipient);
    }

    public function handle(): void
    {
        if ($this->runStatus() === ReportRunStatus::Cancelled->value) {
            return;
        }

        $this->updateRun([
            'status'        => ReportRunStatus::Running->value,
            'started_at'    => now(),
            'exported_rows' => 0,
            'failed_rows'   => 0,
        ]);

        /** @var Exporter $exporter */
        $exporter = (new $this->exporterClass)->withParameters($this->parameters)->withContext($this->context);
        $format   = $exporter->format();

        $storedName   = Str::uuid()->toString().'.'.$format;
        $relativePath = $this->directory.'/'.$storedName;
        $disk         = KinetixDisk::privateName();

        // Write to a local temp file (the writer needs a real path), then put it
        // on the configured disk so exports work on any driver (local, s3, …).
        $tempPath = (string) tempnam(sys_get_temp_dir(), 'kinetix_export_');

        $writer = (new FileWriter($tempPath, $format))->withCellTypes($exporter->cellTypes());
        $writer->writeRow($exporter->headings());

        $exported  = 0;
        $failed    = 0;
        $cancelled = false;

        // A record whose mapping throws is skipped — one bad row must not cost
        // the user the other N thousand. The completion notification reports
        // how many were skipped. A run cancelled from the history stops at the
        // next chunk (returning false ends the chunking).
        $exporter->eachChunk(function ($records) use ($writer, $exporter, &$exported, &$failed, &$cancelled): bool {
            if ($this->runStatus() === ReportRunStatus::Cancelled->value) {
                $cancelled = true;

                return false;
            }

            foreach ($records as $record) {
                try {
                    $writer->writeRow($exporter->mapRecord($record));
                    $exported++;
                } catch (Throwable $e) {
                    $failed++;
                }
            }

            $this->updateRun(['exported_rows' => $exported, 'failed_rows' => $failed]);

            return true;
        });

        if ($cancelled) {
            $writer->close();
            @unlink($tempPath);

            return;
        }

        // Append the totals/summary row when any column declares summarizers.
        $summaryRow = $exporter->summaryRow($exporter->resolveExportQuery());
        if ($summaryRow !== null) {
            $writer->writeRow($summaryRow);
        }

        $writer->close();

        Storage::disk($disk)->putFileAs($this->directory, new File($tempPath), $storedName);
        @unlink($tempPath);

        $downloadName = $exporter->fileName().'.'.$format;

        $this->updateRun([
            'status'        => ReportRunStatus::Completed->value,
            'exported_rows' => $exported,
            'failed_rows'   => $failed,
            'format'        => $format,
            'disk'          => $disk,
            'path'          => $relativePath,
            'file_name'     => $downloadName,
            'completed_at'  => now(),
            'expires_at'    => now()->addDays(ExportRun::retentionDays()),
        ]);

        // Cancelled after its last chunk: the file is nobody's.
        if ($this->runStatus() === ReportRunStatus::Cancelled->value) {
            Storage::disk($disk)->delete($relativePath);

            return;
        }

        // A recorded export is downloaded from its run, for as long as its
        // file is kept; otherwise through a link that expires.
        $url = $this->hasRun()
            ? route('kinetix.export-runs.download', ['run' => $this->runId])
            : route('kinetix.exports.download', [
                'token' => DownloadToken::mint($disk, $relativePath, $downloadName, $this->recipientId),
            ]);

        $this->notify($exporter, $url, $exported, $failed);
    }

    /**
     * Whether a history row tracks this export (the history may have been
     * switched off, or the row pruned, since it was queued).
     */
    protected function hasRun(): bool
    {
        return $this->runStatus() !== null;
    }

    /**
     * The tracking run's status, read fresh: a cancel lands from another
     * request while this job runs.
     */
    protected function runStatus(): ?string
    {
        if ($this->runId === null || ! ExportRun::enabled()) {
            return null;
        }

        $status = DB::table('kinetix_export_runs')->where('id', $this->runId)->value('status');

        return is_string($status) ? $status : null;
    }

    /**
     * Write to the tracking run, unless it was cancelled: a cancel always
     * wins over the worker's own progress.
     *
     * @param array<string, mixed> $attributes
     */
    protected function updateRun(array $attributes): void
    {
        if ($this->runId === null || ! ExportRun::enabled()) {
            return;
        }

        DB::table('kinetix_export_runs')
            ->where('id', $this->runId)
            ->where('status', '!=', ReportRunStatus::Cancelled->value)
            ->update([...$attributes, 'updated_at' => now()]);
    }

    /**
     * The user to notify, or null when the export wasn't dispatched for one.
     */
    protected function resolveRecipient(): ?Model
    {
        if ($this->recipientClass === null || $this->recipientId === null) {
            return null;
        }

        /** @var Model|null $recipient */
        $recipient = $this->recipientClass::find($this->recipientId);

        return $recipient;
    }

    protected function notify(Exporter $exporter, string $url, int $exported, int $failed): void
    {
        $recipient = $this->resolveRecipient();

        if ($recipient === null) {
            return;
        }

        $notification = Notification::make()
            ->type(KinetixNotificationPreferences::EXPORTS)
            ->title($exporter->getCompletedNotificationTitle($exported, $failed))
            ->body($exporter->getCompletedNotificationBody($exported, $failed))
            ->team($this->teamKey)
            ->status($failed > 0 ? 'warning' : 'success')
            ->actions([
                Action::make('download')
                    ->label((string) __('kinetix.download_export'))
                    ->icon('download')
                    ->color('primary')
                    ->button()
                    ->url($url, true),
            ]);

        if (Notification::shouldBroadcast()) {
            $notification->broadcast($recipient);

            return;
        }

        $notification->sendToDatabase($recipient);
    }
}
