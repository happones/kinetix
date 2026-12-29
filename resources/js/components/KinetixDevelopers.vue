<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { ExternalLink } from '@lucide/vue';
import { TabsContent, TabsList, TabsRoot, TabsTrigger } from 'reka-ui';
import { computed, onMounted, ref, watch } from 'vue';
import { kinetixFetch, kinetixRoutePrefix } from '@/composables/useKinetixHttp';
import { parseLogReference } from '@/composables/useKinetixIntegrationLogs';
import type { IntegrationLogTab } from '@/composables/useKinetixIntegrationLogs';
import {
    readQueryParam,
    writeQueryParams,
} from '@/composables/useKinetixQueryParam';
import {
    buttonVariants,
    tabsListClass,
    tabsTriggerClass,
} from '@/composables/useKinetixShadcnVariants';
import { useKinetixText } from '@/composables/useKinetixText';
import type { KinetixLabels } from '@/composables/useKinetixText';
import type {
    KinetixDevelopersAccess,
    KinetixSharedProps,
} from '@/types/kinetix';
import DevelopersOverview from './Developers/DevelopersOverview.vue';
import KinetixAlert from './KinetixAlert.vue';
import KinetixEmptyState from './KinetixEmptyState.vue';
import KinetixIntegrationLogs from './KinetixIntegrationLogs.vue';
import KinetixTokenManager from './KinetixTokenManager.vue';
import KinetixWebhookManager from './KinetixWebhookManager.vue';

/**
 * The developers screen: an overview of recent failures, the user's API
 * tokens, the team's webhooks and the logs of both, in tabs. It asks the
 * server which modules are on and open to the user (`GET {prefix}/developers`)
 * and shows only those; each module still authorizes its own requests.
 *
 * The tab and the open log live in the URL (`?section=logs&log=api-9`).
 */
type Section = 'overview' | 'tokens' | 'webhooks' | 'logs';

const props = withDefaults(
    defineProps<{
        /** Which sections may show, in this order. Unset = every one. */
        sections?: Section[];
        /** The query param naming the open tab; `false` keeps it out. */
        sectionParam?: string | false;
        /** The query param naming the open log; `false` keeps it out. */
        logParam?: string | false;
        /** The API reference's URL, over the Docs module's; `false` hides it. */
        referenceUrl?: string | false | null;
        /** Texts of this screen in place of Kinetix's, by key; they reach every section. */
        labels?: KinetixLabels | null;
    }>(),
    {
        sections: () => ['overview', 'tokens', 'webhooks', 'logs'],
        sectionParam: 'section',
        logParam: 'log',
        referenceUrl: null,
        labels: null,
    },
);

const { t } = useKinetixText(() => props.labels);
const page = usePage<KinetixSharedProps>();

const access = ref<KinetixDevelopersAccess | null>(null);
const failed = ref(false);
const active = ref<Section | undefined>();
/** What the overview asked the logs to open: a feed, or one log. */
const target = ref<string | null>(null);

const feeds = computed<IntegrationLogTab[]>(() => [
    ...(access.value?.webhooks ? (['webhooks'] as const) : []),
    ...(access.value?.apiLogs ? (['api'] as const) : []),
    ...(access.value?.channels ? (['channels'] as const) : []),
]);

const visible = computed<Section[]>(() => {
    const shown: Record<Section, boolean> = {
        overview: feeds.value.length > 0,
        tokens: access.value?.tokens ?? false,
        webhooks: access.value?.webhooks ?? false,
        logs: feeds.value.length > 0,
    };

    return props.sections.filter((section) => shown[section]);
});

const label = (section: Section): string =>
    ({
        overview: t('kinetix.developers_overview'),
        tokens: t('kinetix.tokens_title'),
        webhooks: t('kinetix.webhooks_title'),
        logs: t('kinetix.developers_logs'),
    })[section];

const reference = computed<string | null>(() =>
    props.referenceUrl === false
        ? null
        : (props.referenceUrl ?? access.value?.referenceUrl ?? null),
);

