<?php

use App\Enums\PurchaseStatus;
use App\Models\Plan;
use App\Models\Purchase;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

function configurePaddle(): void
{
    app(SettingsService::class)->setMany([
        'payments_enabled' => true,
        'paddle_enabled' => true,
        'paddle_api_key' => 'pdl_sdbx_apikey_test',
        'paddle_webhook_secret' => 'pdl_ntfset_test',
        'paddle_environment' => 'sandbox',
        'paddle_client_token' => 'pdl_client_test',
    ]);
}

function paddleSignature(string $payload, string $secret = 'pdl_ntfset_test'): string
{
    $timestamp = time();

    return 'ts='.$timestamp.';h1='.hash_hmac('sha256', $timestamp.':'.$payload, $secret);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function paddleTransactionEvent(array $overrides = []): array
{
    return [
        'event_id' => 'evt_'.uniqid(),
        'event_type' => 'transaction.completed',
        'data' => array_merge([
            'id' => 'txn_1',
            'status' => 'completed',
            'currency_code' => 'GBP',
            'subscription_id' => 'sub_1',
            'details' => ['totals' => ['total' => '1999']],
        ], $overrides),
    ];
}

test('a paddle purchase creates a hosted checkout with an inline recurring price', function () {
    configurePaddle();

    Http::fake([
        'sandbox-api.paddle.com/transactions' => Http::response([
            'data' => [
                'id' => 'txn_1',
                'checkout' => ['url' => route('paddle.pay').'?_ptxn=txn_1'],
                'subscription_id' => null,
            ],
        ]),
    ]);

    $user = User::factory()->create();
    $plan = Plan::factory()->create([
        'price' => '19.99',
        'currency' => 'GBP',
        'plan_type' => 'premium',
        'duration_days' => 30,
    ]);

    $this->actingAs($user)
        ->post(route('purchase.store'), ['plan_id' => $plan->id, 'provider' => 'paddle'])
        ->assertRedirect(route('paddle.pay').'?_ptxn=txn_1');

    $purchase = Purchase::sole();

    expect($purchase->payment_provider)->toBe('paddle')
        ->and($purchase->provider_reference)->toBe('txn_1')
        ->and($purchase->status)->toBe(PurchaseStatus::Pending);

    Http::assertSent(fn ($request) => $request->url() === 'https://sandbox-api.paddle.com/transactions'
        && $request['items'][0]['price']['unit_price']['amount'] === '1999'
        && $request['items'][0]['price']['unit_price']['currency_code'] === 'GBP'
        && $request['items'][0]['price']['billing_cycle']['interval'] === 'month'
        && $request['custom_data']['purchase_id'] === (string) $purchase->id
        && $request['checkout']['url'] === route('paddle.pay'));
});

test('the pay page opens the checkout for the transaction', function () {
    configurePaddle();

    $plan = Plan::factory()->create([
        'name' => 'Premium',
        'price' => '19.99',
        'currency' => 'GBP',
        'plan_type' => 'premium',
        'duration_days' => 30,
    ]);

    Purchase::factory()->pending()->create([
        'plan_id' => $plan->id,
        'amount' => 19.99,
        'currency' => 'GBP',
        'payment_provider' => 'paddle',
        'provider_reference' => 'txn_1',
    ]);

    $this->get(route('paddle.pay', ['_ptxn' => 'txn_1']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('pay/Index')
            ->where('transactionId', 'txn_1')
            ->where('clientToken', 'pdl_client_test')
            ->where('environment', 'sandbox')
            ->where('planName', 'Premium')
            ->where('amount', '19.99 GBP'));
});

test('a paddle checkout is refused for an unsupported currency', function () {
    configurePaddle();

    Http::fake();

    $user = User::factory()->create();
    $plan = Plan::factory()->create([
        'price' => '79.00',
        'currency' => 'QAR',
        'plan_type' => 'premium',
        'duration_days' => 30,
    ]);

    $this->actingAs($user)
        ->post(route('purchase.store'), ['plan_id' => $plan->id, 'provider' => 'paddle'])
        ->assertRedirect();

    expect(Purchase::sole()->status)->toBe(PurchaseStatus::Failed);

    Http::assertNothingSent();
});

test('a signed paddle webhook activates the pending purchase', function () {
    configurePaddle();

    $plan = Plan::factory()->create([
        'price' => '19.99',
        'currency' => 'GBP',
        'plan_type' => 'premium',
        'duration_days' => 30,
    ]);

    $purchase = Purchase::factory()->pending()->create([
        'plan_id' => $plan->id,
        'amount' => 19.99,
        'currency' => 'GBP',
        'billing_cycle' => 'monthly',
        'payment_provider' => 'paddle',
        'provider_reference' => 'txn_1',
    ]);

    $event = paddleTransactionEvent([
        'custom_data' => ['purchase_id' => (string) $purchase->id],
    ]);
    $payload = (string) json_encode($event);

    $this->call('POST', '/webhooks/paddle', [], [], [], [
        'HTTP_PADDLE_SIGNATURE' => paddleSignature($payload),
        'CONTENT_TYPE' => 'application/json',
    ], $payload)->assertOk();

    $purchase->refresh();

    expect($purchase->status)->toBe(PurchaseStatus::Completed)
        ->and($purchase->provider_subscription_id)->toBe('sub_1')
        ->and($purchase->expires_at)->not->toBeNull()
        ->and($purchase->payment_date)->not->toBeNull();
});

test('a paddle webhook with a bad signature is rejected', function () {
    configurePaddle();

    $purchase = Purchase::factory()->pending()->create([
        'amount' => 19.99,
        'currency' => 'GBP',
        'payment_provider' => 'paddle',
    ]);

    $event = paddleTransactionEvent([
        'custom_data' => ['purchase_id' => (string) $purchase->id],
    ]);
    $payload = (string) json_encode($event);

    $this->call('POST', '/webhooks/paddle', [], [], [], [
        'HTTP_PADDLE_SIGNATURE' => paddleSignature($payload, 'wrong-secret'),
        'CONTENT_TYPE' => 'application/json',
    ], $payload)->assertUnauthorized();

    expect($purchase->refresh()->status)->toBe(PurchaseStatus::Pending);
});

test('a paddle renewal extends the subscription once per event', function () {
    configurePaddle();

    $plan = Plan::factory()->create([
        'price' => '19.99',
        'currency' => 'GBP',
        'plan_type' => 'premium',
        'duration_days' => 30,
    ]);

    $purchase = Purchase::factory()->create([
        'plan_id' => $plan->id,
        'amount' => 19.99,
        'currency' => 'GBP',
        'status' => PurchaseStatus::Completed,
        'billing_cycle' => 'monthly',
        'payment_provider' => 'paddle',
        'provider_subscription_id' => 'sub_1',
        'expires_at' => now()->addDays(5),
    ]);

    $event = paddleTransactionEvent(['id' => 'txn_renewal_1']);
    $payload = (string) json_encode($event);
    $headers = [
        'HTTP_PADDLE_SIGNATURE' => paddleSignature($payload),
        'CONTENT_TYPE' => 'application/json',
    ];

    $this->call('POST', '/webhooks/paddle', [], [], [], $headers, $payload)->assertOk();

    $extended = $purchase->refresh()->expires_at;

    expect($extended->greaterThan(now()->addDays(34)))->toBeTrue();

    // Paddle retries deliveries; the same event must not extend access again.
    $this->call('POST', '/webhooks/paddle', [], [], [], $headers, $payload)->assertOk();

    expect($purchase->refresh()->expires_at->equalTo($extended))->toBeTrue();
});
