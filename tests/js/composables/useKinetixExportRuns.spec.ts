import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

const fetchMock = vi.fn();

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({ props: {} }),
}));

vi.mock('@/composables/useKinetixHttp', () => ({
    kinetixFetch: (...args: unknown[]) => fetchMock(...args),
    kinetixRoutePrefix: () => '_kinetix',
}));

import {
    KINETIX_EXPORT_RUNS_CHANGED,
    useKinetixExportRuns,
} from '@/composables/useKinetixExportRuns';

describe('useKinetixExportRuns', () => {
    beforeEach(() => {
        fetchMock.mockReset();
    });

    afterEach(() => {
        vi.useRealTimers();
    });

    it('loads the history from the export-runs endpoint', async () => {
        fetchMock.mockResolvedValue({ records: [], hasActive: false });

        const { table, hasActive, load } = useKinetixExportRuns();
        await load();

        expect(fetchMock).toHaveBeenCalledWith('/_kinetix/export-runs');
        expect(table.value).toEqual({ records: [] });
        expect(hasActive.value).toBe(false);
    });

    it('polls at the given cadence while an export is active', async () => {
        vi.useFakeTimers();
        fetchMock.mockResolvedValue({ records: [], hasActive: true });

        const { start, stop } = useKinetixExportRuns({ poll: 1000 });
        start();
        await vi.advanceTimersByTimeAsync(0);
        await vi.advanceTimersByTimeAsync(1000);

        expect(fetchMock).toHaveBeenCalledTimes(2);

        stop();
    });

    it('an export started on the page refreshes the history at once', async () => {
        vi.useFakeTimers();
        fetchMock.mockResolvedValue({ records: [], hasActive: false });

        const { start, stop } = useKinetixExportRuns({ poll: 1000 });
        start();
        await vi.advanceTimersByTimeAsync(0);
        expect(fetchMock).toHaveBeenCalledTimes(1);

        window.dispatchEvent(new CustomEvent(KINETIX_EXPORT_RUNS_CHANGED));
        await vi.advanceTimersByTimeAsync(0);
        expect(fetchMock).toHaveBeenCalledTimes(2);

        // Full speed for the grace ticks, though the server says idle.
        await vi.advanceTimersByTimeAsync(1000);
        expect(fetchMock).toHaveBeenCalledTimes(3);

        stop();
        window.dispatchEvent(new CustomEvent(KINETIX_EXPORT_RUNS_CHANGED));
        await vi.advanceTimersByTimeAsync(0);
        expect(fetchMock).toHaveBeenCalledTimes(3);
    });

    it('does not answer the report runs event', async () => {
        vi.useFakeTimers();
        fetchMock.mockResolvedValue({ records: [], hasActive: false });

        const { start, stop } = useKinetixExportRuns({ poll: 1000 });
        start();
        await vi.advanceTimersByTimeAsync(0);

        window.dispatchEvent(new CustomEvent('kinetix:report-runs-changed'));
        await vi.advanceTimersByTimeAsync(0);

        expect(fetchMock).toHaveBeenCalledTimes(1);

        stop();
    });
});
