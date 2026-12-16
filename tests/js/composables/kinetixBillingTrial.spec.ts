import { describe, expect, it } from 'vitest';
import {
    noCardTrialOffer,
    plansNeedPaymentMethod,
    startsNoCardTrial,
} from '@/composables/kinetixBillingTrial';

const paid = (trialDays: number | null) => ({ isFree: false, trialDays });
const free = (trialDays: number | null = null) => ({ isFree: true, trialDays });

describe('kinetixBillingTrial', () => {
    it('starts a trial only on a paid plan with days, while one is left', () => {
        expect(startsNoCardTrial(paid(15), true)).toBe(true);
        expect(startsNoCardTrial(paid(15), false)).toBe(false);
        expect(startsNoCardTrial(paid(0), true)).toBe(false);
        expect(startsNoCardTrial(paid(null), true)).toBe(false);
        expect(startsNoCardTrial(free(15), true)).toBe(false);
    });

    it('sums up the offer over the paid plans', () => {
        expect(noCardTrialOffer([free(), paid(14), paid(30)], true)).toEqual({
            minDays: 14,
            maxDays: 30,
            everyPaidPlan: true,
        });
        expect(
            noCardTrialOffer([paid(14), paid(null)], true)?.everyPaidPlan,
        ).toBe(false);
        expect(noCardTrialOffer([free(15)], true)).toBeNull();
        expect(noCardTrialOffer([paid(14)], false)).toBeNull();
        expect(noCardTrialOffer([], true)).toBeNull();
    });

    it('asks for a card unless every paid plan starts a trial', () => {
        expect(plansNeedPaymentMethod([free(), paid(15)], true)).toBe(false);
        expect(plansNeedPaymentMethod([paid(15), paid(null)], true)).toBe(true);
        // Trial used up, or a card-upfront trial.
        expect(plansNeedPaymentMethod([paid(15)], false)).toBe(true);
    });
});
