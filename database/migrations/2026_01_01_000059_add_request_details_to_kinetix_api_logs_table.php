<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What else identifies a logged API request: its id (the one the response
 * carries), its query string and the headers the app chose to keep. NULL:
 * logged before this migration, or that part isn't being stored.
 *
 * Idempotent.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kinetix_api_logs')
            || Schema::hasColumn('kinetix_api_logs', 'request_id')) {
            return;
        }

        Schema::table('kinetix_api_logs', function (Blueprint $table): void {
            $table->string('request_id', 64)->nullable();
            $table->json('query_params')->nullable();
            $table->json('request_headers')->nullable();
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('kinetix_api_logs', 'request_id')) {
            return;
        }

        Schema::table('kinetix_api_logs', function (Blueprint $table): void {
            $table->dropColumn(['request_id', 'query_params', 'request_headers']);
        });
    }
};
