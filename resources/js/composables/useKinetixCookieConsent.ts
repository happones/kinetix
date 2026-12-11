import { usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import type {
    KinetixCookieConsentConfig,
    KinetixSharedProps,
} from '@/types/kinetix';

const DEFAULT_COOKIE_NAME = 'kinetix_cookie_consent';
const DEFAULT_EXPIRY_DAYS = 365;

function readCookie(name: string): string | null {
    if (typeof document === 'undefined') {
        return null;
    }

    const escaped = name.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    const match = document.cookie.match(
        new RegExp(`(?:^|; )${escaped}=([^;]*)`),
    );

    return match ? decodeURIComponent(match[1]) : null;
}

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

function writeCookie(
    name: string,
    value: string,
    days: number,
    domain: string | null,
): void {
    if (typeof document === 'undefined') {
        return;
    }

    const cookie = `${name}=${value};path=/;max-age=${days * 86400};SameSite=Lax`;

    if (domain === null) {
        document.cookie = cookie;

        return;
    }

    // A choice made before the domain was configured lives on this host only;
    // left there it would be read before the new one.
    document.cookie = `${name}=;path=/;expires=Thu, 01 Jan 1970 00:00:00 GMT;SameSite=Lax`;
    document.cookie = `${cookie};domain=${domain}`;
}

const visible = ref(false);
const checked = ref(false);

/**
 * Config-driven cookie consent bar. Whether the visitor has already
 * responded is resolved entirely client-side (a plain browser cookie, no
 * server round-trip) — the shared `kinetix_cookie_consent` prop only carries
 * the configurable bits (cookie name/expiry/domain/position/policy link).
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

    function checkConsent(): void {
        checked.value = true;
        visible.value =
            config.value.enabled && readCookie(cookieName.value) === null;
    }

    function accept(): void {
        writeCookie(
            cookieName.value,
            'accepted',
            expiryDays.value,
            domain.value,
        );
        visible.value = false;
    }

    function decline(): void {
        writeCookie(
            cookieName.value,
            'declined',
            expiryDays.value,
            domain.value,
        );
        visible.value = false;
    }

    return { config, visible, checked, checkConsent, accept, decline };
}
