<script setup lang="ts">
import { Check, Globe, Plus, ShieldCheck } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { useKinetixCan } from '@/composables/useKinetixCan';
import { roleTitle } from '@/composables/useKinetixMembers';
import { useKinetixRoleEditor } from '@/composables/useKinetixRoleEditor';
import { buttonVariants } from '@/composables/useKinetixShadcnVariants';
import type { KinetixPermissionFeature, KinetixRole } from '@/types/kinetix';
import { cn } from './primitives/cn';
import KinetixBadge from './primitives/KinetixBadge.vue';
import KinetixTooltip from './primitives/KinetixTooltip.vue';
import KinetixRoleCardActions from './Roles/KinetixRoleCardActions.vue';
import KinetixRoleDeleteDialog from './Roles/KinetixRoleDeleteDialog.vue';
import KinetixRoleEditorModal from './Roles/KinetixRoleEditorModal.vue';

/**
 * At-a-glance roles & permissions overview: role cards (member counts + the
 * modules each role can touch) and a READ-ONLY permission matrix — one row per
 * module, one column per role — so admins can audit who has access to what
 * WITHOUT opening each role. Cells show a check (every ability granted), a
 * `granted/total` badge (partial) or an em-dash (none). Sticky header row and
 * module column keep context while scrolling large catalogs.
 *
 * Editing reuses the same role editor modal as `KinetixRoleMatrix`: the
 * Create button, a card's pencil, or a role's column header open it. Same
 * endpoints, gating and team rules as the other role UIs — gate it behind
 * `roles.manage` where you mount it:
 *
 *     <KinetixCan permission="roles.manage">
 *         <KinetixRolesOverview />
 *     </KinetixCan>
 */

const props = withDefaults(
    defineProps<{
        /**
         * Offer "Duplicate" on every role card, global roles included: it
         * opens a new role with the source's permissions. `false` hides it.
         */
        duplicable?: boolean;
    }>(),
    { duplicable: true },
);

const { t } = useI18n();
const {
    features,
    roles,
    loading,
    saving,
    deleting,
    saveRole,
    removeRole,
    duplicate,
} = useKinetixRoleEditor();
const { isSuperAdmin } = useKinetixCan();

// Global (team-NULL) roles apply to every team — the server only lets a
// super-admin modify them, so mirror that in the UI.
// The super-admin role is protected server-side (never edited or deleted from
// the UI), so it offers neither.
const canModify = (role: KinetixRole): boolean =>
    !role.isSuperAdmin && (!role.isGlobal || isSuperAdmin.value);

/** How many granted-module lines a role card lists before collapsing to +N. */
const CARD_FEATURE_LINES = 4;

// role key → Set of its permissions, so every matrix cell / card line is O(1).
const permissionSets = computed<Map<string | number, Set<string>>>(() => {
    const map = new Map<string | number, Set<string>>();

    for (const role of roles.value) {
        map.set(roleKey(role), new Set(role.permissions));
    }

    return map;
});

function roleKey(role: KinetixRole): string | number {
    return role.id ?? role.name;
}

interface MatrixCell {
    granted: number;
    total: number;
    state: 'full' | 'partial' | 'none';
}

function cellFor(
    feature: KinetixPermissionFeature,
    role: KinetixRole,
): MatrixCell {
    const permissions = permissionSets.value.get(roleKey(role));
    const total = feature.abilities.length;

    // Holds no permission rows yet passes every check: it showed "—" everywhere.
    if (role.isSuperAdmin) {
        return { granted: total, total, state: 'full' };
    }

    let granted = 0;

    for (const ability of feature.abilities) {
        if (permissions?.has(ability.permission)) {
            granted++;
        }
    }

    return {
        granted,
        total,
        state: granted === 0 ? 'none' : granted === total ? 'full' : 'partial',
    };
}

/** The whole matrix precomputed per render: one row per module, one cell per role. */
const matrixRows = computed(() =>
    features.value.map((feature) => ({
        feature,
        cells: roles.value.map((role) => cellFor(feature, role)),
    })),
);

// --- Grouped sections (Feature::group('HR')) ---------------------------------

const groupedMatrixRows = computed(() => {
    const map = new Map<string | null, typeof matrixRows.value>();

    for (const row of matrixRows.value) {
        const key = row.feature.group ?? null;
        map.set(key, [...(map.get(key) ?? []), row]);
    }

    // Named groups first (declaration order), ungrouped last.
    return [...map.entries()]
        .sort(([a], [b]) => Number(a === null) - Number(b === null))
        .map(([group, rows]) => ({ group, rows }));
});

const hasGroups = computed(() =>
    features.value.some((feature) => feature.group),
);

/** Labels of the modules a role has at least one ability on. */
function grantedFeatureLabels(role: KinetixRole): string[] {
    if (role.isSuperAdmin) {
        return [t('kinetix.role_all_modules')];
    }

    const permissions = permissionSets.value.get(roleKey(role));

    return features.value
        .filter((feature) =>
            feature.abilities.some((ability) =>
                permissions?.has(ability.permission),
            ),
        )
        .map((feature) => feature.label);
}

