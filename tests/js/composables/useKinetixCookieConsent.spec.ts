import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

const state = vi.hoisted(() => ({
    props: {} as Record<string, unknown>,
}));

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({ props: state.props }),
}));

import { useKinetixCookieConsent } from '@/composables/useKinetixCookieConsent';

// An expiry in the past, not `max-age=0`: happy-dom stamps max-age=0 as
// "expires now" and only drops cookies that expired strictly before now, so a
// read in the same millisecond still saw an empty-valued cookie.
function clearCookies(): void {
    document.cookie.split(';').forEach((c) => {
        const name = c.split('=')[0]?.trim();

        if (name) {
            document.cookie = `${name}=;path=/;expires=Thu, 01 Jan 1970 00:00:00 GMT`;
        }
    });
}

describe('useKinetixCookieConsent', () => {
    beforeEach(() => {
        clearCookies();
        state.props = {};
    });

    it('is not visible when disabled', () => {
        state.props = { kinetix_cookie_consent: { enabled: false } };

        const { visible, checkConsent } = useKinetixCookieConsent();
        checkConsent();

        expect(visible.value).toBe(false);
    });

    it('is visible when enabled and no consent cookie is set', () => {
        state.props = { kinetix_cookie_consent: { enabled: true } };

        const { visible, checkConsent } = useKinetixCookieConsent();
        checkConsent();

        expect(visible.value).toBe(true);
    });

    it('accept() writes the configured cookie name and hides the bar', () => {
        state.props = {
            kinetix_cookie_consent: {
                enabled: true,
                cookieName: 'my_consent',
                expiryDays: 30,
            },
        };

        const { visible, checkConsent, accept } = useKinetixCookieConsent();
        checkConsent();
        expect(visible.value).toBe(true);

        accept();

        expect(visible.value).toBe(false);
        expect(document.cookie).toContain('my_consent=accepted');
    });

    it('decline() writes a distinct cookie value and hides the bar', () => {
        state.props = { kinetix_cookie_consent: { enabled: true } };

        const { visible, checkConsent, decline } = useKinetixCookieConsent();
        checkConsent();

        decline();

        expect(visible.value).toBe(false);
        expect(document.cookie).toContain('kinetix_cookie_consent=declined');
    });

    it('stays hidden on a later checkConsent() once a cookie already exists', () => {
        state.props = { kinetix_cookie_consent: { enabled: true } };

        const first = useKinetixCookieConsent();
        first.checkConsent();
        first.accept();

        const second = useKinetixCookieConsent();
        second.checkConsent();

        expect(second.visible.value).toBe(false);
    });

    describe('saved for a domain', () => {
        let writes: string[];

        beforeEach(() => {
            writes = [];
            vi.spyOn(document, 'cookie', 'set').mockImplementation((value) => {
                writes.push(value);
            });
        });

        afterEach(() => {
            vi.restoreAllMocks();
            vi.unstubAllGlobals();
        });

        function onHost(hostname: string, domain: string | null): void {
            vi.stubGlobal('location', { hostname });
            state.props = { kinetix_cookie_consent: { enabled: true, domain } };
        }

        it('writes the choice for the domain a subdomain belongs to', () => {
            onHost('acme.example.com', '.example.com');

            useKinetixCookieConsent().accept();

            // The host-only cookie of an earlier choice goes first, so it is
            // not read before the shared one.
            expect(writes).toHaveLength(2);
            expect(writes[0]).toMatch(
                /^kinetix_cookie_consent=;path=\/;expires=Thu, 01 Jan 1970/,
            );
            expect(writes[0]).not.toContain('domain=');
            expect(writes[1]).toMatch(
                /^kinetix_cookie_consent=accepted;path=\/;max-age=\d+;SameSite=Lax;domain=example\.com$/,
            );
        });

        it('writes it for the domain on the apex itself', () => {
            onHost('example.com', 'example.com');

            useKinetixCookieConsent().decline();

            expect(writes.at(-1)).toContain('declined');
            expect(writes.at(-1)).toContain(';domain=example.com');
        });

        it('keeps the choice on a host outside the domain, which would drop it', () => {
            onHost('localhost', 'example.com');
            useKinetixCookieConsent().accept();

            onHost('notexample.com', 'example.com');
            useKinetixCookieConsent().accept();

            expect(writes).toHaveLength(2);
            writes.forEach((cookie) => expect(cookie).not.toContain('domain='));
        });

        it('keeps the choice on the host when no domain is configured', () => {
            onHost('acme.example.com', null);

            useKinetixCookieConsent().accept();

            expect(writes).toEqual([
                expect.stringMatching(
                    /^kinetix_cookie_consent=accepted;path=\/;max-age=\d+;SameSite=Lax$/,
                ),
            ]);
        });
    });

    it('reads a cookie name with regex characters literally', () => {
        state.props = {
            kinetix_cookie_consent: {
                enabled: true,
                cookieName: 'app.consent',
            },
        };
        document.cookie = 'appXconsent=accepted;path=/';

        const { visible, checkConsent } = useKinetixCookieConsent();
        checkConsent();

        expect(visible.value).toBe(true);
    });

    it('defaults to enabled: false when the shared prop is missing entirely', () => {
        state.props = {};

        const { visible, checkConsent } = useKinetixCookieConsent();
        checkConsent();

        expect(visible.value).toBe(false);
    });
});
