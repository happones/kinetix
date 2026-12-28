import { usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import type { ComputedRef, Ref, WritableComputedRef } from 'vue';
import {
    KINETIX_SUPERSEDED,
    createKinetixLatest,
} from '@/composables/kinetixLatest';
import { kinetixFetch, kinetixRoutePrefix } from '@/composables/useKinetixHttp';
import type {
    KinetixApiLog,
    KinetixSharedProps,
    KinetixWebhookLog,
} from '@/types/kinetix';

export type IntegrationLogTab = 'webhooks' | 'api';
export type IntegrationLogResult = 'all' | 'success' | 'failed';

/** The filters behind the "Filters" button; '' means any. */
export interface IntegrationLogFilters {
    /** `404`, or a class: `4xx`. */
    status: string;
    /** Hours back from now. */
    hours: string;
    /** API requests only. */
    method: string;
    token: { id: string; name: string } | null;
    /** Webhook deliveries only: an endpoint's id. */
    endpoint: string;
}

const NO_FILTERS: IntegrationLogFilters = {
    status: '',
    hours: '',
    method: '',
    token: null,
    endpoint: '',
};

/** `api-9` / `webhooks-1`: one log, as the URL names it. */
export function parseLogReference(
    reference: string | null | undefined,
): { feed: IntegrationLogTab; id: string } | null {
    const match = /^(api|webhooks)-(\d{1,18})$/.exec(reference ?? '');

    return match ? { feed: match[1] as IntegrationLogTab, id: match[2] } : null;
}

interface Paginated<T> {
    data: T[];
    pagination: { current_page: number; last_page: number; total: number };
}

export interface UseKinetixIntegrationLogs {
    tab: Ref<IntegrationLogTab>;
    tabs: ComputedRef<IntegrationLogTab[]>;
    result: Ref<IntegrationLogResult>;
    search: Ref<string>;
    pageNumber: Ref<number>;
    lastPage: Ref<number>;
    total: Ref<number>;
    loading: Ref<boolean>;
    /** The last load failed: the list shown is not an answer. */
    failed: Ref<boolean>;
    /** The log a link asked for isn't there (pruned, or another team's). */
    missing: Ref<boolean>;
    filters: Ref<IntegrationLogFilters>;
    filterCount: ComputedRef<number>;
    clearFilters: () => void;
    /** Switch feeds; closes the open detail. */
    selectTab: (tab: IntegrationLogTab) => void;
    /** The open log as the URL names it (`api-9`), or null. */
    openReference: ComputedRef<string | null>;
    /** Open one log by reference; false when it isn't there for this user. */
    openByReference: (reference: string) => Promise<boolean>;
    webhookLogs: Ref<KinetixWebhookLog[]>;
    apiLogs: Ref<KinetixApiLog[]>;
    detailWebhook: Ref<KinetixWebhookLog | null>;
    detailApi: Ref<KinetixApiLog | null>;
    detailOpen: WritableComputedRef<boolean>;
    load: () => Promise<void>;
    redeliver: (log: KinetixWebhookLog) => Promise<void>;
}

/**
 * Data layer for the integration-logs viewer: the two paginated feeds
 * (webhook deliveries + token-authenticated API requests), their shared
 * filters (result/search/page), and the detail-modal + redelivery actions.
 * Fetching state lives here so the component stays presentational.
 */
export function useKinetixIntegrationLogs(options: {
    only: () => 'webhooks' | 'api' | null;
    /** A log (`api-9`) or a feed (`api`) to open first. */
    initial?: () => string | null;
    /** Keep the detail open after a redelivery (a side panel). */
    keepOpen?: () => boolean;
}): UseKinetixIntegrationLogs {
    const page = usePage<KinetixSharedProps>();
    const base = computed(() => `/${kinetixRoutePrefix(page)}`);

    const tab = ref<IntegrationLogTab>(options.only() ?? 'webhooks');
    const tabs = computed<IntegrationLogTab[]>(() =>
        options.only()
            ? [options.only() as IntegrationLogTab]
            : ['webhooks', 'api'],
    );

    const result = ref<IntegrationLogResult>('all');
    const search = ref('');
    const pageNumber = ref(1);
    const lastPage = ref(1);
    const total = ref(0);
    const failed = ref(false);
    const missing = ref(false);
    const filters = ref<IntegrationLogFilters>({ ...NO_FILTERS });
    const latest = createKinetixLatest();
    const loading = latest.pending;

    const webhookLogs = ref<KinetixWebhookLog[]>([]);
    const apiLogs = ref<KinetixApiLog[]>([]);

    async function load(): Promise<void> {
        const params = new URLSearchParams({ page: String(pageNumber.value) });

        if (result.value !== 'all') {
            params.set('result', result.value);
        }

        if (search.value.trim() !== '') {
            params.set('search', search.value.trim());
        }

        const { status, hours, method, token, endpoint } = filters.value;
        const isApi = tab.value === 'api';

        for (const [name, value] of [
            ['status', status],
            ['method', isApi ? method : ''],
            ['token', isApi ? (token?.id ?? '') : ''],
            ['endpoint', isApi ? '' : endpoint],
            // One row per delivery: its retries are in the detail.
            ['group', isApi ? '' : 'delivery'],
        ]) {
            if (value !== '') {
                params.set(name, value);
            }
        }

        if (hours !== '') {
            params.set(
                'from',
                new Date(Date.now() - Number(hours) * 3_600_000).toISOString(),
            );
        }

        // Tab, result filter, search and page all trigger a load: only the
        // newest answer may land, whatever order the responses arrive in.
        const isWebhooks = tab.value === 'webhooks';
        const url = isWebhooks
            ? `${base.value}/webhooks/logs?${params}`
            : `${base.value}/api-logs?${params}`;

        let res: Paginated<KinetixWebhookLog | KinetixApiLog> | null;

        try {
            const answer = await latest.run((signal) =>
                kinetixFetch<Paginated<KinetixWebhookLog | KinetixApiLog>>(
                    url,
                    { signal },
                ),
            );

            if (answer === KINETIX_SUPERSEDED) {
                return;
            }

            res = answer;
            failed.value = false;
        } catch {
            res = null;
            failed.value = true;
        }

        if (isWebhooks) {
            webhookLogs.value = (res?.data ?? []) as KinetixWebhookLog[];
        } else {
            apiLogs.value = (res?.data ?? []) as KinetixApiLog[];
        }

        lastPage.value = res?.pagination.last_page ?? 1;
        total.value = res?.pagination.total ?? 0;
    }

    let searchTimer: ReturnType<typeof setTimeout> | undefined;

    /** Back to page 1; the page watcher loads when that is a change. */
    function reload(): void {
        if (pageNumber.value !== 1) {
            pageNumber.value = 1;
        } else {
            void load();
        }
    }

    watch([tab, result, filters], reload, { deep: true });
    watch(pageNumber, () => void load());
    watch(search, () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
            reload();
        }, 300);
    });

    onMounted(() => {
        const initial = options.initial?.() ?? null;
        const wanted = parseLogReference(initial);
        const feed =
            wanted?.feed ?? tabs.value.find((option) => option === initial);
        const switches =
            feed !== undefined &&
            feed !== tab.value &&
            tabs.value.includes(feed);

        if (switches) {
            tab.value = feed;
        }

        if (wanted && wanted.feed === tab.value) {
            void openByReference(initial as string);
        }

        // A switch is loaded by the tab watcher.
        if (!switches) {
            void load();
        }
    });

    // A pending search is a read-only fetch, so it is dropped on unmount rather
    // than firing into a component that is already gone.
    onBeforeUnmount(() => {
        clearTimeout(searchTimer);
        latest.cancel();
    });

    // --- Detail modal --------------------------------------------------------
    const detailWebhook = ref<KinetixWebhookLog | null>(null);
    const detailApi = ref<KinetixApiLog | null>(null);
    const detailOpen = computed<boolean>({
        get: () => detailWebhook.value !== null || detailApi.value !== null,
        set: (open: boolean) => {
            if (!open) {
                detailWebhook.value = null;
                detailApi.value = null;
            }
        },
    });

    const openReference = computed<string | null>(() => {
        if (detailWebhook.value) {
            return `webhooks-${detailWebhook.value.id}`;
        }

        return detailApi.value ? `api-${detailApi.value.id}` : null;
    });

    let opening = 0;

    async function openByReference(reference: string): Promise<boolean> {
        const wanted = parseLogReference(reference);

        if (!wanted) {
            return false;
        }

        const current = ++opening;
        const isWebhooks = wanted.feed === 'webhooks';

        try {
            const log = await kinetixFetch<KinetixWebhookLog | KinetixApiLog>(
                `${base.value}/${isWebhooks ? 'webhooks/logs' : 'api-logs'}/${wanted.id}`,
            );

            // Another log or feed was picked while this one loaded.
            if (
                current !== opening ||
                detailOpen.value ||
                tab.value !== wanted.feed
            ) {
                return true;
            }

            if (isWebhooks) {
                detailWebhook.value = log as KinetixWebhookLog;
            } else {
                detailApi.value = log as KinetixApiLog;
            }

            return true;
        } catch {
            missing.value = true;

            return false;
        }
    }

    function selectTab(next: IntegrationLogTab): void {
        if (next === tab.value) {
            return;
        }

        opening++;
        detailOpen.value = false;
        tab.value = next;
    }

    const filterCount = computed<number>(() => {
        const { status, hours, method, token, endpoint } = filters.value;
        const own = tab.value === 'api' ? [method, token] : [endpoint];

        return [status, hours, ...own].filter(Boolean).length;
    });

    function clearFilters(): void {
        filters.value = { ...NO_FILTERS };
    }

    async function redeliver(log: KinetixWebhookLog): Promise<void> {
        await kinetixFetch(`${base.value}/webhooks/logs/${log.id}/redeliver`, {
            method: 'POST',
        });

        if (!options.keepOpen?.()) {
            detailWebhook.value = null;
        }

        await load();
    }

    return {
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
        filters,
        filterCount,
        clearFilters,
        selectTab,
        openReference,
        openByReference,
        webhookLogs,
        apiLogs,
        detailWebhook,
        detailApi,
        detailOpen,
        load,
        redeliver,
    };
}
