import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import KinetixNoTeam from '@/components/KinetixNoTeam.vue';
import { i18n } from './i18n';

const { page, router } = vi.hoisted(() => ({
    page: { props: {} as Record<string, unknown> },
    router: { post: vi.fn() },
}));

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => page,
    router,
}));

const mountWith = (props: Record<string, unknown> = {}) =>
    mount(KinetixNoTeam, { props, global: { plugins: [i18n] } });

describe('KinetixNoTeam', () => {
    beforeEach(() => {
        page.props = {};
        router.post.mockClear();
    });

    it('says which account has no team and asks for an invitation', () => {
        const wrapper = mountWith({ account: 'jane@example.com' });

        expect(wrapper.find('h1').text()).toBe(
            "You're not part of any team yet",
        );
        expect(wrapper.text()).toContain('jane@example.com');
        expect(wrapper.find('[data-test="no-team-invitations"]').exists()).toBe(
            false,
        );
    });

    it('lists pending invitations with a link to each', () => {
        const wrapper = mountWith({
            invitations: [
                { id: 1, team: 'Acme', role: 'editor', url: '/invite/1' },
                { id: 2, team: null, role: 'viewer', url: '/invite/2' },
            ],
        });

        const links = wrapper.findAll('[data-test="no-team-open-invitation"]');

        expect(links).toHaveLength(2);
        expect(links[0].attributes('href')).toBe('/invite/1');
        expect(wrapper.text()).toContain('Acme');
        expect(wrapper.text()).toContain('As editor');
    });

    it('offers to create a team only with a create URL', () => {
        expect(mountWith().find('[data-test="no-team-create"]').exists()).toBe(
            false,
        );

        const wrapper = mountWith({ createUrl: '/teams/create' });

        expect(
            wrapper.find('[data-test="no-team-create"]').attributes('href'),
        ).toBe('/teams/create');
    });

    it('signs out through the logout URL', async () => {
        const wrapper = mountWith({ logoutUrl: '/logout' });

        await wrapper.find('[data-test="no-team-sign-out"]').trigger('click');

        expect(router.post).toHaveBeenCalledWith('/logout');
    });

    it('reads the page props when the page passes none', () => {
        page.props = {
            account: 'page@example.com',
            invitations: [
                { id: 3, team: 'Globex', role: 'admin', url: '/i/3' },
            ],
            createUrl: '/teams/new',
            logoutUrl: '/logout',
        };

        const wrapper = mountWith();

        expect(wrapper.text()).toContain('page@example.com');
        expect(wrapper.text()).toContain('Globex');
        expect(wrapper.find('[data-test="no-team-create"]').exists()).toBe(
            true,
        );
        expect(wrapper.find('[data-test="no-team-sign-out"]').exists()).toBe(
            true,
        );
    });

    it('renders an app action in the actions slot', () => {
        const wrapper = mount(KinetixNoTeam, {
            slots: { actions: '<a href="/support" data-test="app">Help</a>' },
            global: { plugins: [i18n] },
        });

        expect(wrapper.find('[data-test="app"]').exists()).toBe(true);
    });
});
