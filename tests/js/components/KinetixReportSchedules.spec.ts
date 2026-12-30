import { shallowMount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { ref } from 'vue';
import { createI18n } from 'vue-i18n';

const startMock = vi.fn();
const createMock = vi.fn();
const loadTypesMock = vi.fn();
const state = {
    table: ref<Record<string, unknown> | null>(null),
    types: ref<Array<Record<string, unknown>>>([]),
};

vi.mock('@/composables/useKinetixReportSchedules', () => ({
    useKinetixReportSchedules: () => ({
        table: state.table,
        loading: ref(false),
        failed: ref(false),
        load: vi.fn(),
        start: startMock,
        stop: vi.fn(),
        create: createMock,
    }),
}));

vi.mock('@/composables/useKinetixReportTypes', () => ({
    useKinetixReportTypes: () => ({
        types: state.types,
        loading: ref(false),
        failed: ref(false),
        load: loadTypesMock,
        launch: vi.fn(),
    }),
}));

vi.mock('vue-sonner', () => ({
    toast: { success: vi.fn(), error: vi.fn() },
}));

import KinetixReportSchedules from '@/components/KinetixReportSchedules.vue';

const i18n = createI18n({
    legacy: false,
    locale: 'en',
    missingWarn: false,
    messages: {
        en: {
            kinetix: {
                report_runs_report_column: 'Report',
                report_schedule_frequency: 'Frequency',
                report_schedule_create: 'Schedule',
                report_schedule_created: 'Report schedule created.',
                report_schedule_create_failed:
                    'Could not create the report schedule.',
                report_launcher_title: 'Reports',
                report_schedule_choose_report: 'Choose a report',
                report_runs_loading: 'Loading report runs…',
                report_frequency_once: 'Una vez',
                report_frequency_daily: 'Diario',
                report_frequency_weekly: 'Semanal',
                report_frequency_monthly: 'Mensual',
            },
        },
    },
});

const mountIt = () =>
    shallowMount(KinetixReportSchedules, { global: { plugins: [i18n] } });

describe('KinetixReportSchedules', () => {
    it('calls start() and loads report types on mount', () => {
        mountIt();

        expect(startMock).toHaveBeenCalled();
        expect(loadTypesMock).toHaveBeenCalled();
    });

    it('renders KinetixTable once the table payload is loaded', () => {
        state.table.value = { records: [] };

        const w = mountIt();

        expect(w.findComponent({ name: 'KinetixTable' }).exists()).toBe(true);
    });

    it('disables the create button until a report is selected', () => {
        const w = mountIt();

        const button = w.findAll('button').find((b) => b.text() === 'Schedule');

        expect(button?.attributes('disabled')).toBeDefined();
    });

    it("shows the chosen report's parameters and sends them with the schedule", async () => {
        state.types.value = [
            { token: 'plain', label: 'Orders' },
            {
                token: 'sales',
                label: 'Sales',
                parameters: {
                    schema: [],
                    data: { period: 'previous_week' },
                    rules: {},
                    operation: 'create',
                },
            },
        ];
        createMock.mockReset().mockResolvedValue(undefined);

        const w = mountIt();
        const select = w.findAllComponents({ name: 'KinetixSelect' })[0]!;

        select.vm.$emit('update:value', 'plain');
        await w.vm.$nextTick();
        expect(
            w.find('[data-test="report-schedule-parameters"]').exists(),
        ).toBe(false);

        select.vm.$emit('update:value', 'sales');
        await w.vm.$nextTick();
        expect(
            w.find('[data-test="report-schedule-parameters"]').exists(),
        ).toBe(true);

        await w
            .findAll('button')
            .find((b) => b.text() === 'Schedule')!
            .trigger('click');

        expect(createMock).toHaveBeenCalledWith({
            report: 'sales',
            frequency: 'daily',
            parameters: { period: 'previous_week' },
        });
    });

    it("offers the frequencies in the reader's language", () => {
        const w = mountIt();
        const frequency = w.findAllComponents({ name: 'KinetixSelect' })[1]!;

        expect(frequency.props('options')).toEqual({
            once: 'Una vez',
            daily: 'Diario',
            weekly: 'Semanal',
            monthly: 'Mensual',
        });
    });

    it('asks for a report, and names both selects after their labels', () => {
        const w = mountIt();
        const [report, frequency] = w.findAllComponents({
            name: 'KinetixSelect',
        });
        const labelOf = (id: string) => w.get(`label[for="${id}"]`).text();

        expect(report.props('placeholder')).toBe('Choose a report');
        expect(labelOf(report.props('id'))).toBe('Report');
        expect(labelOf(frequency.props('id'))).toBe('Frequency');
    });
});
