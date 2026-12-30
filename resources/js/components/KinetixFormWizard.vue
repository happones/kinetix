<script setup lang="ts">
import { computed, inject, ref, watch } from 'vue';
import type { Ref } from 'vue';
import { useI18n } from 'vue-i18n';
import {
    fieldRequirements,
    requirementViolation,
} from '@/composables/kinetixFieldConstraints';
import { useKinetixFieldConditions } from '@/composables/useKinetixFieldConditions';
import { useKinetixFieldId } from '@/composables/useKinetixFieldId';
import { focusField, schemaHasError } from '@/composables/useKinetixFormErrors';
import {
    requestedIndex,
    writeQueryParam,
} from '@/composables/useKinetixQueryParam';
import {
    gridColumnVars,
    resolveColumns,
} from '@/composables/useKinetixResponsiveGrid';
import {
    holdsTourTarget,
    onTourReveal,
} from '@/composables/useKinetixTourReveal';
import type { KinetixWizardStep } from '@/types/kinetix';
import KinetixFormSchema from './KinetixFormSchema.vue';
import KinetixWizard from './KinetixWizard.vue';

/**
 * Renders a `wizard` form-layout component: maps each `wizard-step` to a
 * KinetixWizard step whose content recurses back into KinetixFormSchema.
 * Advancing is gated on the current step's required fields being filled
 * (client-side); server validation still applies on submit.
 *
 * Validation-aware: steps whose fields hold an error are marked on the
 * indicator, navigable regardless of linear gating, and when errors arrive the
 * wizard jumps to the first offending step (unless the current one has one).
 *
 * URL-aware: when the server sends a `queryParam`, the current step lives in
 * the query string (`?step=billing`), so a reload or a shared link reopens it
 * — but never past a step whose required fields are still empty (a reload of
 * a create form starts over at the first incomplete step). Never inside a
 * modal (`flat`).
 *
 * The `guided` variant asks one thing per screen. It says what is missing
 * instead of not moving, passes over a step whose fields are all hidden by
 * their conditions, puts a skipped step back as the form opened it, and its
 * last button submits the form around it.
 */
const props = defineProps<{
    comp: any;
    values: Record<string, any>;
    errors: Record<string, string>;
    /** Forwarded to nested schemas: chrome-free Sections inside modals. */
    flat?: boolean;
}>();

const emit = defineEmits<{
    (e: 'update:value', name: string, value: any): void;
}>();

const { t } = useI18n();
const fieldId = useKinetixFieldId();
const guided = computed(() => props.comp.variant === 'guided');

const steps = computed<KinetixWizardStep[]>(() =>
    (props.comp.schema ?? []).map((s: any, i: number) => ({
        // The step's key names it in the indicator (`data-kinetix-wizard-step`).
        key: s.urlKey ?? String(i),
        label: s.heading,
        description: s.description,
        icon: s.icon,
        color: s.color,
        continueLabel: s.continueLabel,
        hidden: guided.value && isPassedOver(s),
        skippable: guided.value && Boolean(s.isSkippable) && canSkip(s),
    })),
);

const current = ref(0);

const errorKeys = computed(() => Object.keys(props.errors ?? {}));

const stepHasError = (index: number): boolean =>
    schemaHasError(props.comp.schema?.[index]?.schema, errorKeys.value);

const errorSteps = computed<number[]>(() =>
    (props.comp.schema ?? [])
        .map((_: any, i: number) => i)
        .filter((i: number) => stepHasError(i)),
);

// Jump to the first step with an error when the error set changes, unless the
// current step already has one (avoids yanking the user during live editing).
watch(
    errorKeys,
    (keys) => {
        if (keys.length === 0 || stepHasError(current.value)) {
            return;
        }

        if (errorSteps.value.length > 0) {
            current.value = errorSteps.value[0];
        }
    },
    { deep: true },
);

const { resolve } = useKinetixFieldConditions();

// Fields that repeat their schema per item: their sub-fields read each item's
// values, not the form's, and are validated on submit.
const ITEM_LISTS = new Set(['repeater', 'table-repeater']);

