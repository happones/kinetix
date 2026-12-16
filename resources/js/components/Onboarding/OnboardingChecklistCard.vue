<script setup lang="ts">
import {
    CheckCircle2,
    ChevronDown,
    ChevronUp,
    PartyPopper,
    Rocket,
    X,
} from '@lucide/vue';
import { computed, onMounted, ref, useId, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { resolveIcon } from '@/composables/useKinetixIcons';
import {
    buttonShape,
    buttonVariants,
} from '@/composables/useKinetixShadcnVariants';
import type { KinetixOnboarding, KinetixOnboardingStep } from '@/types/kinetix';
import KinetixButton from '../KinetixButton.vue';
import { cn } from '../primitives/cn';
import KinetixTooltip from '../primitives/KinetixTooltip.vue';
import { onboardingAccentStyle, themePrimaryHasHue } from './onboardingAccent';
import type { KinetixOnboardingAccent } from './onboardingAccent';

/**
 * The full-width `card` presentation of the onboarding checklist, for a
 * dashboard or a settings page (`OnboardingChecklistSidebar` is the condensed
 * navigation-rail one).
 *
 * It stays short however many steps there are: every pending step is listed
 * on one line so the reader sees what is left, but only one is open at a time
 * (the next one, by default) with its description and actions. Completed steps
 * fold into a "Completed (n)" disclosure, and the whole card minimizes to its
 * header and the next step. `appearance="plain"` drops the color tints;
 * `accent` picks the color (`auto`: the theme's primary when it has a hue,
 * blue when the theme is neutral).
 */
const props = withDefaults(
    defineProps<{
        state: KinetixOnboarding;
        /** Completion as a whole percentage, precomputed by the parent. */
        percent: number;
        /** Spoken progress ("1 of 3 complete"), shared by both variants. */
        progressText: string;
        /** Folded to the header and the next step. */
        minimized?: boolean;
        /** `colorful` tints the card with the accent color. */
        appearance?: 'colorful' | 'plain';
        /** The tint of a `colorful` card. */
        accent?: KinetixOnboardingAccent;
    }>(),
    { minimized: false, appearance: 'colorful', accent: 'auto' },
);

const emit = defineEmits<{
    (e: 'complete', step: string): void;
    (e: 'dismiss'): void;
    (e: 'update:minimized', value: boolean): void;
}>();

const { t } = useI18n();
const id = useId();

const colorful = computed(() => props.appearance === 'colorful');

// Measured after mount: the theme's variables only exist in the browser.
const primaryHasHue = ref(false);

onMounted(() => {
    if (colorful.value && props.accent === 'auto') {
        primaryHasHue.value = themePrimaryHasHue();
    }
});

const accentStyle = computed(() =>
    colorful.value
        ? onboardingAccentStyle(props.accent, primaryHasHue.value)
        : undefined,
);

/** A solid accent link button (the CTAs of a colorful card). */
const solidButton = computed(() =>
    cn(
        buttonShape('sm'),
        'shadow-xs bg-(--kinetix-onboarding-accent) text-(--kinetix-onboarding-accent-foreground) hover:bg-(--kinetix-onboarding-accent)/90',
    ),
);

const pending = computed(() => props.state.steps.filter((s) => !s.completed));
const done = computed(() => props.state.steps.filter((s) => s.completed));
const next = computed<KinetixOnboardingStep | null>(
    () => pending.value[0] ?? null,
);

/**
 * The open step: the reader's choice, else the next pending one. `''` means
 * the reader closed every step.
 */
const chosen = ref<string | null>(null);
const openKey = computed(() => chosen.value ?? next.value?.key ?? '');

// A ticked step hands the focus of the list to the new next step.
watch(
    () => props.state.completedCount,
    () => {
        chosen.value = null;
    },
);

function toggle(step: KinetixOnboardingStep): void {
    chosen.value = openKey.value === step.key ? '' : step.key;
}

const showDone = ref(false);

/** Position of a pending step in the whole list, for its number badge. */
function position(step: KinetixOnboardingStep): number {
    return props.state.steps.indexOf(step) + 1;
}

/** DOM ids by position: a step key may hold characters an id cannot. */
function stepId(step: KinetixOnboardingStep, part: string): string {
    return `${id}-step-${position(step)}-${part}`;
}

/** Whether the minimize control has a body to point at. */
const hasBody = computed(() => !props.minimized || next.value !== null);

function onMarkDone(step: KinetixOnboardingStep): void {
    if (step.completed || !step.manual) {
        return;
    }

    emit('complete', step.key);
}
</script>

<template>
    <section
        :class="
            cn(
                'rounded-xl overflow-hidden border bg-card',
                colorful
                    ? 'shadow-sm border-(--kinetix-onboarding-accent)/25'
                    : 'border-border',
            )
        "
        :style="accentStyle"
        :aria-label="t('kinetix.onboarding_title')"
        data-test="onboarding-card"
    >
        <!-- Header: title, counter, minimize and dismiss -->
        <div
            :class="
                cn(
                    'gap-3 p-4 flex items-start',
                    colorful &&
                        'bg-linear-to-br from-(--kinetix-onboarding-accent)/15 via-(--kinetix-onboarding-accent)/5 to-transparent',
                )
            "
        >
            <span
                v-if="colorful"
                class="size-10 rounded-lg shadow-sm flex shrink-0 items-center justify-center bg-(--kinetix-onboarding-accent) text-(--kinetix-onboarding-accent-foreground)"
                aria-hidden="true"
            >
                <component
                    :is="state.complete ? PartyPopper : Rocket"
                    class="size-5"
                />
            </span>
            <div class="min-w-0 flex-1">
                <h2 class="text-lg font-semibold leading-tight text-foreground">
                    {{
                        state.complete
                            ? t('kinetix.onboarding_all_done')
                            : t('kinetix.onboarding_title')
                    }}
                </h2>
                <p class="mt-0.5 text-sm text-muted-foreground">
                    {{
                        state.complete
                            ? t('kinetix.onboarding_all_done_hint')
                            : progressText
                    }}
                </p>
            </div>
            <span
                v-if="colorful && !state.complete"
                class="text-2xl font-semibold sm:block hidden text-foreground tabular-nums"
                aria-hidden="true"
            >
                {{ percent }}%
            </span>
            <div class="gap-1 flex shrink-0 items-center">
                <KinetixTooltip
                    label
                    :text="
                        minimized
                            ? t('kinetix.onboarding_expand')
                            : t('kinetix.onboarding_minimize')
                    "
                >
                    <KinetixButton
                        variant="ghost"
                        size="icon-sm"
                        :aria-label="
                            minimized
                                ? t('kinetix.onboarding_expand')
                                : t('kinetix.onboarding_minimize')
                        "
                        :aria-expanded="!minimized"
                        :aria-controls="hasBody ? `${id}-body` : undefined"
                        data-test="onboarding-minimize"
                        @click="emit('update:minimized', !minimized)"
                    >
                        <component
                            :is="minimized ? ChevronDown : ChevronUp"
                            class="size-4"
                            aria-hidden="true"
                        />
                    </KinetixButton>
                </KinetixTooltip>
                <KinetixTooltip label :text="t('kinetix.onboarding_dismiss')">
                    <KinetixButton
                        variant="ghost"
                        size="icon-sm"
                        :aria-label="t('kinetix.onboarding_dismiss')"
                        data-test="onboarding-dismiss"
                        @click="emit('dismiss')"
                    >
                        <X class="size-4" aria-hidden="true" />
                    </KinetixButton>
                </KinetixTooltip>
            </div>
        </div>

        <!-- Progress bar -->
        <div class="px-4" :class="{ 'pb-4': !hasBody }">
            <div
                class="h-2 w-full overflow-hidden rounded-full"
                :class="
                    colorful
                        ? 'bg-(--kinetix-onboarding-accent)/15'
                        : 'bg-muted'
                "
                role="progressbar"
                :aria-label="t('kinetix.onboarding_title')"
                :aria-valuenow="percent"
                aria-valuemin="0"
                aria-valuemax="100"
                :aria-valuetext="progressText"
            >
                <div
                    class="h-full rounded-full motion-safe:transition-all motion-safe:duration-500"
                    :class="
                        colorful
                            ? 'bg-linear-to-r from-(--kinetix-onboarding-accent)/70 to-(--kinetix-onboarding-accent)'
                            : 'bg-primary'
                    "
                    :style="{ width: `${percent}%` }"
                />
            </div>
        </div>

        <!-- Minimized: only the next step -->
        <div
            v-if="minimized && next"
            :id="`${id}-body`"
            class="gap-3 p-4 flex flex-wrap items-center"
            data-test="onboarding-minimized"
        >
            <span
                class="gap-1.5 text-xs font-medium tracking-wide inline-flex items-center text-muted-foreground uppercase"
            >
                <span
                    v-if="colorful"
                    class="size-2 rounded-full bg-(--kinetix-onboarding-accent)"
                    aria-hidden="true"
                />
                {{ t('kinetix.onboarding_next') }}
            </span>
            <span
                class="min-w-0 text-sm font-medium line-clamp-2 flex-1 text-foreground"
            >
                {{ next.title }}
            </span>
            <a
                v-if="next.ctaHref"
                :href="next.ctaHref"
                :class="colorful ? solidButton : buttonVariants({ size: 'sm' })"
            >
                {{ next.ctaLabel ?? t('kinetix.onboarding_go') }}
            </a>
        </div>

        <div v-else-if="!minimized" :id="`${id}-body`" class="space-y-2 p-4">
            <!-- Pending steps: one line each, one open -->
            <ol v-if="pending.length" class="space-y-2">
                <li
                    v-for="step in pending"
                    :key="step.key"
                    :class="
                        cn(
                            'rounded-lg border motion-safe:transition-colors',
                            openKey === step.key
                                ? colorful
                                    ? 'border-(--kinetix-onboarding-accent)/40 bg-(--kinetix-onboarding-accent)/5'
                                    : 'border-border bg-muted/40'
                                : 'border-border',
                        )
                    "
                    :data-test="`onboarding-step-${step.key}`"
                >
                    <button
                        :id="stepId(step, 'toggle')"
                        type="button"
                        class="gap-3 px-3 py-2.5 min-h-11 rounded-lg flex w-full items-center text-left focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        :aria-expanded="openKey === step.key"
                        :aria-controls="stepId(step, 'panel')"
                        @click="toggle(step)"
                    >
                        <span
                            :class="
                                cn(
                                    'size-6 text-xs font-semibold flex shrink-0 items-center justify-center rounded-full tabular-nums',
                                    step === next && colorful
                                        ? 'bg-(--kinetix-onboarding-accent) text-(--kinetix-onboarding-accent-foreground)'
                                        : colorful
                                          ? 'bg-(--kinetix-onboarding-accent)/12 text-foreground'
                                          : 'border border-border text-muted-foreground',
                                )
                            "
                            aria-hidden="true"
                        >
                            {{ position(step) }}
                        </span>
                        <component
                            :is="resolveIcon(step.icon)"
                            v-if="resolveIcon(step.icon)"
                            class="size-4 shrink-0 text-muted-foreground"
                            aria-hidden="true"
                        />
                        <span
                            class="min-w-0 text-sm font-medium flex-1 text-foreground"
                        >
                            {{ step.title }}
                            <span class="sr-only">
                                ({{ t('kinetix.onboarding_status_pending') }})
                            </span>
                        </span>
                        <ChevronDown
                            class="size-4 shrink-0 text-muted-foreground motion-safe:transition-transform"
                            :class="{ 'rotate-180': openKey === step.key }"
                            aria-hidden="true"
                        />
                    </button>
                    <div
                        v-if="openKey === step.key"
                        :id="stepId(step, 'panel')"
                        role="region"
                        :aria-labelledby="stepId(step, 'toggle')"
                        class="gap-3 px-3 pb-3 pl-12 flex flex-col"
                    >
                        <p
                            v-if="step.description"
                            class="text-sm text-muted-foreground"
                        >
                            {{ step.description }}
                        </p>
                        <div
                            v-if="step.ctaHref || step.manual"
                            class="gap-2 flex flex-wrap items-center"
                        >
                            <a
                                v-if="step.ctaHref"
                                :href="step.ctaHref"
                                :class="
                                    colorful
                                        ? solidButton
                                        : buttonVariants({
                                              variant: 'outline',
                                              size: 'sm',
                                          })
                                "
                            >
                                {{
                                    step.ctaLabel ?? t('kinetix.onboarding_go')
                                }}
                            </a>
                            <KinetixButton
                                v-if="step.manual"
                                variant="ghost"
                                size="sm"
                                @click="onMarkDone(step)"
                            >
                                {{ t('kinetix.onboarding_mark_done') }}
                            </KinetixButton>
                        </div>
                    </div>
                </li>
            </ol>

            <!-- Completed steps, folded -->
            <div v-if="done.length" data-test="onboarding-done">
                <button
                    type="button"
                    class="gap-2 px-3 py-2 min-h-9 text-sm font-medium rounded-lg flex w-full items-center text-muted-foreground hover:bg-muted/50 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    :aria-expanded="showDone"
                    :aria-controls="`${id}-done`"
                    data-test="onboarding-done-toggle"
                    @click="showDone = !showDone"
                >
                    <CheckCircle2
                        class="size-4 shrink-0"
                        :class="colorful ? 'text-success' : ''"
                        aria-hidden="true"
                    />
                    <span class="flex-1 text-left">
                        {{
                            t('kinetix.onboarding_completed_count', {
                                count: done.length,
                            })
                        }}
                    </span>
                    <ChevronDown
                        class="size-4 shrink-0 motion-safe:transition-transform"
                        :class="{ 'rotate-180': showDone }"
                        aria-hidden="true"
                    />
                </button>
                <ul v-if="showDone" :id="`${id}-done`" class="mt-1 space-y-1">
                    <li
                        v-for="step in done"
                        :key="step.key"
                        class="gap-3 px-3 py-1.5 flex items-center"
                    >
                        <CheckCircle2
                            class="size-5 shrink-0"
                            :class="colorful ? 'text-success' : 'text-primary'"
                            aria-hidden="true"
                        />
                        <span
                            class="text-sm text-muted-foreground line-through"
                        >
                            {{ step.title }}
                        </span>
                        <span class="sr-only">
                            ({{ t('kinetix.onboarding_status_completed') }})
                        </span>
                    </li>
                </ul>
            </div>
        </div>
    </section>
</template>
