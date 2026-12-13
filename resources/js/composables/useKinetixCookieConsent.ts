import { usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import type { WatchStopHandle } from 'vue';
import type {
    KinetixCookieCategory,
    KinetixCookieChoice,
    KinetixCookieConsentConfig,
    KinetixSharedProps,
} from '@/types/kinetix';
import { forgetCookie, readCookie, writeCookie } from './kinetixCookies';

const DEFAULT_COOKIE_NAME = 'kinetix_cookie_consent';
const DEFAULT_EXPIRY_DAYS = 365;

/**
 * The configured cookie domain, when this page's host belongs to it. A cookie
 * written with a domain the host is not under is dropped by the browser
 * without an error, so on any other host (localhost, a preview URL) the choice
 * stays on the host, as it does with no domain.
 */
function cookieDomain(domain: string | null | undefined): string | null {
    const bare = (domain ?? '').trim().replace(/^\./, '').toLowerCase();
    const host = typeof location === 'undefined' ? '' : location.hostname;

    if (bare === '' || host === '') {
        return null;
    }

    const lowerHost = host.toLowerCase();

    return lowerHost === bare || lowerHost.endsWith(`.${bare}`) ? bare : null;
}

function saveChoice(
    name: string,
    value: string,
    days: number,
    domain: string | null,
): void {
    // A choice made before the domain was configured lives on this host only;
    // left there it would be read before the new one.
    if (domain !== null) {
        forgetCookie(name);
    }

    writeCookie(name, value, { days, domain });
}

const visible = ref(false);
const checked = ref(false);
const choice = ref<KinetixCookieChoice | null>(null);
const preferencesOpen = ref(false);
let choiceRead = false;

/** A category key: it is written into the cookie's value. */
const CATEGORY_KEY = /^[a-z0-9_-]{1,40}$/i;

/**
 * The choice a cookie value holds: `accepted`, `declined`, or
 * `custom:analytics|marketing`. Null for no (or an unknown) value.
 */
export function parseKinetixCookieChoice(
    value: string | null,
): KinetixCookieChoice | null {
    if (value === 'accepted' || value === 'declined') {
        return { status: value, categories: [] };
    }

    if (value?.startsWith('custom:')) {
        return {
            status: 'custom',
            categories: value
                .slice(7)
                .split('|')
                .filter((key) => CATEGORY_KEY.test(key)),
        };
    }

    return null;
}

function encodeChoice(saved: KinetixCookieChoice): string {
    return saved.status === 'custom'
        ? `custom:${saved.categories.join('|')}`
        : saved.status;
}

/**
 * The cookie consent bar's state and the visitor's choice. Whether the
 * visitor has already chosen is resolved entirely client-side (a plain
 * browser cookie, no server round-trip); the shared `kinetix_cookie_consent`
 * prop carries the configurable bits (cookie name/expiry/domain/position,
 * policy link, message, categories).
 *
 * Load a third-party script only once its category is allowed:
 *
 *     const consent = useKinetixCookieConsent();
 *     consent.whenAllowed('analytics', () => loadAnalytics());
 *
 * Each saved choice is also announced on `window` as a
 * `kinetix:cookie-consent` event (`detail: { status, allowed }`), for scripts
 * outside Vue such as a tag manager.
 */
export function useKinetixCookieConsent() {
    const page = usePage<KinetixSharedProps>();

    const config = computed<KinetixCookieConsentConfig>(
        () => page.props.kinetix_cookie_consent ?? { enabled: false },
    );

    const cookieName = computed(
        () => config.value.cookieName ?? DEFAULT_COOKIE_NAME,
    );
    const expiryDays = computed(
        () => config.value.expiryDays ?? DEFAULT_EXPIRY_DAYS,
    );

    const domain = computed(() => cookieDomain(config.value.domain));

    const categories = computed<KinetixCookieCategory[]>(
        () => config.value.categories ?? [],
    );

    function readChoice(): void {
        choiceRead = true;
        choice.value = parseKinetixCookieChoice(readCookie(cookieName.value));
    }

    function checkConsent(): void {
        checked.value = true;
        readChoice();
        visible.value =
            config.value.enabled && readCookie(cookieName.value) === null;
    }

    /**
     * Whether the visitor allowed a category. A required category always
     * is; without categories configured, only "Accept" allows.
     */
    function allows(category: string): boolean {
        if (!config.value.enabled) {
            return false;
        }

        if (!choiceRead) {
            readChoice();
        }

        if (categories.value.some((c) => c.key === category && c.required)) {
            return true;
        }

        const saved = choice.value;

        if (saved === null || saved.status === 'declined') {
            return false;
        }

        return (
            saved.status === 'accepted' || saved.categories.includes(category)
        );
    }

    /**
     * Run `callback` once, as soon as `category` is allowed (now, if it
     * already is). Returns a function that cancels the wait.
     */
    function whenAllowed(category: string, callback: () => void): () => void {
        let done = false;
        let stop: WatchStopHandle | null = null;

        stop = watch(
            () => allows(category),
            (allowed) => {
                if (!allowed || done) {
                    return;
                }

                done = true;
                callback();
                stop?.();
            },
            { immediate: true },
        );

        if (done) {
            stop();
        }

        return () => stop?.();
    }

    /** The keys the choice allows, required ones included. */
    function allowedKeys(saved: KinetixCookieChoice): string[] {
        return categories.value
            .filter(
                (c) =>
                    c.required ||
                    saved.status === 'accepted' ||
                    (saved.status === 'custom' &&
                        saved.categories.includes(c.key)),
            )
            .map((c) => c.key);
    }

    function persist(saved: KinetixCookieChoice): void {
        saveChoice(
            cookieName.value,
            encodeChoice(saved),
            expiryDays.value,
            domain.value,
        );
        choiceRead = true;
        choice.value = saved;
        visible.value = false;
        preferencesOpen.value = false;

        if (typeof window !== 'undefined') {
            window.dispatchEvent(
                new CustomEvent('kinetix:cookie-consent', {
                    detail: {
                        status: saved.status,
                        allowed: allowedKeys(saved),
                    },
                }),
            );
        }
    }

    function accept(): void {
        persist({ status: 'accepted', categories: [] });
    }

    function decline(): void {
        persist({ status: 'declined', categories: [] });
    }

    /**
     * Save the categories the visitor switched on (required ones are always
     * on). All of them is "accepted", none is "declined".
     */
    function save(allowed: string[]): void {
        const optional = categories.value
            .filter((c) => !c.required)
            .map((c) => c.key);
        const chosen = optional.filter((key) => allowed.includes(key));

        if (chosen.length === optional.length) {
            accept();
        } else if (chosen.length === 0) {
            decline();
        } else {
            persist({ status: 'custom', categories: chosen });
        }
    }

    /** Show the bar with its Preferences dialog open (a "Cookie settings" link). */
    function openPreferences(): void {
        visible.value = true;
        preferencesOpen.value = categories.value.length > 0;
    }

    return {
        config,
        categories,
        visible,
        checked,
        choice,
        preferencesOpen,
        checkConsent,
        accept,
        decline,
        save,
        allows,
        whenAllowed,
        openPreferences,
    };
}
