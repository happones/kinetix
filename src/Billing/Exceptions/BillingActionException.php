<?php

declare(strict_types=1);

namespace Happones\Kinetix\Billing\Exceptions;

use RuntimeException;

/**
 * A billing action refused for a reason the customer can act on (no payment
 * method, trial already used). Its message is translated and meant to be
 * shown; any other exception from a billing action is a fault, reported and
 * answered with a generic message instead of its internals.
 */
class BillingActionException extends RuntimeException
{
    public static function paymentMethodRequired(): self
    {
        return new self((string) __('kinetix.billing_payment_required'));
    }

    public static function trialAlreadyUsed(): self
    {
        return new self((string) __('kinetix.billing_trial_already_used'));
    }

    public static function plansLockedDuringTrial(): self
    {
        return new self((string) __('kinetix.billing_plans_locked_during_trial'));
    }

    /**
     * Stripe holds a subscription of the billable that is not paid up
     * (`past_due`, `unpaid`): a new one would charge twice.
     */
    public static function subscriptionNeedsAttention(): self
    {
        return new self((string) __('kinetix.billing_subscription_needs_attention'));
    }

    /**
     * Stripe already holds more than one live subscription of the billable;
     * someone has to cancel the extra one before anything changes.
     */
    public static function duplicateSubscriptions(): self
    {
        return new self((string) __('kinetix.billing_duplicate_subscriptions'));
    }

    /**
     * Another request is changing the billable's subscription right now.
     */
    public static function subscriptionInProgress(): self
    {
        return new self((string) __('kinetix.billing_subscription_in_progress'));
    }
}
