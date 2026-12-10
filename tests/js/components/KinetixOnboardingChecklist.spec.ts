import { flushPromises, mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { createI18n } from 'vue-i18n';

const fetchMock = vi.fn();
const pageProps: Record<string, unknown> = {};

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({ props: pageProps }),
}));

vi.mock('@/composables/useKinetixHttp', () => ({
    kinetixFetch: (...args: unknown[]) => fetchMock(...args),
    kinetixRoutePrefix: () => '_kinetix',
}));

import KinetixOnboardingChecklist from '@/components/KinetixOnboardingChecklist.vue';
import type { KinetixOnboarding } from '@/types/kinetix';

const i18n = createI18n({
    legacy: false,
    locale: 'en',
    missingWarn: false,
    fallbackWarn: false,
    messages: {
        en: {
            kinetix: {
                onboarding_title: 'Getting started',
                onboarding_progress: '{completed} of {total} complete',
                onboarding_progress_short: '{completed} of {total}',
                onboarding_dismiss: 'Dismiss',
                onboarding_mark_done: 'Mark as done',
                onboarding_mark_done_step: 'Mark {step} as done',
                onboarding_go: 'Go',
                onboarding_status_completed: 'Completed',
                onboarding_status_pending: 'Not completed',
                onboarding_minimize: 'Minimize',
                onboarding_expand: 'Show steps',
                onboarding_completed_count: 'Completed ({count})',
                onboarding_next: 'Next up',
                onboarding_all_done: "You're all set",
                onboarding_all_done_hint: 'Every step is complete.',
            },
        },
    },
});

const state = (overrides: Partial<KinetixOnboarding> = {}): KinetixOnboarding =>
    ({
        steps: [
            {
                key: 'verify-email',
                title: 'Verify your email',
                description: 'Confirm your address.',
                ctaLabel: 'Resend',
                ctaHref: '/email/verify',
                icon: 'mail',
                completed: true,
                manual: false,
            },
            {
                key: 'invite',
                title: 'Invite a teammate',
                description: null,
                ctaLabel: 'Invite',
                ctaHref: '/team/members',
                icon: 'user',
                completed: false,
                manual: false,
            },
            {
                key: 'read-docs',
                title: 'Read the quickstart',
                description: null,
                ctaLabel: null,
                ctaHref: null,
                icon: null,
                completed: false,
                manual: true,
            },
        ],
        completedCount: 1,
        total: 3,
        complete: false,
        dismissed: false,
        ...overrides,
    }) as KinetixOnboarding;

async function mountChecklist(props: Record<string, unknown> = {}) {
    const wrapper = mount(KinetixOnboardingChecklist, {
        props,
        global: { plugins: [i18n] },
    });

    await flushPromises();

    return wrapper;
}

