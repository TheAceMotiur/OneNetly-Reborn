<?php

namespace App\Services\Payments;

use App\Services\PayPalCheckout;

class PaymentGateways
{
    public function __construct(
        private readonly StripeCheckout $stripe,
        private readonly PaddleCheckout $paddle,
        private readonly SquareCheckout $square,
        private readonly PayPalCheckout $paypal,
    ) {}

    /**
     * Every checkout the platform can offer right now, in display order.
     *
     * @return array<string, string>
     */
    public function available(): array
    {
        $providers = [
            'stripe' => $this->stripe->configured() ? 'Stripe' : null,
            'paddle' => $this->paddle->configured() ? 'Paddle' : null,
            'square' => $this->square->configured() ? 'Square' : null,
            'paypal' => $this->paypal->configured() ? 'PayPal' : null,
        ];

        return array_filter($providers, fn (?string $label): bool => $label !== null);
    }

    /**
     * Whether any checkout can accept a payment.
     */
    public function configured(): bool
    {
        return $this->available() !== [];
    }

    /**
     * The provider used when the buyer does not choose one.
     */
    public function default(): ?string
    {
        return array_key_first($this->available());
    }
}
