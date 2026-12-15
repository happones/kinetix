import type { KinetixPermissionFeature, KinetixRole } from '@/types/kinetix';

/** A new-role draft started from another role, and what it had to leave out. */
export interface KinetixRoleCopy {
    /** No id: saving it creates a role in the current team. */
    role: KinetixRole;
    /** Permissions of the source the viewer may not grant, so not copied. */
    omitted: number;
}

/**
 * Start a new role from `source`: its permissions the viewer may grant (the
 * catalog's `grantable` flag, which mirrors what saving accepts) and a name no
 * visible role has. `nameFor(n)` builds the candidate names: `n` is 1 for the
 * first ("Supervisor (copy)"), then 2, 3… while one is taken.
 *
 * A permission no longer in the catalog is dropped without counting: saving
 * would refuse it, and there is nothing on screen to point at.
 */
export function copyRole(
    source: KinetixRole,
    features: KinetixPermissionFeature[],
    roles: KinetixRole[],
    nameFor: (n: number) => string,
): KinetixRoleCopy {
    const grantable = new Map<string, boolean>();

    for (const feature of features) {
        for (const ability of feature.abilities) {
            grantable.set(ability.permission, ability.grantable !== false);
        }
    }

    const permissions: string[] = [];
    let omitted = 0;

    for (const permission of source.permissions) {
        const allowed = grantable.get(permission);

        if (allowed === true) {
            permissions.push(permission);
        } else if (allowed === false) {
            omitted++;
        }
    }

    const taken = new Set(roles.map((role) => role.name.toLowerCase()));
    let n = 1;

    while (taken.has(nameFor(n).toLowerCase())) {
        n++;
    }

    return { role: { id: null, name: nameFor(n), permissions }, omitted };
}
