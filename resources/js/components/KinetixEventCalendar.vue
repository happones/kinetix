<script setup lang="ts">
import { getLocalTimeZone } from '@internationalized/date';
import type { CalendarDate } from '@internationalized/date';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed, nextTick, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { KINETIX_DRAG_SOURCE_CLASS } from '@/composables/kinetixDragStyles';
import { useKinetixCalendarEventDetails } from '@/composables/useKinetixCalendarEventDetails';
import { useKinetixCalendarEventMove } from '@/composables/useKinetixCalendarEventMove';
import { useKinetixCalendarEventResize } from '@/composables/useKinetixCalendarEventResize';
import { useKinetixCalendarGrids } from '@/composables/useKinetixCalendarGrids';
import { useKinetixCalendarNavigation } from '@/composables/useKinetixCalendarNavigation';
import { useKinetixRegion } from '@/composables/useKinetixRegion';
import { buttonVariants } from '@/composables/useKinetixShadcnVariants';
import type {
    KinetixCalendarData,
    KinetixCalendarEvent,
    KinetixCalendarEventDisplay,
    KinetixCalendarView,
    KinetixSheetSide,
} from '@/types/kinetix';
import CalendarEventDetails from './Calendar/CalendarEventDetails.vue';
import CalendarResizeHandle from './Calendar/CalendarResizeHandle.vue';
import KinetixConfirmModal from './KinetixConfirmModal.vue';
import KinetixDropGhost from './KinetixDropGhost.vue';
import KinetixTooltip from './primitives/KinetixTooltip.vue';

let calendarUid = 0;

/**
 * An event calendar (scheduler): month/week/day views over events from any
 * Eloquent model. Events are absolute-instant ISO datetimes — this component
 * re-renders them in `timezone` (or `calendar.timezone`, the server's
 * resolved default) via `@internationalized/date`, so placement is correct
 * regardless of the viewing browser's own local timezone.
 *
 * `views` opts into the switcher (default month-only, unchanged from before).
 * `Calendar::moveable()` lets events be dragged to another day or slot, and
 * `Calendar::resizable()` lets their end edge be dragged to a new end.
 * Clicking an event opens a built-in details modal/sheet (`eventDisplay`) —
 * set `showEventDetails="false"` to rely purely on `@event-click`.
 *
 * Grid geometry, navigation, and event-details state live in dedicated
 * composables (`useKinetixCalendar*`); this component wires them to the view
 * and owns the timezone-sensitive scroll-to-now behaviour.
 */
const props = withDefaults(
    defineProps<{
        calendar: KinetixCalendarData;
        /** First day of the week: 0=Sun … 6=Sat (default Monday). */
        weekStartsOn?: number;
        locale?: string | null;
        /** Overrides `calendar.timezone` (e.g. the viewer's own browser zone). */
        timezone?: string | null;
        /** Which views are available; a switcher shows once more than one. */
        views?: KinetixCalendarView[];
        /** Controlled active view (v-model:view). Defaults to `views[0]`. */
        view?: KinetixCalendarView;
        /**
         * Which month/week/day to show initially (ISO 'Y-MM-DD'), e.g. for
         * deep-linking to a specific date. Defaults to today.
         */
        anchorDate?: string | null;
        /** First visible hour in week/day views (0-23). */
        startHour?: number;
        /** Last visible hour, exclusive, in week/day views (1-24). */
        endHour?: number;
        /** How a clicked event's details are presented. */
        eventDisplay?: KinetixCalendarEventDisplay;
        /** Which edge the sheet slides from, when eventDisplay="sheet". */
        sheetSide?: KinetixSheetSide;
        /** Set false to suppress the built-in popup and rely on @event-click. */
        showEventDetails?: boolean;
    }>(),
    {
        weekStartsOn: 1,
        locale: null,
        timezone: null,
        views: () => ['month'],
        view: undefined,
        anchorDate: null,
        startHour: 0,
        endHour: 24,
        eventDisplay: 'modal',
        sheetSide: 'right',
        showEventDetails: true,
    },
);

