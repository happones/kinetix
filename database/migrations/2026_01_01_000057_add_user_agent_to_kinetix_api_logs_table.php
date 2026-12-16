<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The client each logged API request came from (an SDK, a CLI and its
 * version, an automation tool). NULL: logged before this migration, sent
 * without the header, or `api_logs.log_user_agent` is off.
 *
 * Idempotent.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kinetix_api_logs')
            || Schema::hasColumn('kinetix_api_logs', 'user_agent')) {
            return;
        }

        Schema::table('kinetix_api_logs', function (Blueprint $table): void {
            $table->string('user_agent', 512)->nullable()->after('ip');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('kinetix_api_logs', 'user_agent')) {
            return;
        }

        Schema::table('kinetix_api_logs', function (Blueprint $table): void {
            $table->dropColumn('user_agent');
        });
    }
};
