import { flushPromises, mount } from '@vue/test-utils';
import { defineComponent, h, nextTick } from 'vue';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { createI18n } from 'vue-i18n';

const pageProps = {
    kinetix_presence: { enabled: true, channel: 'kinetix-presence' },
};
vi.mock('@inertiajs/vue3', () => ({ usePage: () => ({ props: pageProps }) }));

// Fake presence channel that records here/joining/leaving callbacks so tests
// can drive membership changes.
const cb: Record<string, (...a: any[]) => void> = {};
const fakeChannel = {
    here(fn: (list: unknown[]) => void) {
        cb.here = fn;
        return fakeChannel;
    },
    joining(fn: (u: unknown) => void) {
        cb.joining = fn;
        return fakeChannel;
    },
    leaving(fn: (u: unknown) => void) {
        cb.leaving = fn;
        return fakeChannel;
    },
};
const leaveMock = vi.fn();
const joinMock = vi.fn(async () => ({
    channel: fakeChannel,
    release: leaveMock,
}));
vi.mock('@/composables/kinetixEcho', () => ({
    joinKinetixPresence: (name: string) => joinMock(name),
}));

import KinetixOnlineUsers from '@/components/KinetixOnlineUsers.vue';
import { useKinetixPresence } from '@/composables/useKinetixPresence';

const i18n = createI18n({
    legacy: false,
    locale: 'en',
    missingWarn: false,
    missing: (_l: string, key: string) => key,
    messages: { en: { kinetix: { presence_online: '{count} online' } } },
});

beforeEach(() => {
    delete cb.here;
    delete cb.joining;
    delete cb.leaving;
    leaveMock.mockReset();
    joinMock.mockClear();
});

const Harness = defineComponent({
    setup(_, { expose }) {
        expose(useKinetixPresence());
        return () => h('div');
    },
});
const mountComposable = () => mount(Harness, { global: { plugins: [i18n] } });

describe('useKinetixPresence', () => {
    it('tracks here / joining / leaving membership', async () => {
        const vm = mountComposable().vm as any;
        await flushPromises();

        expect(joinMock).toHaveBeenCalledWith('kinetix-presence');

        cb.here([
            { id: 1, name: 'Ada', avatar: null },
            { id: 2, name: 'Grace', avatar: null },
        ]);
        expect(vm.count).toBe(2);
        expect(vm.isOnline(1)).toBe(true);

        cb.joining({ id: 3, name: 'Linus', avatar: null });
        expect(vm.count).toBe(3);
        expect(vm.isOnline('3')).toBe(true);

        cb.leaving({ id: 1, name: 'Ada', avatar: null });
        expect(vm.count).toBe(2);
        expect(vm.isOnline(1)).toBe(false);
    });

    it('releases the channel on unmount', async () => {
        const wrapper = mountComposable();
        await flushPromises();

        wrapper.unmount();
        expect(leaveMock).toHaveBeenCalledTimes(1);
    });

    it('releases a join that resolves after unmount', async () => {
        const wrapper = mountComposable();
        wrapper.unmount();
        await flushPromises();

        expect(leaveMock).toHaveBeenCalledTimes(1);
        expect(cb.here).toBeUndefined();
    });

    it('stays empty when Echo is not configured', async () => {
        joinMock.mockResolvedValueOnce(null as never);
        const vm = mountComposable().vm as any;
        await flushPromises();

        expect(vm.count).toBe(0);
    });
});

describe('KinetixOnlineUsers', () => {
    it('renders a facepile with overflow and count', async () => {
        const w = mount(KinetixOnlineUsers, {
            props: { max: 2 },
            global: { plugins: [i18n] },
        });
        await flushPromises();

        cb.here([
            { id: 1, name: 'Ada Lovelace', avatar: null },
            { id: 2, name: 'Grace Hopper', avatar: null },
            { id: 3, name: 'Linus Torvalds', avatar: null },
        ]);
        await nextTick();

        // Initials for the first two, "+1" overflow, and the count label.
        expect(w.text()).toContain('AL');
        expect(w.text()).toContain('+1');
        expect(w.text()).toContain('3 online');
        // A label on a bare div is ignored by screen readers.
        expect(w.attributes('role')).toBe('group');
        expect(w.attributes('aria-label')).toBe('3 online');
    });
});
