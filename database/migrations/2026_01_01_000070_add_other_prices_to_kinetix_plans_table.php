<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The other Stripe prices that mean a plan: the ones it was sold at before,
 * or sells at in another currency. Subscribers on them keep the plan.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('plans') || Schema::hasColumn('plans', 'other_prices')) {
            return;
        }

        Schema::table('plans', function (Blueprint $table) {
            $table->json('other_prices')->nullable();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('plans') || ! Schema::hasColumn('plans', 'other_prices')) {
            return;
        }

        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn('other_prices');
        });
    }
};
