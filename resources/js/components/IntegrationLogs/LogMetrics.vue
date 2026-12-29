<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import {
    KINETIX_SUPERSEDED,
    createKinetixLatest,
} from '@/composables/kinetixLatest';
import { kinetixFetch, kinetixRoutePrefix } from '@/composables/useKinetixHttp';
import { INTEGRATION_LOG_FEEDS } from '@/composables/useKinetixIntegrationLogs';
import type { IntegrationLogTab } from '@/composables/useKinetixIntegrationLogs';
import { useKinetixRegion } from '@/composables/useKinetixRegion';
import { useKinetixText } from '@/composables/useKinetixText';
import { useKinetixZonedTime } from '@/composables/useKinetixZonedTime';
import type {
    KinetixLogMetrics,
    KinetixLogMetricsPoint,
    KinetixSharedProps,
} from '@/types/kinetix';

/**
 * A log feed in numbers over a period: calls, share that failed, median and
 * 95th percentile duration, and a bar per slice of the period. The bars are
 * plain markup: the charts dependency is optional and this screen is not.
 */
const props = defineProps<{
    feed: IntegrationLogTab;
    range: KinetixLogMetrics['range'];
}>();

const { t } = useKinetixText();
const page = usePage<KinetixSharedProps>();
const { formatNumber } = useKinetixRegion();
const zoned = useKinetixZonedTime();
const latest = createKinetixLatest();

const metrics = ref<KinetixLogMetrics | null>(null);
const failed = ref(false);
/** The bar under the pointer, spelled out below the chart. */
const hovered = ref<number | null>(null);

const TIME_FORMATS: Record<
    KinetixLogMetrics['range'],
    Intl.DateTimeFormatOptions
> = {
    hour: { hour: 'numeric', minute: '2-digit' },
    // A day ends at the hour it began.
    day: { weekday: 'short', hour: 'numeric', minute: '2-digit' },
    week: { month: 'short', day: 'numeric', hour: 'numeric' },
    month: { month: 'short', day: 'numeric' },
};

const time = (iso: string): string =>
    zoned.format(iso, TIME_FORMATS[metrics.value?.range ?? 'day']) ?? '';

const duration = (ms: number | null): string => {
    if (ms === null) {
        return '—';
    }

    return ms < 1000
        ? `${formatNumber(ms)} ms`
        : `${formatNumber(ms / 1000, { maximumFractionDigits: 1 })} s`;
};

const stats = computed(() => {
    const data = metrics.value;

    if (!data) {
        return [];
    }

    return [
        {
            label: t('kinetix.logs_metric_total'),
            value: formatNumber(data.total),
        },
        {
            label: t('kinetix.logs_result_failed'),
            value: formatNumber(data.total ? data.failed / data.total : 0, {
                style: 'percent',
                maximumFractionDigits: 1,
            }),
        },
        {
            label: t('kinetix.logs_metric_median'),
            value: duration(data.medianMs),
        },
        { label: t('kinetix.logs_metric_p95'), value: duration(data.p95Ms) },
    ];
});

const peak = computed(() =>
    Math.max(1, ...(metrics.value?.points ?? []).map((point) => point.total)),
);

const describe = (point: KinetixLogMetricsPoint): string =>
    t('kinetix.logs_metric_point', {
        time: time(point.at),
        total: formatNumber(point.total),
        failed: formatNumber(point.failed),
    });

const shownPoint = computed(() =>
    hovered.value === null ? null : metrics.value?.points[hovered.value],
);

async function load(): Promise<void> {
    failed.value = false;
    hovered.value = null;

    const { path } = INTEGRATION_LOG_FEEDS[props.feed];

    try {
        const answer = await latest.run((signal) =>
            kinetixFetch<KinetixLogMetrics>(
                `/${kinetixRoutePrefix(page)}/${path}/metrics?range=${props.range}`,
                { signal },
            ),
        );

        if (answer !== KINETIX_SUPERSEDED) {
            metrics.value = answer;
        }
    } catch {
        metrics.value = null;
        failed.value = true;
    }
}

watch(() => [props.feed, props.range], load, { immediate: true });
onBeforeUnmount(() => latest.cancel());
</script>

<template>
    <p
        v-if="failed"
        role="alert"
        class="rounded-xl px-3 py-8 text-sm border border-border text-center text-destructive"
    >
        {{ t('kinetix.logs_metrics_failed') }}
    </p>
    <div
        v-else-if="!metrics"
        class="h-52 rounded-xl motion-safe:animate-pulse bg-muted"
        aria-hidden="true"
    />
    <div
        v-else
        class="space-y-4 rounded-xl p-4 border border-border"
        :aria-busy="latest.pending.value"
    >
        <dl class="gap-x-4 gap-y-3 sm:grid-cols-4 grid grid-cols-2">
            <div v-for="stat in stats" :key="stat.label" class="min-w-0">
                <dt class="text-xs truncate text-muted-foreground">
                    {{ stat.label }}
                </dt>
                <dd
                    class="text-lg font-semibold tracking-tight text-foreground tabular-nums"
                >
                    {{ stat.value }}
                </dd>
            </div>
        </dl>
        <div class="relative">
            <div
                class="h-24 flex items-stretch border-b border-border"
                aria-hidden="true"
                @pointerleave="hovered = null"
            >
                <div
                    v-for="(point, index) in metrics.points"
                    :key="point.at"
                    class="min-w-0 flex flex-1 flex-col justify-end px-px"
                    :class="hovered === index ? 'bg-accent' : ''"
                    data-kinetix-log-bar
                    @pointerenter="hovered = index"
                    @pointerdown="hovered = index"
                >
                    <div
                        v-if="point.failed > 0"
                        class="min-h-0.5 rounded-t-xs shrink-0 bg-destructive"
                        :style="{ height: `${(point.failed / peak) * 100}%` }"
                    />
                    <div
                        v-if="point.total > point.failed"
                        class="min-h-0.5 bg-primary/60"
                        :class="point.failed > 0 ? '' : 'rounded-t-xs'"
                        :style="{
                            height: `${((point.total - point.failed) / peak) * 100}%`,
                        }"
                    />
                </div>
            </div>
            <ul class="sr-only">
                <li
                    v-for="point in metrics.points.filter((p) => p.total > 0)"
                    :key="point.at"
                >
                    {{ describe(point) }}
                </li>
            </ul>
            <p
                class="mt-1.5 text-xs flex justify-between text-muted-foreground tabular-nums"
                aria-hidden="true"
            >
                <span v-if="shownPoint" class="mx-auto text-foreground">{{
                    describe(shownPoint)
                }}</span>
                <template v-else>
                    <span>{{ time(metrics.from) }}</span>
                    <span>{{ time(metrics.to) }}</span>
                </template>
            </p>
        </div>
    </div>
</template>
