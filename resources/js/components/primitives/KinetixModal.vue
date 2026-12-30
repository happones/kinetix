<script setup lang="ts">
import { X } from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import {
    hasOpenFloatingLayer,
    useKinetixFocusTrap,
} from '@/composables/useKinetixFocusTrap';
import KinetixTooltip from './KinetixTooltip.vue';
import ScrollArea from './ScrollArea.vue';

/**
 * The shared modal shell, styled after shadcn-vue's new-york-v4 Dialog so
 * every Kinetix modal carries the same design line: `bg-black/80` overlay and
 * panel animating with `fade + zoom-95` over 200ms, `bg-background` panel
 * (rounded-lg border shadow-lg), the v4 close button, and the v4
 * header/footer stacks. Deviations from the registry are deliberate:
 * z-index uses the Kinetix layer scale (never a raw utility), and focus
 * trapping/escape/aria ride on useKinetixFocusTrap.
 *
 * `fullscreen` is the third layout: the panel takes the viewport and hands its
 * remaining height to the body, for content that needs the room (a wide import
 * preview) rather than content that is merely long.
 *
 * The shell is ALWAYS bounded: the fixed wrapper scrolls, so a panel taller
 * than the viewport (a long form) scrolls whole instead of overflowing off
 * screen with its top and bottom unreachable. `scrollBody` is the opt-in for
 * the other layout — header and footer pinned, only the body scrolling, in a
 * shadcn ScrollArea — never the only thing keeping content reachable.
 * `contentScroll` pins them the same way but hands the body the remaining
 * height as a flex column, for content that owns its scroller (a matrix with
 * a sticky header row) and puts its own fixed controls above it.
 *
 * `placement` moves the panel: `center` is the registry's vertically centered
 * dialog; `top` anchors it near the top edge (10vh on ≥sm, centered on mobile
 * where the keyboard owns the layout). Top is for dialogs the user WORKS in —
 * a record form whose height changes as it loads, validates or reveals
 * fields: anchored, it only ever grows downward, so its title and the field
 * under the cursor stay put instead of re-centering on every change.
 *
 * Slots: `default` (body), `header` (replaces title/description), `footer`
 * (v4 footer stack: column-reverse on mobile, right-aligned row on ≥sm).
 */
const props = withDefaults(
    defineProps<{
        open: boolean;
        title?: string | null;
        description?: string | null;
        /** Tailwind max-width class for the panel (v4 default: sm:max-w-lg). */
        maxWidth?: string;
        showCloseButton?: boolean;
        /** Block dismissal (overlay/escape/close) while an action runs. */
        processing?: boolean;
        /**
         * Pin the header and footer and scroll only the body slot (in a
         * shadcn ScrollArea), instead of scrolling the whole panel.
         */
        scrollBody?: boolean;
        /**
         * Pin the header and footer like `scrollBody`, but give the body the
         * remaining height as a flex column instead of a ScrollArea: the
         * content picks what scrolls (a `min-h-0 flex-1 overflow-auto`
         * child), so filters above it stay put and sticky headers inside it
         * keep working. Below a 40rem-tall viewport the panel is left
         * unbounded and scrolls whole, so the content keeps its height.
         */
        contentScroll?: boolean;
        /**
         * Take (nearly) the whole viewport, for content that genuinely needs
         * the room — a wide data grid, an import preview of a twenty-column
         * file. The panel is bounded to the viewport and its BODY is handed the
         * remaining height, so the content decides what scrolls inside it
         * (pass `scrollBody` as well to let the shell scroll it instead).
         * Combine with a wide `maxWidth`.
         */
        fullscreen?: boolean;
        /**
         * Vertical position of the panel: `center` (shadcn default) or `top`
         * (anchored 10vh from the top on ≥sm; centered on mobile). Use `top`
         * for forms, whose height changes while the user works in them.
         * Ignored by `fullscreen`.
         */
        placement?: 'center' | 'top';
    }>(),
    {
        title: null,
        description: null,
        maxWidth: 'sm:max-w-lg',
        showCloseButton: true,
        processing: false,
        scrollBody: false,
        contentScroll: false,
        fullscreen: false,
        placement: 'center',
    },
);

