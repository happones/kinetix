import { flushPromises, mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import KinetixActivityLog from '@/components/KinetixActivityLog.vue';
import { i18n } from './i18n';

const loadMock = vi.fn();
vi.mock('@/composables/useKinetixActivity', async () => {
    const { ref } = await import('vue');

    return {
        useKinetixActivity: () => ({ loading: ref(false), load: loadMock }),
    };
});

const entry = (
    changes: {
        old: Record<string, unknown>;
        attributes: Record<string, unknown>;
    },
    overrides: Record<string, unknown> = {},
) => ({
    id: 1,
    event: 'updated',
    description: null,
    causerName: 'Ada',
    causerId: 1,
    subjectType: 'product',
    subjectId: 7,
    changes,
    createdAt: '2026-10-14T19:59:21Z',
    eventLabel: null,
    ...overrides,
});

const noChanges = { old: {}, attributes: {} };

const mountWith = async (
    changes: Parameters<typeof entry>[0],
    overrides: Record<string, unknown> = {},
) => {
    loadMock.mockResolvedValueOnce({
        data: [entry(changes, overrides)],
        pagination: { current_page: 1, last_page: 1 },
    });

    const wrapper = mount(KinetixActivityLog, {
        global: { plugins: [i18n] },
    });
    await flushPromises();

    return wrapper;
};

describe('KinetixActivityLog', () => {
    it('says an empty value with a dash and JSON without escaped slashes', async () => {
        const wrapper = await mountWith({
            old: { gallery: null },
            attributes: {
                gallery:
                    '[{"path":"products\\/gallery\\/a.jpg","name":"a.jpg"}]',
            },
        });

        const line = wrapper.get('li li').text();
        expect(line).toBe(
            'gallery: — → [{"path":"products/gallery/a.jpg","name":"a.jpg"}]',
        );
        expect(line).not.toContain('\\/');
    });

    it('shortens a long value and keeps the whole one in its tooltip', async () => {
        const long = 'x'.repeat(200);
        const wrapper = await mountWith({
            old: { notes: 'short' },
            attributes: { notes: long },
        });

        const item = wrapper.get('li li');
        expect(item.text().length).toBeLessThan(120);
        expect(item.text()).toContain('…');
        expect(item.attributes('title')).toBe(`notes: short → ${long}`);
    });

    it('leaves a short change as it is, without a tooltip', async () => {
        const wrapper = await mountWith({
            old: { slug: 'old-slug' },
            attributes: { slug: 'new-slug' },
        });

        const item = wrapper.get('li li');
        expect(item.text()).toBe('slug: old-slug → new-slug');
        expect(item.attributes('title')).toBeUndefined();
    });

    it('names a restore and a force delete in the reader language', async () => {
        const restored = await mountWith(noChanges, { event: 'restored' });
        expect(restored.get('li').text()).toContain('Restored by Ada');

        const forced = await mountWith(noChanges, { event: 'forceDeleted' });
        expect(forced.get('li').text()).toContain('Permanently deleted');
    });

    it("prefers the app's own label and keeps an unknown event as it is", async () => {
        const labelled = await mountWith(noChanges, {
            event: 'approved',
            eventLabel: 'Aprobado',
        });
        expect(labelled.get('li').text()).toContain('Aprobado by Ada');

        const raw = await mountWith(noChanges, { event: 'approved' });
        expect(raw.get('li').text()).toContain('approved by Ada');
    });

    it('shows the description under the header', async () => {
        const wrapper = await mountWith(noChanges, {
            event: 'restored',
            description: 'Support fix: Ticket 42',
        });

        expect(wrapper.get('li p').text()).toBe('Support fix: Ticket 42');
    });

    it('hides a description that only repeats the event name', async () => {
        const wrapper = await mountWith(noChanges, { description: 'updated' });

        expect(wrapper.find('li p').exists()).toBe(false);
    });
});
