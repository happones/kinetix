import { flushPromises } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { setActivePinia, createPinia } from 'pinia';

const reload = vi.fn();
const visit = vi.fn();
const pageProps: Record<string, unknown> = {
    kinetix_config: { database: true, route_prefix: '_kinetix' },
    kinetix_notifications: [],
    auth: { user: { id: 1 } },
};

vi.mock('@inertiajs/vue3', () => ({
    router: {
        reload: (...args: unknown[]) => reload(...args),
        visit: (...args: unknown[]) => visit(...args),
    },
    usePage: () => ({ props: pageProps }),
}));

vi.mock('vue-sonner', () => ({
    toast: {
        success: vi.fn(),
        warning: vi.fn(),
        error: vi.fn(),
        info: vi.fn(),
        dismiss: vi.fn(),
    },
}));

import { toast } from 'vue-sonner';

/** A fetch Response stand-in kinetixFetch can read. */
function jsonResponse(body: unknown, status = 200): Response {
    const text = body === null ? '' : JSON.stringify(body);

    return {
        ok: status >= 200 && status < 300,
        status,
        text: async () => text,
        json: async () => JSON.parse(text),
        clone() {
            return this;
        },
    } as unknown as Response;
}

function item(id: string, title: string) {
    return {
        id,
        title,
        status: 'info',
        read: false,
        created_at: '2026-11-05T00:00:00Z',
    };
}
import { KINETIX_TOASTER_UNMOUNTED_EVENT } from '@/composables/useKinetixFlash';
import {
    SUMMARY_TOAST_ID,
    toastDuration,
    useNotificationsStore,
} from '@/stores/kinetixNotifications';

describe('notifications store — sendRequest (database mode)', () => {
    beforeEach(() => {
        setActivePinia(createPinia());
        reload.mockReset();
        document.cookie = 'XSRF-TOKEN=test-token';
    });

    it("sends the delete with JSON Accept + same-origin credentials so auth/CSRF failures aren't silently followed", async () => {
        const fetchMock = vi.fn().mockResolvedValue(jsonResponse(null));
        vi.stubGlobal('fetch', fetchMock);

        const store = useNotificationsStore();
        store.removeNotification('abc-123');

        // Let the awaited fetch resolve.
        await vi.waitFor(() => expect(fetchMock).toHaveBeenCalled());

        const [url, init] = fetchMock.mock.calls[0];
        expect(url).toBe('/_kinetix/notifications/abc-123');
        expect(init.method).toBe('DELETE');
        expect(init.credentials).toBe('same-origin');
        expect(init.headers.Accept).toBe('application/json');
        expect(init.headers['X-XSRF-TOKEN']).toBe('test-token');

        // The follow-up feed read, before the real fetch comes back.
        await vi.waitFor(() => expect(fetchMock).toHaveBeenCalledTimes(2));
        await flushPromises();
        vi.unstubAllGlobals();
    });

    it('re-reads the list from the JSON feed after a successful request', async () => {
        const fetchMock = vi
            .fn()
            .mockResolvedValueOnce(jsonResponse(null))
            .mockResolvedValueOnce(
                jsonResponse({ notifications: [item('b', 'Kept')] }),
            );
        vi.stubGlobal('fetch', fetchMock);

        const store = useNotificationsStore();
        store.markAllAsRead();

        await vi.waitFor(() => expect(fetchMock).toHaveBeenCalledTimes(2));
        await flushPromises();

        const [url, init] = fetchMock.mock.calls[1];
        expect(url).toBe('/_kinetix/notifications');
        expect(init.method).toBe('GET');
        expect(store.notifications.map((n) => n.id)).toEqual(['b']);
        expect(reload).not.toHaveBeenCalled();

        vi.unstubAllGlobals();
    });

    it('rolls the optimistic removal back from the feed when the request fails', async () => {
        const fetchMock = vi
            .fn()
            .mockResolvedValueOnce(jsonResponse({ message: 'Expired' }, 419))
            .mockResolvedValueOnce(
                jsonResponse({ notifications: [item('abc-123', 'Back')] }),
            );
        vi.stubGlobal('fetch', fetchMock);
        vi.spyOn(console, 'error').mockImplementation(() => {});

        const store = useNotificationsStore();
        store.syncFromProps([item('abc-123', 'Back')]);
        store.removeNotification('abc-123');
        expect(store.notifications).toHaveLength(0);

        await vi.waitFor(() => expect(fetchMock).toHaveBeenCalledTimes(2));
        await flushPromises();

        expect(fetchMock.mock.calls[1][0]).toBe('/_kinetix/notifications');
        expect(store.notifications.map((n) => n.id)).toEqual(['abc-123']);
        expect(reload).not.toHaveBeenCalled();

        vi.unstubAllGlobals();
        vi.restoreAllMocks();
    });

    it('refresh() settles and keeps the list when the feed fails', async () => {
        vi.stubGlobal(
            'fetch',
            vi.fn().mockRejectedValue(new TypeError('offline')),
        );
        const warn = vi.spyOn(console, 'warn').mockImplementation(() => {});

        const store = useNotificationsStore();
        store.syncFromProps([item('a', 'Still here')]);

        await expect(store.refresh()).resolves.toBeUndefined();
        expect(store.notifications.map((n) => n.id)).toEqual(['a']);
        expect(warn).toHaveBeenCalled();

        vi.unstubAllGlobals();
        vi.restoreAllMocks();
    });
});

