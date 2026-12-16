import { enableAutoUnmount, flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createI18n } from 'vue-i18n';

const { routerMock, fetchMock } = vi.hoisted(() => ({
    routerMock: { visit: vi.fn() },
    fetchMock: vi.fn(),
}));

vi.mock('@inertiajs/vue3', () => ({
    router: routerMock,
    usePage: () => ({
        props: {
            kinetix_locale: {
                enabled: true,
                current: 'en',
                locales: [
                    { code: 'en', label: 'English' },
                    { code: 'es', label: 'Español' },
                ],
            },
        },
    }),
}));

vi.mock('@/composables/useKinetixHttp', async (importOriginal) => ({
    ...(await importOriginal<typeof import('@/composables/useKinetixHttp')>()),
    kinetixFetch: (...args: unknown[]) => fetchMock(...args),
    kinetixRoutePrefix: () => '_kinetix',
}));

/** What kinetixFetch throws for a non-2xx answer. */
const httpError = (status: number) =>
    Object.assign(new Error(`HTTP ${status}`), { status });

import KinetixHelpCenter from '@/components/KinetixHelpCenter.vue';
import {
    clearKinetixHelpCache,
    useKinetixHelp,
} from '@/composables/useKinetixHelp';

const i18n = createI18n({
    legacy: false,
    locale: 'en',
    missingWarn: false,
    messages: {
        en: {
            kinetix: {
                help_search_placeholder: 'Search the manual…',
                help_no_results: 'No articles match "{query}".',
                help_no_articles: 'No help articles yet.',
                help_grid_view: 'Card view',
                help_list_view: 'List view',
                help_untranslated: 'Not translated yet',
                help_load_failed: "We couldn't load the manual. Try again.",
                help_retry: 'Try again',
            },
        },
    },
});

const ARTICLES = [
    {
        slug: '01-dashboard',
        title: 'Dashboard',
        group: 'Basics',
        icon: null,
        excerpt: 'Widgets at a glance.',
        locale: 'en',
        isFallback: false,
    },
    {
        slug: '02-products',
        title: 'Products',
        group: 'Catalog',
        icon: null,
        excerpt: 'Manage products.',
        locale: 'en',
        isFallback: false,
    },
];

const mountCenter = (props: Record<string, unknown> = {}) =>
    mount(KinetixHelpCenter, { props, global: { plugins: [i18n] } });

// Each mounted center watches the app locale; unmount between tests so a stale
// instance can't answer the next test's language change.
enableAutoUnmount(afterEach);

/** A promise this test settles by hand, to stage out-of-order responses. */
function deferred<T>() {
    let resolve!: (value: T) => void;
    let reject!: (reason: unknown) => void;
    const promise = new Promise<T>((res, rej) => {
        resolve = res;
        reject = rej;
    });

    return { promise, resolve, reject };
}