// --- Editor modal (shared with KinetixRoleMatrix) ---------------------------

const formOpen = ref(false);
const editing = ref<KinetixRole | null>(null);
// How many of a duplicated role's permissions the viewer can't grant.
const omitted = ref(0);

// The super-admin role holds no permission rows: a copy would start empty.
const canDuplicate = (role: KinetixRole): boolean =>
    props.duplicable && !role.isSuperAdmin;

function openCreate(): void {
    editing.value = null;
    omitted.value = 0;
    formOpen.value = true;
}

function openEdit(role: KinetixRole): void {
    editing.value = role;
    omitted.value = 0;
    formOpen.value = true;
}

function openDuplicate(role: KinetixRole): void {
    const copy = duplicate(role);

    editing.value = copy.role;
    omitted.value = copy.omitted;
    formOpen.value = true;
}

async function onSave(role: KinetixRole): Promise<void> {
    if (await saveRole(role)) {
        formOpen.value = false;
    }
}

// --- Delete confirmation ---------------------------------------------------

const deleteTarget = ref<KinetixRole | null>(null);

async function confirmDelete(): Promise<void> {
    if (!deleteTarget.value) {
        return;
    }

    if (await removeRole(deleteTarget.value)) {
        deleteTarget.value = null;
    }
}
</script>

