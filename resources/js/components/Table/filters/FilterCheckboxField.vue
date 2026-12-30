<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import type { KinetixTableFilter } from '@/types/kinetix';
import KinetixCheckbox from '../../KinetixCheckbox.vue';

defineProps<{
    filter: KinetixTableFilter;
    value: unknown;
    /** The control's id: what the filter's title points at. */
    id?: string;
}>();

const emit = defineEmits<{
    (e: 'update', value: unknown): void;
}>();

const { t } = useI18n();
</script>

<template>
    <div class="gap-2 mt-1 flex items-center">
        <KinetixCheckbox
            :id="id ?? 'filter-' + filter.name"
            :checked="!!value"
            @change="emit('update', $event)"
        />
        <label
            :for="id ?? 'filter-' + filter.name"
            class="text-xs cursor-pointer text-foreground select-none"
        >
            {{ t('kinetix.enable_filter') }}
        </label>
    </div>
</template>
