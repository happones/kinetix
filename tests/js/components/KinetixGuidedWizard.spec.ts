import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h, nextTick, reactive } from 'vue';
import { createI18n } from 'vue-i18n';

vi.mock('@inertiajs/vue3', () => ({ usePage: () => ({ props: {} }) }));

import KinetixForm from '@/components/KinetixForm.vue';
import KinetixFormWizard from '@/components/KinetixFormWizard.vue';
import KinetixSetupPage from '@/components/KinetixSetupPage.vue';
import KinetixWizard from '@/components/KinetixWizard.vue';
import KinetixWizardReview from '@/components/KinetixWizardReview.vue';

const i18n = createI18n({
    legacy: false,
    locale: 'en',
    missingWarn: false,
    fallbackWarn: false,
    messages: {
        en: {
            kinetix: {
                wizard_step_of: 'Step {current} of {total}',
                wizard_answer_required: 'Answer this',
                wizard_continue: 'Continue',
                wizard_finish: 'Finish',
                wizard_save_change: 'Save change',
                wizard_review_change_item: 'Change {item}',
                wizard_review_empty: 'Left for later',
            },
        },
    },
});
const global = { plugins: [i18n] };

const CONTINUE = '[data-test=wizard-continue]';
const SKIP = '[data-test=wizard-skip]';
const BACK = '[data-test=wizard-back]';
const LINE = '[role=progressbar]';

let mounted: { unmount: () => void } | null = null;

afterEach(() => {
    mounted?.unmount();
    mounted = null;
    document.body.innerHTML = '';
});

const steps = (extra: Record<string, unknown>[] = []) =>
    ['type', 'team', 'details', 'review'].map((key, i) => ({
        key,
        label: `Question ${key}`,
        ...extra[i],
    }));

const mountWizard = (props: Record<string, unknown> = {}, slots = {}) => {
    const w = mount(KinetixWizard, {
        props: { steps: steps(), variant: 'guided', ...props },
        slots: { default: () => h('p', 'content'), ...slots },
        global,
        attachTo: document.body,
    });
    mounted = w;

    return w;
};

const press = async (w: any, selector: string) => {
    await w.find(selector).trigger('click');
    await flushPromises();
};

