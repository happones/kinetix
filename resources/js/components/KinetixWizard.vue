<script setup lang="ts">
import { computed, nextTick, ref, useSlots, watch } from 'vue';
import type { Component } from 'vue';
import { useI18n } from 'vue-i18n';
import { useKinetixWizard } from '@/composables/useKinetixWizard';
import { useKinetixWizardStatus } from '@/composables/useKinetixWizardStatus';
import type {
    KinetixWizardStep,
    KinetixWizardStepLayout,
    KinetixWizardVariant,
} from '@/types/kinetix';
import KinetixButton from './KinetixButton.vue';
import WizardDefaultIndicator from './Wizard/WizardDefaultIndicator.vue';
import WizardGuidedStep from './Wizard/WizardGuidedStep.vue';
import WizardPanelsIndicator from './Wizard/WizardPanelsIndicator.vue';
import WizardSimpleIndicator from './Wizard/WizardSimpleIndicator.vue';
import WizardStepperIndicator from './Wizard/WizardStepperIndicator.vue';
import WizardVerticalIndicator from './Wizard/WizardVerticalIndicator.vue';

/**
 * A standalone, page-usable multi-step wizard. Step *content* is provided via
 * slots — either a slot named after each step's key, or the scoped default slot
 * (`{ step, index, stepKey }`) — so it can hold forms, choices, anything.
 *
 * Advancing runs the optional `beforeNext` guard (return false / reject to
 * block), enabling per-step validation. When a `slug` is set, finishing marks
 * the wizard complete server-side, releasing the `kinetix.wizard:<slug>` gate.
 *
 * `finish` is a plain event: the wizard cannot wait for what its handler
 * starts. A handler that saves passes the save's state back through `busy`
 * (`:busy="form.processing"`), which keeps Back, Finish and the indicator
 * locked until the request ends, so a second click never sends it again.
 *
 * `variant="guided"` drops the indicator for an account setup: the step's
 * label is the question on screen, a step can be skipped (`skippable`, the
 * `skip` event) or passed over (`hidden`), and the content's `edit(key)` opens
 * an earlier step and comes back. Frame it with <KinetixSetupPage>.
 */
const props = withDefaults(
    defineProps<{
        steps: KinetixWizardStep[];
        variant?: KinetixWizardVariant;
        /** Indicator orientation for the `stepper` / `vertical` variants. */
        orientation?: 'horizontal' | 'vertical';
        /**
         * How each step's indicator + label are arranged (`stepper` variant,
         * horizontal only): `inline` (default) side by side, `stacked`
         * indicator on top, or `tooltip` indicator only + label on hover/focus.
         */
        stepLayout?: KinetixWizardStepLayout;
        /** Gating slug — completion is persisted on finish. */
        slug?: string | null;
        /** Controlled current step index (v-model:step). */
        step?: number;
        /** Only allow forward navigation through completed steps. */
        linear?: boolean;
        /**
         * Stretch the (horizontal) indicator to fill the container width,
         * distributing steps evenly. Set `false` for a compact, centered
         * indicator sized to its content. No effect on vertical layouts.
         */
        fullWidth?: boolean;
        /** Guard run before advancing/finishing a step. */
        beforeNext?: (fromIndex: number) => boolean | Promise<boolean>;
        /**
         * Indexes of steps that currently hold a validation error. Their
         * indicator is marked destructive and they stay navigable even under
         * `linear` gating, so a user can jump straight to the failing step.
         */
        errorSteps?: number[];
        /**
         * The host's own pending state, such as `form.processing` of the save
         * run on `finish`. While true, navigation is locked and the primary
         * button shows a spinner.
         */
        busy?: boolean;
        /** `guided` variant: the thin progress line. */
        progressLine?: boolean;
    }>(),
    {
        variant: 'stepper',
        orientation: 'horizontal',
        stepLayout: 'inline',
        slug: null,
        step: undefined,
        linear: true,
        fullWidth: true,
        errorSteps: () => [],
        busy: false,
        progressLine: true,
    },
);

const emit = defineEmits<{
    (e: 'update:step', index: number): void;
    (e: 'step-change', index: number): void;
    (e: 'finish'): void;
    /** "Skip for now" on this step: drop what was typed in it. */
    (e: 'skip', index: number): void;
}>();

const { t } = useI18n();
const slots = useSlots();
const wizard = useKinetixWizard();

const internal = ref(props.step ?? 0);
const maxReached = ref(internal.value);
/** The wizard's own work: the `beforeNext` guard and the completion call. */
const working = ref(false);
const busy = computed(() => props.busy || working.value);

