<script setup lang="ts">
import { Check, Copy, Eye, EyeOff } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { useKinetixClipboard } from '@/composables/useKinetixClipboard';
import { inputClass } from '@/composables/useKinetixShadcnVariants';
import KinetixTooltip from './primitives/KinetixTooltip.vue';

/**
 * A text input with a click-to-copy button and/or a reveal toggle. When
 * `revealable` the value is masked (password-style) until revealed — ideal for
 * API keys, tokens and secrets. Used by TextInput's `copyable()`/`revealable()`.
 */
const props = withDefaults(
    defineProps<{
        id?: string;
        value?: string | null;
        inputType?: string;
        placeholder?: string;
        disabled?: boolean;
        copyable?: boolean;
        revealable?: boolean;
    }>(),
    {
        id: undefined,
        value: '',
        inputType: 'text',
        placeholder: undefined,
        disabled: false,
        copyable: false,
        revealable: false,
    },
);

const emit = defineEmits<{
    (e: 'update:value', value: string): void;
}>();

// Attributes (aria wiring, autocomplete, data-*…) belong on the input itself.
defineOptions({ inheritAttrs: false });

const { t } = useI18n();

const revealed = ref(false);
const { status: copyStatus, copy: copyToClipboard } = useKinetixClipboard();

const resolvedType = computed(() =>
    props.revealable && !revealed.value ? 'password' : props.inputType,
);

const copy = (): Promise<boolean> => copyToClipboard(String(props.value ?? ''));
</script>

<template>
    <div class="relative">
        <!-- $attrs first: the id, value and the reveal's type always win. -->
        <input
            v-bind="$attrs"
            :id="id"
            :value="value"
            :type="resolvedType"
            :placeholder="placeholder"
            :disabled="disabled"
            :class="[inputClass, 'pr-16']"
            @input="
                emit('update:value', ($event.target as HTMLInputElement).value)
            "
        />
        <div
            class="inset-y-0 right-0 gap-0.5 pr-1.5 absolute flex items-center"
        >
            <KinetixTooltip
                v-if="revealable"
                label
                :text="revealed ? t('kinetix.hide') : t('kinetix.reveal')"
            >
                <button
                    type="button"
                    class="size-7 flex items-center justify-center rounded-md text-muted-foreground transition-colors hover:text-foreground"
                    :aria-label="
                        revealed ? t('kinetix.hide') : t('kinetix.reveal')
                    "
                    @click="revealed = !revealed"
                >
                    <EyeOff v-if="revealed" class="size-4" />
                    <Eye v-else class="size-4" />
                </button>
            </KinetixTooltip>
            <KinetixTooltip v-if="copyable" label :text="t('kinetix.copy')">
                <button
                    type="button"
                    class="size-7 flex items-center justify-center rounded-md text-muted-foreground transition-colors hover:text-foreground"
                    :aria-label="t('kinetix.copy')"
                    @click="copy"
                >
                    <Check
                        v-if="copyStatus === 'copied'"
                        class="size-4 text-success"
                    />
                    <Copy v-else class="size-4" />
                </button>
            </KinetixTooltip>
        </div>
    </div>
</template>
