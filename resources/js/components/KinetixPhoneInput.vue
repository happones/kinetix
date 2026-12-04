<script setup lang="ts">
import { computed, ref, useAttrs, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { inputClass } from '@/composables/useKinetixShadcnVariants';
import KinetixCombobox from './KinetixCombobox.vue';

interface PhoneCountry {
    code: string;
    name: string;
    dial: string;
}
interface PhoneConfig {
    defaultCountry?: string | null;
    countries?: PhoneCountry[] | null;
}

/**
 * International phone field: a searchable country selector (flag + dial code) and
 * a national-number input. Emits the full E.164-style string, e.g. "+5215512345678".
 */
const props = withDefaults(
    defineProps<{
        /** The field's id: what its label points at. */
        id?: string;
        value?: string | null;
        config?: PhoneConfig | null;
        disabled?: boolean;
        placeholder?: string | null;
    }>(),
    { value: null, config: null, disabled: false, placeholder: null },
);

const emit = defineEmits<{ (e: 'update:value', value: string): void }>();

defineOptions({ inheritAttrs: false });

// aria-* (describedby, invalid…) describe the number field; class and data-*
// stay on the wrapper.
const attrs = useAttrs();
const inputAttrs = computed(() =>
    Object.fromEntries(
        Object.entries(attrs).filter(([key]) => key.startsWith('aria-')),
    ),
);
const boxAttrs = computed(() =>
    Object.fromEntries(
        Object.entries(attrs).filter(([key]) => !key.startsWith('aria-')),
    ),
);

const { t, locale } = useI18n();

const countries = computed<PhoneCountry[]>(() => props.config?.countries ?? []);

/** ISO code → flag emoji via regional indicator symbols. */
function flag(code: string): string {
    if (code.length !== 2) {
        return '';
    }

    return String.fromCodePoint(
        ...[...code.toUpperCase()].map((c) => 0x1f1e6 + c.charCodeAt(0) - 65),
    );
}

// The server sends English names; the browser names each country in the
// app's language. A code it cannot name keeps the server's name.
function countryName(
    names: Intl.DisplayNames | null,
    country: PhoneCountry,
): string {
    try {
        const name = names?.of(country.code);

        return name && name !== country.code ? name : country.name;
    } catch {
        return country.name;
    }
}

// Combobox options in the language's alphabetical order: code → "🇲🇽 México +52".
const options = computed<Record<string, string>>(() => {
    let names: Intl.DisplayNames | null = null;

    try {
        names = new Intl.DisplayNames(locale.value, { type: 'region' });
    } catch {
        names = null;
    }

    const collator = new Intl.Collator(locale.value);
    const out: Record<string, string> = {};

    countries.value
        .map((c) => ({ ...c, label: countryName(names, c) }))
        .sort((a, b) => collator.compare(a.label, b.label))
        .forEach((c) => {
            out[c.code] = `${flag(c.code)} ${c.label} +${c.dial}`;
        });

    return out;
});

const dialFor = (code: string): string =>
    countries.value.find((c) => c.code === code)?.dial ?? '';

// Resolve the initial country: the longest dial-code prefix of the value,
// else the configured default.
function initialCountry(): string {
    const digits = (props.value ?? '').replace(/^\+/, '');
    let best = '';
    let bestLen = 0;

    for (const c of countries.value) {
        if (digits.startsWith(c.dial) && c.dial.length > bestLen) {
            best = c.code;
            bestLen = c.dial.length;
        }
    }

    return best || props.config?.defaultCountry || 'US';
}

const country = ref(initialCountry());
const national = ref(
    (props.value ?? '')
        .replace(/^\+/, '')
        .replace(new RegExp(`^${dialFor(country.value)}`), ''),
);

watch(
    () => props.config,
    () => {
        country.value = initialCountry();
    },
);

function emitValue(): void {
    const digits = national.value.replace(/\D/g, '');
    emit('update:value', `+${dialFor(country.value)}${digits}`);
}

function onCountry(code: string): void {
    country.value = code;
    emitValue();
}

function onNational(event: Event): void {
    national.value = (event.target as HTMLInputElement).value;
    emitValue();
}
</script>

<template>
    <!-- Side by side where there's room; the country on top of the number
         in a narrow box (a phone, a side panel). -->
    <div v-bind="boxAttrs" class="@container">
        <div class="gap-2 @xs:flex-row @xs:items-center flex flex-col">
            <div class="@xs:w-44 w-full shrink-0">
                <KinetixCombobox
                    :value="country"
                    :options="options"
                    :disabled="disabled"
                    :aria-label="t('kinetix.phone_country_code')"
                    @update:value="onCountry"
                />
            </div>
            <div class="min-w-0 relative flex-1">
                <span
                    class="inset-y-0 left-3 text-sm pointer-events-none absolute flex items-center text-muted-foreground"
                    >+{{ dialFor(country) }}</span
                >
                <input
                    :id="id"
                    v-bind="inputAttrs"
                    :value="national"
                    type="tel"
                    inputmode="tel"
                    :disabled="disabled"
                    :placeholder="placeholder ?? ''"
                    :class="inputClass"
                    class="pl-12"
                    @input="onNational"
                />
            </div>
        </div>
    </div>
</template>