describe('notifications store — syncFromProps (database mode)', () => {
    beforeEach(() => {
        setActivePinia(createPinia());
        vi.clearAllMocks();
    });

    it('stays silent on the initial sync, then toasts only newly arrived unread items (polling)', () => {
        const store = useNotificationsStore();

        // Initial page load: persisted rows are old news — no toast.
        store.syncFromProps([
            {
                id: 'a',
                title: 'Old',
                status: 'success',
                read: false,
                created_at: '2026-08-04T00:00:00Z',
            },
        ]);
        expect(toast.success).not.toHaveBeenCalled();

        // A later poll brings one genuinely new unread item, one already-seen
        // item and one that arrived already read.
        store.isInitialized = true;
        store.syncFromProps([
            {
                id: 'b',
                title: 'New',
                status: 'success',
                read: false,
                created_at: '2026-08-04T00:01:00Z',
            },
            {
                id: 'c',
                title: 'Already read',
                status: 'info',
                read: true,
                created_at: '2026-08-04T00:01:00Z',
            },
            {
                id: 'a',
                title: 'Old',
                status: 'success',
                read: false,
                created_at: '2026-08-04T00:00:00Z',
            },
        ]);

        expect(toast.success).toHaveBeenCalledTimes(1);
        expect(toast.success).toHaveBeenCalledWith('New', expect.anything());
        expect(toast.info).not.toHaveBeenCalled();
        expect(store.notifications).toHaveLength(3);
    });
});

describe('notifications store — sound', () => {
    beforeEach(() => {
        setActivePinia(createPinia());
        vi.clearAllMocks();
    });

    it('swallows the rejection when the browser blocks autoplay', () => {
        const blocked = Promise.reject(new Error('NotAllowedError'));
        const handled = vi.spyOn(blocked, 'catch');
        const play = vi.fn(() => blocked);
        vi.stubGlobal(
            'Audio',
            class {
                play = play;
            },
        );
        pageProps.kinetix_config = {
            ...(pageProps.kinetix_config as object),
            sound: { enabled: true, path: '/ding.mp3' },
        };

        const store = useNotificationsStore();
        store.syncFromProps([]);
        store.isInitialized = true;
        store.syncFromProps([
            {
                id: 'n1',
                title: 'New',
                status: 'success',
                read: false,
                created_at: '2026-10-29T00:00:00Z',
            },
        ]);

        expect(play).toHaveBeenCalledTimes(1);
        // Without a .catch() the rejection is an uncaught error per toast.
        expect(handled).toHaveBeenCalled();

        delete (pageProps.kinetix_config as Record<string, unknown>).sound;
        vi.unstubAllGlobals();
    });
});

