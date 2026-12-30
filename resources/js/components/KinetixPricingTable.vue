<script setup lang="ts">
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import type { KinetixPlanData } from '@/types/kinetix';
import KinetixAlert from './KinetixAlert.vue';
import KinetixPlanCard from './KinetixPlanCard.vue';
import KinetixBadge from './primitives/KinetixBadge.vue';

const { t } = useI18n();

const props = withDefaults(
    defineProps<{
        plans?: KinetixPlanData[];
        currentPlanSlug?: string | null;
        selectedSlug?: string | null;
        loading?: boolean;
        cycle?: 'monthly' | 'yearly';
        /** Show the monthly/yearly toggle (only when plans expose yearly prices). */
        showCycleToggle?: boolean;
        currencySymbol?: string;
        showPlanTrials?: boolean;
        featureLabels?: Record<string, string>;
        /**
         * Whether a plan can be chosen now — false for all, or per plan.
         * The current plan never shows a button either way.
         */
        canSubscribe?: boolean | ((plan: KinetixPlanData) => boolean);
        /** Why plans can't be chosen now, shown above them. */
        disabledReason?: string | null;
        /** The plan suggested for this billable ("Recommended for you"). */
        recommendedSlug?: string | null;
        /**
         * Whether the no-card trial can still be started (the billing page's
         * `trialAvailable`): plans with trial days then offer the trial.
         */
        trialAvailable?: boolean;
        /**
         * The plan a no-card trial is running on (`subscription.trialPlan`).
         * Its card offers to subscribe instead of only saying it is current.
         */
        trialPlanSlug?: string | null;
        /**
         * How many feature rows each plan shows at first, for a compact page.
         * A button opens the rest, in every plan at once so they can be
         * compared. Unset shows them all.
         */
        visibleFeatures?: number | null;
    }>(),
    {
        plans: () => [],
        currentPlanSlug: null,
        selectedSlug: null,
        loading: false,
        cycle: 'monthly',
        showCycleToggle: false,
        currencySymbol: '$',
        showPlanTrials: true,
        featureLabels: () => ({}),
        canSubscribe: true,
        disabledReason: null,
        recommendedSlug: null,
        trialAvailable: false,
        trialPlanSlug: null,
        visibleFeatures: null,
    },
);

const emit = defineEmits<{
    (e: 'subscribe', plan: KinetixPlanData): void;
    (e: 'update:cycle', cycle: 'monthly' | 'yearly'): void;
}>();

/** Open or closed for every card: they are read side by side. */
const featuresExpanded = ref(false);

const allowed = (plan: KinetixPlanData): boolean =>
    typeof props.canSubscribe === 'function'
        ? props.canSubscribe(plan)
        : props.canSubscribe;

/** The active plan's monthly price, which tells an upgrade from a switch. */
const currentPrice = computed(
    () =>
        props.plans.find((plan) => plan.slug === props.currentPlanSlug)
            ?.monthlyPrice ?? null,
);

const hasYearly = computed(() =>
    props.plans.some((plan) => plan.yearlyPrice != null),
);

/**
 * What paying yearly saves on every paid plan: the smallest saving, rounded
 * down, so the figure holds for all of them. 0 (not shown) when a plan saves
 * nothing or has no yearly price. A plan shown at the price its subscriber
 * kept is left out: it says nothing about today's prices.
 */
const yearlySaving = computed(() => {
    const savings = props.plans
        .filter(
            (plan) =>
                !plan.isFree &&
                !plan.keptPriceCycle &&
                (plan.monthlyPrice ?? 0) > 0,
        )
        .map((plan) => {
            const full = (plan.monthlyPrice ?? 0) * 12;

            return ((full - (plan.yearlyPrice ?? full)) * 100) / full;
        });

    return savings.length === 0
        ? 0
        : // The margin keeps an exact 20% from reading 19 (19.999…).
          Math.max(0, Math.floor(Math.min(...savings) + 1e-6));
});

/**
 * The plan the page points at: the recommended one, else the one the visitor
 * came to choose, else the one being tried, else the featured one. The others
 * get an outlined button. The plan the billable already pays for never counts.
 */
