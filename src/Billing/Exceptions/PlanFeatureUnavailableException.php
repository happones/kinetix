<?php

declare(strict_types=1);

namespace Happones\Kinetix\Billing\Exceptions;

use Happones\Kinetix\Billing\UpsellResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * The tenant's plan does not include what the request asked for: the 403
 * behind `plan.feature`, `kinetix.plan` and a plan or usage-limit denial of
 * `kinetix.entitled` (see {@see UpsellResponse}).
 *
 * It renders exactly like `abort(403)`, so an app that does not handle it sees
 * no change. An app's error page can tell it apart from a permission 403
 * (`$e instanceof PlanFeatureUnavailableException`) and offer an upgrade
 * instead of "ask an admin for access".
 */
class PlanFeatureUnavailableException extends HttpException
{
    public function __construct(
        /** The plan feature dot-path that refused (`capabilities.api`, `usage.projects`); null when unknown. */
        public readonly ?string $feature = null,
        /** The entitlement that refused, when the denial came from `kinetix.entitled`. */
        public readonly ?string $entitlement = null,
        /** The entitlement's label (its name when none was declared), for upgrade copy. */
        public readonly ?string $label = null,
        /** True when the plan includes the feature but its usage limit is used up. */
        public readonly bool $limitReached = false,
        ?string $message = null,
    ) {
        parent::__construct(403, $message ?? (string) __('kinetix.billing_feature_unavailable'));
    }
}
