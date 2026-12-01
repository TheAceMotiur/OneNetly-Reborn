<?php

use App\Enums\PurchaseStatus;
use App\Models\Plan;
use App\Models\Purchase;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Http;

function configureStripe(): void
{
    app(SettingsService::class)->setMany([
        'payments_enabled' => true,
        'stripe_enabled' => true,
        'stripe_secret_key' => 'sk_test_123',
        'stripe_webhook_secret' => 'whsec_123',
    ]);
}

/**
 * @param  array<string, mixed>  $event
 */
function stripeSignature(array $event, string $secret = 'whsec_123'): string
{
    $payload = (string) json_encode($event);
    $timestamp = time();

    return 't='.$timestamp.',v1='.hash_hmac('sha256', $timestamp.'.'.$payload, $secret);
}

test('a stripe purchase creates a hosted checkout session', function () {
    configureStripe();

    Http::fake([
        'api.stripe.com/v1/checkout/sessions' => Http::response([
            'id' => 'cs_test_1',
            'url' => 'https://checkout.stripe.com/c/pay/cs_test_1',
            'subscription' => 'sub_123',
        ]),
    ]);

    $user = User::factory()->create();
    $plan = Plan::factory()->create([
        'price' => '16.99',
        'plan_type' => 'premium',
        'duration_days' => 30,
    ]);

    $this->actingAs($user)
        ->post(route('purchase.store'), ['plan_id' => $plan->id, 'provider' => 'stripe'])
        ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_1');

    $purchase = Purchase::sole();

    expect($purchase->payment_provider)->toBe('stripe')
        ->and($purchase->provider_reference)->toBe('cs_test_1')
        ->and($purchase->provider_subscription_id)->toBe('sub_123')
        ->and($purchase->status)->toBe(PurchaseStatus::Pending);

    Http::assertSent(fn ($request) => $request->url() === 'https://api.stripe.com/v1/checkout/sessions'
        && $request['mode'] === 'subscription'
        && $request['line_items[0][price_data][unit_amount]'] === 1699);
});

test('a signed stripe webhook activates the pending purchase', function () {
    configureStripe();

    $plan = Plan::factory()->create([
        'price' => '16.99',
        'currency' => 'USD',
        'plan_type' => 'premium',
        'duration_days' => 30,
    ]);

    $purchase = Purchase::factory()->pending()->create([
        'plan_id' => $plan->id,
        'amount' => 16.99,
        'currency' => 'USD',
        'billing_cycle' => 'monthly',
        'payment_provider' => 'stripe',
        'provider_reference' => 'cs_test_1',
    ]);

    $event = [
        'type' => 'checkout.session.completed',
        'data' => ['object' => [
            'id' => 'cs_test_1',
            'payment_status' => 'paid',
            'amount_total' => 1699,
            'currency' => 'usd',
            'customer_details' => ['email' => 'buyer@example.com'],
            'metadata' => ['purchase_id' => (string) $purchase->id],
        ]],
    ];

    $this->call('POST', '/webhooks/stripe', [], [], [], [
        'HTTP_STRIPE_SIGNATURE' => stripeSignature($event),
        'CONTENT_TYPE' => 'application/json',
    ], (string) json_encode($event))->assertOk();

    $purchase->refresh();

    expect($purchase->status)->toBe(PurchaseStatus::Completed)
        ->and($purchase->payment_date)->not->toBeNull()
        ->and($purchase->expires_at)->not->toBeNull()
        ->and($purchase->payer_email)->toBe('buyer@example.com');
});

test('a stripe webhook with a bad signature is rejected', function () {
    configureStripe();

    $purchase = Purchase::factory()->pending()->create([
        'payment_provider' => 'stripe',
    ]);

    $event = [
        'type' => 'checkout.session.completed',
        'data' => ['object' => ['metadata' => ['purchase_id' => (string) $purchase->id]]],
    ];

    $this->call('POST', '/webhooks/stripe', [], [], [], [
        'HTTP_STRIPE_SIGNATURE' => stripeSignature($event, 'wrong-secret'),
        'CONTENT_TYPE' => 'application/json',
    ], (string) json_encode($event))->assertUnauthorized();

    expect($purchase->refresh()->status)->toBe(PurchaseStatus::Pending);
});

test('a paid stripe invoice renews the subscription', function () {
    configureStripe();

    $plan = Plan::factory()->create(['plan_type' => 'premium', 'duration_days' => 30]);

    $purchase = Purchase::factory()->create([
        'plan_id' => $plan->id,
        'status' => PurchaseStatus::Completed,
        'billing_cycle' => 'monthly',
        'provider_subscription_id' => 'sub_123',
        'expires_at' => now()->addDays(5),
    ]);

    $event = [
        'type' => 'invoice.paid',
        'data' => ['object' => ['status' => 'paid', 'subscription' => 'sub_123']],
    ];

    $this->call('POST', '/webhooks/stripe', [], [], [], [
        'HTTP_STRIPE_SIGNATURE' => stripeSignature($event),
        'CONTENT_TYPE' => 'application/json',
    ], (string) json_encode($event))->assertOk();

    expect($purchase->refresh()->expires_at->greaterThan(now()->addDays(34)))->toBeTrue();
});
