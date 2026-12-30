<script setup lang="ts">
import { useI18n } from 'vue-i18n';

/** The guided wizard's thin progress line: how far along, with no numbers. */
defineProps<{
    /** 0–100. */
    value: number;
    /** "Step 2 of 4", read by assistive technology. */
    text: string;
}>();

const { t } = useI18n();
</script>

<template>
    <div
        role="progressbar"
        aria-valuemin="0"
        aria-valuemax="100"
        :aria-valuenow="value"
        :aria-valuetext="text"
        :aria-label="t('kinetix.wizard_progress')"
        class="h-0.5 w-full overflow-hidden bg-border"
    >
        <div
            class="ease-out h-full origin-left bg-primary transition-transform duration-500 motion-reduce:transition-none"
            :style="{ transform: `scaleX(${value / 100})` }"
        />
    </div>
</template>
