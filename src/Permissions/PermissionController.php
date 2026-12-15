<?php

declare(strict_types=1);

namespace Happones\Kinetix\Permissions;

use Happones\Kinetix\Data\PermissionFeatureData;
use Happones\Kinetix\Data\RoleData;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Role & permission management endpoints, gated by the `roles.manage` ability
 * (or the super-admin bypass). All role ids are resolved by route-parameter name
 * so the optional `{current_team}` team prefix can't shift positional arguments.
 *
 * Guardrails against a role-manager escalating past their own level (all
 * bypassed for a super-admin, whose Gate::before wins everything):
 *   1. Submitted permissions are allowlisted against the registry.
 *   2. A manager can only grant permissions they themselves hold, and only a
 *      super-admin can add or remove a platform-level ability (one that
 *      crosses the tenant boundary, e.g. `users.impersonate`).
 *   3. Protected roles (default: the super-admin role) can't be modified, and a
 *      change that would revoke the actor's own `roles.manage` is rolled back.
 *   4. Every query is scoped to the configured guard, and — with spatie teams
 *      active — to the current team plus GLOBAL (team-NULL) roles. Another
 *      team's roles are invisible (404, never 403), and global roles can only
 *      be modified by a super-admin: they apply to every team, so a per-team
 *      manager editing one would leak privileges across tenants.
 *   5. Creating (or renaming to) a name that already exists in scope is a
 *      validation error — never a silent overwrite of that role's permissions.
 */
class PermissionController
{
    public function __construct(protected PermissionRegistry $registry) {}

    /**
     * @return class-string<Role>
     */
    protected function roleModel(): string
    {
        return config('permission.models.role', Role::class);
    }

    protected function guard(): string
    {
        return (string) config('kinetix.permissions.guard', 'web');
    }

    /**
     * The permission catalog (features + abilities) for the management UI.
     *
     * Each ability says whether this viewer may grant it ({@see grantable()}),
     * so a role duplicated from one they can't fully grant (a global role,
     * say) starts without what saving it would refuse.
     */
    public function features(): JsonResponse
    {
        Gate::authorize('roles.manage');

        $grantable = $this->grantable(request()->user());

        $features = array_map(
            static fn (Feature $feature): PermissionFeatureData => PermissionFeatureData::fromFeature($feature, $grantable),
            array_values($this->registry->features()),
        );

        return response()->json($features);
    }

    public function roles(): JsonResponse
    {
        Gate::authorize('roles.manage');

        $roles = $this->visibleRoles()
            ->when($this->hidesProtectedRoles(request()->user()), fn (Builder $query) => $query->whereNotIn('name', $this->protectedRoles()))
            ->with('permissions')
            ->withCount(['users' => fn (Builder $query) => $this->scopeMembersToTeam($query)])
            ->get()
            ->map(static fn ($role): RoleData => RoleData::fromModel($role))
            ->values();

        return response()->json($roles);
    }

    /**
     * Inside a team, the protected roles (the super-admin) belong to the
     * platform: nobody can assign or edit them there, and listing one would
     * tell every team how many people run the platform. A super-admin still
     * sees them.
     */
    protected function hidesProtectedRoles(mixed $user): bool
    {
        return $this->teamsActive()
            && app(PermissionRegistrar::class)->getPermissionsTeamId() !== null
            && ! SuperAdmin::check($user);
    }

    /**
     * Constrain a role→users pivot query to the current team's assignments
     * (plus teamless ones). Spatie's `Role::users()` relation is team-blind,
     * so without this a GLOBAL role's count would span every tenant. The
     * in-use check before a delete reads it: a delete would strip the
     * teamless holders too.
     */
    protected function scopeAssignmentsToTeam(Builder $query): Builder
    {
        return $this->constrainAssignments($query, withTeamless: true);
    }

    /**
     * The assignments that make someone a member holding the role here: the
     * current team's only. A teamless assignment grants nothing inside a team
     * (spatie reads the team's own rows), so platform staff holding a global
     * role are not counted in every team. Outside any team the teamless ones
     * are the ones that count.
     */
    protected function scopeMembersToTeam(Builder $query): Builder
    {
        return $this->constrainAssignments($query, withTeamless: false);
    }

