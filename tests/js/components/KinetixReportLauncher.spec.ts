import { enableAutoUnmount, flushPromises, mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { ref } from 'vue';
import { createI18n } from 'vue-i18n';

const loadMock = vi.fn();
const launchMock = vi.fn();
const state = { types: ref([] as unknown[]) };

vi.mock('@/composables/useKinetixReportTypes', async (importOriginal) => ({
    ...(await importOriginal<object>()),
    useKinetixReportTypes: () => ({
        types: state.types,
        loading: ref(false),
        failed: ref(false),
        load: loadMock,
        launch: launchMock,
    }),
}));

vi.mock('vue-sonner', () => ({
    toast: { success: vi.fn(), error: vi.fn() },
}));

import KinetixReportLauncher from '@/components/KinetixReportLauncher.vue';

const i18n = createI18n({
    legacy: false,
    locale: 'en',
    missingWarn: false,
    messages: {
        en: {
            kinetix: {
                run_now: 'Run now',
                report_launcher_empty: 'No report types are registered yet.',
            },
        },
    },
});

enableAutoUnmount(afterEach);

const mountIt = () =>
    mount(KinetixReportLauncher, {
        attachTo: document.body,
        global: { plugins: [i18n] },
    });

const until = (check: () => unknown) =>
    vi.waitFor(() => expect(check()).toBeTruthy());

const ASKING = {
    token: 'tok2',
    label: 'Sales',
    description: null,
    format: 'csv',
    parameters: {
        schema: [
            {
                type: 'select',
                name: 'period',
                label: 'Period',
                options: { previous_week: 'Previous week', today: 'Today' },
                columnSpan: 1,
            },
        ],
        data: { period: 'previous_week' },
        rules: {},
        operation: 'create',
    },
};

describe('KinetixReportLauncher', () => {
    it('calls load() on mount', () => {
        mountIt();

        expect(loadMock).toHaveBeenCalled();
    });

    it('renders a card per report type with its label/description/format', () => {
        state.types.value = [
            {
                token: 'tok1',
                label: 'Orders',
                description: 'Export all orders',
                format: 'csv',
            },
        ];

        const w = mountIt();

        expect(w.text()).toContain('Orders');
        expect(w.text()).toContain('Export all orders');
        expect(w.text()).toContain('csv');
        expect(w.text()).toContain('Run now');
    });

    it('shows the empty state when there are no report types', () => {
        state.types.value = [];

        const w = mountIt();

        expect(w.text()).toContain('No report types are registered yet.');
    });

    it('clicking "Run now" launches the report by token', async () => {
        state.types.value = [
            {
                token: 'tok1',
                label: 'Orders',
                description: null,
                format: 'csv',
            },
        ];
        launchMock.mockResolvedValue({ status: 'queued', run_id: 1 });

        const w = mountIt();
        await w.find('button').trigger('click');

        expect(launchMock).toHaveBeenCalledWith('tok1');
    });

    it('asks for the parameters before launching a report that has them', async () => {
        state.types.value = [ASKING];
        launchMock
            .mockReset()
            .mockResolvedValue({ status: 'queued', run_id: 2 });

        const w = mountIt();
        await w.find('button').trigger('click');

        expect(launchMock).not.toHaveBeenCalled();
        await until(() =>
            document.querySelector('[data-test="report-parameters"]'),
        );

        const form = document.querySelector(
            '[data-test="report-parameters"]',
        ) as HTMLFormElement;
        form.dispatchEvent(new Event('submit', { cancelable: true }));
        await flushPromises();

        expect(launchMock).toHaveBeenCalledWith('tok2', {
            period: 'previous_week',
        });
    });

    it('keeps the dialog open with the server errors under their fields', async () => {
        state.types.value = [ASKING];
        launchMock.mockReset().mockRejectedValue(
            Object.assign(new Error('Invalid'), {
                status: 422,
                errors: { 'parameters.period': ['Pick a period.'] },
            }),
        );

        const w = mountIt();
        await w.find('button').trigger('click');
        await until(() =>
            document.querySelector('[data-test="report-parameters"]'),
        );

        (
            document.querySelector(
                '[data-test="report-parameters"]',
            ) as HTMLFormElement
        ).dispatchEvent(new Event('submit', { cancelable: true }));

        await until(() =>
            document.body.textContent?.includes('Pick a period.'),
        );
        expect(
            document.querySelector('[data-test="report-parameters"]'),
        ).not.toBeNull();
    });
});
