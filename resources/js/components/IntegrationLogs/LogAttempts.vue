<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import {
    KINETIX_SUPERSEDED,
    createKinetixLatest,
} from '@/composables/kinetixLatest';
import { statusClass, useKinetixLogTime } from '@/composables/kinetixLogFormat';
import { kinetixFetch, kinetixRoutePrefix } from '@/composables/useKinetixHttp';
import { useKinetixText } from '@/composables/useKinetixText';
import type { KinetixSharedProps, KinetixWebhookLog } from '@/types/kinetix';

/** Every attempt of the open delivery, to move between them. */
const props = defineProps<{ log: KinetixWebhookLog }>();

const emit = defineEmits<{
    (e: 'select', attempt: KinetixWebhookLog): void;
}>();

const { t } = useKinetixText();
const page = usePage<KinetixSharedProps>();
const formatTime = useKinetixLogTime();
const latest = createKinetixLatest();
const attempts = ref<KinetixWebhookLog[]>([]);

const shown = computed(() =>
    attempts.value.length > 1 &&
    attempts.value.some((attempt) => attempt.id === props.log.id)
        ? attempts.value
        : [],
);

async function load(): Promise<void> {
    // Delivered at the first try: there is nothing else to list.
    if (
        !props.log.deliveryId ||
        (props.log.success && props.log.attempt === 1)
    ) {
        return;
    }

    try {
        const answer = await latest.run((signal) =>
            kinetixFetch<KinetixWebhookLog[]>(
                `/${kinetixRoutePrefix(page)}/webhooks/logs/${props.log.id}/attempts`,
                { signal },
            ),
        );

        if (answer !== KINETIX_SUPERSEDED && Array.isArray(answer)) {
            attempts.value = answer;
        }
    } catch {
        // The open attempt is still readable without the others.
    }
}

watch(
    () => props.log.id,
    () => {
        if (!attempts.value.some((attempt) => attempt.id === props.log.id)) {
            void load();
        }
    },
    { immediate: true },
);

onBeforeUnmount(() => latest.cancel());
</script>

<template>
    <section v-if="shown.length > 0" :aria-label="t('kinetix.logs_attempts')">
        <p class="mb-1 text-xs font-semibold text-muted-foreground uppercase">
            {{ t('kinetix.logs_attempts') }}
        </p>
        <ul
            class="rounded-lg divide-y divide-border overflow-hidden border border-border"
        >
            <li v-for="attempt in shown" :key="String(attempt.id)">
                <button
                    type="button"
                    class="gap-x-3 gap-y-1 px-3 py-2 text-xs flex w-full flex-wrap items-center text-left transition-colors hover:bg-accent/50 focus-visible:bg-accent/50 focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none focus-visible:ring-inset"
                    :class="attempt.id === log.id ? 'bg-accent' : ''"
                    :aria-current="attempt.id === log.id ? 'true' : undefined"
                    @click="emit('select', attempt)"
                >
                    <span class="tabular-nums">#{{ attempt.attempt }}</span>
                    <span
                        class="min-w-9 px-1.5 py-0.5 font-semibold rounded-md text-center text-[11px] tabular-nums"
                        :class="statusClass(attempt.success)"
                        >{{ attempt.statusCode ?? '—' }}</span
                    >
                    <span
                        v-if="typeof attempt.durationMs === 'number'"
                        class="text-muted-foreground tabular-nums"
                        >{{ attempt.durationMs }} ms</span
                    >
                    <span class="ml-auto text-muted-foreground tabular-nums">{{
                        formatTime(attempt.createdAt)
                    }}</span>
                </button>
            </li>
        </ul>
    </section>
</template>
