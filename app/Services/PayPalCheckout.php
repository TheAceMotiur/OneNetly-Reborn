<?php

namespace App\Services;

use App\Models\Purchase;
use RuntimeException;

class PayPalCheckout
{
    /**
     * The PayPal email that receives payments, when configured.
     */
    public function email(): ?string
    {
        $email = setting('paypal_email') ?: config('services.paypal.email');

        return filled($email) ? trim((string) $email) : null;
    }

    /**
     * The PayPal.me username used when no PayPal email is configured.
     */
    public function username(): ?string
    {
        $username = setting('paypal_me_username') ?: config('services.paypal.me_username');

        return filled($username) ? trim((string) $username) : null;
    }

    /**
     * Determine whether checkout can send buyers to PayPal.
     */
    public function configured(): bool
    {
        return $this->email() !== null || $this->username() !== null;
    }

    /**
     * Build the hosted PayPal checkout URL for a pending purchase.
     */
    public function url(Purchase $purchase): string
    {
        $email = $this->email();

        if ($email !== null) {
            return $this->emailCheckoutUrl($purchase, $email);
        }

        $username = $this->username();

        if ($username === null) {
            throw new RuntimeException('PayPal is not configured.');
        }

        return sprintf(
            'https://paypal.me/%s/%s%s',
            rawurlencode($username),
            number_format((float) $purchase->amount, 2, '.', ''),
            $purchase->currency,
        );
    }

    /**
     * The legacy PayPal checkout that pays a plain email address.
     */
    private function emailCheckoutUrl(Purchase $purchase, string $email): string
    {
        $params = [
            'cmd' => '_xclick',
            'business' => $email,
            'item_name' => $this->itemName($purchase),
            'item_number' => (string) $purchase->id,
            'invoice' => (string) $purchase->id,
            'amount' => number_format((float) $purchase->amount, 2, '.', ''),
            'currency_code' => $purchase->currency,
            'no_shipping' => '1',
            'return' => route('purchase.return', $purchase),
            'cancel_return' => route('purchase.cancel'),
            'notify_url' => route('webhooks.paypal'),
        ];

        return 'https://www.paypal.com/cgi-bin/webscr?'.http_build_query($params);
    }

    /**
     * A short description of the order shown on the PayPal page.
     */
    private function itemName(Purchase $purchase): string
    {
        return sprintf(
            '%s: %s (%s)',
            (string) config('app.name'),
            (string) ($purchase->plan?->name ?? 'plan'),
            $purchase->billing_cycle === 'yearly' ? 'yearly' : 'monthly',
        );
    }
}