watch(
    () => props.step,
    (v) => {
        if (typeof v === 'number' && v !== internal.value) {
            returnTo.value = null;
            direction.value = v > internal.value ? 1 : -1;
            internal.value = v;
        }
    },
);

const current = computed(() => internal.value);
const guided = computed(() => props.variant === 'guided');

/** The steps in play: a guided wizard passes over the hidden ones. */
const path = computed<number[]>(() =>
    props.steps
        .map((_, index) => index)
        .filter((index) => !guided.value || !props.steps[index].hidden),
);
const previousIndex = computed<number | undefined>(() =>
    path.value.filter((index) => index < current.value).at(-1),
);
const nextIndex = computed<number | undefined>(() =>
    path.value.find((index) => index > current.value),
);
const isFirst = computed(() => previousIndex.value === undefined);
const isLast = computed(() => nextIndex.value === undefined);
const currentStep = computed(() => props.steps[current.value]);

// Per-step status derivations shared with the indicator components.
const { hasError, stepKey } = useKinetixWizardStatus({
    current: () => current.value,
    maxReached: () => maxReached.value,
    errorSteps: () => props.errorSteps,
    linear: () => props.linear,
});

const currentKey = computed(() => stepKey(currentStep.value, current.value));

// Same contract as form Tabs/Wizard: when validation errors arrive, reveal
// the first step carrying one — but never yank the user off a step that
// already has an error (they're likely fixing it). Errored steps bypass
// linear gating (see goTo), so the jump is always legal.
watch(
    () => [...props.errorSteps],
    (steps) => {
        if (steps.length === 0 || steps.includes(current.value)) {
            return;
        }

        returnTo.value = null;
        setStep(Math.min(...steps));
    },
    { deep: true },
);

// ----- `guided` variant -----------------------------------------------------

const direction = ref<1 | -1>(1);
/** Where an edited step comes back to (the review), while one is open. */
const returnTo = ref<number | null>(null);
/** The steps that were hidden when that edit began. */
let hiddenBeforeEdit = new Set<number>();

const canSkip = computed(
    () => currentStep.value?.skippable === true && returnTo.value === null,
);
const continueLabel = computed(() => {
    if (returnTo.value !== null) {
        return t('kinetix.wizard_save_change');
    }

    return (
        currentStep.value?.continueLabel ||
        t(isLast.value ? 'kinetix.wizard_finish' : 'kinetix.wizard_continue')
    );
});
const position = computed(() => Math.max(0, path.value.indexOf(current.value)));
// Never full before the last button is pressed: something is still left to do.
const progress = computed<number | null>(() =>
    props.progressLine
        ? Math.round(((position.value + 1) / (path.value.length + 1)) * 100)
        : null,
);
const progressText = computed(() =>
    t('kinetix.wizard_step_of', {
        current: position.value + 1,
        total: path.value.length,
    }),
);

/** Open an earlier step to change its answer, and come back here after it. */
function edit(key: string): void {
    const index = props.steps.findIndex((s, i) => stepKey(s, i) === key);

    if (index === -1 || index === current.value || busy.value) {
        return;
    }

    returnTo.value = current.value;
    hiddenBeforeEdit = new Set(
        props.steps.flatMap((s, i) => (s.hidden ? [i] : [])),
    );
    setStep(index);
}

/** After an edit: a step the new answer brought in goes first. */
function leaveEdit(target: number): void {
    const unseen = path.value.find(
        (index) =>
            index > current.value &&
            index < target &&
            hiddenBeforeEdit.delete(index),
    );

    if (unseen === undefined) {
        returnTo.value = null;
    }

    setStep(unseen ?? target);
}

async function skip(): Promise<void> {
    if (busy.value || !canSkip.value) {
        return;
    }

    emit('skip', current.value);
    // The host drops this step's answers, which can hide or show others.
    await nextTick();
    await advance();
}

// variant → indicator component. Resolving by lookup keeps the container free
// of the ~6-branch indicator chain; `default`/`gradient` and any unknown
// variant fall back to the circles-and-connectors indicator.
const INDICATORS: Record<string, Component> = {
    stepper: WizardStepperIndicator,
    simple: WizardSimpleIndicator,
    panels: WizardPanelsIndicator,
    vertical: WizardVerticalIndicator,
    default: WizardDefaultIndicator,
    gradient: WizardDefaultIndicator,
};

const indicatorComponent = computed<Component>(
    () => INDICATORS[props.variant] ?? WizardDefaultIndicator,
);

const indicatorProps = computed(() => ({
    steps: props.steps,
    current: current.value,
    maxReached: maxReached.value,
    errorSteps: props.errorSteps,
    linear: props.linear,
    fullWidth: props.fullWidth,
    stepLayout: props.stepLayout,
    orientation: props.orientation,
    gradient: props.variant === 'gradient',
}));

