<script setup lang="ts">
import { Check } from '@lucide/vue';
import { CheckboxRoot, RadioGroupItem, RadioGroupRoot } from 'reka-ui';
import { computed, inject, useId } from 'vue';
import { kinetixOptionList } from '@/composables/kinetixOptions';
import type { KinetixOptions } from '@/composables/kinetixOptions';
import { resolveIcon } from '@/composables/useKinetixIcons';
import type { KinetixOption, KinetixOptionDetail } from '@/types/kinetix';

/**
 * Options as cards, with an icon and a line of description: one answer (a
 * radio group: arrow keys move) or several (`multiple`: a checkbox each).
 * Up to `columns` side by side, fewer when they'd get too narrow.
 *
 * The `icon` slot (`{ option, checked }`) replaces a card's icon.
 */
const props = withDefaults(
    defineProps<{
        id?: string;
        value?: string | number | Array<string | number> | null;
        /** value → label, or a list when the order matters. */
        options?: KinetixOptions;
        /** Each option's description and icon name. */
        details?: KinetixOptionDetail[] | null;
        multiple?: boolean;
        columns?: number;
        disabled?: boolean;
        /**
         * Names the group. Without it, the question of the guided wizard step
         * around it does.
         */
        label?: string | null;
    }>(),
    {
        id: undefined,
        value: null,
        options: () => ({}),
        details: null,
        multiple: false,
        columns: 2,
        disabled: false,
        label: null,
    },
);

const emit = defineEmits<{
    (e: 'update:value', value: string | Array<string | number>): void;
}>();

defineSlots<{
    icon?: (props: { option: KinetixOption; checked: boolean }) => unknown;
}>();

const uid = useId();
const headingId = inject<string | null>('kinetixWizardHeadingId', null);

const items = computed(() => {
    const details = new Map(
        (props.details ?? []).map((detail) => [detail.value, detail]),
    );

    return kinetixOptionList(props.options).map((option, index) => {
        const detail = details.get(option.value);

        return {
            option,
            icon: detail?.icon ? resolveIcon(detail.icon) : null,
            description: detail?.description ?? null,
            labelId: `${uid}-${index}-label`,
            descriptionId: `${uid}-${index}-description`,
        };
    });
});

const selected = computed(
    () =>
        new Set(
            (Array.isArray(props.value) ? props.value : [props.value])
                .filter((value) => value !== null && value !== undefined)
                .map(String),
        ),
);

function toggle(value: string, checked: boolean): void {
    const current = Array.isArray(props.value) ? props.value : [];
    const others = current.filter((item) => String(item) !== value);

    emit('update:value', checked ? [...others, value] : others);
}

const groupAttrs = computed(() => ({
    id: props.id,
    'aria-label': props.label || undefined,
    'aria-labelledby': props.label ? undefined : (headingId ?? undefined),
}));

/** As many equal columns as fit, never more than `columns`. */
const grid = computed(() => ({
    gridTemplateColumns: `repeat(auto-fill, minmax(min(100%, max(9rem, calc((100% - ${(props.columns - 1) * 0.75}rem) / ${props.columns}))), 1fr))`,
}));

const CARD =
    'group gap-3 rounded-xl p-4 relative flex w-full cursor-pointer flex-col items-start border border-input bg-background text-start text-foreground transition-[color,background-color,border-color,box-shadow,transform] duration-200 outline-none hover:bg-accent/60 focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive data-[state=checked]:border-primary data-[state=checked]:inset-ring-1 data-[state=checked]:inset-ring-primary motion-reduce:transition-none motion-reduce:active:scale-100 dark:bg-input/30';
</script>

<template>
    <component
        :is="multiple ? 'div' : RadioGroupRoot"
        v-bind="
            multiple
                ? { ...groupAttrs, role: 'group', tabindex: -1 }
                : {
                      ...groupAttrs,
                      modelValue: [...selected][0] ?? '',
                      disabled,
                      'onUpdate:modelValue': (value: string) =>
                          emit('update:value', value),
                  }
        "
        class="gap-3 grid outline-none"
        :style="grid"
    >
        <component
            :is="multiple ? CheckboxRoot : RadioGroupItem"
            v-for="item in items"
            :key="item.option.value"
            v-bind="
                multiple
                    ? {
                          modelValue: selected.has(item.option.value),
                          disabled,
                          'onUpdate:modelValue': (
                              checked: boolean | 'indeterminate',
                          ) => toggle(item.option.value, checked === true),
                      }
                    : { value: item.option.value }
            "
            :class="CARD"
            :aria-labelledby="item.labelId"
            :aria-describedby="
                item.description ? item.descriptionId : undefined
            "
            data-kinetix-choice-card
        >
            <slot
                name="icon"
                :option="item.option"
                :checked="selected.has(item.option.value)"
            >
                <component
                    :is="item.icon"
                    v-if="item.icon"
                    aria-hidden="true"
                    class="size-6 shrink-0"
                    :stroke-width="1.75"
                />
            </slot>
            <span class="min-w-0 w-full">
                <span
                    :id="item.labelId"
                    class="text-sm font-medium pr-6 block break-words"
                    >{{ item.option.label }}</span
                >
                <span
                    v-if="item.description"
                    :id="item.descriptionId"
                    class="mt-0.5 text-sm block break-words text-muted-foreground"
                    >{{ item.description }}</span
                >
            </span>
            <span
                aria-hidden="true"
                class="kinetix-choice-tick top-3.5 right-3.5 size-5 absolute flex scale-0 items-center justify-center rounded-full bg-primary text-primary-foreground group-data-[state=checked]:scale-100"
            >
                <Check class="size-3" :stroke-width="3" />
            </span>
        </component>
    </component>
</template>

<style scoped>
/* A small overshoot as the tick lands. */
.kinetix-choice-tick {
    transition: scale 320ms cubic-bezier(0.34, 1.56, 0.64, 1);
}

@media (prefers-reduced-motion: reduce) {
    .kinetix-choice-tick {
        transition: none;
    }
}
</style>
