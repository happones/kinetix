<script setup lang="ts">
import { computed, useSlots } from 'vue';
import KinetixSparkline from './widgets/KinetixSparkline.vue';

/**
 * The top of a stat card: the label (and an optional badge) on its own row,
 * then the value with the trend sparkline beside it; a card with an icon
 * shows the icon beside both instead of the sparkline. The stats overview
 * widget and the table stats share it, so their layout cannot drift apart.
 *
 * The sparkline sits beside the value, not the label: beside the label it
 * left a four-card row ~80px for the label ("Requests t…"). It shrinks before
 * the value does.
 */
const props = withDefaults(
    defineProps<{
        label: string;
        value: string | number | null;
        /** Trend points; drawn when there are two or more and no icon. */
        chart?: number[] | null;
        /** Text color class the sparkline draws in (`currentColor`). */
        chartClass?: string;
        /** `lg` for dashboard widgets, `md` for the cards above a table. */
        size?: 'md' | 'lg';
    }>(),
    { chart: null, chartClass: '', size: 'lg' },
);

defineSlots<{
    /** After the label, e.g. a trend badge. */
    badge?: () => unknown;
    /** An icon badge beside the label and value (hides the sparkline). */
    icon?: () => unknown;
}>();

const slots = useSlots();

// Slots are not reactive: read on every render, never cached in a computed.
const showSparkline = (): boolean =>
    !slots.icon && (props.chart?.length ?? 0) >= 2;

const sparkline = computed(() =>
    props.size === 'lg'
        ? { width: 120, height: 40, box: 'h-[40px] w-[120px]' }
        : { width: 96, height: 36, box: 'h-[36px] w-[96px]' },
);
</script>

<template>
    <div class="gap-4 flex items-start justify-between">
        <div class="min-w-0 flex-1">
            <span class="gap-2 flex items-center justify-between">
                <span
                    class="text-sm font-medium truncate text-muted-foreground"
                >
                    {{ label }}
                </span>
                <slot name="badge" />
            </span>
            <div
                class="gap-3 flex items-end justify-between"
                :class="size === 'lg' ? 'mt-2' : 'mt-1'"
            >
                <span
                    class="font-bold tracking-tight block shrink-0 text-foreground tabular-nums"
                    :class="size === 'lg' ? 'text-3xl' : 'text-2xl'"
                >
                    {{ value }}
                </span>
                <div
                    v-if="showSparkline() && chart"
                    class="min-w-0"
                    :class="[sparkline.box, chartClass]"
                    data-kinetix-stat-sparkline
                >
                    <KinetixSparkline
                        :data="chart"
                        :width="sparkline.width"
                        :height="sparkline.height"
                    />
                </div>
            </div>
        </div>
        <slot name="icon" />
    </div>
</template>
