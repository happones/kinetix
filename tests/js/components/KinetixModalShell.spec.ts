import { mount } from '@vue/test-utils';
import { afterEach, describe, expect, it } from 'vitest';
import { createI18n } from 'vue-i18n';
import KinetixSheet from '@/components/KinetixSheet.vue';
import KinetixModal from '@/components/primitives/KinetixModal.vue';

/**
 * The shell's scroll contract. The regression this guards: the panel had no
 * bound of its own, so `scrollBody` was the ONLY thing between a long form and
 * content stranded off screen — a modal without it grew past the viewport with
 * its title and its footer actions unreachable, nothing left to scroll.
 *
 * Geometry lives in the browser E2E (scripts/e2e-modal-scroll.mjs); this spec
 * pins the DOM contract that produces it, in CI, without a browser.
 */
const i18n = createI18n({
    legacy: false,
    locale: 'en',
    missingWarn: false,
    fallbackWarn: false,
    messages: { en: { kinetix: { close: 'Close' } } },
});

const mountModal = (props: Record<string, unknown> = {}) =>
    mount(KinetixModal, {
        attachTo: document.body,
        props: { open: true, title: 'Long form', ...props },
        slots: { default: '<input class="kx-field" />' },
        global: { plugins: [i18n] },
    });

const dialog = () =>
    document.body.querySelector('[role="dialog"]') as HTMLElement;
const panel = () =>
    document.body.querySelector(
        '[role="dialog"] [tabindex="-1"]',
    ) as HTMLElement;
const scrollAreas = () =>
    document.body.querySelectorAll('[data-slot="scroll-area-viewport"]');

