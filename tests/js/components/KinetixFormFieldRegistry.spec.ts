import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, describe, expect, it } from 'vitest';
import { defineComponent, h } from 'vue';
import { createI18n } from 'vue-i18n';
import KinetixFormField from '@/components/Form/KinetixFormField.vue';
import TextInputField from '@/components/Form/fields/TextInputField.vue';
import {
    clearKinetixFormFields,
    registerKinetixFormField,
} from '@/components/Form/kinetixFormFieldRegistry';
import { kinetixFormFieldLoadersFor } from '@/components/Form/kinetixFormFieldLoaders';

const i18n = createI18n({ legacy: false, locale: 'en', messages: { en: {} } });

const Location = defineComponent({
    name: 'LocationField',
    props: {
        value: { type: Object, default: null },
        id: { type: String, default: null },
        config: { type: Object, default: null },
        disabled: { type: Boolean, default: false },
    },
    emits: ['update:value'],
    setup(props, { emit }) {
        return () =>
            h('button', {
                id: props.id,
                'data-zone': (props.config as { zone?: string } | null)?.zone,
                disabled: props.disabled,
                onClick: () => emit('update:value', { lat: 1 }),
            });
    },
});

const mountField = (comp: Record<string, unknown>, values = {}) =>
    mount(KinetixFormField, {
        props: { comp, values, errors: {} },
        global: { plugins: [i18n] },
    });

afterEach(clearKinetixFormFields);

describe('app field types', () => {
    it('renders a registered type with the field id, its config and the value contract', async () => {
        registerKinetixFormField('location', { component: Location });

        const wrapper = mountField({
            type: 'location',
            name: 'spot',
            fieldConfig: { zone: 'north' },
            isDisabled: false,
        });

        const button = wrapper.get('button');
        expect(button.attributes('id')).toContain('spot');
        expect(button.attributes('data-zone')).toBe('north');

        await button.trigger('click');
        expect(wrapper.emitted('update')?.[0]).toEqual([{ lat: 1 }]);
    });

    it('lets the app build the props, with the form values', () => {
        registerKinetixFormField('location', {
            component: Location,
            props: (field, values, id) => ({
                id: `${id}-x`,
                config: { zone: values.region },
                disabled: field.isDisabled,
            }),
        });

        const button = mountField(
            { type: 'location', name: 'spot', isDisabled: true },
            { region: 'south' },
        ).get('button');

        expect(button.attributes('id')).toMatch(/spot-x$/);
        expect(button.attributes('data-zone')).toBe('south');
        expect(button.attributes('disabled')).toBeDefined();
    });

    it('downloads a lazy field with the form and preloads it from the schema', async () => {
        registerKinetixFormField('location', {
            loader: async () => ({ default: Location }),
        });

        const needed = kinetixFormFieldLoadersFor([
            { type: 'section', schema: [{ type: 'location', name: 'spot' }] },
        ]);
        expect(needed.size).toBe(1);

        const wrapper = mountField({ type: 'location', name: 'spot' });
        await flushPromises();

        expect(wrapper.find('button').exists()).toBe(true);
    });

    it('never replaces a type Kinetix already has', () => {
        registerKinetixFormField('text-input', { component: Location });

        const wrapper = mountField({ type: 'text-input', name: 'title' });

        expect(wrapper.findComponent(TextInputField).exists()).toBe(true);
        expect(wrapper.findComponent(Location).exists()).toBe(false);
    });

    it('needs a component or a loader', () => {
        expect(() => registerKinetixFormField('empty', {})).toThrow();
    });
});
