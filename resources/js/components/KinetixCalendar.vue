<script setup lang="ts">
import { parseDate } from '@internationalized/date';
import type { DateValue } from '@internationalized/date';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import {
    CalendarCell,
    CalendarCellTrigger,
    CalendarGrid,
    CalendarGridBody,
    CalendarGridHead,
    CalendarGridRow,
    CalendarHeadCell,
    CalendarHeader,
    CalendarHeading,
    CalendarNext,
    CalendarPrev,
    CalendarRoot,
} from 'reka-ui';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import {
    buttonVariants,
    pickerCurrentClass,
} from '@/composables/useKinetixShadcnVariants';
import {
    useKinetixTimezone,
    useKinetixToday,
    zonedTodayIso,
} from '@/composables/useKinetixTimezone';
import KinetixTooltip from './primitives/KinetixTooltip.vue';

const props = withDefaults(
    defineProps<{
        /** Selected date as an ISO 'Y-m-d' string. */
        value?: string | null;
        numberOfMonths?: number;
        locale?: string | null;
        weekdayFormat?: 'narrow' | 'short' | 'long' | null;
        fixedWeeks?: boolean;
        minValue?: string | null;
        maxValue?: string | null;
        /**
         * IANA timezone whose "today" decides the initially displayed month
         * when there is no value. Defaults to the app timezone Kinetix shares
         * (`config('app.timezone')`), then the browser clock.
         */
        timezone?: string | null;
        /** Mark today (in `timezone`) with a ring and `aria-current="date"`. */
        highlightCurrent?: boolean;
    }>(),
    {
        value: null,
        numberOfMonths: 1,
        locale: null,
        weekdayFormat: null,
        fixedWeeks: false,
        minValue: null,
        maxValue: null,
        timezone: null,
        highlightCurrent: true,
    },
);

const emit = defineEmits<{
    (e: 'update:value', value: string | null): void;
}>();

const toDateValue = (iso?: string | null): DateValue | undefined => {
    if (!iso) {
        return undefined;
    }

    try {
        // Date-only portion so 'Y-m-dTH:i' datetime values still parse.
        return parseDate(iso.slice(0, 10));
    } catch {
        return undefined;
    }
};

const minDate = computed(() => toDateValue(props.minValue));
const maxDate = computed(() => toDateValue(props.maxValue));

// Bridge an ISO date string ↔ Reka's single DateValue model.
const selected = computed({
    get: () => toDateValue(props.value),
    set: (next) => emit('update:value', next ? next.toString() : null),
});

// With no value, open on "today" AS THE APP TIMEZONE SEES IT — around
// midnight the browser's month can differ from the app's.
const effectiveTimezone = useKinetixTimezone(() => props.timezone);
const initialPlaceholder = computed<DateValue | undefined>(
    () =>
        toDateValue(props.value) ??
        toDateValue(zonedTodayIso(effectiveTimezone.value)),
);
const isToday = useKinetixToday(
    effectiveTimezone,
    () => props.highlightCurrent,
);

const { t } = useI18n();
</script>

<template>
    <CalendarRoot
        v-slot="{ grid, weekDays }"
        v-model="selected"
        :default-placeholder="initialPlaceholder"
        :number-of-months="numberOfMonths"
        :locale="locale || undefined"
        :weekday-format="weekdayFormat || undefined"
        :fixed-weeks="fixedWeeks"
        :min-value="minDate"
        :max-value="maxDate"
        class="p-3 rounded-md border border-border bg-popover"
    >
        <CalendarHeader class="flex items-center justify-between">
            <KinetixTooltip label :text="t('kinetix.calendar_prev')">
                <CalendarPrev
                    :aria-label="t('kinetix.calendar_prev')"
                    :class="
                        buttonVariants({ variant: 'ghost', size: 'icon-sm' }) +
                        ' text-muted-foreground'
                    "
                >
                    <ChevronLeft class="h-4 w-4" />
                </CalendarPrev>
            </KinetixTooltip>
            <CalendarHeading class="text-sm font-medium text-foreground" />
            <KinetixTooltip label :text="t('kinetix.calendar_next')">
                <CalendarNext
                    :aria-label="t('kinetix.calendar_next')"
                    :class="
                        buttonVariants({ variant: 'ghost', size: 'icon-sm' }) +
                        ' text-muted-foreground'
                    "
                >
                    <ChevronRight class="h-4 w-4" />
                </CalendarNext>
            </KinetixTooltip>
        </CalendarHeader>

        <div class="gap-4 pt-3 sm:flex-row sm:gap-4 flex flex-col">
            <CalendarGrid
                v-for="month in grid"
                :key="month.value.toString()"
                class="w-full border-collapse select-none"
            >
                <CalendarGridHead>
                    <CalendarGridRow class="flex">
                        <CalendarHeadCell
                            v-for="day in weekDays"
                            :key="day"
                            class="w-8 font-normal text-center text-[11px] text-muted-foreground"
                        >
                            {{ day }}
                        </CalendarHeadCell>
                    </CalendarGridRow>
                </CalendarGridHead>
                <CalendarGridBody>
                    <CalendarGridRow
                        v-for="(weekDates, index) in month.rows"
                        :key="`week-${index}`"
                        class="mt-1 flex w-full"
                    >
                        <CalendarCell
                            v-for="weekDate in weekDates"
                            :key="weekDate.toString()"
                            :date="weekDate"
                            class="p-0 text-sm relative text-center"
                        >
                            <CalendarCellTrigger
                                :day="weekDate"
                                :month="month.value"
                                :aria-current="
                                    isToday(weekDate, month.value)
                                        ? 'date'
                                        : undefined
                                "
                                :class="
                                    isToday(weekDate, month.value) &&
                                    pickerCurrentClass
                                "
                                class="h-8 w-8 text-sm flex items-center justify-center rounded-md text-foreground hover:bg-accent data-[disabled]:opacity-40 data-[outside-view]:text-muted-foreground/50 data-[selected]:bg-primary data-[selected]:text-primary-foreground"
                            />
                        </CalendarCell>
                    </CalendarGridRow>
                </CalendarGridBody>
            </CalendarGrid>
        </div>
    </CalendarRoot>
</template>