interface StepRequirement {
    name: string;
    /** Items an item list needs; any other field just needs a value. */
    minItems: number;
}

/**
 * What a step needs filled to move on, as the form shows it NOW: a
 * conditionally hidden field never blocks (the user can't see it) and a
 * `requiredWhen` field blocks only while its condition holds — the same
 * conditions the server applies on submit. An item list counts its own items
 * (`required()`, `minItems()`); the guard doesn't walk into them. A withheld
 * field already has a stored value the server keeps when it's left blank, so
 * an empty one never blocks either.
 */
function requirements(nodes: any[]): StepRequirement[] {
    return shownNodes(nodes).flatMap((n) => {
        const isItemList = ITEM_LISTS.has(n.type);
        const required =
            Boolean(resolve(n, props.values).required ?? n.isRequired) &&
            n.isWithheld !== true;
        const minItems = Math.max(
            required ? 1 : 0,
            isItemList ? (n.minItems ?? 0) : 0,
        );

        return n.name && minItems > 0 ? [{ name: n.name, minItems }] : [];
    });
}

/**
 * Every node of a step, its layouts' children included but not an item
 * list's; without `all`, only the ones shown now.
 */
function shownNodes(nodes: any[], all = false): any[] {
    return (nodes ?? []).flatMap((n) => {
        if (!all && !resolve(n, props.values).visible) {
            return [];
        }

        return Array.isArray(n.schema) && !ITEM_LISTS.has(n.type)
            ? [n, ...shownNodes(n.schema, all)]
            : [n];
    });
}

function meets(value: any, minItems: number): boolean {
    if (Array.isArray(value)) {
        return value.length >= minItems;
    }

    if (value !== null && typeof value === 'object') {
        return Object.keys(value).length >= minItems;
    }

    return !(value === null || value === undefined || value === '');
}

function isComplete(index: number): boolean {
    const step = props.comp.schema?.[index];

    if (!step) {
        return true;
    }

    return requirements(step.schema ?? []).every(({ name, minItems }) =>
        meets(props.values[name], minItems),
    );
}

// ----- `guided` variant -----------------------------------------------------

/**
 * The values the form opened with, or the ones the server sent after a save:
 * what a skipped step goes back to.
 */
const formData = inject<Ref<Record<string, any>> | null>(
    'kinetixFormData',
    null,
);
const mountedWith = { ...props.values };
const openedWith = computed<Record<string, any>>(
    () => formData?.value ?? mountedWith,
);

/** Its conditions hide every field it has, so there is nothing to ask. */
function isPassedOver(step: any): boolean {
    const isField = (n: any): boolean =>
        Boolean(n.name) && n.type !== 'placeholder' && n.type !== 'hidden';
    const isShownText = (n: any): boolean => n.type === 'placeholder';

    return (
        shownNodes(step.schema, true).some(isField) &&
        !shownNodes(step.schema).some((n) => isField(n) || isShownText(n))
    );
}

/** Skipping must not leave a required field empty: the server would refuse. */
function canSkip(step: any): boolean {
    return requirements(step.schema ?? []).every(({ name, minItems }) =>
        meets(openedWith.value[name], minItems),
    );
}

function onSkip(index: number): void {
    for (const { name } of shownNodes(props.comp.schema[index]?.schema, true)) {
        if (name && props.values[name] !== openedWith.value[name]) {
            emit('update:value', name, openedWith.value[name] ?? null);
        }
    }
}

const fieldLabel = inject<(name: string) => string>(
    'kinetixFieldLabel',
    (name) => name,
);

/** The step the person tried to leave with something missing. */
const refused = ref<number | null>(null);

/** What is wrong in a step, by field: blank, or against the field's rules. */
function problems(index: number): Record<string, string> {
    const schema = props.comp.schema?.[index]?.schema ?? [];
    const found: Record<string, string> = {};

    for (const { name, constraints } of shownNodes(schema)) {
        const violation =
            name && constraints
                ? requirementViolation(
                      fieldRequirements(constraints, t, fieldLabel),
                      props.values[name],
                      props.values,
                      t,
                  )
                : null;

        if (violation) {
            found[name] = violation;
        }
    }

    for (const { name, minItems } of requirements(schema)) {
        if (!meets(props.values[name], minItems)) {
            found[name] = t('kinetix.wizard_answer_required');
        }
    }

    return found;
}

