import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { h } from 'vue';
import { createI18n } from 'vue-i18n';

const state = vi.hoisted(() => ({
    props: {} as Record<string, unknown>,
}));

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({ props: state.props }),
}));

import KinetixCookieConsent from '@/components/KinetixCookieConsent.vue';
import { useKinetixCookieConsent } from '@/composables/useKinetixCookieConsent';

const i18n = createI18n({
    legacy: false,
    locale: 'en',
    missingWarn: false,
    fallbackWarn: false,
    messages: {
        en: {
            kinetix: {
                cookie_consent_message:
                    'We use cookies to improve your experience.',
                cookie_consent_policy_link: 'Learn more',
                cookie_consent_accept: 'Accept',
                cookie_consent_decline: 'Decline',
                cookie_consent_preferences: 'Preferences',
                cookie_consent_preferences_title: 'Cookie preferences',
                cookie_consent_always_on: 'Always on',
                cookie_consent_accept_all: 'Accept all',
                cookie_consent_reject_all: 'Reject all',
                cookie_consent_save: 'Save choices',
                cookie_consent_services: 'Services',
                cookie_consent_cookies: 'Cookies',
            },
        },
    },
});

function clearCookies(): void {
    document.cookie.split(';').forEach((c) => {
        const name = c.split('=')[0]?.trim();

        if (name) {
            document.cookie = `${name}=;path=/;expires=Thu, 01 Jan 1970 00:00:00 GMT`;
        }
    });
}

const CATEGORIES = [
    {
        key: 'necessary',
        label: 'Necessary',
        description: 'Sign-in and security.',
        required: true,
        services: [],
        cookies: ['XSRF-TOKEN'],
    },
    {
        key: 'analytics',
        label: 'Analytics',
        description: 'How the app is used.',
        required: false,
        services: ['Google Analytics'],
        cookies: ['_ga', '_gid'],
    },
    {
        key: 'marketing',
        label: 'Marketing',
        description: null,
        required: false,
        services: ['Meta Pixel'],
        cookies: [],
    },
];

const mounted: Array<ReturnType<typeof mount>> = [];

const mountIt = async (
    options: {
        props?: Record<string, unknown>;
        slots?: Record<string, unknown>;
    } = {},
) => {
    const wrapper = mount(KinetixCookieConsent, {
        props: options.props,
        slots: options.slots as never,
        global: { plugins: [i18n] },
        attachTo: document.body,
    });
    mounted.push(wrapper);
    await vi.waitFor(() =>
        expect(wrapper.find('[role="region"]').exists()).toBe(true),
    );

    return wrapper;
};

const button = (label: string): HTMLButtonElement =>
    [...document.body.querySelectorAll('button')].find(
        (candidate) => candidate.textContent?.trim() === label,
    ) as HTMLButtonElement;

