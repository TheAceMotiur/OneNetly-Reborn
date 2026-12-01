<?php

use App\Enums\PurchaseStatus;
use App\Models\Plan;
use App\Models\Purchase;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Http;

function configureSquare(): void
{
    app(SettingsService::class)->setMany([
        'payments_enabled' => true,
        'square_enabled' => true,
        'square_access_token' => 'sq_token',
        'square_location_id' => 'LOC1',
        'square_environment' => 'sandbox',
        'square_webhook_signature_key' => 'sq_sig',
    ]);
}

test('a square purchase creates a payment link', function () {
    configureSquare();

    Http::fake([
        'connect.squareupsandbox.com/v2/online-checkout/payment-links' => Http::response([
            'payment_link' => [
                'id' => 'pl_1',
                'url' => 'https://square.link/u/pl_1',
                'order_id' => 'order_1',
            ],
        ]),
    ]);

    $user = User::factory()->create();
    $plan = Plan::factory()->create([
        'price' => '9.99',
        'plan_type' => 'pro',
        'duration_days' => 30,
    ]);

    $this->actingAs($user)
        ->post(route('purchase.store'), ['plan_id' => $plan->id, 'provider' => 'square'])
        ->assertRedirect('https://square.link/u/pl_1');

    $purchase = Purchase::sole();

    expect($purchase->payment_provider)->toBe('square')
        ->and($purchase->provider_reference)->toBe('order_1')
        ->and($purchase->status)->toBe(PurchaseStatus::Pending);

    Http::assertSent(fn ($request) => $request['order']['reference_id'] === (string) $purchase->id
        && $request['order']['line_items'][0]['base_price_money']['amount'] === 999);
});

test('a signed square webhook activates the purchase', function () {
    configureSquare();

    $plan = Plan::factory()->create([
        'price' => '9.99',
        'currency' => 'USD',
        'plan_type' => 'pro',
        'duration_days' => 30,
    ]);

    $purchase = Purchase::factory()->pending()->create([
        'plan_id' => $plan->id,
        'amount' => 9.99,
        'currency' => 'USD',
        'billing_cycle' => 'monthly',
        'payment_provider' => 'square',
        'provider_reference' => 'order_1',
    ]);

    $event = [
        'type' => 'payment.updated',
        'data' => ['object' => ['payment' => [
            'id' => 'pay_1',
            'status' => 'COMPLETED',
            'reference_id' => (string) $purchase->id,
            'order_id' => 'order_1',
            'amount_money' => ['amount' => 999, 'currency' => 'USD'],
        ]]],
    ];

    $payload = (string) json_encode($event);
    $signature = base64_encode(hash_hmac('sha256', route('webhooks.square').$payload, 'sq_sig', true));

    $this->call('POST', '/webhooks/square', [], [], [], [
        'HTTP_X_SQUARE_HMACSHA256_SIGNATURE' => $signature,
        'CONTENT_TYPE' => 'application/json',
    ], $payload)->assertOk();

    $purchase->refresh();

    expect($purchase->status)->toBe(PurchaseStatus::Completed)
        ->and($purchase->expires_at)->not->toBeNull();
});

test('an unsigned square webhook is rejected', function () {
    configureSquare();

    $purchase = Purchase::factory()->pending()->create(['payment_provider' => 'square']);

    $payload = (string) json_encode([
        'type' => 'payment.updated',
        'data' => ['object' => ['payment' => [
            'status' => 'COMPLETED',
            'reference_id' => (string) $purchase->id,
        ]]],
    ]);

    $this->call('POST', '/webhooks/square', [], [], [], [
        'HTTP_X_SQUARE_HMACSHA256_SIGNATURE' => 'not-a-signature',
        'CONTENT_TYPE' => 'application/json',
    ], $payload)->assertUnauthorized();

    expect($purchase->refresh()->status)->toBe(PurchaseStatus::Pending);
});
