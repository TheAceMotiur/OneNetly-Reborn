<?php

use App\Enums\PurchaseStatus;
use App\Models\Plan;
use App\Models\Purchase;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Http;

function configurePayPalBusiness(): void
{
    app(SettingsService::class)->setMany([
        'payments_enabled' => true,
        'paypal_client_id' => 'client-1',
        'paypal_client_secret' => 'secret-1',
        'paypal_webhook_id' => 'WH-1',
        'paypal_environment' => 'sandbox',
    ]);
}

/**
 * @return array<string, mixed>
 */
function payPalCaptureEvent(int $purchaseId): array
{
    return [
        'id' => 'WH-EVT-1',
        'event_type' => 'PAYMENT.CAPTURE.COMPLETED',
        'resource' => [
            'id' => 'CAP-9',
            'status' => 'COMPLETED',
            'custom_id' => (string) $purchaseId,
            'amount' => ['value' => '19.99', 'currency_code' => 'GBP'],
            'payer' => ['email_address' => 'buyer@example.com'],
            'supplementary_data' => ['related_ids' => ['order_id' => 'ORDER1']],
        ],
    ];
}

/**
 * @return array<string, string>
 */
function payPalWebhookHeaders(): array
{
    return [
        'HTTP_PAYPAL_TRANSMISSION_ID' => 'transmission-1',
        'HTTP_PAYPAL_TRANSMISSION_TIME' => '2026-12-01T10:00:00Z',
        'HTTP_PAYPAL_TRANSMISSION_SIG' => 'signature',
        'HTTP_PAYPAL_CERT_URL' => 'https://api.paypal.com/v1/notifications/certs/CERT-1',
        'HTTP_PAYPAL_AUTH_ALGO' => 'SHA256withRSA',
        'CONTENT_TYPE' => 'application/json',
    ];
}

/**
 * A PayPal subscription that just became active.
 *
 * @return array<string, mixed>
 */
function payPalSubscriptionEvent(int $purchaseId, string $subscriptionId = 'I-SUB1'): array
{
    return [
        'id' => 'WH-EVT-2',
        'event_type' => 'BILLING.SUBSCRIPTION.ACTIVATED',
        'resource' => [
            'id' => $subscriptionId,
            'status' => 'ACTIVE',
            'custom_id' => (string) $purchaseId,
            'subscriber' => ['email_address' => 'buyer@example.com'],
        ],
    ];
}

/**
 * A completed subscription payment, sent on activation and every renewal.
 *
 * @return array<string, mixed>
 */
function payPalSaleEvent(string $subscriptionId, string $saleId, string $amount = '19.99'): array
{
    return [
        'id' => 'WH-EVT-3',
        'event_type' => 'PAYMENT.SALE.COMPLETED',
        'resource' => [
            'id' => $saleId,
            'billing_agreement_id' => $subscriptionId,
            'amount' => ['total' => $amount, 'currency_code' => 'GBP'],
        ],
    ];
}

