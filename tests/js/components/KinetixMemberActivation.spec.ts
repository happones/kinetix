import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import KinetixMemberActivation from '@/components/KinetixMemberActivation.vue';
import { i18n } from './i18n';

const { page, posted, router } = vi.hoisted(() => ({
    page: { props: {} as Record<string, unknown> },
    posted: [] as string[],
    router: { post: vi.fn(), visit: vi.fn() },
}));

vi.mock('@inertiajs/vue3', async () => {
    const { reactive } = await import('vue');

    return {
        useForm: (data: Record<string, unknown>) =>
            reactive({
                ...data,
                errors: {},
                processing: false,
                post: (url: string) => posted.push(url),
            }),
        usePage: () => page,
        router,
    };
});

const mountWith = (props: Record<string, unknown>) =>
    mount(KinetixMemberActivation, {
        props: { action: '/members/activate/1', ...props },
        global: { plugins: [i18n] },
    });

describe('KinetixMemberActivation', () => {
    it('says which business is inviting the person', () => {
        const wrapper = mountWith({
            identifier: 'jane@example.com',
            team: 'Acme Coffee',
        });

        expect(wrapper.text()).toContain(
            'You were invited to join Acme Coffee.',
        );
        expect(wrapper.text()).toContain('jane@example.com');
    });

    it('leaves the line out when there is no team', () => {
        const wrapper = mountWith({ identifier: 'jane@example.com' });

        expect(wrapper.text()).not.toContain('You were invited');
    });

    it('starts the name field with the name typed at invitation', () => {
        const wrapper = mountWith({
            identifier: 'jane@example.com',
            name: 'Jane Doe',
        });

        const input = wrapper.find('#activation-name')
            .element as HTMLInputElement;

        expect(input.value).toBe('Jane Doe');
    });

    it("starts with the invitation's name, never the app's shared one", () => {
        // A page published before `memberName` still forwards `name`, which
        // is now the app's.
        const typed = (memberName: string | null) => {
            page.props = { name: 'My App', memberName };
            const wrapper = mountWith({
                identifier: 'jane@example.com',
                name: 'My App',
            });
            page.props = {};

            return (
                wrapper.find('#activation-name').element as HTMLInputElement
            ).value;
        };

        expect(typed('Jane Doe')).toBe('Jane Doe');
        expect(typed(null)).toBe('');
        expect(
            (
                mountWith({ memberName: 'Ada' }).find('#activation-name')
                    .element as HTMLInputElement
            ).value,
        ).toBe('Ada');
    });

    it('leaves the name empty when the invitation had none', () => {
        const wrapper = mountWith({ identifier: 'jane@example.com' });

        const input = wrapper.find('#activation-name')
            .element as HTMLInputElement;

        expect(input.value).toBe('');
    });

    describe('someone who already has an account', () => {
        it('asks them to sign in instead of setting a password', () => {
            const wrapper = mountWith({
                identifier: 'jane@example.com',
                existingAccount: true,
                loginUrl: '/login',
            });

            expect(wrapper.find('#activation-password').exists()).toBe(false);
            expect(
                wrapper
                    .get('[data-test="activation-sign-in"]')
                    .attributes('href'),
            ).toBe('/login');
        });

        it('accepts with one click once signed in as that account', async () => {
            posted.length = 0;
            const wrapper = mountWith({
                identifier: 'jane@example.com',
                existingAccount: true,
                signedIn: true,
            });

            await wrapper
                .get('[data-test="activation-accept"]')
                .trigger('click');

            expect(posted).toEqual(['/members/activate/1']);
        });

        it('says who is signed in instead and offers to sign out', async () => {
            const wrapper = mountWith({
                identifier: 'jane@example.com',
                existingAccount: true,
                signedInAs: 'other@example.com',
                logoutUrl: '/logout',
            });

            expect(wrapper.text()).toContain('other@example.com');

            await wrapper
                .get('[data-test="activation-sign-out"]')
                .trigger('click');

            expect(router.post).toHaveBeenCalledWith(
                '/logout',
                {},
                expect.objectContaining({ onSuccess: expect.any(Function) }),
            );
        });

        it('reads the state from the page when the page does not pass it', () => {
            page.props = { existingAccount: true, loginUrl: '/login' };

            const wrapper = mountWith({ identifier: 'jane@example.com' });

            expect(
                wrapper.find('[data-test="activation-sign-in"]').exists(),
            ).toBe(true);

            page.props = {};
        });
    });
});
