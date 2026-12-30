import { enableAutoUnmount, flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h } from 'vue';
import { createI18n } from 'vue-i18n';

const { routerMock } = vi.hoisted(() => ({
    routerMock: { visit: vi.fn() },
}));

vi.mock('@inertiajs/vue3', () => ({
    router: routerMock,
    usePage: () => ({
        props: {
            kinetix_locale: {
                enabled: true,
                current: 'es',
                locales: [
                    { code: 'en', label: 'English' },
                    { code: 'es', label: 'Español' },
                ],
            },
        },
    }),
    Head: defineComponent({ setup: () => () => null }),
    Link: defineComponent({
        props: { href: { type: String, required: true } },
        setup:
            (props, { slots, attrs }) =>
            () =>
                h('a', { ...attrs, href: props.href }, slots.default?.()),
    }),
}));

import KinetixDocs from '@/components/KinetixDocs.vue';
import { clearKinetixDocsSearchCache } from '@/composables/useKinetixDocsSearch';
import type { KinetixDocsPayload } from '@/types/kinetix';

const i18n = createI18n({
    legacy: false,
    locale: 'es',
    missingWarn: false,
    fallbackWarn: false,
    messages: {
        es: {
            kinetix: {
                docs_search: 'Buscar',
                docs_menu: 'Menú',
                docs_previous: 'Anterior',
                docs_next: 'Siguiente',
                docs_edit_page: 'Editar esta página',
                docs_updated: 'Actualizado el {date}',
                docs_translation_missing:
                    'Esta página aún no está traducida: se muestra la versión en {language}.',
            },
        },
    },
});

const payload = (
    page: Partial<KinetixDocsPayload['page']> = {},
): KinetixDocsPayload => ({
    sections: [
        { key: 'guide', title: 'Guía', url: '/docs/guide', active: true },
        { key: 'api', title: 'API', url: '/docs/api', active: false },
    ],
    section: { key: 'guide', title: 'Guía' },
    navigation: [
        {
            title: 'Básicos',
            pages: [
                {
                    title: 'Instalar',
                    url: '/docs/guide/install',
                    active: false,
                },
                {
                    title: 'Configurar',
                    url: '/docs/guide/configure',
                    active: true,
                },
            ],
        },
    ],
    page: {
        slug: 'configure',
        title: 'Configurar',
        description: 'Ajusta el entorno.',
        group: 'Básicos',
        html: '<h2 id="env">Env<a class="kx-md-anchor" href="#env">#</a></h2><p>Ver <a href="/docs/api/auth">auth</a>, <a href="#env">aquí</a> y <a href="https://example.com">fuera</a>.</p>',
        toc: [{ level: 2, id: 'env', text: 'Env' }],
        locale: 'en',
        fallback: true,
        updatedAt: '2026-10-15T10:00:00+00:00',
        editUrl: 'https://code.example/edit/en/guide/02-configure.md',
        ...page,
    },
    previous: { title: 'Instalar', url: '/docs/guide/install' },
    next: null,
    searchUrl: '/docs/search.json',
    meta: { title: 'Configurar · Guía', description: '', url: '' },
});

enableAutoUnmount(afterEach);

beforeEach(() => {
    routerMock.visit.mockReset();
    clearKinetixDocsSearchCache();
    Element.prototype.scrollIntoView = vi.fn();
});

const mountDocs = (docs = payload()) =>
    mount(KinetixDocs, {
        props: { docs },
        global: { plugins: [i18n] },
        attachTo: document.body,
    });