/** The server's errors, plus what kept the person from moving on. */
const shownErrors = computed<Record<string, string>>(() =>
    refused.value === current.value
        ? { ...problems(current.value), ...props.errors }
        : props.errors,
);

watch(current, () => (refused.value = null));

/** Whether a step can be left. A guided one says why not. */
function beforeNext(index: number): boolean {
    if (!guided.value) {
        return isComplete(index);
    }

    const [first] = Object.keys(problems(index));

    if (first === undefined) {
        return true;
    }

    refused.value = index;
    focusField(fieldId(first));

    return false;
}

const wizard = ref<InstanceType<typeof KinetixWizard> | null>(null);
/** The save the form started, when the host reports it. */
const processing = inject<Ref<boolean> | null>('kinetixFormProcessing', null);

function onFinish(): void {
    if (guided.value) {
        (wizard.value?.$el as HTMLElement | undefined)
            ?.closest('form')
            ?.requestSubmit();
    }
}

const urlParam = computed<string | null>(() =>
    props.flat ? null : (props.comp.queryParam ?? null),
);

/** The step the URL asks for, held back at the first incomplete step before it. */
function stepFromUrl(): number {
    const requested = requestedIndex(props.comp.schema, urlParam.value);

    for (let index = 0; index < requested; index++) {
        if (!isComplete(index)) {
            return index;
        }
    }

    return Math.max(0, requested);
}

function writeStep(index: number): void {
    const key = props.comp.schema?.[index]?.urlKey;

    if (urlParam.value && key) {
        writeQueryParam(urlParam.value, key);
    }
}

current.value = stepFromUrl();

// A tour about to highlight a field in a step opens that step — unless a step
// before it still has required fields empty (the same rule the URL follows):
// then the tour points at the step in the indicator instead.
onTourReveal((request) => {
    const index = (props.comp.schema ?? []).findIndex((step: any) =>
        holdsTourTarget(step.schema, request),
    );

    if (index === -1 || index === current.value) {
        return;
    }

    for (let before = 0; before < index; before++) {
        if (!isComplete(before)) {
            const key = props.comp.schema[index]?.urlKey ?? String(index);
            request.fallback = `[data-kinetix-wizard-step="${CSS.escape(key)}"]`;

            return;
        }
    }

    current.value = index;
});

// Held back from the step the link named: say so in the URL too, so it never
// shows one step while naming another.
if (requestedIndex(props.comp.schema, urlParam.value) > current.value) {
    writeStep(current.value);
}

watch(current, writeStep);
</script>

<template>
    <KinetixWizard
        ref="wizard"
        v-model:step="current"
        :steps="steps"
        :variant="comp.variant || 'stepper'"
        :orientation="comp.orientation || 'horizontal'"
        :step-layout="comp.stepLayout || 'inline'"
        :full-width="comp.fullWidth ?? true"
        :slug="comp.slug"
        :error-steps="errorSteps"
        :before-next="beforeNext"
        :busy="processing ?? false"
        :progress-line="comp.hasProgressLine ?? true"
        @skip="onSkip"
        @finish="onFinish"
    >
        <template #default="{ index }">
            <div class="kinetix-grid-host">
                <div
                    class="kinetix-grid gap-4 grid"
                    :style="
                        gridColumnVars(
                            resolveColumns(comp.schema?.[index]?.columns),
                        )
                    "
                >
                    <KinetixFormSchema
                        :schema="comp.schema?.[index]?.schema ?? []"
                        :values="values"
                        :errors="shownErrors"
                        :parent-columns="
                            resolveColumns(comp.schema?.[index]?.columns)
                        "
                        :flat="flat"
                        @update:value="
                            (name, val) => emit('update:value', name, val)
                        "
                    />
                </div>
            </div>
        </template>
    </KinetixWizard>
</template>
