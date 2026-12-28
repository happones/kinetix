<script setup lang="ts">
import { computed } from 'vue';
import { jsonTokens, pretty } from '@/composables/kinetixLogFormat';
import type { KinetixJsonToken } from '@/composables/kinetixLogFormat';
import KinetixCopyable from '../primitives/KinetixCopyable.vue';

/** A payload or body: a heading, a copy button and the JSON in color. */
const props = defineProps<{ label: string; value: unknown }>();

const text = computed(() => pretty(props.value));
const isEmpty = computed(
    () =>
        props.value === null || props.value === undefined || props.value === '',
);
const tokens = computed(() => jsonTokens(text.value));

const COLORS: Record<KinetixJsonToken['kind'], string | undefined> = {
    key: 'text-info',
    string: 'text-success',
    number: 'text-warning',
    literal: 'font-semibold text-foreground',
    plain: undefined,
};
</script>

<template>
    <section :aria-label="label">
        <div class="mb-1 min-h-6 flex items-center justify-between">
            <p class="text-xs font-semibold text-muted-foreground uppercase">
                {{ label }}
            </p>
            <KinetixCopyable v-if="!isEmpty" :value="text" />
        </div>
        <pre
            class="max-h-80 rounded-lg p-3 font-mono text-xs overflow-auto border border-border bg-background focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
            tabindex="0"
        ><span v-for="(token, index) in tokens" :key="index" :class="COLORS[token.kind]">{{ token.text }}</span></pre>
    </section>
</template>
