import { useKinetixRunsTable } from '@/composables/useKinetixRunsTable';

/** The window event an export button or a retry dispatches so the history catches up at once. */
export const KINETIX_EXPORT_RUNS_CHANGED = 'kinetix:export-runs-changed';

/**
 * Live export history for `<KinetixExportRunsTable>` (needs
 * `kinetix.exports.history.enabled`): the current member's exports in the
 * current team, polled every `poll` ms while one is queued or running and at
 * most once a minute otherwise. An export or a retry
 * (`kinetix:export-runs-changed`) refreshes at once.
 */
export function useKinetixExportRuns(options: { poll?: number } = {}) {
    return useKinetixRunsTable({
        path: 'export-runs',
        poll: options.poll ?? 5000,
        changedEvent: KINETIX_EXPORT_RUNS_CHANGED,
    });
}
