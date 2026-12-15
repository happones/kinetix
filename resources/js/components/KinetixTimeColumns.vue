<script setup lang="ts">
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import {
    buttonVariants,
    pickerCurrentClass,
} from '@/composables/useKinetixShadcnVariants';
import { cn } from './primitives/cn';
import ScrollArea from './primitives/ScrollArea.vue';

/**
 * The scrollable hour / minute (+ AM/PM) columns of the time and date-time
 * pickers. Works in 24-hour values: `hour` is 0-23 whatever the clock shown,
 * and `select` always emits a 24-hour hour.
 *
 * `now` marks the current hour, minute (the step it falls in) and half of the
 * day, so the reader sees where the clock is; null marks nothing.
 */
const props = withDefaults(
    defineProps<{
        hour: number;
        minute: number;
        hour12: boolean;
        minuteStep?: number;
        /** Whether the hour/minute are a real choice yet (shown pressed). */
        active?: boolean;
        now?: { hour: number; minute: number } | null;
    }>(),
    { minuteStep: 5, active: true, now: null },
);

const emit = defineEmits<{
    (e: 'select', hour: number, minute: number): void;
}>();

const { t } = useI18n();
const pad = (n: number) => String(n).padStart(2, '0');

const isPm = computed(() => props.hour >= 12);
const displayHour = computed(() => props.hour % 12 || 12);

const hours = computed(() =>
    props.hour12
        ? Array.from({ length: 12 }, (_, i) => i + 1)
        : Array.from({ length: 24 }, (_, i) => i),
);
const minutes = computed(() =>
    Array.from(
        { length: Math.ceil(60 / props.minuteStep) },
        (_, i) => i * props.minuteStep,
    ),
);

const isHour = (h: number) =>
    props.hour12 ? displayHour.value === h : props.hour === h;
const isMeridiem = (meridiem: 'AM' | 'PM') =>
    meridiem === 'PM' ? isPm.value : !isPm.value;

const isNowHour = (h: number) =>
    props.now != null &&
    (props.hour12 ? props.now.hour % 12 || 12 : props.now.hour) === h;
const isNowMinute = (m: number) =>
    props.now != null &&
    Math.floor(props.now.minute / props.minuteStep) * props.minuteStep === m;
const isNowMeridiem = (meridiem: 'AM' | 'PM') =>
    props.now != null && props.now.hour >= 12 === (meridiem === 'PM');

const selectHour = (h: number) =>
    emit(
        'select',
        props.hour12 ? (h % 12) + (isPm.value ? 12 : 0) : h,
        props.minute,
    );
const selectMinute = (m: number) => emit('select', props.hour, m);
const selectMeridiem = (meridiem: 'AM' | 'PM') => {
    const h = props.hour;
    const next =
        meridiem === 'PM' && h < 12
            ? h + 12
            : meridiem === 'AM' && h >= 12
              ? h - 12
              : h;

    emit('select', next, props.minute);
};

// Mobile-first hit areas: ~40px tall touch rows (44px incl. gap), compact
// 32px squares from `sm:` up. `sm:w-full` stretches a button to fill a wide
// column, but `sm:min-w-8` floors its width at 32px so a narrow column can't
// shrink it below WCAG 2.5.8's 24px target. touch-manipulation kills the
// 300ms tap delay.
const timeBtn = (selected: boolean, current: boolean) =>
    cn(
        buttonVariants({
            variant: selected ? 'default' : 'ghost',
            size: 'icon-sm',
        }),
        'h-10 w-12 sm:h-8 sm:w-full sm:min-w-8 shrink-0 touch-manipulation',
        current && pickerCurrentClass,
    );

const hourEl = ref<HTMLElement | null>(null);
const minuteEl = ref<HTMLElement | null>(null);
const hourRef = (el: unknown, h: number) => {
    if (isHour(h) && el) {
        hourEl.value = el as HTMLElement;
    }
};
const minuteRef = (el: unknown, m: number) => {
    if (props.minute === m && el) {
        minuteEl.value = el as HTMLElement;
    }
};

/** Scroll only the nearest scrollable ancestor (not the page) to center `el`. */
const centerInScrollParent = (el: HTMLElement | null) => {
    if (!el) {
        return;
    }

    let parent = el.parentElement;

    while (parent && parent.scrollHeight <= parent.clientHeight) {
        parent = parent.parentElement;
    }

    if (!parent) {
        return;
    }

    const elRect = el.getBoundingClientRect();
    const pRect = parent.getBoundingClientRect();
    parent.scrollTop +=
        elRect.top - pRect.top - pRect.height / 2 + elRect.height / 2;
};

/** Bring the chosen hour and minute into view in their columns. */
const reveal = () => {
    centerInScrollParent(hourEl.value);
    centerInScrollParent(minuteEl.value);
};

defineExpose({ reveal });
</script>

<template>
    <div class="flex divide-x divide-border">
        <!-- Hours -->
        <ScrollArea
            class="h-full"
            type="always"
            :aria-label="t('kinetix.picker_hours')"
        >
            <div class="gap-1 p-2 flex flex-col">
                <button
                    v-for="h in hours"
                    :key="`h-${h}`"
                    :ref="(el) => hourRef(el, h)"
                    type="button"
                    :aria-pressed="active && isHour(h)"
                    :aria-current="isNowHour(h) ? 'time' : undefined"
                    :class="timeBtn(active && isHour(h), isNowHour(h))"
                    @click="selectHour(h)"
                >
                    {{ pad(h) }}
                </button>
            </div>
        </ScrollArea>
        <!-- Minutes -->
        <ScrollArea
            class="h-full"
            type="always"
            :aria-label="t('kinetix.picker_minutes')"
        >
            <div class="gap-1 p-2 flex flex-col">
                <button
                    v-for="m in minutes"
                    :key="`m-${m}`"
                    :ref="(el) => minuteRef(el, m)"
                    type="button"
                    :aria-pressed="active && minute === m"
                    :aria-current="isNowMinute(m) ? 'time' : undefined"
                    :class="timeBtn(active && minute === m, isNowMinute(m))"
                    @click="selectMinute(m)"
                >
                    {{ pad(m) }}
                </button>
            </div>
        </ScrollArea>
        <!-- AM/PM (12h only) -->
        <ScrollArea v-if="hour12" class="h-full">
            <div class="gap-1 p-2 flex flex-col">
                <button
                    v-for="meridiem in ['AM', 'PM'] as const"
                    :key="meridiem"
                    type="button"
                    :aria-pressed="active && isMeridiem(meridiem)"
                    :aria-current="isNowMeridiem(meridiem) ? 'time' : undefined"
                    :class="
                        timeBtn(
                            active && isMeridiem(meridiem),
                            isNowMeridiem(meridiem),
                        )
                    "
                    @click="selectMeridiem(meridiem)"
                >
                    {{ meridiem }}
                </button>
            </div>
        </ScrollArea>
    </div>
</template>
