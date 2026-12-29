import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import ApiConsole from '@/components/Docs/ApiConsole.vue';
import {
    invalidParameters,
    requestUrl,
    sendApiRequest,
    useKinetixApiCredentials,
} from '@/composables/useKinetixApiConsole';
import type { KinetixDocsRequestForm } from '@/types/kinetix';

vi.mock('vue-i18n', () => ({
    useI18n: () => ({ t: (key: string) => key }),
}));
vi.mock('@inertiajs/vue3', () => ({ usePage: () => ({ props: {} }) }));

const form = (
    over: Partial<KinetixDocsRequestForm> = {},
): KinetixDocsRequestForm => ({
    title: 'Update a product',
    method: 'PUT',
    baseUrl: `${window.location.origin}/api`,
    path: '/products/{product}',
    headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
    parameters: [
        {
            in: 'path',
            name: 'product',
            type: 'integer',
            required: true,
            description: '',
            options: [],
            value: '',
            hint: '',
        },
        {
            in: 'query',
            name: 'page[size]',
            type: 'integer',
            required: false,
            description: '',
            options: [],
            value: '',
            hint: '10',
        },
    ],
    body: { type: 'json', json: '{"name":"Mug"}', fields: [], files: [] },
    auth: { type: 'bearer', in: 'header', name: 'Authorization' },
    ...over,
});

const input = (over = {}) => ({
    parameters: {},
    json: '',
    fields: {},
    files: {},
    credential: '',
    ...over,
});

const answer = (
    body: string,
    init: ResponseInit = {},
    type = 'application/json',
) => new Response(body, { headers: { 'Content-Type': type }, ...init });

const fetchMock = vi.fn();

beforeEach(() => {
    fetchMock.mockReset();
    vi.stubGlobal('fetch', fetchMock);
    useKinetixApiCredentials().credentials.value = {};
});

afterEach(() => {
    vi.unstubAllGlobals();
    document.body.innerHTML = '';
});

describe('a console request', () => {
    it('keeps a path value inside its segment', () => {
        const url = (product: string) =>
            requestUrl(
                form(),
                input({ parameters: { 'path:product': product } }),
            );

        expect(url('a/b?c')).toMatch(/\/api\/products\/a%2Fb%3Fc$/);

        for (const value of ['', '.', '..', ' .. ']) {
            expect(
                invalidParameters(
                    form(),
                    input({ parameters: { 'path:product': value } }),
                ),
            ).toEqual(['path:product']);
        }
    });

    it('sends the token and nothing of the session', async () => {
        fetchMock.mockResolvedValue(answer('{}'));
        await sendApiRequest(
            form(),
            input({
                parameters: { 'path:product': '7', 'query:page[size]': '5' },
                json: '{}',
                credential: 'secret',
            }),
        );

        const [url, init] = fetchMock.mock.calls[0];
        expect(url).toContain('/products/7?page%5Bsize%5D=5');
        expect(init).toMatchObject({
            method: 'PUT',
            credentials: 'omit',
            referrerPolicy: 'no-referrer',
            mode: 'same-origin',
            body: '{}',
        });
        expect(init.headers.get('Authorization')).toBe('Bearer secret');
        expect(init.headers.get('X-Kinetix-Console')).toBe('1');
        expect(init.headers.get('X-XSRF-TOKEN')).toBeNull();
    });

    it('says nothing of Kinetix to an API somewhere else', async () => {
        fetchMock.mockResolvedValue(answer('{}'));
        await sendApiRequest(
            form({ baseUrl: 'https://api.other.test', path: '/', auth: null }),
            input({ credential: 'secret' }),
        );

        const [, init] = fetchMock.mock.calls[0];
        expect(init.mode).toBe('cors');
        expect(init.headers.has('X-Kinetix-Console')).toBe(false);
        expect(init.headers.has('Authorization')).toBe(false);
    });

    it('writes each kind of credential where it goes', async () => {
        const headersFor = async (auth: KinetixDocsRequestForm['auth']) => {
            fetchMock.mockResolvedValue(answer('{}'));
            await sendApiRequest(form({ auth }), input({ credential: 'ñ:b' }));

            return fetchMock.mock.lastCall as [string, { headers: Headers }];
        };

        const [, basic] = await headersFor({
            type: 'basic',
            in: 'header',
            name: 'Authorization',
        });
        expect(basic.headers.get('Authorization')).toBe('Basic w7E6Yg==');

        const [url, key] = await headersFor({
            type: 'key',
            in: 'query',
            name: 'api_key',
        });
        expect(url).toContain('api_key=%C3%B1%3Ab');
        expect(key.headers.has('Authorization')).toBe(false);
    });

    it('doesn’t show a file, and cuts a very long answer', async () => {
        fetchMock.mockResolvedValue(answer('png', {}, 'image/png'));
        expect((await sendApiRequest(form(), input())).body).toBeNull();

        fetchMock.mockResolvedValue(answer('x'.repeat(200_001)));
        const long = await sendApiRequest(form(), input());
        expect([long.body?.length, long.cut]).toEqual([200_000, true]);
    });
});

