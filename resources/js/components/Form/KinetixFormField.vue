<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import type { Component } from 'vue';
import { useI18n } from 'vue-i18n';
import { dateBounds } from '@/composables/kinetixFieldConstraints';
import { kinetixComponentOf } from '@/composables/kinetixLazy';
import type { KinetixLazyComponent } from '@/composables/kinetixLazy';
import {
    isKinetixClearValue,
    KINETIX_CLEAR_VALUE,
} from '@/composables/kinetixWriteOnly';
import { useKinetixAnnounce } from '@/composables/useKinetixAnnounce';
import { useKinetixFieldId } from '@/composables/useKinetixFieldId';
import KinetixButton from '../KinetixButton.vue';
import CheckboxField from './fields/CheckboxField.vue';
import HiddenField from './fields/HiddenField.vue';
import SelectField from './fields/SelectField.vue';
import TextareaField from './fields/TextareaField.vue';
import TextInputField from './fields/TextInputField.vue';
import ToggleField from './fields/ToggleField.vue';
import { KINETIX_FORM_FIELD_LOADERS as LAZY } from './kinetixFormFieldLoaders';
import { kinetixCustomFormField } from './kinetixFormFieldRegistry';

const props = defineProps<{
    comp: any;
    values: Record<string, any>;
    errors: Record<string, string>;
    /** Another id on the describedby chain: the rules' hints. */
    describedBy?: string;
}>();

const emit = defineEmits<{ (e: 'update', value: any): void }>();

const { t } = useI18n();
const fieldId = useKinetixFieldId();

/**
 * Field-type → component map. Resolving by lookup (O(1)) rather than a ~35-way
 * `v-if`/`v-else-if` chain keeps the render fn flat, avoids re-evaluating every
 * branch on each update, and makes adding a field type a one-line entry. Each
 * dedicated field shares the `{ comp, value } -> update` contract.
 *
 * Layout nodes and the recursive inline `repeater` are handled by
 * `KinetixFormSchema` directly (the repeater renders the schema recursively).
 *
 * Only the core types every form uses are imported here; the rest are lazy
 * entries (see kinetixFormFieldLoaders) that KinetixForm starts downloading as
 * soon as it sees them in the schema.
 */
const DEDICATED_FIELDS: Record<string, Component | KinetixLazyComponent> = {
    'text-input': TextInputField,
    select: SelectField,
    checkbox: CheckboxField,
    toggle: ToggleField,
    textarea: TextareaField,
    'date-picker': LAZY['date-picker'],
    'datetime-picker': LAZY['datetime-picker'],
    'time-picker': LAZY['time-picker'],
    'month-picker': LAZY['month-picker'],
    'year-picker': LAZY['year-picker'],
    'week-picker': LAZY['week-picker'],
    'color-picker': LAZY['color-picker'],
    hidden: HiddenField,
};

/**
 * Straight passthroughs to an existing Kinetix control: a `:value` +
 * `@update:value` component plus a per-type prop builder. Kept as map entries
 * rather than one wrapper file each.
 */
type Delegate = {
    component: Component | KinetixLazyComponent;
    props: (comp: any, values: Record<string, any>) => Record<string, unknown>;
};

