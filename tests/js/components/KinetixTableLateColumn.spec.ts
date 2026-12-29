import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { nextTick } from 'vue';
import { createI18n } from 'vue-i18n';

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({
        props: { kinetix_config: { route_prefix: '_kinetix' } },
    }),
    router: { get: vi.fn(), visit: vi.fn(), reload: vi.fn() },
    usePoll: () => ({ start: vi.fn(), stop: vi.fn() }),
    Link: {
        name: 'Link',
        template: '<a :href="href"><slot /></a>',
        props: ['href'],
    },
}));

import KinetixTable from '@/components/KinetixTable.vue';

const i18n = createI18n({
    legacy: false,
    locale: 'en',
    missingWarn: false,
    fallbackWarn: false,
    messages: {
        en: {
            kinetix: {
                no_records: 'No results',
                showing_records: 'Showing {from} to {to} of {total} results',
                showing_range: 'Showing {from} to {to}',
                results_count: '{count} results',
            },
        },
    },
});

const col = (name: string, label = name) => ({
    name,
    label,
    isSearchable: false,
    isSortable: false,
    alignment: 'left',
    isToggleable: false,
    isToggledHiddenByDefault: false,
    type: 'text',
});

const record = (values: Record<string, string>) => ({
    id: 1,
    values,
    actions: [],
    descriptions: {},
    icons: {},
    iconColors: {},
    badgeColors: {},
    progress: {},
    progressColors: {},
    viewProps: {},
    recordUrl: null,
});

const baseTable = {
    heading: null,
    description: null,
    poll: null,
    isStriped: false,
    model: 'token',
    columns: [col('title')],
    filters: [],
    recordActions: [],
    toolbarActions: [],
    bulkActions: [],
    footerActions: [],
    records: [{ id: 1, values: { title: 'A' } }],
    isPaginated: true,
    paginationPageOptions: [10],
    pagination: {
        perPage: 10,
        hasMore: false,
        currentPage: 1,
        total: 1,
        lastPage: 1,
        from: 1,
        to: 1,
    },
    state: { search: '', sort: '', direction: 'asc', filters: {}, perPage: 10 },
    queryPrefix: '',
    summaries: {},
    hasSummaries: false,
};

const stubs = {
    KinetixTableHead: true,
    KinetixTableCell: true,
    KinetixActionDropdown: true,
    KinetixTablePagination: true,
};

describe('a column the server adds after the page opened', () => {
    it('shows with the first record, and in a row already on screen', async () => {
        const wrapper = mount(KinetixTable, {
            props: { table: { ...baseTable, records: [] } as any },
            global: { plugins: [i18n] },
        });
        expect(wrapper.text()).not.toContain('Parameters');

        const first = record({ title: 'Sales', parameters: 'May' });
        const columns = [col('title'), col('parameters', 'Parameters')];
        await wrapper.setProps({
            table: { ...baseTable, columns, records: [first] } as any,
        });
        await nextTick();

        expect(wrapper.find('thead').text()).toContain('Parameters');
        expect(wrapper.find('tbody').text()).toContain('May');

        await wrapper.setProps({
            table: {
                ...baseTable,
                columns: [...columns, col('format', 'Format')],
                records: [record({ ...first.values, format: 'XLSX' })],
            } as any,
        });
        await nextTick();

        expect(wrapper.find('tbody').text()).toContain('XLSX');
        wrapper.unmount();
    });
});