    protected function constrainAssignments(Builder $query, bool $withTeamless): Builder
    {
        if (! $this->teamsActive()) {
            return $query;
        }

        $pivot    = (string) config('permission.table_names.model_has_roles', 'model_has_roles');
        $teamsKey = $this->teamsKey();
        $teamId   = app(PermissionRegistrar::class)->getPermissionsTeamId();

        return $query->where(function (Builder $inner) use ($pivot, $teamsKey, $teamId, $withTeamless): void {
            if ($teamId === null || $withTeamless) {
                $inner->whereNull("{$pivot}.{$teamsKey}");
            }

            if ($teamId !== null) {
                $inner->orWhere("{$pivot}.{$teamsKey}", $teamId);
            }
        });
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('roles.manage');

        $request->validate($this->rules());

        $name = (string) $request->input('name');
        $this->assertNotProtected($name);
        $this->assertNameAvailable($name);

        $permissions = $request->input('permissions', []);
        $this->assertCanGrant($request->user(), $permissions);

        // A GLOBAL (team-NULL) role applies to every team, so only a
        // super-admin may create one — mirroring assertModifiable().
        $isGlobal = $request->boolean('global');

        if ($isGlobal && ! SuperAdmin::check($request->user())) {
            abort(403, 'Only a super-admin can create a global role.');
        }

        // create() (not findOrCreate) — an existing role, including a GLOBAL
        // one visible in every team, must never be silently re-synced through
        // the create endpoint. With spatie teams on, the current team id is
        // stamped automatically, so UI-created roles are team-scoped unless
        // `global` was requested (then the create runs with a NULL team id).
        $role = $this->withTeamId(
            $isGlobal ? null : $this->currentTeamId(),
            function () use ($name, $permissions): Role {
                $role = $this->roleModel()::create(['name' => $name, 'guard_name' => $this->guard()]);

                // spatie types create() as RoleContract|Role; the configured
                // model must be an Eloquent Role for everything downstream.
                if (! $role instanceof Role) {
                    throw new \RuntimeException('The configured role model must extend '.Role::class);
                }

                $role->syncPermissions($permissions);

                return $role;
            },
        );

        return response()->json(RoleData::fromModel($role->load('permissions')), 201);
    }

    /**
     * Run a callback with spatie's team id pinned (and restored after), so a
     * super-admin can create a GLOBAL role from inside a team context.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn $callback
     * @return TReturn
     */
    protected function withTeamId(int|string|null $teamId, callable $callback): mixed
    {
        return PermissionTeam::run($teamId, $callback);
    }

    protected function currentTeamId(): int|string|null
    {
        return $this->teamsActive()
            ? app(PermissionRegistrar::class)->getPermissionsTeamId()
            : null;
    }

    public function update(Request $request): JsonResponse
    {
        Gate::authorize('roles.manage');

        $request->validate($this->rules(partial: true));

        $role = $this->resolveRole($request);
        $this->assertNotProtected($role->name);
        $this->assertModifiable($role, $request->user());

        if ($request->has('permissions')) {
            // Guard the DELTA, not just what's being granted: a manager may
            // only ADD or REMOVE abilities they themselves hold — otherwise
            // `roles.manage` plus one permission would let them strip
            // abilities they can't grant from a more privileged role.
            $submitted = array_map(strval(...), (array) $request->input('permissions', []));
            $current   = $role->permissions->pluck('name')->all();
            $delta     = array_merge(
                array_diff($submitted, $current),
                array_diff($current, $submitted),
            );

            $this->assertCanGrant($request->user(), array_values($delta));
        }

        // The mutation runs inside a transaction that is rolled back if it would
        // strip the actor's own `roles.manage` (self-lockout guard).
        DB::transaction(function () use ($request, $role): void {
            if ($request->filled('name') && $request->input('name') !== $role->name) {
                $this->assertNotProtected((string) $request->input('name'));
                $this->assertNameAvailable((string) $request->input('name'));
                $role->name = (string) $request->input('name');
                $role->save();
            }

            if ($request->has('permissions')) {
                $role->syncPermissions($request->input('permissions', []));
            }

            $this->assertActorRetainsManage($request->user());
        });

        return response()->json(RoleData::fromModel($role->load('permissions')));
    }