test('a paypal business purchase creates an orders v2 checkout', function () {
    configurePayPalBusiness();

    Http::fake([
        'api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response([
            'access_token' => 'A21AA-test',
            'expires_in' => 32400,
        ]),
        'api-m.sandbox.paypal.com/v2/checkout/orders' => Http::response([
            'id' => 'ORDER1',
            'status' => 'CREATED',
            'links' => [
                ['rel' => 'self', 'href' => 'https://api-m.sandbox.paypal.com/v2/checkout/orders/ORDER1'],
                ['rel' => 'payer-action', 'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=ORDER1'],
            ],
        ]),
    ]);

    $user = User::factory()->create();
    $plan = Plan::factory()->create([
        'price' => '19.99',
        'currency' => 'GBP',
        'plan_type' => 'premium',
        'duration_days' => null,
    ]);

    $this->actingAs($user)
        ->post(route('purchase.store'), ['plan_id' => $plan->id, 'provider' => 'paypal'])
        ->assertRedirect('https://www.sandbox.paypal.com/checkoutnow?token=ORDER1');

    $purchase = Purchase::sole();

    expect($purchase->payment_provider)->toBe('paypal')
        ->and($purchase->provider_reference)->toBe('ORDER1')
        ->and($purchase->provider_subscription_id)->toBeNull()
        ->and($purchase->status)->toBe(PurchaseStatus::Pending);

    Http::assertSent(fn ($request) => $request->url() === 'https://api-m.sandbox.paypal.com/v2/checkout/orders'
        && $request['intent'] === 'CAPTURE'
        && $request['purchase_units'][0]['amount']['value'] === '19.99'
        && $request['purchase_units'][0]['amount']['currency_code'] === 'GBP'
        && $request['purchase_units'][0]['custom_id'] === (string) $purchase->id
        && $request['payment_source']['paypal']['experience_context']['return_url'] === route('purchase.return', $purchase));
});

test('returning from paypal captures the order and activates the plan', function () {
    configurePayPalBusiness();

    Http::fake([
        'api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response(['access_token' => 'A21AA-test']),
        'api-m.sandbox.paypal.com/v2/checkout/orders/ORDER1/capture' => Http::response([
            'id' => 'ORDER1',
            'status' => 'COMPLETED',
            'payment_source' => ['paypal' => ['email_address' => 'buyer@example.com']],
            'purchase_units' => [[
                'payments' => ['captures' => [[
                    'id' => 'CAP-9',
                    'status' => 'COMPLETED',
                    'amount' => ['value' => '19.99', 'currency_code' => 'GBP'],
                ]]],
            ]],
        ]),
    ]);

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
        'payment_provider' => 'paypal',
        'provider_reference' => 'ORDER1',
    ]);

    $this->actingAs($purchase->user)
        ->get(route('purchase.return', ['purchase' => $purchase, 'token' => 'ORDER1']))
        ->assertOk();

    $purchase->refresh();

    expect($purchase->status)->toBe(PurchaseStatus::Completed)
        ->and($purchase->paypal_transaction_id)->toBe('CAP-9')
        ->and($purchase->payer_email)->toBe('buyer@example.com')
        ->and($purchase->expires_at)->not->toBeNull();
});

test('a signed paypal webhook activates the purchase', function () {
    configurePayPalBusiness();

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
        'payment_provider' => 'paypal',
        'provider_reference' => 'ORDER1',
    ]);

    Http::fake([
        'api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response(['access_token' => 'A21AA-test']),
        'api-m.sandbox.paypal.com/v1/notifications/verify-webhook-signature' => Http::response([
            'verification_status' => 'SUCCESS',
        ]),
    ]);

    $payload = (string) json_encode(payPalCaptureEvent($purchase->id));

    $this->call('POST', '/webhooks/paypal', [], [], [], payPalWebhookHeaders(), $payload)->assertOk();

    $purchase->refresh();

    expect($purchase->status)->toBe(PurchaseStatus::Completed)
        ->and($purchase->paypal_transaction_id)->toBe('CAP-9')
        ->and($purchase->payer_email)->toBe('buyer@example.com');
});

test('a webhook with a failed signature check is rejected', function () {
    configurePayPalBusiness();

    $purchase = Purchase::factory()->pending()->create([
        'amount' => 19.99,
        'currency' => 'GBP',
        'payment_provider' => 'paypal',
        'provider_reference' => 'ORDER1',
    ]);

    Http::fake([
        'api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response(['access_token' => 'A21AA-test']),
        'api-m.sandbox.paypal.com/v1/notifications/verify-webhook-signature' => Http::response([
            'verification_status' => 'FAILURE',
        ]),
    ]);

    $payload = (string) json_encode(payPalCaptureEvent($purchase->id));

    $this->call('POST', '/webhooks/paypal', [], [], [], payPalWebhookHeaders(), $payload)
        ->assertStatus(400);

    expect($purchase->refresh()->status)->toBe(PurchaseStatus::Pending);
});

