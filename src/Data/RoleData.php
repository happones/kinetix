<?php

declare(strict_types=1);

namespace Happones\Kinetix\Data;

use Happones\Kinetix\Permissions\RoleLabels;
use Happones\Kinetix\Permissions\SuperAdmin;
use Spatie\LaravelData\Data;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class RoleData extends Data
{
    /**
     * @param array<int, string> $permissions
     */
    public function __construct(
        public int|string|null $id,
        public string $name,
        public array $permissions,
        public ?int $usersCount = null,
        /** With spatie teams active: a team-NULL role visible in every team. */
        public bool $isGlobal = false,
        /**
         * The super-admin role: it holds no permission rows yet passes every
         * check, so a UI listing its permissions would show it as having none.
         */
        public bool $isSuperAdmin = false,
        /**
         * The name people read: the host's `permissions.role_label`, else the
         * translated preset (admin, editor, viewer), else null and the UI
         * makes the name readable itself.
         */
        public ?string $label = null,
    ) {}

    /**
     * @param Role $role
     */
    public static function fromModel($role): self
    {
        $usersCount = $role->getAttribute('users_count');

        $teamsKey = (string) (config('permission.column_names.team_foreign_key') ?? 'team_id');
        $isGlobal = (bool) config('permission.teams', false)
            && $role->getAttribute($teamsKey) === null;

        return new self(
            $role->getKey(),
            $role->name,
            $role->permissions->pluck('name')->values()->all(),
            $usersCount !== null ? (int) $usersCount : null,
            $isGlobal,
            $role->name === SuperAdmin::role(),
            RoleLabels::label($role->name, self::currentTeamId()),
        );
    }

    /** The permissions team the request runs in, or null outside one. */
    protected static function currentTeamId(): int|string|null
    {
        $teamId = app(PermissionRegistrar::class)->getPermissionsTeamId();

        return is_int($teamId) || is_string($teamId) ? $teamId : null;
    }
}
