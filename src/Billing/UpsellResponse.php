<?php

declare(strict_types=1);

namespace Happones\Kinetix\Billing;

use Happones\Kinetix\Billing\Exceptions\PlanFeatureUnavailableException;
use Happones\Kinetix\Flash\KinetixFlash;
use Happones\Kinetix\Support\ConfigCallback;
use Illuminate\Contracts\Support\Responsable;
use LogicException;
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
 *
 * The app can answer instead, per person: `kinetix.billing.upsell` is a
 * `[Class::class, 'method']` given `($request, $denial)`. It returns the
 * response (someone who can't buy a plan is told whom to ask, once), or null
 * for the answer above. Nothing is flashed before it runs.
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
        $custom = self::custom($denial);

        if ($custom !== null) {
            return $custom;
        }

        $message    = $denial->getMessage();
        $upgradeUrl = config('kinetix.billing.upgrade_url');

        if (! request()->expectsJson() && is_string($upgradeUrl) && $upgradeUrl !== '') {
            KinetixFlash::info($message);

            return redirect($upgradeUrl)->with('message', $message);
        }

        throw $denial;
    }

    /**
     * The app's own answer (`kinetix.billing.upsell`), or null to keep Kinetix's.
     */
    private static function custom(PlanFeatureUnavailableException $denial): ?Response
    {
        $callback = ConfigCallback::resolve(config('kinetix.billing.upsell'));

        if ($callback === null) {
            return null;
        }

        $request  = request();
        $response = $callback($request, $denial);

        if ($response instanceof Responsable) {
            $response = $response->toResponse($request);
        }

        if ($response === null || $response instanceof Response) {
            return $response;
        }

        throw new LogicException(sprintf(
            'kinetix.billing.upsell must return a Response, a Responsable or null; it returned %s.',
            get_debug_type($response),
        ));
    }
}