describe('KinetixWizard — guided', () => {
    it('shows one question at a time, with no step numbers on screen', async () => {
        const w = mountWizard();

        expect(w.find('h2').text()).toBe('Question type');
        expect(w.text()).not.toMatch(/\d/);
        expect(w.find(BACK).exists()).toBe(false);

        await press(w, CONTINUE);

        expect(w.find('h2').text()).toBe('Question team');
        expect(w.find(BACK).exists()).toBe(true);
        expect(w.find(LINE).attributes('aria-valuetext')).toBe('Step 2 of 4');
    });

    it('is never at 100% before the last button, and can hide its line', async () => {
        const w = mountWizard({ step: 3 });

        expect(w.find(LINE).attributes('aria-valuenow')).toBe('80');
        expect(w.find(CONTINUE).text()).toBe('Finish');

        await w.setProps({ progressLine: false });

        expect(w.find(LINE).exists()).toBe(false);
    });

    it('moves the focus to the question, but not away from the rest of the page', async () => {
        const w = mountWizard({ step: 0 });

        await press(w, CONTINUE);
        expect(document.activeElement).toBe(w.find('h2').element);

        const outside = document.body.appendChild(
            document.createElement('button'),
        );
        outside.focus();
        await w.setProps({ step: 3 });

        expect(w.find('h2').text()).toBe('Question review');
        expect(document.activeElement).toBe(outside);
    });

    it('offers a skip only where the step allows it, past the guard', async () => {
        const beforeNext = vi.fn(() => false);
        const w = mountWizard({
            steps: steps([{}, { skippable: true }]),
            step: 1,
            beforeNext,
        });

        await press(w, SKIP);

        expect(beforeNext).not.toHaveBeenCalled();
        expect(w.emitted('skip')).toEqual([[1]]);
        expect(w.find('h2').text()).toBe('Question details');
        expect(w.find(SKIP).exists()).toBe(false);
    });

    it('finishes when the last step is skipped', async () => {
        const w = mountWizard({
            steps: steps([{}, {}, {}, { skippable: true }]),
            step: 3,
        });

        await press(w, SKIP);

        expect(w.emitted('finish')).toHaveLength(1);
    });

    it('passes over a hidden step both ways, and does not count it', async () => {
        const w = mountWizard({ steps: steps([{}, { hidden: true }]) });

        await press(w, CONTINUE);

        expect(w.find('h2').text()).toBe('Question details');
        expect(w.find(LINE).attributes('aria-valuetext')).toBe('Step 2 of 3');

        await press(w, BACK);

        expect(w.find('h2').text()).toBe('Question type');
    });

    it('never opens on a hidden step', async () => {
        const w = mountWizard({
            steps: steps([{}, { hidden: true }, {}, { hidden: true }]),
            step: 1,
        });
        expect(w.find('h2').text()).toBe('Question details');

        await w.setProps({ step: 3 });
        expect(w.find('h2').text()).toBe('Question details');
        expect(w.emitted('finish')).toBeUndefined();
    });

    it('opens a step from the review and comes back to it', async () => {
        const w = mountWizard(
            { step: 3 },
            {
                review: ({ edit }: { edit: (key: string) => void }) =>
                    h(KinetixWizardReview, {
                        items: [
                            { key: 'type', label: 'Type', value: 'Store' },
                            { key: 'team', label: 'Team', value: '' },
                        ],
                        onEdit: edit,
                    }),
            },
        );

        expect(w.find('dl').text()).toContain('Left for later');

        await press(w, '[aria-label="Change Type"]');
        expect(w.find('h2').text()).toBe('Question type');
        expect(w.find(CONTINUE).text()).toBe('Save change');
        expect(w.find(BACK).exists()).toBe(true);

        await press(w, CONTINUE);
        expect(w.find('h2').text()).toBe('Question review');
        expect(w.find(CONTINUE).text()).toBe('Finish');
    });

    it('stops at a step the changed answer brought in, on the way back', async () => {
        const answers = reactive({ alone: true });
        const Host = defineComponent({
            setup: () => () =>
                h(
                    KinetixWizard,
                    {
                        variant: 'guided',
                        step: 3,
                        steps: steps([{}, { hidden: answers.alone }]),
                    },
                    {
                        review: ({ edit }: any) =>
                            h('button', {
                                id: 'edit',
                                onClick: () => edit('type'),
                            }),
                    },
                ),
        });
        const w = mount(Host, { global, attachTo: document.body });
        mounted = w;

        await press(w, '#edit');
        answers.alone = false;
        await nextTick();
        await press(w, CONTINUE);
        expect(w.find('h2').text()).toBe('Question team');

        await press(w, CONTINUE);
        expect(w.find('h2').text()).toBe('Question review');
    });

    it('locks every button while busy', async () => {
        const w = mountWizard({
            steps: steps([{}, { skippable: true }]),
            step: 1,
            busy: true,
        });

        for (const selector of [CONTINUE, SKIP, BACK]) {
            expect(w.find(selector).attributes('disabled')).toBeDefined();
        }
    });

    it('takes Enter in a text input as the main button, and nowhere else', async () => {
        const w = mountWizard(
            {},
            {
                default: () => [
                    h('input', { id: 'text', type: 'text' }),
                    h('textarea', { id: 'area' }),
                    h('input', {
                        id: 'open',
                        type: 'text',
                        'aria-expanded': 'true',
                    }),
                    h('form', [h('input', { id: 'own', type: 'text' })]),
                ],
            },
        );

        for (const id of ['#area', '#open', '#own']) {
            await w.find(id).trigger('keydown', { key: 'Enter' });
            await flushPromises();
            expect(w.find('h2').text()).toBe('Question type');
        }

        await w.find('#text').trigger('keydown', { key: 'Enter' });
        await flushPromises();
        expect(w.find('h2').text()).toBe('Question team');
    });

    it('hands the arrow and the line to the setup page around it', async () => {
        const w = mount(KinetixSetupPage, {
            props: { title: 'Set up' },
            slots: {
                default: () =>
                    h(KinetixWizard, { steps: steps(), variant: 'guided' }),
                exit: () => h('a', { href: '/later' }, 'Leave'),
            },
            global,
            attachTo: document.body,
        });
        mounted = w;
        await nextTick();

        expect(w.findAll(LINE)).toHaveLength(1);
        expect(w.find('header').find(LINE).exists()).toBe(true);
        expect(w.find('h1').text()).toBe('Question type');

        await press(w, CONTINUE);
        await press(w, `header ${BACK}`);

        expect(w.find('h1').text()).toBe('Question type');
        // Focus was on the header's arrow, still inside the setup page.
        expect(document.activeElement).toBe(w.find('h1').element);
    });

    it('leaves the other variants alone', async () => {
        const w = mountWizard({
            variant: 'simple',
            steps: steps([{}, { hidden: true, skippable: true }]),
        });

        await w
            .findAll('button')
            .find((b) => b.text().includes('wizard_next'))!
            .trigger('click');
        await flushPromises();

        expect(w.emitted('step-change')).toEqual([[1]]);
        expect(w.find(SKIP).exists()).toBe(false);
    });
});

