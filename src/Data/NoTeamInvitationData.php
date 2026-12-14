<?php

declare(strict_types=1);

namespace Happones\Kinetix\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A pending invitation shown on the no-team page: the team it joins and a
 * signed link to the invitation page, where the signed-in account accepts.
 */
#[TypeScript]
class NoTeamInvitationData extends Data
{
    public function __construct(
        public int|string $id,
        public ?string $team,
        public string $role,
        public string $url,
    ) {}
}
