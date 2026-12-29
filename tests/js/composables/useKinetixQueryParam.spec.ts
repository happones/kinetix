import { beforeEach, describe, expect, it, vi } from 'vitest';

type Replace = { url: string; onFinish?: () => void };

/** Inertia queues a client-side replace: the URL changes later. */
const queue: Replace[] = [];
vi.mock('@inertiajs/vue3', () => ({
    router: { replace: (visit: Replace) => queue.push(visit) },
}));

import { writeQueryParams } from '@/composables/useKinetixQueryParam';

const visit = (url: string) => window.history.replaceState(null, '', url);
const land = () => {
    const next = queue.shift()!;
    visit(next.url);
    next.onFinish?.();
};
const url = () => window.location.pathname + window.location.search;

describe('writeQueryParams', () => {
    beforeEach(() => {
        while (queue.length) {
            land();
        }
        visit('/developers');
    });

    it('adds up writes made before the first one lands', () => {
        writeQueryParams({ section: 'logs', log: null });
        writeQueryParams({ log: 'api-1' });
        land();
        land();

        expect(url()).toBe('/developers?section=logs&log=api-1');
    });

    it('adds up a write made while an earlier one has landed and another has not', () => {
        writeQueryParams({ a: '1' });
        writeQueryParams({ b: '2' });
        land();
        writeQueryParams({ c: '3' });
        land();
        land();

        expect(url()).toBe('/developers?a=1&b=2&c=3');
    });

    it('takes back a pending write', () => {
        writeQueryParams({ log: 'api-1' });
        writeQueryParams({ log: null });
        land();
        land();

        expect(url()).toBe('/developers');
    });

    it('forgets a landed write once the reader is elsewhere', () => {
        writeQueryParams({ tab: 'x' });
        land();
        visit('/developers');
        writeQueryParams({ page: '2' });
        land();

        expect(url()).toBe('/developers?page=2');
    });

    it('ignores a pending write of a page already left', () => {
        writeQueryParams({ tab: 'x' });
        visit('/other');
        writeQueryParams({ page: '2' });

        expect(queue.at(-1)?.url).toBe('/other?page=2');
    });
});
