import { config, mount } from '@vue/test-utils';
import type { VueWrapper } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import { i18n } from './i18n';

config.global.plugins = [i18n];
import KinetixConfirmModal from '@/components/KinetixConfirmModal.vue';
import KinetixInvoicesTable from '@/components/KinetixInvoicesTable.vue';
import KinetixPaymentMethods from '@/components/KinetixPaymentMethods.vue';
import KinetixPlanCard from '@/components/KinetixPlanCard.vue';
import KinetixPricingTable from '@/components/KinetixPricingTable.vue';
import KinetixSubscriptionStatus from '@/components/KinetixSubscriptionStatus.vue';
import KinetixTrialNotice from '@/components/KinetixTrialNotice.vue';

const proPlan = {
    id: 1,
    name: 'Pro',
    slug: 'pro',
    description: 'For teams',
    monthlyPrice: 29,
    yearlyPrice: 290,
    features: { capabilities: { api: true, sso: false } },
    highlightedFeatures: ['Priority support', 'Unlimited projects'],
    isFeatured: true,
    isFree: false,
    sortOrder: 1,
};

describe('KinetixPlanCard', () => {
    it('shows the monthly price by default and the yearly price when cycle=yearly', async () => {
        const wrapper = mount(KinetixPlanCard, { props: { plan: proPlan } });
        expect(wrapper.text()).toContain('$29');

        await wrapper.setProps({ cycle: 'yearly' });
        expect(wrapper.text()).toContain('$290');
    });

    it('renders highlighted features and capability rows with granted/denied state', () => {
        const wrapper = mount(KinetixPlanCard, {
            props: {
                plan: proPlan,
                featureLabels: {
                    'capabilities.api': 'API access',
                    'capabilities.sso': 'SSO',
                },
            },
        });

        expect(wrapper.text()).toContain('Priority support');
        expect(wrapper.text()).toContain('API access');
        expect(wrapper.text()).toContain('SSO');
    });

    it('emits subscribe with the plan when the CTA is clicked', async () => {
        const wrapper = mount(KinetixPlanCard, { props: { plan: proPlan } });

        await wrapper.get('button').trigger('click');

        expect(wrapper.emitted('subscribe')?.[0]).toEqual([proPlan]);
    });

    it('hides the CTA and shows the active state when isActive', () => {
        const wrapper = mount(KinetixPlanCard, {
            props: {
                plan: proPlan,
                isActive: true,
                currentLabel: 'Current plan',
            },
        });

        expect(wrapper.find('button').exists()).toBe(false);
        expect(wrapper.text()).toContain('Current plan');
    });

    it('shows the trial badge when plan has trialDays and showTrial is true', () => {
        const wrapper = mount(KinetixPlanCard, {
            props: {
                plan: {
                    ...proPlan,
                    trialDays: 14,
                },
                showTrial: true,
            },
        });

        expect(wrapper.text()).toContain('14-day trial');
    });

    it('hides the trial badge when showTrial is false', () => {
        const wrapper = mount(KinetixPlanCard, {
            props: {
                plan: {
                    ...proPlan,
                    trialDays: 14,
                },
                showTrial: false,
            },
        });

        expect(wrapper.text()).not.toContain('14-day trial');
    });
});