const emit = defineEmits<{
    (e: 'event-click', event: KinetixCalendarData['events'][number]): void;
    (e: 'day-click', date: string): void;
    (e: 'slot-click', dateTime: string): void;
    (e: 'update:view', view: KinetixCalendarView): void;
    (
        e: 'event-moved',
        event: KinetixCalendarData['events'][number],
        newStart: string,
    ): void;
    (
        e: 'event-resized',
        event: KinetixCalendarData['events'][number],
        newEnd: string,
    ): void;
}>();

const { t } = useI18n();
// The app's language in its region, unless the host names a locale.
const { formatLocale: locale } = useKinetixRegion({
    locale: () => props.locale,
});
const tz = computed(
    () => props.timezone || props.calendar.timezone || getLocalTimeZone(),
);

// Unique per calendar instance, so several calendars on a page keep their own
// sr-only instructions element as each event's aria-describedby target.
const moveHintId = `kinetix-calendar-hint-${++calendarUid}`;

const {
    activeView,
    anchor,
    todayKey,
    monthLabel,
    weekdays,
    prevAriaLabel,
    nextAriaLabel,
    setActiveView,
    shiftAnchor,
    goToToday,
} = useKinetixCalendarNavigation({
    weekStartsOn: () => props.weekStartsOn,
    locale: () => locale.value,
    tz: () => tz.value,
    views: () => props.views,
    initialView: props.view ?? props.views[0],
    anchorDate: () => props.anchorDate,
    onViewChange: (v) => emit('update:view', v),
});

// Drag-and-drop rescheduling (opt-in server-side via Calendar::moveable()).
// The grids render from the composable's optimistic event copy so a dropped
// event lands in its new cell immediately.
const weekScrollRef = ref<HTMLElement | null>(null);
const hourlyGridRef = ref<HTMLElement | null>(null);

const {
    localEvents,
    canMove,
    patchEvent,
    saveEvent,
    draggingEvent,
    draggingEventId,
    dropTarget,
    onEventDragStart,
    onEventDragEnd,
    onDropKeyOver,
    onDropKeyDrop,
    onEventPointerDown,
    onEventKeydown,
    slotDropKey,
    dayDropKey,
} = useKinetixCalendarEventMove({
    calendar: () => props.calendar,
    tz: () => tz.value,
    locale: () => locale.value,
    activeView: () => activeView.value,
    scrollContainer: () => weekScrollRef.value,
    onMoved: (event, newStart) => emit('event-moved', event, newStart),
});

// Resizing by the end edge (opt-in server-side via Calendar::resizable()),
// previewed and saved through the same optimistic event copy.
const { canResize, resizingEventId, onResizePointerDown, onResizeKeydown } =
    useKinetixCalendarEventResize({
        calendar: () => props.calendar,
        tz: () => tz.value,
        locale: () => locale.value,
        activeView: () => activeView.value,
        startHour: () => props.startHour,
        endHour: () => props.endHour,
        hourlyGrid: () => hourlyGridRef.value,
        preview: (event, end) =>
            patchEvent(event, end === null ? null : { end }),
        save: (event, end) =>
            saveEvent(
                event,
                { end },
                {
                    endpoint: 'calendar-resize',
                    body: { end },
                    failMessage: t('kinetix.calendar_resize_failed'),
                },
            ),
        onResized: (event, newEnd) => emit('event-resized', event, newEnd),
    });

// Either write marks the cells as targets and gives events their
// screen-reader instructions.
const canEdit = computed(() => canMove.value || canResize.value);

const keyboardHint = computed(() => {
    if (canMove.value && canResize.value) {
        return t('kinetix.calendar_keyboard_hint_move_resize');
    }

    return canResize.value
        ? t('kinetix.calendar_keyboard_hint_resize')
        : t('kinetix.calendar_keyboard_hint');
});

/** Alt+Shift+arrows resize on a resizable calendar; Alt+arrows move. */
function onChipKeydown(
    event: KinetixCalendarEvent,
    keyboardEvent: KeyboardEvent,
): void {
    if (!onResizeKeydown(event, keyboardEvent)) {
        onEventKeydown(event, keyboardEvent);
    }
}

/** Dragging an event's end handle never also drags the event itself. */
function onChipDragStart(
    event: KinetixCalendarEvent,
    dragEvent: DragEvent,
): void {
    if (resizingEventId.value !== null) {
        dragEvent.preventDefault();

        return;
    }

    onEventDragStart(event);
}

