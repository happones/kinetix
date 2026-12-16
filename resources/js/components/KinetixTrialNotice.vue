<script setup lang="ts">
import { CreditCard, Gift } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { noCardTrialOffer } from '@/composables/kinetixBillingTrial';
import type { KinetixPlanData } from '@/types/kinetix';
import KinetixAlert from './KinetixAlert.vue';
import KinetixBadge from './primitives/KinetixBadge.vue';

/**
 * Says the no-card trial is on offer: how many days, and that it asks for no
 * card. Show it above the plans while the billing page's `trialAvailable` is
 * true:
 *
 *     <KinetixTrialNotice v-if="trialAvailable" :plans="plans" />
 *
 * The days come from the plans' own `trialDays` ("up to N" when they differ).
 * Without `plans` it only says that no payment method is required.
 */
const props = withDefaults(defineProps<{ plans?: KinetixPlanData[] }>(), {
    plans: () => [],
});

const { t } = useI18n();

const offer = computed(() => noCardTrialOffer(props.plans, true));

const title = computed(() => {
    if (!offer.value) {
        return t('kinetix.billing_trial_notice_title');
    }

    return t(
        offer.value.minDays === offer.value.maxDays
            ? 'kinetix.billing_trial_offer_title'
            : 'kinetix.billing_trial_offer_title_up_to',
        { days: offer.value.maxDays },
    );
});

const description = computed(() => {
    if (!offer.value) {
        return t('kinetix.billing_trial_notice_description');
    }

    return t(
        offer.value.everyPaidPlan
            ? 'kinetix.billing_trial_offer_description'
            : 'kinetix.billing_trial_offer_description_some',
    );
});
</script>

<template>
    <KinetixAlert
        color="success"
        :icon="Gift"
        :sr-label="false"
        data-test="billing-trial-notice"
    >
        <template #title>
            <span class="gap-x-2 gap-y-1 flex flex-wrap items-center">
                {{ title }}
                <KinetixBadge v-if="offer" color="success" class="gap-1">
                    <CreditCard class="size-3" aria-hidden="true" />
                    {{ t('kinetix.billing_no_card_required') }}
                </KinetixBadge>
            </span>
        </template>
        {{ description }}
    </KinetixAlert>
</template>
