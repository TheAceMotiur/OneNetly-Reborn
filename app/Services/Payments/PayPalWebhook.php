<?php

namespace App\Services\Payments;

use App\Enums\PurchaseStatus;
use App\Models\Purchase;
use App\Services\PurchaseActivator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class PayPalWebhook
{
    public function __construct(
        private readonly PayPalClient $client,
        private readonly PurchaseActivator $activator,
    ) {}

    /**
     * Verify the notification signature with PayPal.
     *
     * @param  array<string, mixed>  $event
     */
    public function verify(Request $request, array $event): bool
    {
        return $this->client->verifyWebhook([
            'auth_algo' => $request->header('PAYPAL-AUTH-ALGO'),
            'cert_url' => $request->header('PAYPAL-CERT-URL'),
            'transmission_id' => $request->header('PAYPAL-TRANSMISSION-ID'),
            'transmission_sig' => $request->header('PAYPAL-TRANSMISSION-SIG'),
            'transmission_time' => $request->header('PAYPAL-TRANSMISSION-TIME'),
        ], $event);
    }

    /**
     * Activate a purchase or renew a subscription from a PayPal event.
     *
     * @param  array<string, mixed>  $event
     */
    public function handle(array $event): bool
    {
        /** @var array<string, mixed> $resource */
        $resource = (array) ($event['resource'] ?? []);

        return match ((string) ($event['event_type'] ?? '')) {
            'PAYMENT.CAPTURE.COMPLETED' => $this->captured($resource),
            'BILLING.SUBSCRIPTION.ACTIVATED' => $this->subscriptionActivated($resource),
            'PAYMENT.SALE.COMPLETED' => $this->saleCompleted($resource),
            default => false,
        };
    }

    /**
     * Activate the purchase behind a completed one-off capture.
     *
     * @param  array<string, mixed>  $resource
     */
    private function captured(array $resource): bool
    {
        if (strtoupper((string) ($resource['status'] ?? '')) !== 'COMPLETED') {
            return false;
        }

        $purchase = $this->purchaseForCapture($resource);

        if (! $purchase instanceof Purchase || $purchase->status !== PurchaseStatus::Pending) {
            return false;
        }

        $currency = strtoupper((string) data_get($resource, 'amount.currency_code', ''));

        if ($currency !== '' && $currency !== strtoupper((string) $purchase->currency)) {
            return false;
        }

        $paid = (float) data_get($resource, 'amount.value', 0);

        if ($paid > 0 && $paid + 0.01 < round((float) $purchase->amount, 2)) {
            return false;
        }

        $captureId = (string) ($resource['id'] ?? '');
        $payerEmail = (string) data_get($resource, 'payer.email_address', '');

        return $this->activator->activate($purchase, [
            'payment_provider' => 'paypal',
            'provider_reference' => (string) (data_get($resource, 'supplementary_data.related_ids.order_id')
                ?? $purchase->provider_reference),
            ...($captureId !== '' ? ['paypal_transaction_id' => $captureId] : []),
            ...($payerEmail !== '' ? ['payer_email' => $payerEmail] : []),
        ]);
    }

    /**
     * Activate a purchase once its subscription becomes active.
     *
     * @param  array<string, mixed>  $resource
     */
    private function subscriptionActivated(array $resource): bool
    {
        if (strtoupper((string) ($resource['status'] ?? '')) !== 'ACTIVE') {
            return false;
        }

        $subscriptionId = (string) ($resource['id'] ?? '');

        if ($subscriptionId === '') {
            return false;
        }

        $purchase = $this->purchaseForSubscription($subscriptionId, (int) ($resource['custom_id'] ?? 0));

        if (! $purchase instanceof Purchase || $purchase->status !== PurchaseStatus::Pending) {
            return false;
        }

        $payerEmail = (string) data_get($resource, 'subscriber.email_address', '');

        return $this->activator->activate($purchase, [
            'payment_provider' => 'paypal',
            'provider_reference' => $subscriptionId,
            'provider_subscription_id' => $subscriptionId,
            ...($payerEmail !== '' ? ['payer_email' => $payerEmail] : []),
        ]);
    }

    /**
     * Activate or extend a subscription from a completed sale.
     *
     * PayPal sends PAYMENT.SALE.COMPLETED for the first payment and for every
     * renewal. The sale ID is remembered so a retried notification cannot
     * extend the same period twice.
     *
     * @param  array<string, mixed>  $resource
     */
    private function saleCompleted(array $resource): bool
    {
        $subscriptionId = (string) ($resource['billing_agreement_id'] ?? '');

        if ($subscriptionId === '') {
            return false;
        }

        $saleId = (string) ($resource['id'] ?? '');

        if ($saleId !== '' && ! Cache::add('paypal:sale:'.$saleId, true, now()->addDays(30))) {
            return false;
        }

        $purchase = $this->purchaseForSubscription($subscriptionId);

        if (! $purchase instanceof Purchase) {
            return false;
        }

        $currency = strtoupper((string) data_get($resource, 'amount.currency_code', ''));

        if ($currency !== '' && $currency !== strtoupper((string) $purchase->currency)) {
            return false;
        }

        if ($saleId !== '') {
            $purchase->paypal_transaction_id = $saleId;
            $purchase->save();
        }

        if ($purchase->status !== PurchaseStatus::Completed) {
            return $this->activator->activate($purchase, [
                'payment_provider' => 'paypal',
                'provider_reference' => $subscriptionId,
                'provider_subscription_id' => $subscriptionId,
            ]);
        }

        return $this->activator->renew($purchase);
    }

    /**
     * Find the purchase from the capture's custom ID or its order ID.
     *
     * @param  array<string, mixed>  $resource
     */
    private function purchaseForCapture(array $resource): ?Purchase
    {
        $purchaseId = (int) ($resource['custom_id'] ?? 0);

        if ($purchaseId > 0) {
            $purchase = Purchase::query()->find($purchaseId);

            if ($purchase instanceof Purchase) {
                return $purchase;
            }
        }

        $orderId = (string) data_get($resource, 'supplementary_data.related_ids.order_id', '');

        if ($orderId === '') {
            return null;
        }

        return Purchase::query()->where('provider_reference', $orderId)->first();
    }

    /**
     * Find the purchase behind a subscription or subscription payment.
     */
    private function purchaseForSubscription(string $subscriptionId, int $purchaseId = 0): ?Purchase
    {
        if ($purchaseId > 0) {
            $purchase = Purchase::query()->find($purchaseId);

            if ($purchase instanceof Purchase) {
                return $purchase;
            }
        }

        return Purchase::query()
            ->where('provider_subscription_id', $subscriptionId)
            ->orWhere('provider_reference', $subscriptionId)
            ->first();
    }
}
