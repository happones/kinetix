import { router, usePage } from '@inertiajs/vue3';
import { defineStore } from 'pinia';
import { ref, computed, watch } from 'vue';
import { toast } from 'vue-sonner';
import { KINETIX_TOASTER_UNMOUNTED_EVENT } from '@/composables/useKinetixFlash';
import { kinetixFetch } from '@/composables/useKinetixHttp';
import type {
    KinetixAction,
    KinetixNotification,
    KinetixNotificationsFeed,
    KinetixSharedProps,
} from '@/types/kinetix';

/** What a toast shows for when the payload doesn't say. */
const DEFAULT_TOAST_DURATION = 4000;

/** Bell toasts on screen at once when the server doesn't say (older servers). */
const DEFAULT_MAX_TOASTS = 3;

/** The one toast that counts what didn't fit; updated in place, never stacked. */
export const SUMMARY_TOAST_ID = 'kinetix-notifications-summary';

/** A burst (a batch sync, a run of broadcasts) plays the sound once. */
const SOUND_GAP_MS = 1000;

/**
 * Safety net for a timed toast whose close callback never fires: its slot
 * frees this long after its duration. Generous, because hovering the stack or
 * hiding the tab pauses the timer while the toast stays on screen.
 */
const SLOT_SAFETY_MS = 60_000;

/** Bell toasts remembered for closing (the drawer opens, the team changes). */
const SHOWN_TOASTS_LIMIT = 100;

/** Text the summary toast shows; the bell component sets the translated one. */
export interface KinetixNotificationToastLabels {
    more: (count: number) => string;
    view: () => string;
}

/**
 * `Notification::persistent()` ships `duration: null` — the toast stays until
 * the user closes it. Only a missing (or nonsensical) duration falls back.
 */
export function toastDuration(duration: number | null | undefined): number {
    if (duration === null) {
        return Number.POSITIVE_INFINITY;
    }

    return duration !== undefined && duration > 0
        ? duration
        : DEFAULT_TOAST_DURATION;
}

