<?php

declare(strict_types=1);

use Happones\Kinetix\Support\OwnerTypeColumn;
use Illuminate\Database\Migrations\Migration;

/**
 * Ties the linked identities to the account's model TYPE as well as its key, so a
 * `Client` #1 and a `User` #1 never share them. Existing rows keep a null type
 * and stay with the default user model. Additive and idempotent.
 *
 * An identity is unique per type too: the person who is both a `Client` and a
 * `User` links the same account to each, and signing in finds only the ones of
 * the model that signs in there.
 */
return new class extends Migration
{
    public function up(): void
    {
        OwnerTypeColumn::add('kinetix_connected_accounts', [
            'kinetix_accounts_identity_unique' => ['provider', 'provider_id'],
            'kinetix_accounts_owner_unique'    => ['user_id', 'provider'],
        ]);
    }

    public function down(): void
    {
        OwnerTypeColumn::drop('kinetix_connected_accounts', [
            'kinetix_accounts_identity_unique' => ['provider', 'provider_id'],
            'kinetix_accounts_owner_unique'    => ['user_id', 'provider'],
        ]);
    }
};
