<?php

declare(strict_types=1);

use Happones\Kinetix\Support\OwnerTypeColumn;
use Illuminate\Database\Migrations\Migration;

/**
 * Ties the read state and closed banners to the account's model TYPE as well as its key, so a
 * `Client` #1 and a `User` #1 never share them. Existing rows keep a null type
 * and stay with the default user model. Additive and idempotent.
 */
return new class extends Migration
{
    public function up(): void
    {
        OwnerTypeColumn::add('kinetix_announcement_views', [
            'kinetix_ann_views_owner_unique' => ['user_id', 'team_id'],
        ]);
        OwnerTypeColumn::add('kinetix_announcement_dismissals', [
            'kinetix_ann_dismissals_owner_unique' => ['user_id', 'announcement_id'],
        ]);
    }

    public function down(): void
    {
        OwnerTypeColumn::drop('kinetix_announcement_views', [
            'kinetix_ann_views_owner_unique' => ['user_id', 'team_id'],
        ]);
        OwnerTypeColumn::drop('kinetix_announcement_dismissals', [
            'kinetix_ann_dismissals_owner_unique' => ['user_id', 'announcement_id'],
        ]);
    }
};
