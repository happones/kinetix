<script lang="ts">
/** Every mounted area, so nested ones don't both answer for a control. */
const areas = new WeakSet<Element>();
</script>

<script setup lang="ts">
import {
    TooltipArrow,
    TooltipContent,
    TooltipPortal,
    TooltipProvider,
    TooltipRoot,
    TooltipTrigger,
} from 'reka-ui';
import { onBeforeUnmount, ref, shallowRef, watch } from 'vue';
import { useKinetixFocusIntent } from '@/composables/useKinetixFocusIntent';
import { tooltipContentClass } from '@/composables/useKinetixShadcnVariants';

/**
 * ONE tooltip for every control inside `within` that has a
 * `data-kinetix-tooltip` attribute: same look and timing as `KinetixTooltip`,
 * without mounting one per control. For icon buttons repeated on every row,
 * where a tooltip each adds up.
 *
 *     <div ref="root">
 *         <KinetixSharedTooltip :within="root" />
 *         <button aria-label="Edit" data-kinetix-tooltip>…</button>
 *
 * It shows the control's `aria-label`, or the attribute's value when it has
 * one. The bubble is for sighted people only, so the label is always needed.
 * Inside another area, the nearest one answers for a control.
 */
const props = defineProps<{
    /** The element whose descendants it serves. */
    within: HTMLElement | null;
    /**
     * Render the bubble where this component is instead of in `<body>`: for an
     * area that goes fullscreen (nothing outside it shows) or has its own theme.
     */
    inline?: boolean;
}>();

const ATTRIBUTE = 'data-kinetix-tooltip';
const OPEN_DELAY = 300;
/** Long enough to move onto the bubble, which stays open under the pointer. */
const CLOSE_DELAY = 120;

const anchor = shallowRef<HTMLElement | null>(null);
const text = ref('');
const open = ref(false);

let timer: ReturnType<typeof setTimeout> | undefined;
/** The control the pointer is on, shown or still waiting for the delay. */
let hovered: HTMLElement | null = null;

const { movedByKeyboard } = useKinetixFocusIntent();

function controlOf(target: EventTarget | null): HTMLElement | null {
    const control =
        target instanceof Element
            ? target.closest<HTMLElement>(`[${ATTRIBUTE}]`)
            : null;
    let area: Element | null = control;

    while (area && !areas.has(area)) {
        area = area.parentElement;
    }

    return area === props.within ? control : null;
}

function show(control: HTMLElement): void {
    clearTimeout(timer);

    const value =
        control.getAttribute(ATTRIBUTE) || control.getAttribute('aria-label');

    // The row may have been replaced (a refresh) during the delay.
    if (!value || !control.isConnected) {
        return;
    }

    anchor.value = control;
    text.value = value;
    open.value = true;
}

function hide(): void {
    clearTimeout(timer);
    open.value = false;
}

function hideSoon(): void {
    clearTimeout(timer);
    timer = setTimeout(hide, CLOSE_DELAY);
}

function keepOpen(): void {
    clearTimeout(timer);
}

function onPointerOver(event: PointerEvent): void {
    const control = controlOf(event.target);

    // A pressed button is a drag passing over the other rows' handles.
    if (
        event.pointerType === 'touch' ||
        event.buttons > 0 ||
        control === hovered
    ) {
        return;
    }

    hovered = control;

    if (!control) {
        hideSoon();
    } else if (open.value) {
        show(control);
    } else {
        clearTimeout(timer);
        timer = setTimeout(() => show(control), OPEN_DELAY);
    }
}

function onPointerLeave(): void {
    hovered = null;
    hideSoon();
}

function onFocusIn(event: FocusEvent): void {
    const control = controlOf(event.target);

    if (control && movedByKeyboard() && control.matches(':focus-visible')) {
        show(control);
    }
}

/** A row removed under the pointer fires no leave event. */
function onDocumentPointerMove(): void {
    if (open.value && !anchor.value?.isConnected) {
        hide();
    }
}

function listen(root: HTMLElement, method: 'add' | 'remove'): void {
    const on = `${method}EventListener` as const;

    areas[method === 'add' ? 'add' : 'delete'](root);

    root[on]('pointerover', onPointerOver as EventListener);
    root[on]('pointerleave', onPointerLeave);
    root[on]('pointerdown', hide);
    root[on]('click', hide);
    root[on]('focusin', onFocusIn as EventListener);
    root[on]('focusout', hide);
    root[on]('scroll', hide, true);
    document[on]('pointermove', onDocumentPointerMove);
}

watch(
    () => props.within,
    (root, previous) => {
        if (previous) {
            listen(previous, 'remove');
        }

        if (root) {
            listen(root, 'add');
        }
    },
    { immediate: true },
);

onBeforeUnmount(() => {
    clearTimeout(timer);

    if (props.within) {
        listen(props.within, 'remove');
    }
});
</script>

<template>
    <TooltipProvider>
        <TooltipRoot
            :open="open"
            disable-hoverable-content
            @update:open="(value: boolean) => !value && hide()"
        >
            <TooltipTrigger as-child :reference="anchor ?? undefined">
                <span hidden />
            </TooltipTrigger>
            <TooltipPortal :disabled="inline">
                <TooltipContent
                    :side-offset="6"
                    :collision-padding="8"
                    aria-label=" "
                    :class="['max-w-64', tooltipContentClass]"
                    @pointerenter="keepOpen"
                    @pointerleave="hideSoon"
                >
                    {{ text }}
                    <TooltipArrow class="fill-foreground" />
                </TooltipContent>
            </TooltipPortal>
        </TooltipRoot>
    </TooltipProvider>
</template>
