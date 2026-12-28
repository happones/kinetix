<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Joins the attempts of one webhook delivery (`delivery_id`, the same through
 * its retries) and keeps how long the endpoint took to answer. NULL: logged
 * before this migration.
 *
 * The index answers "is there a later attempt of this delivery?".
 *
 * Idempotent.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kinetix_webhook_logs')
            || Schema::hasColumn('kinetix_webhook_logs', 'delivery_id')) {
            return;
        }

        Schema::table('kinetix_webhook_logs', function (Blueprint $table): void {
            $table->string('delivery_id', 64)->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->index(['delivery_id', 'id'], 'kinetix_webhook_logs_delivery_index');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('kinetix_webhook_logs', 'delivery_id')) {
            return;
        }

        Schema::table('kinetix_webhook_logs', function (Blueprint $table): void {
            $table->dropIndex('kinetix_webhook_logs_delivery_index');
        });

        Schema::table('kinetix_webhook_logs', function (Blueprint $table): void {
            $table->dropColumn(['delivery_id', 'duration_ms']);
        });
    }
};
