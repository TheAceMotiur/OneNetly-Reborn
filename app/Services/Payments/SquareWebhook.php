<?php

namespace App\Services\Payments;

use App\Enums\PurchaseStatus;
use App\Models\Purchase;
use App\Services\PurchaseActivator;

class SquareWebhook
{
    public function __construct(private readonly PurchaseActivator $activator) {}

    /**
     * Verify the Square HMAC signature for this notification URL.
     */
    public function verify(string $payload, ?string $signature): bool
    {
        $key = (string) setting('square_webhook_signature_key');

        if ($key === '' || $signature === null || $signature === '') {
            return false;
        }

        $expected = base64_encode(hash_hmac('sha256', route('webhooks.square').$payload, $key, true));

        return hash_equals($expected, $signature);
    }

    /**
     * Activate the purchase behind a completed Square payment.
     *
     * @param  array<string, mixed>  $event
     */
    public function handle(array $event): bool
    {
        $type = (string) ($event['type'] ?? '');

        if (! in_array($type, ['payment.created', 'payment.updated'], true)) {
            return false;
        }

        $payment = (array) data_get($event, 'data.object.payment', []);

        if (strtoupper((string) ($payment['status'] ?? '')) !== 'COMPLETED') {
            return false;
        }

        $purchase = $this->purchaseFor($payment);

        if (! $purchase instanceof Purchase || $purchase->status !== PurchaseStatus::Pending) {
            return false;
        }

        $currency = strtoupper((string) data_get($payment, 'amount_money.currency', ''));

        if ($currency !== '' && $currency !== strtoupper((string) $purchase->currency)) {
            return false;
        }

        $paid = (int) data_get($payment, 'amount_money.amount', 0);

        if ($paid > 0 && $paid + 1 < (int) round((float) $purchase->amount * 100)) {
            return false;
        }

        $reference = (string) (data_get($payment, 'order_id') ?? data_get($payment, 'id') ?? '');

        return $this->activator->activate($purchase, [
            'payment_provider' => 'square',
            'provider_reference' => $reference !== '' ? $reference : $purchase->provider_reference,
            'payer_email' => filled(data_get($payment, 'buyer_email_address'))
                ? (string) data_get($payment, 'buyer_email_address')
                : $purchase->payer_email,
        ]);
    }

    /**
     * Find the purchase from the order reference we sent to Square.
     *
     * @param  array<string, mixed>  $payment
     */
    private function purchaseFor(array $payment): ?Purchase
    {
        $referenceId = (int) ($payment['reference_id'] ?? 0);

        if ($referenceId > 0) {
            return Purchase::query()->find($referenceId);
        }

        $orderId = (string) ($payment['order_id'] ?? '');

        if ($orderId === '') {
            return null;
        }

        return Purchase::query()->where('provider_reference', $orderId)->first();
    }
}
