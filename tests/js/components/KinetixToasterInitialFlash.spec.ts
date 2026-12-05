import { mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { reactive } from 'vue';

/**
 * The REAL vue-sonner, unlike KinetixToasterFlash.spec: its `<Toaster>`
 * subscribes to the toast state in its own setup, after its parent's, and a
 * toast published before that is never replayed. The toasts a full page load
 * arrives with (the return from an OAuth provider, any redirect after a form
 * post that isn't an Inertia visit) must still reach the screen.
 */
const page = reactive<{
    props: Record<string, unknown>;
    flash?: Record<string, unknown>;
}>({ props: {} });

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => page,
    router: { on: () => () => {} },
}));

import KinetixToaster from '@/components/KinetixToaster.vue';

const toastTexts = (): string[] =>
    Array.from(document.body.querySelectorAll('[data-sonner-toast]')).map(
        (el) => el.textContent?.trim() ?? '',
    );

const settle = async (): Promise<void> => {
    // vue-sonner adds a toast on nextTick and animates it in a frame later.
    for (let i = 0; i < 3; i++) {
        await new Promise((resolve) => setTimeout(resolve, 20));
    }
};

describe('KinetixToaster — toasts a full page load arrives with', () => {
    afterEach(() => {
        page.props = {};
        page.flash = undefined;
        document.body.innerHTML = '';
    });

    it('shows a toast from the Inertia flash channel', async () => {
        page.flash = {
            kinetix: {
                toasts: [
                    {
                        id: 'initial-flash-1',
                        type: 'error',
                        message:
                            'Could not connect that account. Please try again.',
                        description: null,
                        duration: null,
                    },
                ],
            },
        };

        const wrapper = mount(KinetixToaster, { attachTo: document.body });
        await settle();

        expect(toastTexts()).toEqual([
            expect.stringContaining(
                'Could not connect that account. Please try again.',
            ),
        ]);
        wrapper.unmount();
    });

    it('shows a toast from the kinetix_toast page prop', async () => {
        page.props.kinetix_toast = {
            id: 'initial-prop-1',
            type: 'success',
            message: 'Record deleted successfully.',
        };

        const wrapper = mount(KinetixToaster, { attachTo: document.body });
        await settle();

        expect(toastTexts()).toEqual([
            expect.stringContaining('Record deleted successfully.'),
        ]);
        wrapper.unmount();
    });
});
