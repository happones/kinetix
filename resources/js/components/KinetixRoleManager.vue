<script setup lang="ts">
import { Globe } from '@lucide/vue';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { useKinetixCan } from '@/composables/useKinetixCan';
import { roleTitle } from '@/composables/useKinetixMembers';
import { useKinetixRoleEditor } from '@/composables/useKinetixRoleEditor';
import { buttonVariants } from '@/composables/useKinetixShadcnVariants';
import type { KinetixRole } from '@/types/kinetix';
import KinetixRoleForm from './KinetixRoleForm.vue';

/**
 * Drop-in roles & permissions manager: lists roles and creates/edits/deletes
 * them against Kinetix's permission endpoints. Place behind the `roles.manage`
 * permission (e.g. wrap with <KinetixCan permission="roles.manage">).
 */
const { features, roles, loading, saveRole, removeRole } =
    useKinetixRoleEditor();
const { t } = useI18n();
const { isSuperAdmin } = useKinetixCan();

// Global (team-NULL) roles apply to every team — the server only lets a
// super-admin modify them, so mirror that here (as the matrix/overview do).
const canModify = (role: KinetixRole): boolean =>
    !role.isGlobal || isSuperAdmin.value;

const editing = ref<KinetixRole | null>(null);
const confirmKey = ref<string | number | null>(null);

const rowKey = (role: KinetixRole): string | number => role.id ?? role.name;

function create(): void {
    editing.value = { id: null, name: '', permissions: [] };
}

function edit(role: KinetixRole): void {
    editing.value = { ...role, permissions: [...role.permissions] };
}

async function onSave(role: KinetixRole): Promise<void> {
    if (await saveRole(role)) {
        editing.value = null;
    }
}

async function onDelete(role: KinetixRole): Promise<void> {
    if (await removeRole(role)) {
        confirmKey.value = null;
    }
}
</script>

<template>
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-foreground">
                {{ t('kinetix.roles_title') }}
            </h2>
            <button
                v-if="!editing"
                type="button"
                :class="buttonVariants({ size: 'sm' })"
                @click="create"
            >
                {{ t('kinetix.create_role') }}
            </button>
        </div>

        <div v-if="editing" class="rounded-lg p-4 border border-border bg-card">
            <KinetixRoleForm
                :role="editing"
                :features="features"
                @save="onSave"
                @cancel="editing = null"
            />
        </div>

        <div
            v-else
            class="rounded-lg divide-y divide-border border border-border bg-card"
        >
            <p
                v-if="!loading && roles.length === 0"
                class="p-4 text-sm text-muted-foreground"
            >
                {{ t('kinetix.no_roles') }}
            </p>

            <div
                v-for="role in roles"
                :key="rowKey(role)"
                class="gap-2 p-3 flex items-center justify-between"
            >
                <div class="min-w-0">
                    <span class="gap-2 flex items-center">
                        <span
                            class="text-sm font-medium truncate text-foreground"
                            >{{ roleTitle(role) }}</span
                        >
                        <span
                            v-if="role.isGlobal"
                            class="gap-1 px-1.5 py-0.5 font-medium rounded inline-flex shrink-0 items-center bg-secondary text-[11px] text-secondary-foreground"
                            :title="t('kinetix.role_global_hint')"
                        >
                            <Globe class="size-3" />
                            {{ t('kinetix.role_global') }}
                        </span>
                    </span>
                    <span
                        class="gap-1.5 mt-0.5 text-xs flex flex-wrap text-muted-foreground"
                    >
                        <span>{{
                            t('kinetix.role_permissions_count', {
                                count: role.permissions.length,
                            })
                        }}</span>
                        <span
                            v-if="
                                role.usersCount !== null &&
                                role.usersCount !== undefined
                            "
                            >·
                            {{
                                t(
                                    'kinetix.role_members',
                                    { count: role.usersCount },
                                    role.usersCount ?? 0,
                                )
                            }}</span
                        >
                    </span>
                </div>

                <div v-if="canModify(role)" class="gap-2 flex items-center">
                    <template v-if="confirmKey === rowKey(role)">
                        <span class="text-xs text-muted-foreground">{{
                            t('kinetix.confirm_delete')
                        }}</span>
                        <button
                            type="button"
                            :class="
                                buttonVariants({
                                    variant: 'destructive',
                                    size: 'sm',
                                })
                            "
                            @click="onDelete(role)"
                        >
                            {{ t('kinetix.delete') }}
                        </button>
                        <button
                            type="button"
                            :class="
                                buttonVariants({
                                    variant: 'outline',
                                    size: 'sm',
                                })
                            "
                            @click="confirmKey = null"
                        >
                            {{ t('kinetix.cancel') }}
                        </button>
                    </template>
                    <template v-else>
                        <button
                            type="button"
                            :class="
                                buttonVariants({
                                    variant: 'outline',
                                    size: 'sm',
                                })
                            "
                            @click="edit(role)"
                        >
                            {{ t('kinetix.edit') }}
                        </button>
                        <button
                            type="button"
                            :class="
                                buttonVariants({ variant: 'ghost', size: 'sm' })
                            "
                            @click="confirmKey = rowKey(role)"
                        >
                            {{ t('kinetix.delete') }}
                        </button>
                    </template>
                </div>
            </div>
        </div>
    </div>
</template>
