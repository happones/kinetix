import { flushPromises, mount } from '@vue/test-utils';
import type { VueWrapper } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createI18n } from 'vue-i18n';

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({ props: {} }),
    router: {
        replace: ({ url }: { url: string }) =>
            window.history.replaceState(null, '', url),
    },
}));

const kinetixFetch = vi.fn();
vi.mock('@/composables/useKinetixHttp', async (original) => ({
    ...(await original<object>()),
    kinetixFetch: (...args: unknown[]) => kinetixFetch(...args),
    kinetixRoutePrefix: () => '_kinetix',
}));

const toastError = vi.fn();
vi.mock('vue-sonner', () => ({
    toast: {
        error: (...args: unknown[]) => toastError(...args),
        success: vi.fn(),
    },
}));

import KinetixDevelopers from '@/components/KinetixDevelopers.vue';
import KinetixIntegrationLogs from '@/components/KinetixIntegrationLogs.vue';
import { jsonTokens } from '@/composables/kinetixLogFormat';

const i18n = createI18n({
    legacy: false,
    locale: 'en',
    missingWarn: false,
    missing: (_l: string, key: string) => key.replace('kinetix.', ''),
    messages: { en: { kinetix: {} } },
});

const DELIVERY = {
    id: 1,
    event: 'order.created',
    statusCode: 500,
    success: false,
    attempt: 1,
    createdAt: '2026-07-10T10:00:00Z',
    payload: { order_id: 7 },
    response: 'down',
    endpointName: 'Billing hook',
    endpointUrl: 'https://example.com/hook',
};
const REQUEST = {
    id: 9,
    method: 'POST',
    path: '/api/v1/orders',
    status: 422,
    durationMs: 38,
    tokenId: 5,
    tokenName: 'CI bot',
    ip: '10.0.0.9',
    requestBody: { sku: 'A-1' },
    responseBody: '{"message":"invalid"}',
    createdAt: '2026-07-10T10:05:00Z',
};
const METRICS = {
    range: 'day',
    from: '2026-07-09T10:00:00Z',
    to: '2026-07-10T10:00:00Z',
    total: 200,
    failed: 3,
    medianMs: 42,
    p95Ms: 1530,
    points: [
        { at: '2026-07-09T10:00:00Z', total: 0, failed: 0 },
        { at: '2026-07-09T22:00:00Z', total: 200, failed: 3 },
    ],
};
const page = (row: unknown) => ({
    data: [row],
    pagination: { current_page: 1, last_page: 1, total: 1 },
});

let access: Record<string, unknown>;
let wrapper: VueWrapper | undefined;

const urls = (): string[] => kinetixFetch.mock.calls.map((c) => String(c[0]));
const tabs = () => wrapper!.findAll('[role="tab"]').map((tab) => tab.text());
const button = (text: string) =>
    wrapper!.findAll('button').find((b) => b.text().includes(text))!;

async function open(
    component: typeof KinetixDevelopers | typeof KinetixIntegrationLogs,
    props: Record<string, unknown> = {},
) {
    wrapper = mount(component as typeof KinetixDevelopers, {
        props,
        attachTo: document.body,
        global: { plugins: [i18n] },
    });
    await flushPromises();
}

beforeEach(() => {
    window.history.replaceState(null, '', '/developers');
    vi.stubGlobal('matchMedia', (query: string) => ({
        matches: query.includes('min-width'),
        addEventListener: vi.fn(),
        removeEventListener: vi.fn(),
    }));
    access = {
        tokens: true,
        webhooks: true,
        apiLogs: true,
        referenceUrl: '/docs/reference',
    };
    toastError.mockReset();
    kinetixFetch.mockReset();
    kinetixFetch.mockImplementation(async (url: string) => {
        if (url.endsWith('/developers')) {
            return access;
        }

        if (url.includes('/metrics')) {
            return METRICS;
        }

        if (/\/webhooks\/logs\/\d+/.test(url)) {
            return DELIVERY;
        }

        if (/\/api-logs\/9/.test(url)) {
            return REQUEST;
        }

        if (/\/api-logs\/\d+/.test(url)) {
            throw Object.assign(new Error('Not found'), { status: 404 });
        }

        if (url.includes('/webhooks/logs')) {
            return page(DELIVERY);
        }

        return url.includes('/api-logs') ? page(REQUEST) : {};
    });
});

afterEach(() => {
    wrapper?.unmount();
    wrapper = undefined;
    vi.unstubAllGlobals();
});

