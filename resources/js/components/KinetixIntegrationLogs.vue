<script setup lang="ts">
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed, ref, useId, watch } from 'vue';
import type { Component } from 'vue';
import { toast } from 'vue-sonner';
import { kinetixFailureMessage } from '@/composables/kinetixThrottle';
import { useKinetixIntegrationLogs } from '@/composables/useKinetixIntegrationLogs';
import type { IntegrationLogTab } from '@/composables/useKinetixIntegrationLogs';
import { useKinetixMediaQuery } from '@/composables/useKinetixMediaQuery';
import {
    readQueryParam,
    writeQueryParams,
} from '@/composables/useKinetixQueryParam';
import { buttonVariants } from '@/composables/useKinetixShadcnVariants';
import { useKinetixText } from '@/composables/useKinetixText';
import type { KinetixLabels } from '@/composables/useKinetixText';
import type {
    KinetixApiLog,
    KinetixChannelWebhookLog,
    KinetixWebhookLog,
} from '@/types/kinetix';
import ApiLogsTable from './IntegrationLogs/ApiLogsTable.vue';
import ChannelLogsTable from './IntegrationLogs/ChannelLogsTable.vue';
import IntegrationLogsToolbar from './IntegrationLogs/IntegrationLogsToolbar.vue';
import LogDetail from './IntegrationLogs/LogDetail.vue';
import LogDetailModal from './IntegrationLogs/LogDetailModal.vue';
import LogFeedList from './IntegrationLogs/LogFeedList.vue';
import LogFilters from './IntegrationLogs/LogFilters.vue';
import WebhookLogsTable from './IntegrationLogs/WebhookLogsTable.vue';
import KinetixAlert from './KinetixAlert.vue';
import KinetixTooltip from './primitives/KinetixTooltip.vue';

/**
 * Integration logs viewer for SaaS back-offices: what each webhook delivered
 * (endpoint, payload, response, attempts — with one-click redelivery) and what
 * hit your token-authenticated API (method, path, status, duration, token).
 *
 * Feeds: `GET {prefix}/webhooks/logs` (`webhooks.manage`),
 * `GET {prefix}/api-logs` (`viewKinetixApiLogs`) and, when `feeds` asks for
 * it, `GET {prefix}/channels/webhook-logs` (`channels.manage`). Show a single
 * tab with the `only` prop when just one module is enabled. Fetching state lives in
 * `useKinetixIntegrationLogs`; each feed renders through its own table.
 *
 * `layout="split"` shows a list with the open log beside it (in a modal below
 * `lg`). The open log is kept in the URL (`?log=api-9`), so it can be shared.
 */
const props = withDefaults(
    defineProps<{
        /** Restrict to a single feed. */
        only?: IntegrationLogTab | null;
        /**
         * The feeds to offer, in this order. `channels` (the calls providers
         * make to messaging lines) is left out by default: its log is opt-in.
         */
        feeds?: IntegrationLogTab[] | null;
        layout?: 'modal' | 'split';
        /** The query param naming the open log; `false` keeps it out. */
        logParam?: string | false;
        /** A log (`api-9`) or a feed (`api`) to open first, over the URL's. */
        initialLog?: string | null;
        /** Texts of this use in place of Kinetix's, by key (`logs_search`). */
        labels?: KinetixLabels | null;
    }>(),
    {
        only: null,
        feeds: null,
        layout: 'modal',
        logParam: 'log',
        initialLog: null,
        labels: null,
    },
);

const { t } = useKinetixText(() => props.labels);
const filtersOpen = ref(false);
const filtersId = useId();
const isWide = useKinetixMediaQuery('(min-width: 1024px)');
const isSplit = computed(() => props.layout === 'split');

const {
    tab,
    tabs,
    result,
    search,
    pageNumber,
    lastPage,
    total,
    loading,
    failed,
    missing,
    unread,
    filters,
    filterCount,
    clearFilters,
    selectTab,
    openReference,
    webhookLogs,
    apiLogs,
    channelLogs,
    detailWebhook,
    detailApi,
    detailChannel,
    detailOpen,
    load,
    redeliver,
} = useKinetixIntegrationLogs({
    only: () => props.only,
    feeds: () => props.feeds,
    initial: () =>
        props.initialLog ??
        (props.logParam ? readQueryParam(props.logParam) : null),
    keepOpen: () => isSplit.value && isWide.value,
});

const syncUrl = (reference: string | null): void => {
    if (props.logParam) {
        writeQueryParams({ [props.logParam]: reference });
    }
};

watch(openReference, syncUrl);

watch(missing, (isMissing) => {
    if (isMissing) {
        toast.error(t('kinetix.logs_not_found'));
        syncUrl(openReference.value);
    }
});

// The link stays in the URL: a reload tries it again.
watch(unread, (isUnread) => {
    if (isUnread) {
        toast.error(t('kinetix.logs_open_failed'));
    }
});

let redelivering = false;

/**
 * Redeliver from the detail modal. A refusal (a throttle says when to try
 * again) is a toast, never an unhandled rejection; a second click while one
 * is in flight is ignored.
 */
async function onRedeliver(
    log: Parameters<typeof redeliver>[0],
): Promise<void> {
    if (redelivering) {
        return;
    }

    redelivering = true;

    try {
        await redeliver(log);
        toast.success(t('kinetix.logs_redelivered'));
    } catch (error) {
        toast.error(kinetixFailureMessage(error, t('kinetix.action_failed')));
    } finally {
        redelivering = false;
    }
}

