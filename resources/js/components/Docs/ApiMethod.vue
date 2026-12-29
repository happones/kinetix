<script setup lang="ts">
import { computed } from 'vue';

/**
 * An HTTP method, colored by what it does: reads, writes, deletes. The word
 * carries the meaning; the color only helps to scan.
 */
const props = defineProps<{ method: string }>();

const SHORT: Record<string, string> = { DELETE: 'DEL', OPTIONS: 'OPT' };

const color = computed(
    () =>
        ({
            GET: 'text-info',
            HEAD: 'text-info',
            POST: 'text-success',
            PUT: 'text-warning',
            PATCH: 'text-warning',
            DELETE: 'text-destructive',
        })[props.method] ?? 'text-muted-foreground',
);
</script>

<template>
    <span
        :class="['w-9 font-mono font-semibold shrink-0 text-[0.625rem]', color]"
    >
        <span aria-hidden="true">{{ SHORT[method] ?? method }}</span>
        <span class="sr-only">{{ method }}</span>
    </span>
</template>
