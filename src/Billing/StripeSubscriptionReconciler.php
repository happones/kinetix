<?php

declare(strict_types=1);

namespace Happones\Kinetix\Billing;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Reads what Stripe holds for a billable's subscription of one type and
 * mirrors it onto the local Cashier row.
 *
 * The local row is written by Stripe's webhooks. When one is lost (a renewal,
 * the payment of an overdue invoice) the row keeps a stale status while Stripe
 * goes on charging, and the billable looks unsubscribed. Before a new
 * subscription is created, {@see BillingManager} asks this class whether
 * Stripe already holds a live one, so a team never pays two plans at once.
 *
 * Only methods of Cashier's `Billable` are used, never its classes, so the
 * package still loads in an application without Cashier.
 *
 * @internal
 */
final class StripeSubscriptionReconciler
{
    /**
     * Statuses of a subscription that no longer charges, or never started.
     * An `incomplete` one is the abandoned first payment handled locally.
     *
     * @var list<string>
     */
    private const NOT_LIVE = ['canceled', 'incomplete', 'incomplete_expired'];

    public function __construct(private readonly Model $billable, private readonly string $type) {}

    /**
     * The billable's live Stripe subscriptions of this type.
     *
     * Stripe lists every subscription that is not canceled when no status is
     * given. One belongs to this type when its metadata says so; without that
     * metadata (Kinetix did not write it before 0.296.0), when the local row
     * with its id has this type, or, with no local row either, when one of its
     * prices is a plan of the catalog.
     *
     * @return list<array<string, mixed>>
     */
    public function liveSubscriptions(): array
    {
        $customer = method_exists($this->billable, 'stripeId')
            ? $this->billable->stripeId()
            : ($this->billable->stripe_id ?? null);

        $list = $this->stripeClient()->subscriptions->all([
            'customer' => $customer,
            'limit'    => 100,
        ]);

        $localTypes = $this->subscriptions()->pluck('type', 'stripe_id')->all();

        $live = [];

        foreach ($list->data ?? [] as $subscription) {
            $data = self::toArray($subscription);

            if (in_array($data['status'] ?? null, self::NOT_LIVE, true)) {
                continue;
            }

            if ($this->belongsToType($data, $localTypes)) {
                $live[] = $data;
            }
        }

        return $live;
    }

    /**
     * Write a Stripe subscription onto its local row, creating the row when
     * the webhook that should have created it never arrived. The fields are
     * the ones Cashier's `customer.subscription.updated` handler writes.
     *
     * @param array<string, mixed> $data
     */
    public function mirror(array $data): Model
    {
        /** @var list<array<string, mixed>> $items */
        $items       = array_values($data['items']['data'] ?? []);
        $singlePrice = count($items) === 1;

        $subscription = $this->subscriptions()->firstOrNew(['stripe_id' => $data['id']]);

        $subscription->forceFill([
            'type'          => $subscription->getAttribute('type') ?? $this->type,
            'stripe_status' => (string) $data['status'],
            'stripe_price'  => $singlePrice ? ($items[0]['price']['id'] ?? null) : null,
            'quantity'      => $singlePrice ? ($items[0]['quantity'] ?? null) : null,
            'ends_at'       => $this->endsAt($data, $items),
        ]);

        if (isset($data['trial_end'])) {
            $subscription->setAttribute('trial_ends_at', Carbon::createFromTimestamp((int) $data['trial_end']));
        }

        $subscription->save();

        $this->mirrorItems($subscription, $items);

        $this->billable->unsetRelation('subscriptions');

        return $subscription;
    }

    /**
     * The billable's Cashier `subscriptions()` relation.
     */
    private function subscriptions(): HasMany
    {
        if (! method_exists($this->billable, 'subscriptions')) {
            throw new LogicException('The billable must use Cashier\'s Billable trait.');
        }

        return $this->billable->subscriptions();
    }

    /**
     * The Stripe client Cashier hands the billable.
     */
    private function stripeClient(): object
    {
        if (! method_exists($this->billable, 'stripe')) {
            throw new LogicException('The billable must use Cashier\'s Billable trait.');
        }

        return $this->billable->stripe();
    }

    /**
     * @param array<string, mixed>  $data
     * @param array<string, string> $localTypes Local type by Stripe id.
     */
    private function belongsToType(array $data, array $localTypes): bool
    {
        $metadataType = $data['metadata']['type'] ?? $data['metadata']['name'] ?? null;

        if (filled($metadataType)) {
            return $metadataType === $this->type;
        }

        $id = (string) ($data['id'] ?? '');

        if (array_key_exists($id, $localTypes)) {
            return $localTypes[$id] === $this->type;
        }

        foreach ($data['items']['data'] ?? [] as $item) {
            if (PlanCatalog::byPriceId($item['price']['id'] ?? null) !== null) {
                return true;
            }
        }

        return false;
    }

    /**
     * When the subscription stops charging: the end of the trial or of the
     * period for one set to cancel then, the cancellation date otherwise. The
     * period end sits on the subscription in older Stripe API versions and on
     * its items in newer ones.
     *
     * @param array<string, mixed>       $data
     * @param list<array<string, mixed>> $items
     */
    private function endsAt(array $data, array $items): ?Carbon
    {
        if ($data['cancel_at_period_end'] ?? false) {
            $trialEnd = isset($data['trial_end']) ? (int) $data['trial_end'] : null;

            if ($trialEnd !== null && $trialEnd > now()->getTimestamp()) {
                return Carbon::createFromTimestamp($trialEnd);
            }

            $periodEnd = $data['current_period_end'] ?? $items[0]['current_period_end'] ?? $data['cancel_at'] ?? null;

            return $periodEnd !== null ? Carbon::createFromTimestamp((int) $periodEnd) : null;
        }

        $cancelAt = $data['cancel_at'] ?? $data['canceled_at'] ?? null;

        return $cancelAt !== null ? Carbon::createFromTimestamp((int) $cancelAt) : null;
    }

    /**
     * @param list<array<string, mixed>> $items
     */
    private function mirrorItems(Model $subscription, array $items): void
    {
        if (! method_exists($subscription, 'items')) {
            return;
        }

        $ids = [];

        foreach ($items as $item) {
            $ids[]   = $item['id'];
            $product = $item['price']['product'] ?? null;

            $subscription->items()->updateOrCreate(['stripe_id' => $item['id']], [
                'stripe_product' => is_array($product) ? ($product['id'] ?? null) : $product,
                'stripe_price'   => $item['price']['id'] ?? null,
                'quantity'       => $item['quantity']    ?? null,
            ]);
        }

        $subscription->items()->whereNotIn('stripe_id', $ids)->delete();
    }

    /**
     * @return array<string, mixed>
     */
    private static function toArray(mixed $subscription): array
    {
        if (is_array($subscription)) {
            return $subscription;
        }

        if (is_object($subscription) && method_exists($subscription, 'toArray')) {
            return (array) $subscription->toArray();
        }

        return (array) json_decode((string) json_encode($subscription), true);
    }
}
