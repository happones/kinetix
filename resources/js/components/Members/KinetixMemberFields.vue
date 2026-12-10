<script setup lang="ts">
import { ref } from 'vue';
import type { KinetixMemberFieldsForm } from '@/types/kinetix';
import KinetixSchemaFields from '../Form/KinetixSchemaFields.vue';

/**
 * Renders the custom member fields an app describes (membership.fields)
 * inside the provisioning form and the Edit member modal. Internal: it is a
 * controlled view over a `{ name: value }` record, with no `<form>` of its own
 * so it lives inside the caller's. Each field's server error sits under it
 * (`errors` is keyed by field name).
 */
defineProps<{
    form: KinetixMemberFieldsForm;
    modelValue: Record<string, unknown>;
    errors?: Record<string, string>;
}>();

const emit = defineEmits<{
    'update:modelValue': [value: Record<string, unknown>];
}>();

const fields = ref<InstanceType<typeof KinetixSchemaFields> | null>(null);

/** Focus a field by name (what an error points at), scrolled into view. */
function focus(name: string | null): void {
    fields.value?.focus(name);
}

defineExpose({ focus });
</script>

<template>
    <KinetixSchemaFields
        ref="fields"
        :form="form"
        :model-value="modelValue"
        :errors="errors"
        id-base="kinetix-member-fields"
        data-test="member-fields"
        @update:model-value="emit('update:modelValue', $event)"
    />
</template>
