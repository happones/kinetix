<script setup lang="ts">
import { Check, ChevronDown, Loader2, Sparkles, X } from '@lucide/vue';
import { computed, nextTick, ref, useId, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { startsNoCardTrial } from '@/composables/kinetixBillingTrial';
import { useKinetixRegion } from '@/composables/useKinetixRegion';
import { buttonVariants } from '@/composables/useKinetixShadcnVariants';
import type { KinetixPlanData } from '@/types/kinetix';
import KinetixConfirmModal from './KinetixConfirmModal.vue';
import Card from './primitives/Card.vue';
import CardContent from './primitives/CardContent.vue';
import CardDescription from './primitives/CardDescription.vue';
import CardFooter from './primitives/CardFooter.vue';
import CardHeader from './primitives/CardHeader.vue';
import CardTitle from './primitives/CardTitle.vue';
import { cn } from './primitives/cn';
import KinetixBadge from './primitives/KinetixBadge.vue';

const props = withDefaults(
    defineProps<{
        plan: KinetixPlanData;
        isActive?: boolean;
        isSelected?: boolean;
        loading?: boolean;
        canSubscribe?: boolean;
        /** The id of what says why it can't be chosen now (aria-describedby). */
        disabledReasonId?: string | null;
        /** 'monthly' | 'yearly' — which price to display. */
        cycle?: 'monthly' | 'yearly';
        /** Whether to show the plan's trial badge. */
        showTrial?: boolean;
        currencySymbol?: string;
        /**
         * Optional dot-path → label map rendering capability rows with a check/X
         * based on the plan's feature gating. Keeps the card generic across apps.
         */
        featureLabels?: Record<string, string>;
        /**
         * Monthly price of the plan the billable is on. A dearer plan reads
         * "Upgrade" and any other "Switch plan": with no reference every paid
         * plan said "Upgrade", a downgrade included.
         */
        currentPrice?: number | null;
        /**
         * Whether the billable may still start the plan's no-card trial (the
         * billing page's `trialAvailable`). A plan with trial days then says
         * how many are free and that no card is needed, and its button reads
         * "Start free trial": choosing it charges nothing.
         */
        trialAvailable?: boolean;
        /**
         * A no-card trial of this plan is running: the card says so and offers
         * to subscribe, after a confirmation, instead of "Current plan".
         */
        trialing?: boolean;
        /**
         * The plan suggested for this billable: it says "Recommended for you"
         * in place of the featured badge.
         */
        recommended?: boolean;
        /**
         * Another plan on the page is the highlighted one: this card's button
         * is outlined, so the page has one main button instead of several.
         */
        secondary?: boolean;
        /**
         * How many feature rows show at first (highlighted features, then
         * capabilities); the rest open with a button. Unset shows them all.
         */
        visibleFeatures?: number | null;
    }>(),
    {
        isActive: false,
        isSelected: false,
        loading: false,
        canSubscribe: true,
        disabledReasonId: null,
        cycle: 'monthly',
        currencySymbol: '$',
        showTrial: true,
        featureLabels: () => ({}),
        currentPrice: null,
        trialAvailable: false,
        trialing: false,
        recommended: false,
        secondary: false,
        visibleFeatures: null,
    },
);

const emit = defineEmits<{
    (e: 'subscribe', plan: KinetixPlanData): void;
}>();

/** Whether the rows past `visibleFeatures` are open. */
const expanded = defineModel<boolean>('expanded', { default: false });

const { t } = useI18n();
const { formatNumber } = useKinetixRegion();

const price = computed(() =>
    props.cycle === 'yearly' ? props.plan.yearlyPrice : props.plan.monthlyPrice,
);

const periodLabel = computed(() =>
    props.cycle === 'yearly'
        ? t('kinetix.billing_per_year')
        : t('kinetix.billing_per_month'),
);

const capabilities = computed(() =>
    Object.entries(props.featureLabels).map(([path, label]) => ({
        path,
        label,
        granted: hasFeature(path),
    })),
);

const featureCount = computed(
    () => props.plan.highlightedFeatures.length + capabilities.value.length,
);

/**
 * How many rows the closed card shows, or null when they all fit. A single row
 * left over is shown too: the button would take the same space.
 */
const closedCount = computed(() => {
    if (props.visibleFeatures == null) {
        return null;
    }

    const limit = Math.max(0, Math.floor(props.visibleFeatures));

    return featureCount.value - limit > 1 ? limit : null;
});

const shownCount = computed(() =>
    closedCount.value === null || expanded.value
        ? featureCount.value
        : closedCount.value,
);

const shownHighlights = computed(() =>
    props.plan.highlightedFeatures.slice(0, shownCount.value),
);

const shownCapabilities = computed(() =>
    capabilities.value.slice(
        0,
        Math.max(0, shownCount.value - props.plan.highlightedFeatures.length),
    ),
);

const id = useId();
const nameId = `kinetix-plan-${id}-name`;
const listId = `kinetix-plan-${id}-features`;
const planName = ref<HTMLElement | null>(null);

/**
 * In a pricing table every card opens and closes together. Stacked on a phone,
 * the cards above change height too and would push this one away, so it is held
 * where the reader had it: its name when opening, the button when closing.
 */
async function toggleFeatures(event: MouseEvent): Promise<void> {
    const button = event.currentTarget as HTMLElement;
    const held = expanded.value ? button : planName.value;
    const before = held?.getBoundingClientRect().top ?? 0;

    expanded.value = !expanded.value;
    await nextTick();

    // A frame later, past the browser's own scroll anchoring (not all have it).
    requestAnimationFrame(() => {
        const moved = (held?.getBoundingClientRect().top ?? 0) - before;

        if (held?.isConnected && Math.abs(moved) >= 1) {
            scrollContainer(held).scrollTop += moved;
        }
    });
}

/** What scrolls this card: a layout's own scroll area, else the page. */
function scrollContainer(element: HTMLElement): Element {
    for (
        let parent = element.parentElement;
        parent && parent !== document.body;
        parent = parent.parentElement
    ) {
        if (
            parent.scrollHeight > parent.clientHeight &&
            /auto|scroll/.test(getComputedStyle(parent).overflowY)
        ) {
            return parent;
        }
    }

    return document.scrollingElement ?? document.documentElement;
}

function hasFeature(path: string): boolean {
    const value = path
        .split('.')
        .reduce<any>(
            (acc, part) => (acc == null ? undefined : acc[part]),
            props.plan.features,
        );

    if (typeof value === 'boolean') {
        return value;
    }

    if (Array.isArray(value)) {
        return value.length > 0;
    }

    // null is treated as "unlimited" (granted); 0 / undefined as denied.
    return value === null || !!value;
}

/**
 * The price in the app region's number format, cents kept when it has them:
 * `Math.floor()` showed a 14.99 plan as 14.
 */
const formattedPrice = computed(() => {
    const value = price.value ?? 0;

    return formatNumber(value, {
        minimumFractionDigits: Number.isInteger(value) ? 0 : 2,
        maximumFractionDigits: 2,
    });
});

/** Choosing this plan starts its no-card trial instead of a payment. */
const startsTrial = computed(() =>
    startsNoCardTrial(props.plan, props.trialAvailable),
);

const ctaLabel = computed(() => {
    if (startsTrial.value) {
        return t('kinetix.billing_start_trial');
    }

    if (convertsTrial.value) {
        return t('kinetix.billing_subscribe');
    }

    return (props.plan.monthlyPrice ?? 0) > (props.currentPrice ?? 0)
        ? t('kinetix.billing_upgrade')
        : t('kinetix.billing_switch_plan');
});

/** The plan is being tried without a card, and can be paid for from here. */
const convertsTrial = computed(() => props.trialing && !props.plan.isFree);

/**
 * Two choices cost something at once, so they ask first: a free plan cancels
 * the paid subscription, and subscribing to the plan being tried ends the
 * trial and charges. A free plan that is not the active one only shows to a
 * paying billable; every other choice needs no extra step.
 */
const confirming = ref(false);

const confirmation = computed(() => {
    const plan = { plan: props.plan.name };

    if (convertsTrial.value) {
        return {
            color: 'primary',
            icon: 'credit-card',
            heading: t('kinetix.billing_trial_subscribe_confirm_title', plan),
            description: t(
                'kinetix.billing_trial_subscribe_confirm_description',
                plan,
            ),
            submitLabel: t('kinetix.billing_subscribe'),
            cancelLabel: t('kinetix.billing_keep_trial'),
        };
    }

    return {
        color: 'warning',
        icon: null,
        heading: t('kinetix.billing_switch_free_confirm_title', plan),
        description: t('kinetix.billing_switch_free_confirm_description', plan),
        submitLabel: t('kinetix.billing_switch_plan'),
        cancelLabel: t('kinetix.billing_keep_subscription'),
    };
});

/** This card's button was the one pressed: only it shows the spinner. */
const chosen = ref(false);

watch(
    () => props.loading,
    (loading) => {
        if (!loading) {
            chosen.value = false;
        }
    },
);

function subscribe(): void {
    chosen.value = true;
    emit('subscribe', props.plan);
}

function choose(): void {
    if (props.plan.isFree || convertsTrial.value) {
        confirming.value = true;

        return;
    }

    subscribe();
}

function confirm(): void {
    confirming.value = false;
    subscribe();
}
</script>

<template>
    <Card
        :class="
            cn(
                'transition-all',
                isActive ? 'border-primary ring-2 ring-primary' : '',
                isSelected && !isActive
                    ? 'border-primary ring-2 ring-primary/40'
                    : '',
                recommended && !isActive && !isSelected
                    ? 'border-primary/60'
                    : '',
            )
        "
    >
        <CardHeader>
            <!-- Four plans across a laptop leave no room for a long name and
                 its badge on one line: the badge goes below the name. -->
            <CardTitle
                class="gap-x-2 gap-y-1 flex flex-wrap items-center justify-between"
            >
                <span
                    :id="nameId"
                    ref="planName"
                    class="text-lg tracking-tight"
                    >{{ plan.name }}</span
                >
                <span
                    v-if="isActive"
                    class="px-2 py-0.5 font-medium inline-flex w-fit items-center rounded-full border border-transparent bg-primary text-[10px] text-primary-foreground uppercase"
                >
                    {{
                        convertsTrial
                            ? t('kinetix.billing_trial')
                            : t('kinetix.billing_current_plan')
                    }}
                </span>
                <span
                    v-else-if="recommended"
                    class="gap-1 px-2 py-0.5 font-medium inline-flex w-fit shrink-0 items-center rounded-full border border-primary/30 bg-primary/10 text-[10px] text-primary uppercase"
                    data-test="plan-recommended"
                >
                    <Sparkles class="h-3 w-3" aria-hidden="true" />
                    {{ t('kinetix.billing_recommended') }}
                </span>
                <span
                    v-else-if="plan.isFeatured"
                    class="px-2 py-0.5 font-medium inline-flex w-fit items-center rounded-full border border-transparent bg-secondary text-[10px] text-secondary-foreground uppercase"
                >
                    {{ t('kinetix.billing_featured') }}
                </span>
            </CardTitle>
            <CardDescription v-if="plan.description">{{
                plan.description
            }}</CardDescription>
        </CardHeader>

        <!-- flex-1: the content takes the spare height, so every card's price
             sits right under its header and the buttons line up at the bottom
             (spreading the space between the three pushed the prices to
             different heights). -->
        <CardContent class="flex-1">
            <div class="text-3xl font-bold">
                {{ currencySymbol }}{{ formattedPrice }}
                <span class="text-sm font-normal text-muted-foreground">{{
                    periodLabel
                }}</span>
            </div>

            <p
                v-if="isActive && plan.keptPriceCycle === cycle"
                class="mt-1 text-sm text-muted-foreground"
                data-test="plan-price-kept"
            >
                {{ t('kinetix.billing_price_kept') }}
            </p>

            <KinetixBadge
                v-if="showTrial && plan.trialDays && plan.trialDays > 0"
                color="success"
                size="sm"
                class="mt-2"
                data-test="plan-trial"
            >
                {{
                    t(
                        startsTrial
                            ? 'kinetix.billing_trial_badge_no_card'
                            : 'kinetix.billing_trial_badge',
                        { days: plan.trialDays },
                    )
                }}
            </KinetixBadge>

            <ul :id="listId" class="mt-6 space-y-2.5 text-sm">
                <li
                    v-for="feature in shownHighlights"
                    :key="feature"
                    data-feature
                    class="gap-2 flex items-start"
                >
                    <Check class="mt-0.5 h-4 w-4 shrink-0 text-primary" />
                    <span class="font-medium text-foreground">{{
                        feature
                    }}</span>
                </li>

                <li
                    v-if="shownCapabilities.length && shownHighlights.length"
                    class="my-3 border-t border-border/60"
                    aria-hidden="true"
                ></li>

                <li
                    v-for="cap in shownCapabilities"
                    :key="cap.path"
                    data-feature
                    class="gap-2 flex items-start"
                >
                    <Check
                        v-if="cap.granted"
                        class="mt-0.5 h-4 w-4 shrink-0 text-primary"
                    />
                    <X
                        v-else
                        class="mt-0.5 h-4 w-4 shrink-0 text-muted-foreground/60"
                    />
                    <span
                        :class="
                            cap.granted
                                ? 'text-foreground'
                                : 'text-muted-foreground/70 line-through decoration-muted-foreground/30'
                        "
                    >
                        {{ cap.label }}
                    </span>
                </li>
            </ul>

            <button
                v-if="closedCount !== null"
                type="button"
                class="mt-3 gap-1 py-1 text-sm font-medium rounded-sm inline-flex items-center text-primary underline-offset-4 outline-none hover:underline focus-visible:ring-[3px] focus-visible:ring-ring/50"
                :aria-expanded="expanded"
                :aria-controls="listId"
                :aria-describedby="nameId"
                data-test="plan-features-toggle"
                @click="toggleFeatures"
            >
                {{
                    expanded
                        ? t('kinetix.billing_show_fewer_features')
                        : t('kinetix.billing_show_all_features', {
                              count: featureCount,
                          })
                }}
                <ChevronDown
                    class="size-4 shrink-0 transition-transform motion-reduce:transition-none"
                    :class="{ 'rotate-180': expanded }"
                    aria-hidden="true"
                />
            </button>
        </CardContent>

        <CardFooter>
            <div
                v-if="isActive && !convertsTrial"
                class="min-h-10 px-4 py-2 text-sm font-medium flex w-full items-center justify-center rounded-md border border-primary/20 bg-primary/10 text-center text-primary"
            >
                {{ t('kinetix.billing_current_plan') }}
            </div>
            <button
                v-else
                type="button"
                :class="
                    cn(
                        buttonVariants({
                            variant: secondary ? 'outline' : 'default',
                        }),
                        'min-h-10 h-auto! w-full whitespace-normal!',
                    )
                "
                :disabled="loading || !canSubscribe"
                :aria-describedby="disabledReasonId ?? undefined"
                @click="choose"
            >
                <Loader2
                    v-if="loading && chosen"
                    class="mr-2 h-4 w-4 animate-spin"
                    aria-hidden="true"
                />
                {{ ctaLabel }}
            </button>
        </CardFooter>

        <KinetixConfirmModal
            v-bind="confirmation"
            :open="confirming"
            @update:open="confirming = $event"
            @confirm="confirm"
        />
    </Card>
</template>