describe('the plan being tried', () => {
    const otherPlan = { ...proPlan, slug: 'other', name: 'Other' };
    const mountTable = (props = {}) =>
        mount(KinetixPricingTable, {
            props: {
                plans: [otherPlan, proPlan],
                currentPlanSlug: proPlan.slug,
                trialPlanSlug: proPlan.slug,
                ...props,
            },
        });
    const trialCard = (wrapper: VueWrapper) =>
        wrapper.findAllComponents(KinetixPlanCard)[1];

    it('offers to subscribe, once confirmed', async () => {
        const wrapper = mountTable();
        const card = trialCard(wrapper);

        expect(card.text()).toContain('Trial');
        expect(card.text()).not.toContain('Current plan');
        // The main button of the page when nothing else is suggested.
        expect(card.props('secondary')).toBe(false);

        const button = card.get('button');
        expect(button.text()).toBe('Subscribe');
        await button.trigger('click');
        expect(wrapper.emitted('subscribe')).toBeUndefined();

        const modal = card.findComponent(KinetixConfirmModal);
        expect(modal.props('open')).toBe(true);
        expect(modal.props('heading')).toBe(
            `Subscribe to the ${proPlan.name} plan now?`,
        );

        modal.vm.$emit('confirm');
        expect(wrapper.emitted('subscribe')).toEqual([[proPlan]]);
    });

    it('is the only one that can be chosen while plans are locked', () => {
        const wrapper = mountTable({
            canSubscribe: (plan: { slug: string }) =>
                plan.slug === proPlan.slug,
            disabledReason: 'Locked.',
        });
        const [other, tried] = wrapper.findAllComponents(KinetixPlanCard);

        expect(other.get('button').attributes('disabled')).toBeDefined();
        expect(tried.get('button').attributes('disabled')).toBeUndefined();
        expect(
            tried.get('button').attributes('aria-describedby'),
        ).toBeUndefined();
    });

    it('stays the current plan, with no button, without a trial', () => {
        const card = trialCard(mountTable({ trialPlanSlug: null }));

        expect(card.text()).toContain('Current plan');
        expect(card.find('button').exists()).toBe(false);
    });
});

describe('visibleFeatures', () => {
    const longPlan = (count: number, overrides = {}) => ({
        ...proPlan,
        highlightedFeatures: Array.from(
            { length: count },
            (_, index) => `Feature ${index + 1}`,
        ),
        ...overrides,
    });
    const featureLabels = {
        'capabilities.api': 'API access',
        'capabilities.sso': 'SSO',
    };
    const rows = (wrapper: VueWrapper) =>
        wrapper.findAll('[data-feature]').map((row) => row.text());
    const toggle = '[data-test="plan-features-toggle"]';

    it('shows every feature and no button when it is not set', () => {
        const wrapper = mount(KinetixPlanCard, {
            props: { plan: longPlan(12), featureLabels },
        });

        expect(rows(wrapper)).toHaveLength(14);
        expect(wrapper.find(toggle).exists()).toBe(false);
    });

    it('opens and closes the rest, counting both kinds of row', async () => {
        const wrapper = mount(KinetixPlanCard, {
            props: { plan: longPlan(4), featureLabels, visibleFeatures: 3 },
        });
        const button = wrapper.get(toggle);

        expect(rows(wrapper)).toEqual(['Feature 1', 'Feature 2', 'Feature 3']);
        expect(button.text()).toBe('See all 6 features');
        expect(button.attributes('aria-expanded')).toBe('false');
        expect(wrapper.find('ul').attributes('id')).toBe(
            button.attributes('aria-controls'),
        );

        await button.trigger('click');
        expect(rows(wrapper)).toHaveLength(6);
        expect(rows(wrapper).at(-1)).toBe('SSO');
        expect(button.text()).toBe('Show fewer');
        expect(button.attributes('aria-expanded')).toBe('true');

        await button.trigger('click');
        expect(rows(wrapper)).toHaveLength(3);
        expect(wrapper.emitted('subscribe')).toBeUndefined();
    });

    it('cuts inside the capability rows too', () => {
        const wrapper = mount(KinetixPlanCard, {
            props: {
                plan: longPlan(1),
                featureLabels: { ...featureLabels, a: 'A', b: 'B' },
                visibleFeatures: 2,
            },
        });

        expect(rows(wrapper)).toEqual(['Feature 1', 'API access']);
    });

    it('shows a single leftover row instead of a button', () => {
        const wrapper = mount(KinetixPlanCard, {
            props: { plan: longPlan(6), visibleFeatures: 5 },
        });

        expect(rows(wrapper)).toHaveLength(6);
        expect(wrapper.find(toggle).exists()).toBe(false);
    });

    it('opens every plan of the table at once', async () => {
        const wrapper = mount(KinetixPricingTable, {
            props: {
                plans: [
                    longPlan(2, { slug: 'small' }),
                    longPlan(8, { slug: 'medium' }),
                    longPlan(10, { slug: 'large' }),
                ],
                visibleFeatures: 4,
            },
        });

        expect(rows(wrapper)).toHaveLength(2 + 4 + 4);
        // The short plan has nothing to open.
        expect(wrapper.findAll(toggle)).toHaveLength(2);

        await wrapper.findAll(toggle)[0].trigger('click');
        expect(rows(wrapper)).toHaveLength(2 + 8 + 10);

        await wrapper.findAll(toggle)[1].trigger('click');
        expect(rows(wrapper)).toHaveLength(2 + 4 + 4);
    });
});