describe('ApiConsole', () => {
    const open = async (forms: Record<string, KinetixDocsRequestForm>) => {
        fetchMock.mockResolvedValueOnce(answer(JSON.stringify(forms)));
        const wrapper = mount(ApiConsole, {
            attachTo: document.body,
            props: {
                open: true,
                endpoint: Object.keys(forms)[0],
                settings: {
                    url: '/docs/api/products/requests.json',
                    reader: 'ana-acme',
                    tokens: false,
                    team: null,
                    developersUrl: null,
                },
            },
        });
        await flushPromises();

        return wrapper;
    };
    const submit = async () => {
        document
            .querySelector('form')
            ?.dispatchEvent(new Event('submit', { cancelable: true }));
        await flushPromises();
    };
    const text = () => document.body.textContent ?? '';

    it('asks before a request that can change data', async () => {
        const wrapper = await open({ update: form({ parameters: [] }) });

        await submit();
        expect(fetchMock).toHaveBeenCalledTimes(1);
        expect(text()).toContain('kinetix.docs_console_confirm');

        fetchMock.mockResolvedValueOnce(answer('{"ok":true}'));
        wrapper
            .findComponent({ name: 'KinetixConfirmModal' })
            .vm.$emit('confirm');
        await flushPromises();
        expect(fetchMock).toHaveBeenCalledTimes(2);
        expect(text()).toContain('"ok"');
        wrapper.unmount();
    });

    it('forgets the token when the person or the team changes', async () => {
        const wrapper = await open({ list: form({ method: 'GET' }) });
        const token = () =>
            document.querySelector<HTMLInputElement>('input[type=password]')!;

        token().value = 'secret';
        token().dispatchEvent(new Event('input'));
        await flushPromises();
        expect(token().value).toBe('secret');

        await wrapper.setProps({
            settings: { ...wrapper.props('settings'), reader: 'ana-other' },
        });
        expect(token().value).toBe('');
        wrapper.unmount();
    });

    it('sends a read at once, shows HTML as text and says when nobody answered', async () => {
        const wrapper = await open({
            list: form({ method: 'GET', body: null, parameters: [] }),
        });

        fetchMock.mockResolvedValueOnce(
            answer(
                '<img id="evil">',
                { status: 500, statusText: 'Server Error' },
                'text/html',
            ),
        );
        await submit();
        expect(text()).toContain('500 Server Error');
        expect(text()).toContain('<img id="evil">');
        expect(document.querySelector('#evil')).toBeNull();

        fetchMock.mockRejectedValueOnce(new TypeError('Failed to fetch'));
        await submit();
        expect(text()).toContain('kinetix.docs_console_failed');
        wrapper.unmount();
    });
});