const highlightedSlug = computed(() => {
    const offered = props.plans.filter(
        (plan) =>
            plan.slug !== props.currentPlanSlug ||
            plan.slug === props.trialPlanSlug,
    );
    const bySlug = (slug: string | null) =>
        offered.find((plan) => slug !== null && plan.slug === slug);

    return (
        bySlug(props.recommendedSlug) ??
        bySlug(props.selectedSlug) ??
        bySlug(props.trialPlanSlug) ??
        offered.find((plan) => plan.isFeatured)
    )?.slug;
});

const columns = computed(() => {
    const count = Math.min(props.plans.length, 4);

    return (
        {
            // One or two cards stretched over a wide page read as banners.
            1: 'mx-auto w-full max-w-md',
            2: 'mx-auto w-full max-w-4xl sm:grid-cols-2',
            3: 'sm:grid-cols-2 lg:grid-cols-3',
            4: 'sm:grid-cols-2 lg:grid-cols-4',
        }[count] ?? 'sm:grid-cols-3'
    );
});
</script>

<template>
    <div class="space-y-6">
        <div
            v-if="showCycleToggle && hasYearly"
            class="flex items-center justify-center"
        >
            <div
                role="group"
                :aria-label="t('kinetix.billing_cycle')"
                class="rounded-lg p-1 inline-flex border border-border bg-muted"
            >
                <button
                    type="button"
                    class="px-4 py-1.5 text-sm font-medium rounded-md transition-colors"
                    :class="
                        cycle === 'monthly'
                            ? 'shadow-sm bg-background text-foreground'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                    :aria-pressed="cycle === 'monthly'"
                    @click="emit('update:cycle', 'monthly')"
                >
                    {{ t('kinetix.billing_monthly') }}
                </button>
                <button
                    type="button"
                    class="gap-2 px-4 py-1.5 text-sm font-medium inline-flex items-center rounded-md transition-colors"
                    :class="
                        cycle === 'yearly'
                            ? 'shadow-sm bg-background text-foreground'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                    :aria-pressed="cycle === 'yearly'"
                    @click="emit('update:cycle', 'yearly')"
                >
                    {{ t('kinetix.billing_yearly') }}
                    <KinetixBadge
                        v-if="yearlySaving > 0"
                        color="success"
                        size="sm"
                        data-test="yearly-saving"
                    >
                        {{
                            t('kinetix.billing_yearly_save', {
                                percent: yearlySaving,
                            })
                        }}
                    </KinetixBadge>
                </button>
            </div>
        </div>

        <KinetixAlert
            v-if="disabledReason"
            id="kinetix-pricing-disabled-reason"
            color="info"
            data-test="pricing-disabled-reason"
        >
            {{ disabledReason }}
        </KinetixAlert>

        <div class="gap-6 grid grid-cols-1" :class="columns">
            <KinetixPlanCard
                v-for="plan in plans"
                :key="plan.slug"
                v-model:expanded="featuresExpanded"
                :plan="plan"
                :cycle="cycle"
                :currency-symbol="currencySymbol"
                :feature-labels="featureLabels"
                :is-active="plan.slug === currentPlanSlug"
                :current-price="currentPrice"
                :is-selected="plan.slug === selectedSlug"
                :recommended="
                    recommendedSlug !== null && plan.slug === recommendedSlug
                "
                :secondary="
                    highlightedSlug !== undefined &&
                    plan.slug !== highlightedSlug
                "
                :trial-available="trialAvailable"
                :trialing="
                    trialPlanSlug !== null && plan.slug === trialPlanSlug
                "
                :loading="loading"
                :can-subscribe="!loading && allowed(plan)"
                :disabled-reason-id="
                    disabledReason && !allowed(plan)
                        ? 'kinetix-pricing-disabled-reason'
                        : null
                "
                :show-trial="showPlanTrials"
                :visible-features="visibleFeatures"
                @subscribe="emit('subscribe', $event)"
            />
        </div>
    </div>
</template>
