<script setup lang="ts">
import { Copy, Pencil, Trash2 } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import { buttonVariants } from '@/composables/useKinetixShadcnVariants';
import { cn } from '../primitives/cn';
import KinetixTooltip from '../primitives/KinetixTooltip.vue';

/**
 * The footer of a role card in `KinetixRolesOverview` and `KinetixRoleMatrix`:
 * duplicate (any role a new one can start from, global ones included), then
 * edit and delete (roles this viewer may modify). Renders nothing when it has
 * no action to offer.
 */
defineProps<{
    /** The role's name as people read it, for the buttons' accessible names. */
    roleName: string;
    modifiable: boolean;
    duplicable: boolean;
}>();

defineEmits<{
    (e: 'duplicate'): void;
    (e: 'edit'): void;
    (e: 'delete'): void;
}>();

const { t } = useI18n();

const iconButton = buttonVariants({ variant: 'ghost', size: 'icon-sm' });
</script>

<template>
    <div
        v-if="modifiable || duplicable"
        class="gap-1 pt-2 mt-auto flex justify-end border-t border-border"
    >
        <KinetixTooltip v-if="duplicable" label :text="t('kinetix.duplicate')">
            <button
                type="button"
                :class="iconButton"
                :aria-label="
                    t('kinetix.role_duplicate_named', { name: roleName })
                "
                data-test="role-duplicate"
                @click="$emit('duplicate')"
            >
                <Copy class="size-4" aria-hidden="true" />
            </button>
        </KinetixTooltip>
        <template v-if="modifiable">
            <KinetixTooltip label :text="t('kinetix.edit')">
                <button
                    type="button"
                    :class="iconButton"
                    :aria-label="
                        t('kinetix.role_edit_named', { name: roleName })
                    "
                    @click="$emit('edit')"
                >
                    <Pencil class="size-4" aria-hidden="true" />
                </button>
            </KinetixTooltip>
            <KinetixTooltip label :text="t('kinetix.delete')">
                <button
                    type="button"
                    :class="
                        cn(
                            iconButton,
                            'text-muted-foreground hover:text-destructive',
                        )
                    "
                    :aria-label="
                        t('kinetix.role_delete_named', { name: roleName })
                    "
                    @click="$emit('delete')"
                >
                    <Trash2 class="size-4" aria-hidden="true" />
                </button>
            </KinetixTooltip>
        </template>
    </div>
</template>
