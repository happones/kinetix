import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import KinetixFieldHelp from '@/components/KinetixFieldHelp.vue';
import KinetixFormSchema from '@/components/KinetixFormSchema.vue';

vi.mock('vue-i18n', () => ({
    useI18n: () => ({
        t: (key: string, named?: Record<string, string>) =>
            named?.label ? `${key}:${named.label}` : key,
        locale: { value: 'en' },
    }),
}));
vi.mock('@inertiajs/vue3', () => ({ usePage: () => ({ props: {} }) }));

const panel = () =>
    document.querySelector<HTMLElement>('[role="dialog"][data-state="open"]');

const pointer = async (
    element: Element,
    type: string,
    pointerType = 'mouse',
) => {
    element.dispatchEvent(
        Object.assign(new Event(type), { pointerType }) as Event,
    );
    await vi.advanceTimersByTimeAsync(250);
    await flushPromises();
};

const help = (props: Record<string, unknown> = {}, slots = {}) =>
    mount(KinetixFieldHelp, {
        attachTo: document.body,
        props: { label: 'Auto-renew', ...props },
        slots,
    });

beforeEach(() => vi.useFakeTimers());
afterEach(() => {
    vi.useRealTimers();
    document.body.innerHTML = '';
});

describe('KinetixFieldHelp', () => {
    it('opens with the mouse, and closes when it leaves', async () => {
        const wrapper = help({ html: '<p>Detail</p>' });
        const button = wrapper.get('button').element;

        await pointer(button, 'pointerenter');
        expect(panel()?.innerHTML).toContain('<p>Detail</p>');

        await pointer(button, 'pointerleave');
        expect(panel()).toBeNull();
        wrapper.unmount();
    });

    it('stays while the mouse is over the panel', async () => {
        const wrapper = help({ html: '<p>Detail</p>' });
        const button = wrapper.get('button').element;

        await pointer(button, 'pointerenter');
        button.dispatchEvent(
            Object.assign(new Event('pointerleave'), { pointerType: 'mouse' }),
        );
        await pointer(panel()!, 'pointerenter');
        expect(panel()).not.toBeNull();
        wrapper.unmount();
    });

    it('a click keeps open what the mouse had opened, and the next one closes it', async () => {
        const wrapper = help({ html: '<p>Detail</p>' });
        const button = wrapper.get('button');

        await pointer(button.element, 'pointerenter');
        await button.trigger('click');
        await pointer(button.element, 'pointerleave');
        expect(panel()).not.toBeNull();

        await button.trigger('click');
        expect(panel()).toBeNull();
        wrapper.unmount();
    });

    it('Tab past its last link goes back to the icon', async () => {
        const wrapper = help({ html: '<p>Detail</p>', url: '/help' });
        const button = wrapper.get('button');
        await button.trigger('click');
        const link = panel()!.querySelector('a')!;
        link.focus();
        link.dispatchEvent(
            new KeyboardEvent('keydown', { key: 'Tab', bubbles: true }),
        );
        await flushPromises();
        expect(document.activeElement).toBe(button.element);
        expect(panel()).toBeNull();
        wrapper.unmount();
    });

    it('ignores a finger passing, and opens on the tap', async () => {
        const wrapper = help({ html: '<p>Detail</p>' });
        const button = wrapper.get('button');

        await pointer(button.element, 'pointerenter', 'touch');
        expect(panel()).toBeNull();
        await button.trigger('click');
        expect(panel()).not.toBeNull();
        wrapper.unmount();
    });

    it('opens only on click with hover off', async () => {
        const wrapper = help({ html: '<p>Detail</p>', hover: false });

        await pointer(wrapper.get('button').element, 'pointerenter');
        expect(panel()).toBeNull();
        wrapper.unmount();
    });

    it('marks the state it is in, or none when nobody says', async () => {
        const wrapper = help({ on: 'Renews', off: 'Ends', value: true });
        await wrapper.get('button').trigger('click');

        const now = () =>
            [...document.querySelectorAll('[data-state-now]')].map((e) =>
                e.querySelector('dd')?.textContent?.trim(),
            );

        expect(now()).toEqual(['Renews']);
        await wrapper.setProps({ value: false });
        expect(now()).toEqual(['Ends']);
        await wrapper.setProps({ value: undefined });
        expect(now()).toEqual([]);
        wrapper.unmount();
    });

    it('opens every link in a new tab', async () => {
        const wrapper = help({
            html: '<a href="/pricing">Pricing</a>',
            url: '/help/renewals',
        });
        await wrapper.get('button').trigger('click');

        const link = document.querySelector<HTMLElement>('a[href="/pricing"]')!;
        document.addEventListener('click', (e) => e.preventDefault(), {
            once: true,
        });
        link.click();
        expect(link.getAttribute('target')).toBe('_blank');
        expect(
            document
                .querySelector('a[href="/help/renewals"]')
                ?.getAttribute('target'),
        ).toBe('_blank');
        wrapper.unmount();
    });

    it('takes the detail from the slot', async () => {
        const wrapper = help({}, { default: '<b>Own text</b>' });
        await wrapper.get('button').trigger('click');
        expect(panel()?.textContent).toContain('Own text');
        wrapper.unmount();
    });
});

describe('help in a form', () => {
    const form = (comp: Record<string, unknown>, value: unknown = true) =>
        mount(KinetixFormSchema, {
            attachTo: document.body,
            props: {
                schema: [{ type: 'toggle', name: 'renew', ...comp }],
                values: { renew: value },
                errors: {},
            },
        });

    it('sits beside the label, not inside it', () => {
        const wrapper = form({ label: 'Renew', help: { html: '<p>D</p>' } });
        const button = wrapper.get('[data-slot="field-help"]');

        expect(button.attributes('aria-label')).toBe(
            'kinetix.field_help_about:Renew',
        );
        expect(button.element.closest('label')).toBeNull();
        wrapper.unmount();
    });

    it('marks the state the toggle has now', async () => {
        const wrapper = form({ help: { on: 'Renews', off: 'Ends' } }, false);
        await wrapper.get('[data-slot="field-help"]').trigger('click');
        expect(
            document.querySelector('[data-state-now] dd')?.textContent?.trim(),
        ).toBe('Ends');
        wrapper.unmount();
    });

    it('shows no icon without help', () => {
        const wrapper = form({ label: 'Renew', help: null });
        expect(wrapper.find('[data-slot="field-help"]').exists()).toBe(false);
        wrapper.unmount();
    });
});
