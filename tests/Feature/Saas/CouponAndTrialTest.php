<?php

use App\Enums\PurchaseStatus;
use App\Models\Plan;
use App\Models\PlanCoupon;
use App\Models\Purchase;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('the pricing page discounts plan prices with a valid coupon', function () {
    Plan::factory()->create(['price' => '7.99', 'yearly_price' => '79.99']);
    PlanCoupon::factory()->create(['code' => 'SAVE20', 'value' => '20']);

    $this->get(route('pricing.index', ['code' => 'SAVE20']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('coupon.valid', true)
            ->where('plans.0.rates.monthly.discount', 1.6)
            ->where('plans.0.rates.monthly.total', 6.39)
            ->where('plans.0.rates.yearly.total', 63.99));
});

test('an expired coupon is rejected on the pricing page', function () {
    Plan::factory()->create(['price' => '7.99']);
    PlanCoupon::factory()->expired()->create(['code' => 'OLD']);

    $this->get(route('pricing.index', ['code' => 'OLD']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('coupon.valid', false)
            ->where('plans.0.rates.monthly.total', 7.99));
});

test('a coupon reduces the paypal amount and is recorded on the purchase', function () {
    config()->set('services.paypal.me_username', 'owner');
    config()->set('services.paypal.email', null);

    $user = User::factory()->create();
    $plan = Plan::factory()->create(['price' => '7.99', 'currency' => 'USD']);
    $coupon = PlanCoupon::factory()->create(['code' => 'SAVE20', 'value' => '20']);

    $this->actingAs($user)
        ->post(route('purchase.store'), ['plan_id' => $plan->id, 'code' => 'save20'])
        ->assertRedirect('https://paypal.me/owner/6.39USD');

    $purchase = Purchase::sole();

    expect($purchase->amount)->toBe(6.39)
        ->and($purchase->list_amount)->toBe(7.99)
        ->and($purchase->discount_amount)->toBe(1.6)
        ->and($purchase->coupon_id)->toBe($coupon->id)
        ->and($coupon->fresh()->used_count)->toBe(1);
});

test('a yearly purchase charges the yearly price', function () {
    config()->set('services.paypal.me_username', 'owner');
    config()->set('services.paypal.email', null);

    $user = User::factory()->create();
    $plan = Plan::factory()->create([
        'price' => '7.99',
        'yearly_price' => '79.99',
        'duration_days' => 30,
    ]);

    $this->actingAs($user)
        ->post(route('purchase.store'), ['plan_id' => $plan->id, 'cycle' => 'yearly'])
        ->assertRedirect('https://paypal.me/owner/79.99USD');

    expect(Purchase::sole()->billing_cycle)->toBe('yearly')
        ->and($plan->durationDaysFor('yearly'))->toBe(360);
});

test('a coupon covering the full price activates the plan without paypal', function () {
    $user = User::factory()->create();
    $plan = Plan::factory()->create([
        'price' => '7.99',
        'duration_days' => 30,
        'has_analytics' => true,
    ]);
    PlanCoupon::factory()->create(['code' => 'FULL', 'value' => '100']);

    $this->actingAs($user)
        ->post(route('purchase.store'), ['plan_id' => $plan->id, 'code' => 'FULL'])
        ->assertRedirect(route('pricing.index'));

    $purchase = Purchase::sole();

    expect($purchase->status)->toBe(PurchaseStatus::Completed)
        ->and($purchase->amount)->toBe(0.0)
        ->and($purchase->expires_at)->not->toBeNull()
        ->and($user->fresh()->hasPlanFeature('has_analytics'))->toBeTrue();
});

test('a new user can start a free trial and use the plan features', function () {
    $user = User::factory()->create();
    $plan = Plan::factory()->create([
        'price' => '7.99',
        'trial_days' => 7,
        'has_custom_domain' => true,
    ]);

    $this->actingAs($user)
        ->post(route('purchase.trial', $plan))
        ->assertRedirect(route('dashboard'));

    $purchase = Purchase::sole();

    expect($purchase->is_trial)->toBeTrue()
        ->and($purchase->amount)->toBe(0.0)
        ->and($purchase->expires_at)->not->toBeNull()
        ->and($user->fresh()->hasPlanFeature('has_custom_domain'))->toBeTrue()
        ->and($user->fresh()->trial_used_at)->not->toBeNull();
});

test('a second free trial cannot be started', function () {
    $user = User::factory()->create();
    $plan = Plan::factory()->create(['price' => '7.99', 'trial_days' => 7]);
    $other = Plan::factory()->create([
        'plan_type' => 'premium',
        'price' => '16.99',
        'trial_days' => 7,
    ]);

    $this->actingAs($user)
        ->post(route('purchase.trial', $plan))
        ->assertRedirect(route('dashboard'));

    $this->actingAs($user->fresh())
        ->post(route('purchase.trial', $other))
        ->assertRedirect(route('pricing.index'));

    expect(Purchase::query()->where('is_trial', true)->count())->toBe(1);
});

test('the pro plan unlocks every automation tool', function () {
    $user = User::factory()->create();
    $plan = Plan::factory()->create([
        'plan_type' => 'premium',
        'has_all_tools' => true,
    ]);

    Purchase::factory()->for($user)->create([
        'plan_id' => $plan->id,
        'status' => PurchaseStatus::Completed,
    ]);

    expect($user->fresh()->subscribedTools())->toBe(array_keys(Plan::TOOLS));
});