describe('KinetixDevelopers', () => {
    it('shows every section the server allows, and the API reference', async () => {
        await open(KinetixDevelopers);

        expect(tabs()).toEqual([
            'developers_overview',
            'tokens_title',
            'webhooks_title',
            'developers_logs',
        ]);
        expect(wrapper!.get('a').attributes('href')).toBe('/docs/reference');
    });

    it('leaves out what the user may not open, and asks nothing of it', async () => {
        access = {
            tokens: true,
            webhooks: false,
            apiLogs: false,
            referenceUrl: null,
        };
        await open(KinetixDevelopers);

        expect(tabs()).toEqual(['tokens_title']);
        expect(urls().some((url) => url.includes('logs'))).toBe(false);
    });

    it('brings a tab opened by a link into view on a narrow strip', async () => {
        const isStrip = (el: Element) => el.getAttribute('role') === 'tablist';
        const proto = HTMLElement.prototype;
        const spies = [
            vi.spyOn(proto, 'scrollWidth', 'get').mockReturnValue(400),
            vi.spyOn(proto, 'clientWidth', 'get').mockReturnValue(200),
            vi
                .spyOn(proto, 'getBoundingClientRect')
                .mockImplementation(function (this: HTMLElement) {
                    return isStrip(this)
                        ? new DOMRect(0, 0, 200, 36)
                        : new DOMRect(340, 0, 60, 28);
                }),
        ];
        window.history.replaceState(null, '', '/developers?section=logs');

        try {
            await open(KinetixDevelopers);

            expect(wrapper!.get('[role="tablist"]').element.scrollLeft).toBe(
                270,
            );
        } finally {
            spies.forEach((spy) => spy.mockRestore());
        }
    });

    it('says so when there is nothing to show, and when it cannot load', async () => {
        access = {
            tokens: false,
            webhooks: false,
            apiLogs: false,
            referenceUrl: null,
        };
        await open(KinetixDevelopers);
        expect(wrapper!.text()).toContain('developers_empty');
        wrapper!.unmount();

        kinetixFetch.mockRejectedValueOnce(new Error('down'));
        await open(KinetixDevelopers);
        expect(wrapper!.text()).toContain('developers_load_failed');
        await button('retry_run').trigger('click');
        await flushPromises();
        expect(wrapper!.text()).toContain('developers_empty');
    });

    it('shows the numbers of a period, and of another one when asked', async () => {
        await open(KinetixDevelopers);

        expect(urls()).toContain('/_kinetix/api-logs/metrics?range=day');
        expect(wrapper!.text()).toContain('1.5%');
        expect(wrapper!.text()).toContain('42 ms');
        expect(wrapper!.text()).toContain('1.5 s');
        // Only the bars with calls are read out.
        expect(wrapper!.findAll('ul.sr-only li')).toHaveLength(2);

        kinetixFetch.mockClear();
        wrapper!
            .findComponent({ name: 'KinetixSelect' })
            .vm.$emit('update:value', 'week');
        await flushPromises();

        expect(urls()).toContain('/_kinetix/api-logs/metrics?range=week');
        const failures = urls().find((url) => url.includes('result=failed'))!;
        const from = new URL(failures, 'http://x').searchParams.get('from')!;
        expect(Date.now() - Date.parse(from)).toBeGreaterThan(6.9 * 86_400_000);
    });

    it('keeps the failures readable when the numbers do not load', async () => {
        const answer = kinetixFetch.getMockImplementation()!;
        kinetixFetch.mockImplementation(async (url: string) => {
            if (url.includes('/metrics')) {
                throw new Error('503');
            }

            return answer(url);
        });
        await open(KinetixDevelopers);

        expect(wrapper!.text()).toContain('logs_metrics_failed');
        expect(wrapper!.text()).toContain('/api/v1/orders');
    });

    it('opens a recent failure in the logs and puts it in the URL', async () => {
        await open(KinetixDevelopers);
        await button('/api/v1/orders').trigger('click');
        await flushPromises();

        expect(urls()).toContain('/_kinetix/api-logs/9');
        expect(wrapper!.text()).toContain('"sku"');
        expect(window.location.search).toBe('?section=logs&log=api-9');
    });

    it('opens the tab and the log a link names', async () => {
        window.history.replaceState(null, '', '/developers?log=api-9');
        await open(KinetixDevelopers);

        expect(wrapper!.get('[role="tab"][data-state="active"]').text()).toBe(
            'developers_logs',
        );
        expect(wrapper!.text()).toContain('"message"');
    });

    it('ignores a section in the URL the user may not open', async () => {
        access.webhooks = false;
        window.history.replaceState(null, '', '/developers?section=webhooks');
        await open(KinetixDevelopers);

        expect(wrapper!.get('[role="tab"][data-state="active"]').text()).toBe(
            'developers_overview',
        );
    });
});