describe('notifications store — toast duration', () => {
    beforeEach(() => {
        setActivePinia(createPinia());
        vi.clearAllMocks();
    });

    it('keeps a persistent() notification (duration null) on screen until closed', () => {
        useNotificationsStore().triggerToast({
            id: 'p',
            title: 'Backup failed',
            status: 'danger',
            duration: null,
            created_at: '2026-10-05T00:00:00Z',
        });

        expect(toast.error).toHaveBeenCalledWith(
            'Backup failed',
            expect.objectContaining({ duration: Number.POSITIVE_INFINITY }),
        );
    });

    it('uses the given duration, and the default only when none is given', () => {
        expect(toastDuration(6000)).toBe(6000);
        expect(toastDuration(undefined)).toBe(4000);
        expect(toastDuration(0)).toBe(4000);
        expect(toastDuration(null)).toBe(Number.POSITIVE_INFINITY);
    });
});

describe('notifications store — toast budget and team switch', () => {
    const baseConfig = {
        database: true,
        route_prefix: '_kinetix',
        team: 'team-one',
        team_id: 1,
    };

    beforeEach(() => {
        setActivePinia(createPinia());
        vi.clearAllMocks();
        pageProps.kinetix_config = { ...baseConfig };
        pageProps.auth = { user: { id: 1 } };
    });

    afterEach(() => {
        pageProps.kinetix_config = { database: true, route_prefix: '_kinetix' };
        pageProps.auth = { user: { id: 1 } };
        vi.unstubAllGlobals();
    });

    /** Five unread items, all new to the bell. */
    const burst = (prefix: string) =>
        ['1', '2', '3', '4', '5'].map((n) =>
            item(`${prefix}-${n}`, `${prefix} ${n}`),
        );

    /** A store past its silent first sync. */
    function liveStore() {
        const store = useNotificationsStore();
        store.syncFromProps([]);
        store.isInitialized = true;

        return store;
    }

    function switchTeam(team: string, teamId: number) {
        pageProps.kinetix_config = { ...baseConfig, team, team_id: teamId };
    }

    const infoTitles = () =>
        vi.mocked(toast.info).mock.calls.map(([title]) => title);

    it("switching team doesn't toast the other team's unread list", () => {
        const store = liveStore();

        switchTeam('team-two', 2);
        store.syncFromProps(burst('t2'));

        expect(toast.info).not.toHaveBeenCalled();
        expect(store.notifications).toHaveLength(5);
        expect(store.unreadCount).toBe(5);

        // What arrives after the switch is news again.
        store.syncFromProps([item('t2-new', 'Fresh'), ...burst('t2')]);
        expect(infoTitles()).toEqual(['Fresh']);
    });

    it('closes the previous team toasts when the team changes', () => {
        const store = liveStore();
        store.syncFromProps([item('t1-a', 'Team one news')]);
        expect(toast.info).toHaveBeenCalledTimes(1);

        switchTeam('team-two', 2);
        store.syncFromProps([]);

        expect(toast.dismiss).toHaveBeenCalledWith('t1-a');
    });

    it('a different user on the same tab is a new baseline too', () => {
        const store = liveStore();

        pageProps.auth = { user: { id: 2 } };
        store.syncFromProps(burst('u2'));

        expect(toast.info).not.toHaveBeenCalled();
    });

    it('shows at most max_toasts and folds the rest into one summary toast', () => {
        const store = liveStore();
        store.setToastLabels({
            more: (count) => `${count} more`,
            view: () => 'View all',
        });

        store.syncFromProps(burst('n'));

        // 3 individual (default cap) + the summary updated in place twice.
        expect(infoTitles()).toEqual(['n 1', 'n 2', 'n 3', '1 more', '2 more']);

        const summaryCalls = vi
            .mocked(toast.info)
            .mock.calls.filter(
                ([, options]) => options?.id === SUMMARY_TOAST_ID,
            );
        expect(summaryCalls).toHaveLength(2);
        expect(summaryCalls[1][1]).toEqual(
            expect.objectContaining({
                action: expect.objectContaining({ label: 'View all' }),
            }),
        );

        // Its View button opens the drawer.
        (summaryCalls[1][1] as any).action.onClick();
        expect(store.isOpen).toBe(true);
    });

    it('frees a slot when a toast closes', () => {
        pageProps.kinetix_config = { ...baseConfig, max_toasts: 1 };
        const store = liveStore();

        store.syncFromProps([item('a', 'A')]);
        const [, firstOptions] = vi.mocked(toast.info).mock.calls[0];

        store.syncFromProps([item('b', 'B'), item('a', 'A')]);
        expect(infoTitles()).toEqual(['A', '1 more notifications']);

        (firstOptions as any).onAutoClose();
        store.syncFromProps([item('c', 'C'), item('b', 'B'), item('a', 'A')]);
        expect(infoTitles()).toEqual(['A', '1 more notifications', 'C']);
    });

    it('frees the slot when its action button closes the toast (no close callback fires)', () => {
        pageProps.kinetix_config = { ...baseConfig, max_toasts: 1 };
        const store = liveStore();

        store.syncFromProps([
            { ...item('a', 'A'), actions: [{ name: 'open', label: 'Open' }] },
        ]);
        const [, options] = vi.mocked(toast.info).mock.calls[0];
        (options as any).action.onClick();

        store.syncFromProps([item('b', 'B'), item('a', 'A')]);
        expect(infoTitles()).toEqual(['A', 'B']);
    });

    it('frees a timed slot long after its duration when no callback ever fires', () => {
        const now = vi.spyOn(Date, 'now').mockReturnValue(1_000_000);
        pageProps.kinetix_config = { ...baseConfig, max_toasts: 1 };
        const store = liveStore();

        store.syncFromProps([{ ...item('a', 'A'), duration: 5000 }]);

        // Past its duration the toast may still be up (hover and a hidden tab
        // pause the timer): the slot stays taken.
        now.mockReturnValue(1_000_000 + 30_000);
        store.syncFromProps([item('b', 'B'), item('a', 'A')]);
        expect(infoTitles()).toEqual(['A', '1 more notifications']);

        // The safety net frees it eventually.
        now.mockReturnValue(1_000_000 + 5000 + 60_000);
        store.syncFromProps([item('c', 'C'), item('b', 'B'), item('a', 'A')]);
        expect(infoTitles()).toEqual(['A', '1 more notifications', 'C']);

        now.mockRestore();
    });

    it('opening the drawer also closes toasts the budget no longer counts', () => {
        const now = vi.spyOn(Date, 'now').mockReturnValue(1_000_000);
        const store = liveStore();

        store.syncFromProps([item('a', 'A')]);
        // Long past the safety net (a paused timer) the toast is still up.
        now.mockReturnValue(1_000_000 + 10 * 60_000);
        store.syncFromProps([item('b', 'B'), item('a', 'A')]);

        store.openDrawer();

        return flushPromises().then(() => {
            expect(toast.dismiss).toHaveBeenCalledWith('a');
            expect(toast.dismiss).toHaveBeenCalledWith('b');
            now.mockRestore();
        });
    });

    it('a persistent toast holds its slot until closed, and a toaster unmount frees every slot', () => {
        pageProps.kinetix_config = { ...baseConfig, max_toasts: 1 };
        const store = liveStore();

        store.syncFromProps([{ ...item('p', 'Keep'), duration: null }]);
        store.syncFromProps([item('b', 'B'), item('p', 'Keep')]);
        expect(infoTitles()).toEqual(['Keep', '1 more notifications']);

        window.dispatchEvent(new CustomEvent(KINETIX_TOASTER_UNMOUNTED_EVENT));

        store.syncFromProps([
            item('c', 'C'),
            item('b', 'B'),
            item('p', 'Keep'),
        ]);
        expect(infoTitles()).toEqual(['Keep', '1 more notifications', 'C']);
    });

    it('max_toasts 0 turns bell toasts off but keeps the list', () => {
        pageProps.kinetix_config = { ...baseConfig, max_toasts: 0 };
        const store = liveStore();

        store.syncFromProps(burst('n'));

        expect(toast.info).not.toHaveBeenCalled();
        expect(store.unreadCount).toBe(5);
    });

    it('opening the drawer closes the bell toasts that would cover it', async () => {
        const store = liveStore();
        store.syncFromProps(burst('n'));

        store.toggleDrawer();
        await flushPromises();

        expect(toast.dismiss).toHaveBeenCalledWith('n-1');
        expect(toast.dismiss).toHaveBeenCalledWith('n-3');
        expect(toast.dismiss).toHaveBeenCalledWith(SUMMARY_TOAST_ID);
    });

    it('plays the sound once for a burst', () => {
        const play = vi.fn(() => Promise.resolve());
        vi.stubGlobal(
            'Audio',
            class {
                play = play;
            },
        );
        pageProps.kinetix_config = {
            ...baseConfig,
            sound: { enabled: true, path: '/ding.mp3' },
        };
        const store = liveStore();

        store.syncFromProps(burst('n'));
        store.playNotificationSound();

        expect(play).toHaveBeenCalledTimes(1);
    });

    it("drops a poll that resolves after the team changed (it's the old team's list)", async () => {
        let resolveFeed: (r: Response) => void = () => {};
        vi.stubGlobal(
            'fetch',
            vi.fn(
                () =>
                    new Promise<Response>((resolve) => {
                        resolveFeed = resolve;
                    }),
            ),
        );
        const store = liveStore();

        const pending = store.refresh();
        switchTeam('team-two', 2);
        store.syncFromProps([item('t2', 'Team two')]);

        resolveFeed(jsonResponse({ notifications: burst('t1') }));
        await pending;

        expect(store.notifications.map((n) => n.id)).toEqual(['t2']);
        expect(toast.info).not.toHaveBeenCalled();
    });
});

