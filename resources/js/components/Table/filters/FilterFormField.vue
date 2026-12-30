<script setup lang="ts">
import { computed, provide, watch } from 'vue';
import { KINETIX_FIELD_ID_PREFIX } from '@/composables/useKinetixFieldId';
import type { KinetixTableFilter } from '@/types/kinetix';
import { preloadKinetixFormFields } from '../../Form/kinetixFormFieldLoaders';
import KinetixFormSchema from '../../KinetixFormSchema.vue';

/**
 * Renders a FormFilter's multi-field schema with the shared KinetixFormSchema,
 * so every form field type (and conditional fields) is available inside a
 * filter. The filter's value is a plain `{ field: value }` object; each field
 * update merges into it and emits the whole object back, which the table sends
 * as the filter's value and the server hands to the FormFilter query callback
 * as `array $data`.
 */
const props = defineProps<{
    filter: KinetixTableFilter;
    value: unknown;
    /** Scopes the ids of the filter's fields. */
    id?: string;
}>();

const emit = defineEmits<{
    (e: 'update', value: unknown): void;
}>();

// A page form, or another table's filter, may have a field of the same name.
if (props.id) {
    provide(KINETIX_FIELD_ID_PREFIX, props.id);
}

const values = computed<Record<string, unknown>>(
    () => (props.value as Record<string, unknown>) ?? {},
);

const schema = computed<unknown[]>(
    () => (props.filter.schema as unknown[]) ?? [],
);

// Start every lazy field type the filter's schema uses in one pass.
watch(schema, (nodes) => void preloadKinetixFormFields(nodes), {
    immediate: true,
});

const onUpdateValue = (name: string, fieldValue: unknown): void => {
    emit('update', { ...values.value, [name]: fieldValue });
};
</script>

<template>
    <div class="gap-3 grid grid-cols-1">
        <KinetixFormSchema
            :schema="schema"
            :values="values"
            :errors="{}"
            flat
            @update:value="onUpdateValue"
        />
    </div>
</template>
