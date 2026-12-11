<?php

declare(strict_types=1);

namespace Happones\Kinetix\Billing;

use Happones\Kinetix\Billing\Exceptions\PlanFeatureUnavailableException;
use Happones\Kinetix\Flash\KinetixFlash;
use Symfony\Component\HttpFoundation\Response;

/**
 * The single answer to "the plan doesn't include this".
 *
 * A denied WEB request redirects to the configured upgrade page
 * (`kinetix.billing.upgrade_url`) carrying the message as a flash + toast —
 * the upsell pattern, which sells instead of scolding. JSON requests, and web
 * requests in an app with no upgrade page configured, get a 403 with the same
 * message: a {@see PlanFeatureUnavailableException}, so the app's error page
 * can tell it from a permission 403.
 *
 * Shared by `kinetix.plan` ({@see Middleware\EnsurePlanCapability}) and by
 * every plan/limit denial coming out of the entitlements layer, so a user
 * never sees two different behaviors for the same refusal.
 */
final class UpsellResponse
{
    /**
     * @return Response the redirect, when one applies; otherwise this throws
     */
    public static function make(string $message): Response
    {
        return self::forDenial(new PlanFeatureUnavailableException(message: $message));
    }

    /**
     * The same answer for a denial that names what the plan lacks.
     *
     * @throws PlanFeatureUnavailableException when no redirect applies
     *
     * @return Response the redirect to the upgrade page
     */
    public static function forDenial(PlanFeatureUnavailableException $denial): Response
    {
        $message    = $denial->getMessage();
        $upgradeUrl = config('kinetix.billing.upgrade_url');

        if (! request()->expectsJson() && is_string($upgradeUrl) && $upgradeUrl !== '') {
            KinetixFlash::info($message);

            return redirect($upgradeUrl)->with('message', $message);
        }

        throw $denial;
    }
}
