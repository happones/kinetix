import { usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import {
    isKinetixFetchError,
    kinetixFetch,
    kinetixRoutePrefix,
} from '@/composables/useKinetixHttp';
import { KINETIX_REPORT_RUNS_CHANGED } from '@/composables/useKinetixReportRuns';
import type { KinetixSharedProps, ReportTypeData } from '@/types/kinetix';

/**
 * A rejected launch or schedule save's parameter errors, keyed by field name
 * (the server answers them as `parameters.<name>`); null when the failure was
 * not about the parameters.
 */
export function reportParameterErrors(
    error: unknown,
): Record<string, string> | null {
    if (!isKinetixFetchError(error) || !error.errors) {
        return null;
    }

    const found: Record<string, string> = {};

    for (const [key, messages] of Object.entries(error.errors)) {
        if (key.startsWith('parameters.') && messages?.[0]) {
            found[key.slice('parameters.'.length)] = messages[0];
        }
    }

    return Object.keys(found).length > 0 ? found : null;
}

/**
 * Report-type list for `<KinetixReportLauncher>` — no `Table`/row-actions
 * involved (this is a plain card list, not an Eloquent-backed grid), so it
 * self-fetches once and exposes a direct `launch()` call. A successful launch
 * dispatches `kinetix:report-runs-changed` so a runs table on the page
 * refreshes at once and resumes full-speed polling.
 */
export function useKinetixReportTypes() {
    const page = usePage<KinetixSharedProps>();
    const base = (): string => `/${kinetixRoutePrefix(page)}`;

    const types = ref<ReportTypeData[]>([]);
    const loading = ref(false);
    const failed = ref(false);

    async function load(): Promise<void> {
        loading.value = true;

        try {
            types.value =
                (await kinetixFetch<ReportTypeData[]>(
                    `${base()}/report-types`,
                )) ?? [];
            failed.value = false;
        } catch {
            failed.value = true;
        } finally {
            loading.value = false;
        }
    }

    async function launch(
        token: string,
        parameters: Record<string, unknown> = {},
    ): Promise<{ status: string; run_id: number | string }> {
        const result = (await kinetixFetch(`${base()}/report-runs/launch`, {
            method: 'POST',
            body: { report: token, parameters },
        })) as { status: string; run_id: number | string };

        if (typeof window !== 'undefined') {
            window.dispatchEvent(new CustomEvent(KINETIX_REPORT_RUNS_CHANGED));
        }

        return result;
    }

    return { types, loading, failed, load, launch };
}
