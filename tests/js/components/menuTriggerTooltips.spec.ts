import fs from 'node:fs';
import path from 'node:path';
import { parse } from '@vue/compiler-sfc';
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/vue3', () => ({ usePage: () => ({ props: {} }) }));

import KinetixAccessibilityMenu from '@/components/KinetixAccessibilityMenu.vue';
import KinetixModeToggle from '@/components/KinetixModeToggle.vue';
import { i18n } from './i18n';

/**
 * A menu whose trigger also has a tooltip must still open where it can be
 * seen. The tooltip brings its own anchor, and a menu trigger inside it
 * anchored the tooltip instead of the menu: the menu then never got a
 * position and stayed parked off screen (`translate(0, -200%)`).
 */

const wrappers: { unmount: () => void }[] = [];

afterEach(() => {
    wrappers.splice(0).forEach((w) => w.unmount());
    document.body.innerHTML = '';
});

const openMenu = async (component: object): Promise<HTMLElement> => {
    const w = mount(component, {
        attachTo: document.body,
        global: { plugins: [i18n] },
    });
    wrappers.push(w);

    const trigger = w.find('button[aria-haspopup]');
    expect(trigger.exists()).toBe(true);

    await trigger.trigger('pointerdown', { button: 0, ctrlKey: false });
    await trigger.trigger('click');
    await flushPromises();
    await new Promise((resolve) => setTimeout(resolve, 20));
    await flushPromises();

    const content = document.querySelector<HTMLElement>(
        '[data-reka-popper-content-wrapper]',
    );
    expect(content).not.toBeNull();

    return content!;
};

describe('menus with a tooltip on their trigger', () => {
    it.each([
        ['accessibility', KinetixAccessibilityMenu],
        ['theme', KinetixModeToggle],
    ])('the %s menu opens positioned at its trigger', async (_, component) => {
        const content = await openMenu(component);

        expect(content.style.transform).not.toContain('-200%');
        // The menu still owns the button's state, under its tooltip.
        const trigger = document.querySelector('button[aria-haspopup]')!;
        expect(trigger.getAttribute('aria-expanded')).toBe('true');
        expect(trigger.getAttribute('aria-controls')).toBe(
            content.firstElementChild?.id ?? content.querySelector('[id]')?.id,
        );
    });

    it.each([
        ['accessibility', KinetixAccessibilityMenu],
        ['theme', KinetixModeToggle],
    ])(
        'the %s trigger still shows its tooltip at itself',
        async (_, component) => {
            const w = mount(component, {
                attachTo: document.body,
                global: { plugins: [i18n] },
            });
            wrappers.push(w);

            const event = new Event('pointermove', { bubbles: true });
            Object.assign(event, { pointerType: 'mouse' });
            w.get('button[aria-haspopup]').element.dispatchEvent(event);
            await new Promise((resolve) => setTimeout(resolve, 400));
            await flushPromises();

            const tooltip = document.querySelector('[role="tooltip"]');
            expect(tooltip).not.toBeNull();
            expect(
                tooltip!.closest<HTMLElement>(
                    '[data-reka-popper-content-wrapper]',
                )!.style.transform,
            ).not.toContain('-200%');
        },
    );

    it('keeps the trigger named for its tooltip and its menu', async () => {
        const w = mount(KinetixAccessibilityMenu, {
            attachTo: document.body,
            global: { plugins: [i18n] },
        });
        wrappers.push(w);

        const trigger = w.find('button[aria-haspopup]');

        expect(trigger.attributes('aria-label')).toBeTruthy();
        expect(trigger.attributes('aria-expanded')).toBe('false');
    });
});

/** Triggers that anchor a layer of their own. */
const ANCHORING = new Set([
    'ComboboxTrigger',
    'DropdownMenuTrigger',
    'HoverCardTrigger',
    'PopoverTrigger',
    'SelectTrigger',
]);

const vueFiles = (dir: string): string[] =>
    fs.readdirSync(dir, { withFileTypes: true }).flatMap((entry) => {
        const full = path.join(dir, entry.name);

        if (entry.isDirectory()) {
            return vueFiles(full);
        }

        return entry.name.endsWith('.vue') ? [full] : [];
    });

describe('every component', () => {
    it('puts a menu trigger around its tooltip, never inside it', () => {
        const componentsDir = path.resolve(
            __dirname,
            '../../../resources/js/components',
        );
        const inside: string[] = [];
        let seen = 0;

        for (const file of vueFiles(componentsDir)) {
            const ast = parse(fs.readFileSync(file, 'utf8')).descriptor.template
                ?.ast;

            const visit = (node: any, inTooltip: boolean): void => {
                if (node.type === 1 && ANCHORING.has(node.tag)) {
                    seen++;

                    if (inTooltip) {
                        inside.push(
                            `${path.relative(componentsDir, file)}:${node.loc.start.line}`,
                        );
                    }
                }

                node.children?.forEach?.((child: any) =>
                    visit(child, inTooltip || node.tag === 'KinetixTooltip'),
                );
            };

            ast?.children.forEach((child: any) => visit(child, false));
        }

        expect(seen).toBeGreaterThan(20);
        expect(inside).toEqual([]);
    });
});
