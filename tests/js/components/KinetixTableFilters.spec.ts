import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeAll, describe, expect, it } from 'vitest';
import { h } from 'vue';
import KinetixTableFilters from '@/components/Table/KinetixTableFilters.vue';
import type { KinetixTableFilter } from '@/types/kinetix';
import { preloadAllKinetixLazy } from '../support/lazyComponents';
import { i18n } from './i18n';

beforeAll(preloadAllKinetixLazy);

const filter = (
    name: string,
    type: string,
    extra: Record<string, unknown> = {},
): KinetixTableFilter =>
    ({
        name,
        label: `Title of ${name}`,
        type,
        default: null,
        ...extra,
    }) as unknown as KinetixTableFilter;

/** The panel, open, with its real controls. */
const openPanel = async (
    filters: KinetixTableFilter[],
    activeFilters: Record<string, unknown> = {},
) => {
    const wrapper = mount(KinetixTableFilters, {
        props: { filters, activeFilters },
        attachTo: document.body,
        global: { plugins: [i18n] },
    });
    await wrapper.get('button').trigger('click');
    await flushPromises();

    return wrapper;
};

const title = (name: string): HTMLElement =>
    Array.from(document.querySelectorAll<HTMLElement>('[id$="-title"]')).find(
        (element) => element.textContent === `Title of ${name}`,
    ) as HTMLElement;

/** What `aria-labelledby` reads out, in order. */
const nameOf = (element: Element): string =>
    (element.getAttribute('aria-labelledby') ?? '')
        .split(' ')
        .map((id) => document.getElementById(id)?.textContent?.trim())
        .join(' ');

afterEach(() => {
    document.body.innerHTML = '';
});

describe('KinetixTableFilters', () => {
    it('keeps a long list of filters on screen, scrolling inside', async () => {
        const wrapper = mount(KinetixTableFilters, {
            props: {
                filters: Array.from({ length: 20 }, (_, i) => ({
                    name: `f${i}`,
                    label: `Filter ${i}`,
                    type: 'select',
                    default: null,
                    options: { a: 'A' },
                })) as never,
                activeFilters: {},
            },
            attachTo: document.body,
            global: { plugins: [i18n], stubs: { KinetixSelect: true } },
        });

        await wrapper.get('button').trigger('click');
        await flushPromises();

        // Unbounded, a tall panel opened above its trigger with its top
        // filters off-screen and out of reach.
        const panel = document.querySelector('.w-72') as HTMLElement;
        expect(panel.className).toContain(
            'max-h-(--reka-popover-content-available-height)',
        );
        expect(panel.className).toContain('overflow-y-auto');
        wrapper.unmount();
    });

    it.each([
        ['select', {}, 'BUTTON'],
        ['ternary', {}, 'BUTTON'],
        ['select', { isSearchable: true }, 'BUTTON'],
        ['address', {}, 'INPUT'],
        ...['date', 'datetime', 'month', 'year', 'week'].flatMap((type) => [
            [type, { useCalendar: true }, 'BUTTON'],
            [type, { useCalendar: false }, 'INPUT'],
        ]),
    ] as Array<[string, Record<string, unknown>, string]>)(
        'points the title of a %s filter %o at its control',
        async (type, extra, tag) => {
            const wrapper = await openPanel([
                filter('one', type, { options: { a: 'A' }, ...extra }),
            ]);

            const label = title('one') as HTMLLabelElement;
            expect(label.tagName).toBe('LABEL');
            expect(document.getElementById(label.htmlFor)?.tagName).toBe(tag);
            wrapper.unmount();
        },
    );

    it.each([
        ['select', { isSearchable: true, options: { x: 'Acme' } }, 'x', 'Acme'],
        ['date', { useCalendar: true, locale: 'en-US' }, '2026-12-30', '2026'],
        ['month', { useCalendar: true, locale: 'en-US' }, '2026-12', '2026'],
        ['year', { useCalendar: true }, '2026', '2026'],
        ['week', { useCalendar: true, locale: 'en-US' }, '2026-W25', '2026'],
    ] as Array<[string, Record<string, unknown>, string, string]>)(
        'names a %s button by its title and by what is chosen',
        async (type, extra, value, shown) => {
            const wrapper = await openPanel([filter('one', type, extra)], {
                one: value,
            });

            const control = document.getElementById(
                (title('one') as HTMLLabelElement).htmlFor,
            ) as HTMLElement;
            // The title alone would hide the choice from a screen reader.
            expect(nameOf(control)).toContain('Title of one');
            expect(nameOf(control)).toContain(shown);
            wrapper.unmount();
        },
    );

    it.each([
        ['date-range', { useCalendar: false }],
        ['date-range', { useCalendar: true }],
        ['number-range', {}],
        ['multi-select', { options: { a: 'A' } }],
        ['checkbox', {}],
        ['form', { schema: [] }],
    ] as Array<[string, Record<string, unknown>]>)(
        'names the group of a %s filter by its title',
        async (type, extra) => {
            const wrapper = await openPanel([filter('one', type, extra)]);

            const group = title('one').closest('[role="group"]') as HTMLElement;
            expect(nameOf(group)).toBe('Title of one');
            // A <label> that points at nothing would name nothing.
            expect(title('one').tagName).toBe('SPAN');
            wrapper.unmount();
        },
    );

    it('names both ends of a native range, and lets them shrink to fit', async () => {
        const wrapper = await openPanel([
            filter('dates', 'date-range', { useCalendar: false }),
            filter('amount', 'number-range'),
        ]);

        const inputs = Array.from(
            document.querySelectorAll(
                'input[type="date"],input[type="number"]',
            ),
        );
        expect(inputs.map((i) => i.getAttribute('aria-label'))).toEqual([
            'From',
            'To',
            'Min',
            'Max',
        ]);

        // The panel has a fixed width; a flex item keeps its own minimum.
        for (const input of inputs) {
            expect(input.classList).toContain('min-w-0');
            expect(input.classList).toContain('flex-1');
        }

        wrapper.unmount();
    });

    it('repeats no id when two tables have filters of the same name', async () => {
        const filters = [
            filter('status', 'select', { options: { a: 'A' } }),
            filter('late', 'checkbox'),
            filter('created', 'form', {
                schema: [{ type: 'text-input', name: 'from', label: 'From' }],
            }),
        ];
        const wrapper = mount(
            {
                render: () => [
                    h(KinetixTableFilters, { filters, activeFilters: {} }),
                    h(KinetixTableFilters, { filters, activeFilters: {} }),
                ],
            },
            { attachTo: document.body, global: { plugins: [i18n] } },
        );
        // Together: opening one by hand closes the other.
        for (const table of wrapper.findAllComponents(KinetixTableFilters)) {
            (table.vm as unknown as { open: boolean }).open = true;
        }
        await flushPromises();

        const ids = Array.from(document.querySelectorAll('[id]')).map(
            (element) => element.id,
        );
        expect(document.querySelectorAll('.w-72')).toHaveLength(2);
        expect(ids.filter((id) => id.endsWith('-from'))).toHaveLength(2);
        expect(new Set(ids).size).toBe(ids.length);
        wrapper.unmount();
    });
});
