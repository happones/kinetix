<?php

declare(strict_types=1);

namespace Happones\Kinetix\Billing;

use Happones\Kinetix\Support\KinetixTeams;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\PermissionRegistrar;

/**
 * Registers the billing endpoints. Call from a routes file for full control:
 *
 *     \Happones\Kinetix\Billing\BillingRoutes::register();
 *
 * or let the service provider register them automatically when
 * `kinetix.billing.enabled` and `kinetix.billing.auto_routes` are both true.
 */
class BillingRoutes
{
    public static function register(): void
    {
        $prefix     = (string) config('kinetix.billing.route_prefix', 'billing');
        $teamInHost = KinetixTeams::enabledFor('billing') && KinetixTeams::inHost();

        if (KinetixTeams::enabledFor('billing') && config('kinetix.tenancy.subdomain') === null && ! $teamInHost) {
            $prefix = '{team}/'.$prefix;
        }
        $name       = (string) config('kinetix.billing.route_name', 'billing.');
        $middleware = (array) config('kinetix.billing.middleware', ['web', 'auth']);
        $controller = BillingController::class;

        // Roles answer in the URL's team, as on every other team route.
        if (config('kinetix.teams', false) && class_exists(PermissionRegistrar::class)) {
            $middleware[] = 'kinetix.permissions.team';
        }

        // An admin impersonating someone may see their plan and invoices, but
        // never subscribe, cancel or change how they pay. Then the host's own
        // `kinetix.module_middleware.billing`.
        $middleware[] = 'kinetix.impersonation.protect:writes';
        $middleware   = [...$middleware, ...array_values((array) config('kinetix.module_middleware.billing', []))];

        // With the team in the host the parameter keeps its `{team}` name, so
        // the URLs the host builds (`route('billing.index', ['team' => …])`)
        // do not change with the tenancy mode.
        ($teamInHost ? KinetixTeams::routes($middleware, 'team') : Route::middleware($middleware))
            ->prefix($prefix)
            ->name($name)
            // The routes declare their `{team}` (KinetixTeams::teamParameters()),
            // so they resolve the team even where the host turned `{team}` off.
            ->group(fn () => Route::group(['kinetix_team_parameter' => 'team'], function () use ($controller): void {
                Route::get('/', [$controller, 'index'])->name('index');
                Route::post('subscribe', [$controller, 'subscribe'])->name('subscribe');
                Route::post('payment-methods', [$controller, 'addPaymentMethod'])->name('payment-methods.add');
                Route::delete('payment-methods/{id}', [$controller, 'removePaymentMethod'])->name('payment-methods.remove');
                Route::get('invoices/{id}/download', [$controller, 'downloadInvoice'])->name('invoices.download');
                Route::post('cancel', [$controller, 'cancel'])->name('cancel');
                Route::post('resume', [$controller, 'resume'])->name('resume');
            }));
    }
}