const field = (name: string, extra: Record<string, unknown> = {}) => ({
    type: 'text-input',
    name,
    label: name,
    columnSpan: 1,
    ...extra,
});

const step = (heading: string, schema: any[], extra = {}) => ({
    type: 'wizard-step',
    heading,
    urlKey: heading,
    schema,
    ...extra,
});

const formWith = (schema: any[], data: Record<string, unknown>) => ({
    schema: [{ type: 'wizard', variant: 'guided', schema }],
    data,
    rules: {},
    operation: 'create',
});

const mountForm = async (form: any, props: Record<string, unknown> = {}) => {
    const w = mount(KinetixForm, {
        props: { form, ...props },
        global,
        attachTo: document.body,
    });
    mounted = w;
    // The wizard is a lazy field type.
    await vi.waitFor(() =>
        expect(w.findComponent(KinetixFormWizard).exists()).toBe(true),
    );
    await flushPromises();

    return w;
};

describe('KinetixFormWizard — guided', () => {
    it('says what is missing, and stops saying it once answered', async () => {
        const w = await mountForm(
            formWith([step('one', [field('name', { isRequired: true })])], {
                name: '',
            }),
        );

        await press(w, CONTINUE);
        expect(w.find('[role=alert]').text()).toBe('Answer this');
        expect(w.emitted('submit')).toBeUndefined();

        await w.find('#name').setValue('Acme');
        expect(w.find('[role=alert]').exists()).toBe(false);
    });

    it('submits the form from its last button, and there is no other', async () => {
        const w = await mountForm(
            formWith([step('one', [field('name')])], { name: 'Acme' }),
        );

        expect(w.find('button[type=submit]').exists()).toBe(false);

        await press(w, CONTINUE);
        expect(w.emitted('submit')).toEqual([[{ name: 'Acme' }]]);

        await w.setProps({ processing: true });
        expect(w.find(CONTINUE).attributes('disabled')).toBeDefined();
    });

    it('puts a skipped step back as the form opened it', async () => {
        const w = await mountForm(
            formWith(
                [
                    step('one', [field('invite')], { isSkippable: true }),
                    step('two', [field('name')]),
                ],
                { invite: 'stored@acme.test', name: '' },
            ),
        );

        await w.find('#invite').setValue('half-typed');
        await press(w, SKIP);
        expect(w.find('h2').text()).toBe('two');

        await press(w, CONTINUE);
        expect(w.emitted('submit')![0][0]).toEqual({
            invite: 'stored@acme.test',
            name: '',
        });
    });

    it('goes back to what was saved, once the server sends it', async () => {
        const schema = [
            step('one', [field('invite')], { isSkippable: true }),
            step('two', [field('name')]),
        ];
        const w = await mountForm(formWith(schema, { invite: '', name: '' }));

        await w.setProps({ form: formWith(schema, { invite: 'saved@b.co' }) });
        await w.find('#invite').setValue('half-typed');
        await press(w, SKIP);
        await press(w, CONTINUE);

        expect(w.emitted('submit')![0][0]).toEqual({ invite: 'saved@b.co' });
    });

    it('offers no skip that would leave a required field empty', async () => {
        const schema = [
            step('one', [field('invite', { isRequired: true })], {
                isSkippable: true,
            }),
        ];

        const empty = await mountForm(formWith(schema, { invite: '' }));
        expect(empty.find(SKIP).exists()).toBe(false);
        empty.unmount();

        const stored = await mountForm(formWith(schema, { invite: 'a@b.co' }));
        expect(stored.find(SKIP).exists()).toBe(true);
    });

    it('passes over a step whose fields their conditions all hide', async () => {
        const team = field('invite', {
            conditions: {
                visible: { field: 'kind', operator: 'equals', value: 'team' },
            },
        });
        const schema = (extra: any[] = []) => [
            step('kind', [field('kind')]),
            step('team', [{ type: 'grid', schema: [team] }, ...extra]),
            step('last', [field('name')]),
        ];
        const data = { kind: 'solo', invite: '', name: '' };

        const w = await mountForm(formWith(schema(), data));
        await press(w, CONTINUE);
        expect(w.find('h2').text()).toBe('last');
        await press(w, BACK);
        await w.find('#kind').setValue('team');
        await press(w, CONTINUE);
        expect(w.find('h2').text()).toBe('team');
        w.unmount();

        // Text to read is still something to show.
        const text = await mountForm(
            formWith(schema([{ type: 'placeholder', content: 'Hi' }]), data),
        );
        await press(text, CONTINUE);
        expect(text.find('h2').text()).toBe('team');
    });
});