describe('KinetixDocs', () => {
    it('shows the sections, the active page and the page itself', () => {
        const w = mountDocs();

        expect(
            w.find('a[aria-current="page"][href="/docs/guide"]').text(),
        ).toBe('Guía');
        expect(
            w.findAll('a[aria-current="page"][href="/docs/guide/configure"]'),
        ).toHaveLength(2); // sidebar + mobile menu
        expect(w.find('h1').text()).toBe('Configurar');
        expect(w.text()).toContain('Ajusta el entorno.');
        expect(w.find('article').attributes('lang')).toBe('en');
    });

    it('sticks its rails below a fixed header when given an offset', () => {
        const plain = mountDocs();
        expect(
            (plain.element as HTMLElement).style.getPropertyValue(
                '--kinetix-sticky-top',
            ),
        ).toBe('');
        // Rails and heading jumps read the variable, 1rem / 0 without it.
        expect(plain.find('aside div').classes()).toContain(
            'top-[var(--kinetix-sticky-top,1rem)]',
        );
        expect(plain.find('article').classes()).toContain(
            '[&_:is(h1,h2,h3,h4,h5,h6)]:scroll-mt-[var(--kinetix-sticky-top,0px)]',
        );
        plain.unmount();

        const offset = mount(KinetixDocs, {
            props: { docs: payload(), stickyOffset: '5rem' },
            global: { plugins: [i18n] },
            attachTo: document.body,
        });
        expect(
            (offset.element as HTMLElement).style.getPropertyValue(
                '--kinetix-sticky-top',
            ),
        ).toBe('5rem');
        offset.unmount();
    });

    it('limits the text to a width the app can change', () => {
        const limit = 'max-w-[var(--kinetix-content-width,48rem)]';
        const width = (wrapper: ReturnType<typeof mountDocs>) =>
            (wrapper.element as HTMLElement).style.getPropertyValue(
                '--kinetix-content-width',
            );

        const plain = mountDocs();
        expect(width(plain)).toBe('');
        expect(plain.get('article').element.parentElement!.className).toContain(
            limit,
        );
        plain.unmount();

        const wide = mount(KinetixDocs, {
            props: { docs: payload(), contentWidth: 'none' },
            global: { plugins: [i18n] },
        });
        expect(width(wide)).toBe('none');
        wide.unmount();
    });

    it('says when the page is in the fallback language', () => {
        expect(mountDocs().text()).toContain(
            'Esta página aún no está traducida: se muestra la versión en English.',
        );
        expect(
            mountDocs(payload({ fallback: false, locale: 'es' })).text(),
        ).not.toContain('aún no está traducida');
    });

    it('links to the previous page and to the source', () => {
        const w = mountDocs();

        expect(w.find('a[href="/docs/guide/install"]').exists()).toBe(true);
        expect(w.text()).toContain('Anterior');
        expect(w.text()).not.toContain('Siguiente');
        expect(
            w.find('a[href^="https://code.example/edit"]').attributes('target'),
        ).toBe('_blank');
        expect(w.text()).toContain('Actualizado el');
    });

    it('visits app links through Inertia and keeps heading links on the page', async () => {
        const w = mountDocs();
        const replaceState = vi.spyOn(window.history, 'replaceState');

        await w.find('article a[href="/docs/api/auth"]').trigger('click');
        expect(routerMock.visit).toHaveBeenCalledWith('/docs/api/auth');

        await w.find('article a[href="#env"]').trigger('click');
        expect(replaceState).toHaveBeenLastCalledWith(
            window.history.state,
            '',
            '#env',
        );

        routerMock.visit.mockReset();
        await w.find('article a[href="https://example.com"]').trigger('click');
        expect(routerMock.visit).not.toHaveBeenCalled();
    });

    it('builds the on-this-page list from the headings', async () => {
        const w = mountDocs();
        await flushPromises();

        expect(
            w.findAll('a[href="#env"]').filter((a) => a.text() === 'Env')
                .length,
        ).toBeGreaterThan(0);
    });

    it('lists the endpoints of an API reference in the menu, not in a rail', async () => {
        const w = mountDocs(
            payload({
                layout: 'reference',
                html: '<div class="kx-api"><h2 id="list">Listar</h2><h2 id="create">Crear</h2></div>',
                toc: [
                    { level: 2, id: 'list', text: 'Listar', method: 'GET' },
                    { level: 2, id: 'create', text: 'Crear', method: 'DELETE' },
                ],
            }),
        );
        await flushPromises();

        const links = w.findAll('aside a[href^="#"]');
        expect(links.map((link) => link.attributes('href'))).toEqual([
            '#list',
            '#create',
        ]);
        // Shortened for the eye, whole for a screen reader.
        expect(links[1].find('.sr-only').text()).toBe('DELETE');
        expect(w.findAll('aside')).toHaveLength(1);

        const menu = w.find('details').element as HTMLDetailsElement;
        menu.open = true;
        await w.find('details a[href="#create"]').trigger('click');
        await flushPromises();
        expect(menu.open).toBe(false);
        expect(window.location.hash).toBe('#create');
    });

    it('offers an API reference as files, as real links', async () => {
        const docs = payload({ layout: 'reference' });
        expect(mountDocs(docs).find('[aria-haspopup="menu"]').exists()).toBe(
            false,
        );

        const w = mountDocs({
            ...docs,
            section: {
                ...docs.section,
                downloads: [
                    { format: 'postman', url: '/docs/api/postman.json' },
                    { format: 'openapi', url: '/docs/api/openapi.json' },
                ],
            },
        });
        await w.find('[aria-haspopup="menu"]').trigger('keydown', {
            key: 'Enter',
        });
        await flushPromises();

        const links = Array.from(
            document.querySelectorAll<HTMLAnchorElement>('a[role="menuitem"]'),
        );
        expect(links.map((link) => link.getAttribute('href'))).toEqual([
            '/docs/api/postman.json',
            '/docs/api/openapi.json',
        ]);
        expect(links.every((link) => link.hasAttribute('download'))).toBe(true);
    });
});
