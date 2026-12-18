import { mount } from '@vue/test-utils';
import { Bell } from '@lucide/vue';
import { defineComponent, h } from 'vue';
import { beforeEach, describe, expect, it, vi } from 'vitest';

const page = { url: '/acme/settings/users', props: {} };

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => page,
    Link: defineComponent({
        props: { href: { type: String, required: true } },
        setup(props, { slots }) {
            return () => h('a', { href: props.href }, slots.default?.());
        },
    }),
}));

import KinetixSectionNav from '@/components/KinetixSectionNav.vue';
import KinetixSettingsLayout from '@/components/KinetixSettingsLayout.vue';
import type { KinetixSectionNavItem } from '@/types/kinetix';
import { i18n } from './i18n';

const items: KinetixSectionNavItem[] = [
    { title: 'Business', href: '/acme/settings', icon: 'settings' },
    { title: 'Users', href: { url: '/acme/settings/users' }, icon: 'users' },
    {
        title: 'Alerts',
        href: 'https://app.test/acme/settings/alerts',
        icon: Bell,
    },
];

const nav = (props: Record<string, unknown> = {}) =>
    mount(KinetixSectionNav, {
        props: { items, ...props },
        global: { plugins: [i18n] },
    });

const current = (w: ReturnType<typeof nav>) =>
    w.findAll('a[aria-current="page"]').map((a) => a.text());

beforeEach(() => {
    page.url = '/acme/settings/users';
});

describe('KinetixSectionNav', () => {
    it('marks the section of the current URL, route objects included', () => {
        const w = nav();

        expect(current(w)).toEqual(['Users']);
        expect(w.findAll('a').map((a) => a.attributes('href'))).toEqual([
            '/acme/settings',
            '/acme/settings/users',
            'https://app.test/acme/settings/alerts',
        ]);
    });

    it('compares paths, not the query, the hash or an end slash', () => {
        page.url = '/acme/settings/alerts/?tab=mail#top';

        expect(current(nav())).toEqual(['Alerts']);
    });

    it('marks a parent section on the pages below it with match="prefix" only', () => {
        page.url = '/acme/settings/users/42/edit';

        expect(current(nav())).toEqual([]);
        expect(current(nav({ match: 'prefix' }))).toEqual(['Users']);

        // No closer section: the parent one is current.
        page.url = '/acme/settings/billing';
        expect(current(nav({ match: 'prefix' }))).toEqual(['Business']);
    });

    it('lets an item decide for itself', () => {
        const w = nav({
            items: [
                { ...items[0], active: true },
                { ...items[1], active: false },
            ],
        });

        expect(current(w)).toEqual(['Business']);
    });

    it('draws a registered icon by name and a component as given', () => {
        expect(nav().findAll('a svg')).toHaveLength(3);
    });

    it('names the menu, with a translated default', () => {
        expect(nav().find('nav').attributes('aria-label')).toBe('Sections');
        expect(
            nav({ label: 'Configuration' })
                .find('nav')
                .attributes('aria-label'),
        ).toBe('Configuration');
    });

    it('draws tabs as a tab strip with the current one active', () => {
        const w = nav({ variant: 'tabs' });
        const links = w.findAll('a');

        expect(w.find('nav').attributes('data-variant')).toBe('tabs');
        expect(links.map((a) => a.attributes('data-state'))).toEqual([
            'inactive',
            'active',
            'inactive',
        ]);
    });
});

describe('KinetixSettingsLayout', () => {
    const layout = (props: Record<string, unknown> = {}) =>
        mount(KinetixSettingsLayout, {
            props: {
                title: 'Configuration',
                description: 'Your business, its people and its alerts.',
                items,
                ...props,
            },
            slots: {
                default: () => h('p', { id: 'content' }, 'Users table'),
                actions: () => h('button', { type: 'button' }, 'Invite'),
            },
            global: { plugins: [i18n] },
        });

    it('puts the heading, the menu beside the content and the actions', () => {
        const w = layout();

        expect(w.find('h1').text()).toBe('Configuration');
        expect(w.text()).toContain('Your business, its people and its alerts.');
        expect(w.find('aside nav').exists()).toBe(true);
        expect(w.find('section #content').exists()).toBe(true);
        expect(w.find('button').text()).toBe('Invite');
    });

    it('puts the menu above the content as tabs', () => {
        const w = layout({ variant: 'tabs', label: 'Configuration sections' });

        expect(w.find('aside').exists()).toBe(false);
        expect(w.find('nav').attributes('data-variant')).toBe('tabs');
        expect(w.find('nav').attributes('aria-label')).toBe(
            'Configuration sections',
        );
        expect(w.find('section #content').exists()).toBe(true);
    });
});
