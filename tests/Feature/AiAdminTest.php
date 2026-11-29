<?php

use App\Models\AiUsage;
use App\Models\Plan;
use App\Models\Purchase;
use App\Models\User;
use App\Services\Ai\AiQuota;
use App\Services\SettingsService;

test('the admin dashboard summarises AI usage and spend', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $customer = User::factory()->create();

    AiUsage::factory()->for($customer)->create([
        'feature' => 'bio',
        'provider' => 'google',
        'cost_usd' => 0.02,
    ]);
    AiUsage::factory()->for($customer)->failed()->create([
        'feature' => 'inbox_reply',
        'provider' => 'openrouter',
    ]);

    app(SettingsService::class)->set('ai_budget_usd', '10');

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/Dashboard')
            ->where('ai.requests', 2)
            ->where('ai.failures', 1)
            ->where('ai.budget', 10)
            ->has('ai.by_feature')
            ->has('ai.by_provider'));
});

test('plan limits, budget and brand voice are saved from the settings screen', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->patch(route('admin.settings.update'), [
            'site_name' => 'OneNetly',
            'default_locale' => 'en',
            'mail_encryption' => 'tls',
            'mail_from_name' => 'OneNetly',
            'mail_from_address' => 'hello@onenetly.com',
            'ai_limit_free' => 5,
            'ai_limit_pro' => 80,
            'ai_limit_premium' => 300,
            'ai_budget_usd' => '25.50',
            'ai_input_price' => '0.30',
            'ai_output_price' => '2.50',
            'ai_brand_voice' => 'Warm, concise, mention the Doha branch.',
            'ai_banned_claims' => 'cheapest, free delivery',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $settings = app(SettingsService::class);

    expect($settings->get('ai_limit_free'))->toBe(5)
        ->and($settings->get('ai_limit_pro'))->toBe(80)
        ->and($settings->get('ai_limit_premium'))->toBe(300)
        ->and($settings->get('ai_budget_usd'))->toBe('25.50')
        ->and($settings->get('ai_brand_voice'))->toBe('Warm, concise, mention the Doha branch.')
        ->and($settings->get('ai_banned_claims'))->toBe('cheapest, free delivery');
});

test('a plan tier raises the daily allowance', function () {
    $settings = app(SettingsService::class);
    $settings->setMany(['ai_limit_pro' => 7, 'ai_daily_limit' => 1]);

    $user = User::factory()->create();
    $plan = Plan::factory()->create(['plan_type' => 'pro']);
    Purchase::factory()->for($user)->create(['plan_id' => $plan->id]);

    expect(app(AiQuota::class)->limitFor($user))->toBe(7);
});