export const useNotificationsStore = defineStore('kinetixNotifications', () => {
    const notifications = ref<KinetixNotification[]>([]);
    const isOpen = ref(false);
    const seenNotificationIds = ref<Set<string>>(new Set());
    const isInitialized = ref(false);

    const page = usePage<KinetixSharedProps>();

    /**
     * The toast budget: bell toasts on screen, id → when the slot frees up if
     * no close callback ever says so (Infinity for a persistent one). The
     * summary is tracked apart.
     */
    const activeToasts = new Map<string, number>();
    /**
     * Every bell toast shown since the last clear-out, whatever the budget
     * thinks: closing one that is already gone is harmless, missing one that
     * is still up leaves it covering the drawer.
     */
    const shownToastIds = new Set<string>();
    /** How many notifications the summary toast is counting right now. */
    let overflowCount = 0;
    let lastSoundAt = Number.NEGATIVE_INFINITY;
    /** The user + team the list was last synced for (null: not yet). */
    let syncedScope: string | null = null;
    let toastLabels: KinetixNotificationToastLabels = {
        more: (count) => `${count} more notifications`,
        view: () => 'View',
    };

    /**
     * Who the bell belongs to right now: the user and the active team. Read
     * fresh on every call (the page props are replaced on each visit).
     */
    const currentScope = (): string => {
        const config = page.props.kinetix_config;

        return [
            page.props.auth?.user?.id ?? '',
            config?.team_id ?? config?.team ?? '',
        ].join('|');
    };

    const maxToasts = (): number => {
        const max = page.props.kinetix_config?.max_toasts;

        return typeof max === 'number' && Number.isFinite(max)
            ? Math.max(0, Math.floor(max))
            : DEFAULT_MAX_TOASTS;
    };

    /** Session-mode storage, one slot per user + team. */
    const storageKey = (name: 'list' | 'seen'): string =>
        `kinetix_notifications_${name}:${currentScope()}`;

    const isDatabaseMode = computed(() => {
        return !!page.props.kinetix_config?.database;
    });

    const routePrefix = computed(() => {
        return page.props.kinetix_config?.route_prefix ?? '_kinetix';
    });

    const userId = computed(() => {
        return page.props.auth?.user?.id ?? null;
    });

    const unreadCount = computed(() => {
        return notifications.value.filter((n) => !n.read).length;
    });

    const toggleDrawer = () => {
        isOpen.value = !isOpen.value;
    };

    const openDrawer = () => {
        isOpen.value = true;
    };

    const closeDrawer = () => {
        isOpen.value = false;
    };

    const setToastLabels = (labels: KinetixNotificationToastLabels) => {
        toastLabels = labels;
    };

    /** Close every bell toast (and the summary) still on screen. */
    const dismissToasts = () => {
        shownToastIds.forEach((id) => toast.dismiss(id));
        shownToastIds.clear();
        activeToasts.clear();

        if (overflowCount > 0) {
            toast.dismiss(SUMMARY_TOAST_ID);
        }

        overflowCount = 0;
    };

    // The drawer lists every notification, and toasts would sit on top of
    // its rows: opening it clears them.
    watch(isOpen, (open) => {
        if (open) {
            dismissToasts();
        }
    });

    if (typeof window !== 'undefined') {
        window.addEventListener(KINETIX_TOASTER_UNMOUNTED_EVENT, () => {
            activeToasts.clear();
            shownToastIds.clear();
            overflowCount = 0;
        });
    }

    const saveToStorage = () => {
        if (isDatabaseMode.value) {
            return;
        }

        try {
            localStorage.setItem(
                storageKey('list'),
                JSON.stringify(notifications.value),
            );
            localStorage.setItem(
                storageKey('seen'),
                JSON.stringify(Array.from(seenNotificationIds.value)),
            );
        } catch (e) {
            console.warn('Failed to save Kinetix notifications', e);
        }
    };

    /**
     * Session mode: load the list kept for the current user + team. Keys
     * without a scope (older versions) are removed, so one person's list is
     * never shown to the next person or team on the same browser.
     */
    const restoreFromStorage = () => {
        if (isDatabaseMode.value) {
            return;
        }

        try {
            localStorage.removeItem('kinetix_notifications_list');
            localStorage.removeItem('kinetix_seen_ids');

            const savedNotifs = localStorage.getItem(storageKey('list'));
            const savedSeen = localStorage.getItem(storageKey('seen'));

            notifications.value = savedNotifs ? JSON.parse(savedNotifs) : [];
            seenNotificationIds.value = new Set(
                savedSeen ? JSON.parse(savedSeen) : [],
            );
        } catch (e) {
            console.error(
                'Failed to restore Kinetix notifications from storage',
                e,
            );
        }

        syncedScope = currentScope();
    };

    const playNotificationSound = () => {
        const soundConfig = page.props.kinetix_config?.sound;

        if (!soundConfig?.enabled || !soundConfig?.path) {
            return;
        }

        const now = Date.now();

        if (now - lastSoundAt < SOUND_GAP_MS) {
            return;
        }

        lastSoundAt = now;

        try {
            const audio = new Audio(soundConfig.path);
            // A page nobody has interacted with yet blocks autoplay: play()
            // rejects, and a rejection the try can't catch is an uncaught
            // error in the console for every notification.
            audio.play().catch(() => {});
        } catch (e) {
            console.warn('Failed to play Kinetix notification audio:', e);
        }
    };

    /**
     * Re-read the list from the JSON feed (`GET {prefix}/notifications`)
     * rather than partially reloading the page, which would re-run the host
     * page's controller. Always settles: a failure (expired session, network)
     * keeps the current list and the next poll tries again.
     */
    const refresh = async (): Promise<void> => {
        const scope = currentScope();

        try {
            const feed = await kinetixFetch<KinetixNotificationsFeed>(
                `/${routePrefix.value}/notifications`,
            );

            // The user switched team (or account) while the request was out:
            // this is the previous team's list, not the one on screen.
            if (scope !== currentScope()) {
                return;
            }

            if (feed && Array.isArray(feed.notifications)) {
                syncFromProps(feed.notifications);
            }
        } catch (e) {
            console.warn('Kinetix notifications refresh failed:', e);
        }
    };

    const sendRequest = async (url: string, method: string): Promise<void> => {
        try {
            // kinetixFetch sends the XSRF token + Accept/X-Requested-With (so Laravel
            // returns JSON errors instead of a 302 fetch would silently follow) and
            // throws on a non-2xx response.
            await kinetixFetch(url, { method });
        } catch (e) {
            console.error(
                `Kinetix notifications request failed: ${method} ${url}`,
                e,
            );
            // The optimistic mutation already removed/changed the item locally; the
            // server rejected it, so the refresh below restores the truth (the item
            // reappears, signalling the action did not take effect).
        }

        await refresh();
    };

    /** One toast counting what didn't fit, updated in place. */
    const showSummaryToast = () => {
        overflowCount++;

        const forget = () => {
            overflowCount = 0;
        };

        toast.info(toastLabels.more(overflowCount), {
            id: SUMMARY_TOAST_ID,
            duration: DEFAULT_TOAST_DURATION,
            action: { label: toastLabels.view(), onClick: openDrawer },
            onDismiss: forget,
            onAutoClose: forget,
        });
    };

    /**
     * Toast a notification, within the budget: at most `max_toasts` bell
     * toasts on screen (a persistent one holds its slot until closed); the
     * rest fold into one summary toast. Nothing while the drawer is open.
     */
    const triggerToast = (notif: KinetixNotification) => {
        const now = Date.now();

        activeToasts.forEach((expiresAt, id) => {
            if (expiresAt <= now) {
                activeToasts.delete(id);
            }
        });

        if (isOpen.value || activeToasts.has(notif.id)) {
            return;
        }

        const max = maxToasts();

        if (max === 0) {
            return;
        }

        if (activeToasts.size >= max) {
            try {
                showSummaryToast();
            } catch (e) {
                console.warn('Kinetix notifications toast error:', e);
            }

            return;
        }

        try {
            const forget = () => {
                activeToasts.delete(notif.id);
            };
            const duration = toastDuration(notif.duration);

            const options: any = {
                id: notif.id,
                description: notif.description,
                duration,
                onDismiss: forget,
                onAutoClose: forget,
            };

            activeToasts.set(notif.id, now + duration + SLOT_SAFETY_MS);
            shownToastIds.add(notif.id);

            if (shownToastIds.size > SHOWN_TOASTS_LIMIT) {
                shownToastIds.delete(shownToastIds.values().next().value!);
            }

            if (notif.actions && notif.actions.length > 0) {
                const primaryAction = notif.actions[0];
                options.action = {
                    label: primaryAction.label,
                    onClick: () => {
                        // The action button closes the toast without the
                        // close callbacks.
                        forget();
                        handleAction(notif, primaryAction);
                    },
                };
            }

            if (notif.status === 'success') {
                toast.success(notif.title, options);

                return;
            }

            if (notif.status === 'warning') {
                toast.warning(notif.title, options);

                return;
            }

            if (notif.status === 'danger') {
                toast.error(notif.title, options);

                return;
            }

            toast.info(notif.title, options);
        } catch (e) {
            activeToasts.delete(notif.id);
            console.warn('Kinetix notifications toast error:', e);
        }
    };

    /**
     * Bind the bell to the current user + team. The first call restores the
     * session-mode list; a later call under a different user or team clears
     * the toasts and makes that team's list a baseline, not news. Returns
     * whether the scope changed.
     */
    const enterScope = (): boolean => {
        const scope = currentScope();

        if (syncedScope === scope) {
            return false;
        }

        const isFirst = syncedScope === null;

        if (!isFirst) {
            dismissToasts();
        }

        if (isDatabaseMode.value) {
            if (!isFirst) {
                seenNotificationIds.value = new Set();
            }

            syncedScope = scope;
        } else {
            restoreFromStorage();
        }

        return !isFirst;
    };

    const syncFromProps = (newNotifs: any) => {
        if (!newNotifs || !Array.isArray(newNotifs)) {
            return;
        }

        const scopeChanged = enterScope();

        if (isDatabaseMode.value) {
            const mapped: KinetixNotification[] = newNotifs.map(
                (notif: any) => ({
                    id: notif.id,
                    title: notif.title,
                    description: notif.description,
                    status: notif.status || 'info',
                    duration: notif.duration,
                    created_at: notif.created_at,
                    read: notif.read ?? false,
                    actions: notif.actions || [],
                    type: notif.type,
                    team: notif.team,
                }),
            );

            // Toast items that appeared since the last sync (polling / partial
            // reloads / broadcast-triggered refresh). The initial page load,
            // and the first list of a team the user just switched to, are
            // deliberately silent: persisted rows are old news. Broadcast
            // arrivals pre-register their id in `seenNotificationIds`, so they
            // don't toast twice.
            if (isInitialized.value && !scopeChanged) {
                const arrived = mapped.filter(
                    (notif) =>
                        !notif.read && !seenNotificationIds.value.has(notif.id),
                );

                arrived.forEach(triggerToast);

                if (arrived.length > 0) {
                    playNotificationSound();
                }
            }

            mapped.forEach((notif) => seenNotificationIds.value.add(notif.id));
            notifications.value = mapped;

            return;
        }

        let hasNew = false;
        newNotifs.forEach((notif: any) => {
            if (!notif.id) {
                return;
            }

            if (!seenNotificationIds.value.has(notif.id)) {
                seenNotificationIds.value.add(notif.id);

                const newNotif: KinetixNotification = {
                    id: notif.id,
                    title: notif.title,
                    description: notif.description,
                    status: notif.status || 'info',
                    duration: notif.duration,
                    created_at: notif.created_at || new Date().toISOString(),
                    read: false,
                    actions: notif.actions || [],
                    type: notif.type,
                };

                notifications.value.unshift(newNotif);
                triggerToast(newNotif);

                if (isInitialized.value) {
                    playNotificationSound();
                }

                hasNew = true;
            }
        });

        if (hasNew) {
            saveToStorage();
        }
    };

    const markAsRead = (id: string) => {
        const notif = notifications.value.find((n) => n.id === id);

        if (notif) {
            notif.read = true;
            saveToStorage();
        }

        if (isDatabaseMode.value) {
            sendRequest(
                `/${routePrefix.value}/notifications/${id}/read`,
                'POST',
            );
        }
    };

    const markAllAsRead = () => {
        notifications.value.forEach((n) => (n.read = true));
        saveToStorage();

        if (isDatabaseMode.value) {
            sendRequest(`/${routePrefix.value}/notifications/read-all`, 'POST');
        }
    };

    const removeNotification = (id: string) => {
        notifications.value = notifications.value.filter((n) => n.id !== id);
        saveToStorage();

        if (isDatabaseMode.value) {
            sendRequest(`/${routePrefix.value}/notifications/${id}`, 'DELETE');
        }
    };

    const clearAll = () => {
        notifications.value = [];
        saveToStorage();

        if (isDatabaseMode.value) {
            sendRequest(
                `/${routePrefix.value}/notifications/clear-all`,
                'DELETE',
            );
        }
    };

    /** A URL's page identity: path and query, without the origin or the hash. */
    const pageKey = (url: string): string => {
        const parsed = new URL(url, window.location.origin);

        return parsed.pathname + parsed.search;
    };

    /**
     * Visit a page from an action and close the drawer once the visit lands
     * somewhere else, so the page it opened isn't left behind the panel. An
     * action that ends back on the same page (a POST that redirects back)
     * keeps the drawer open for the next notification.
     */
    const visitFromAction = (
        url: string,
        options: Record<string, unknown> = {},
    ): void => {
        const from = pageKey(window.location.href);

        router.visit(url, {
            ...options,
            onSuccess: (next: { url: string }) => {
                if (pageKey(next.url) !== from) {
                    closeDrawer();
                }
            },
        });
    };

    const handleAction = (
        notif: KinetixNotification,
        action: KinetixAction,
    ) => {
        if (action.shouldMarkAsRead) {
            markAsRead(notif.id);
        }

        if (action.shouldMarkAsUnread) {
            const n = notifications.value.find((item) => item.id === notif.id);

            if (n) {
                n.read = false;
                saveToStorage();
            }
        }

        if (action.dispatchEvent) {
            window.dispatchEvent(
                new CustomEvent(`kinetix:${action.dispatchEvent}`, {
                    detail: action.dispatchData ?? {},
                    bubbles: true,
                }),
            );
        }

        if (action.inertiaVisit && action.url) {
            const { method = 'get', ...visitOptions } = action.inertiaVisit;
            visitFromAction(action.url, {
                method,
                ...visitOptions,
            });
        }

        if (!action.inertiaVisit && action.url) {
            if (action.shouldOpenInNewTab) {
                window.open(action.url, '_blank');
            }

            if (
                !action.shouldOpenInNewTab &&
                (action.url.startsWith('/') ||
                    action.url.startsWith(window.location.origin))
            ) {
                visitFromAction(action.url);
            }

            if (
                !action.shouldOpenInNewTab &&
                !action.url.startsWith('/') &&
                !action.url.startsWith(window.location.origin)
            ) {
                window.location.href = action.url;
            }
        }

        if (action.shouldClose) {
            removeNotification(notif.id);
        }
    };

    return {
        notifications,
        isOpen,
        seenNotificationIds,
        isInitialized,
        isDatabaseMode,
        routePrefix,
        userId,
        unreadCount,
        toggleDrawer,
        openDrawer,
        closeDrawer,
        setToastLabels,
        dismissToasts,
        saveToStorage,
        playNotificationSound,
        triggerToast,
        syncFromProps,
        refresh,
        markAsRead,
        markAllAsRead,
        removeNotification,
        clearAll,
        handleAction,
    };
});
