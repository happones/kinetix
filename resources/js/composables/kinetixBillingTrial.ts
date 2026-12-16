import type { KinetixPlanData } from '@/types/kinetix';

/**
 * What the no-card trial means for a list of plans. One home for the rule, so
 * the plan cards, the notice above them and the page agree on which plans
 * start a trial. `trialAvailable` is the billing page's prop: the server's word
 * on whether this billable can still start one.
 */
type TrialPlan = Pick<KinetixPlanData, 'isFree' | 'trialDays'>;

export interface KinetixTrialOffer {
    /** Shortest and longest trial among the plans that have one. */
    minDays: number;
    maxDays: number;
    /** Whether every paid plan starts a trial: none of them asks for a card. */
    everyPaidPlan: boolean;
}

/** Choosing this plan starts its no-card trial instead of a payment. */
export function startsNoCardTrial(
    plan: TrialPlan,
    trialAvailable: boolean,
): boolean {
    return trialAvailable && !plan.isFree && (plan.trialDays ?? 0) > 0;
}

/** The trial the plans offer, or null when none of them starts one. */
export function noCardTrialOffer(
    plans: readonly TrialPlan[],
    trialAvailable: boolean,
): KinetixTrialOffer | null {
    const paid = plans.filter((plan) => !plan.isFree);
    const days = paid
        .filter((plan) => startsNoCardTrial(plan, trialAvailable))
        .map((plan) => plan.trialDays ?? 0);

    if (days.length === 0) {
        return null;
    }

    return {
        minDays: Math.min(...days),
        maxDays: Math.max(...days),
        everyPaidPlan: days.length === paid.length,
    };
}

/**
 * Whether the page should ask for a card: some plan on it is paid for up
 * front. False only while every paid plan starts a no-card trial.
 */
export function plansNeedPaymentMethod(
    plans: readonly TrialPlan[],
    trialAvailable: boolean,
): boolean {
    return !(noCardTrialOffer(plans, trialAvailable)?.everyPaidPlan ?? false);
}