describe('KinetixModal — the shell is always bounded', () => {
    afterEach(() => {
        document.body.innerHTML = '';
    });

    it('scrolls the WRAPPER, so a panel taller than the viewport stays reachable', async () => {
        const w = mountModal();
        await w.vm.$nextTick();

        expect(dialog().className).toContain('overflow-y-auto');
        // Without `min-h-full` on the centering row, a wrapper that scrolls
        // clips a centered panel at the top instead of scrolling to it.
        const row = dialog().firstElementChild as HTMLElement;
        expect(row.className).toContain('min-h-full');
        expect(row.className).toContain('items-center');
        w.unmount();
    });

    it('keeps the first line of the header clear of the close button', async () => {
        const w = mountModal({ description: 'Sixteen fields' });
        await w.vm.$nextTick();
        const title = () => panel().querySelector('h2');
        const description = () => panel().querySelector('p') as HTMLElement;

        // Both sides while the title is centered, the right one from sm.
        expect(title()?.className).toContain('px-6 sm:pl-0');
        expect(description().className).not.toContain('px-6');

        await w.setProps({ title: null });
        expect(description().className).toContain('px-6 sm:pl-0');

        await w.setProps({ title: 'Long form', showCloseButton: false });
        expect(title()?.className).not.toContain('px-6');
        w.unmount();
    });

    it('dismisses on the overlay row, not on the panel', async () => {
        const w = mountModal();
        await w.vm.$nextTick();

        (panel().querySelector('.kx-field') as HTMLElement).click();
        expect(w.emitted('update:open')).toBeFalsy();

        (dialog().firstElementChild as HTMLElement).click();
        expect(w.emitted('update:open')?.[0]).toEqual([false]);
        w.unmount();
    });

    it('keeps the whole panel in flow by default — no clipped body', async () => {
        const w = mountModal();
        await w.vm.$nextTick();

        expect(panel().className).not.toContain('max-h-');
        // Nothing clips: an in-flow dropdown inside the body can still escape.
        expect(scrollAreas().length).toBe(0);
        expect(document.body.querySelector('.kx-field')).not.toBeNull();
        w.unmount();
    });

    it('scrollBody bounds the panel and scrolls the body in a shadcn ScrollArea', async () => {
        const w = mountModal({ scrollBody: true });
        await w.vm.$nextTick();

        expect(panel().className).toContain('max-h-[calc(100dvh-2rem)]');
        expect(panel().className).toContain(
            'grid-rows-[auto_minmax(0,1fr)_auto]',
        );

        const viewport = scrollAreas()[0] as HTMLElement;
        expect(viewport).toBeTruthy();
        expect(viewport.querySelector('.kx-field')).not.toBeNull();
        // The overlay bar rides in the panel's padding gutter, not on the
        // fields — the reka viewport hides the native scrollbar.
        expect(
            (viewport.closest('[data-slot="scroll-area"]') as HTMLElement)
                .className,
        ).toContain('-mr-4');
        // The viewport clips its overflow: the inset keeps the fields' borders
        // and focus rings inside it, and the negative margins line them up.
        expect(viewport.className).toContain('p-1');
        expect(
            (viewport.closest('[data-slot="scroll-area"]') as HTMLElement)
                .className,
        ).toEqual(expect.stringContaining('-ml-1'));
        w.unmount();
    });

    it('scrollBody keeps absolutely positioned helpers from making the wrapper scroll', async () => {
        const w = mountModal({ scrollBody: true, placement: 'top' });
        await w.vm.$nextTick();

        // An sr-only hint or a hidden native select takes the nearest
        // positioned ancestor as containing block: the viewport has to be it,
        // or the helper escapes the viewport's clipping, overflows the panel
        // and the wrapper scrolls the whole panel off screen.
        const viewport = scrollAreas()[0] as HTMLElement;
        expect(viewport.className.split(' ')).toContain('relative');
        // Defense in depth: the bounded panel clips whatever still spills.
        expect(panel().className.split(' ')).toContain('overflow-hidden');
        w.unmount();
    });

    it('a bare fullscreen panel does not clip: its body may rely on the wrapper', async () => {
        const w = mountModal({ fullscreen: true });
        await w.vm.$nextTick();

        expect(panel().className.split(' ')).not.toContain('overflow-hidden');
        w.unmount();
    });

    it('contentScroll pins header and footer but lets the content own its scroller', async () => {
        const w = mountModal({ contentScroll: true, placement: 'top' });
        await w.vm.$nextTick();

        expect(panel().className).toContain(
            'grid-rows-[auto_minmax(0,1fr)_auto]',
        );
        // Bounded only where the content keeps useful room; a short viewport
        // scrolls the whole panel instead of squeezing the content.
        expect(panel().className).toContain(
            '[@media(min-height:40rem)]:max-h-[calc(100dvh-2rem)]',
        );
        expect(panel().className).toContain(
            '[@media(min-height:40rem)]:sm:max-h-[calc(90dvh-1rem)]',
        );
        expect(panel().className.split(' ')).not.toContain(
            'max-h-[calc(100dvh-2rem)]',
        );
        // No ScrollArea: the body is a shrinkable flex column the content
        // fills (a `min-h-0 flex-1 overflow-auto` child scrolls).
        expect(scrollAreas().length).toBe(0);
        const body = (document.body.querySelector('.kx-field') as HTMLElement)
            .parentElement as HTMLElement;
        expect(body.className).toContain('min-h-0');
        expect(body.className).toContain('flex-col');
        w.unmount();
    });

    it('centers the panel by default — the shadcn dialog', async () => {
        const w = mountModal({ scrollBody: true });
        await w.vm.$nextTick();

        const row = dialog().firstElementChild as HTMLElement;
        expect(row.className).toContain('items-center');
        expect(row.className).not.toContain('sm:items-start');
        expect(panel().className).not.toContain('sm:max-h-[calc(90dvh-1rem)]');
        w.unmount();
    });

    it('placement="top" anchors the panel near the top on ≥sm and shrinks a pinned panel by the same offset', async () => {
        const w = mountModal({ scrollBody: true, placement: 'top' });
        await w.vm.$nextTick();

        const row = dialog().firstElementChild as HTMLElement;
        // Mobile keeps the centered row; ≥sm anchors it 10vh from the top.
        expect(row.className).toContain('items-center');
        expect(row.className).toContain('sm:items-start');
        expect(row.className).toContain('sm:pt-[10vh]');
        // The offset comes out of the panel's height budget, or the pinned
        // footer would drop below the fold and the wrapper would scroll.
        expect(panel().className).toContain('max-h-[calc(100dvh-2rem)]');
        expect(panel().className).toContain('sm:max-h-[calc(90dvh-1rem)]');
        w.unmount();
    });

    it('fullscreen ignores placement', async () => {
        const w = mountModal({ fullscreen: true, placement: 'top' });
        await w.vm.$nextTick();

        const row = dialog().firstElementChild as HTMLElement;
        expect(row.className).not.toContain('sm:items-start');
        w.unmount();
    });
});

describe('KinetixSheet — the body is the scroller', () => {
    afterEach(() => {
        document.body.innerHTML = '';
    });

    it('pins the header and footer and scrolls the body in a ScrollArea', async () => {
        const w = mount(KinetixSheet, {
            attachTo: document.body,
            props: { open: true, title: 'Long form' },
            slots: {
                default: '<input class="kx-field" />',
                footer: '<button type="submit">Save</button>',
            },
            global: { plugins: [i18n] },
        });
        await w.vm.$nextTick();

        const sheetPanel = document.body.querySelector(
            '[role="dialog"] [tabindex="-1"]',
        ) as HTMLElement;
        // The panel itself must NOT scroll — that scrolls the footer away.
        expect(sheetPanel.className).toContain('overflow-hidden');
        expect(sheetPanel.className).not.toContain('overflow-y-auto');

        const viewport = document.body.querySelector(
            '[data-slot="scroll-area-viewport"]',
        ) as HTMLElement;
        expect(viewport.querySelector('.kx-field')).not.toBeNull();
        expect(viewport.querySelector('button[type="submit"]')).toBeNull();
        w.unmount();
    });
});