/** Room for the close button beside the header's first line. */
const closeButtonGutter = computed(() =>
    props.showCloseButton ? 'px-6 sm:pl-0' : '',
);

const isTopAnchored = () => props.placement === 'top' && !props.fullscreen;

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'close'): void;
}>();

const { t } = useI18n();

const isMounted = ref(false);
onMounted(() => {
    isMounted.value = true;
});

const close = () => {
    if (props.processing) {
        return;
    }

    emit('update:open', false);
    emit('close');
};

const onKeydown = (event: KeyboardEvent) => {
    if (event.key === 'Escape' && !hasOpenFloatingLayer()) {
        close();
    }
};

watch(
    () => props.open,
    (isOpen) => {
        if (typeof window === 'undefined') {
            return;
        }

        if (isOpen) {
            window.addEventListener('keydown', onKeydown);

            return;
        }

        window.removeEventListener('keydown', onKeydown);
    },
);

onBeforeUnmount(() => {
    if (typeof window !== 'undefined') {
        window.removeEventListener('keydown', onKeydown);
    }
});

const panelEl = ref<HTMLElement | null>(null);
const { headingId } = useKinetixFocusTrap({
    active: () => props.open,
    container: () => panelEl.value,
});
</script>

<template>
    <Teleport v-if="isMounted" to="body">
        <!-- Overlay: v4 fade, 200ms. -->
        <Transition
            enter-active-class="animate-in fade-in-0 duration-200"
            leave-active-class="animate-out fade-out-0 duration-200"
        >
            <div
                v-if="open"
                class="inset-0 bg-black/80 fixed z-[var(--kinetix-z-overlay,100)]"
                aria-hidden="true"
            />
        </Transition>

        <!-- Panel: v4 fade + zoom-95, 200ms. -->
        <Transition
            enter-active-class="animate-in fade-in-0 zoom-in-95 duration-200"
            leave-active-class="animate-out fade-out-0 zoom-out-95 duration-200"
        >
            <div
                v-if="open"
                class="inset-0 fixed z-[var(--kinetix-z-modal,100)] overflow-y-auto overscroll-contain"
                role="dialog"
                aria-modal="true"
                :aria-labelledby="headingId"
            >
                <!-- The WRAPPER is the shell's own scroll container, and
                     `min-h-full` on this row keeps a short panel centered. A
                     panel that outgrows the viewport (a long form that didn't
                     opt into `scrollBody`) scrolls here — its header and its
                     footer stay reachable instead of sitting off screen. -->
                <div
                    class="p-4 flex min-h-full items-center justify-center"
                    :class="
                        isTopAnchored() ? 'sm:items-start sm:pt-[10vh]' : ''
                    "
                    @click.self="close"
                >
                    <!-- `relative` matters: in the v4 registry the panel
                         itself is the fixed element, so the close button's
                         absolute top-4 right-4 anchors to it. Here the panel
                         sits inside a fixed flex wrapper — without relative,
                         the button anchors to the VIEWPORT and disappears.
                         `grid-cols-[minmax(0,1fr)]`: an implicit grid column
                         is sized `auto`, so wide content (a preview table)
                         grew it past the panel and spilled over its edge;
                         a 0 minimum keeps it inside, scrolling on its own. -->
                    <div
                        ref="panelEl"
                        tabindex="-1"
                        class="rounded-lg p-6 shadow-lg gap-4 relative grid w-full max-w-[calc(100%-2rem)] grid-cols-[minmax(0,1fr)] border bg-background outline-none"
                        :class="[
                            maxWidth,
                            scrollBody || fullscreen
                                ? 'max-h-[calc(100dvh-2rem)] grid-rows-[auto_minmax(0,1fr)_auto]'
                                : '',
                            // Top-anchored: the 10vh offset comes out of the
                            // panel's budget, or a pinned footer would sit
                            // below the fold and the wrapper would scroll.
                            scrollBody && isTopAnchored()
                                ? 'sm:max-h-[calc(90dvh-1rem)]'
                                : '',
                            // Content-owned scrollers are bounded only on a
                            // viewport tall enough to leave them useful room;
                            // on a short one (a landscape phone) the bound
                            // would squeeze them to a sliver, so the whole
                            // panel scrolls in the wrapper instead.
                            contentScroll
                                ? 'grid-rows-[auto_minmax(0,1fr)_auto] [@media(min-height:40rem)]:max-h-[calc(100dvh-2rem)]'
                                : '',
                            contentScroll && isTopAnchored()
                                ? '[@media(min-height:40rem)]:sm:max-h-[calc(90dvh-1rem)]'
                                : '',
                            fullscreen ? 'h-[calc(100dvh-2rem)]' : '',
                            // The body has its own scroller: nothing may spill
                            // past the bounded panel and make the wrapper
                            // scroll it off screen. Not for a bare
                            // `fullscreen`, whose body may rely on the wrapper.
                            scrollBody ? 'overflow-hidden' : '',
                        ]"
                    >
                        <!-- v4's close icon is size-4, but a bare 16px icon
                             is a 16×16 hit target (below WCAG 2.5.8's 24px
                             floor and awkward on touch). Wrap it in a 24×24
                             flex box so the icon stays v4-sized while the
                             pointer/finger gets a compliant target. -->
                        <KinetixTooltip
                            v-if="showCloseButton"
                            label
                            :text="t('kinetix.close')"
                        >
                            <button
                                type="button"
                                class="top-4 right-4 rounded-xs [&_svg:not([class*='size-'])]:size-4 size-6 absolute flex touch-manipulation items-center justify-center opacity-70 ring-offset-background transition-opacity outline-none hover:opacity-100 focus:ring-2 focus:ring-ring focus:ring-offset-2 disabled:pointer-events-none [&_svg]:pointer-events-none [&_svg]:shrink-0"
                                :disabled="processing"
                                :aria-label="t('kinetix.close')"
                                @click="close"
                            >
                                <X />
                            </button>
                        </KinetixTooltip>

                        <!-- Header: v4 stack (centered on mobile, left on ≥sm).
                             Its first line shares the row with the close
                             button, so it keeps that width free: on both
                             sides while centered, on the right from sm. -->
                        <slot name="header" :heading-id="headingId">
                            <div
                                v-if="title || description"
                                class="gap-2 sm:text-left flex flex-col text-center"
                            >
                                <h2
                                    v-if="title"
                                    :id="headingId"
                                    class="text-lg font-semibold leading-tight break-words"
                                    :class="closeButtonGutter"
                                >
                                    {{ title }}
                                </h2>
                                <p
                                    v-if="description"
                                    class="text-sm text-muted-foreground"
                                    :class="title ? '' : closeButtonGutter"
                                >
                                    {{ description }}
                                </p>
                            </div>
                        </slot>

                        <!-- `-mr-4 pr-3` parks the ScrollArea's overlay bar
                             in the panel's right padding instead of on top of
                             the fields (the reka viewport hides the native
                             scrollbar, so nothing reserves that gutter).
                             The viewport clips what overflows it, so it gets a
                             1-unit inset (`p-1`, given back by `-my-1 -ml-1`
                             and the extra unit of `-mr-4`): the fields keep
                             their borders and their 3px focus ring at the
                             edges, and still line up with the header. -->
                        <ScrollArea
                            v-if="scrollBody"
                            type="auto"
                            class="-my-1 -ml-1 -mr-4 min-h-0 pr-3"
                            viewport-class="p-1"
                        >
                            <slot />
                        </ScrollArea>
                        <!-- `min-h-0` lets a full-screen body hand its own
                             height to a child that fills it (a wizard with its
                             own scroller) instead of overflowing the panel. -->
                        <div
                            v-else
                            :class="
                                contentScroll
                                    ? 'min-h-0 flex flex-col'
                                    : fullscreen
                                      ? 'min-h-0'
                                      : ''
                            "
                        >
                            <slot />
                        </div>

                        <!-- Footer: v4 stack (column-reverse mobile, row right ≥sm). -->
                        <div
                            v-if="$slots.footer"
                            class="gap-2 sm:flex-row sm:justify-end flex flex-col-reverse"
                        >
                            <slot name="footer" />
                        </div>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
