<?php

namespace App\Services;

use App\Enums\PurchaseStatus;
use App\Mail\PurchaseConfirmed;
use App\Models\Purchase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Throwable;

class PayPalIpn
{
    public function __construct(private PayPalCheckout $paypal) {}

    /**
     * Ask PayPal whether a notification really came from them.
     */
    public function verified(string $body): bool
    {
        $response = Http::timeout(15)
            ->withBody('cmd=_notify-validate&'.$body, 'application/x-www-form-urlencoded')
            ->post((string) config('services.paypal.ipn_verify_url'));

        return $response->successful()
            && trim($response->body()) === 'VERIFIED';
    }

    /**
     * Activate the plan paid for by a verified notification.
     *
     * @param  array<string, mixed>  $payload
     */
    public function apply(array $payload): bool
    {
        if (! $this->isCompletedPayment($payload)) {
            return false;
        }

        $purchaseId = (int) ($payload['invoice'] ?? $payload['item_number'] ?? 0);

        $purchase = Purchase::query()->find($purchaseId);

        if (! $purchase instanceof Purchase || ! $this->matchesOrder($payload, $purchase)) {
            return false;
        }

        if ($purchase->status !== PurchaseStatus::Pending) {
            return false;
        }

        return $this->activate($purchase, $payload);
    }

    /**
     * Determine whether the notification reports a finished payment.
     *
     * @param  array<string, mixed>  $payload
     */
    private function isCompletedPayment(array $payload): bool
    {
        if (strcasecmp((string) ($payload['payment_status'] ?? ''), 'Completed') !== 0) {
            return false;
        }

        $type = strtolower((string) ($payload['txn_type'] ?? ''));

        return $type === '' || in_array($type, ['web_accept', 'cart'], true);
    }

    /**
     * Compare the notification amount and receiver with the stored purchase.
     *
     * @param  array<string, mixed>  $payload
     */
    private function matchesOrder(array $payload, Purchase $purchase): bool
    {
        $receiver = strtolower(trim((string) ($payload['receiver_email'] ?? $payload['business'] ?? '')));
        $owner = strtolower((string) $this->paypal->email());

        if ($receiver === '' || $owner === '' || $receiver !== $owner) {
            return false;
        }

        $currency = strtoupper((string) ($payload['mc_currency'] ?? ''));

        if ($currency !== '' && $currency !== strtoupper((string) $purchase->currency)) {
            return false;
        }

        $paid = round((float) ($payload['mc_gross'] ?? 0), 2);

        return $paid + 0.01 >= round((float) $purchase->amount, 2);
    }

    /**
     * Mark the purchase paid and start its billing period.
     *
     * @param  array<string, mixed>  $payload
     */
    private function activate(Purchase $purchase, array $payload): bool
    {
        $purchase->loadMissing('plan');

        $purchase->status = PurchaseStatus::Completed;
        $purchase->payment_date = Carbon::now();

        $transactionId = trim((string) ($payload['txn_id'] ?? ''));

        if ($transactionId !== '') {
            $purchase->paypal_transaction_id = $transactionId;
        }

        $payerEmail = trim((string) ($payload['payer_email'] ?? ''));

        if ($payerEmail !== '') {
            $purchase->payer_email = $payerEmail;
        }

        if ($purchase->expires_at === null) {
            $days = $purchase->plan?->durationDaysFor($purchase->billing_cycle);

            if ($days !== null) {
                $purchase->expires_at = Carbon::now()->addDays($days);
            }
        }

        $purchase->save();

        $this->sendConfirmation($purchase);

        return true;
    }

    /** Email the buyer that the plan is now active. */
    private function sendConfirmation(Purchase $purchase): void
    {
        try {
            $purchase->loadMissing('user');

            Mail::to($purchase->user->email)->send(new PurchaseConfirmed($purchase));
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