describe('KinetixHelpCenter', () => {
    beforeEach(() => {
        vi.clearAllMocks();
        vi.useRealTimers();
        clearKinetixHelpCache();
        i18n.global.locale.value = 'en';
        fetchMock.mockResolvedValue({ articles: ARTICLES });
    });

    it('loads articles on mount and renders grouped cards', async () => {
        const w = mountCenter();
        await flushPromises();

        expect(fetchMock).toHaveBeenCalledWith('/_kinetix/help?locale=en');
        expect(w.text()).toContain('Basics');
        expect(w.text()).toContain('Catalog');
        expect(w.text()).toContain('Dashboard');
        expect(w.text()).toContain('Widgets at a glance.');
    });

    it('toggles between grid and list layouts', async () => {
        const w = mountCenter();
        await flushPromises();

        expect(w.find('.grid').exists()).toBe(true);

        await w.get('[aria-label="List view"]').trigger('click');
        expect(w.find('.divide-y').exists()).toBe(true);
    });

    it('navigates using the current path as the article base', async () => {
        window.history.replaceState({}, '', '/acme/help');
        const w = mountCenter();
        await flushPromises();

        await w.get('a').trigger('click');
        expect(routerMock.visit).toHaveBeenCalledWith(
            '/acme/help/01-dashboard',
        );
    });

    it('honors a custom article-href builder', async () => {
        const w = mountCenter({
            articleHref: (slug: string) => `/custom/${slug}`,
        });
        await flushPromises();

        await w.get('a').trigger('click');
        expect(routerMock.visit).toHaveBeenCalledWith('/custom/01-dashboard');
    });

    it('debounces the search and renders server results', async () => {
        vi.useFakeTimers();
        const w = mountCenter();
        await flushPromises();

        fetchMock.mockResolvedValueOnce({
            results: [
                {
                    slug: '02-products',
                    title: 'Products',
                    group: 'Catalog',
                    excerpt: '…drag and drop…',
                    locale: 'en',
                    isFallback: false,
                },
            ],
        });

        await w.get('input').setValue('drag');
        await w.get('input').trigger('input');
        expect(fetchMock).toHaveBeenCalledTimes(1); // only the initial load so far

        vi.advanceTimersByTime(300);
        await flushPromises();

        expect(fetchMock).toHaveBeenCalledWith(
            '/_kinetix/help/search?q=drag&locale=en',
            { signal: expect.any(AbortSignal) },
        );
        expect(w.text()).toContain('…drag and drop…');
        vi.useRealTimers();
    });

    it('shows the empty state without articles', async () => {
        fetchMock.mockResolvedValue({ articles: [] });
        const w = mountCenter();
        await flushPromises();

        expect(w.text()).toContain('No help articles yet.');
    });

    // A server error must not read as an empty manual.
    it('tells a failed load apart from an empty manual and retries it', async () => {
        fetchMock.mockRejectedValueOnce(httpError(500));
        const w = mountCenter();
        await flushPromises();

        expect(w.get('[role="alert"]').text()).toContain(
            "We couldn't load the manual. Try again.",
        );
        expect(w.text()).not.toContain('No help articles yet.');

        await w
            .findAll('button')
            .find((b) => b.text() === 'Try again')!
            .trigger('click');
        await flushPromises();

        expect(fetchMock).toHaveBeenCalledTimes(2);
        expect(w.find('[role="alert"]').exists()).toBe(false);
        expect(w.text()).toContain('Dashboard');
    });

    it('reloads the index when the app language changes', async () => {
        const w = mountCenter();
        await flushPromises();

        fetchMock.mockResolvedValueOnce({
            articles: [
                {
                    ...ARTICLES[0],
                    title: 'Panel',
                    excerpt: 'Widgets de un vistazo.',
                    locale: 'es',
                },
            ],
        });

        i18n.global.locale.value = 'es';
        await flushPromises();

        expect(fetchMock).toHaveBeenCalledWith('/_kinetix/help?locale=es');
        expect(w.text()).toContain('Panel');
        expect(w.text()).not.toContain('Dashboard');
    });

    it('serves a language it already loaded from cache', async () => {
        const w = mountCenter();
        await flushPromises();

        fetchMock.mockResolvedValueOnce({ articles: [] });
        i18n.global.locale.value = 'es';
        await flushPromises();

        const callsAfterSwitch = fetchMock.mock.calls.length;

        i18n.global.locale.value = 'en';
        await flushPromises();

        expect(fetchMock.mock.calls.length).toBe(callsAfterSwitch);
        expect(w.text()).toContain('Dashboard');
    });

    it('marks entries that fall back to another language', async () => {
        fetchMock.mockResolvedValue({
            articles: [{ ...ARTICLES[0], locale: 'en', isFallback: true }],
        });
        i18n.global.locale.value = 'es';

        const w = mountCenter();
        await flushPromises();

        expect(w.text()).toContain('EN');
        expect(w.get('[lang="en"]').text()).toContain('Dashboard');
    });

    it('keeps the newest search when an older one answers last, and cancels on clear', async () => {
        vi.useFakeTimers();
        const w = mountCenter();
        await vi.advanceTimersByTimeAsync(0);

        const slow = deferred<unknown>();
        const fast = deferred<unknown>();
        fetchMock.mockReturnValueOnce(slow.promise);
        fetchMock.mockReturnValueOnce(fast.promise);

        await w.get('input').setValue('dr');
        await w.get('input').trigger('input');
        await vi.advanceTimersByTimeAsync(300);
        await w.get('input').setValue('drag');
        await w.get('input').trigger('input');
        await vi.advanceTimersByTimeAsync(300);

        const result = (title: string) => ({
            results: [
                {
                    slug: 's',
                    title,
                    group: 'G',
                    excerpt: title,
                    locale: 'en',
                    isFallback: false,
                },
            ],
        });

        fast.resolve(result('Newest hit'));
        await vi.advanceTimersByTimeAsync(0);
        slow.resolve(result('Stale hit'));
        await vi.advanceTimersByTimeAsync(0);

        expect(w.text()).toContain('Newest hit');
        expect(w.text()).not.toContain('Stale hit');

        const signals = fetchMock.mock.calls
            .filter(([url]) => String(url).includes('/search'))
            .map(([, options]) => (options as { signal: AbortSignal }).signal);
        expect(signals[0].aborted).toBe(true);
        vi.useRealTimers();
    });

    it('does not let an answer reappear after the box dropped under two characters', async () => {
        vi.useFakeTimers();
        const w = mountCenter();
        await vi.advanceTimersByTimeAsync(0);

        const late = deferred<unknown>();
        fetchMock.mockReturnValueOnce(late.promise);

        await w.get('input').setValue('drag');
        await w.get('input').trigger('input');
        await vi.advanceTimersByTimeAsync(300);

        await w.get('input').setValue('d');
        await w.get('input').trigger('input');
        await vi.advanceTimersByTimeAsync(300);

        late.resolve({
            results: [
                {
                    slug: 's',
                    title: 'Ghost',
                    group: 'G',
                    excerpt: 'Ghost hit',
                    locale: 'en',
                    isFallback: false,
                },
            ],
        });
        await vi.advanceTimersByTimeAsync(0);

        expect(w.text()).not.toContain('Ghost hit');
        vi.useRealTimers();
    });

    it('shows a genuine search failure inline instead of rejecting unhandled', async () => {
        vi.useFakeTimers();
        const w = mountCenter();
        await vi.advanceTimersByTimeAsync(0);

        fetchMock.mockRejectedValueOnce(
            Object.assign(new Error('Too many searches.'), {
                status: 429,
                retryAfter: 60,
            }),
        );

        await w.get('input').setValue('drag');
        await w.get('input').trigger('input');
        await vi.advanceTimersByTimeAsync(300);

        expect(w.get('[role="alert"]').text()).toBe('Too many searches.');

        fetchMock.mockRejectedValueOnce(new TypeError('Failed to fetch'));
        await w.get('input').setValue('drags');
        await w.get('input').trigger('input');
        await vi.advanceTimersByTimeAsync(300);

        expect(w.get('[role="alert"]').text()).toBe('kinetix.action_failed');
        vi.useRealTimers();
    });

    it('sends nothing for an empty or blank term and does not announce "0 results"', async () => {
        vi.useFakeTimers();
        const w = mountCenter();
        await vi.advanceTimersByTimeAsync(0);
        fetchMock.mockClear();
        document.getElementById('kinetix-live-region')?.remove();

        await w.get('input').setValue('   ');
        await w.get('input').trigger('input');
        await vi.advanceTimersByTimeAsync(600);

        await w.get('input').setValue('');
        await w.get('input').trigger('input');
        await vi.advanceTimersByTimeAsync(600);

        expect(fetchMock).not.toHaveBeenCalled();
        expect(document.getElementById('kinetix-live-region')).toBeNull();
        vi.useRealTimers();
    });

    it('useKinetixHelp().search sends nothing for a blank term', async () => {
        let help!: ReturnType<typeof useKinetixHelp>;
        mount(
            {
                setup() {
                    help = useKinetixHelp();

                    return () => null;
                },
            },
            { global: { plugins: [i18n] } },
        );
        fetchMock.mockClear();

        await help.search('');
        await help.search('   ');

        expect(fetchMock).not.toHaveBeenCalled();
        expect(help.results.value).toEqual([]);
    });
});