test('the admin test button checks paypal business credentials', function () {
    configurePayPalBusiness();

    Http::fake([
        'api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response([
            'access_token' => 'A21AA-test',
            'expires_in' => 32400,
        ]),
    ]);

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->post(route('admin.settings.test-payment'), ['provider' => 'paypal'])
        ->assertRedirect();

    expect(json_encode(session('inertia.flash_data')))->toContain('sandbox');
});

test('a recurring paypal purchase creates an auto-renewing subscription', function () {
    configurePayPalBusiness();

    Http::fake([
        'api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response(['access_token' => 'A21AA-test']),
        'api-m.sandbox.paypal.com/v1/catalogs/products' => Http::response(['id' => 'PRD-1']),
        'api-m.sandbox.paypal.com/v1/billing/plans' => Http::response(['id' => 'P-1']),
        'api-m.sandbox.paypal.com/v1/billing/subscriptions' => Http::response([
            'id' => 'I-SUB1',
            'status' => 'APPROVAL_PENDING',
            'links' => [
                ['rel' => 'approve', 'href' => 'https://www.sandbox.paypal.com/billing/subscriptions/I-SUB1'],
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
        ->post(route('purchase.store'), ['plan_id' => $plan->id, 'provider' => 'paypal'])
        ->assertRedirect('https://www.sandbox.paypal.com/billing/subscriptions/I-SUB1');

    $purchase = Purchase::sole();

    expect($purchase->provider_reference)->toBe('I-SUB1')
        ->and($purchase->provider_subscription_id)->toBe('I-SUB1')
        ->and($purchase->status)->toBe(PurchaseStatus::Pending);

    Http::assertSent(fn ($request) => $request->url() === 'https://api-m.sandbox.paypal.com/v1/billing/plans'
        && $request['billing_cycles'][0]['frequency']['interval_unit'] === 'MONTH'
        && $request['billing_cycles'][0]['total_cycles'] === 0
        && $request['billing_cycles'][0]['pricing_scheme']['fixed_price']['value'] === '19.99'
        && $request['billing_cycles'][0]['pricing_scheme']['fixed_price']['currency_code'] === 'GBP');

    Http::assertSent(fn ($request) => $request->url() === 'https://api-m.sandbox.paypal.com/v1/billing/subscriptions'
        && $request['custom_id'] === (string) $purchase->id
        && $request['intent'] === 'SUBSCRIBE_NOW');
});

test('a yearly paypal purchase renews every twelve months', function () {
    configurePayPalBusiness();

    Http::fake([
        'api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response(['access_token' => 'A21AA-test']),
        'api-m.sandbox.paypal.com/v1/catalogs/products' => Http::response(['id' => 'PRD-1']),
        'api-m.sandbox.paypal.com/v1/billing/plans' => Http::response(['id' => 'P-1']),
        'api-m.sandbox.paypal.com/v1/billing/subscriptions' => Http::response([
            'id' => 'I-SUB1',
            'status' => 'APPROVAL_PENDING',
            'links' => [
                ['rel' => 'approve', 'href' => 'https://www.sandbox.paypal.com/billing/subscriptions/I-SUB1'],
            ],
        ]),
    ]);

    $user = User::factory()->create();
    $plan = Plan::factory()->create([
        'price' => '19.99',
        'yearly_price' => '199.99',
        'currency' => 'GBP',
        'plan_type' => 'premium',
        'duration_days' => 30,
    ]);

    $this->actingAs($user)
        ->post(route('purchase.store'), ['plan_id' => $plan->id, 'cycle' => 'yearly', 'provider' => 'paypal'])
        ->assertRedirect('https://www.sandbox.paypal.com/billing/subscriptions/I-SUB1');

    Http::assertSent(fn ($request) => $request->url() === 'https://api-m.sandbox.paypal.com/v1/billing/plans'
        && $request['billing_cycles'][0]['frequency']['interval_unit'] === 'YEAR'
        && $request['billing_cycles'][0]['pricing_scheme']['fixed_price']['value'] === '199.99');
});

test('returning from paypal activates an approved subscription', function () {
    configurePayPalBusiness();

    Http::fake([
        'api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response(['access_token' => 'A21AA-test']),
        'api-m.sandbox.paypal.com/v1/billing/subscriptions/I-SUB1' => Http::response([
            'id' => 'I-SUB1',
            'status' => 'ACTIVE',
            'subscriber' => ['email_address' => 'buyer@example.com'],
        ]),
    ]);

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
        'payment_provider' => 'paypal',
        'provider_reference' => 'I-SUB1',
        'provider_subscription_id' => 'I-SUB1',
    ]);

    $this->actingAs($purchase->user)
        ->get(route('purchase.return', ['purchase' => $purchase, 'subscription_id' => 'I-SUB1']))
        ->assertOk();

    $purchase->refresh();

    expect($purchase->status)->toBe(PurchaseStatus::Completed)
        ->and($purchase->provider_subscription_id)->toBe('I-SUB1')
        ->and($purchase->payer_email)->toBe('buyer@example.com')
        ->and($purchase->expires_at)->not->toBeNull();
});

test('an activated subscription webhook starts the plan', function () {
    configurePayPalBusiness();

    Http::fake([
        'api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response(['access_token' => 'A21AA-test']),
        'api-m.sandbox.paypal.com/v1/notifications/verify-webhook-signature' => Http::response(['verification_status' => 'SUCCESS']),
    ]);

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
        'payment_provider' => 'paypal',
        'provider_reference' => 'I-SUB1',
        'provider_subscription_id' => 'I-SUB1',
    ]);

    $payload = (string) json_encode(payPalSubscriptionEvent($purchase->id));

    $this->call('POST', '/webhooks/paypal', [], [], [], payPalWebhookHeaders(), $payload)->assertOk();

    $purchase->refresh();

    expect($purchase->status)->toBe(PurchaseStatus::Completed)
        ->and($purchase->provider_subscription_id)->toBe('I-SUB1')
        ->and($purchase->payer_email)->toBe('buyer@example.com')
        ->and($purchase->expires_at)->not->toBeNull();
});

test('a subscription sale webhook renews the plan once', function () {
    configurePayPalBusiness();

    Http::fake([
        'api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response(['access_token' => 'A21AA-test']),
        'api-m.sandbox.paypal.com/v1/notifications/verify-webhook-signature' => Http::response(['verification_status' => 'SUCCESS']),
    ]);

    $plan = Plan::factory()->create(['plan_type' => 'premium', 'duration_days' => 30]);

    $purchase = Purchase::factory()->create([
        'plan_id' => $plan->id,
        'status' => PurchaseStatus::Completed,
        'billing_cycle' => 'monthly',
        'currency' => 'GBP',
        'amount' => 19.99,
        'payment_provider' => 'paypal',
        'provider_subscription_id' => 'I-SUB1',
        'expires_at' => now()->addDays(5),
    ]);

    $payload = (string) json_encode(payPalSaleEvent('I-SUB1', 'SALE-1'));

    $this->call('POST', '/webhooks/paypal', [], [], [], payPalWebhookHeaders(), $payload)->assertOk();

    $purchase->refresh();
    $expiresAt = $purchase->expires_at;

    expect($expiresAt->greaterThan(now()->addDays(34)))->toBeTrue()
        ->and($purchase->paypal_transaction_id)->toBe('SALE-1');

    $this->call('POST', '/webhooks/paypal', [], [], [], payPalWebhookHeaders(), $payload)->assertOk();

    expect($purchase->refresh()->expires_at->getTimestamp())->toBe($expiresAt->getTimestamp());
});
