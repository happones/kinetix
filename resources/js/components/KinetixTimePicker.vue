<script setup lang="ts">
import { Clock } from '@lucide/vue';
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
import {
    buttonVariants,
    inputClass,
} from '@/composables/useKinetixShadcnVariants';
import { useKinetixTimezone, zonedNow } from '@/composables/useKinetixTimezone';
import KinetixButton from './KinetixButton.vue';
import KinetixTimeColumns from './KinetixTimeColumns.vue';
import KinetixTypedPickerTrigger from './KinetixTypedPickerTrigger.vue';
import { cn } from './primitives/cn';

/**
 * Time-only picker. Renders an input-style trigger that opens a popover with
 * scrollable hour/minute (+ AM/PM) columns, or a native <input type="time">
 * when `native`. Value is a 24-hour 'H:i' string (e.g. "14:30"). The clock
 * follows `locale` (12-hour with AM/PM in `en-US`, 24-hour in `es`) unless
 * `hour12` says which. The current hour and minute are marked
 * (`highlightCurrent`), read in `timezone`.
 *
 * A footer offers **Now** (current time, rounded to `minuteStep`) and **Done**
 * (explicit way to dismiss — a multi-part picker should never rely on
 * outside-click alone). With `confirm`, clicks build a DRAFT instead of
 * committing live, Done becomes **Apply** (the only thing that emits), and
 * dismissing any other way discards the draft.
 */
const props = withDefaults(
    defineProps<{
        /** The field's id: what its label points at. */
        id?: string;
        /**
         * Names the control when no `<label>` points at it (a row of pickers);
         * the chosen time is read after it.
         */
        ariaLabel?: string | null;
        value?: string | null;
        native?: boolean;
        /**
         * Type the time on the keyboard over a mask, with the clock on a
         * button to the right.
         */
        typed?: boolean;
        /** The typed mask's format (`HH:mm`, `hh:mm a`); null = the clock's. */
        inputFormat?: string | null;
        /** 12-hour clock with AM/PM; null = the locale's clock. */
        hour12?: boolean | null;
        /** BCP-47 locale whose clock is used when `hour12` is null. */
        locale?: string | null;
        /** Mark the current hour and minute in the columns. */
        highlightCurrent?: boolean;
        disabled?: boolean;
        placeholder?: string | null;
        minuteStep?: number;
        /** Commit only on Apply; outside-click/Escape discards the draft. */
        confirm?: boolean;
        /**
         * IANA timezone the Now preset reads the clock in. Defaults to the
         * app timezone Kinetix shares (`config('app.timezone')`), falling
         * back to the browser clock outside an Inertia app.
         */
        timezone?: string | null;
    }>(),
    {
        value: null,
        native: false,
        typed: false,
        inputFormat: null,
        hour12: null,
        locale: null,
        highlightCurrent: true,
        disabled: false,
        placeholder: null,
        minuteStep: 5,
        confirm: false,
        timezone: null,
        ariaLabel: null,
    },
);

const { formatLocale } = useKinetixRegion({ locale: () => props.locale });

const emit = defineEmits<{ (e: 'update:value', value: string | null): void }>();

// The field's wiring (`aria-describedby`, `aria-invalid`) goes on the control
// the label points at — the popover root renders no element of its own.
defineOptions({ inheritAttrs: false });

const { t } = useI18n();
const open = ref(false);
const pad = (n: number) => String(n).padStart(2, '0');
const effectiveTimezone = useKinetixTimezone(() => props.timezone);

const hasValue = computed(() => props.value != null && props.value !== '');

// Local selection: what the popover shows/edits. In live mode every change
// also emits; in confirm mode only Apply does.
const selHour = ref(0); // 24h
const selMinute = ref(0);
const touched = ref(false);

const seedFromValue = () => {
    selHour.value = Number(props.value?.slice(0, 2) ?? '0') || 0;
    selMinute.value = Number(props.value?.slice(3, 5) ?? '0') || 0;
    touched.value = hasValue.value;
};

const clock12 = computed(
    () => props.hour12 ?? localeUsesTwelveHourClock(formatLocale.value),
);

