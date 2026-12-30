<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import type { KinetixWizardReviewItem } from '@/types/kinetix';
import KinetixButton from './KinetixButton.vue';

/**
 * The answers so far, each with a "Change" button, for the last step of a
 * guided wizard. Pass its `edit` event to the wizard's own `edit`: the step
 * opens, and its main button comes back here.
 *
 *     <template #review="{ edit }">
 *         <KinetixWizardReview :items="answers" @edit="edit" />
 *     </template>
 */
defineProps<{ items: KinetixWizardReviewItem[] }>();

defineEmits<{ (e: 'edit', key: string): void }>();

const { t } = useI18n();
</script>

<template>
    <dl class="rounded-xl divide-y divide-border border border-border">
        <div
            v-for="(item, index) in items"
            :key="`${item.key}-${index}`"
            class="gap-3 py-3 pr-2 pl-4 flex items-center justify-between"
        >
            <div class="min-w-0">
                <dt class="text-sm text-muted-foreground">{{ item.label }}</dt>
                <dd
                    class="font-medium break-words"
                    :class="
                        item.value ? 'text-foreground' : 'text-muted-foreground'
                    "
                >
                    {{ item.value || t('kinetix.wizard_review_empty') }}
                </dd>
            </div>
            <KinetixButton
                variant="ghost"
                size="sm"
                :aria-label="
                    t('kinetix.wizard_review_change_item', { item: item.label })
                "
                @click="$emit('edit', item.key)"
            >
                {{ t('kinetix.wizard_review_change') }}
            </KinetixButton>
        </div>
    </dl>
</template>
