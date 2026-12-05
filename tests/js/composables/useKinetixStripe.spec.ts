import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { defineComponent } from 'vue';
import { createI18n } from 'vue-i18n';
import { loadStripe } from '@stripe/stripe-js';
import { useKinetixStripe } from '@/composables/useKinetixStripe';

vi.mock('@stripe/stripe-js', () => ({
    loadStripe: vi.fn().mockResolvedValue(null),
}));

const UNAVAILABLE =
    "We couldn't load the payment form. Reload the page or try again later.";

const i18n = createI18n({
    legacy: false,
    locale: 'en',
    missingWarn: false,
    messages: {
        en: {
            kinetix: {
                billing_payment_unavailable: UNAVAILABLE,
                billing_card_error:
                    'The card could not be saved. Check the details and try again.',
            },
        },
    },
});

function mountHarness() {
    return mount(makeHarness(), { global: { plugins: [i18n] } });
}

interface FakeElement {
    type: string;
    opts: any;
    handlers: Record<string, () => void>;
    on: (event: string, cb: () => void) => void;
    mount: ReturnType<typeof vi.fn>;
    update: ReturnType<typeof vi.fn>;
    unmount: ReturnType<typeof vi.fn>;
    destroy: ReturnType<typeof vi.fn>;
}

const created: FakeElement[] = [];
const confirmCardSetup = vi.fn();

function installFakeStripe(): void {
    (window as any).Stripe = () => ({
        elements: () => ({
            create: (type: string, opts: any): FakeElement => {
                const element: FakeElement = {
                    type,
                    opts,
                    handlers: {},
                    on(event, cb) {
                        this.handlers[event] = cb;
                    },
                    mount: vi.fn(),
                    update: vi.fn(),
                    unmount: vi.fn(),
                    destroy: vi.fn(),
                };
                created.push(element);

                return element;
            },
        }),
        confirmCardSetup,
    });
}

function makeHarness() {
    return defineComponent({
        setup(_, { expose }) {
            const stripe = useKinetixStripe({ publishableKey: 'pk_test_123' });
            expose(stripe);

            return () => null;
        },
    });
}

describe('useKinetixStripe', () => {
    beforeEach(() => {
        created.length = 0;
        confirmCardSetup.mockReset();
        document.documentElement.className = '';
        document.documentElement.style.setProperty(
            '--foreground',
            '240 10% 3.9%',
        );
        document.documentElement.style.setProperty(
            '--muted-foreground',
            '240 5% 64.9%',
        );
        document.documentElement.style.setProperty(
            '--destructive',
            '0 72% 50%',
        );
        installFakeStripe();
    });

    afterEach(() => {
        delete (window as any).Stripe;
    });

    it('creates a card element styled from shadcn tokens', async () => {
        const wrapper = mountHarness();
        const node = document.createElement('div');

        await (wrapper.vm as any).mount(node);
        await flushPromises();

        expect(created).toHaveLength(1);
        expect(created[0].type).toBe('card');
        expect(typeof created[0].opts.style.base.color).toBe('string');
        expect(created[0].opts.style.base.color.length).toBeGreaterThan(0);
        expect(created[0].mount).toHaveBeenCalledWith(node);
    });

    it('re-applies the style when the theme class toggles', async () => {
        const wrapper = mountHarness();
        await (wrapper.vm as any).mount(document.createElement('div'));
        await flushPromises();

        // Simulate a dark-mode toggle on <html>.
        document.documentElement.style.setProperty('--foreground', '0 0% 98%');
        document.documentElement.classList.add('dark');
        await new Promise((resolve) => setTimeout(resolve, 0));

        expect(created[0].update).toHaveBeenCalled();
        expect(created[0].update.mock.calls[0][0]).toHaveProperty('style');
    });

    it('returns the payment method id from confirmCardSetup', async () => {
        confirmCardSetup.mockResolvedValue({
            setupIntent: { payment_method: 'pm_abc' },
        });

        const wrapper = mountHarness();
        await (wrapper.vm as any).mount(document.createElement('div'));

        const result = await (wrapper.vm as any).confirmCardSetup(
            'seti_secret',
        );

        expect(result).toEqual({ paymentMethodId: 'pm_abc', error: null });
    });

    it('surfaces Stripe errors from confirmCardSetup', async () => {
        confirmCardSetup.mockResolvedValue({
            error: { message: 'Card declined.' },
        });

        const wrapper = mountHarness();
        await (wrapper.vm as any).mount(document.createElement('div'));

        const result = await (wrapper.vm as any).confirmCardSetup(
            'seti_secret',
        );

        expect(result.paymentMethodId).toBeNull();
        expect(result.error).toBe('Card declined.');
    });

    it('tears down the element and observer on unmount (no leaks)', async () => {
        const wrapper = mountHarness();
        await (wrapper.vm as any).mount(document.createElement('div'));
        await flushPromises();

        const element = created[0];
        wrapper.unmount();

        expect(element.unmount).toHaveBeenCalled();
        expect(element.destroy).toHaveBeenCalled();
    });

    it('shows a translated message and logs the cause when Stripe.js cannot load', async () => {
        delete (window as any).Stripe;
        const cause = new Error('Failed to load Stripe.js');
        vi.mocked(loadStripe).mockRejectedValueOnce(cause);
        const consoleError = vi
            .spyOn(console, 'error')
            .mockImplementation(() => {});

        const wrapper = mountHarness();
        await (wrapper.vm as any).mount(document.createElement('div'));
        await flushPromises();

        expect((wrapper.vm as any).error).toBe(UNAVAILABLE);
        expect(created).toHaveLength(0);
        expect(consoleError).toHaveBeenCalledTimes(1);
        expect(consoleError.mock.calls[0][0]).toContain(
            'https://js.stripe.com',
        );
        expect(consoleError.mock.calls[0][1]).toBe(cause);

        consoleError.mockRestore();
    });

    it('logs when loadStripe resolves to nothing', async () => {
        delete (window as any).Stripe;
        const consoleError = vi
            .spyOn(console, 'error')
            .mockImplementation(() => {});

        const wrapper = mountHarness();
        await (wrapper.vm as any).mount(document.createElement('div'));
        await flushPromises();

        expect((wrapper.vm as any).error).toBe(UNAVAILABLE);
        expect(consoleError).toHaveBeenCalledTimes(1);
        expect(consoleError.mock.calls[0][1]).toBeInstanceOf(Error);

        consoleError.mockRestore();
    });

    it('answers in the reader language when confirming before the card loaded', async () => {
        delete (window as any).Stripe;

        const wrapper = mountHarness();
        const result = await (wrapper.vm as any).confirmCardSetup(
            'seti_secret',
        );

        expect(result).toEqual({ paymentMethodId: null, error: UNAVAILABLE });
    });
});