describe('KinetixTrialNotice', () => {
    const notice = (trials: (number | null)[]) =>
        mount(KinetixTrialNotice, {
            props: {
                plans: trials.map((trialDays, index) => ({
                    ...proPlan,
                    slug: `plan-${index}`,
                    trialDays,
                })),
            },
        });

    it('says how many days the plans offer and that no card is needed', () => {
        const text = notice([15, 15]).text();

        expect(text).toContain('Start your 15-day free trial');
        expect(text).toContain('No card required');
        expect(text).not.toContain('need a payment method');
    });

    it('says up to, and that the rest need a card, when plans differ', () => {
        const text = notice([14, 30, null]).text();

        expect(text).toContain('Start a free trial of up to 30 days');
        expect(text).toContain('The other plans need a payment method.');
    });

    it('keeps its first wording without plans', () => {
        expect(mount(KinetixTrialNotice).text()).toContain(
            'No payment method required',
        );
    });
});

describe('KinetixPricingTable', () => {
    const freePlan = {
        ...proPlan,
        id: 0,
        name: 'Free',
        slug: 'free',
        monthlyPrice: 0,
        yearlyPrice: null,
        isFree: true,
    };

    it('renders one card per plan and marks the current plan active', () => {
        const wrapper = mount(KinetixPricingTable, {
            props: { plans: [freePlan, proPlan], currentPlanSlug: 'pro' },
        });

        expect(wrapper.findAllComponents(KinetixPlanCard)).toHaveLength(2);
    });

    it('leaves a price kept from before out of what paying yearly saves', () => {
        const priced = (slug: string, monthlyPrice: number, extra = {}) => ({
            ...proPlan,
            slug,
            monthlyPrice,
            yearlyPrice: 960,
            ...extra,
        });
        const saving = (plans: (typeof proPlan)[]) =>
            mount(KinetixPricingTable, {
                props: { plans, showCycleToggle: true },
            }).find('[data-test="yearly-saving"]');

        const kept = priced('kept', 80, { keptPriceCycle: 'monthly' });

        // 960 against 100 a month saves 20%; against the kept 80, nothing.
        expect(saving([priced('new', 100), kept]).exists()).toBe(true);
        expect(saving([kept]).exists()).toBe(false);
    });

    it('emits update:cycle from the toggle when yearly prices exist', async () => {
        const wrapper = mount(KinetixPricingTable, {
            props: {
                plans: [proPlan],
                showCycleToggle: true,
                cycle: 'monthly',
            },
        });

        const yearly = wrapper
            .findAll('button')
            .find((button) => button.text().startsWith('Yearly'));
        expect(yearly!.attributes('aria-pressed')).toBe('false');
        await yearly!.trigger('click');

        expect(wrapper.emitted('update:cycle')?.[0]).toEqual(['yearly']);
    });

    it('shows the yearly saving that holds for every paid plan', () => {
        const saving = (plans: unknown[]) =>
            mount(KinetixPricingTable, {
                props: { plans: plans as never, showCycleToggle: true },
            }).find('[data-test="yearly-saving"]');

        // 290 a year against 348 is 16.7%; the other plan saves 25%.
        expect(
            saving([
                freePlan,
                proPlan,
                {
                    ...proPlan,
                    slug: 'big',
                    monthlyPrice: 100,
                    yearlyPrice: 900,
                },
            ]).text(),
        ).toBe('Save 16%');
        // Exact figures survive the decimals: 19.99 a month, 20% off.
        expect(
            saving([
                { ...proPlan, monthlyPrice: 19.99, yearlyPrice: 191.904 },
            ]).text(),
        ).toBe('Save 20%');
        expect(
            saving([
                { ...proPlan, monthlyPrice: 100, yearlyPrice: 960 },
            ]).text(),
        ).toBe('Save 20%');
        expect(
            saving([
                proPlan,
                {
                    ...proPlan,
                    slug: 'flat',
                    monthlyPrice: 10,
                    yearlyPrice: 120,
                },
            ]).exists(),
        ).toBe(false);
        expect(
            saving([
                proPlan,
                { ...proPlan, slug: 'monthly', yearlyPrice: null },
            ]).exists(),
        ).toBe(false);
    });

    it('has one main button: recommended, then selected, then featured', () => {
        const basic = { ...proPlan, slug: 'basic', isFeatured: false };
        const big = { ...proPlan, slug: 'big', isFeatured: false };
        const main = (props: Record<string, unknown>) =>
            mount(KinetixPricingTable, {
                props: { plans: [basic, proPlan, big], ...props },
            })
                .findAllComponents(KinetixPlanCard)
                .filter((card) => !card.props('secondary'))
                .map((card) => card.props('plan').slug);

        expect(main({})).toEqual(['pro']);
        expect(main({ selectedSlug: 'basic' })).toEqual(['basic']);
        expect(main({ selectedSlug: 'basic', recommendedSlug: 'big' })).toEqual(
            ['big'],
        );
        // On the featured plan already: nothing stands out.
        expect(main({ currentPlanSlug: 'pro' })).toEqual([
            'basic',
            'pro',
            'big',
        ]);
    });

    it('passes the recommendation and the trial to the cards', () => {
        const wrapper = mount(KinetixPricingTable, {
            props: {
                plans: [freePlan, proPlan],
                recommendedSlug: 'pro',
                trialAvailable: true,
            },
        });
        const [free, pro] = wrapper.findAllComponents(KinetixPlanCard);

        expect(free.props('recommended')).toBe(false);
        expect(pro.props('recommended')).toBe(true);
        expect(pro.props('trialAvailable')).toBe(true);

        const none = mount(KinetixPricingTable, {
            props: { plans: [proPlan] },
        });
        expect(none.findComponent(KinetixPlanCard).props('recommended')).toBe(
            false,
        );
        expect(
            none.findComponent(KinetixPlanCard).props('trialAvailable'),
        ).toBe(false);
    });

    it('forwards subscribe events from a card', () => {
        const wrapper = mount(KinetixPricingTable, {
            props: { plans: [proPlan] },
        });

        wrapper.findComponent(KinetixPlanCard).vm.$emit('subscribe', proPlan);

        expect(wrapper.emitted('subscribe')?.[0]).toEqual([proPlan]);
    });

    it('holds plans back with the reason, for all or per plan', () => {
        const locked = mount(KinetixPricingTable, {
            props: {
                plans: [freePlan, proPlan],
                canSubscribe: false,
                disabledReason: 'Your free trial is running.',
            },
        });

        expect(
            locked.get('[data-test="pricing-disabled-reason"]').text(),
        ).toContain('Your free trial is running.');
        for (const button of locked.findAll('button')) {
            expect(button.attributes('disabled')).toBeDefined();
            expect(button.attributes('aria-describedby')).toBe(
                'kinetix-pricing-disabled-reason',
            );
        }

        const perPlan = mount(KinetixPricingTable, {
            props: {
                plans: [freePlan, proPlan],
                canSubscribe: (plan: { slug: string }) => plan.slug === 'pro',
            },
        });
        const [free, pro] = perPlan.findAllComponents(KinetixPlanCard);
        expect(free.props('canSubscribe')).toBe(false);
        expect(pro.props('canSubscribe')).toBe(true);
        expect(
            perPlan.find('[data-test="pricing-disabled-reason"]').exists(),
        ).toBe(false);
    });
});