describe('notifications store — session mode storage', () => {
    beforeEach(() => {
        setActivePinia(createPinia());
        vi.clearAllMocks();
        localStorage.clear();
        pageProps.kinetix_config = {
            database: false,
            route_prefix: '_kinetix',
            team: 'team-one',
            team_id: null,
        };
        pageProps.auth = { user: { id: 1 } };
    });

    afterEach(() => {
        localStorage.clear();
        pageProps.kinetix_config = { database: true, route_prefix: '_kinetix' };
        pageProps.auth = { user: { id: 1 } };
    });

    it('keeps one list per user and team, and drops the unscoped legacy keys', () => {
        localStorage.setItem(
            'kinetix_notifications_list',
            JSON.stringify([item('legacy', "Someone else's")]),
        );
        localStorage.setItem('kinetix_seen_ids', JSON.stringify(['legacy']));

        const store = useNotificationsStore();
        store.syncFromProps([item('mine', 'Mine')]);

        expect(localStorage.getItem('kinetix_notifications_list')).toBeNull();
        expect(localStorage.getItem('kinetix_seen_ids')).toBeNull();
        expect(store.notifications.map((n) => n.id)).toEqual(['mine']);

        // Another team: its own (empty) list, not this one.
        pageProps.kinetix_config = {
            ...(pageProps.kinetix_config as object),
            team: 'team-two',
        };
        store.syncFromProps([]);
        expect(store.notifications).toEqual([]);

        // Back: the first team's list is still there.
        pageProps.kinetix_config = {
            ...(pageProps.kinetix_config as object),
            team: 'team-one',
        };
        store.syncFromProps([]);
        expect(store.notifications.map((n) => n.id)).toEqual(['mine']);
    });

    it('keeps the stored history when a page flashes a new notification', () => {
        localStorage.setItem(
            'kinetix_notifications_list:1|team-one',
            JSON.stringify([item('old', 'Old')]),
        );
        localStorage.setItem(
            'kinetix_notifications_seen:1|team-one',
            JSON.stringify(['old']),
        );

        const store = useNotificationsStore();
        store.syncFromProps([item('new', 'New')]);

        expect(store.notifications.map((n) => n.id)).toEqual(['new', 'old']);
    });
});

