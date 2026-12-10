import { usePage } from '@inertiajs/vue3';
import { useKinetixRunsTable } from '@/composables/useKinetixRunsTable';
import type { KinetixSharedProps } from '@/types/kinetix';

/** The window event a launch or retry dispatches so the runs table catches up at once. */
export const KINETIX_REPORT_RUNS_CHANGED = 'kinetix:report-runs-changed';

/**
 * Live report-runs table for `<KinetixReportRunsTable>`: polls the gated
 * endpoint at the shared `kinetix_reports_center.poll` cadence while a run is
 * pending or running, and at most once a minute while none is. A launch or
 * retry (`kinetix:report-runs-changed`) refreshes at once.
 */
export function useKinetixReportRuns() {
    const page = usePage<KinetixSharedProps>();

    return useKinetixRunsTable({
        path: 'report-runs',
        poll: page.props.kinetix_reports_center?.poll ?? 5000,
        changedEvent: KINETIX_REPORT_RUNS_CHANGED,
    });
}
