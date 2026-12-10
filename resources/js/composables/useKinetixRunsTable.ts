import { usePage } from '@inertiajs/vue3';
import { getCurrentScope, onScopeDispose, readonly, ref } from 'vue';
import { kinetixFetch, kinetixRoutePrefix } from '@/composables/useKinetixHttp';
import { useKinetixPolling } from '@/composables/useKinetixPolling';
import type { KinetixSharedProps, KinetixTableData } from '@/types/kinetix';

/** The idle cadence: nothing is pending or running, so a launch is the only change to expect. */
const IDLE_POLL_MS = 60_000;

/** Full-speed polls kept after the change event, before an idle answer slows the loop again. */
const GRACE_TICKS = 2;

/** A runs endpoint's answer: a `Table` payload plus whether a run is still pending or running. */
type KinetixRunsPayload = KinetixTableData & { hasActive?: boolean };

export interface KinetixRunsTableOptions {
    /** The endpoint under the Kinetix route prefix (`report-runs`, `export-runs`). */
    path: string;
    /** Milliseconds between polls while a run is active; 0 or less turns polling off. */
    poll: number;
    /** The window event that refreshes at once (a launch, a retry). */
    changedEvent: string;
}

/**
 * A live table of queued runs (reports, exports): fetches the `Table`-built
 * payload and polls it through `useKinetixPolling()` (paused in background
 * tabs, never overlapping) at `poll` while a run is pending or running, and at
 * most once a minute while none is. The change event refreshes at once and
 * resumes full speed. Row actions (cancel/retry/download) are ordinary
 * `Action`s wired by `<KinetixTable>`, so this only fetches and polls.
 */
export function useKinetixRunsTable(options: KinetixRunsTableOptions) {
    const page = usePage<KinetixSharedProps>();
    const base = (): string => `/${kinetixRoutePrefix(page)}/${options.path}`;
    const { poll, changedEvent } = options;

    const table = ref<KinetixTableData | null>(null);
    const loading = ref(false);
    const failed = ref(false);
    // A server without the flag reports nothing: treat it as active so the
    // cadence stays what it was.
    const hasActive = ref(true);
    let graceTicks = 0;
    // The last payload as JSON: an unchanged poll keeps the same table object,
    // so the rows do not re-render every tick.
    let lastPayload: string | null = null;

    async function load(): Promise<void> {
        loading.value = true;

        try {
            const next =
                await kinetixFetch<Partial<KinetixRunsPayload>>(base());

            if (next == null) {
                hasActive.value = true;
                lastPayload = null;
                table.value = null;
            } else {
                const { hasActive: active, ...data } = next;
                const serialized = JSON.stringify(data);

                hasActive.value = active !== false;

                if (serialized !== lastPayload || table.value === null) {
                    lastPayload = serialized;
                    table.value = data as KinetixTableData;
                }
            }

            failed.value = false;
        } catch {
            failed.value = true;
        } finally {
            loading.value = false;

            if (graceTicks > 0) {
                graceTicks--;
            }
        }
    }

    const polling = useKinetixPolling(load, {
        interval: () => {
            if (poll <= 0) {
                return 0;
            }

            return hasActive.value || graceTicks > 0
                ? poll
                : Math.max(poll, IDLE_POLL_MS);
        },
    });

    function onRunsChanged(): void {
        graceTicks = GRACE_TICKS + 1;
        void polling.refresh();
    }

    function start(): void {
        if (polling.active.value || typeof window === 'undefined') {
            return;
        }

        window.addEventListener(changedEvent, onRunsChanged);
        polling.start();
    }

    function stop(): void {
        if (typeof window !== 'undefined') {
            window.removeEventListener(changedEvent, onRunsChanged);
        }

        polling.stop();
    }

    if (getCurrentScope()) {
        onScopeDispose(stop);
    }

    return {
        table,
        loading,
        failed,
        hasActive: readonly(hasActive),
        load,
        start,
        stop,
    };
}
