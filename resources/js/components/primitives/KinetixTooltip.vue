<script setup lang="ts">
import {
    TooltipArrow,
    TooltipContent,
    TooltipPortal,
    TooltipProvider,
    TooltipRoot,
    TooltipTrigger,
} from 'reka-ui';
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
withDefaults(
    defineProps<{
        text?: string | null;
        side?: 'top' | 'right' | 'bottom' | 'left';
        /** The text is the control's own name: don't announce it twice. */
        label?: boolean;
    }>(),
    { text: null, side: 'top', label: false },
);
</script>

<template>
    <slot v-if="!text" />
    <!-- Keyboard focus only: a dialog closed with the mouse gives focus back
         to its button, and the hint must not pop up there. -->
    <TooltipProvider v-else :delay-duration="300" ignore-non-keyboard-focus>
        <TooltipRoot>
            <TooltipTrigger as-child>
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
