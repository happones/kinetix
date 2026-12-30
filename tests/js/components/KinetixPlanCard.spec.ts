import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import { createI18n } from 'vue-i18n';

import KinetixPlanCard from '@/components/KinetixPlanCard.vue';
import type { KinetixPlanData } from '@/types/kinetix';

const i18n = createI18n({
    legacy: false,
    locale: 'en',
    missingWarn: false,
    fallbackWarn: false,
    messages: {
        en: {
            kinetix: {
                billing_featured: 'Popular',
                billing_upgrade: 'Upgrade',
                billing_switch_plan: 'Switch plan',
                billing_per_month: '/ month',
                billing_price_kept: 'You keep your price',
                billing_current_plan: 'Current plan',
                billing_recommended: 'Recommended for you',
                billing_start_trial: 'Start free trial',
                billing_trial_badge: '{days}-day trial',
                billing_trial_badge_no_card: '{days} days free, no card',
            },
        },
    },
});

const plan = (overrides: Partial<KinetixPlanData> = {}): KinetixPlanData => ({
    id: 1,
    name: 'Pro',
    slug: 'pro',
    description: null,
    monthlyPrice: 15,
    yearlyPrice: null,
    features: {},
    highlightedFeatures: [],
    isFeatured: false,
    isFree: false,
    sortOrder: 1,
    trialDays: null,
    ...overrides,
});

const card = (props: Record<string, unknown>) =>
    mount(KinetixPlanCard, {
        props: { plan: plan(), ...props },
        global: { plugins: [i18n], stubs: { KinetixConfirmModal: true } },
    });

describe('KinetixPlanCard', () => {
    it('keeps the cents of a price', () => {
        expect(card({ plan: plan({ monthlyPrice: 14.99 }) }).text()).toContain(
            '$14.99',
        );
    });

    it('says that a subscriber keeps an older price, only where it applies', () => {
        const kept = plan({ keptPriceCycle: 'monthly', yearlyPrice: 150 });
        const note = '[data-test="plan-price-kept"]';

        expect(card({ plan: kept, isActive: true }).get(note).text()).toBe(
            'You keep your price',
        );
        expect(
            card({ plan: kept, isActive: true, cycle: 'yearly' })
                .find(note)
                .exists(),
        ).toBe(false);
        expect(card({ plan: kept }).find(note).exists()).toBe(false);
        // A payload from before the field.
        expect(card({ isActive: true }).find(note).exists()).toBe(false);
    });

    it('lets the badge go below a name that leaves it no room', () => {
        const badge = card({ recommended: true }).get(
            '[data-test="plan-recommended"]',
        );

        expect(badge.element.parentElement?.className).toContain('flex-wrap');
    });

    it('names the featured badge', () => {
        expect(card({ plan: plan({ isFeatured: true }) }).text()).toContain(
            'Popular',
        );
    });

    it('calls a cheaper plan a switch, not an upgrade', () => {
        expect(card({ currentPrice: 49 }).find('button').text()).toBe(
            'Switch plan',
        );
        expect(card({ currentPrice: 0 }).find('button').text()).toBe('Upgrade');
    });

    it('offers the trial when choosing the plan starts it', async () => {
        const trial = plan({ trialDays: 15 });
        const w = card({ plan: trial, trialAvailable: true });

        expect(w.find('button').text()).toBe('Start free trial');
        expect(w.get('[data-test="plan-trial"]').text()).toBe(
            '15 days free, no card',
        );

        await w.find('button').trigger('click');
        expect(w.emitted('subscribe')?.[0]).toEqual([trial]);
    });

    it('keeps upgrade when the trial is used up or the plan has none', () => {
        expect(
            card({ plan: plan({ trialDays: 15 }) })
                .find('button')
                .text(),
        ).toBe('Upgrade');
        expect(
            card({ plan: plan({ trialDays: 0 }), trialAvailable: true })
                .find('button')
                .text(),
        ).toBe('Upgrade');
    });

    it('never offers the trial on a free plan', () => {
        const w = card({
            plan: plan({ isFree: true, monthlyPrice: 0, trialDays: 15 }),
            trialAvailable: true,
        });

        expect(w.find('button').text()).toBe('Switch plan');
    });

    it('spins only on the card that was pressed, until it is done', async () => {
        const w = card({});
        const other = card({ isSelected: true });

        await w.find('button').trigger('click');
        await w.setProps({ loading: true });
        await other.setProps({ loading: true });

        expect(w.find('button svg').exists()).toBe(true);
        expect(other.find('button svg').exists()).toBe(false);

        await w.setProps({ loading: false });
        await w.setProps({ loading: true });
        expect(w.find('button svg').exists()).toBe(false);
    });

    it('says recommended in place of the featured badge', () => {
        const w = card({
            plan: plan({ isFeatured: true }),
            recommended: true,
        });

        expect(w.get('[data-test="plan-recommended"]').text()).toBe(
            'Recommended for you',
        );
        expect(w.text()).not.toContain('Popular');
    });

    it('shows the current plan over the recommendation', () => {
        const w = card({ recommended: true, isActive: true });

        expect(w.find('[data-test="plan-recommended"]').exists()).toBe(false);
        expect(w.text()).toContain('Current plan');
    });

    it('asks before moving to a free plan', async () => {
        const w = card({ plan: plan({ isFree: true, monthlyPrice: 0 }) });

        await w.find('button').trigger('click');

        expect(w.emitted('subscribe')).toBeUndefined();
    });
});