// tab → table component.
const TABLES: Record<IntegrationLogTab, Component> = {
    webhooks: WebhookLogsTable,
    api: ApiLogsTable,
    channels: ChannelLogsTable,
};

const activeTable = computed<Component>(() => TABLES[tab.value]);
const activeLogs = computed(
    () =>
        ({
            webhooks: webhookLogs.value,
            api: apiLogs.value,
            channels: channelLogs.value,
        })[tab.value],
);
const openLog = computed(
    () => detailWebhook.value ?? detailApi.value ?? detailChannel.value,
);

const onSelect = (
    log: KinetixWebhookLog | KinetixApiLog | KinetixChannelWebhookLog,
): void => {
    if ('method' in log) {
        detailApi.value = log;
    } else if ('outcome' in log) {
        detailChannel.value = log;
    } else {
        detailWebhook.value = log;
    }
};

/** Narrow the feed to the open request's token; the filter row shows it. */
const onFilterToken = (log: KinetixApiLog): void => {
    filters.value = {
        ...filters.value,
        token: {
            id: String(log.tokenId),
            name: log.tokenName ?? String(log.tokenId),
        },
    };
    filtersOpen.value = true;

    if (!isSplit.value || !isWide.value) {
        detailOpen.value = false;
    }
};
</script>

<template>
    <div class="space-y-4">
        <IntegrationLogsToolbar
            :tabs="tabs"
            :tab="tab"
            :result="result"
            :search="search"
            :loading="loading"
            :filters-open="filtersOpen"
            :filters-id="filtersId"
            :filter-count="filterCount"
            @update:filters-open="filtersOpen = $event"
            @update:tab="selectTab"
            @update:result="result = $event"
            @update:search="search = $event"
            @refresh="load"
        />

        <LogFilters
            v-if="filtersOpen"
            :id="filtersId"
            :tab="tab"
            :has-webhooks="tabs.includes('webhooks')"
            :filters="filters"
            @update:filters="filters = $event"
            @clear="clearFilters"
        />

        <KinetixAlert
            v-if="failed"
            color="danger"
            :title="t('kinetix.logs_load_failed')"
        >
            <button
                type="button"
                :class="buttonVariants({ variant: 'outline', size: 'sm' })"
                @click="load"
            >
                {{ t('kinetix.retry_run') }}
            </button>
        </KinetixAlert>

        <div
            v-else
            :class="
                isSplit
                    ? 'gap-4 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] grid grid-cols-1 items-start'
                    : ''
            "
        >
            <div class="min-w-0 space-y-4">
                <LogFeedList
                    v-if="isSplit"
                    :logs="activeLogs"
                    :loading="loading"
                    :selected="openLog?.id ?? null"
                    @select="onSelect"
                />
                <!-- The active feed, via the table map. -->
                <component
                    v-else
                    :is="activeTable"
                    :logs="activeLogs"
                    :loading="loading"
                    @select="onSelect"
                />

                <!-- Pagination -->
                <div
                    class="gap-2 text-xs flex items-center justify-between text-muted-foreground"
                >
                    <span>{{ t('kinetix.logs_total', { total }) }}</span>
                    <div class="gap-1 flex items-center">
                        <KinetixTooltip
                            label
                            :text="t('kinetix.previous_page')"
                        >
                            <button
                                type="button"
                                :class="
                                    buttonVariants({
                                        variant: 'outline',
                                        size: 'icon-sm',
                                    })
                                "
                                :disabled="pageNumber <= 1"
                                :aria-label="t('kinetix.previous_page')"
                                @click="pageNumber--"
                            >
                                <ChevronLeft class="size-4" />
                            </button>
                        </KinetixTooltip>
                        <span class="px-2 tabular-nums">
                            {{ pageNumber }} / {{ lastPage }}
                        </span>
                        <KinetixTooltip label :text="t('kinetix.next_page')">
                            <button
                                type="button"
                                :class="
                                    buttonVariants({
                                        variant: 'outline',
                                        size: 'icon-sm',
                                    })
                                "
                                :disabled="pageNumber >= lastPage"
                                :aria-label="t('kinetix.next_page')"
                                @click="pageNumber++"
                            >
                                <ChevronRight class="size-4" />
                            </button>
                        </KinetixTooltip>
                    </div>
                </div>
            </div>

            <section
                v-if="isSplit && isWide"
                :aria-label="t('kinetix.logs_detail')"
                class="top-4 min-w-0 rounded-xl p-4 sticky border border-border bg-card"
            >
                <LogDetail
                    v-if="detailOpen"
                    :webhook="detailWebhook"
                    :api="detailApi"
                    :channel="detailChannel"
                    @redeliver="onRedeliver"
                    @filter-token="onFilterToken"
                    @attempt="onSelect"
                />
                <p
                    v-else
                    class="py-16 text-sm text-center text-muted-foreground"
                >
                    {{ t('kinetix.logs_select_hint') }}
                </p>
            </section>
        </div>

        <!-- Detail modal -->
        <LogDetailModal
            v-if="!isSplit || !isWide"
            :open="detailOpen"
            :webhook="detailWebhook"
            :api="detailApi"
            :channel="detailChannel"
            @update:open="detailOpen = $event"
            @redeliver="onRedeliver"
            @filter-token="onFilterToken"
            @attempt="onSelect"
        />
    </div>
</template>
