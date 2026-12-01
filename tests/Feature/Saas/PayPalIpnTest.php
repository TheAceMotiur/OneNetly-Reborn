<?php

use App\Enums\PurchaseStatus;
use App\Models\Purchase;

test('legacy paypal ipn notifications are rejected', function () {
    $purchase = Purchase::factory()->pending()->create([
        'payment_provider' => 'paypal',
    ]);

    $this->call('POST', '/webhooks/paypal', [], [], [], [
        'CONTENT_TYPE' => 'application/x-www-form-urlencoded',
    ], http_build_query([
        'txn_id' => 'TXN-1001',
        'txn_type' => 'web_accept',
        'payment_status' => 'Completed',
        'invoice' => (string) $purchase->id,
        'mc_gross' => number_format((float) $purchase->amount, 2, '.', ''),
        'mc_currency' => $purchase->currency,
        'payer_email' => 'buyer@example.com',
    ]))->assertStatus(400);

    expect($purchase->refresh()->status)->toBe(PurchaseStatus::Pending);
});

test('webhook notifications without a signature header are rejected', function () {
    $purchase = Purchase::factory()->pending()->create([
        'payment_provider' => 'paypal',
    ]);

    $this->postJson('/webhooks/paypal', [
        'event_type' => 'PAYMENT.CAPTURE.COMPLETED',
        'resource' => [
            'id' => 'CAP-1',
            'status' => 'COMPLETED',
            'custom_id' => (string) $purchase->id,
        ],
    ])->assertStatus(400);

    expect($purchase->refresh()->status)->toBe(PurchaseStatus::Pending);
});
