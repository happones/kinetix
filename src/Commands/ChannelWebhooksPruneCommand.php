<?php

declare(strict_types=1);

namespace Happones\Kinetix\Commands;

use Happones\Kinetix\Channels\ChannelWebhookLog;
use Illuminate\Console\Command;

/**
 * Prune the log of provider calls older than the retention window, deleted
 * lines' included.
 */
class ChannelWebhooksPruneCommand extends Command
{
    protected $signature = 'kinetix:channel-webhooks:prune {--days= : Override kinetix.channels.webhook_log.retention_days}';

    protected $description = 'Prune the log of provider calls to Kinetix channel webhooks older than the retention window';

    public function handle(): int
    {
        $days = (int) ($this->option('days') ?? config('kinetix.channels.webhook_log.retention_days', 14));

        $deleted = (int) ChannelWebhookLog::query()
            ->where('created_at', '<', now()->subDays($days))
            ->delete();

        $this->info("Pruned {$deleted} channel webhook log".($deleted === 1 ? '' : 's')." older than {$days} days.");

        return self::SUCCESS;
    }
}