describe('KinetixCookieConsent: custom text and categories', () => {
    beforeEach(() => {
        clearCookies();
        state.props = { kinetix_cookie_consent: { enabled: true } };
        useKinetixCookieConsent().checkConsent();
    });

    afterEach(() => {
        mounted.splice(0).forEach((wrapper) => wrapper.unmount());
        document.body.innerHTML = '';
    });

    it("shows the config's message, and a prop wins over it", async () => {
        state.props = {
            kinetix_cookie_consent: {
                enabled: true,
                message: 'We and our partners use cookies.',
            },
        };
        const fromConfig = await mountIt();
        expect(fromConfig.text()).toContain('We and our partners use cookies.');
        fromConfig.unmount();
        mounted.splice(0);

        const fromProp = await mountIt({
            props: {
                message: 'Cookies keep you signed in.',
                acceptLabel: 'OK',
                declineLabel: 'No thanks',
                policyUrl: '/privacy',
                policyLabel: 'Privacy policy',
            },
        });

        expect(fromProp.text()).toContain('Cookies keep you signed in.');
        expect(fromProp.text()).not.toContain('partners');
        expect(fromProp.get('a').attributes('href')).toBe('/privacy');
        expect(fromProp.get('a').text()).toBe('Privacy policy');
        expect(button('OK')).toBeTruthy();
        expect(button('No thanks')).toBeTruthy();
    });

    it('lets the message and the actions be replaced by slots', async () => {
        const wrapper = await mountIt({
            slots: {
                message: ({ policyLabel }: { policyLabel: string }) =>
                    h('p', { class: 'custom' }, `Our own text. ${policyLabel}`),
                actions: ({ accept }: { accept: () => void }) =>
                    h('button', { type: 'button', onClick: accept }, 'Got it'),
            },
        });

        expect(wrapper.get('.custom').text()).toBe('Our own text. Learn more');
        expect(button('Accept')).toBeUndefined();

        button('Got it').click();
        await flushPromises();

        expect(document.cookie).toContain('kinetix_cookie_consent=accepted');
    });

    it("puts the app's attributes on the bar", async () => {
        const wrapper = await mountIt({
            props: { class: 'app-bar', 'data-testid': 'consent' },
        });

        const bar = wrapper.get('[role="region"]');
        expect(bar.classes()).toContain('app-bar');
        expect(bar.attributes('data-testid')).toBe('consent');
    });

    it('offers Preferences only when categories are configured', async () => {
        const plain = await mountIt();
        expect(button('Preferences')).toBeUndefined();
        plain.unmount();
        mounted.splice(0);

        state.props = {
            kinetix_cookie_consent: { enabled: true, categories: CATEGORIES },
        };
        await mountIt();
        expect(button('Preferences')).toBeTruthy();
    });

    it('saves the categories switched on, with the required ones locked on', async () => {
        state.props = {
            kinetix_cookie_consent: { enabled: true, categories: CATEGORIES },
        };
        const announced = vi.fn();
        window.addEventListener('kinetix:cookie-consent', announced);
        await mountIt();

        button('Preferences').click();
        // Loaded on demand: a busy machine takes over the default second.
        await vi.waitFor(() => expect(button('Save choices')).toBeTruthy(), {
            timeout: 8000,
        });

        const dialog = document.body.querySelector('[role="dialog"]')!;
        expect(dialog.textContent).toContain('Always on');
        expect(dialog.textContent).toContain('Google Analytics');
        expect(dialog.textContent).toContain('_ga, _gid');

        const switches = [
            ...dialog.querySelectorAll<HTMLButtonElement>('[role="switch"]'),
        ];
        expect(switches.map((s) => s.getAttribute('aria-checked'))).toEqual([
            'true',
            'false',
            'false',
        ]);
        expect(switches[0].disabled).toBe(true);
        // Each switch is named by its label.
        const label = dialog.querySelector(`label[for="${switches[1].id}"]`);
        expect(label?.textContent?.trim()).toBe('Analytics');

        switches[1].click();
        await flushPromises();
        button('Save choices').click();
        await flushPromises();

        expect(document.cookie).toContain(
            'kinetix_cookie_consent=custom:analytics',
        );
        expect(announced).toHaveBeenCalledTimes(1);
        expect((announced.mock.calls[0][0] as CustomEvent).detail).toEqual({
            status: 'custom',
            allowed: ['necessary', 'analytics'],
        });

        const consent = useKinetixCookieConsent();
        expect(consent.allows('analytics')).toBe(true);
        expect(consent.allows('marketing')).toBe(false);
        expect(consent.visible.value).toBe(false);

        window.removeEventListener('kinetix:cookie-consent', announced);
    });

    it('reopens on the saved choice from a "Cookie settings" link', async () => {
        document.cookie = 'kinetix_cookie_consent=custom:marketing;path=/';
        state.props = {
            kinetix_cookie_consent: { enabled: true, categories: CATEGORIES },
        };
        const consent = useKinetixCookieConsent();
        consent.checkConsent();
        const wrapper = mount(KinetixCookieConsent, {
            global: { plugins: [i18n] },
            attachTo: document.body,
        });
        mounted.push(wrapper);

        consent.openPreferences();
        // Loaded on demand: a busy machine takes over the default second.
        await vi.waitFor(() => expect(button('Save choices')).toBeTruthy(), {
            timeout: 8000,
        });

        const switches = [
            ...document.body.querySelectorAll('[role="switch"]'),
        ].map((s) => s.getAttribute('aria-checked'));
        expect(switches).toEqual(['true', 'false', 'true']);

        button('Reject all').click();
        await flushPromises();

        expect(document.cookie).toContain('kinetix_cookie_consent=declined');
        expect(consent.allows('necessary')).toBe(true);
        expect(consent.allows('marketing')).toBe(false);
    });
});