function setStep(index: number): void {
    direction.value = index >= internal.value ? 1 : -1;
    internal.value = index;
    maxReached.value = Math.max(maxReached.value, index);
    emit('update:step', index);
    emit('step-change', index);
}

async function runGuard(): Promise<boolean> {
    if (!props.beforeNext) {
        return true;
    }

    working.value = true;

    try {
        return (await props.beforeNext(current.value)) !== false;
    } finally {
        working.value = false;
    }
}

async function next(): Promise<void> {
    if (busy.value) {
        return;
    }

    if (!(await runGuard())) {
        return;
    }

    if (returnTo.value !== null) {
        leaveEdit(returnTo.value);

        return;
    }

    await advance();
}

async function advance(): Promise<void> {
    if (nextIndex.value === undefined) {
        await finish();

        return;
    }

    setStep(nextIndex.value);
}

function prev(): void {
    if (busy.value) {
        return;
    }

    if (returnTo.value !== null) {
        const target = returnTo.value;

        returnTo.value = null;
        setStep(target);
        direction.value = -1;
    } else if (previousIndex.value !== undefined) {
        setStep(previousIndex.value);
    }
}

// A reload with `?step=`, or a parent, can ask for a step that is hidden now.
watch(
    current,
    (index) => {
        const target = nextIndex.value ?? previousIndex.value;

        if (target !== undefined && !path.value.includes(index)) {
            setStep(target);
        }
    },
    { immediate: true },
);

async function finish(): Promise<void> {
    if (busy.value) {
        return;
    }

    if (props.slug) {
        working.value = true;

        try {
            await wizard.complete(props.slug);
        } finally {
            working.value = false;
        }
    }

    emit('finish');
}

/** Jump to a step from the indicator (only backwards / reached steps when linear). */
function goTo(index: number): void {
    if (index === current.value || busy.value) {
        return;
    }

    // Errored steps are always reachable, even ahead under linear gating.
    if (props.linear && index > maxReached.value && !hasError(index)) {
        return;
    }

    setStep(index);
}
</script>

<template>
    <WizardGuidedStep
        v-if="guided"
        :step="currentStep"
        :step-key="currentKey"
        :direction="direction"
        :can-go-back="!isFirst || returnTo !== null"
        :can-skip="canSkip"
        :busy="busy"
        :continue-label="continueLabel"
        :progress="progress"
        :progress-text="progressText"
        @back="prev"
        @next="next"
        @skip="skip"
    >
        <slot
            :name="currentKey"
            :step="currentStep"
            :index="current"
            :edit="edit"
        >
            <slot
                :step="currentStep"
                :index="current"
                :step-key="currentKey"
                :edit="edit"
            />
        </slot>

        <template v-if="slots.actions" #actions>
            <slot
                name="actions"
                :next="next"
                :prev="prev"
                :finish="finish"
                :skip="skip"
                :can-skip="canSkip"
                :is-first="isFirst"
                :is-last="isLast"
                :busy="busy"
                :current="current"
            />
        </template>
    </WizardGuidedStep>

    <div
        v-else
        :class="
            variant === 'vertical' ||
            (variant === 'stepper' && orientation === 'vertical')
                ? 'gap-6 md:flex-row flex flex-col'
                : ''
        "
    >
        <!-- ===== Indicator (variant → component map) ===== -->
        <component
            :is="indicatorComponent"
            v-bind="indicatorProps"
            @goto="goTo"
        />

        <!-- ===== Content + actions ===== -->
        <div class="min-w-0 flex-1">
            <div class="min-h-[4rem]">
                <component
                    :is="
                        () =>
                            slots[currentKey]!({
                                step: currentStep,
                                index: current,
                            })
                    "
                    v-if="slots[currentKey]"
                />
                <slot
                    v-else
                    :step="currentStep"
                    :index="current"
                    :step-key="currentKey"
                />
            </div>

            <slot
                name="actions"
                :next="next"
                :prev="prev"
                :finish="finish"
                :is-first="isFirst"
                :is-last="isLast"
                :busy="busy"
                :current="current"
            >
                <div
                    class="mt-6 pt-4 flex items-center justify-between border-t border-border"
                >
                    <KinetixButton
                        variant="outline"
                        size="sm"
                        :disabled="isFirst || busy"
                        @click="prev"
                    >
                        {{ t('kinetix.wizard_back') }}
                    </KinetixButton>
                    <KinetixButton size="sm" :loading="busy" @click="next">
                        {{
                            isLast
                                ? t('kinetix.wizard_finish')
                                : t('kinetix.wizard_next')
                        }}
                    </KinetixButton>
                </div>
            </slot>
        </div>
    </div>
</template>
