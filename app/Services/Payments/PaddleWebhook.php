<?php

namespace App\Services\Payments;

use App\Enums\PurchaseStatus;
use App\Models\Purchase;
use App\Services\PurchaseActivator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class PaddleWebhook
{
    public function __construct(private readonly PurchaseActivator $activator) {}

    /**
     * Verify the Paddle-Signature header (HMAC-SHA256 over "ts:body").
     */
    public function verify(string $payload, ?string $header): bool
    {
        $secret = (string) setting('paddle_webhook_secret');

        if ($secret === '' || $header === null || $header === '') {
            return false;
        }

        $timestamp = null;
        $signatures = [];

        foreach (explode(';', $header) as $part) {
            $pair = explode('=', $part, 2);

            if (count($pair) !== 2) {
                continue;
            }

            if ($pair[0] === 'ts') {
                $timestamp = $pair[1];
            } elseif ($pair[0] === 'h1') {
                $signatures[] = $pair[1];
            }
        }

        if ($timestamp === null || ! ctype_digit($timestamp) || $signatures === []) {
            return false;
        }

        if (abs(Carbon::now()->getTimestamp() - (int) $timestamp) > 300) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.':'.$payload, $secret);

        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Activate or renew the purchase behind a completed Paddle transaction.
     *
     * @param  array<string, mixed>  $event
     */
    public function handle(array $event): bool
    {
        if (($event['event_type'] ?? '') !== 'transaction.completed') {
            return false;
        }

        $eventId = (string) ($event['event_id'] ?? '');

        if ($eventId !== '' && ! Cache::add('paddle:event:'.$eventId, true, Carbon::now()->addDays(7))) {
            return false;
        }

        $transaction = (array) ($event['data'] ?? []);
        $purchase = $this->purchaseFor($transaction);

        if (! $purchase instanceof Purchase) {
            return false;
        }

        $currency = strtoupper((string) ($transaction['currency_code'] ?? ''));

        if ($currency !== '' && $currency !== strtoupper((string) $purchase->currency)) {
            return false;
        }

        $paid = (int) data_get($transaction, 'details.totals.total', 0);

        if ($paid > 0 && $paid + 1 < (int) round((float) $purchase->amount * 100)) {
            return false;
        }

        $subscriptionId = filled($transaction['subscription_id'] ?? null)
            ? (string) $transaction['subscription_id']
            : null;

        if ($purchase->status === PurchaseStatus::Pending) {
            return $this->activator->activate($purchase, [
                'payment_provider' => 'paddle',
                'provider_reference' => filled($transaction['id'] ?? null)
                    ? (string) $transaction['id']
                    : $purchase->provider_reference,
                'provider_subscription_id' => $subscriptionId ?? $purchase->provider_subscription_id,
            ]);
        }

        if ($subscriptionId !== null && $purchase->provider_subscription_id === $subscriptionId) {
            return $this->activator->renew($purchase);
        }

        return false;
    }

    /**
     * Find the purchase from our custom data, the subscription, or the transaction.
     *
     * @param  array<string, mixed>  $transaction
     */
    private function purchaseFor(array $transaction): ?Purchase
    {
        $purchaseId = (int) data_get($transaction, 'custom_data.purchase_id', 0);

        if ($purchaseId > 0) {
            return Purchase::query()->find($purchaseId);
        }

        $subscriptionId = (string) ($transaction['subscription_id'] ?? '');

        if ($subscriptionId !== '') {
            return Purchase::query()
                ->where('provider_subscription_id', $subscriptionId)
                ->latest('id')
                ->first();
        }

        $transactionId = (string) ($transaction['id'] ?? '');

        if ($transactionId === '') {
            return null;
        }

        return Purchase::query()->where('provider_reference', $transactionId)->first();
    }
}
