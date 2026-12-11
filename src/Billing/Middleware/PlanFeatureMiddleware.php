<?php

declare(strict_types=1);

namespace Happones\Kinetix\Billing\Middleware;

use Closure;
use Happones\Kinetix\Billing\BillingManager;
use Happones\Kinetix\Billing\Exceptions\PlanFeatureUnavailableException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gate a route on a plan feature: `->middleware('plan.feature:capabilities.api')`.
 *
 * Resolves the billable through {@see BillingManager}
 * and answers 403 when the current plan does not grant the dot-path feature:
 * a {@see PlanFeatureUnavailableException} carrying `$feature`, so the app's
 * error page can offer an upgrade instead of a permission message.
 */
class PlanFeatureMiddleware
{
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $billable = BillingManager::resolve()->billable();

        $allowed = method_exists($billable, 'canUseFeature')
            && $billable->canUseFeature($feature);

        if (! $allowed) {
            throw new PlanFeatureUnavailableException($feature);
        }

        return $next($request);
    }
}
