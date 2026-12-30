<script setup lang="ts">
import { CalendarIcon } from '@lucide/vue';
import {
    PopoverContent,
    PopoverPortal,
    PopoverRoot,
    PopoverTrigger,
} from 'reka-ui';
import { computed, nextTick, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { localeUsesTwelveHourClock } from '@/composables/kinetixZonedTime';
import { useKinetixRegion } from '@/composables/useKinetixRegion';
import { buttonVariants } from '@/composables/useKinetixShadcnVariants';
import {
    useKinetixTimezone,
    zonedNow,
    zonedTodayIso,
} from '@/composables/useKinetixTimezone';
import KinetixButton from './KinetixButton.vue';
import KinetixCalendar from './KinetixCalendar.vue';
import KinetixTimeColumns from './KinetixTimeColumns.vue';
import KinetixTypedPickerTrigger from './KinetixTypedPickerTrigger.vue';
import { cn } from './primitives/cn';

/**
 * Date + time picker: calendar plus scrollable hour/minute (+ AM/PM) columns.
 * Picking a date deliberately does NOT close the popover (unlike the pure
 * DatePicker) — the user still has a time to choose; the footer's **Done** is
 * the explicit dismissal, and **Now** jumps to the current date + time
 * (rounded to `minuteStep`). With `confirm`, every click builds a DRAFT,
 * Done becomes **Apply** (the only thing that emits), and dismissing any
 * other way discards the draft.
 */
const { t } = useI18n();

const props = withDefaults(
    defineProps<{
        /** The field's id: what its label points at. */
        id?: string;
        /** Selected value as an ISO 'Y-m-dTH:i' string (always 24h storage). */
        value?: string | null;
        /** Render a plain native <input type="datetime-local"> instead. */
        native?: boolean;
        /**
         * Type the date and time on the keyboard over a mask, with the
         * picker on a button to the right.
         */
        typed?: boolean;
        /** The typed mask's format (`dd/mm/yyyy HH:mm`); null = the locale's. */
        inputFormat?: string | null;
        /** Bounds, as 'Y-m-d' or 'Y-m-dTH:i'; the calendar honours the date. */
        minValue?: string | null;
        maxValue?: string | null;
        /** 12-hour clock with an AM/PM column; null = the locale's clock. */
        hour12?: boolean | null;
        /**
         * Mark today in the calendar and, while today is the chosen day, the
         * current hour and minute.
         */
        highlightCurrent?: boolean;
        disabled?: boolean;
        /** Overrides the default `kinetix.datetime_placeholder`. */
        placeholder?: string | null;
        locale?: string | null;
        minuteStep?: number;
        /** Commit only on Apply; outside-click/Escape discards the draft. */
        confirm?: boolean;
        /**
         * IANA timezone the Now preset (and the calendar's initial month)
         * reads the clock in. Defaults to the app timezone Kinetix shares
         * (`config('app.timezone')`), then the browser clock.
         */
        timezone?: string | null;
    }>(),
    {
        value: null,
        native: false,
        typed: false,
        inputFormat: null,
        minValue: null,
        maxValue: null,
        hour12: null,
        highlightCurrent: true,
        disabled: false,
        placeholder: null,
        locale: null,
        minuteStep: 5,
        confirm: false,
        timezone: null,
    },
);

const { formatLocale } = useKinetixRegion({ locale: () => props.locale });

const emit = defineEmits<{
    (e: 'update:value', value: string | null): void;
}>();

// The field's wiring (`aria-describedby`, `aria-invalid`) goes on the control
// the label points at — the popover root renders no element of its own.
defineOptions({ inheritAttrs: false });

// Translations written for Laravel mark a variable with a colon, so the ":mm"
// of "hh:mm" reaches the browser as a variable named "mm": give it back.
const TIME_IN_PLACEHOLDER = { mm: ':mm' };

const open = ref(false);
const pad = (n: number) => String(n).padStart(2, '0');
const effectiveTimezone = useKinetixTimezone(() => props.timezone);

// Local selection: what the popover shows/edits. In live mode every change
// also emits; in confirm mode only Apply does.
const selDate = ref<string | null>(null);
const selHour = ref(0); // 24h
const selMinute = ref(0);

const seedFromValue = () => {
    selDate.value = props.value ? props.value.slice(0, 10) : null;
    selHour.value = Number(props.value?.slice(11, 13) ?? '0') || 0;
    selMinute.value = Number(props.value?.slice(14, 16) ?? '0') || 0;
};

const clock12 = computed(
    () => props.hour12 ?? localeUsesTwelveHourClock(formatLocale.value),
);

const formatted = computed(() => {
    if (!props.value) {
        return null;
    }

    const [y, m, d] = props.value.slice(0, 10).split('-').map(Number);
    const h = Number(props.value.slice(11, 13)) || 0;
    const min = Number(props.value.slice(14, 16)) || 0;

    return new Date(y, m - 1, d, h, min).toLocaleString(formatLocale.value, {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        hour12: clock12.value,
    });
});

const todayIso = () => zonedTodayIso(effectiveTimezone.value);

const commit = () =>
    emit(
        'update:value',
        `${selDate.value ?? todayIso()}T${pad(selHour.value)}:${pad(selMinute.value)}`,
    );

const select = (date: string | null, h: number, m: number) => {
    selDate.value = date ?? todayIso();
    selHour.value = h;
    selMinute.value = m;

    if (!props.confirm) {
        commit();
    }
};

const onDateSelect = (date: string | null) => {
    if (date) {
        select(date, selHour.value, selMinute.value);
    }
};

const onTimeSelect = (h: number, m: number) => select(selDate.value, h, m);

const columns = ref<InstanceType<typeof KinetixTimeColumns> | null>(null);
// The clock when the popover opened: its hour and minute are marked while
// the chosen day (or none yet) is today.
const openedAt = ref<{ today: string; hour: number; minute: number } | null>(
    null,
);
const now = computed(() =>
    openedAt.value &&
    (selDate.value ?? openedAt.value.today) === openedAt.value.today
        ? { hour: openedAt.value.hour, minute: openedAt.value.minute }
        : null,
);

/**
 * Current date + time in the effective timezone (app timezone by default),
 * rounded to the nearest `minuteStep`.
 */
const setNow = () => {
    const now = zonedNow(effectiveTimezone.value);
    let m = Math.round(now.minute / props.minuteStep) * props.minuteStep;
    let h = now.hour;
    let date = `${now.year}-${pad(now.month)}-${pad(now.day)}`;

    if (m >= 60) {
        m = 0;
        h = h + 1;

        if (h >= 24) {
            // Rounding past midnight rolls the DATE too, not just the hour.
            h = 0;
            const next = new Date(now.year, now.month - 1, now.day + 1);
            date = `${next.getFullYear()}-${pad(next.getMonth() + 1)}-${pad(next.getDate())}`;
        }
    }

    select(date, h, m);
    nextTick(() => columns.value?.reveal());
};

/** Done in live mode just dismisses; Apply in confirm mode is THE commit. */
const done = () => {
    if (props.confirm && selDate.value !== null) {
        commit();
    }

    open.value = false;
};

watch(open, (isOpen) => {
    if (isOpen) {
        // (Re)seed the draft from the committed value — an abandoned confirm
        // draft must not leak into the next opening.
        seedFromValue();

        const clock = zonedNow(effectiveTimezone.value);
        openedAt.value = props.highlightCurrent
            ? { today: todayIso(), hour: clock.hour, minute: clock.minute }
            : null;

        if (selDate.value != null) {
            nextTick(() => columns.value?.reveal());
        }
    }
});
</script>

<template>
    <input
        v-bind="$attrs"
        :id="id"
        v-if="native"
        type="datetime-local"
        :value="value"
        :disabled="disabled"
        @input="
            emit(
                'update:value',
                ($event.target as HTMLInputElement).value || null,
            )
        "
    />

    <PopoverRoot v-else v-model:open="open">
        <KinetixTypedPickerTrigger
            v-if="typed"
            v-bind="$attrs"
            :id="id"
            kind="datetime"
            :value="value"
            :format="inputFormat"
            :locale="formatLocale"
            :hour12="clock12"
            :disabled="disabled"
            :min-value="minValue"
            :max-value="maxValue"
            :button-label="t('kinetix.pick_date_time')"
            @update:value="emit('update:value', $event)"
        />
        <!-- as-child: the trigger is our button, so it keeps the id its label points at. -->
        <PopoverTrigger v-else as-child>
            <button
                v-bind="{ ...$attrs, ...(id ? { id } : {}) }"
                type="button"
                :disabled="disabled"
                :class="
                    cn(
                        buttonVariants({ variant: 'outline' }),
                        'font-normal w-full touch-manipulation justify-start text-left',
                        !value && 'text-muted-foreground',
                    )
                "
            >
                <CalendarIcon class="mr-2 h-4 w-4" />
                {{
                    formatted ??
                    placeholder ??
                    t('kinetix.datetime_placeholder', TIME_IN_PLACEHOLDER)
                }}
            </button>
        </PopoverTrigger>
        <PopoverPortal>
            <PopoverContent
                align="start"
                :side-offset="4"
                class="p-0 shadow-md data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0 data-[state=closed]:zoom-out-95 data-[state=open]:zoom-in-95 data-[side=bottom]:slide-in-from-top-2 data-[side=left]:slide-in-from-right-2 data-[side=right]:slide-in-from-left-2 data-[side=top]:slide-in-from-bottom-2 z-[var(--kinetix-z-popover,120)] w-auto rounded-md border border-border bg-popover outline-none"
            >
                <!-- Stacked on mobile the panel can exceed the viewport, so it
                     caps at 80dvh and scrolls internally instead of clipping. -->
                <div
                    class="sm:max-h-none sm:overflow-visible max-h-[min(80dvh,560px)] overflow-y-auto"
                >
                    <div class="sm:flex">
                        <KinetixCalendar
                            class="border-0"
                            :value="selDate"
                            :timezone="timezone"
                            :locale="formatLocale"
                            :highlight-current="highlightCurrent"
                            :min-value="minValue?.slice(0, 10) ?? null"
                            :max-value="maxValue?.slice(0, 10) ?? null"
                            @update:value="onDateSelect"
                        />
                        <KinetixTimeColumns
                            ref="columns"
                            class="sm:border-t-0 sm:border-l h-[260px] border-t border-border"
                            :hour="selHour"
                            :minute="selMinute"
                            :hour12="clock12"
                            :minute-step="minuteStep"
                            :active="selDate != null"
                            :now="now"
                            @select="onTimeSelect"
                        />
                    </div>
                </div>

                <!-- Footer: Now preset + explicit dismiss/commit -->
                <div
                    class="gap-2 p-2 flex items-center justify-between border-t border-border"
                >
                    <KinetixButton variant="ghost" size="sm" @click="setNow">
                        {{ t('kinetix.picker_now') }}
                    </KinetixButton>
                    <KinetixButton size="sm" @click="done">
                        {{
                            confirm
                                ? t('kinetix.apply')
                                : t('kinetix.picker_done')
                        }}
                    </KinetixButton>
                </div>
            </PopoverContent>
        </PopoverPortal>
    </PopoverRoot>
</template>