const accessibleName = computed(() =>
    props.ariaLabel
        ? `${props.ariaLabel}, ${formatted.value ?? props.placeholder ?? t('kinetix.pick_time')}`
        : undefined,
);

const formatted = computed(() => {
    if (!hasValue.value) {
        return null;
    }

    const h = Number(props.value?.slice(0, 2) ?? '0') || 0;
    const m = Number(props.value?.slice(3, 5) ?? '0') || 0;

    return clock12.value
        ? `${pad(h % 12 || 12)}:${pad(m)} ${h >= 12 ? 'PM' : 'AM'}`
        : `${pad(h)}:${pad(m)}`;
});

const commit = () =>
    emit('update:value', `${pad(selHour.value)}:${pad(selMinute.value)}`);

const select = (h: number, m: number) => {
    selHour.value = h;
    selMinute.value = m;
    touched.value = true;

    if (!props.confirm) {
        commit();
    }
};

/**
 * Current time in the effective timezone (app timezone by default), rounded
 * to the nearest `minuteStep` (carrying into the hour).
 */
const nowParts = (): { h: number; m: number } => {
    const now = zonedNow(effectiveTimezone.value);
    let m = Math.round(now.minute / props.minuteStep) * props.minuteStep;
    let h = now.hour;

    if (m >= 60) {
        m = 0;
        h = (h + 1) % 24;
    }

    return { h, m };
};

const columns = ref<InstanceType<typeof KinetixTimeColumns> | null>(null);
// Where the clock is, read when the popover opens (not live: the columns
// don't move under the reader's pointer).
const now = ref<{ hour: number; minute: number } | null>(null);

const setNow = () => {
    const { h, m } = nowParts();
    select(h, m);
    nextTick(() => columns.value?.reveal());
};

/** Done in live mode just dismisses; Apply in confirm mode is THE commit. */
const done = () => {
    if (props.confirm && touched.value) {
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
        now.value = props.highlightCurrent
            ? { hour: clock.hour, minute: clock.minute }
            : null;

        if (hasValue.value) {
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
        type="time"
        :aria-label="ariaLabel ?? undefined"
        :value="value"
        :disabled="disabled"
        :class="inputClass"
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
            kind="time"
            :aria-label="ariaLabel ?? undefined"
            :value="value"
            :format="inputFormat"
            :locale="formatLocale"
            :hour12="clock12"
            :disabled="disabled"
            :icon="Clock"
            :button-label="t('kinetix.pick_time')"
            @update:value="emit('update:value', $event)"
        />
        <!-- as-child: the trigger is our button, so it keeps the id its label points at. -->
        <PopoverTrigger v-else as-child>
            <button
                v-bind="{ ...$attrs, ...(id ? { id } : {}) }"
                type="button"
                :aria-label="accessibleName"
                :disabled="disabled"
                :class="
                    cn(
                        buttonVariants({ variant: 'outline' }),
                        // A container: in a narrow slot (a row of pickers on
                        // a phone) the clock icon gives its room to the time.
                        'font-normal min-w-0 @container w-full touch-manipulation justify-start overflow-hidden text-left',
                        !hasValue && 'text-muted-foreground',
                    )
                "
            >
                <Clock class="mr-2 h-4 w-4 hidden shrink-0 @[7.5rem]:block" />
                {{ formatted ?? placeholder ?? t('kinetix.pick_time') }}
            </button>
        </PopoverTrigger>
        <PopoverPortal>
            <PopoverContent
                align="start"
                :side-offset="4"
                class="p-0 shadow-md data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0 data-[state=closed]:zoom-out-95 data-[state=open]:zoom-in-95 data-[side=bottom]:slide-in-from-top-2 data-[side=left]:slide-in-from-right-2 data-[side=right]:slide-in-from-left-2 data-[side=top]:slide-in-from-bottom-2 z-[var(--kinetix-z-popover,120)] w-auto origin-(--reka-popover-content-transform-origin) rounded-md border border-border bg-popover outline-none"
            >
                <KinetixTimeColumns
                    ref="columns"
                    class="h-[220px]"
                    :hour="selHour"
                    :minute="selMinute"
                    :hour12="clock12"
                    :minute-step="minuteStep"
                    :active="touched"
                    :now="now"
                    @select="select"
                />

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