describe('KinetixSubscriptionStatus', () => {
    it('names the trial plan as the reader knows it, in a warning alert', () => {
        const wrapper = mount(KinetixSubscriptionStatus, {
            props: {
                subscription: {
                    active: false,
                    onGracePeriod: false,
                    status: null,
                    endsAt: null,
                    stripePrice: null,
                    onTrial: true,
                    trialEndsAt: '2030-01-15T00:00:00Z',
                    onGenericTrial: true,
                    trialPlan: 'pro',
                    trialPlanName: 'Pro',
                },
            },
        });

        expect(wrapper.text()).toContain('Pro');
        expect(wrapper.text()).not.toMatch(/plan pro\b/);
        expect(wrapper.find('[role="status"], [role="alert"]').exists()).toBe(
            true,
        );
    });

    it('offers no cancel for a no-card trial, which has nothing to cancel', () => {
        const wrapper = mount(KinetixSubscriptionStatus, {
            props: {
                subscription: {
                    active: false,
                    onGracePeriod: false,
                    status: null,
                    endsAt: null,
                    stripePrice: null,
                    onTrial: true,
                    trialEndsAt: '2030-01-15T00:00:00Z',
                    onGenericTrial: true,
                    trialPlan: null,
                    trialPlanName: null,
                },
            },
        });

        expect(wrapper.find('button').exists()).toBe(false);
    });

    it('shows the cancel button for an active subscription', () => {
        const wrapper = mount(KinetixSubscriptionStatus, {
            props: {
                subscription: {
                    active: true,
                    onGracePeriod: false,
                    status: 'active',
                    endsAt: null,
                    stripePrice: 'p',
                    onTrial: false,
                    trialEndsAt: null,
                    onGenericTrial: false,
                },
                cancelLabel: 'Cancel subscription',
            },
        });

        expect(wrapper.text()).toContain('Cancel subscription');
    });

    it('shows the resume button when on grace period and emits resume', async () => {
        const wrapper = mount(KinetixSubscriptionStatus, {
            props: {
                subscription: {
                    active: true,
                    onGracePeriod: true,
                    status: 'active',
                    endsAt: '2030-01-01',
                    stripePrice: 'p',
                    onTrial: false,
                    trialEndsAt: null,
                    onGenericTrial: false,
                },
                resumeLabel: 'Resume subscription',
            },
        });

        expect(wrapper.text()).toContain('Resume subscription');
        await wrapper.get('button').trigger('click');
        expect(wrapper.emitted('resume')).toHaveLength(1);
    });

    it('shows the trial badge and active message when on trial', () => {
        const wrapper = mount(KinetixSubscriptionStatus, {
            props: {
                subscription: {
                    active: true,
                    onGracePeriod: false,
                    status: 'trialing',
                    endsAt: null,
                    onTrial: true,
                    trialEndsAt: '2030-01-01T12:00:00',
                    onGenericTrial: false,
                },
            },
        });

        expect(wrapper.text()).toContain('Trial');
        expect(wrapper.text()).toContain('2030');
    });

    it('renders the empty state with no subscription', () => {
        const wrapper = mount(KinetixSubscriptionStatus, {
            props: {
                subscription: null,
                emptyLabel: 'No active subscription found.',
            },
        });

        expect(wrapper.text()).toContain('No active subscription found.');
        expect(wrapper.find('button').exists()).toBe(false);
    });
});

