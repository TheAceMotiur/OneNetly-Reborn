<?php

use App\Enums\PurchaseStatus;
use App\Models\Plan;
use App\Models\Profile;
use App\Models\Purchase;
use App\Models\User;
use App\Services\UsageMeter;
use App\Services\WhatsAppSendingBudget;

/**
 * @param  array<string, int>  $limits
 */
function usagePlanFor(User $user, array $limits): void
{
    $plan = Plan::factory()->create([
        'plan_type' => 'premium',
        'usage_limits' => $limits,
    ]);

    Purchase::factory()->for($user)->create([
        'plan_id' => $plan->id,
        'status' => PurchaseStatus::Completed,
        'expires_at' => null,
    ]);
}

test('the meter counts usage and estimated provider spend for the month', function () {
    $user = User::factory()->create();
    $meter = app(UsageMeter::class);

    $meter->record($user, 'whatsapp_message');
    $meter->record($user, 'whatsapp_message', 2);

    expect($meter->used($user, 'whatsapp_message'))->toBe(3)
        ->and($meter->spend($user, 'whatsapp_message'))->toBe(75000)
        ->and($meter->remaining($user, 'whatsapp_message'))->toBeNull();
});

test('a plan cap stops sending once the allowance is used', function () {
    $user = User::factory()->create();
    usagePlanFor($user, ['whatsapp_message' => 2]);

    $meter = app(UsageMeter::class);

    expect($meter->limit($user, 'whatsapp_message'))->toBe(2)
        ->and($meter->allows($user, 'whatsapp_message'))->toBeTrue();

    $meter->record($user, 'whatsapp_message', 2);

    expect($meter->allows($user, 'whatsapp_message'))->toBeFalse()
        ->and($meter->remaining($user, 'whatsapp_message'))->toBe(0);
});

test('metrics without a plan limit stay unlimited', function () {
    $user = User::factory()->create();
    $meter = app(UsageMeter::class);

    expect($meter->limit($user, 'email_sent'))->toBe(0)
        ->and($meter->allows($user, 'email_sent', 500))->toBeTrue()
        ->and($meter->remaining($user, 'email_sent'))->toBeNull();
});

test('the whatsapp sending budget honours the monthly plan cap', function () {
    $user = User::factory()->create(['whatsapp_enabled' => true]);
    $profile = Profile::factory()->for($user)->create();

    usagePlanFor($user, ['whatsapp_message' => 1]);

    $budget = app(WhatsAppSendingBudget::class);

    expect($budget->remaining($profile))->toBe(1);

    app(UsageMeter::class)->record($user, 'whatsapp_message');

    expect($budget->remaining($profile))->toBe(0)
        ->and($budget->allows($profile))->toBeFalse();
});

test('administrators are never capped', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    usagePlanFor($admin, ['twitter_post' => 1]);

    $meter = app(UsageMeter::class);
    $meter->record($admin, 'twitter_post', 5);

    expect($meter->allows($admin, 'twitter_post'))->toBeTrue()
        ->and($meter->remaining($admin, 'twitter_post'))->toBeNull();
});