const DELEGATE_FIELDS: Record<string, Delegate> = {
    'phone-input': {
        component: LAZY['phone-input'],
        props: (c) => ({
            id: fieldId(c.name),
            config: c.phoneConfig,
            disabled: c.isDisabled,
            placeholder: c.placeholder,
        }),
    },
    'slug-input': {
        component: LAZY['slug-input'],
        props: (c, values) => ({
            id: fieldId(c.name),
            source: c.slugConfig?.from ? values[c.slugConfig.from] : null,
            config: c.slugConfig,
            disabled: c.isDisabled,
            placeholder: c.placeholder,
        }),
    },
    'generator-input': {
        component: LAZY['generator-input'],
        props: (c, values) => ({
            id: fieldId(c.name),
            config: c.generatorConfig,
            // Sibling values power a username `pattern` ({first}.{last}).
            values,
            disabled: c.isDisabled,
            placeholder: c.placeholder,
        }),
    },
    'json-input': {
        component: LAZY['json-input'],
        props: (c) => ({
            id: fieldId(c.name),
            disabled: c.isDisabled,
            placeholder: c.placeholder,
            rows: Number(c.extraInputAttributes?.rows) || undefined,
        }),
    },
    'signature-pad': {
        component: LAZY['signature-pad'],
        props: (c) => ({ config: c.signatureConfig, disabled: c.isDisabled }),
    },
    slider: {
        component: LAZY['slider'],
        props: (c) => ({
            id: fieldId(c.name),
            config: c.numberConfig,
            disabled: c.isDisabled,
        }),
    },
    rating: {
        component: LAZY['rating'],
        props: (c) => ({ config: c.ratingConfig, disabled: c.isDisabled }),
    },
    'pin-input': {
        component: LAZY['pin-input'],
        props: (c) => ({
            id: fieldId(c.name),
            config: c.pinConfig,
            disabled: c.isDisabled,
        }),
    },
    'number-field': {
        component: LAZY['number-field'],
        props: (c) => ({
            id: fieldId(c.name),
            config: c.numberConfig,
            disabled: c.isDisabled,
            placeholder: c.placeholder,
        }),
    },
    'rich-editor': {
        component: LAZY['rich-editor'],
        props: (c) => ({
            editor: c.editor,
            disabled: c.isDisabled,
            placeholder: c.placeholder,
        }),
    },
    'business-hours': {
        component: LAZY['business-hours'],
        props: (c) => ({
            disabled: c.isDisabled,
            hour12: c.hour12 ?? true,
            minuteStep: c.minuteStep ?? 5,
        }),
    },
    'address-picker': {
        component: LAZY['address-picker'],
        props: (c) => ({
            fields: c.addressFields,
            countries: c.options,
            disabled: c.isDisabled,
            locationsToken: c.addressLocations ?? null,
            required: c.addressRequired ?? [],
            neighborhoods: c.addressNeighborhoods ?? false,
            postalCodeLookup: c.addressPostalCodeLookup ?? false,
        }),
    },
    'map-picker': {
        component: LAZY['map-picker'],
        props: (c, values) => ({
            id: fieldId(c.name),
            config: c.mapConfig,
            disabled: c.isDisabled,
            // "Locate from the address" reads the address fields.
            values,
        }),
    },
    'date-range-picker': {
        component: LAZY['date-range-picker'],
        props: (c) => ({
            id: fieldId(c.name),
            native: !c.useCalendar,
            disabled: c.isDisabled,
            placeholder: c.placeholder,
            locale: c.dateLocale,
            weekdayFormat: c.weekdayFormat,
            numberOfMonths: c.numberOfMonths,
            fixedWeeks: c.fixedWeeks,
            minValue: c.minValue,
            maxValue: c.maxValue,
            confirm: c.confirm,
            showToday: c.showToday,
            highlightCurrent: c.highlightCurrent ?? true,
            closeOnSelect: c.closeOnSelect ?? true,
            timezone: c.timezone,
        }),
    },
    radio: {
        component: LAZY['radio'],
        props: (c) => ({
            options: c.options,
            inline: c.isInline,
            disabled: c.isDisabled,
        }),
    },
    'checkbox-list': {
        component: LAZY['checkbox-list'],
        props: (c) => ({
            options: c.options,
            inline: c.isInline,
            bulkToggleable: c.isBulkToggleable,
            disabled: c.isDisabled,
            searchable: c.isSearchable,
            searchToken: c.searchToken,
        }),
    },
    // Radio and CheckboxList with `->cards()`.
    'choice-cards': {
        component: LAZY['choice-cards'],
        props: (c) => ({
            id: fieldId(c.name),
            label: c.label,
            options: c.options,
            details: c.optionDetails,
            multiple: c.isMultiple,
            columns: c.columns ?? 2,
            disabled: c.isDisabled,
        }),
    },
    'tags-input': {
        component: LAZY['tags-input'],
        props: (c) => ({
            id: fieldId(c.name),
            disabled: c.isDisabled,
            placeholder: c.placeholder,
            ignoreCase: c.constraints?.distinct === 'ignore_case',
            maxItems: c.constraints?.items?.max ?? null,
        }),
    },
    'key-value': {
        component: LAZY['key-value'],
        props: (c) => ({
            id: fieldId(c.name),
            disabled: c.isDisabled,
            keys: c.constraints?.keys ?? null,
        }),
    },
    'file-upload': {
        component: LAZY['file-upload'],
        props: (c) => ({
            uploadToken: c.uploadToken,
            isMultiple: c.isMultiple,
            acceptedFileTypes: c.acceptedFileTypes,
            maxSize: c.maxSize,
            isImage: c.isImage,
            maxFiles: c.maxFiles,
            disabled: c.isDisabled,
            constraints: c.constraints,
            previewUrls: c.previewUrls ?? null,
        }),
    },
    'media-library': {
        component: LAZY['media-library'],
        props: (c) => ({
            uploadToken: c.uploadToken,
            acceptedFileTypes: c.acceptedFileTypes,
            isImage: c.isImage,
            maxFiles: c.maxFiles,
            reorderable: c.isReorderable,
            disabled: c.isDisabled,
        }),
    },
};

