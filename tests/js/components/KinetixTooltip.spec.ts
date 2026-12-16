import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h, nextTick, ref } from 'vue';
import KinetixSharedTooltip from '@/components/primitives/KinetixSharedTooltip.vue';
import KinetixTooltip from '@/components/primitives/KinetixTooltip.vue';

const bubble = (): HTMLElement | null =>
    document.body.querySelector('[role="tooltip"]')?.parentElement ?? null;

/** What the bubble shows, without the copy kept for screen readers. */
const shown = (): string | undefined => {
    const copy = bubble()?.cloneNode(true) as HTMLElement | undefined;
    copy?.querySelector('[role="tooltip"]')?.remove();

    return copy?.textContent?.trim();
};

const pointer = (
    target: Element,
    type: string,
    pointerType = 'mouse',
): void => {
    const event = new Event(type, { bubbles: type !== 'pointerleave' });
    Object.assign(event, { pointerType });
    target.dispatchEvent(event);
};

const settle = async (ms: number): Promise<void> => {
    await vi.advanceTimersByTimeAsync(ms);
    await nextTick();
};

beforeEach(() => {
    vi.useFakeTimers();
});

afterEach(() => {
    vi.useRealTimers();
    document.body.innerHTML = '';
});

describe('KinetixTooltip', () => {
    const open = async (props: Record<string, unknown>) => {
        const w = mount(KinetixTooltip, {
            attachTo: document.body,
            props,
            slots: {
                default: '<button aria-label="Edit Supervisor">x</button>',
            },
        });

        pointer(w.get('button').element, 'pointermove');
        await settle(350);

        return w;
    };

    it('describes the control with its text', async () => {
        const w = await open({ text: 'Not published yet' });

        expect(shown()).toBe('Not published yet');
        const id = w.get('button').attributes('aria-describedby')!;
        expect(document.getElementById(id)?.textContent).toContain(
            'Not published yet',
        );
        w.unmount();
    });

    it('does not announce a label twice', async () => {
        const w = await open({ text: 'Edit', label: true });

        expect(shown()).toBe('Edit');
        const id = w.get('button').attributes('aria-describedby')!;
        expect(document.getElementById(id)?.textContent?.trim()).toBe('');
        expect(w.get('button').attributes('aria-label')).toBe(
            'Edit Supervisor',
        );
        w.unmount();
    });
});

describe('KinetixSharedTooltip', () => {
    const second = ref(true);

    const Rows = defineComponent({
        setup() {
            const root = ref<HTMLElement | null>(null);

            return () =>
                h('div', { ref: root }, [
                    h(KinetixSharedTooltip, { within: root.value }),
                    h('button', { id: 'a', 'data-kinetix-tooltip': 'Edit' }, [
                        h('svg'),
                    ]),
                    second.value
                        ? h('button', {
                              id: 'b',
                              'data-kinetix-tooltip': 'Delete',
                          })
                        : null,
                    h('button', { id: 'c' }, 'Plain'),
                ]);
        },
    });

    const rows = async () => {
        second.value = true;
        const w = mount(Rows, { attachTo: document.body });
        await nextTick();

        return w;
    };

    it('shows the hovered control, from the icon inside it, after a delay', async () => {
        const w = await rows();

        pointer(w.get('#a svg').element, 'pointerover');
        await settle(200);
        expect(bubble()).toBeNull();
        await settle(150);
        expect(shown()).toBe('Edit');

        // Already open: the next control's shows at once.
        pointer(w.get('#b').element, 'pointerover');
        await settle(0);
        expect(shown()).toBe('Delete');
        expect(document.querySelectorAll('[role="tooltip"]')).toHaveLength(1);
        w.unmount();
    });

    it('closes when the pointer leaves or the control is pressed', async () => {
        const w = await rows();

        pointer(w.get('#a').element, 'pointerover');
        await settle(350);
        pointer(w.get('#c').element, 'pointerover');
        await settle(200);
        expect(bubble()).toBeNull();

        pointer(w.get('#a').element, 'pointerover');
        await settle(350);
        expect(shown()).toBe('Edit');
        pointer(w.get('#a').element, 'pointerdown');
        await settle(50);
        expect(bubble()).toBeNull();
        w.unmount();
    });

    it('ignores touch, and pressing before the delay cancels it', async () => {
        const w = await rows();

        pointer(w.get('#a').element, 'pointerover', 'touch');
        await settle(400);
        expect(bubble()).toBeNull();

        pointer(w.get('#b').element, 'pointerover');
        await settle(100);
        pointer(w.get('#b').element, 'pointerdown');
        await settle(400);
        expect(bubble()).toBeNull();
        w.unmount();
    });

    it('does not open for a row that went away, and closes if it goes while open', async () => {
        const w = await rows();

        pointer(w.get('#b').element, 'pointerover');
        await settle(100);
        second.value = false;
        await settle(400);
        expect(bubble()).toBeNull();

        second.value = true;
        await nextTick();
        pointer(w.get('#b').element, 'pointerover');
        await settle(350);
        expect(shown()).toBe('Delete');
        second.value = false;
        await nextTick();
        pointer(document.body, 'pointermove');
        await settle(50);
        expect(bubble()).toBeNull();
        w.unmount();
    });

    it('stops listening when it unmounts', async () => {
        const w = await rows();
        const button = w.get('#a').element;

        w.unmount();
        document.body.append(button);
        pointer(button, 'pointerover');
        await settle(400);
        expect(bubble()).toBeNull();
    });
});