describe('KinetixIntegrationLogs, split', () => {
    it('shows the open log beside the list, without a dialog', async () => {
        await open(KinetixIntegrationLogs, { layout: 'split' });
        expect(wrapper!.text()).toContain('logs_select_hint');

        await button('order.created').trigger('click');
        await flushPromises();

        expect(wrapper!.text()).toContain('"order_id"');
        expect(document.querySelector('[role="dialog"]')).toBeNull();
        expect(button('order.created').attributes('aria-current')).toBe('true');
        expect(window.location.search).toBe('?log=webhooks-1');
    });

    it('opens it in a dialog on a narrow screen', async () => {
        vi.stubGlobal('matchMedia', () => ({ matches: false }));
        await open(KinetixIntegrationLogs, { layout: 'split' });
        await button('order.created').trigger('click');
        await flushPromises();

        expect(
            document.querySelector('[role="dialog"]')?.textContent,
        ).toContain('"order_id"');
    });

    it('lists one row per delivery and its attempts in the detail', async () => {
        const last = { ...DELIVERY, id: 3, attempt: 2, deliveryId: 'd-1' };
        const first = { ...last, id: 2, attempt: 1, response: 'first try' };
        kinetixFetch.mockImplementation(async (url: string) =>
            url.endsWith('/attempts') ? [first, last] : page(last),
        );
        await open(KinetixIntegrationLogs, { layout: 'split' });
        expect(urls()[0]).toContain('group=delivery');

        await button('order.created').trigger('click');
        await flushPromises();
        expect(urls()).toContain('/_kinetix/webhooks/logs/3/attempts');

        await button('#1').trigger('click');
        await flushPromises();
        expect(wrapper!.text()).toContain('first try');
        expect(button('#1').attributes('aria-current')).toBe('true');
        expect(window.location.search).toBe('?log=webhooks-2');
        // Moving between them asks for nothing again.
        expect(urls().filter((url) => url.endsWith('/attempts'))).toHaveLength(
            1,
        );
    });

    it('does not ask for the attempts of one delivered at once', async () => {
        kinetixFetch.mockResolvedValue(
            page({ ...DELIVERY, success: true, deliveryId: 'd-1' }),
        );
        await open(KinetixIntegrationLogs, { layout: 'split' });
        await button('order.created').trigger('click');
        await flushPromises();

        expect(urls().some((url) => url.endsWith('/attempts'))).toBe(false);
    });

    it('shows the id, the query and the headers of a request', async () => {
        kinetixFetch.mockResolvedValue(
            page({
                ...REQUEST,
                requestId: 'req-77',
                query: { status: 'paid' },
                requestHeaders: { accept: 'application/json' },
            }),
        );
        await open(KinetixIntegrationLogs, { layout: 'split', only: 'api' });
        await button('/api/v1/orders').trigger('click');

        expect(wrapper!.text()).toContain('req-77');
        expect(wrapper!.text()).toContain('"paid"');
        expect(wrapper!.text()).toContain('"accept"');
    });

    it('lists the calls providers made, when the server offers them', async () => {
        const call = {
            id: 4,
            event: null,
            outcome: 'rejected',
            statusCode: 401,
            durationMs: 2,
            messages: 0,
            error: null,
            payload: null,
            channelName: 'Support line',
            provider: 'telegram',
            createdAt: '2026-07-10T10:05:00Z',
        };
        const answer = kinetixFetch.getMockImplementation()!;
        kinetixFetch.mockImplementation(async (url: string) =>
            url.includes('/channels/webhook-logs?') ? page(call) : answer(url),
        );
        access = { channels: true };
        window.history.replaceState(null, '', '/developers?section=logs');
        await open(KinetixDevelopers);

        expect(tabs()).toEqual(['developers_overview', 'developers_logs']);
        expect(urls().some((url) => /webhooks\/logs|api-logs/.test(url))).toBe(
            false,
        );

        await button('Support line').trigger('click');
        await flushPromises();
        expect(wrapper!.text()).toContain('logs_event_unknown');
        expect(wrapper!.text()).toContain('logs_outcome_rejected');
        expect(window.location.search).toBe('?section=logs&log=channels-4');
    });

    it('offers no incoming webhooks unless asked for them', async () => {
        await open(KinetixIntegrationLogs);
        expect(wrapper!.text()).not.toContain('logs_channels_tab');
    });

    it('narrows the feed to the token of the open request', async () => {
        await open(KinetixIntegrationLogs, { layout: 'split', only: 'api' });
        await button('/api/v1/orders').trigger('click');
        await button('logs_token_only').trigger('click');
        await flushPromises();

        expect(urls().at(-1)).toContain('token=5');
        expect(button('filters').text()).toContain('(1)');

        await wrapper!.get('[aria-label="logs_token_remove"]').trigger('click');
        await flushPromises();
        expect(urls().at(-1)).not.toContain('token=');
    });

    it('closes the open log when the feed changes', async () => {
        await open(KinetixIntegrationLogs, { layout: 'split' });
        await button('order.created').trigger('click');
        await button('logs_api_tab').trigger('click');
        await flushPromises();

        expect(wrapper!.text()).toContain('logs_select_hint');
        expect(window.location.search).toBe('');
    });

    it('tells when a linked log is gone and drops it from the URL', async () => {
        window.history.replaceState(null, '', '/developers?log=api-404');
        await open(KinetixIntegrationLogs, { layout: 'split' });

        expect(toastError).toHaveBeenCalledWith('logs_not_found');
        expect(window.location.search).toBe('');
        expect(wrapper!.text()).toContain('/api/v1/orders');
    });

    it('takes the texts of this use, down to the sections', async () => {
        window.history.replaceState(null, '', '/developers?section=tokens');
        await open(KinetixDevelopers, {
            labels: {
                tokens_title: 'Llaves',
                token_name_placeholder: 'p. ej. ERP',
            },
        });
        expect(tabs()).toContain('Llaves');
        await button('token_add').trigger('click');

        expect(wrapper!.get('input[placeholder="p. ej. ERP"]')).toBeTruthy();
    });

    it.each([
        ['the network', new TypeError('Failed to fetch')],
        ['the server', Object.assign(new Error('Oops'), { status: 500 })],
    ])(
        'keeps the link to a log that %s failed to give',
        async (_cause, failure) => {
            const answer = kinetixFetch.getMockImplementation()!;
            kinetixFetch.mockImplementation(async (url: string) => {
                if (url.endsWith('/api-logs/9')) {
                    throw failure;
                }

                return answer(url);
            });
            window.history.replaceState(null, '', '/developers?log=api-9');
            await open(KinetixIntegrationLogs, { layout: 'split' });

            expect(toastError).toHaveBeenCalledTimes(1);
            expect(toastError).toHaveBeenCalledWith('logs_open_failed');
            expect(window.location.search).toBe('?log=api-9');
        },
    );

    it('cannot redeliver a payload that was not stored', async () => {
        kinetixFetch.mockResolvedValue(page({ ...DELIVERY, payload: null }));
        await open(KinetixIntegrationLogs, { layout: 'split' });
        await button('order.created').trigger('click');

        expect(button('logs_redeliver').attributes('disabled')).toBeDefined();
        expect(wrapper!.text()).toContain('logs_payload_missing');
    });

    it('shows a failed load as an error, not as an empty list', async () => {
        kinetixFetch.mockRejectedValueOnce(new Error('down'));
        await open(KinetixIntegrationLogs, { layout: 'split' });

        expect(wrapper!.text()).toContain('logs_load_failed');
        expect(wrapper!.text()).not.toContain('logs_empty');

        await button('retry_run').trigger('click');
        await flushPromises();
        expect(wrapper!.text()).toContain('order.created');
    });
});

describe('jsonTokens', () => {
    const kinds = (text: string) =>
        jsonTokens(text)
            .filter((token) => token.kind !== 'plain')
            .map((token) => [token.kind, token.text]);

    it('colors keys, strings, numbers and literals, losing no text', () => {
        const text = JSON.stringify(
            { 'a"b': 'x: 1, true', n: -1.5e3, ok: null },
            null,
            2,
        );

        expect(kinds(text)).toEqual([
            ['key', '"a\\"b"'],
            ['string', '"x: 1, true"'],
            ['key', '"n"'],
            ['number', '-1500'],
            ['key', '"ok"'],
            ['literal', 'null'],
        ]);
        expect(
            jsonTokens(text)
                .map((token) => token.text)
                .join(''),
        ).toBe(text);
    });

    it('leaves anything that is not JSON alone', () => {
        expect(jsonTokens('<h1>500</h1>')).toEqual([
            { text: '<h1>500</h1>', kind: 'plain' },
        ]);
        expect(jsonTokens('{"cut": "of')).toHaveLength(1);
    });
});
