import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import KinetixCustomWidget from '@/components/KinetixCustomWidget.vue';
import KinetixStatsOverviewWidget from '@/components/KinetixStatsOverviewWidget.vue';
import KinetixTableWidget from '@/components/KinetixTableWidget.vue';
import { i18n } from './i18n';

const baseWidget = {
    id: 'w1',
    columnSpan: 12,
    sort: 0,
    title: 'My widget',
    description: 'Some description',
};

describe('widgets use the shadcn Card primitive', () => {
    it('CustomWidget renders a Card with header + slot content', () => {
        const wrapper = mount(KinetixCustomWidget, {
            props: { widget: { ...baseWidget, type: 'custom', data: {} } },
            slots: { default: '<p>hello</p>' },
        });

        expect(wrapper.find('[data-slot="card"]').exists()).toBe(true);
        expect(wrapper.find('[data-slot="card-title"]').text()).toBe(
            'My widget',
        );
        expect(wrapper.html()).toContain('hello');
    });

    it('TableWidget renders a Card and its rows', () => {
        const wrapper = mount(KinetixTableWidget, {
            props: {
                widget: {
                    ...baseWidget,
                    type: 'table',
                    data: { headers: ['Name'], rows: [['Ada']] },
                },
            },
            global: { plugins: [i18n] },
        });

        expect(wrapper.find('[data-slot="card"]').exists()).toBe(true);
        expect(wrapper.text()).toContain('Ada');
    });

    it('StatsOverviewWidget renders one Card per stat', () => {
        const wrapper = mount(KinetixStatsOverviewWidget, {
            props: {
                widget: {
                    ...baseWidget,
                    type: 'stats',
                    data: {
                        stats: [
                            { label: 'Users', value: '10' },
                            { label: 'Sales', value: '20' },
                        ],
                    },
                },
            },
        });

        expect(wrapper.findAll('[data-slot="card"]').length).toBe(2);
        expect(wrapper.text()).toContain('Users');
        expect(wrapper.text()).toContain('Sales');
    });

    it('StatsOverviewWidget keeps the sparkline out of the label row', () => {
        const wrapper = mount(KinetixStatsOverviewWidget, {
            props: {
                widget: {
                    ...baseWidget,
                    type: 'stats',
                    data: {
                        stats: [
                            {
                                label: 'Requests today',
                                value: '1,204',
                                chart: [3, 5, 4, 8],
                            },
                        ],
                    },
                },
            },
        });

        // Beside the label, a 120px sparkline left a four-card row ~80px for
        // the label; beside the value, the label has the card's full width.
        const sparkline = wrapper.get('[data-kinetix-stat-sparkline]');
        const row = sparkline.element.parentElement!;

        expect(row.textContent).toContain('1,204');
        expect(row.textContent).not.toContain('Requests today');
        expect(sparkline.classes()).toContain('min-w-0');
        expect(sparkline.classes()).not.toContain('shrink-0');
    });

    it('StatsOverviewWidget shows the icon instead of the sparkline', () => {
        const wrapper = mount(KinetixStatsOverviewWidget, {
            props: {
                widget: {
                    ...baseWidget,
                    type: 'stats',
                    data: {
                        stats: [
                            {
                                label: 'Users',
                                value: '10',
                                icon: 'users',
                                chart: [1, 2, 3],
                            },
                        ],
                    },
                },
            },
        });

        expect(wrapper.find('[data-kinetix-stat-sparkline]').exists()).toBe(
            false,
        );
    });
});