function open(section: Section): void {
    active.value = section;

    writeQueryParams({
        ...(props.sectionParam ? { [props.sectionParam]: section } : {}),
        // The logs write it back once their log is open.
        ...(props.logParam ? { [props.logParam]: null } : {}),
    });
}

function onTab(section: string | number): void {
    target.value = null;
    open(section as Section);
}

function openLogs(reference: string): void {
    target.value = reference;
    open('logs');
}

async function load(): Promise<void> {
    failed.value = false;

    try {
        access.value = await kinetixFetch<KinetixDevelopersAccess>(
            `/${kinetixRoutePrefix(page)}/developers`,
        );
    } catch {
        failed.value = true;

        return;
    }

    const asked = props.sectionParam
        ? readQueryParam(props.sectionParam)
        : null;
    // A link to one log opens the logs, whatever tab it names.
    const log = props.logParam ? readQueryParam(props.logParam) : null;
    const wanted = parseLogReference(log) ? 'logs' : asked;

    active.value =
        visible.value.find((section) => section === wanted) ?? visible.value[0];
}

const strip = ref<HTMLElement | null>(null);

// On a narrow screen the open tab may be past the edge of the strip, when a
// link or the overview opened it: centre it, without scrolling the page.
watch(
    active,
    () => {
        const row = strip.value?.querySelector('[role="tablist"]');
        const tab = row?.querySelector('[role="tab"][data-state="active"]');

        if (!row || !tab || row.scrollWidth <= row.clientWidth) {
            return;
        }

        const from = row.getBoundingClientRect();
        const to = tab.getBoundingClientRect();

        row.scrollLeft += to.left - from.left - (from.width - to.width) / 2;
    },
    { flush: 'post' },
);

onMounted(load);
</script>

<template>
    <div>
        <KinetixAlert
            v-if="failed"
            color="danger"
            :title="t('kinetix.developers_load_failed')"
        >
            <button
                type="button"
                :class="buttonVariants({ variant: 'outline', size: 'sm' })"
                @click="load"
            >
                {{ t('kinetix.retry_run') }}
            </button>
        </KinetixAlert>

        <div v-else-if="!access" class="space-y-4" aria-busy="true">
            <div
                class="h-9 w-72 animate-pulse rounded-lg max-w-full bg-muted motion-reduce:animate-none"
            />
            <div
                class="h-64 animate-pulse rounded-xl bg-muted motion-reduce:animate-none"
            />
        </div>

        <KinetixEmptyState
            v-else-if="visible.length === 0"
            :title="t('kinetix.developers_empty')"
        />

        <TabsRoot
            v-else
            :model-value="active"
            class="w-full"
            @update:model-value="onTab"
        >
            <div class="gap-2 flex flex-wrap items-center justify-between">
                <div ref="strip" class="max-w-full overflow-x-auto">
                    <TabsList
                        :class="tabsListClass"
                        :aria-label="t('kinetix.developers_title')"
                    >
                        <TabsTrigger
                            v-for="section in visible"
                            :key="section"
                            :value="section"
                            :class="tabsTriggerClass"
                            class="max-sm:px-1.5"
                        >
                            {{ label(section) }}
                        </TabsTrigger>
                    </TabsList>
                </div>
                <a
                    v-if="reference"
                    :href="reference"
                    target="_blank"
                    rel="noopener noreferrer"
                    :class="buttonVariants({ variant: 'ghost', size: 'sm' })"
                >
                    {{ t('kinetix.developers_reference') }}
                    <ExternalLink class="size-4" aria-hidden="true" />
                </a>
            </div>

            <TabsContent
                v-for="section in visible"
                :key="section"
                :value="section"
                class="mt-6 focus-visible:outline-none"
            >
                <DevelopersOverview
                    v-if="section === 'overview'"
                    :feeds="feeds"
                    @open="openLogs"
                />
                <KinetixTokenManager v-else-if="section === 'tokens'" />
                <KinetixWebhookManager v-else-if="section === 'webhooks'" />
                <KinetixIntegrationLogs
                    v-else
                    layout="split"
                    :feeds="feeds"
                    :log-param="logParam"
                    :initial-log="target"
                />
            </TabsContent>
        </TabsRoot>
    </div>
</template>
