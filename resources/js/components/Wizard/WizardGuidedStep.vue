<script setup lang="ts">
import { computed, provide, reactive, ref, useId, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { useKinetixReducedMotion } from '@/composables/useKinetixReducedMotion';
import { useKinetixSetupPage } from '@/composables/useKinetixSetupPage';
import type { KinetixWizardStep } from '@/types/kinetix';
import KinetixButton from '../KinetixButton.vue';
import WizardBackButton from './WizardBackButton.vue';
import WizardProgressLine from './WizardProgressLine.vue';

/**
 * The `guided` look of the wizard: one question per screen. The step's label
 * is the question and its description the line under it; the content, the main
 * button and "Skip for now" follow. No step numbers: a back arrow and a thin
 * line, drawn in the header of the <KinetixSetupPage> around it when there is
 * one, or here when there isn't.
 *
 * Moving between steps slides the new one in and grows or shrinks the space
 * to fit it, with CSS transitions only. With reduced motion it just changes.
 */
const props = defineProps<{
    step: KinetixWizardStep;
    stepKey: string;
    /** 1 going forward, -1 going back: the side the step comes in from. */
    direction: 1 | -1;
    canGoBack: boolean;
    canSkip: boolean;
    busy: boolean;
    continueLabel: string;
    /** 0–100, or null to show no progress. */
    progress: number | null;
    progressText: string;
}>();

const emit = defineEmits<{
    (e: 'back'): void;
    (e: 'next'): void;
    (e: 'skip'): void;
}>();

const { t } = useI18n();
const reducedMotion = useKinetixReducedMotion();

const page = useKinetixSetupPage(
    reactive({
        canGoBack: computed(() => props.canGoBack),
        busy: computed(() => props.busy),
        progress: computed(() => props.progress),
        progressText: computed(() => props.progressText),
        back: () => emit('back'),
    }),
);

const root = ref<HTMLElement | null>(null);
const stage = ref<HTMLElement | null>(null);
const heading = ref<HTMLElement | null>(null);
const headingId = `kinetix-wizard-step-${useId()}`;

// Names the choice in a step that asks one thing and gives its field no label.
provide('kinetixWizardHeadingId', headingId);

/**
 * The question gets the focus on every move, so a screen reader reads it and
 * the keyboard starts from it. A step changed from outside, while the person
 * is somewhere else on the page, takes nothing from them.
 */
watch(
    () => props.stepKey,
    () => {
        const active = document.activeElement;
        const scope = page?.element.value ?? root.value;

        if (active && active !== document.body && !scope?.contains(active)) {
            return;
        }

        heading.value?.focus({ preventScroll: true });

        const top = heading.value?.getBoundingClientRect().top ?? 0;

        if (top < 0 || top > window.innerHeight) {
            heading.value?.scrollIntoView({ block: 'start' });
        }
    },
    { flush: 'post' },
);

let previousHeight = 0;

function onBeforeLeave(el: Element): void {
    // On its way out: nothing in it can be clicked, focused or read.
    (el as HTMLElement).inert = true;
    previousHeight = stage.value?.offsetHeight ?? 0;
}

function onEnter(el: Element): void {
    if (!stage.value || reducedMotion.value) {
        return;
    }

    stage.value.dataset.moving = '';
    stage.value.style.height = `${previousHeight}px`;
    void stage.value.offsetHeight;
    stage.value.style.height = `${(el as HTMLElement).offsetHeight}px`;
}

function settle(): void {
    if (stage.value) {
        delete stage.value.dataset.moving;
        stage.value.style.height = '';
    }
}

const TEXT_INPUTS = new Set([
    'text',
    'email',
    'tel',
    'url',
    'number',
    'password',
    'search',
]);

/**
 * Enter in a text input is the main button. Left alone: an input whose own
 * list is open, text still being composed, and an input of a form the step
 * itself holds (that form's submit is its owner's).
 */
function onEnterKey(event: KeyboardEvent): void {
    const input = event.target;

    if (
        event.defaultPrevented ||
        event.isComposing ||
        !(input instanceof HTMLInputElement) ||
        !TEXT_INPUTS.has(input.type) ||
        input.getAttribute('aria-expanded') === 'true' ||
        (input.form && root.value?.contains(input.form))
    ) {
        return;
    }

    event.preventDefault();
    emit('next');
}
</script>

<template>
    <div
        ref="root"
        data-kinetix-wizard="guided"
        class="min-w-0"
        @keydown.enter="onEnterKey"
    >
        <div
            v-if="!page && (canGoBack || progress !== null)"
            class="mb-6 gap-3 min-h-9 flex items-center"
        >
            <WizardBackButton
                v-if="canGoBack"
                :disabled="busy"
                @click="emit('back')"
            />
            <WizardProgressLine
                v-if="progress !== null"
                class="rounded-full"
                :value="progress"
                :text="progressText"
            />
        </div>

        <div
            ref="stage"
            class="kinetix-guided-stage relative"
            :data-framed="page ? '' : undefined"
            :style="{ '--kinetix-step-from': direction }"
        >
            <Transition
                name="kinetix-guided"
                :css="!reducedMotion"
                :duration="{ enter: 620, leave: 120 }"
                @before-leave="onBeforeLeave"
                @enter="onEnter"
                @after-enter="settle"
                @enter-cancelled="settle"
            >
                <div :key="stepKey" class="min-w-0">
                    <div class="mb-6">
                        <component
                            :is="page ? 'h1' : 'h2'"
                            :id="headingId"
                            ref="heading"
                            tabindex="-1"
                            class="text-2xl font-semibold tracking-tight sm:text-3xl scroll-mt-24 text-balance break-words text-foreground outline-none"
                        >
                            {{ step.label }}
                        </component>
                        <p
                            v-if="step.description"
                            class="mt-2 text-base text-pretty text-muted-foreground"
                        >
                            {{ step.description }}
                        </p>
                    </div>

                    <div class="min-w-0"><slot /></div>

                    <div>
                        <slot name="actions">
                            <div class="mt-8 gap-1.5 flex flex-col">
                                <KinetixButton
                                    size="lg"
                                    class="w-full"
                                    :loading="busy"
                                    data-test="wizard-continue"
                                    @click="emit('next')"
                                >
                                    {{ continueLabel }}
                                </KinetixButton>
                                <KinetixButton
                                    v-if="canSkip"
                                    variant="ghost"
                                    size="lg"
                                    class="w-full text-muted-foreground"
                                    :disabled="busy"
                                    data-test="wizard-skip"
                                    @click="emit('skip')"
                                >
                                    {{ t('kinetix.wizard_skip') }}
                                </KinetixButton>
                            </div>
                        </slot>
                    </div>
                </div>
            </Transition>
        </div>
    </div>
</template>

<style scoped>
.kinetix-guided-stage[data-moving] {
    /* The page around it clips the sides; elsewhere nobody does. */
    overflow: clip;
    transition: height 420ms cubic-bezier(0.22, 1, 0.36, 1);
}

.kinetix-guided-stage[data-moving][data-framed] {
    overflow: visible clip;
}

.kinetix-guided-leave-active {
    position: absolute;
    inset: 0 0 auto;
    transition:
        opacity 110ms ease-in,
        transform 110ms ease-in;
}

.kinetix-guided-leave-to {
    opacity: 0;
    transform: translateX(calc(var(--kinetix-step-from) * -1.5rem)) scale(0.985);
}

/* The question, its content and the buttons come in one after another. */
.kinetix-guided-enter-active > * {
    transition:
        opacity 400ms ease-out 90ms,
        transform 440ms cubic-bezier(0.22, 1, 0.36, 1) 90ms;
}

.kinetix-guided-enter-active > :nth-child(2) {
    transition-delay: 135ms;
}

.kinetix-guided-enter-active > :nth-child(3) {
    transition-delay: 180ms;
}

.kinetix-guided-enter-from > * {
    opacity: 0;
    transform: translateX(calc(var(--kinetix-step-from) * 2.25rem));
}
</style>