describe('KinetixOnboardingChecklist', () => {
    beforeEach(() => {
        fetchMock.mockReset();
        fetchMock.mockResolvedValue(state());
        pageProps.kinetix_onboarding = undefined;
    });

    it('renders from the page payload without a request', async () => {
        pageProps.kinetix_onboarding = state();

        const wrapper = await mountChecklist({ variant: 'sidebar' });

        expect(fetchMock).not.toHaveBeenCalled();
        expect(wrapper.text()).toContain('Invite a teammate');
    });

    it('renders the card variant by default', async () => {
        const wrapper = await mountChecklist();

        expect(wrapper.find('h2').text()).toBe('Getting started');
        expect(wrapper.text()).toContain('1 of 3 complete');
        expect(wrapper.find('[data-test="onboarding-card"]').exists()).toBe(
            true,
        );
    });

    describe('card variant', () => {
        beforeEach(() => {
            window.localStorage.clear();
            pageProps.auth = { user: { id: 7 } };
            pageProps.kinetix_config = { team: 'acme' };
        });

        const toggles = (wrapper: Awaited<ReturnType<typeof mountChecklist>>) =>
            wrapper.findAll('ol button[aria-expanded]');

        it('lists every pending step but opens only the next one', async () => {
            const wrapper = await mountChecklist();

            expect(toggles(wrapper).map((b) => b.text())).toEqual([
                expect.stringContaining('Invite a teammate'),
                expect.stringContaining('Read the quickstart'),
            ]);
            expect(
                toggles(wrapper).map((b) => b.attributes('aria-expanded')),
            ).toEqual(['true', 'false']);
            expect(wrapper.find('a[href="/team/members"]').exists()).toBe(true);
            expect(wrapper.text()).not.toContain('Mark as done');
        });

        it('opens another step and closes the one before', async () => {
            const wrapper = await mountChecklist();

            await toggles(wrapper)[1]!.trigger('click');

            expect(
                toggles(wrapper).map((b) => b.attributes('aria-expanded')),
            ).toEqual(['false', 'true']);
            expect(wrapper.find('a[href="/team/members"]').exists()).toBe(
                false,
            );

            fetchMock.mockResolvedValue(
                state({
                    completedCount: 2,
                    steps: state().steps.map((s) =>
                        s.key === 'read-docs' ? { ...s, completed: true } : s,
                    ),
                }),
            );
            const markDone = wrapper
                .findAll('button')
                .find((b) => b.text() === 'Mark as done')!;
            await markDone.trigger('click');
            await flushPromises();

            expect(fetchMock).toHaveBeenLastCalledWith(
                '/_kinetix/onboarding/complete',
                { method: 'POST', body: { step: 'read-docs' } },
            );
            // The next pending step opens again.
            expect(
                toggles(wrapper).map((b) => b.attributes('aria-expanded')),
            ).toEqual(['true']);
        });

        it('folds the completed steps and shows them on request', async () => {
            const wrapper = await mountChecklist();
            const toggle = wrapper.find('[data-test="onboarding-done-toggle"]');

            expect(toggle.text()).toContain('Completed (1)');
            expect(toggle.attributes('aria-expanded')).toBe('false');
            expect(wrapper.text()).not.toContain('Verify your email');

            await toggle.trigger('click');

            expect(toggle.attributes('aria-expanded')).toBe('true');
            expect(wrapper.text()).toContain('Verify your email');
        });

        it('shows no completed group while nothing is done', async () => {
            fetchMock.mockResolvedValue(
                state({
                    completedCount: 0,
                    steps: state().steps.map((s) => ({
                        ...s,
                        completed: false,
                    })),
                }),
            );
            const wrapper = await mountChecklist();

            expect(wrapper.find('[data-test="onboarding-done"]').exists()).toBe(
                false,
            );
            expect(toggles(wrapper)).toHaveLength(3);
        });

        it('minimizes to the next step and remembers it for this user and team', async () => {
            const wrapper = await mountChecklist();
            const minimize = wrapper.find('[data-test="onboarding-minimize"]');

            expect(minimize.attributes('aria-label')).toBe('Minimize');
            await minimize.trigger('click');

            const folded = wrapper.find('[data-test="onboarding-minimized"]');
            expect(folded.text()).toContain('Next up');
            expect(folded.text()).toContain('Invite a teammate');
            expect(wrapper.find('ol').exists()).toBe(false);
            expect(
                window.localStorage.getItem(
                    'kinetix.onboarding.minimized:7:acme',
                ),
            ).toBe('1');

            // Another mount for the same user and team starts folded…
            const again = await mountChecklist();
            expect(
                again.find('[data-test="onboarding-minimized"]').exists(),
            ).toBe(true);

            // …another team does not.
            pageProps.kinetix_config = { team: 'globex' };
            const other = await mountChecklist();
            expect(other.find('ol').exists()).toBe(true);
        });

        it('says all set once complete when asked to stay', async () => {
            fetchMock.mockResolvedValue(
                state({
                    complete: true,
                    completedCount: 3,
                    steps: state().steps.map((s) => ({
                        ...s,
                        completed: true,
                    })),
                }),
            );
            const wrapper = await mountChecklist({ hideWhenComplete: false });

            expect(wrapper.find('h2').text()).toBe("You're all set");
            expect(wrapper.find('ol').exists()).toBe(false);
            expect(wrapper.text()).toContain('Completed (3)');
        });

        it('folds a finished checklist to its header when minimized', async () => {
            window.localStorage.setItem(
                'kinetix.onboarding.minimized:7:acme',
                '1',
            );
            fetchMock.mockResolvedValue(
                state({
                    complete: true,
                    completedCount: 3,
                    steps: state().steps.map((s) => ({
                        ...s,
                        completed: true,
                    })),
                }),
            );
            const wrapper = await mountChecklist({ hideWhenComplete: false });

            expect(wrapper.find('h2').text()).toBe("You're all set");
            expect(
                wrapper.find('[data-test="onboarding-minimized"]').exists(),
            ).toBe(false);
            expect(wrapper.find('[data-test="onboarding-done"]').exists()).toBe(
                false,
            );
            expect(
                wrapper
                    .find('[data-test="onboarding-minimize"]')
                    .attributes('aria-controls'),
            ).toBeUndefined();
        });

        it('builds valid ids whatever a step key holds', async () => {
            fetchMock.mockResolvedValue(
                state({
                    steps: state().steps.map((s) =>
                        s.key === 'invite'
                            ? { ...s, key: 'invite a "mate"' }
                            : s,
                    ),
                }),
            );
            const wrapper = await mountChecklist();
            const toggle = wrapper.find('ol button[aria-expanded="true"]');
            const panel = wrapper.find(
                `[id="${toggle.attributes('aria-controls')}"]`,
            );

            expect(toggle.attributes('aria-controls')).toMatch(/^[^\s"]+$/);
            expect(panel.attributes('aria-labelledby')).toBe(
                toggle.attributes('id'),
            );
        });

        it('tints the card unless asked for the plain look', async () => {
            const card = (w: Awaited<ReturnType<typeof mountChecklist>>) =>
                w.find('[data-test="onboarding-card"]');

            const colorful = await mountChecklist();
            expect(card(colorful).attributes('style')).toContain(
                '--kinetix-onboarding-accent:',
            );
            expect(colorful.html()).toContain('bg-linear-to-br');

            const plain = await mountChecklist({ appearance: 'plain' });
            expect(card(plain).attributes('style')).toBeUndefined();
            expect(plain.html()).not.toContain('bg-linear-to-br');
            expect(plain.find('ol').exists()).toBe(true);
        });

        it('takes a named accent, and blue when the theme has no hue', async () => {
            const card = (w: Awaited<ReturnType<typeof mountChecklist>>) =>
                w.find('[data-test="onboarding-card"]').attributes('style');

            // happy-dom measures no theme color: auto falls back to blue.
            expect(card(await mountChecklist())).toContain(
                'oklch(0.5 0.2 258)',
            );
            expect(card(await mountChecklist({ accent: 'emerald' }))).toContain(
                'oklch(0.5 0.12 162)',
            );
            expect(card(await mountChecklist({ accent: 'primary' }))).toContain(
                'var(--primary)',
            );
        });
    });

    it('names the progress bar and spells its value out for screen readers', async () => {
        const wrapper = await mountChecklist();
        const bar = wrapper.find('[role="progressbar"]');

        expect(bar.attributes('aria-label')).toBe('Getting started');
        expect(bar.attributes('aria-valuenow')).toBe('33');
        expect(bar.attributes('aria-valuetext')).toBe('1 of 3 complete');
    });

    it('stays hidden while the checklist is dismissed', async () => {
        fetchMock.mockResolvedValue(state({ dismissed: true }));

        const wrapper = await mountChecklist();

        expect(wrapper.find('section').exists()).toBe(false);
    });

    it('hides itself once complete unless asked to stay', async () => {
        fetchMock.mockResolvedValue(state({ complete: true }));

        expect((await mountChecklist()).find('section').exists()).toBe(false);
        expect(
            (await mountChecklist({ hideWhenComplete: false }))
                .find('section')
                .exists(),
        ).toBe(true);
    });

    describe('sidebar variant', () => {
        const sidebar = () => mountChecklist({ variant: 'sidebar' });

        it('renders the terse counter instead of the sentence', async () => {
            const wrapper = await sidebar();

            expect(wrapper.text()).toContain('1 of 3');
            expect(wrapper.text()).not.toContain('1 of 3 complete');
        });

        it('folds away when the shadcn sidebar collapses to icons', async () => {
            const wrapper = await sidebar();

            expect(wrapper.find('section').classes()).toContain(
                'group-data-[collapsible=icon]:hidden',
            );
        });

        it('drops the step descriptions the card variant shows', async () => {
            expect((await sidebar()).text()).not.toContain(
                'Confirm your address.',
            );
        });

        it('gives the dismiss control an accessible name', async () => {
            const wrapper = await sidebar();

            expect(wrapper.find('button[aria-label="Dismiss"]').exists()).toBe(
                true,
            );
        });

        it('ticks a manual step off from its leading circle', async () => {
            const wrapper = await sidebar();
            const tick = wrapper.find(
                'button[aria-label="Mark Read the quickstart as done"]',
            );

            expect(tick.exists()).toBe(true);

            await tick.trigger('click');

            expect(fetchMock).toHaveBeenLastCalledWith(
                '/_kinetix/onboarding/complete',
                { method: 'POST', body: { step: 'read-docs' } },
            );
        });

        it('stretches the CTA across the row for pending steps only', async () => {
            const wrapper = await sidebar();
            const links = wrapper.findAll('a');

            expect(links).toHaveLength(1);
            expect(links[0].attributes('href')).toBe('/team/members');
            expect(links[0].classes()).toContain('after:inset-0');
        });

        it('spells completion out instead of leaning on the strike-through', async () => {
            const rows = (await sidebar()).findAll('li');

            expect(rows[0].find('.sr-only').text()).toBe('Completed');
            expect(rows[0].text()).toContain('Verify your email');
            expect(rows[1].find('.sr-only').text()).toBe('Not completed');
        });
    });
});
