<?php

use App\Enums\PurchaseStatus;
use App\Mail\PurchaseConfirmed;
use App\Models\Plan;
use App\Models\Purchase;
use App\Models\User;
use App\Services\PayPalCheckout;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    config()->set('services.paypal.email', 'owner@example.com');
    config()->set('services.paypal.me_username', null);

    Mail::fake();
});

/**
 * A PayPal notification for a completed payment.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function paypalIpnPayload(array $overrides = []): array
{
    return [
        'txn_id' => 'TXN-1001',
        'txn_type' => 'web_accept',
        'payment_status' => 'Completed',
        'receiver_email' => 'owner@example.com',
        'business' => 'owner@example.com',
        'mc_gross' => '7.99',
        'mc_currency' => 'USD',
        'payer_email' => 'buyer@example.com',
        ...$overrides,
    ];
}

/** Send a notification body to the webhook the way PayPal does. */
function postPaypalIpn(array $payload): TestResponse
{
    return test()->call('POST', '/webhooks/paypal', [], [], [], [
        'CONTENT_TYPE' => 'application/x-www-form-urlencoded',
    ], http_build_query($payload));
}

/** A pending monthly Plus purchase waiting for its payment. */
function pendingPaypalPurchase(float $amount = 7.99): Purchase
{
    $plan = Plan::factory()->create([
        'plan_type' => 'pro',
        'price' => number_format($amount, 2, '.', ''),
        'currency' => 'USD',
        'duration_days' => 30,
        'has_analytics' => true,
    ]);

    return Purchase::factory()
        ->for(User::factory())
        ->pending()
        ->create([
            'plan_id' => $plan->id,
            'amount' => $amount,
            'currency' => 'USD',
            'billing_cycle' => 'monthly',
            'paypal_transaction_id' => null,
            'expires_at' => null,
        ]);
}

test('a completed paypal notification activates the plan automatically', function () {
    Http::fake(['ipnpb.paypal.com/*' => Http::response('VERIFIED')]);

    $purchase = pendingPaypalPurchase();

    postPaypalIpn(paypalIpnPayload(['invoice' => (string) $purchase->id]))->assertOk();

    $purchase->refresh();

    expect($purchase->status)->toBe(PurchaseStatus::Completed)
        ->and($purchase->paypal_transaction_id)->toBe('TXN-1001')
        ->and($purchase->payment_date)->not->toBeNull()
        ->and($purchase->isActive())->toBeTrue()
        ->and($purchase->expires_at?->toDateString())->toBe(now()->addDays(30)->toDateString())
        ->and($purchase->user->refresh()->hasPlanFeature('has_analytics'))->toBeTrue();

    Mail::assertSent(PurchaseConfirmed::class);

    Http::assertSent(fn ($request) => str_contains($request->body(), 'cmd=_notify-validate&'));
});

test('a notification paypal cannot verify is rejected', function () {
    Http::fake(['ipnpb.paypal.com/*' => Http::response('INVALID')]);

    $purchase = pendingPaypalPurchase();

    postPaypalIpn(paypalIpnPayload(['invoice' => (string) $purchase->id]))
        ->assertStatus(400);

    expect($purchase->refresh()->status)->toBe(PurchaseStatus::Pending);

    Mail::assertNothingSent();
});

test('a payment sent to another paypal account does not activate the plan', function () {
    Http::fake(['ipnpb.paypal.com/*' => Http::response('VERIFIED')]);

    $purchase = pendingPaypalPurchase();

    postPaypalIpn(paypalIpnPayload([
        'invoice' => (string) $purchase->id,
        'receiver_email' => 'someone-else@example.com',
        'business' => 'someone-else@example.com',
    ]))->assertOk();

    expect($purchase->refresh()->status)->toBe(PurchaseStatus::Pending);

    Mail::assertNothingSent();
});

test('an underpaid notification does not activate the plan', function () {
    Http::fake(['ipnpb.paypal.com/*' => Http::response('VERIFIED')]);

    $purchase = pendingPaypalPurchase();

    postPaypalIpn(paypalIpnPayload([
        'invoice' => (string) $purchase->id,
        'mc_gross' => '1.00',
    ]))->assertOk();

    expect($purchase->refresh()->status)->toBe(PurchaseStatus::Pending);
});

test('a payment that is not completed yet does not activate the plan', function () {
    Http::fake(['ipnpb.paypal.com/*' => Http::response('VERIFIED')]);

    $purchase = pendingPaypalPurchase();

    postPaypalIpn(paypalIpnPayload([
        'invoice' => (string) $purchase->id,
        'payment_status' => 'Pending',
    ]))->assertOk();

    expect($purchase->refresh()->status)->toBe(PurchaseStatus::Pending);
});

test('a repeated notification only confirms the purchase once', function () {
    Http::fake(['ipnpb.paypal.com/*' => Http::response('VERIFIED')]);

    $purchase = pendingPaypalPurchase();

    postPaypalIpn(paypalIpnPayload(['invoice' => (string) $purchase->id]))->assertOk();

    postPaypalIpn(paypalIpnPayload([
        'invoice' => (string) $purchase->id,
        'txn_id' => 'TXN-2002',
        'payer_email' => 'other@example.com',
    ]))->assertOk();

    $purchase->refresh();

    expect($purchase->paypal_transaction_id)->toBe('TXN-1001');

    Mail::assertSent(PurchaseConfirmed::class, 1);
});

test('the paypal checkout asks paypal to notify the site', function () {
    $purchase = pendingPaypalPurchase();

    $url = app(PayPalCheckout::class)->url($purchase);

    expect($url)->toContain('notify_url='.urlencode(route('webhooks.paypal')));
});
