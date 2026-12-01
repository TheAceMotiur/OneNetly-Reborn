<?php

namespace App\Services\Payments;

use App\Enums\PurchaseStatus;
use App\Models\Purchase;
use App\Services\PurchaseActivator;

class StripeWebhook
{
    public function __construct(private readonly PurchaseActivator $activator) {}

    /**
     * Verify the Stripe-Signature header against the webhook secret.
     */
    public function verify(string $payload, ?string $header): bool
    {
        $secret = (string) setting('stripe_webhook_secret');

        if ($secret === '' || $header === null || $header === '') {
            return false;
        }

        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $header) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');

            if ($key === 't' && $value !== '') {
                $timestamp = (int) $value;
            }

            if ($key === 'v1' && $value !== '') {
                $signatures[] = $value;
            }
        }

        if ($timestamp === null || $signatures === []) {
            return false;
        }

        if (abs(time() - $timestamp) > 300) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$payload, $secret);

        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Handle the events that activate or renew a purchase.
     *
     * @param  array<string, mixed>  $event
     */
    public function handle(array $event): bool
    {
        $object = (array) data_get($event, 'data.object', []);

        return match ((string) ($event['type'] ?? '')) {
            'checkout.session.completed' => $this->completed($object),
            'invoice.paid' => $this->renewed($object),
            default => false,
        };
    }

    /**
     * Activate the purchase behind a finished checkout session.
     *
     * @param  array<string, mixed>  $session
     */
    private function completed(array $session): bool
    {
        $status = (string) ($session['payment_status'] ?? 'paid');

        if (! in_array($status, ['paid', 'no_payment_required'], true)) {
            return false;
        }

        $purchaseId = (int) (data_get($session, 'metadata.purchase_id') ?? data_get($session, 'client_reference_id') ?? 0);
        $purchase = Purchase::query()->find($purchaseId);

        if (! $purchase instanceof Purchase || $purchase->status !== PurchaseStatus::Pending) {
            return false;
        }

        $currency = strtoupper((string) ($session['currency'] ?? ''));

        if ($currency !== '' && $currency !== strtoupper((string) $purchase->currency)) {
            return false;
        }

        $paid = (int) ($session['amount_total'] ?? 0);

        if ($paid > 0 && $paid + 1 < (int) round((float) $purchase->amount * 100)) {
            return false;
        }

        return $this->activator->activate($purchase, [
            'payment_provider' => 'stripe',
            'provider_reference' => (string) ($session['id'] ?? ''),
            'provider_subscription_id' => filled($session['subscription'] ?? null) ? (string) $session['subscription'] : null,
            'payer_email' => filled(data_get($session, 'customer_details.email'))
                ? (string) data_get($session, 'customer_details.email')
                : $purchase->payer_email,
        ]);
    }

    /**
     * Extend a Stripe subscription purchase after a paid invoice.
     *
     * @param  array<string, mixed>  $invoice
     */
    private function renewed(array $invoice): bool
    {
        if ((string) ($invoice['status'] ?? 'paid') !== 'paid') {
            return false;
        }

        $subscriptionId = (string) (
            data_get($invoice, 'subscription')
            ?? data_get($invoice, 'parent.subscription_details.subscription')
            ?? ''
        );

        if ($subscriptionId === '') {
            return false;
        }

        $purchase = Purchase::query()
            ->where('provider_subscription_id', $subscriptionId)
            ->first();

        if (! $purchase instanceof Purchase) {
            return false;
        }

        return $this->activator->renew($purchase);
    }
}
