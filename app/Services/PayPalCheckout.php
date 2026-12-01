<?php

namespace App\Services;

use App\Models\Purchase;
use App\Services\Payments\PayPalClient;
use RuntimeException;

class PayPalCheckout
{
    public function __construct(private readonly PayPalClient $client) {}

    /**
     * Determine whether PayPal Business checkout is configured.
     */
    public function configured(): bool
    {
        return $this->client->configured();
    }

    /**
     * Start the PayPal checkout that matches the purchase.
     *
     * A plan with a billing period becomes a PayPal subscription so renewals
     * are charged automatically. Lifetime plans stay one-off Orders v2 orders.
     *
     * @return array{id: string, url: string, subscription: string|null}
     */
    public function checkout(Purchase $purchase): array
    {
        if (! $this->configured()) {
            throw new RuntimeException(__('PayPal Business credentials are not configured.'));
        }

        $purchase->loadMissing('plan');

        if ($purchase->plan?->durationDaysFor($purchase->billing_cycle) !== null) {
            return $this->client->createSubscription($purchase);
        }

        return $this->client->createOrder($purchase);
    }
}
