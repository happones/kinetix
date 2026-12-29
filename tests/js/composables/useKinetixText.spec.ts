import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import { defineComponent, h, nextTick } from 'vue';
import { createI18n } from 'vue-i18n';
import { useKinetixText } from '@/composables/useKinetixText';
import type { KinetixLabels } from '@/composables/useKinetixText';

const i18n = createI18n({
    legacy: false,
    locale: 'en',
    messages: { en: { kinetix: { hi: 'Hi {name}', bye: 'Bye' } } },
});

const Inner = defineComponent({
    props: { labels: { type: Object, default: null } },
    setup(props) {
        const { t } = useKinetixText(() => props.labels as KinetixLabels);

        return () =>
            h('i', `${t('kinetix.hi', { name: 'Ana' })}/${t('kinetix.bye')}`);
    },
});

const Leaf = defineComponent({
    setup() {
        const { t } = useKinetixText();

        return () => h('b', t('kinetix.bye'));
    },
});

const Outer = defineComponent({
    props: {
        labels: { type: Object, default: null },
        inner: { type: Object, default: null },
    },
    setup(props) {
        useKinetixText(() => props.labels as KinetixLabels);

        return () => h('div', [h(Inner, { labels: props.inner }), h(Leaf)]);
    },
});

const show = (props: Record<string, unknown> = {}) =>
    mount(Outer, { props, global: { plugins: [i18n] } });

describe('useKinetixText', () => {
    it("says Kinetix's texts without labels", () => {
        expect(show().text()).toBe('Hi Ana/ByeBye');
    });

    it('reaches the components inside, with the nearest labels first', async () => {
        const wrapper = show({
            labels: { hi: 'Hola {name} {other}', bye: 'Adiós' },
            inner: { bye: 'Chao', hi: undefined },
        });

        expect(wrapper.text()).toBe('Hola Ana {other}/ChaoAdiós');

        await wrapper.setProps({ labels: { bye: '' }, inner: null });
        await nextTick();
        expect(wrapper.text()).toBe('Hi Ana/');
    });
});
