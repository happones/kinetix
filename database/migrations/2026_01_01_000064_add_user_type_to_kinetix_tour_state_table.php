<?php

declare(strict_types=1);

use Happones\Kinetix\Support\OwnerTypeColumn;
use Illuminate\Database\Migrations\Migration;

/**
 * Ties the seen tours to the account's model TYPE as well as its key, so a
 * `Client` #1 and a `User` #1 never share them. Existing rows keep a null type
 * and stay with the default user model. Additive and idempotent.
 */
return new class extends Migration
{
    public function up(): void
    {
        OwnerTypeColumn::add('kinetix_tour_state', [
            'kinetix_tour_state_owner_unique' => ['user_id', 'tour_id'],
        ]);
    }

    public function down(): void
    {
        OwnerTypeColumn::drop('kinetix_tour_state', [
            'kinetix_tour_state_owner_unique' => ['user_id', 'tour_id'],
        ]);
    }
};
