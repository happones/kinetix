import { flushPromises, mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import { createI18n } from 'vue-i18n';
import { h } from 'vue';

const completeMock = vi.fn().mockResolvedValue(undefined);

vi.mock('@inertiajs/vue3', () => ({ usePage: () => ({ props: {} }) }));
vi.mock('@/composables/useKinetixWizard', () => ({
    useKinetixWizard: () => ({ complete: completeMock, status: vi.fn() }),
}));

import KinetixWizard from '@/components/KinetixWizard.vue';

const i18n = createI18n({
    legacy: false,
    locale: 'en',
    messages: {
        en: {
            kinetix: {
                wizard_next: 'Next',
                wizard_back: 'Back',
                wizard_finish: 'Finish',
                wizard_step_of: 'Step {current} of {total}',
            },
        },
    },
});

const steps = [
    { key: 'a', label: 'Account' },
    { key: 'b', label: 'Profile' },
];

const mountWizard = (props: Record<string, any> = {}) =>
    mount(KinetixWizard, {
        props: { steps, ...props },
        slots: {
            a: () => h('div', { id: 'panel-a' }, 'A content'),
            b: () => h('div', { id: 'panel-b' }, 'B content'),
        },
        global: { plugins: [i18n] },
    });

const nextButton = (w: any) =>
    w.findAll('button').find((b: any) => b.text() === 'Next');
const backButton = (w: any) =>
    w.findAll('button').find((b: any) => b.text() === 'Back');

describe('KinetixWizard', () => {
    it("shows the first step's slot content and advances on Next", async () => {
        const wrapper = mountWizard();

        expect(wrapper.find('#panel-a').exists()).toBe(true);
        expect(wrapper.find('#panel-b').exists()).toBe(false);

        await nextButton(wrapper)!.trigger('click');
        await wrapper.vm.$nextTick();

        expect(wrapper.find('#panel-b').exists()).toBe(true);
        expect(wrapper.emitted('step-change')?.[0]).toEqual([1]);
    });

    it('blocks advancing when beforeNext returns false', async () => {
        const wrapper = mountWizard({ beforeNext: () => false });

        await nextButton(wrapper)!.trigger('click');
        await wrapper.vm.$nextTick();

        // Still on the first step.
        expect(wrapper.find('#panel-a').exists()).toBe(true);
        expect(wrapper.emitted('step-change')).toBeUndefined();
    });

    it('emits finish and marks completion via slug on the last step', async () => {
        const wrapper = mountWizard({ slug: 'account-setup', step: 1 });

        // On the last step the primary button reads Finish.
        const finish = wrapper
            .findAll('button')
            .find((b) => b.text() === 'Finish');
        expect(finish).toBeTruthy();

        await finish!.trigger('click');
        await wrapper.vm.$nextTick();

        expect(completeMock).toHaveBeenCalledWith('account-setup');
        expect(wrapper.emitted('finish')).toBeTruthy();
    });

    it('Back is disabled on the first step', () => {
        const wrapper = mountWizard();
        expect(backButton(wrapper)!.attributes('disabled')).toBeDefined();
    });

    it('renders the simple variant with a step counter', () => {
        const wrapper = mountWizard({ variant: 'simple' });
        expect(wrapper.text()).toContain('Step 1 of 2');
    });

    it('renders a button per step for the panels variant', () => {
        const wrapper = mountWizard({ variant: 'panels' });
        // Two step pills + Back + Next.
        const labels = wrapper.findAll('button').map((b) => b.text());
        expect(labels.some((t) => t.includes('Account'))).toBe(true);
        expect(labels.some((t) => t.includes('Profile'))).toBe(true);
    });

    it('renders the official reka stepper by default', () => {
        const wrapper = mountWizard();
        // Reka StepperRoot defaults to a horizontal orientation.
        expect(wrapper.find('[data-orientation="horizontal"]').exists()).toBe(
            true,
        );
        expect(wrapper.text()).toContain('Account');
        expect(wrapper.text()).toContain('Profile');
    });

    it.each(['horizontal', 'vertical'])(
        'announces the step in the locale and hides the fixed English text (%s)',
        async (orientation) => {
            const es = createI18n({
                legacy: false,
                locale: 'es',
                messages: {
                    es: {
                        kinetix: {
                            wizard_next: 'Siguiente',
                            wizard_back: 'Atrás',
                            wizard_finish: 'Terminar',
                            wizard_step_of: 'Paso {current} de {total}',
                        },
                    },
                },
            });
            const wrapper = mount(KinetixWizard, {
                props: { steps, orientation, step: 1 },
                slots: {
                    a: () => h('div', 'A'),
                    b: () => h('div', 'B'),
                },
                global: { plugins: [es] },
            });

            const statuses = wrapper.findAll('[role="status"]');
            const visible = statuses.filter(
                (s) =>
                    !s.element.parentElement?.className.includes(
                        '[&>[role=status]]:hidden',
                    ),
            );
            const hidden = statuses.filter((s) =>
                s.element.parentElement?.className.includes(
                    '[&>[role=status]]:hidden',
                ),
            );

            expect(visible.map((s) => s.text())).toEqual(['Paso 2 de 2']);
            // Reka's own node stays in the DOM, hidden by the root's class.
            expect(hidden).toHaveLength(1);
            expect(hidden[0].text()).toMatch(/^Step 2 of/);
        },
    );

    it('supports a vertical stepper orientation', () => {
        const wrapper = mountWizard({ orientation: 'vertical' });
        expect(wrapper.find('[data-orientation="vertical"]').exists()).toBe(
            true,
        );
    });

    it('stretches the horizontal stepper full-width by default', () => {
        const wrapper = mountWizard();
        const root = wrapper.find('[data-orientation="horizontal"]');
        expect(root.classes()).toContain('w-full');
    });

    it('renders a compact, centered stepper when fullWidth is false', () => {
        const wrapper = mountWizard({ fullWidth: false });
        const root = wrapper.find('[data-orientation="horizontal"]');
        expect(root.classes()).not.toContain('w-full');
        expect(root.classes()).toContain('w-fit');
        expect(root.classes()).toContain('mx-auto');
    });

    it('defaults to the inline step layout (label hidden below sm:)', () => {
        const wrapper = mountWizard();
        expect(wrapper.text()).toContain('Account');
        // Inline wraps the label in a `sm:block hidden` span.
        expect(wrapper.html()).toContain('sm:block');
    });

    it('renders the stacked step layout with the label always visible', () => {
        const wrapper = mountWizard({ stepLayout: 'stacked' });
        expect(wrapper.text()).toContain('Account');
        expect(wrapper.text()).toContain('Profile');
        // Stacked never hides the label behind a breakpoint.
        expect(wrapper.html()).not.toContain('sm:block');
    });

    it('renders the tooltip step layout with the label as an aria-label, not visible text', () => {
        const wrapper = mountWizard({ stepLayout: 'tooltip' });
        // The label isn't rendered as visible text (the tooltip is closed by default)...
        expect(wrapper.text()).not.toContain('Account');
        expect(wrapper.text()).not.toContain('Profile');
        // ...but it's still available to assistive tech via aria-label.
        const trigger = wrapper
            .findAll('button')
            .find((b) => b.attributes('aria-label') === 'Account');
        expect(trigger).toBeTruthy();
    });

    it('applies a per-step color to its indicator once active/complete', () => {
        const wrapper = mountWizard({
            steps: [
                { key: 'a', label: 'Account', color: 'success' },
                { key: 'b', label: 'Profile' },
            ],
        });

        // Step "a" is active (index 0) and colored — solid success fill.
        expect(wrapper.html()).toContain('bg-success');
    });

    it('leaves an upcoming step neutral regardless of its configured color', () => {
        const wrapper = mountWizard({
            steps: [
                { key: 'a', label: 'Account' },
                { key: 'b', label: 'Profile', color: 'danger' },
            ],
        });

        // Step "b" is upcoming — its color must not leak into the neutral state.
        expect(wrapper.html()).not.toContain('bg-destructive');
    });

    it('marks errored steps destructive on the indicator', () => {
        const wrapper = mountWizard({ errorSteps: [1] });
        expect(wrapper.html()).toContain('bg-destructive');
    });

    it('keeps an errored step navigable even under linear gating', async () => {
        // Step 1 is unreached (linear default) so normally locked, but it holds
        // an error — the user must be able to jump straight to it.
        const wrapper = mountWizard({ variant: 'panels', errorSteps: [1] });

        const profilePill = wrapper
            .findAll('button')
            .find((b) => b.text().includes('Profile'))!;
        expect(profilePill.attributes('disabled')).toBeUndefined();

        await profilePill.trigger('click');
        await wrapper.vm.$nextTick();

        expect(wrapper.find('#panel-b').exists()).toBe(true);
        expect(wrapper.emitted('step-change')?.at(-1)).toEqual([1]);
    });

    it('locks an unreached step with no error under linear gating', () => {
        const wrapper = mountWizard({ variant: 'panels' });
        const profilePill = wrapper
            .findAll('button')
            .find((b) => b.text().includes('Profile'))!;
        expect(profilePill.attributes('disabled')).toBeDefined();
    });

    // Same contract as the form Tabs/Wizard layouts: arriving errors reveal
    // the step that holds them instead of failing invisibly on another step.
    it('auto-jumps to the first errored step when validation errors arrive', async () => {
        const wrapper = mountWizard({ errorSteps: [] });
        expect(wrapper.find('#panel-a').exists()).toBe(true);

        await wrapper.setProps({ errorSteps: [1] });
        await wrapper.vm.$nextTick();

        expect(wrapper.find('#panel-b').exists()).toBe(true);
        expect(wrapper.emitted('step-change')?.at(-1)).toEqual([1]);
    });

    it('does not yank the user off a step that already holds an error', async () => {
        const wrapper = mountWizard({ errorSteps: [0] });
        expect(wrapper.find('#panel-a').exists()).toBe(true);

        // A new error appears on step 1 while step 0 still has one — stay put.
        await wrapper.setProps({ errorSteps: [0, 1] });
        await wrapper.vm.$nextTick();

        expect(wrapper.find('#panel-a').exists()).toBe(true);
    });

    // A host that saves on `finish` hands its request state back through
    // `busy`: the Finish button must stay locked until the save ends, or a
    // second click sends the form again.
    describe('busy (the host save state)', () => {
        const finishButton = (w: any) =>
            w.findAll('button').find((b: any) => b.text() === 'Finish');

        it('sends finish once while the host save is pending', async () => {
            const wrapper = mountWizard({ step: 1 });

            await finishButton(wrapper)!.trigger('click');
            await flushPromises();
            expect(wrapper.emitted('finish')).toHaveLength(1);

            // The handler started `form.post()`: processing is now true.
            await wrapper.setProps({ busy: true });

            expect(finishButton(wrapper)!.attributes('disabled')).toBeDefined();
            expect(finishButton(wrapper)!.attributes('aria-busy')).toBe('true');
            expect(backButton(wrapper)!.attributes('disabled')).toBeDefined();

            await finishButton(wrapper)!.trigger('click');
            await flushPromises();
            expect(wrapper.emitted('finish')).toHaveLength(1);

            // The save failed (validation): the user can finish again.
            await wrapper.setProps({ busy: false });
            expect(
                finishButton(wrapper)!.attributes('disabled'),
            ).toBeUndefined();

            await finishButton(wrapper)!.trigger('click');
            await flushPromises();
            expect(wrapper.emitted('finish')).toHaveLength(2);
        });

        it('ignores finish called from a custom actions bar while busy', async () => {
            let slotProps: any = null;
            const wrapper = mount(KinetixWizard, {
                props: { steps, step: 1, busy: true, slug: 'busy-setup' },
                slots: {
                    a: () => h('div', 'A'),
                    b: () => h('div', 'B'),
                    actions: (props: any) => {
                        slotProps = props;

                        return h('div');
                    },
                },
                global: { plugins: [i18n] },
            });

            expect(slotProps.busy).toBe(true);

            await slotProps.next();
            await slotProps.finish();
            await flushPromises();
            expect(wrapper.emitted('finish')).toBeUndefined();
            expect(completeMock).not.toHaveBeenCalledWith('busy-setup');

            slotProps.prev();
            await wrapper.vm.$nextTick();
            expect(wrapper.emitted('step-change')).toBeUndefined();
        });

        it('keeps the indicator from changing the step while busy', async () => {
            const wrapper = mountWizard({
                variant: 'panels',
                step: 1,
                busy: true,
            });

            await wrapper
                .findAll('button')
                .find((b) => b.text().includes('Account'))!
                .trigger('click');
            await wrapper.vm.$nextTick();

            expect(wrapper.find('#panel-b').exists()).toBe(true);
            expect(wrapper.emitted('step-change')).toBeUndefined();
        });

        it('shows the spinner on Next while the beforeNext guard runs', async () => {
            let release!: (ok: boolean) => void;
            const wrapper = mountWizard({
                beforeNext: () =>
                    new Promise<boolean>((resolve) => (release = resolve)),
            });

            await nextButton(wrapper)!.trigger('click');
            await wrapper.vm.$nextTick();
            expect(nextButton(wrapper)!.attributes('aria-busy')).toBe('true');

            release(true);
            await flushPromises();

            expect(wrapper.find('#panel-b').exists()).toBe(true);
            expect(
                nextButton(wrapper)?.attributes('aria-busy'),
            ).toBeUndefined();
        });
    });
});
