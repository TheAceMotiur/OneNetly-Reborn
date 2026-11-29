<?php

use App\Enums\PurchaseStatus;
use App\Models\AutomationActivity;
use App\Models\Plan;
use App\Models\Profile;
use App\Models\Purchase;
use App\Models\User;
use App\Models\WhatsAppAutomation;
use App\Services\WhatsAppNotifier;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

/**
 * @param  array<string, mixed>  $attributes
 */
function whatsappRulesProfile(array $attributes = []): Profile
{
    $profile = Profile::factory()->create([
        'business_type' => Profile::RESTAURANT_TYPE,
        'is_published' => true,
        'timezone' => 'Asia/Qatar',
        ...$attributes,
    ]);

    $owner = User::query()->findOrFail($profile->user_id);
    $owner->update([
        'whatsapp_enabled' => true,
        'whatsapp_display_number' => '+97440000000',
        'whatsapp_phone_number_id' => '1234567890',
        'whatsapp_access_token' => 'test-token',
    ]);

    Purchase::factory()->for($owner)->create([
        'plan_id' => Plan::factory()->tool('whatsapp')->create()->id,
        'status' => PurchaseStatus::Completed,
    ]);

    return $profile->refresh();
}

/**
 * @param  array<string, mixed>  $attributes
 */
function whatsappKeywordRule(Profile $profile, array $attributes = []): WhatsAppAutomation
{
    return $profile->whatsappAutomations()->create([
        'key' => 'keyword',
        'name' => 'Menu',
        'keywords' => 'menu',
        'message' => 'Our menu is ready.',
        'is_enabled' => true,
        ...$attributes,
    ]);
}

test('the highest priority matching keyword rule answers', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.priority']]]),
    ]);

    $profile = whatsappRulesProfile();

    whatsappKeywordRule($profile, ['name' => 'General', 'message' => 'General menu.', 'priority' => 0]);
    whatsappKeywordRule($profile, ['name' => 'Lunch', 'message' => 'Lunch menu.', 'priority' => 10]);

    app(WhatsAppNotifier::class)->keywordReply($profile, '15551234567', 'Send the menu please');

    Http::assertSentCount(1);
    Http::assertSent(fn ($request) => str_contains((string) $request['text']['body'], 'Lunch menu.'));
});

test('exact keyword rules only answer the exact message', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.exact']]]),
    ]);

    $profile = whatsappRulesProfile();
    whatsappKeywordRule($profile, ['match_mode' => 'exact', 'keywords' => 'menu']);

    $notifier = app(WhatsAppNotifier::class);

    expect($notifier->keywordReply($profile, '15551234567', 'Can I see the menu?'))->toBeFalse();
    Http::assertNothingSent();

    expect($notifier->keywordReply($profile, '15551234567', '  Menu  '))->toBeTrue();
    Http::assertSentCount(1);
});

test('starts with keyword rules match the opening words', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.starts']]]),
    ]);

    $profile = whatsappRulesProfile();
    whatsappKeywordRule($profile, ['match_mode' => 'starts_with', 'keywords' => 'open']);

    $notifier = app(WhatsAppNotifier::class);

    expect($notifier->keywordReply($profile, '15551234567', 'Are you open tonight?'))->toBeFalse();
    expect($notifier->keywordReply($profile, '15551234567', 'Open tonight?'))->toBeTrue();

    Http::assertSentCount(1);
});

test('a rule cooldown stops repeating the same reply to one contact', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.cooldown']]]),
    ]);

    $profile = whatsappRulesProfile();
    whatsappKeywordRule($profile, ['cooldown_minutes' => 30]);

    $notifier = app(WhatsAppNotifier::class);

    expect($notifier->keywordReply($profile, '15551234567', 'menu'))->toBeTrue();
    expect($notifier->keywordReply($profile, '15551234567', 'menu again'))->toBeTrue();

    Http::assertSentCount(1);

    $skipped = AutomationActivity::query()
        ->where('automation_key', 'keyword')
        ->where('status', AutomationActivity::STATUS_SKIPPED)
        ->first();

    expect($skipped)->not->toBeNull()
        ->and($skipped?->detail)->toContain('replied recently');
});

test('the cooldown is tracked per contact', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.per-contact']]]),
    ]);

    $profile = whatsappRulesProfile();
    whatsappKeywordRule($profile, ['cooldown_minutes' => 30]);

    $notifier = app(WhatsAppNotifier::class);

    $notifier->keywordReply($profile, '15551234567', 'menu');
    $notifier->keywordReply($profile, '15559999999', 'menu');

    Http::assertSentCount(2);
});

test('quiet hours pause keyword replies and record why', function () {
    Http::fake();

    $profile = whatsappRulesProfile([
        'automation_quiet_hours_enabled' => true,
        'automation_quiet_start' => '22:00',
        'automation_quiet_end' => '08:00',
    ]);
    whatsappKeywordRule($profile);

    $this->travelTo(Carbon::parse('2026-11-29 20:00', 'UTC'));

    expect(app(WhatsAppNotifier::class)->keywordReply($profile, '15551234567', 'menu'))->toBeTrue();

    Http::assertNothingSent();

    $activity = AutomationActivity::query()->where('automation_key', 'keyword')->first();

    expect($activity?->status)->toBe(AutomationActivity::STATUS_SKIPPED)
        ->and($activity?->detail)->toContain('Quiet hours');
});