describe('billing controls for a viewer who cannot manage billing', () => {
    const activeSubscription = {
        active: true,
        onGracePeriod: false,
        status: 'active',
        endsAt: null,
        stripePrice: 'p',
        onTrial: false,
        trialEndsAt: null,
        onGenericTrial: false,
    };

    it('hides cancel and resume on the subscription status', () => {
        const managing = mount(KinetixSubscriptionStatus, {
            props: { subscription: activeSubscription },
        });
        expect(managing.find('button').exists()).toBe(true);

        const cancel = mount(KinetixSubscriptionStatus, {
            props: { subscription: activeSubscription, canManage: false },
        });
        expect(cancel.find('button').exists()).toBe(false);

        const resume = mount(KinetixSubscriptionStatus, {
            props: {
                subscription: {
                    ...activeSubscription,
                    onGracePeriod: true,
                    endsAt: '2030-06-15T12:00:00Z',
                },
                canManage: false,
            },
        });
        expect(resume.find('button').exists()).toBe(false);
        expect(resume.text()).toContain('2030');
    });

    const card = {
        id: 'pm_1',
        brand: 'visa',
        last4: '4242',
        expMonth: 12,
        expYear: 2030,
    };

    it('says what the page passes as the payment description', () => {
        const wrapper = mount(KinetixPaymentMethods, {
            props: {
                publishableKey: '',
                description: 'Your trial needs no card.',
            },
        });

        expect(wrapper.text()).toContain('Your trial needs no card.');
    });

    it('offers add and remove on payment methods by default', () => {
        const wrapper = mount(KinetixPaymentMethods, {
            props: {
                paymentMethods: [card],
                selectedId: 'pm_1',
                publishableKey: 'pk_test',
            },
        });

        expect(wrapper.findAll('[role="radio"]')).toHaveLength(2);
        expect(wrapper.find('[aria-label="Remove card"]').exists()).toBe(true);
    });

    it('hides add and remove on payment methods with canManage=false', () => {
        const wrapper = mount(KinetixPaymentMethods, {
            props: {
                paymentMethods: [card],
                selectedId: 'pm_1',
                publishableKey: 'pk_test',
                setupClientSecret: 'seti_secret',
                canManage: false,
            },
        });

        const radios = wrapper.findAll('[role="radio"]');
        expect(radios).toHaveLength(1);
        expect(radios[0].text()).toContain('4242');
        expect(wrapper.find('button').exists()).toBe(false);
        expect(wrapper.text()).toContain(
            "You can't change this team's billing.",
        );

        const empty = mount(KinetixPaymentMethods, {
            props: {
                paymentMethods: [],
                selectedId: 'new',
                publishableKey: 'pk_test',
                setupClientSecret: 'seti_secret',
                canManage: false,
            },
        });
        expect(empty.find('[role="radio"]').exists()).toBe(false);
        expect(empty.find('button').exists()).toBe(false);
    });
});

