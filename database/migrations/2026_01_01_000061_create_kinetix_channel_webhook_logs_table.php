<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What became of each call a provider made to a line's webhook. Written only
 * while `channels.webhook_log.enabled` is on. The team is the line's.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('kinetix_channel_webhook_logs')) {
            return;
        }

        Schema::create('kinetix_channel_webhook_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('channel_id');
            $table->string('event', 100)->nullable();
            $table->string('outcome', 20);
            $table->unsignedSmallInteger('status_code');
            $table->unsignedInteger('duration_ms')->nullable();
            $table->unsignedInteger('messages')->default(0);
            $table->string('error')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('created_at')->nullable()->index();

            // The feed's order and all its numbers need.
            $table->index(['channel_id', 'created_at', 'status_code', 'duration_ms'], 'kinetix_channel_webhook_logs_feed_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kinetix_channel_webhook_logs');
    }
};
