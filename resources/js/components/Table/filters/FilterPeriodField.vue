<script setup lang="ts">
import { computed } from 'vue';
import type { KinetixTableFilter } from '@/types/kinetix';
import KinetixMonthPicker from '../../KinetixMonthPicker.vue';
import KinetixWeekPicker from '../../KinetixWeekPicker.vue';
import KinetixYearPicker from '../../KinetixYearPicker.vue';
import { filterButtonNaming } from './filterFieldNaming';

const props = defineProps<{
    filter: KinetixTableFilter;
    value: unknown;
    /** The control's id: what the filter's title points at. */
    id?: string;
}>();

const emit = defineEmits<{
    (e: 'update', value: unknown): void;
}>();

// A native input takes its name from the title's `for` alone.
const naming = computed(() =>
    props.filter.useCalendar ? filterButtonNaming(props.id) : { id: props.id },
);
</script>

<template>
    <KinetixMonthPicker
        v-if="filter.type === 'month'"
        v-bind="naming"
        :value="(value as string) || null"
        :native="!filter.useCalendar"
        :locale="filter.locale"
        :min-value="filter.minValue"
        :max-value="filter.maxValue"
        @update:value="emit('update', $event)"
    />
    <KinetixYearPicker
        v-else-if="filter.type === 'year'"
        v-bind="naming"
        :value="(value as string) || null"
        :native="!filter.useCalendar"
        :min-value="filter.minValue"
        :max-value="filter.maxValue"
        @update:value="emit('update', $event)"
    />
    <KinetixWeekPicker
        v-else-if="filter.type === 'week'"
        v-bind="naming"
        :value="(value as string) || null"
        :native="!filter.useCalendar"
        :locale="filter.locale"
        :week-starts-on="filter.weekStartsOn ?? 1"
        :timezone="filter.timezone ?? null"
        :min-value="filter.minValue"
        :max-value="filter.maxValue"
        @update:value="emit('update', $event)"
    />
</template>