test('keyword replies resume after quiet hours', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.open']]]),
    ]);

    $profile = whatsappRulesProfile([
        'automation_quiet_hours_enabled' => true,
        'automation_quiet_start' => '22:00',
        'automation_quiet_end' => '08:00',
    ]);
    whatsappKeywordRule($profile);

    $this->travelTo(Carbon::parse('2026-11-29 09:00', 'UTC'));

    expect(app(WhatsAppNotifier::class)->keywordReply($profile, '15551234567', 'menu'))->toBeTrue();

    Http::assertSentCount(1);
});

test('owners can save keyword rule controls and quiet hours', function () {
    $owner = User::factory()->withAllTools()->create();
    $profile = whatsappRulesProfile(['user_id' => $owner->id]);

    $this->actingAs($owner)
        ->post(route('whatsapp.automations.keywords.store', ['restaurant' => $profile->username]), [
            'name' => 'Lunch',
            'keywords' => 'lunch, menu',
            'message' => 'Our lunch menu is ready.',
            'match_mode' => 'starts_with',
            'priority' => 5,
            'cooldown_minutes' => 45,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $rule = $profile->whatsappAutomations()->where('key', 'keyword')->first();

    expect($rule?->match_mode)->toBe('starts_with')
        ->and($rule?->priority)->toBe(5)
        ->and($rule?->cooldown_minutes)->toBe(45);

    $this->actingAs($owner)
        ->put(route('whatsapp.automations.quiet-hours.update', ['restaurant' => $profile->username]), [
            'enabled' => true,
            'start' => '21:30',
            'end' => '09:00',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $profile->refresh();

    expect($profile->automation_quiet_hours_enabled)->toBeTrue()
        ->and($profile->automation_quiet_start)->toBe('21:30')
        ->and($profile->automation_quiet_end)->toBe('09:00');
});

test('keyword rule controls are validated', function () {
    $owner = User::factory()->withAllTools()->create();
    $profile = whatsappRulesProfile(['user_id' => $owner->id]);

    $this->actingAs($owner)
        ->post(route('whatsapp.automations.keywords.store', ['restaurant' => $profile->username]), [
            'name' => 'Broken',
            'keywords' => 'menu',
            'message' => 'Hello',
            'match_mode' => 'fuzzy',
            'priority' => 500,
            'cooldown_minutes' => 5000,
        ])
        ->assertSessionHasErrors(['match_mode', 'priority', 'cooldown_minutes']);

    $this->actingAs($owner)
        ->put(route('whatsapp.automations.quiet-hours.update', ['restaurant' => $profile->username]), [
            'enabled' => true,
            'start' => '25:00',
            'end' => '09:00',
        ])
        ->assertSessionHasErrors('start');
});

test('keyword rules report how often they replied in the last 30 days', function () {
    $owner = User::factory()->withAllTools()->create();
    $profile = whatsappRulesProfile(['user_id' => $owner->id]);

    whatsappKeywordRule($profile, ['name' => 'Menu']);
    whatsappKeywordRule($profile, ['name' => 'Quiet one', 'keywords' => 'parking', 'priority' => 1]);

    foreach (range(1, 3) as $index) {
        $profile->automationActivities()->create([
            'tool' => 'whatsapp',
            'automation_key' => 'keyword',
            'rule_name' => 'Menu',
            'trigger' => 'inbound_message',
            'contact' => '15551234567',
            'status' => AutomationActivity::STATUS_SENT,
        ]);
    }

    $profile->automationActivities()->create([
        'tool' => 'whatsapp',
        'automation_key' => 'keyword',
        'rule_name' => 'Menu',
        'trigger' => 'inbound_message',
        'contact' => '15551234567',
        'status' => AutomationActivity::STATUS_SKIPPED,
    ]);

    $this->actingAs($owner)
        ->get(route('whatsapp.index', ['restaurant' => $profile->username]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('keywordRules.1.name', 'Menu')
            ->where('keywordRules.1.replies_30d', 3)
            ->where('keywordRules.0.name', 'Quiet one')
            ->where('keywordRules.0.replies_30d', 0));
});

test('the rule simulator reports the winning rule without sending', function () {
    Http::fake();

    $owner = User::factory()->withAllTools()->create();
    $profile = whatsappRulesProfile(['user_id' => $owner->id]);

    whatsappKeywordRule($profile, ['name' => 'Menu questions', 'keywords' => 'menu']);

    $this->actingAs($owner)
        ->post(route('whatsapp.automations.test', ['restaurant' => $profile->username]), [
            'message' => 'Can I see the menu?',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    Http::assertNothingSent();

    expect(json_encode(session('inertia.flash_data')))->toContain('Menu questions');

    $this->actingAs($owner)
        ->post(route('whatsapp.automations.test', ['restaurant' => $profile->username]), [
            'message' => 'Do you deliver?',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(json_encode(session('inertia.flash_data')))->toContain('No enabled keyword rule matches');
});