<template>
    <div class="space-y-4">
        <div class="gap-3 flex items-center justify-between">
            <h3 class="text-base font-semibold text-foreground">
                {{ t('kinetix.roles_title') }}
            </h3>
            <button
                type="button"
                :class="cn(buttonVariants({ size: 'sm' }), 'gap-1.5')"
                @click="openCreate"
            >
                <Plus class="size-4" />
                {{ t('kinetix.create_role') }}
            </button>
        </div>

        <!-- Loading skeleton -->
        <div
            v-if="loading"
            class="gap-3 sm:grid-cols-2 xl:grid-cols-3 grid grid-cols-1"
        >
            <div
                v-for="i in 3"
                :key="i"
                class="h-32 animate-pulse rounded-xl bg-muted"
            ></div>
        </div>

        <p v-else-if="roles.length === 0" class="text-sm text-muted-foreground">
            {{ t('kinetix.no_roles') }}
        </p>

        <template v-else>
            <!-- Role cards: what each role can touch, at a glance -->
            <div class="gap-3 sm:grid-cols-2 xl:grid-cols-3 grid grid-cols-1">
                <div
                    v-for="role in roles"
                    :key="String(roleKey(role))"
                    class="gap-2 rounded-xl p-4 flex flex-col border border-border bg-card"
                >
                    <!-- The name gets the whole line: sharing it with the badges, it
                         was cut to its first letter in a three-column grid. -->
                    <div class="gap-2 flex items-start">
                        <span
                            class="size-8 rounded-lg inline-flex shrink-0 items-center justify-center bg-primary/10"
                        >
                            <ShieldCheck class="size-4 text-primary" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <p
                                class="font-semibold leading-8 break-words text-foreground"
                            >
                                {{ roleTitle(role) }}
                            </p>
                            <div
                                v-if="
                                    role.isGlobal ||
                                    (role.usersCount !== null &&
                                        role.usersCount !== undefined)
                                "
                                class="gap-1.5 flex flex-wrap items-center"
                            >
                                <KinetixBadge
                                    v-if="role.isGlobal"
                                    size="sm"
                                    class="gap-1"
                                    :title="t('kinetix.role_global_hint')"
                                >
                                    <Globe class="size-3" />
                                    {{ t('kinetix.role_global') }}
                                </KinetixBadge>
                                <KinetixBadge
                                    v-if="
                                        role.usersCount !== null &&
                                        role.usersCount !== undefined
                                    "
                                    size="sm"
                                >
                                    {{
                                        t(
                                            'kinetix.role_members',
                                            { count: role.usersCount },
                                            role.usersCount ?? 0,
                                        )
                                    }}
                                </KinetixBadge>
                            </div>
                        </div>
                    </div>

                    <ul class="space-y-1">
                        <li
                            v-for="label in grantedFeatureLabels(role).slice(
                                0,
                                CARD_FEATURE_LINES,
                            )"
                            :key="label"
                            class="gap-1.5 text-xs flex items-center text-muted-foreground"
                        >
                            <span
                                class="size-1 shrink-0 rounded-full bg-muted-foreground"
                            ></span>
                            {{ label }}
                        </li>
                        <li
                            v-if="
                                grantedFeatureLabels(role).length >
                                CARD_FEATURE_LINES
                            "
                            class="text-xs text-muted-foreground"
                        >
                            {{
                                t('kinetix.role_more_features', {
                                    count:
                                        grantedFeatureLabels(role).length -
                                        CARD_FEATURE_LINES,
                                })
                            }}
                        </li>
                    </ul>

                    <KinetixRoleCardActions
                        :role-name="roleTitle(role)"
                        :modifiable="canModify(role)"
                        :duplicable="canDuplicate(role)"
                        @duplicate="openDuplicate(role)"
                        @edit="openEdit(role)"
                        @delete="deleteTarget = role"
                    />
                </div>
            </div>

            <!-- Read-only permission matrix: modules × roles -->
            <div class="rounded-xl border border-border bg-card">
                <h4
                    class="px-4 py-3 text-sm font-semibold border-b border-border text-foreground"
                >
                    {{ t('kinetix.permission_matrix') }}
                </h4>
                <div class="max-h-[60vh] overflow-auto">
                    <table class="text-sm w-full">
                        <thead>
                            <tr>
                                <th
                                    class="px-4 py-2.5 text-xs font-medium top-0 left-0 sticky z-30 border-b border-border bg-card text-left text-muted-foreground"
                                >
                                    {{ t('kinetix.role_matrix_module') }}
                                </th>
                                <th
                                    v-for="role in roles"
                                    :key="String(roleKey(role))"
                                    class="p-0 top-0 sticky z-20 border-b border-border bg-card"
                                >
                                    <KinetixTooltip
                                        v-if="canModify(role)"
                                        :text="t('kinetix.edit')"
                                    >
                                        <button
                                            type="button"
                                            class="px-3 py-2.5 text-xs font-medium w-full text-center whitespace-nowrap text-muted-foreground transition-colors hover:text-foreground"
                                            @click="openEdit(role)"
                                        >
                                            {{ roleTitle(role) }}
                                        </button>
                                    </KinetixTooltip>
                                    <!-- Not editable: plain text, focusable to read why. -->
                                    <KinetixTooltip
                                        v-else
                                        :text="
                                            role.isGlobal
                                                ? t('kinetix.role_global_hint')
                                                : null
                                        "
                                    >
                                        <span
                                            class="px-3 py-2.5 text-xs font-medium block text-center whitespace-nowrap text-muted-foreground outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:ring-inset"
                                            :tabindex="
                                                role.isGlobal ? 0 : undefined
                                            "
                                        >
                                            {{ roleTitle(role) }}
                                        </span>
                                    </KinetixTooltip>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <template
                                v-for="section in groupedMatrixRows"
                                :key="section.group ?? '__ungrouped'"
                            >
                                <tr v-if="hasGroups && section.group">
                                    <td
                                        :colspan="roles.length + 1"
                                        class="px-4 py-1.5 text-xs font-semibold tracking-wide border-b border-border bg-muted/50 text-muted-foreground uppercase"
                                    >
                                        {{ section.group }}
                                    </td>
                                </tr>
                                <tr
                                    v-for="row in section.rows"
                                    :key="row.feature.name"
                                    class="group border-b border-border last:border-0"
                                >
                                    <td
                                        class="px-4 py-2.5 font-medium left-0 sticky z-10 bg-card text-foreground group-hover:bg-muted"
                                    >
                                        {{ row.feature.label }}
                                    </td>
                                    <td
                                        v-for="(cell, index) in row.cells"
                                        :key="String(roleKey(roles[index]))"
                                        class="px-3 py-2.5 text-center group-hover:bg-muted/50"
                                    >
                                        <span
                                            v-if="cell.state === 'full'"
                                            class="size-5 rounded inline-flex items-center justify-center bg-primary/10 text-primary"
                                            :title="
                                                t('kinetix.role_matrix_full')
                                            "
                                        >
                                            <Check class="size-3.5" />
                                        </span>
                                        <span
                                            v-else-if="cell.state === 'partial'"
                                            class="px-1.5 py-0.5 font-medium rounded bg-secondary text-[11px] text-secondary-foreground"
                                            :title="
                                                t(
                                                    'kinetix.role_matrix_partial',
                                                    {
                                                        granted: cell.granted,
                                                        total: cell.total,
                                                    },
                                                )
                                            "
                                        >
                                            {{ cell.granted }}/{{ cell.total }}
                                        </span>
                                        <span
                                            v-else
                                            class="text-muted-foreground/40"
                                            :title="
                                                t('kinetix.role_matrix_none')
                                            "
                                            >—</span
                                        >
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
        </template>

        <!-- Shared editor modal (sticky header + module column) -->
        <KinetixRoleEditorModal
            v-model:open="formOpen"
            :role="editing"
            :features="features"
            :saving="saving"
            :can-create-global="isSuperAdmin"
            :omitted="omitted"
            @save="onSave"
        />

        <!-- Delete confirmation -->
        <KinetixRoleDeleteDialog
            :open="deleteTarget !== null"
            :deleting="deleting"
            :role="deleteTarget"
            @update:open="(v: boolean) => !v && (deleteTarget = null)"
            @confirm="confirmDelete"
        />
    </div>
</template>
