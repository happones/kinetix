import { flushPromises, mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import KinetixWebhookManager from '@/components/KinetixWebhookManager.vue';

const fetchMock = vi.hoisted(() => vi.fn());

vi.mock('vue-i18n', () => ({
    useI18n: () => ({
        t: (key: string, named?: { name?: string }) =>
            named?.name ? `${key} ${named.name}` : key,
    }),
}));

vi.mock('@/composables/useKinetixHttp', async (original) => ({
    ...(await original<object>()),
    kinetixFetch: fetchMock,
}));

const endpoint = (id: number, events: string[]) => ({
    id,
    name: `Endpoint ${id}`,
    url: 'https://example.com',
    events,
    active: true,
    createdAt: null,
});

const tests = () =>
    fetchMock.mock.calls.filter(([url]) => String(url).endsWith('/test'));

async function manager(examples?: string[], catcher?: string | null) {
    fetchMock.mockImplementation(async (url: string) =>
        url.endsWith('/webhooks')
            ? {
                  endpoints: [
                      endpoint(1, ['order.created']),
                      endpoint(2, ['order.paid']),
                  ],
                  events: {
                      'order.created': 'Order created',
                      'order.paid': 'Order paid',
                  },
                  examples,
                  catcher,
              }
            : { status: 'queued' },
    );

    const wrapper = mount(KinetixWebhookManager, { attachTo: document.body });
    await flushPromises();

    return wrapper;
}

const testButtons = (wrapper: Awaited<ReturnType<typeof manager>>) =>
    wrapper
        .findAll('button')
        .filter((button) => button.text().includes('webhook_test'));

describe('KinetixWebhookManager tests', () => {
    beforeEach(() => {
        fetchMock.mockReset();
        document.body.innerHTML = '';
    });

    it('sends the connection test at once without examples', async () => {
        const wrapper = await manager();

        await testButtons(wrapper)[0].trigger('click');
        await flushPromises();

        expect(tests()).toHaveLength(1);
        expect(tests()[0][1]).toEqual({ method: 'POST' });
        wrapper.unmount();
    });

    it('recommends the service to try webhooks, also while adding one', async () => {
        const wrapper = await manager([], 'https://www.catcher.test/new');
        const link = () =>
            wrapper.find('a[href="https://www.catcher.test/new"]');

        expect(link().attributes('rel')).toBe('noopener noreferrer');
        expect(link().text()).toBe('kinetix.webhook_catcher_link catcher.test');

        await wrapper.findAll('button')[0].trigger('click');
        expect(wrapper.find('#wh-url').exists()).toBe(true);
        expect(link().exists()).toBe(true);
        wrapper.unmount();

        const without = await manager([], null);
        expect(without.find('a').exists()).toBe(false);
        without.unmount();
    });

    it('offers the examples of the events the endpoint receives', async () => {
        const wrapper = await manager(['order.created']);
        const [withExample, without] = testButtons(wrapper);

        expect(without.attributes('aria-haspopup')).toBeUndefined();
        expect(withExample.attributes('aria-haspopup')).toBe('menu');

        await withExample.trigger('keydown', { key: 'Enter' });
        await flushPromises();

        const items = [
            ...document.querySelectorAll<HTMLElement>('[role="menuitem"]'),
        ];
        expect(items).toHaveLength(2);
        expect(items[1].textContent).toContain('Order created');

        items[1].click();
        await flushPromises();

        expect(tests()[0][0]).toContain('/webhooks/1/test');
        expect(tests()[0][1]).toEqual({
            method: 'POST',
            body: { event: 'order.created' },
        });
        wrapper.unmount();
    });
});
