<?php

declare(strict_types=1);

use Happones\Kinetix\Support\OwnerTypeColumn;
use Illuminate\Database\Migrations\Migration;

/**
 * Ties the closed alerts to the account's model TYPE as well as its key, so a
 * `Client` #1 and a `User` #1 never share them. Existing rows keep a null type
 * and stay with the default user model. Additive and idempotent.
 */
return new class extends Migration
{
    public function up(): void
    {
        OwnerTypeColumn::add('kinetix_dismissals', [
            'kinetix_dismissals_owner_unique' => ['user_id', 'key'],
        ]);
    }

    public function down(): void
    {
        OwnerTypeColumn::drop('kinetix_dismissals', [
            'kinetix_dismissals_owner_unique' => ['user_id', 'key'],
        ]);
    }
};
