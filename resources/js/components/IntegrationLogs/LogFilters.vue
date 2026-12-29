<script setup lang="ts">
import { X } from '@lucide/vue';
import { computed, onMounted, useId } from 'vue';
import type {
    IntegrationLogFilters,
    IntegrationLogTab,
} from '@/composables/useKinetixIntegrationLogs';
import { buttonVariants } from '@/composables/useKinetixShadcnVariants';
import { useKinetixText } from '@/composables/useKinetixText';
import { useKinetixWebhooks } from '@/composables/useKinetixWebhooks';
import type { KinetixSelectOption } from '@/types/kinetix';
import KinetixLabel from '../KinetixLabel.vue';
import KinetixSelect from '../KinetixSelect.vue';

/** The filters behind the toolbar's button; mounted when it is opened. */
const props = defineProps<{
    tab: IntegrationLogTab;
    /** Whether the webhooks feed (and so its endpoints) is available. */
    hasWebhooks: boolean;
    filters: IntegrationLogFilters;
}>();

const emit = defineEmits<{
    (e: 'update:filters', filters: IntegrationLogFilters): void;
    (e: 'clear'): void;
}>();

const { t } = useKinetixText();
const id = useId();
const { endpoints, load: loadEndpoints } = useKinetixWebhooks();

// Reka's select has no empty value: this one stands for "any".
const ANY = 'any';

const option = (value: string, label = value): KinetixSelectOption => ({
    value,
    label,
});

type SelectKey = 'status' | 'hours' | 'method' | 'endpoint';

const selects = computed<
    Array<{ key: SelectKey; label: string; options: KinetixSelectOption[] }>
>(() => {
    const any = option(ANY, t('kinetix.logs_any'));
    const own = {
        channels: [],
        api: [
            {
                key: 'method' as const,
                label: t('kinetix.logs_method'),
                options: ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'].map(
                    (method) => option(method),
                ),
            },
        ],
        webhooks: [
            {
                key: 'endpoint' as const,
                label: t('kinetix.logs_endpoint'),
                options: endpoints.value.map((endpoint) =>
                    option(String(endpoint.id), endpoint.name),
                ),
            },
        ],
    }[props.tab];

    return [
        ...own,
        {
            key: 'status' as const,
            label: t('kinetix.logs_status'),
            options: [
                ...['2xx', '3xx', '4xx', '5xx'],
                ...['400', '401', '403', '404', '422', '429', '500'],
            ].map((status) => option(status)),
        },
        {
            key: 'hours' as const,
            label: t('kinetix.logs_period'),
            options: [
                option('1', t('kinetix.logs_period_hour')),
                option('24', t('kinetix.logs_period_day')),
                option('168', t('kinetix.logs_period_week')),
                option('720', t('kinetix.logs_period_month')),
            ],
        },
    ].map((select) => ({ ...select, options: [any, ...select.options] }));
});

function set(key: SelectKey, value: string): void {
    emit('update:filters', {
        ...props.filters,
        [key]: value === ANY ? '' : value,
    });
}

onMounted(() => {
    if (props.hasWebhooks) {
        // Without the list the feed still works, minus this one filter.
        loadEndpoints().catch(() => undefined);
    }
});
</script>

<template>
    <div
        class="gap-3 rounded-lg p-3 flex flex-wrap items-end border border-border bg-muted/30"
    >
        <div
            v-for="select in selects"
            :key="select.key"
            class="min-w-36 space-y-1 flex-1"
        >
            <KinetixLabel :for="`${id}-${select.key}`" class="text-xs">
                {{ select.label }}
            </KinetixLabel>
            <KinetixSelect
                :id="`${id}-${select.key}`"
                size="sm"
                :value="filters[select.key] || ANY"
                :options="select.options"
                @update:value="set(select.key, $event)"
            />
        </div>
        <button
            v-if="tab === 'api' && filters.token"
            type="button"
            :class="buttonVariants({ variant: 'secondary', size: 'sm' })"
            class="max-w-full"
            :aria-label="
                t('kinetix.logs_token_remove', { name: filters.token.name })
            "
            @click="emit('update:filters', { ...filters, token: null })"
        >
            <span class="truncate"
                >{{ t('kinetix.logs_token') }}: {{ filters.token.name }}</span
            >
            <X class="size-3.5" aria-hidden="true" />
        </button>
        <button
            type="button"
            :class="buttonVariants({ variant: 'ghost', size: 'sm' })"
            @click="emit('clear')"
        >
            {{ t('kinetix.clear_all') }}
        </button>
    </div>
</template>
