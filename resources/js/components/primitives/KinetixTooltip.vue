<script setup lang="ts">
import {
    Slot,
    TooltipArrow,
    TooltipContent,
    TooltipPortal,
    TooltipProvider,
    TooltipRoot,
    TooltipTrigger,
} from 'reka-ui';
import { ref } from 'vue';
import { useKinetixFocusIntent } from '@/composables/useKinetixFocusIntent';
import { tooltipContentClass } from '@/composables/useKinetixShadcnVariants';

/**
 * A short hint on hover and keyboard focus for the one element it wraps
 * (which receives the trigger's props, so it should be focusable). Without
 * `text` it renders the element alone.
 *
 * On an icon button, set `label` and keep the button's `aria-label`: the
 * tooltip shows sighted people the name screen readers already announce. Use
 * it instead of the native `title`, which is slow to show, unstyled and never
 * shows on keyboard focus. A disabled button gets no pointer or focus: wrap it
 * in a focusable element that carries the hint. For a control repeated on
 * every row of a table, use one `KinetixSharedTooltip`.
 */
// What a wrapping trigger hands down (a menu's `aria-expanded`, its
// handlers) goes to the control, not to the tooltip.
defineOptions({ inheritAttrs: false });

withDefaults(
    defineProps<{
        text?: string | null;
        side?: 'top' | 'right' | 'bottom' | 'left';
        /** The text is the control's own name: don't announce it twice. */
        label?: boolean;
    }>(),
    { text: null, side: 'top', label: false },
);

const { movedByKeyboard } = useKinetixFocusIntent();

const open = ref(false);
/** True while a `focus` event is being handled: `focusin` comes right after. */
let focusing = false;

function setFocusing(value: boolean): void {
    focusing = value;
}

function setOpen(value: boolean): void {
    open.value = value && !(focusing && !movedByKeyboard());
}
</script>

<template>
    <Slot v-if="!text" v-bind="$attrs"><slot /></Slot>
    <!-- Only focus the person moved with the keyboard: a dialog that focuses
         its first button, or gives focus back when it closes, shows none. -->
    <TooltipProvider v-else :delay-duration="300" ignore-non-keyboard-focus>
        <TooltipRoot :open="open" @update:open="setOpen">
            <TooltipTrigger
                as-child
                v-bind="$attrs"
                @focus.capture="setFocusing(true)"
                @focusin="setFocusing(false)"
            >
                <slot />
            </TooltipTrigger>
            <TooltipPortal>
                <!-- `aria-label` is the text the trigger is described by; a
                     blank one leaves the control with just its name. -->
                <TooltipContent
                    :side="side"
                    :side-offset="6"
                    :collision-padding="8"
                    :aria-label="label ? ' ' : undefined"
                    :class="['max-w-64', tooltipContentClass]"
                >
                    {{ text }}
                    <TooltipArrow class="fill-foreground" />
                </TooltipContent>
            </TooltipPortal>
        </TooltipRoot>
    </TooltipProvider>
</template>