/**
 * The field as its control gets it: a date field's picker bounded by what its
 * rules allow (`after:today`, `before:ends_on`), read against the current
 * values so a range's two ends keep each other in order.
 */
const DATE_TYPES = ['date-picker', 'datetime-picker'];

/**
 * A withheld field has a stored value the server never sends (a secret, an
 * encrypted setting): the control renders empty, so its placeholder says a value
 * exists and that leaving it blank keeps it. A field's own placeholder wins.
 */
const withheld = computed<boolean>(
    () => props.comp.isWithheld === true && props.comp.type !== 'hidden',
);

const baseComp = computed(() =>
    withheld.value && !props.comp.placeholder
        ? {
              ...props.comp,
              placeholder: t('kinetix.form_withheld_placeholder'),
          }
        : props.comp,
);

/**
 * A clearable withheld field (write-only, its own stored value, not required)
 * offers "Remove saved value": the field's value becomes the clear sentinel,
 * which the server turns into a removal on save. The control shows it as
 * empty, typing cancels the clear, and Undo goes back to blank (= keep).
 */
const clearable = computed<boolean>(
    () => withheld.value && props.comp.isClearable === true,
);
const cleared = computed<boolean>(
    () => clearable.value && isKinetixClearValue(props.values[props.comp.name]),
);

/** What the control renders: never the sentinel itself. */
const controlValue = computed<any>(() =>
    isKinetixClearValue(props.values[props.comp.name])
        ? ''
        : props.values[props.comp.name],
);

const { announce } = useKinetixAnnounce();
const clearButton = ref<InstanceType<typeof KinetixButton> | null>(null);
const undoButton = ref<InstanceType<typeof KinetixButton> | null>(null);

function focusButton(button: InstanceType<typeof KinetixButton> | null): void {
    (button?.$el as HTMLElement | undefined)?.focus();
}

// The button the user pressed disappears with the state it changes: once the
// parent has applied the new value and the DOM has followed, focus moves to
// the button that takes its place.
let focusAfterChange: boolean | null = null;

watch(
    cleared,
    (now) => {
        if (focusAfterChange !== now) {
            return;
        }

        focusAfterChange = null;
        focusButton(now ? undoButton.value : clearButton.value);
    },
    { flush: 'post' },
);

function clearSaved(): void {
    focusAfterChange = true;
    emit('update', KINETIX_CLEAR_VALUE);
    announce(t('kinetix.form_withheld_cleared'));
}

function undoClear(): void {
    focusAfterChange = false;
    emit('update', '');
    announce(t('kinetix.form_withheld_hint'));
}

/**
 * A control's update. While cleared, an empty update (a blur, a reset) is not
 * the user typing, so it doesn't cancel the clear; any real value does.
 */
function onControlUpdate(value: any): void {
    if (cleared.value && (value === '' || value === null)) {
        return;
    }

    emit('update', value);
}

const fieldComp = computed(() => {
    const comp = baseComp.value;

    if (!DATE_TYPES.includes(comp.type) || !comp.constraints?.dates?.length) {
        return comp;
    }

    const { min, max } = dateBounds(
        comp.constraints,
        props.values,
        { min: comp.minValue, max: comp.maxValue },
        comp.type === 'datetime-picker',
    );

    return { ...comp, minValue: min, maxValue: max };
});

/**
 * Resolved from the TYPE alone: a lazy entry answers its loading wrapper until
 * its code arrives and the real component after, so re-resolving on every
 * `comp` change would swap the two mid-edit and remount the control. The type
 * computed only notifies when the type string itself changes.
 */
const fieldType = computed<string>(() => props.comp.type);

const tableRepeater = computed<Component | null>(() =>
    fieldType.value === 'table-repeater'
        ? kinetixComponentOf(LAZY['table-repeater'])
        : null,
);
const dedicated = computed<Component | null>(() => {
    const entry = DEDICATED_FIELDS[fieldType.value];

    return entry ? kinetixComponentOf(entry) : null;
});
const delegate = computed<Delegate | null>(
    () => DELEGATE_FIELDS[fieldType.value] ?? customDelegate(fieldType.value),
);