describe('notifications store — actions close the drawer when they leave the page', () => {
    const action = (overrides: Record<string, unknown>) =>
        ({
            name: 'open',
            label: 'Review request',
            shouldClose: false,
            shouldMarkAsRead: false,
            shouldMarkAsUnread: false,
            shouldOpenInNewTab: false,
            ...overrides,
        }) as never;

    /** Settle the visit the store started, as Inertia would on success. */
    const land = (url: string) => {
        const [, options] = visit.mock.calls.at(-1)!;
        (options as { onSuccess: (page: { url: string }) => void }).onSuccess({
            url,
        });
    };

    beforeEach(() => {
        setActivePinia(createPinia());
        visit.mockReset();
        window.history.replaceState({}, '', '/acme/dashboard');
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue(jsonResponse(null)));
    });

    afterEach(() => {
        vi.unstubAllGlobals();
    });

    it('closes the drawer once an internal url opens another page', () => {
        const store = useNotificationsStore();
        store.openDrawer();

        store.handleAction(
            item('n1', 'Leave request') as never,
            action({ url: '/acme/requests/7', shouldMarkAsRead: true }),
        );

        expect(visit).toHaveBeenCalledWith(
            '/acme/requests/7',
            expect.objectContaining({ onSuccess: expect.any(Function) }),
        );
        // Still open while the page loads: a failed visit leaves it in place.
        expect(store.isOpen).toBe(true);

        land('/acme/requests/7');

        expect(store.isOpen).toBe(false);
    });

    it('closes it after an inertiaVisit that lands elsewhere, keeping the visit options', () => {
        const store = useNotificationsStore();
        store.openDrawer();

        store.handleAction(
            item('n1', 'Leave request') as never,
            action({
                url: '/acme/requests/7',
                inertiaVisit: { method: 'get', preserveScroll: true },
            }),
        );

        expect(visit).toHaveBeenCalledWith(
            '/acme/requests/7',
            expect.objectContaining({ method: 'get', preserveScroll: true }),
        );

        land('/acme/requests/7?tab=history');

        expect(store.isOpen).toBe(false);
    });

    it('keeps it open when the action ends back on the same page', () => {
        const store = useNotificationsStore();
        store.openDrawer();

        store.handleAction(
            item('n1', 'Leave request') as never,
            action({
                url: '/acme/requests/7/approve',
                inertiaVisit: { method: 'post' },
            }),
        );

        // The POST redirected back: the reader stays on the list.
        land('/acme/dashboard');

        expect(store.isOpen).toBe(true);
    });

    it('keeps it open for a new tab and for actions that do not navigate', () => {
        const open = vi.fn();
        vi.stubGlobal('open', open);

        const store = useNotificationsStore();
        store.openDrawer();

        store.handleAction(
            item('n1', 'Report') as never,
            action({ url: '/acme/reports/1', shouldOpenInNewTab: true }),
        );
        store.handleAction(
            item('n1', 'Report') as never,
            action({ shouldMarkAsRead: true, dispatchEvent: 'refresh' }),
        );

        expect(open).toHaveBeenCalledWith('/acme/reports/1', '_blank');
        expect(visit).not.toHaveBeenCalled();
        expect(store.isOpen).toBe(true);
    });
});
