import { mount } from '@vue/test-utils';
import { defineComponent, h, ref } from 'vue';
import { describe, expect, it } from 'vitest';
import KinetixStatSummary from '@/components/KinetixStatSummary.vue';

describe('KinetixStatSummary', () => {
    it('draws the sparkline beside the value, not the label', () => {
        const w = mount(KinetixStatSummary, {
            props: {
                label: 'Requests today',
                value: '1,204',
                chart: [1, 3, 2],
            },
        });

        const sparkline = w.get('[data-kinetix-stat-sparkline]');
        const row = sparkline.element.parentElement!;

        expect(row.textContent).toContain('1,204');
        expect(row.textContent).not.toContain('Requests today');
        expect(sparkline.classes()).toContain('h-[40px]');
    });

    it('sizes the sparkline down for the cards above a table', () => {
        const w = mount(KinetixStatSummary, {
            props: { label: 'Loans', value: 8, chart: [1, 3], size: 'md' },
        });

        expect(w.get('[data-kinetix-stat-sparkline]').classes()).toContain(
            'w-[96px]',
        );
    });

    it('needs two points for a sparkline', () => {
        const w = mount(KinetixStatSummary, {
            props: { label: 'Loans', value: 8, chart: [1] },
        });

        expect(w.find('[data-kinetix-stat-sparkline]').exists()).toBe(false);
    });

    it('shows the icon instead of the sparkline, also when it comes later', async () => {
        const withIcon = ref(false);
        const Host = defineComponent({
            setup: () => () =>
                h(
                    KinetixStatSummary,
                    { label: 'Loans', value: 8, chart: [1, 3, 2] },
                    withIcon.value
                        ? { icon: () => h('i', { class: 'the-icon' }) }
                        : {},
                ),
        });

        const w = mount(Host);
        expect(w.find('[data-kinetix-stat-sparkline]').exists()).toBe(true);

        withIcon.value = true;
        await w.vm.$nextTick();

        expect(w.find('.the-icon').exists()).toBe(true);
        expect(w.find('[data-kinetix-stat-sparkline]').exists()).toBe(false);
    });
});
