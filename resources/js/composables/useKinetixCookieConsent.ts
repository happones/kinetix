import { usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import type {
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
        saveChoice(
            cookieName.value,
            'accepted',
            expiryDays.value,
            domain.value,
        );
        visible.value = false;
    }

    function decline(): void {
        saveChoice(
            cookieName.value,
            'declined',
            expiryDays.value,
            domain.value,
        );
        visible.value = false;
    }

    return { config, visible, checked, checkConsent, accept, decline };
}