    public function destroy(Request $request): JsonResponse
    {
        Gate::authorize('roles.manage');

        $role = $this->resolveRole($request);
        $this->assertNotProtected($role->name);
        $this->assertModifiable($role, $request->user());
        $this->assertNotInUse($role);

        DB::transaction(function () use ($role, $request): void {
            $role->delete();
            $this->assertActorRetainsManage($request->user());
        });

        return response()->json(['status' => 'success']);
    }

    /**
     * Deleting a role that still has members would silently strip their
     * permissions (the pivot rows cascade away) — reject it instead. The
     * count uses the same team scope as `usersCount`, so a global role in
     * use only by OTHER teams can still be removed by a super-admin.
     */
    protected function assertNotInUse(Role $role): void
    {
        $count = $this->scopeAssignmentsToTeam($role->users()->getQuery())->count();

        if ($count > 0) {
            throw ValidationException::withMessages([
                'role' => [(string) __('kinetix.permissions_role_in_use', [
                    'role'  => RoleLabels::label($role->name, app(PermissionRegistrar::class)->getPermissionsTeamId()) ?? $role->name,
                    'count' => $count,
                ])],
            ]);
        }
    }

    // -------------------------------------------------------------------
    // Scoping (guard + teams)
    // -------------------------------------------------------------------

    /**
     * Roles visible in the current context: the configured guard only, and —
     * when spatie team scoping is active — the current team's roles plus
     * global (team-NULL) ones. Other teams' roles never leave this query.
     *
     * @return Builder<Role>
     */
    protected function visibleRoles(): Builder
    {
        $query = $this->roleModel()::query()->where('guard_name', $this->guard());

        if (! $this->teamsActive()) {
            return $query;
        }

        $teamsKey = $this->teamsKey();
        $teamId   = app(PermissionRegistrar::class)->getPermissionsTeamId();

        return $query->where(function (Builder $inner) use ($teamsKey, $teamId): void {
            $inner->whereNull($teamsKey)->orWhere($teamsKey, $teamId);
        });
    }

    /**
     * Resolve the route's role id through the visible scope — an id belonging
     * to another team 404s exactly like a non-existent one (no leak).
     */
    protected function resolveRole(Request $request): Role
    {
        /** @var Role */
        return $this->visibleRoles()->findOrFail($request->route('role'));
    }

    /**
     * With teams active, a GLOBAL (team-NULL) role applies to every team —
     * only a super-admin may modify or delete it from within a team context.
     */
    protected function assertModifiable(Role $role, mixed $user): void
    {
        if (! $this->teamsActive()) {
            return;
        }

        if ($role->getAttribute($this->teamsKey()) === null && ! SuperAdmin::check($user)) {
            abort(403, "The '{$role->name}' role is global (all teams); only a super-admin can modify it.");
        }
    }

    /**
     * Reject a name that already resolves within the visible scope (same
     * guard, same team or global) as a validation error — creating or renaming
     * must never silently take over an existing role.
     */
    protected function assertNameAvailable(string $name): void
    {
        if ($this->visibleRoles()->where('name', $name)->exists()) {
            throw ValidationException::withMessages([
                'name' => ["A role named '{$name}' already exists."],
            ]);
        }
    }

    protected function teamsActive(): bool
    {
        return PermissionTeam::active();
    }

    protected function teamsKey(): string
    {
        return (string) (config('permission.column_names.team_foreign_key') ?? 'team_id');
    }

    // -------------------------------------------------------------------
    // Validation + escalation guardrails
    // -------------------------------------------------------------------