describe('KinetixInvoicesTable', () => {
    const invoices = [
        {
            id: 'in_1',
            date: 'Jan 1, 2030',
            total: '$29.00',
            status: 'paid',
            url: 'https://x/in_1.pdf',
        },
    ];

    it('renders invoice rows', () => {
        const wrapper = mount(KinetixInvoicesTable, { props: { invoices } });

        expect(wrapper.text()).toContain('Jan 1, 2030');
        expect(wrapper.text()).toContain('$29.00');
        // Stripe's raw status, said in the reader's language.
        expect(wrapper.text()).toContain('Paid');
        expect(wrapper.text()).not.toContain('paid');
    });

    it('emits download when no downloadUrl is provided', async () => {
        const wrapper = mount(KinetixInvoicesTable, { props: { invoices } });

        await wrapper.get('button').trigger('click');

        expect(wrapper.emitted('download')?.[0]).toEqual([invoices[0]]);
    });

    it('renders an anchor when downloadUrl is provided', () => {
        const wrapper = mount(KinetixInvoicesTable, {
            props: {
                invoices,
                downloadUrl: (i: any) => `/billing/invoices/${i.id}`,
            },
        });

        expect(wrapper.get('a').attributes('href')).toBe(
            '/billing/invoices/in_1',
        );
    });

    it('shows the empty state with no invoices', () => {
        const wrapper = mount(KinetixInvoicesTable, {
            props: { invoices: [], emptyLabel: 'No invoices yet.' },
        });

        expect(wrapper.text()).toContain('No invoices yet.');
    });
});
