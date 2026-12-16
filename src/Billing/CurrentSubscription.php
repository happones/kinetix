<?php

declare(strict_types=1);

namespace Happones\Kinetix\Billing;

/**
 * The subscription of a type that a billable's plan and billing page are read
 * from.
 *
 * Cashier's `subscription($type)` answers the newest row of the type, whatever
 * its state. A billable with two rows of a type, the newer one ended (a
 * duplicate canceled in Stripe), would then lose the plan the older one still
 * pays for, and cancel or swap the ended one. The newest row that is still
 * valid (active, on trial or in its grace period) is taken instead; the newest
 * row only when none is.
 *
 * @internal
 */
final class CurrentSubscription
{
    public static function of(object $billable, string $type): ?object
    {
        if (! method_exists($billable, 'subscription')) {
            return null;
        }

        // Asked first, so a billable that chooses its own subscription keeps
        // its answer whenever that one holds.
        $subscription = $billable->subscription($type);

        if (! is_object($subscription)) {
            return null;
        }

        if (self::valid($subscription) || ! method_exists($billable, 'subscriptions')) {
            return $subscription;
        }

        // Cashier's relation, newest first: the one `subscription()` read.
        foreach ($billable->subscriptions ?? [] as $candidate) {
            if (is_object($candidate) && ($candidate->type ?? null) === $type && self::valid($candidate)) {
                return $candidate;
            }
        }

        return $subscription;
    }

    /**
     * Cashier's `valid()`. A record without it (a host's own subscription
     * model) counts as valid.
     */
    public static function valid(object $subscription): bool
    {
        return ! method_exists($subscription, 'valid') || $subscription->valid();
    }

    /**
     * Whether Stripe still holds the subscription though it gives no access:
     * a payment is overdue (`past_due`, `unpaid`) or it is paused. It is not
     * over, so nothing may start next to it.
     */
    public static function open(object $subscription): bool
    {
        $status = $subscription->stripe_status ?? null;

        if (blank($status) || in_array($status, StripeSubscriptionReconciler::NOT_LIVE, true)) {
            return false;
        }

        return ($subscription->ends_at ?? null) === null;
    }
}
