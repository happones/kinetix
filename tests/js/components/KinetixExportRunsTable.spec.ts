import { shallowMount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { ref } from 'vue';
import { createI18n } from 'vue-i18n';

const startMock = vi.fn();
const optionsSeen: Array<{ poll?: number }> = [];
const state = {
    table: ref<Record<string, unknown> | null>(null),
    loading: ref(false),
    failed: ref(false),
};

vi.mock('@/composables/useKinetixExportRuns', () => ({
    useKinetixExportRuns: (options: { poll?: number }) => {
        optionsSeen.push(options);

        return {
            table: state.table,
            loading: state.loading,
            failed: state.failed,
            load: vi.fn(),
            start: startMock,
            stop: vi.fn(),
        };
    },
}));

import KinetixExportRunsTable from '@/components/KinetixExportRunsTable.vue';

const i18n = createI18n({
    legacy: false,
    locale: 'en',
    missingWarn: false,
    messages: {
        en: {
            kinetix: {
                export_runs_loading: 'Loading exports…',
                export_runs_load_failed: "Couldn't load your exports.",
            },
        },
    },
});

const mountIt = (props: Record<string, unknown> = {}) =>
    shallowMount(KinetixExportRunsTable, {
        props,
        global: { plugins: [i18n], renderStubDefaultSlot: true },
    });

describe('KinetixExportRunsTable', () => {
    beforeEach(() => {
        state.table.value = null;
        state.loading.value = false;
        state.failed.value = false;
        optionsSeen.length = 0;
    });

    it('starts polling on mount at the given cadence', () => {
        mountIt({ poll: 2000 });

        expect(startMock).toHaveBeenCalled();
        expect(optionsSeen.at(-1)).toEqual({ poll: 2000 });
    });

    it('shows a loading status before the first answer', () => {
        state.loading.value = true;

        const w = mountIt();

        expect(w.find('[role="status"]').text()).toBe('Loading exports…');
        expect(w.findComponent({ name: 'KinetixTable' }).exists()).toBe(false);
    });

    it('says so when the history cannot be loaded', () => {
        state.failed.value = true;

        const w = mountIt();

        expect(w.findComponent({ name: 'KinetixAlert' }).exists()).toBe(true);
        expect(w.text()).toContain("Couldn't load your exports.");
    });

    it('renders the table once loaded', () => {
        state.table.value = { records: [] };

        const w = mountIt();

        expect(w.findComponent({ name: 'KinetixTable' }).exists()).toBe(true);
    });
});
