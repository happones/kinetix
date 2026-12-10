<?php

declare(strict_types=1);

use Happones\Kinetix\Support\HostKeys;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kinetix_export_runs', function (Blueprint $table) {
            $table->id();
            HostKeys::team($table)->nullable();
            $table->string('exporter_class');
            $table->string('status')->default('pending')->index();
            $table->string('format')->nullable();
            $table->unsignedBigInteger('exported_rows')->default(0);
            $table->unsignedBigInteger('failed_rows')->default(0);
            $table->json('parameters')->nullable();
            $table->json('context')->nullable();
            $table->string('disk')->nullable();
            $table->string('path')->nullable();
            $table->string('file_name')->nullable();
            $table->string('error_message')->nullable();
            HostKeys::user($table, 'launched_by_id')->nullable()->index();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            // Each member's own list (the default view), then the whole
            // team's (viewAnyKinetixExportRuns), both newest first.
            $table->index(['team_id', 'launched_by_id', 'created_at']);
            $table->index(['team_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kinetix_export_runs');
    }
};
