<script setup lang="ts">
import { ExternalLink, HelpCircle } from '@lucide/vue';
import {
    PopoverContent,
    PopoverPortal,
    PopoverRoot,
    PopoverTrigger,
} from 'reka-ui';
import { computed, nextTick, onBeforeUnmount, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { FOCUSABLE_SELECTOR } from '@/composables/useKinetixFocusTrap';
import { resolveIcon } from '@/composables/useKinetixIcons';
import {
    markdownContentClass,
    popoverContentClass,
} from '@/composables/useKinetixShadcnVariants';
import type { KinetixFieldHelpData } from '@/types/kinetix';

import { cn } from './primitives/cn';
import KinetixBadge from './primitives/KinetixBadge.vue';

/**
 * The detail behind a field: an icon that opens a small panel. Kinetix forms
 * render it from `->help()`; on a page of your own put it beside the label,
 * not inside it, and write the detail in the slot.
 *
 *     <KinetixFieldHelp label="Auto-renew" on="…" off="…" :value="renews">
 *         <p>Charged to the saved card.</p>
 *     </KinetixFieldHelp>
 *
 * The mouse over the icon opens it for a look. A click, a tap or Enter keeps
 * it open, so touch and keyboard reach the same text.
 */
const props = withDefaults(
    defineProps<
        Partial<KinetixFieldHelpData> & {
            /** What it explains: names the button for screen readers. */
            label?: string | null;
            /** Whether the toggle is on now, to mark `on` or `off`. */
            value?: boolean;
        }
    >(),
    {
        side: 'top',
        width: 'md',
        hover: true,
        label: null,
        value: undefined,
    },
);

const { t } = useI18n();

const WIDTHS: Record<string, string> = { sm: 'w-56', md: 'w-72', lg: 'w-96' };
const OPEN_DELAY = 200;
/** Long enough to move the mouse from the icon into the panel. */
const CLOSE_DELAY = 200;

const open = ref(false);
/** Opened on purpose: it stays until it's closed on purpose. */
const pinned = ref(false);
const root = ref<HTMLElement | null>(null);
const body = ref<HTMLElement | null>(null);
let timer: ReturnType<typeof setTimeout> | undefined;

const icon = computed(() => resolveIcon(props.icon) ?? HelpCircle);
const name = computed(() =>
    props.label
        ? t('kinetix.field_help_about', { label: props.label })
        : t('kinetix.field_help'),
);
const states = computed(() =>
    [
        {
            key: 'on',
            text: props.on,
            label: props.onLabel || t('kinetix.field_help_on'),
            isNow: props.value === true,
        },
        {
            key: 'off',
            text: props.off,
            label: props.offLabel || t('kinetix.field_help_off'),
            isNow: props.value === false,
        },
    ].filter((state) => state.text),
);

function setOpen(value: boolean): void {
    clearTimeout(timer);
    open.value = value;
    pinned.value = value;
}

function onEnter(event: PointerEvent): void {
    if (!props.hover || event.pointerType !== 'mouse') {
        return;
    }

    clearTimeout(timer);

    if (!open.value) {
        timer = setTimeout(() => (open.value = true), OPEN_DELAY);
    }
}

function onLeave(event: PointerEvent): void {
    clearTimeout(timer);

    if (event.pointerType === 'mouse' && open.value && !pinned.value) {
        timer = setTimeout(() => (open.value = false), CLOSE_DELAY);
    }
}

/** A click on a panel the mouse had opened keeps it, instead of closing it. */
function onClick(event: MouseEvent): void {
    clearTimeout(timer);

    if (open.value && !pinned.value) {
        event.stopPropagation();
        pinned.value = true;
        void nextTick(() => panel()?.focus());
    }
}

const panel = (): HTMLElement | null =>
    body.value?.closest<HTMLElement>('[role="dialog"]') ?? null;

/** Through the wrapper: the trigger takes over the button's own ref. */
const focusIcon = (): void => root.value?.querySelector('button')?.focus();

/**
 * The panel itself takes focus, so it's read from the start and not from its
 * first link. Opened by the mouse passing by, focus stays where it was.
 */
function onOpenFocus(event: Event): void {
    event.preventDefault();

    if (pinned.value) {
        panel()?.focus();
    }
}

/**
 * Back to the icon only from inside the panel: not when the mouse left, nor
 * when a click took focus to another control.
 */
function onCloseFocus(event: Event): void {
    event.preventDefault();

    const active = document.activeElement;

    if (!active || active === document.body || panel()?.contains(active)) {
        focusIcon();
    }
}

/** The panel sits at the end of the page: Tab past its links returns here. */
function onTab(event: KeyboardEvent): void {
    const stops = [
        ...(panel()?.querySelectorAll<HTMLElement>(FOCUSABLE_SELECTOR) ?? []),
    ];
    const edge = event.shiftKey ? stops[0] : stops[stops.length - 1];
    const active = document.activeElement;

    if (!edge || active === edge || (event.shiftKey && active === panel())) {
        event.preventDefault();
        focusIcon();
        setOpen(false);
    }
}

/** A link in the text never takes the page away from a form half filled. */
function onContentClick(event: MouseEvent): void {
    const link = (event.target as HTMLElement | null)?.closest('a[href]');

    if (link && !link.getAttribute('href')?.startsWith('#')) {
        link.setAttribute('target', '_blank');
        link.setAttribute('rel', 'noopener noreferrer');
    }
}

onBeforeUnmount(() => clearTimeout(timer));
</script>

<template>
    <PopoverRoot :open="open" @update:open="setOpen">
        <!-- Hears the click before the trigger does, to keep the panel. -->
        <span ref="root" class="inline-flex shrink-0" @click.capture="onClick">
            <PopoverTrigger as-child>
                <button
                    type="button"
                    data-slot="field-help"
                    :aria-label="name"
                    class="size-6 -my-1.5 inline-flex shrink-0 items-center justify-center rounded-full text-muted-foreground transition-colors outline-none hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50 data-[state=open]:text-foreground"
                    @pointerenter="onEnter"
                    @pointerleave="onLeave"
                >
                    <component :is="icon" class="size-4" aria-hidden="true" />
                </button>
            </PopoverTrigger>
        </span>
        <PopoverPortal>
            <PopoverContent
                :side="side"
                :side-offset="6"
                :collision-padding="12"
                :aria-label="title || name"
                :class="
                    cn(
                        popoverContentClass,
                        WIDTHS[width] ?? WIDTHS.md,
                        'p-4 text-sm font-normal max-h-[min(24rem,var(--reka-popover-content-available-height))] max-w-[calc(100vw-1.5rem)] overflow-y-auto text-left break-words whitespace-normal',
                    )
                "
                @pointerenter="onEnter"
                @pointerleave="onLeave"
                @open-auto-focus="onOpenFocus"
                @close-auto-focus="onCloseFocus"
                @keydown.tab="onTab"
                @click="onContentClick"
            >
                <div ref="body" class="space-y-3">
                    <p v-if="title" class="font-semibold leading-snug">
                        {{ title }}
                    </p>
                    <!-- eslint-disable vue/no-v-html -- server-sanitized markdown -->
                    <div
                        v-if="html"
                        class="leading-relaxed text-muted-foreground"
                        :class="markdownContentClass"
                        v-html="html"
                    />
                    <!-- eslint-enable vue/no-v-html -->
                    <div
                        v-if="$slots.default"
                        class="leading-relaxed text-muted-foreground"
                    >
                        <slot />
                    </div>
                    <dl v-if="states.length" class="space-y-2">
                        <div
                            v-for="state in states"
                            :key="state.key"
                            :data-state-now="state.isNow || undefined"
                            class="px-3 py-2 rounded-md border"
                            :class="
                                state.isNow
                                    ? 'border-primary/40 bg-muted'
                                    : 'border-border'
                            "
                        >
                            <dt
                                class="gap-2 font-medium flex items-center justify-between"
                            >
                                {{ state.label }}
                                <KinetixBadge v-if="state.isNow" size="sm">
                                    {{ t('kinetix.field_help_now') }}
                                </KinetixBadge>
                            </dt>
                            <dd class="mt-1 text-muted-foreground">
                                {{ state.text }}
                            </dd>
                        </div>
                    </dl>
                    <a
                        v-if="url"
                        :href="url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="gap-1.5 font-medium rounded-sm inline-flex items-center text-primary underline-offset-4 outline-none hover:underline focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    >
                        {{ urlLabel || t('kinetix.field_help_more') }}
                        <ExternalLink class="size-3.5" aria-hidden="true" />
                        <span class="sr-only">{{
                            t('kinetix.field_help_new_tab')
                        }}</span>
                    </a>
                </div>
            </PopoverContent>
        </PopoverPortal>
    </PopoverRoot>
</template>