const {
    monthGrid,
    hours,
    gridContentHeight,
    dayColumns,
    nowIndicator,
    formatHourLabel,
    slotInstant,
    endsOn,
} = useKinetixCalendarGrids({
    anchor: () => anchor.value,
    activeView: () => activeView.value,
    events: () => localEvents.value,
    tz: () => tz.value,
    locale: () => locale.value,
    weekStartsOn: () => props.weekStartsOn,
    startHour: () => props.startHour,
    endHour: () => props.endHour,
    todayKey: () => todayKey.value,
});

const {
    selectedEvent,
    detailsOpen,
    selectedEventActions,
    eventRangeLabel,
    openEvent,
    closeDetails,
    eventActionClass,
    handleEventAction,
    pendingAction,
    isConfirmOpen,
    processing,
    onConfirmAction,
    onCancelAction,
} = useKinetixCalendarEventDetails({
    locale: () => locale.value,
    tz: () => tz.value,
    showEventDetails: () => props.showEventDetails,
    onEventClick: (event) => emit('event-click', event),
    events: () => localEvents.value,
});

// --- Scroll-to-now (owns the hourly grid element) ---------------------------
// Scrolled programmatically so the current time stays in view when switching
// into week/day, rather than defaulting to the top of the hour range.
const HOUR_ROW_PX = 64; // h-16 = 4rem = 64px, matches the hourly grid rows.

function scrollToNow(): void {
    const el = hourlyGridRef.value;

    if (!el || !nowIndicator.value) {
        return;
    }

    const totalHeightPx = hours.value.length * HOUR_ROW_PX;
    const targetPx = (nowIndicator.value.topPct / 100) * totalHeightPx;

    // Leave a third of the viewport above "now" for context.
    el.scrollTop = Math.max(0, targetPx - el.clientHeight / 3);
}

const isTimeGridView = (view: KinetixCalendarView): boolean =>
    view === 'week' || view === 'day';

function setView(v: KinetixCalendarView): void {
    setActiveView(v);

    if (isTimeGridView(v)) {
        nextTick(() => scrollToNow());
    }
}

function goToday(): void {
    goToToday();

    if (isTimeGridView(activeView.value)) {
        nextTick(() => scrollToNow());
    }
}

function onSlotClick(date: CalendarDate, hour: number): void {
    emit('slot-click', slotInstant(date, hour));
}

onMounted(() => {
    if (isTimeGridView(activeView.value)) {
        nextTick(() => scrollToNow());
    }
});
</script>

