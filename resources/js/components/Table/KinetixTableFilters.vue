<script setup lang="ts">
import { Filter as FilterIcon } from '@lucide/vue';
import {
    PopoverContent,
    PopoverPortal,
    PopoverRoot,
    PopoverTrigger,
} from 'reka-ui';
import { computed, ref, useId, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { buttonVariants } from '@/composables/useKinetixShadcnVariants';
import type { KinetixTableFilter } from '@/types/kinetix';
import { filterTitleId } from './filters/filterFieldNaming';
import KinetixTableFilterField from './KinetixTableFilterField.vue';
import { preloadKinetixTableFilters } from './kinetixTableFilterLoaders';

const props = defineProps<{
    filters: KinetixTableFilter[];
    activeFilters: Record<string, unknown>;
}>();

const emit = defineEmits<{
    (e: 'set-filter', name: string, value: unknown): void;
    (e: 'clear'): void;
}>();

const { t } = useI18n();

const open = ref(false);

/**
 * The heavier filter inputs (calendars, pickers) download on intent: hovering
 * or focusing the trigger, or opening the popover however it was opened. A
 * table nobody filters never fetches them.
 */
const preloadInputs = (): void => {
    void preloadKinetixTableFilters(props.filters);
};

watch(open, (isOpen) => {
    if (isOpen) {
        preloadInputs();
    }
});

// Two tables on one page may have a filter of the same name.
const uid = useId();
const filterId = (filter: KinetixTableFilter): string =>
    `kinetix-filter-${uid}-${filter.name}`;

/** Filters made of several controls: their title names the group. */
const GROUPED: ReadonlySet<KinetixTableFilter['type']> = new Set<
    KinetixTableFilter['type']
>(['date-range', 'number-range', 'multi-select', 'checkbox', 'form']);

const activeCount = computed<number>(
    () => Object.keys(props.activeFilters).length,
);
</script>

<template>
    <PopoverRoot v-model:open="open">
        <PopoverTrigger as-child>
            <button
                @pointerenter="preloadInputs"
                @focusin="preloadInputs"
                :class="[
                    buttonVariants({ variant: 'outline', size: 'sm' }),
                    activeCount > 0
                        ? 'border-primary bg-primary/10 text-primary'
                        : '',
                ]"
            >
                <FilterIcon class="h-3.5 w-3.5" />
                {{ t('kinetix.filters') }}
                <span
                    v-if="activeCount > 0"
                    class="ml-1 w-4 h-4 font-bold flex shrink-0 items-center justify-center rounded-full bg-primary text-[10px] text-primary-foreground"
                >
                    {{ activeCount }}
                </span>
            </button>
        </PopoverTrigger>

        <PopoverPortal>
            <PopoverContent
                align="end"
                :side-offset="4"
                :collision-padding="8"
                class="w-72 rounded-lg p-4 shadow-lg data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0 data-[state=closed]:zoom-out-95 data-[state=open]:zoom-in-95 data-[side=bottom]:slide-in-from-top-2 data-[side=left]:slide-in-from-right-2 data-[side=right]:slide-in-from-left-2 data-[side=top]:slide-in-from-bottom-2 z-[var(--kinetix-z-popover,120)] max-h-(--reka-popover-content-available-height) overflow-y-auto overscroll-contain border border-border bg-popover outline-none"
            >
                <div
                    class="pb-2 mb-3 flex items-center justify-between border-b border-border"
                >
                    <span
                        class="text-xs font-bold tracking-wider text-foreground uppercase"
                        >{{ t('kinetix.table_filters') }}</span
                    >
                    <button
                        class="text-xs text-muted-foreground underline-offset-4 transition-colors outline-none hover:text-foreground focus-visible:underline"
                        @click="emit('clear')"
                    >
                        {{ t('kinetix.reset') }}
                    </button>
                </div>
                <div class="space-y-4">
                    <div
                        v-for="filter in filters"
                        :key="filter.name"
                        :role="GROUPED.has(filter.type) ? 'group' : undefined"
                        :aria-labelledby="
                            GROUPED.has(filter.type)
                                ? filterTitleId(filterId(filter))
                                : undefined
                        "
                        class="gap-1.5 flex flex-col"
                    >
                        <component
                            :is="GROUPED.has(filter.type) ? 'span' : 'label'"
                            :id="filterTitleId(filterId(filter))"
                            :for="
                                GROUPED.has(filter.type)
                                    ? undefined
                                    : filterId(filter)
                            "
                            class="text-xs font-semibold text-muted-foreground"
                            >{{ filter.label }}</component
                        >
                        <KinetixTableFilterField
                            :id="filterId(filter)"
                            :filter="filter"
                            :value="activeFilters[filter.name]"
                            @update="emit('set-filter', filter.name, $event)"
                        />
                    </div>
                </div>
            </PopoverContent>
        </PopoverPortal>
    </PopoverRoot>
</template>
