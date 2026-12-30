import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';

import KinetixChoiceCards from '@/components/KinetixChoiceCards.vue';

const options = { store: 'Store', solo: 'Solo' };
const details = [
    { value: 'store', icon: 'store', description: 'You sell products' },
];

const mountCards = (props: Record<string, unknown> = {}, slots = {}) =>
    mount(KinetixChoiceCards, {
        props: { options, details, label: 'Kind', ...props },
        slots,
        attachTo: document.body,
    });

describe('KinetixChoiceCards', () => {
    it('is a labelled radio group, each card named and described', async () => {
        const w = mountCards({ value: 'store' });
        const [store, solo] = w.findAll('[role=radio]');

        expect(w.find('[role=radiogroup]').attributes('aria-label')).toBe(
            'Kind',
        );
        expect(store.attributes('aria-checked')).toBe('true');
        expect(store.find('svg').exists()).toBe(true);

        const read = (id?: string) => document.getElementById(id!)!.textContent;
        expect(read(store.attributes('aria-labelledby'))).toBe('Store');
        expect(read(store.attributes('aria-describedby'))).toBe(
            'You sell products',
        );
        expect(solo.attributes('aria-describedby')).toBeUndefined();

        await solo.trigger('click');
        expect(w.emitted('update:value')).toEqual([['solo']]);
        w.unmount();
    });

    it('takes several answers with `multiple`, numbers included', async () => {
        const w = mountCards({
            multiple: true,
            options: { 1: 'One', 2: 'Two' },
            value: [1],
        });
        const [one, two] = w.findAll('[role=checkbox]');

        expect(w.find('[role=group]').exists()).toBe(true);
        expect(one.attributes('aria-checked')).toBe('true');

        await two.trigger('click');
        await one.trigger('click');
        expect(w.emitted('update:value')).toEqual([[[1, '2']], [[]]]);
        w.unmount();
    });

    it('does nothing while disabled', async () => {
        const w = mountCards({ disabled: true });

        await w.find('[role=radio]').trigger('click');
        expect(w.emitted('update:value')).toBeUndefined();
        w.unmount();
    });

    it('lets the page draw the icon', () => {
        const w = mountCards(
            { value: 'solo' },
            {
                icon: ({ option, checked }: any) =>
                    `${option.value}:${checked}`,
            },
        );

        expect(w.text()).toContain('store:false');
        expect(w.text()).toContain('solo:true');
        w.unmount();
    });
});
