<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
import { computed, onBeforeUnmount, reactive, ref, useId, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import {
    KINETIX_SUPERSEDED,
    createKinetixLatest,
} from '@/composables/kinetixLatest';
import { kinetixFetch, kinetixRoutePrefix } from '@/composables/useKinetixHttp';
import type { IntegrationLogTab } from '@/composables/useKinetixIntegrationLogs';
import { buttonVariants } from '@/composables/useKinetixShadcnVariants';
import type {
    KinetixApiLog,
    KinetixLogMetrics,
    KinetixSharedProps,
    KinetixWebhookLog,
} from '@/types/kinetix';
import LogFeedList from '../IntegrationLogs/LogFeedList.vue';
import LogMetrics from '../IntegrationLogs/LogMetrics.vue';
import KinetixLabel from '../KinetixLabel.vue';
import KinetixSelect from '../KinetixSelect.vue';

/** Per feed the user may read: its numbers over a period and what failed. */
const props = defineProps<{ feeds: IntegrationLogTab[] }>();

const emit = defineEmits<{
    /** Open the logs, on one log (`api-9`) or on a whole feed (`api`). */
    (e: 'open', target: string): void;
}>();

const { t } = useI18n();
const page = usePage<KinetixSharedProps>();
const periodId = useId();

const HOURS: Record<KinetixLogMetrics['range'], number> = {
    hour: 1,
    day: 24,
    week: 168,
    month: 720,
};
const range = ref<KinetixLogMetrics['range']>('day');
const periods = computed(() =>
    (['hour', 'day', 'week', 'month'] as const).map((value) => ({
        value,
        label: t(`kinetix.logs_period_${value}`),
    })),
);

const latest = {
    webhooks: createKinetixLatest(),
    api: createKinetixLatest(),
};

interface Feed {
    logs: Array<KinetixApiLog | KinetixWebhookLog>;
    total: number;
    state: 'loading' | 'ready' | 'failed';
}

const summaries = reactive<Record<IntegrationLogTab, Feed>>({
    webhooks: { logs: [], total: 0, state: 'loading' },
    api: { logs: [], total: 0, state: 'loading' },
});

async function load(feed: IntegrationLogTab): Promise<void> {
    const path = feed === 'api' ? 'api-logs' : 'webhooks/logs';
    const params = new URLSearchParams({
        result: 'failed',
        from: new Date(
            Date.now() - HOURS[range.value] * 3_600_000,
        ).toISOString(),
        // A delivery that failed and then arrived isn't a failure.
        ...(feed === 'webhooks' ? { group: 'delivery' } : {}),
    });

    try {
        const answer = await latest[feed].run((signal) =>
            kinetixFetch<{
                data: Feed['logs'];
                pagination: { total: number };
            }>(`/${kinetixRoutePrefix(page)}/${path}?${params}`, { signal }),
        );

        if (answer === KINETIX_SUPERSEDED) {
            return;
        }

        summaries[feed] = {
            logs: (answer?.data ?? []).slice(0, 5),
            total: answer?.pagination.total ?? 0,
            state: 'ready',
        };
    } catch {
        summaries[feed].state = 'failed';
    }
}

watch(range, () => props.feeds.forEach((feed) => void load(feed)), {
    immediate: true,
});
onBeforeUnmount(() =>
    Object.values(latest).forEach((request) => request.cancel()),
);
</script>

<template>
    <div class="gap-6 lg:grid-cols-2 grid grid-cols-1 items-start">
        <div class="gap-2 lg:col-span-2 flex items-center">
            <KinetixLabel :for="periodId">
                {{ t('kinetix.logs_period') }}
            </KinetixLabel>
            <div class="w-44">
                <KinetixSelect
                    :id="periodId"
                    size="sm"
                    :value="range"
                    :options="periods"
                    @update:value="range = $event as typeof range"
                />
            </div>
        </div>
        <section
            v-for="feed in feeds"
            :key="feed"
            class="min-w-0 space-y-3"
            :aria-label="
                feed === 'api'
                    ? t('kinetix.logs_api_tab')
                    : t('kinetix.logs_webhooks_tab')
            "
        >
            <div class="gap-2 flex flex-wrap items-center justify-between">
                <div>
                    <h3 class="text-sm font-semibold text-foreground">
                        {{
                            feed === 'api'
                                ? t('kinetix.logs_api_tab')
                                : t('kinetix.logs_webhooks_tab')
                        }}
                    </h3>
                    <p
                        v-if="summaries[feed].state === 'ready'"
                        class="text-sm text-muted-foreground"
                    >
                        {{
                            t('kinetix.developers_failed_count', {
                                count: summaries[feed].total,
                            })
                        }}
                    </p>
                </div>
                <button
                    type="button"
                    :class="buttonVariants({ variant: 'ghost', size: 'sm' })"
                    @click="emit('open', feed)"
                >
                    {{ t('kinetix.developers_open_logs') }}
                    <ArrowRight
                        class="size-4 rtl:rotate-180"
                        aria-hidden="true"
                    />
                </button>
            </div>
            <LogMetrics :feed="feed" :range="range" />
            <p
                v-if="summaries[feed].state === 'failed'"
                role="alert"
                class="rounded-xl px-3 py-8 text-sm border border-border text-center text-destructive"
            >
                {{ t('kinetix.logs_load_failed') }}
            </p>
            <p
                v-else-if="
                    summaries[feed].state === 'ready' &&
                    summaries[feed].total === 0
                "
                class="rounded-xl px-3 py-8 text-sm border border-dashed border-border text-center text-muted-foreground"
            >
                {{ t('kinetix.developers_no_failures') }}
            </p>
            <LogFeedList
                v-else
                :logs="summaries[feed].logs"
                :loading="summaries[feed].state === 'loading'"
                :selected="null"
                @select="emit('open', `${feed}-${$event.id}`)"
            />
        </section>
    </div>
</template>
