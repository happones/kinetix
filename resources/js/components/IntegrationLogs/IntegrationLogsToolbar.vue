<script setup lang="ts">
import { ListFilter, RefreshCw } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import type {
    IntegrationLogResult,
    IntegrationLogTab,
} from '@/composables/useKinetixIntegrationLogs';
import {
    buttonVariants,
    inputClass,
} from '@/composables/useKinetixShadcnVariants';
import { cn } from '../primitives/cn';
import KinetixTooltip from '../primitives/KinetixTooltip.vue';

defineProps<{
    tabs: IntegrationLogTab[];
    tab: IntegrationLogTab;
    result: IntegrationLogResult;
    search: string;
    loading: boolean;
    filtersOpen: boolean;
    filterCount: number;
    /** The id of the filters' region. */
    filtersId: string;
}>();

const emit = defineEmits<{
    (e: 'update:tab', tab: IntegrationLogTab): void;
    (e: 'update:result', result: IntegrationLogResult): void;
    (e: 'update:search', search: string): void;
    (e: 'update:filtersOpen', open: boolean): void;
    (e: 'refresh'): void;
}>();

const { t } = useI18n();

const RESULTS: IntegrationLogResult[] = ['all', 'success', 'failed'];
</script>

<template>
    <div class="gap-3 flex flex-wrap items-center justify-between">
        <div
            v-if="tabs.length > 1"
            class="gap-1 rounded-lg p-1 inline-flex bg-muted"
        >
            <button
                v-for="option in tabs"
                :key="option"
                type="button"
                :aria-pressed="tab === option"
                class="px-3 py-1.5 text-sm font-medium rounded-md transition-colors"
                :class="
                    tab === option
                        ? 'shadow-sm bg-background text-foreground'
                        : 'text-muted-foreground hover:text-foreground'
                "
                @click="emit('update:tab', option)"
            >
                {{
                    option === 'webhooks'
                        ? t('kinetix.logs_webhooks_tab')
                        : t('kinetix.logs_api_tab')
                }}
            </button>
        </div>

        <div class="gap-2 flex flex-wrap items-center">
            <div class="gap-2 sm:w-auto flex w-full items-center">
                <div class="sm:w-44 sm:flex-none min-w-0 flex-1">
                    <input
                        :value="search"
                        type="search"
                        :class="cn(inputClass, 'h-8 text-xs')"
                        :placeholder="t('kinetix.logs_search')"
                        :aria-label="t('kinetix.logs_search')"
                        @input="
                            emit(
                                'update:search',
                                ($event.target as HTMLInputElement).value,
                            )
                        "
                    />
                </div>
                <KinetixTooltip label :text="t('kinetix.refresh')">
                    <button
                        type="button"
                        :class="
                            buttonVariants({
                                variant: 'ghost',
                                size: 'icon-sm',
                            })
                        "
                        :aria-label="t('kinetix.refresh')"
                        @click="emit('refresh')"
                    >
                        <RefreshCw
                            class="size-4"
                            :class="loading ? 'animate-spin' : ''"
                        />
                    </button>
                </KinetixTooltip>
            </div>
            <div class="gap-1 rounded-lg p-1 inline-flex bg-muted">
                <button
                    v-for="option in RESULTS"
                    :key="option"
                    type="button"
                    :aria-pressed="result === option"
                    class="px-2.5 py-1 text-xs font-medium rounded-md transition-colors"
                    :class="
                        result === option
                            ? 'shadow-sm bg-background text-foreground'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                    @click="emit('update:result', option)"
                >
                    {{ t(`kinetix.logs_result_${option}`) }}
                </button>
            </div>
            <button
                type="button"
                :class="buttonVariants({ variant: 'outline', size: 'sm' })"
                :aria-expanded="filtersOpen"
                :aria-controls="filtersOpen ? filtersId : undefined"
                @click="emit('update:filtersOpen', !filtersOpen)"
            >
                <ListFilter class="size-4" aria-hidden="true" />
                {{ t('kinetix.filters') }}
                <span
                    v-if="filterCount > 0"
                    class="text-xs text-muted-foreground tabular-nums"
                    >({{ filterCount }})</span
                >
            </button>
        </div>
    </div>
</template>