/**
 * A field type of the app's own (registerKinetixFormField), rendered like a
 * built-in passthrough: `value` in, `update:value` out.
 */
function customDelegate(type: string): Delegate | null {
    if (DEDICATED_FIELDS[type] || type === 'table-repeater') {
        return null;
    }

    const custom = kinetixCustomFormField(type);

    if (!custom) {
        return null;
    }

    return {
        component: custom.component,
        props: (c, values) =>
            custom.props
                ? custom.props(c, values, fieldId(c.name))
                : {
                      id: fieldId(c.name),
                      config: c.fieldConfig ?? null,
                      disabled: c.isDisabled,
                  },
    };
}
const delegateComponent = computed<Component | null>(() =>
    delegate.value ? kinetixComponentOf(delegate.value.component) : null,
);

/**
 * Describedby/error wiring for assistive tech: `aria-describedby` chains the
 * helper text (`<name>-help`) and the error (`<name>-error`) ids that
 * KinetixFormSchema renders, plus the withheld hint (`<name>-withheld`) rendered
 * here, and `aria-invalid` flips the field into its
 * destructive state (the shadcn input/textarea classes style it). Bound via
 * fallthrough attrs so every field type gets it without per-field plumbing.
 */
const errorA11yAttrs = computed<Record<string, string | undefined>>(() => {
    const hasError = !!props.errors[props.comp.name];

    const describedBy = [
        props.comp.description ? fieldId(`${props.comp.name}-help`) : null,
        withheld.value
            ? fieldId(
                  `${props.comp.name}-${cleared.value ? 'cleared' : 'withheld'}`,
              )
            : null,
        props.describedBy ?? null,
        hasError ? fieldId(`${props.comp.name}-error`) : null,
    ]
        .filter(Boolean)
        .join(' ');

    return {
        ...(hasError ? { 'aria-invalid': 'true' } : {}),
        ...(describedBy ? { 'aria-describedby': describedBy } : {}),
    };
});
</script>

<template>
    <!-- Repeater with nested table columns (self-contained). -->
    <component
        :is="tableRepeater"
        v-if="tableRepeater"
        :comp="comp"
        :value="values[comp.name]"
        :errors="errors"
        @update="emit('update', $event)"
    />

    <!-- Dedicated field components (custom markup / internal branching). -->
    <component
        :is="dedicated"
        v-else-if="dedicated"
        :comp="fieldComp"
        :value="controlValue"
        v-bind="errorA11yAttrs"
        @update="onControlUpdate"
    />

    <!-- Straight passthroughs to an existing Kinetix control. -->
    <component
        :is="delegateComponent"
        v-else-if="delegate"
        :value="controlValue"
        v-bind="{ ...delegate.props(baseComp, values), ...errorA11yAttrs }"
        @update:value="onControlUpdate"
    />

    <!-- A stored value exists but isn't sent: blank keeps it. -->
    <p
        v-if="withheld && !clearable && (dedicated || delegate)"
        :id="fieldId(`${comp.name}-withheld`)"
        class="text-xs mt-1 text-muted-foreground"
    >
        {{ t('kinetix.form_withheld_hint') }}
    </p>

    <!-- …and it can be removed: the clear control, then its status + Undo. -->
    <div
        v-else-if="clearable && (dedicated || delegate)"
        class="gap-x-2 text-xs mt-1 flex flex-wrap items-center text-muted-foreground"
        :data-test="`${comp.name}-withheld-clear`"
    >
        <template v-if="cleared">
            <p :id="fieldId(`${comp.name}-cleared`)">
                {{ t('kinetix.form_withheld_cleared') }}
            </p>
            <KinetixButton
                ref="undoButton"
                variant="link"
                size="sm"
                :disabled="comp.isDisabled"
                @click="undoClear"
            >
                {{ t('kinetix.form_withheld_undo') }}
            </KinetixButton>
        </template>
        <template v-else>
            <p :id="fieldId(`${comp.name}-withheld`)">
                {{ t('kinetix.form_withheld_hint') }}
            </p>
            <KinetixButton
                ref="clearButton"
                variant="link"
                size="sm"
                :disabled="comp.isDisabled"
                @click="clearSaved"
            >
                {{ t('kinetix.form_withheld_clear') }}
            </KinetixButton>
        </template>
    </div>
</template>