<template>
    <div class="space-y-4">
        <div class="gap-3 flex flex-wrap items-center justify-between">
            <h2 class="text-lg font-semibold text-foreground">
                {{ calendar.heading ?? monthLabel }}
            </h2>
            <div class="gap-2 flex flex-wrap items-center">
                <div
                    v-if="views.length > 1"
                    class="gap-1 rounded-lg p-1 inline-flex items-center border border-border bg-muted/40"
                    role="group"
                >
                    <button
                        v-for="v in views"
                        :key="v"
                        type="button"
                        class="px-2.5 py-1 text-sm font-medium rounded-md transition-colors"
                        :class="
                            activeView === v
                                ? 'shadow-sm bg-background text-foreground'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="setView(v)"
                    >
                        {{ t(`kinetix.calendar_view_${v}`) }}
                    </button>
                </div>

                <div class="gap-1 flex items-center">
                    <button
                        type="button"
                        :class="
                            buttonVariants({ variant: 'outline', size: 'sm' })
                        "
                        @click="goToday"
                    >
                        {{ t('kinetix.calendar_today') }}
                    </button>
                    <KinetixTooltip label :text="prevAriaLabel">
                        <button
                            type="button"
                            :class="
                                buttonVariants({
                                    variant: 'outline',
                                    size: 'icon-sm',
                                })
                            "
                            :aria-label="prevAriaLabel"
                            @click="shiftAnchor(-1)"
                        >
                            <ChevronLeft class="size-4" />
                        </button>
                    </KinetixTooltip>
                    <KinetixTooltip label :text="nextAriaLabel">
                        <button
                            type="button"
                            :class="
                                buttonVariants({
                                    variant: 'outline',
                                    size: 'icon-sm',
                                })
                            "
                            :aria-label="nextAriaLabel"
                            @click="shiftAnchor(1)"
                        >
                            <ChevronRight class="size-4" />
                        </button>
                    </KinetixTooltip>
                </div>
            </div>
        </div>

        <div
            v-if="calendar.heading"
            class="text-sm font-medium text-muted-foreground"
        >
            {{ monthLabel }}
        </div>

        <!-- Screen-reader instructions moveable/resizable events point at (aria-describedby). -->
        <p v-if="canEdit" :id="moveHintId" class="sr-only">
            {{ keyboardHint }}
        </p>

        <!-- ===== Month view ===== -->
        <div
            v-if="activeView === 'month'"
            class="rounded-lg overflow-hidden border border-border"
        >
            <div class="grid grid-cols-7 border-b border-border bg-muted/40">
                <div
                    v-for="wd in weekdays"
                    :key="wd"
                    class="px-2 py-2 text-xs font-medium text-center text-muted-foreground"
                >
                    {{ wd }}
                </div>
            </div>

            <div class="grid grid-cols-7">
                <div
                    v-for="cell in monthGrid"
                    :key="cell.date"
                    class="min-h-24 p-1 border-r border-b border-border transition-colors [&:nth-child(7n)]:border-r-0"
                    :class="
                        dropTarget === dayDropKey(cell.date)
                            ? 'bg-accent/60 ring-1 ring-primary/40 ring-inset'
                            : cell.inMonth
                              ? ''
                              : 'bg-muted/20'
                    "
                    :data-calendar-drop="canEdit ? dayDropKey(cell.date) : null"
                    @click="emit('day-click', cell.date)"
                    @dragover.prevent="onDropKeyOver(dayDropKey(cell.date))"
                    @drop.prevent="onDropKeyDrop(dayDropKey(cell.date))"
                >
                    <div
                        class="mb-1 h-6 w-6 text-xs flex items-center justify-center rounded-full"
                        :class="
                            cell.isToday
                                ? 'font-semibold bg-primary text-primary-foreground'
                                : cell.inMonth
                                  ? 'text-foreground'
                                  : 'text-muted-foreground'
                        "
                    >
                        {{ cell.day }}
                    </div>

                    <div class="space-y-1">
                        <button
                            v-for="event in cell.events.slice(0, 3)"
                            :key="String(event.id)"
                            type="button"
                            class="group rounded px-1.5 py-0.5 text-xs text-white relative block w-full truncate text-left"
                            :class="[
                                resizingEventId === event.id
                                    ? 'ring-2 ring-ring'
                                    : '',
                                canMove
                                    ? 'cursor-grab active:cursor-grabbing'
                                    : '',
                                draggingEventId != null
                                    ? 'pointer-events-none'
                                    : '',
                                draggingEventId != null &&
                                draggingEventId === event.id
                                    ? KINETIX_DRAG_SOURCE_CLASS
                                    : '',
                            ]"
                            :style="{
                                backgroundColor: event.color ?? '#3b82f6',
                            }"
                            :draggable="canMove"
                            :data-calendar-event="event.id"
                            :aria-describedby="canEdit ? moveHintId : undefined"
                            @click.stop="openEvent(event)"
                            @dragstart="(e) => onChipDragStart(event, e)"
                            @dragend="onEventDragEnd"
                            @pointerdown="(e) => onEventPointerDown(event, e)"
                            @keydown="(e) => onChipKeydown(event, e)"
                        >
                            {{ event.title }}
                            <CalendarResizeHandle
                                v-if="canResize && endsOn(event, cell.date)"
                                axis="day"
                                @start="
                                    (e) =>
                                        onResizePointerDown(
                                            event,
                                            'day',
                                            cell.date,
                                            e,
                                        )
                                "
                            />
                        </button>
                        <p
                            v-if="cell.events.length > 3"
                            class="px-1 text-[11px] text-muted-foreground"
                        >
                            {{
                                t('kinetix.calendar_more', {
                                    count: cell.events.length - 3,
                                })
                            }}
                        </p>

                        <KinetixDropGhost
                            v-if="
                                draggingEvent &&
                                dropTarget === dayDropKey(cell.date)
                            "
                            compact
                            :label="draggingEvent.title"
                        />
                    </div>
                </div>
            </div>
        </div>

        <!-- ===== Week / day view (hourly grid) ===== -->
        <div v-else class="rounded-lg overflow-hidden border border-border">
            <div ref="weekScrollRef" class="overflow-x-auto">
                <div class="min-w-[40rem]">
                    <!-- Day headers -->
                    <div
                        class="flex border-b border-border bg-muted/40"
                        :style="{
                            paddingLeft: activeView === 'week' ? '3.5rem' : '0',
                        }"
                    >
                        <div
                            v-for="col in dayColumns"
                            :key="col.key"
                            class="px-2 py-2 text-xs font-medium flex-1 text-center"
                            :class="
                                col.isToday
                                    ? 'text-primary'
                                    : 'text-muted-foreground'
                            "
                        >
                            {{ col.label }}
                        </div>
                    </div>

                    <!-- All-day banner -->
                    <div
                        v-if="dayColumns.some((c) => c.allDayEvents.length)"
                        class="py-1 flex border-b border-border"
                    >
                        <div
                            v-if="activeView === 'week'"
                            class="w-14 pr-2 pt-0.5 shrink-0 text-right text-[10px] text-muted-foreground"
                        >
                            {{ t('kinetix.calendar_all_day') }}
                        </div>
                        <div
                            v-for="col in dayColumns"
                            :key="`allday-${col.key}`"
                            class="min-w-0 space-y-0.5 px-1 rounded flex-1 transition-colors"
                            :class="
                                dropTarget === dayDropKey(col.key)
                                    ? 'bg-accent/60 ring-1 ring-primary/40 ring-inset'
                                    : ''
                            "
                            :data-calendar-drop="
                                canEdit ? dayDropKey(col.key) : null
                            "
                            @dragover.prevent="
                                onDropKeyOver(dayDropKey(col.key))
                            "
                            @drop.prevent="onDropKeyDrop(dayDropKey(col.key))"
                        >
                            <button
                                v-for="event in col.allDayEvents"
                                :key="String(event.id)"
                                type="button"
                                class="group rounded px-1.5 py-0.5 text-xs text-white relative block w-full truncate text-left"
                                :class="[
                                    resizingEventId === event.id
                                        ? 'ring-2 ring-ring'
                                        : '',
                                    canMove
                                        ? 'cursor-grab active:cursor-grabbing'
                                        : '',
                                    draggingEventId != null
                                        ? 'pointer-events-none'
                                        : '',
                                    draggingEventId != null &&
                                    draggingEventId === event.id
                                        ? KINETIX_DRAG_SOURCE_CLASS
                                        : '',
                                ]"
                                :style="{
                                    backgroundColor: event.color ?? '#3b82f6',
                                }"
                                :draggable="canMove"
                                :data-calendar-event="event.id"
                                :aria-describedby="
                                    canEdit ? moveHintId : undefined
                                "
                                @click.stop="openEvent(event)"
                                @dragstart="(e) => onChipDragStart(event, e)"
                                @dragend="onEventDragEnd"
                                @pointerdown="
                                    (e) => onEventPointerDown(event, e)
                                "
                                @keydown="(e) => onChipKeydown(event, e)"
                            >
                                {{ event.title }}
                                <CalendarResizeHandle
                                    v-if="canResize && endsOn(event, col.key)"
                                    axis="day"
                                    @start="
                                        (e) =>
                                            onResizePointerDown(
                                                event,
                                                'day',
                                                col.key,
                                                e,
                                            )
                                    "
                                />
                            </button>

                            <KinetixDropGhost
                                v-if="
                                    draggingEvent &&
                                    dropTarget === dayDropKey(col.key)
                                "
                                compact
                                :label="draggingEvent.title"
                            />
                        </div>
                    </div>

                    <!-- Hourly grid -->
                    <div
                        ref="hourlyGridRef"
                        class="flex max-h-[36rem] overflow-y-auto"
                    >
                        <div
                            class="w-14 left-0 sticky z-10 shrink-0 bg-background"
                        >
                            <div
                                v-for="h in hours"
                                :key="h"
                                class="h-16 pr-2 text-right text-[11px] text-muted-foreground"
                            >
                                {{ formatHourLabel(h) }}
                            </div>
                        </div>

                        <div
                            v-for="col in dayColumns"
                            :key="col.key"
                            class="min-w-0 relative flex-1 border-l border-border"
                            :class="col.isToday ? 'bg-primary/5' : ''"
                            :style="{ height: gridContentHeight }"
                            :data-calendar-column="col.key"
                        >
                            <button
                                v-for="h in hours"
                                :key="h"
                                type="button"
                                class="h-16 block w-full border-b border-border/60 transition-colors hover:bg-accent/40"
                                :class="
                                    dropTarget === slotDropKey(col.key, h)
                                        ? 'bg-accent/60 ring-1 ring-primary/40 ring-inset'
                                        : ''
                                "
                                :data-calendar-drop="
                                    canEdit ? slotDropKey(col.key, h) : null
                                "
                                :aria-label="`${col.label} ${formatHourLabel(h)}`"
                                @click="onSlotClick(col.date, h)"
                                @dragover.prevent="
                                    onDropKeyOver(slotDropKey(col.key, h))
                                "
                                @drop.prevent="
                                    onDropKeyDrop(slotDropKey(col.key, h))
                                "
                            >
                                <KinetixDropGhost
                                    v-if="
                                        draggingEvent &&
                                        dropTarget === slotDropKey(col.key, h)
                                    "
                                    compact
                                    class="m-1"
                                    :label="draggingEvent.title"
                                />
                            </button>

                            <div
                                v-if="
                                    nowIndicator && col.key === nowIndicator.key
                                "
                                class="left-0 right-0 absolute z-10 h-px bg-destructive"
                                :style="{ top: `${nowIndicator.topPct}%` }"
                            >
                                <span
                                    class="-left-1 size-1.5 absolute -top-[3px] rounded-full bg-destructive"
                                />
                            </div>

                            <button
                                v-for="{
                                    event,
                                    topPct,
                                    heightPct,
                                } in col.timedEvents"
                                :key="String(event.id)"
                                type="button"
                                class="group left-0.5 right-0.5 px-1.5 py-0.5 text-white rounded absolute overflow-hidden text-left text-[11px]"
                                :class="[
                                    resizingEventId === event.id
                                        ? 'z-10 ring-2 ring-ring'
                                        : '',
                                    canMove
                                        ? 'cursor-grab active:cursor-grabbing'
                                        : '',
                                    draggingEventId != null
                                        ? 'pointer-events-none'
                                        : '',
                                    draggingEventId != null &&
                                    draggingEventId === event.id
                                        ? KINETIX_DRAG_SOURCE_CLASS
                                        : '',
                                ]"
                                :style="{
                                    top: `${topPct}%`,
                                    height: `${Math.max(heightPct, 4)}%`,
                                    backgroundColor: event.color ?? '#3b82f6',
                                }"
                                :draggable="canMove"
                                :data-calendar-event="event.id"
                                :aria-describedby="
                                    canEdit ? moveHintId : undefined
                                "
                                @click.stop="openEvent(event)"
                                @dragstart="(e) => onChipDragStart(event, e)"
                                @dragend="onEventDragEnd"
                                @pointerdown="
                                    (e) => onEventPointerDown(event, e)
                                "
                                @keydown="(e) => onChipKeydown(event, e)"
                            >
                                {{ event.title }}
                                <CalendarResizeHandle
                                    v-if="canResize && endsOn(event, col.key)"
                                    axis="time"
                                    @start="
                                        (e) =>
                                            onResizePointerDown(
                                                event,
                                                'time',
                                                col.key,
                                                e,
                                            )
                                    "
                                />
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Event details (modal / sheet) -->
        <CalendarEventDetails
            :event-display="eventDisplay"
            :sheet-side="sheetSide"
            :open="detailsOpen"
            :event="selectedEvent"
            :range-label="eventRangeLabel"
            :actions="selectedEventActions"
            :action-class="eventActionClass"
            @update:open="detailsOpen = $event"
            @close="closeDetails"
            @run-action="handleEventAction"
        />

        <!-- Confirmation modal for event actions that require it -->
        <KinetixConfirmModal
            v-model:open="isConfirmOpen"
            :heading="pendingAction?.modalHeading"
            :description="pendingAction?.modalDescription"
            :icon="pendingAction?.modalIcon"
            :color="pendingAction?.color"
            :submit-label="pendingAction?.modalSubmitActionLabel"
            :cancel-label="pendingAction?.modalCancelActionLabel"
            :processing="processing"
            @confirm="onConfirmAction"
            @cancel="onCancelAction"
        />
    </div>
</template>