    /**
     * Validation rules; `partial` makes name/permissions optional for updates.
     * Permissions are allowlisted against the registry so an arbitrary key can
     * never reach `syncPermissions()`.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function rules(bool $partial = false): array
    {
        $name = $partial ? ['sometimes', 'required', 'string', 'max:255'] : ['required', 'string', 'max:255'];

        return [
            'name'          => $name,
            'permissions'   => $partial ? ['sometimes', 'array'] : ['array'],
            'permissions.*' => ['string', Rule::in($this->registry->allPermissions())],
            // Super-admin only: create the role as GLOBAL (team-NULL).
            'global' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Role names that cannot be created, renamed to, edited or deleted through
     * this UI. Defaults to the super-admin role.
     *
     * @return array<int, string>
     */
    protected function protectedRoles(): array
    {
        return SuperAdmin::protectedRoles();
    }

    protected function assertNotProtected(string $roleName): void
    {
        if (in_array($roleName, $this->protectedRoles(), true)) {
            abort(403, "The '{$roleName}' role is protected and cannot be modified from here.");
        }
    }

    /**
     * Whether `$user` may put a permission on a role: anything for a
     * super-admin, never a platform-level ability otherwise, else what the
     * Gate grants them ({@see assertCanGrant()} explains why).
     *
     * @return \Closure(string): bool
     */
    protected function grantable(mixed $user): \Closure
    {
        if ($user === null || SuperAdmin::check($user)) {
            return static fn (string $permission): bool => true;
        }

        $gate = Gate::forUser($user);

        return fn (string $permission): bool => ! $this->registry->isPlatform($permission) && $gate->allows($permission);
    }

    /**
     * A manager may only grant permissions they themselves hold; a super-admin
     * (Gate::before bypass) may grant anything.
     *
     * "Hold" is evaluated through the **Gate**, not by reading Spatie's stored
     * rows — because all enforcement flows through the Gate. A permission counts
     * as held when the Gate grants it, whether that comes from a stored
     * role/permission OR from a `Gate::before` bypass (e.g. a team **owner** whose
     * rights are granted dynamically by the host app via `$user->ownsTeam(...)`).
     * Reading `getAllPermissions()` alone would 403 such an owner, since their
     * permissions never exist as `model_has_permissions`/`role_has_permissions`
     * rows.
     *
     * A **platform-level** ability ({@see Feature::platform()}, e.g.
     * `users.impersonate`) is the exception: only a super-admin may add it to
     * or remove it from a role, whatever the Gate says. It crosses the tenant
     * boundary, so "holding" it inside one team — through a stored row, or an
     * app `Gate::define` granting it to owners — must not let a manager hand
     * it to someone else, mirroring the super-admin-only rule for global roles.
     *
     * @param array<int, string> $permissions
     */
    protected function assertCanGrant(mixed $user, array $permissions): void
    {
        if ($permissions === [] || $user === null || SuperAdmin::check($user)) {
            return;
        }

        $platform = array_values(array_filter(
            $permissions,
            fn (string $permission): bool => $this->registry->isPlatform($permission),
        ));

        if ($platform !== []) {
            abort(403, (string) __('kinetix.permissions_platform_super_admin_only', ['permissions' => implode(', ', $platform)]));
        }

        $grantable = $this->grantable($user);

        $disallowed = array_values(array_filter(
            $permissions,
            static fn (string $permission): bool => ! $grantable($permission),
        ));

        if ($disallowed !== []) {
            abort(403, (string) __('kinetix.permissions_cannot_grant_unheld', ['permissions' => implode(', ', $disallowed)]));
        }
    }

    /**
     * Abort (rolling back the surrounding transaction) if the just-applied change
     * would leave the actor without `roles.manage`. A super-admin keeps access
     * via the Gate::before bypass, so they can never lock themselves out.
     */
    protected function assertActorRetainsManage(mixed $user): void
    {
        if ($user === null) {
            return;
        }

        if (class_exists(PermissionRegistrar::class)) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }

        if (method_exists($user, 'unsetRelation')) {
            $user->unsetRelation('roles');
            $user->unsetRelation('permissions');
        }

        if (Gate::forUser($user)->denies('roles.manage')) {
            abort(403, (string) __('kinetix.permissions_would_revoke_own_access'));
        }
    }
}
