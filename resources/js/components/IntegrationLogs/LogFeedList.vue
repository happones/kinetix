<script setup lang="ts">
import { computed } from 'vue';
import { statusClass, useKinetixLogTime } from '@/composables/kinetixLogFormat';
import { useKinetixText } from '@/composables/useKinetixText';
import type {
    KinetixApiLog,
    KinetixChannelWebhookLog,
    KinetixWebhookLog,
} from '@/types/kinetix';

type Log = KinetixWebhookLog | KinetixApiLog | KinetixChannelWebhookLog;

/** Any feed as a compact list, for the split layout and phones. */
const props = defineProps<{
    logs: Log[];
    loading: boolean;
    /** The open log's id. */
    selected: number | string | null;
}>();

const emit = defineEmits<{
    (e: 'select', log: Log): void;
}>();

const { t } = useKinetixText();
const formatTime = useKinetixLogTime();

const rows = computed(() =>
    props.logs.map((log) => {
        const time = formatTime(log.createdAt);

        if ('method' in log) {
            return {
                log,
                time,
                ok: log.status < 400,
                status: log.status,
                title: `${log.method} ${log.path}`,
                detail: log.tokenName,
            };
        }

        if ('outcome' in log) {
            return {
                log,
                time,
                ok: log.statusCode < 400,
                status: log.statusCode,
                title: log.event ?? t(`kinetix.logs_outcome_${log.outcome}`),
                detail: log.channelName,
            };
        }

        return {
            log,
            time,
            ok: log.success,
            status: log.statusCode ?? '—',
            title: log.event,
            detail: log.endpointName ?? log.endpointUrl,
        };
    }),
);
</script>

<template>
    <div
        class="rounded-xl overflow-hidden border border-border"
        :aria-busy="loading"
    >
        <div
            v-if="loading && rows.length === 0"
            class="gap-3 p-3 flex flex-col"
            aria-hidden="true"
        >
            <div
                v-for="line in 6"
                :key="line"
                class="h-9 animate-pulse rounded-md bg-muted motion-reduce:animate-none"
            />
        </div>
        <p
            v-else-if="rows.length === 0"
            class="px-3 py-8 text-sm text-center text-muted-foreground"
        >
            {{ t('kinetix.logs_empty') }}
        </p>
        <ul
            v-else
            class="divide-y divide-border"
            :aria-label="t('kinetix.developers_logs')"
        >
            <li v-for="row in rows" :key="String(row.log.id)">
                <button
                    type="button"
                    class="gap-3 px-3 py-2.5 flex w-full items-start text-left transition-colors hover:bg-accent/50 focus-visible:bg-accent/50 focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none focus-visible:ring-inset"
                    :class="row.log.id === selected ? 'bg-accent' : ''"
                    :aria-current="row.log.id === selected ? 'true' : undefined"
                    @click="emit('select', row.log)"
                >
                    <span
                        class="px-1.5 py-0.5 font-semibold min-w-9 shrink-0 rounded-md text-center text-[11px] tabular-nums"
                        :class="statusClass(row.ok)"
                        >{{ row.status }}</span
                    >
                    <span class="min-w-0 flex-1">
                        <span
                            class="font-mono text-xs block truncate text-foreground"
                            >{{ row.title }}</span
                        >
                        <span
                            class="mt-0.5 gap-x-2 text-xs flex flex-wrap justify-between text-muted-foreground"
                        >
                            <span class="max-w-full truncate">{{
                                row.detail ?? '—'
                            }}</span>
                            <span class="tabular-nums">{{ row.time }}</span>
                        </span>
                    </span>
                </button>
            </li>
        </ul>
    </div>
</template>
